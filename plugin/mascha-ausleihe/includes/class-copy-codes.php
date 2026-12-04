<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Copy codes as a CSV table (WP admin → Ausleihe → Copy codes).
 *
 * The codes on the printed stickers must survive a server move or data loss.
 * The table is kept in the repo (data/copy-codes.csv): download it from here
 * to update it, upload it here to give existing copies exactly these codes
 * (after a BGG CSV import created the copies). Copies are matched by BGG's
 * collection id, which is the same on every server; internal ids are not.
 */
final class MAUS_Copy_Codes {

    private const CAP = 'manage_options';
    public const COLUMNS = ['bgg_collid', 'bgg_id', 'code', 'copy', 'title', 'name', 'retired', 'sticker_printed'];

    public static function boot(): void {
        add_action('admin_post_maus_codes_csv', [self::class, 'download']);
    }

    /* ------------------------------- export ------------------------------ */

    /**
     * Ordered by name (plain character order, not the database's collation,
     * which differs between MySQL and MariaDB) and collid, so exports from
     * different servers produce the same file.
     */
    public static function rows(): array {
        global $wpdb;
        $rows = $wpdb->get_results(
            'SELECT c.bgg_collid, g.bgg_id, c.qr_code AS code, c.label AS copy, c.title, g.name, c.retired,
                    (c.sticker_printed_at IS NOT NULL) AS sticker_printed
             FROM ' . MAUS_DB::table('copies') . ' c JOIN ' . MAUS_DB::table('games') . ' g ON g.id = c.game_id
             WHERE c.bgg_collid IS NOT NULL',
            ARRAY_A
        );
        usort($rows, fn($a, $b) => strcmp($a['name'], $b['name']) ?: (int) $a['bgg_collid'] <=> (int) $b['bgg_collid']);
        return $rows;
    }

    /** Comma separated, UTF-8 without BOM, fields quoted only when needed (renders as a table on GitHub, small diffs). */
    public static function csv(array $rows): string {
        $line = fn(array $cells) => implode(',', array_map(
            fn($v) => preg_match('/[",\r\n]/', (string) $v) ? '"' . str_replace('"', '""', (string) $v) . '"' : (string) $v,
            $cells
        )) . "\n";
        $out = $line(self::COLUMNS);
        foreach ($rows as $r) {
            $out .= $line(array_map(fn($col) => $r[$col], self::COLUMNS));
        }
        return $out;
    }

