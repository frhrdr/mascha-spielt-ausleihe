<?php

if (!defined('ABSPATH')) {
    exit;
}

/** Lookups for physical copies and their loans. */
final class MAUS_Copies {

    /**
     * A copy's display name: its own title (e.g. the German title printed on
     * the box, entered by an admin) or else the game's BGG name. For queries
     * that join copies as c and games as g.
     */
    public const NAME_SQL = "COALESCE(NULLIF(c.title, ''), g.name)";

    /** Copy plus its game's fields, or null. Retired copies are included. */
    public static function find_by_code(string $code): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT c.*, ' . self::NAME_SQL . ' AS name, g.name AS bgg_name, g.type, g.year, g.min_players, g.max_players, g.playtime, g.image_url, g.bgg_id
             FROM ' . MAUS_DB::table('copies') . ' c
             JOIN ' . MAUS_DB::table('games') . ' g ON g.id = c.game_id
             WHERE c.qr_code = %s',
            $code
        )) ?: null;
    }

    /** Sets or clears (empty) a copy's own title. The BGG import never touches it. */
    public static function set_title(int $copy_id, string $title): bool {
        global $wpdb;
        return $wpdb->update(MAUS_DB::table('copies'), ['title' => mb_substr(trim($title), 0, 255)], ['id' => $copy_id]) !== false;
    }

    /**
     * Every game with copies in the collection, for the members' games list:
     * copies (not retired), lendable, available (lendable, not on loan, not
     * held), next_due (earliest due date of its open loans) and titles (the
     * copies' own titles, separated by "|"). Who has a copy is not part of it (D3).
     */
    public static function games_overview(): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT g.id, g.name, g.type, g.year, g.min_players, g.max_players, g.playtime,
                    COUNT(DISTINCT c.id) AS copies,
                    COUNT(DISTINCT CASE WHEN c.lendable = 1 THEN c.id END) AS lendable,
                    COUNT(DISTINCT CASE WHEN c.lendable = 1 AND l.id IS NULL AND h.id IS NULL THEN c.id END) AS available,
                    MIN(l.due_at) AS next_due,
                    GROUP_CONCAT(DISTINCT NULLIF(c.title, \'\') ORDER BY c.title SEPARATOR \'|\') AS titles
             FROM ' . MAUS_DB::table('games') . ' g
             JOIN ' . MAUS_DB::table('copies') . ' c ON c.game_id = g.id AND c.retired = 0
             LEFT JOIN ' . MAUS_DB::table('loans') . ' l ON l.copy_id = c.id AND l.returned_at IS NULL
             LEFT JOIN ' . MAUS_DB::table('reservations') . " h ON h.held_copy_id = c.id AND h.status = 'held' AND h.hold_until > %s
             GROUP BY g.id, g.name, g.type, g.year, g.min_players, g.max_players, g.playtime
             ORDER BY g.name",
            gmdate('Y-m-d H:i:s')
        ));
    }

    /** The copy's loan that is not returned yet, with the borrower's name and the game id. */
    public static function open_loan(int $copy_id): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT l.*, m.name AS member_name, rq.name AS requested_by_name, c.game_id
             FROM ' . MAUS_DB::table('loans') . ' l
             JOIN ' . MAUS_DB::table('members') . ' m ON m.id = l.member_id
             LEFT JOIN ' . MAUS_DB::table('members') . ' rq ON rq.id = l.cancel_requested_by
             JOIN ' . MAUS_DB::table('copies') . ' c ON c.id = l.copy_id
             WHERE l.copy_id = %d AND l.returned_at IS NULL
             ORDER BY l.checked_out_at DESC LIMIT 1',
            $copy_id
        )) ?: null;
    }
}
