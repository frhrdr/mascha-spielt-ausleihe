<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Members (design §5.5): the app's own minimal list, not WordPress users.
 * Includes the CSV import that fills it until there is a member database.
 */
final class MAUS_Members {

    /** new and trusted are members; team (Ausleihe-Team) and admin are staff (§4, D13). */
    public const ROLES     = ['new', 'trusted', 'team', 'admin'];
    public const LANGUAGES = ['de', 'en'];

    /** Notification categories (emails to staff) and who may choose them. */
    public const NOTIFICATIONS = [
        'issues'          => ['team', 'admin'],
        'found'           => ['team', 'admin'],
        'overdue'         => ['team', 'admin'],
        'feedback'        => ['team', 'admin'],
        'cancel_requests' => ['admin'],
    ];

    /** Team members and admins: the lending team's day-to-day rights. */
    public static function is_staff(object $member): bool {
        return in_array($member->role, ['team', 'admin'], true);
    }

    public static function is_admin(object $member): bool {
        return $member->role === 'admin';
    }

    /** Categories the member may choose, in display order. */
    public static function notification_choices(object $member): array {
        return array_keys(array_filter(self::NOTIFICATIONS, fn($roles) => in_array($member->role, $roles, true)));
    }

    /**
     * Whether the member gets this kind of email. Until they choose
     * (notifications NULL), admins get everything and team members nothing.
     */
    public static function wants(object $member, string $category): bool {
        if (!in_array($category, self::notification_choices($member), true)) {
            return false;
        }
        if ($member->notifications === null) {
            return self::is_admin($member);
        }
        return in_array($category, explode(',', $member->notifications), true);
    }

    public static function set_notifications(object $member, array $categories): bool {
        global $wpdb;
        $chosen = array_values(array_intersect(self::notification_choices($member), $categories));
        return $wpdb->update(MAUS_DB::table('members'), ['notifications' => implode(',', $chosen)], ['id' => $member->id]) !== false;
    }

    /** Active staff members who want this kind of email. */
    public static function notification_recipients(string $category): array {
        global $wpdb;
        $staff = $wpdb->get_results("SELECT * FROM " . MAUS_DB::table('members') . " WHERE role IN ('team', 'admin') AND active = 1");
        return array_values(array_filter($staff, fn($m) => self::wants($m, $category)));
    }