    public static function download(): void {
        if (!current_user_can(self::CAP) || !check_admin_referer('maus_codes_csv')) {
            wp_die('Not allowed.');
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="copy-codes.csv"');
        echo self::csv(self::rows());
        exit;
    }

    /* ------------------------------- import ------------------------------ */

    /** @return array{rows: array[], errors: string[]} */
    public static function parse(string $csv): array {
        if ($why = MAUS_CSV_Import::not_csv($csv)) {
            return ['rows' => [], 'errors' => [$why]];
        }
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
        $first = strtok($csv, "\r\n") ?: '';
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $h = fopen('php://temp', 'r+');
        fwrite($h, $csv);
        rewind($h);
        $header = array_map(fn($c) => strtolower(trim((string) $c)), fgetcsv($h, 0, $sep, '"', '') ?: []);
        foreach (['bgg_collid', 'code'] as $col) {
            if (!in_array($col, $header, true)) {
                fclose($h);
                return ['rows' => [], 'errors' => ["Column \"$col\" is missing. Expected the file from \"Download copy codes\"."]];
            }
        }
        $rows = [];
        $errors = [];
        $seen_collid = [];
        $seen_code = [];
        $line = 1;
        while (($cells = fgetcsv($h, 0, $sep, '"', '')) !== false) {
            $line++;
            if ($cells === [null]) {
                continue;
            }
            $r = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
            $collid = (int) $r['bgg_collid'];
            $code = MAUS_Copy_ID::parse((string) $r['code']);
            if ($collid <= 0 || $code === null || $code !== strtoupper(trim((string) $r['code']))) {
                $errors[] = "Line $line skipped: collection id or code is not valid.";
            } elseif (isset($seen_collid[$collid]) || isset($seen_code[$code])) {
                $errors[] = "Line $line skipped: collection id $collid or code $code appears twice.";
            } else {
                $seen_collid[$collid] = $seen_code[$code] = true;
                $rows[] = [
                    'collid'  => $collid,
                    'code'    => $code,
                    'copy'    => array_key_exists('copy', $r) ? trim((string) $r['copy']) : null,
                    'title'   => trim((string) ($r['title'] ?? '')),
                    'printed' => array_key_exists('sticker_printed', $r) ? (int) $r['sticker_printed'] === 1 : null,
                ];
            }
        }
        fclose($h);
        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * What an upload would change. Copies missing on this server cannot get a
     * code (run the BGG import first); a code held by a copy that is not in
     * the file blocks the whole upload, as two copies cannot share a code.
     *
     * @return array{changed: array[], unchanged: int, updated: int, missing: int[], conflicts: string[]}
     */
    public static function plan(array $rows): array {
        global $wpdb;
        $by_collid = [];
        $by_code = [];
        foreach ($wpdb->get_results('SELECT c.id, c.bgg_collid, c.qr_code, c.label, c.title, c.sticker_printed_at, g.name FROM '
            . MAUS_DB::table('copies') . ' c JOIN ' . MAUS_DB::table('games') . ' g ON g.id = c.game_id') as $c) {
            if ($c->bgg_collid !== null) {
                $by_collid[(int) $c->bgg_collid] = $c;
            }
            $by_code[$c->qr_code] = $c;
        }
        $in_file = array_flip(array_column($rows, 'collid'));
        $plan = ['changed' => [], 'unchanged' => 0, 'updated' => 0, 'missing' => [], 'conflicts' => []];
        foreach ($rows as $r) {
            $c = $by_collid[$r['collid']] ?? null;
            if (!$c) {
                $plan['missing'][] = $r['collid'];
                continue;
            }
            $holder = $by_code[$r['code']] ?? null;
            if ($holder && $holder->id !== $c->id && !isset($in_file[(int) $holder->bgg_collid])) {
                $plan['conflicts'][] = "{$r['code']} belongs to {$holder->name} (collection id {$holder->bgg_collid}), which is not in the file";
            }
            if ($c->qr_code !== $r['code']) {
                $plan['changed'][] = ['name' => $c->name, 'from' => $c->qr_code, 'to' => $r['code']];
            } elseif (($r['copy'] !== null && $r['copy'] !== $c->label) || ($r['title'] !== '' && $r['title'] !== $c->title)
                || ($r['printed'] !== null && $r['printed'] !== ($c->sticker_printed_at !== null))) {
                $plan['updated']++;
            } else {
                $plan['unchanged']++;
            }
        }
        return $plan;
    }

    /**
     * Gives the copies the codes, copy labels, titles (only non-empty ones) and
     * printed flags from the file, in one transaction. Codes are first moved
     * to placeholders, so swapping codes between copies never collides.
     *
     * @return int copies whose code changed
     */
    public static function apply(array $rows): int {
        global $wpdb;
        $plan = self::plan($rows);
        if ($plan['conflicts']) {
            throw new RuntimeException('Nothing changed: ' . implode('; ', $plan['conflicts']) . '.');
        }
        $t = MAUS_DB::table('copies');
        $now = gmdate('Y-m-d H:i:s');
        $wpdb->query('START TRANSACTION');
        try {
            $copies = [];
            foreach ($rows as $r) {
                $c = $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE bgg_collid = %d", $r['collid']));
                if ($c) {
                    $copies[] = [$c, $r];
                    if ($c->qr_code !== $r['code']) {
                        // Placeholder: "~" plus the id in base 36 fits the 8 characters and is never a real code.
                        self::must($wpdb->update($t, ['qr_code' => '~' . base_convert((string) $c->id, 10, 36)], ['id' => $c->id]));
                    }
                }
            }
            foreach ($copies as [$c, $r]) {
                $fields = ['qr_code' => $r['code']];
                if ($r['copy'] !== null) {
                    $fields['label'] = $r['copy'];
                }
                if ($r['title'] !== '') {
                    $fields['title'] = $r['title'];
                }
                if ($r['printed'] !== null) {
                    $fields['sticker_printed_at'] = $r['printed'] ? ($c->sticker_printed_at ?? $now) : null;
                }
                self::must($wpdb->update($t, $fields, ['id' => $c->id]));
            }
            $wpdb->query('COMMIT');
        } catch (Throwable $e) {
            $wpdb->query('ROLLBACK');
            throw $e;
        }
        return count($plan['changed']);
    }

    private static function must($result): void {
        global $wpdb;
        if ($result === false) {
            throw new RuntimeException('Database error: ' . $wpdb->last_error);
        }
    }

    /* ------------------------------ WP admin ----------------------------- */

    public static function render_page(): void {
        if (!current_user_can(self::CAP)) {
            wp_die('Not allowed.');
        }
        echo '<div class="wrap"><h1>Copy codes</h1>';
        try {
            if (isset($_POST['maus_codes_apply'])) {
                check_admin_referer('maus_codes_apply');
                $key = 'maus_codes_' . get_current_user_id() . '_' . sanitize_text_field(wp_unslash($_POST['token'] ?? ''));
                $rows = get_transient($key);
                if (!$rows) {
                    throw new RuntimeException('The preview has expired. Please upload the file again.');
                }
                $changed = self::apply($rows);
                delete_transient($key);
                printf('<div class="notice notice-success"><p>Done: %d copies got a new code; copy numbers, titles and printed flags were taken from the file.</p></div>', $changed);
            } elseif (isset($_POST['maus_codes_upload'])) {
                check_admin_referer('maus_codes_upload');
                self::preview();
                echo '</div>';
                return;
            }
        } catch (Throwable $e) {
            echo '<div class="notice notice-error"><p>' . esc_html($e->getMessage()) . '</p></div>';
        }

        echo '<p>The table of which code belongs to which copy, i.e. what is printed on the stickers. Keep it in the repository as <code>data/copy-codes.csv</code>; it survives a server move or data loss.</p>';
        echo '<h2>Download</h2><p><a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=maus_codes_csv'), 'maus_codes_csv')) . '">Download copy codes (CSV)</a></p>';
        echo '<p class="description">After new games were imported and their stickers printed, download the table and replace <code>data/copy-codes.csv</code> with it.</p>';
        echo '<h2>Upload</h2><p>Gives the copies on this site exactly the codes from the table, matched by BGG collection id. Import the BGG collection first (<em>CSV import</em>), so the copies exist. Also sets the copy numbers, titles (only where the table has one) and "sticker printed". Nothing changes until you confirm the report.</p>';
        echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('maus_codes_upload');
        echo '<input type="file" name="csv" accept=".csv,text/csv" required> ';
        submit_button('Preview', 'secondary', 'maus_codes_upload', false);
        echo '</form></div>';
    }

    private static function preview(): void {
        if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
            throw new RuntimeException('No file received.');
        }
        $parsed = self::parse((string) file_get_contents($_FILES['csv']['tmp_name']));
        if (!$parsed['rows']) {
            throw new RuntimeException(implode(' ', $parsed['errors']) ?: 'No usable rows found.');
        }
        $plan = self::plan($parsed['rows']);
        printf('<h2>Report</h2><ul><li><strong>%d</strong> copies get a new code</li><li><strong>%d</strong> keep their code, other fields updated</li><li><strong>%d</strong> unchanged</li><li><strong>%d</strong> rows have no matching copy on this site (skipped)</li></ul>',
            count($plan['changed']), $plan['updated'], $plan['unchanged'], count($plan['missing']));
        if ($plan['changed']) {
            $shown = array_slice($plan['changed'], 0, 30);
            echo '<p><strong>New codes:</strong> ' . esc_html(implode(', ', array_map(fn($c) => "{$c['name']} {$c['from']} → {$c['to']}", $shown)))
                . (count($plan['changed']) > 30 ? esc_html(sprintf(' … and %d more', count($plan['changed']) - 30)) : '') . '</p>';
        }
        if ($plan['missing']) {
            echo '<div class="notice notice-warning inline"><p>Not on this site (import the BGG collection first?): collection ids '
                . esc_html(implode(', ', array_slice($plan['missing'], 0, 30))) . (count($plan['missing']) > 30 ? ' …' : '') . '</p></div>';
        }
        if ($parsed['errors']) {
            echo '<div class="notice notice-warning inline"><p>' . implode('<br>', array_map('esc_html', $parsed['errors'])) . '</p></div>';
        }
        if ($plan['conflicts']) {
            echo '<div class="notice notice-error inline"><p><strong>Cannot apply:</strong> ' . implode('<br>', array_map('esc_html', $plan['conflicts'])) . '</p></div>';
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=maus-codes')) . '">Back</a></p>';
            return;
        }
        $token = wp_generate_password(20, false);
        set_transient('maus_codes_' . get_current_user_id() . '_' . $token, $parsed['rows'], HOUR_IN_SECONDS);
        echo '<form method="post">';
        wp_nonce_field('maus_codes_apply');
        echo '<input type="hidden" name="token" value="' . esc_attr($token) . '">';
        submit_button('Apply codes', 'primary', 'maus_codes_apply', false);
        echo ' <a href="' . esc_url(admin_url('admin.php?page=maus-codes')) . '">Cancel</a></form>';
    }
}