    public static function find_by_email(string $email): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . MAUS_DB::table('members') . ' WHERE email = %s', strtolower(trim($email))
        )) ?: null;
    }

    public static function find(int $id): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . MAUS_DB::table('members') . ' WHERE id = %d', $id
        )) ?: null;
    }

    /** Members by name, each with open_loans (count). A subquery, not GROUP BY, so MariaDB's strict mode is fine. */
    public static function with_loan_counts(bool $active_only = true): array {
        global $wpdb;
        return $wpdb->get_results(
            'SELECT m.*, (SELECT COUNT(*) FROM ' . MAUS_DB::table('loans') . ' l WHERE l.member_id = m.id AND l.returned_at IS NULL) AS open_loans
             FROM ' . MAUS_DB::table('members') . ' m' . ($active_only ? ' WHERE m.active = 1' : '') . ' ORDER BY m.active DESC, m.name'
        );
    }

    /**
     * Adds ($member null) or updates a member from the staff form (D13).
     * Team members may only give the roles new and trusted, leave team and
     * admin members' roles alone, and cannot change an existing member's
     * email (whoever controls the address can sign in as that member). An
     * admin cannot take the admin role away from themselves, so the club
     * always keeps one. @return int|string member id, or an error key
     */
    public static function save(?object $member, array $input, object $admin) {
        global $wpdb;
        $row = [
            'name'     => trim((string) ($input['name'] ?? '')),
            'email'    => strtolower(trim((string) ($input['email'] ?? ''))),
            'role'     => (string) ($input['role'] ?? ''),
            'language' => (string) ($input['language'] ?? ''),
        ];
        if ($row['name'] === '' || mb_strlen($row['name']) > 150 || !is_email($row['email'])
            || !in_array($row['role'], self::ROLES, true) || !in_array($row['language'], self::LANGUAGES, true)) {
            return 'member_fields';
        }
        $other = self::find_by_email($row['email']);
        if ($other && (!$member || (int) $other->id !== (int) $member->id)) {
            return 'email_taken';
        }
        if (!self::is_admin($admin)) {
            if ($member && !in_array($member->role, ['new', 'trusted'], true)) {
                $row['role'] = $member->role; // the form shows no role field then
            } elseif (!in_array($row['role'], ['new', 'trusted'], true)) {
                return 'not_allowed';
            }
            if ($member && $row['email'] !== $member->email) {
                return 'email_admin_only';
            }
        }
        if ($member && (int) $member->id === (int) $admin->id && $row['role'] !== $member->role) {
            return 'own_role';
        }
        if ($member) {
            return $wpdb->update(MAUS_DB::table('members'), $row, ['id' => $member->id]) === false ? 'failed' : (int) $member->id;
        }
        $ok = $wpdb->insert(MAUS_DB::table('members'), $row + ['active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')]);
        return $ok ? (int) $wpdb->insert_id : 'failed';
    }

    /**
     * Deactivating keeps the member and their loan history but ends their
     * sessions and unused links; they can no longer sign in. @return true|string
     */
    public static function set_active(object $member, bool $active, object $admin) {
        global $wpdb;
        if (!self::is_admin($admin)) {
            return 'not_allowed';
        }
        if (!$active && (int) $member->id === (int) $admin->id) {
            return 'own_account';
        }
        if ($wpdb->update(MAUS_DB::table('members'), ['active' => $active ? 1 : 0], ['id' => $member->id]) === false) {
            return 'failed';
        }
        if (!$active) {
            MAUS_Auth::revoke((int) $member->id);
        }
        return true;
    }

    /** Welcome email with a sign-in link (§5.5); records when it went out. */
    public static function send_welcome(object $member): bool {
        global $wpdb;
        if (!(int) $member->active) {
            return false;
        }
        $url = MAUS_Auth::issue_link($member, MAUS_Settings::get('welcome_link_days') * DAY_IN_SECONDS);
        if (!MAUS_Mail::send_welcome($member, $url)) {
            error_log('maus: welcome mail could not be sent to member ' . $member->id);
            return false;
        }
        $wpdb->update(MAUS_DB::table('members'), ['welcomed_at' => gmdate('Y-m-d H:i:s')], ['id' => $member->id]);
        return true;
    }

    /** Active members who never got a welcome email, e.g. after a CSV import. */
    public static function unwelcomed(): array {
        global $wpdb;
        return $wpdb->get_results('SELECT * FROM ' . MAUS_DB::table('members') . ' WHERE active = 1 AND welcomed_at IS NULL ORDER BY name');
    }

    /**
     * Accepts comma or semicolon separated files (German Excel writes
     * semicolons). Columns: name, email, role, language, external_id.
     *
     * @return array{rows: array[], errors: string[]}
     */
    public static function parse_csv(string $csv): array {
        if ($why = MAUS_CSV_Import::not_csv($csv)) {
            return ['rows' => [], 'errors' => [$why]];
        }
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $first = strtok($csv, "\r\n") ?: '';
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $h = fopen('php://temp', 'r+');
        fwrite($h, $csv);
        rewind($h);
        $header = fgetcsv($h, 0, $sep, '"', '');
        if (!$header) {
            fclose($h);
            return ['rows' => [], 'errors' => ['The file is empty.']];
        }
        $header = array_map(fn($c) => strtolower(trim((string) $c)), $header);
        foreach (['name', 'email'] as $col) {
            if (!in_array($col, $header, true)) {
                fclose($h);
                return ['rows' => [], 'errors' => ["Column \"$col\" is missing. Expected: name, email, role, language, external_id."]];
            }
        }

        $rows = [];
        $errors = [];
        $seen = [];
        $line = 1;
        while (($cells = fgetcsv($h, 0, $sep, '"', '')) !== false) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            $r = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
            $name  = trim($r['name']);
            $email = strtolower(trim($r['email']));
            $role  = strtolower(trim($r['role'] ?? '')) ?: 'new';
            $lang  = strtolower(trim($r['language'] ?? '')) ?: 'de';

            if ($name === '' || !is_email($email)) {
                $errors[] = "Line $line skipped: name missing or email invalid.";
            } elseif (!in_array($role, self::ROLES, true)) {
                $errors[] = "Line $line skipped: role \"$role\" must be one of " . implode(', ', self::ROLES) . '.';
            } elseif (!in_array($lang, self::LANGUAGES, true)) {
                $errors[] = "Line $line skipped: language \"$lang\" must be de or en.";
            } elseif (isset($seen[$email])) {
                $errors[] = "Line $line skipped: $email appears twice.";
            } else {
                $seen[$email] = true;
                $rows[] = [
                    'name'        => $name,
                    'email'       => $email,
                    'role'        => $role,
                    'language'    => $lang,
                    'external_id' => trim($r['external_id'] ?? '') ?: null,
                ];
            }
        }
        fclose($h);
        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * Members are matched by email. The import only adds and updates: it
     * never deactivates or deletes anyone who is missing from the file.
     *
     * @return array{new: array[], updated: array[], unchanged: int}
     */
    public static function plan(array $rows): array {
        global $wpdb;
        $existing = [];
        foreach ($wpdb->get_results('SELECT * FROM ' . MAUS_DB::table('members')) as $m) {
            $existing[$m->email] = $m;
        }
        $new = [];
        $updated = [];
        $unchanged = 0;
        foreach ($rows as $row) {
            $m = $existing[$row['email']] ?? null;
            if (!$m) {
                $new[] = $row;
                continue;
            }
            $changes = [];
            foreach (['name', 'role', 'language', 'external_id'] as $f) {
                if ((string) $m->$f !== (string) $row[$f]) {
                    $changes[] = $f === 'role' ? "role {$m->role} → {$row['role']}" : $f;
                }
            }
            if ($changes) {
                $updated[] = ['email' => $row['email'], 'changes' => $changes];
            } else {
                $unchanged++;
            }
        }
        return compact('new', 'updated', 'unchanged');
    }

    /** @return array{new: int, updated: int} */
    public static function apply(array $rows): array {
        global $wpdb;
        if (!$rows) {
            throw new RuntimeException('Refusing to import an empty member list.');
        }
        $plan = self::plan($rows);
        $t = MAUS_DB::table('members');
        $now = gmdate('Y-m-d H:i:s');
        $fields = fn(array $r) => array_intersect_key($r, array_flip(['name', 'role', 'language', 'external_id']));

        $wpdb->query('START TRANSACTION');
        try {
            foreach ($rows as $row) {
                $m = self::find_by_email($row['email']);
                $ok = $m
                    ? $wpdb->update($t, $fields($row), ['id' => $m->id])
                    : $wpdb->insert($t, $fields($row) + ['email' => $row['email'], 'created_at' => $now]);
                if ($ok === false) {
                    throw new RuntimeException('Database error: ' . $wpdb->last_error);
                }
            }
            $wpdb->query('COMMIT');
        } catch (Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
        return ['new' => count($plan['new']), 'updated' => count($plan['updated'])];
    }
}
