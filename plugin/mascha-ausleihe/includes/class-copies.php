<?php

if (!defined('ABSPATH')) {
    exit;
}

/** Lookups for physical copies and their loans. */
final class MAUS_Copies {

    /** Copy plus its game's fields, or null. Retired copies are included. */
    public static function find_by_code(string $code): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT c.*, g.name, g.type, g.year, g.min_players, g.max_players, g.playtime, g.image_url, g.bgg_id
             FROM ' . MAUS_DB::table('copies') . ' c
             JOIN ' . MAUS_DB::table('games') . ' g ON g.id = c.game_id
             WHERE c.qr_code = %s',
            $code
        )) ?: null;
    }

    /**
     * Every game with copies in the collection, for the members' games list:
     * copies (not retired), lendable, available (lendable, not on loan, not
     * held) and next_due (earliest due date of its open loans). Who has a
     * copy is not part of it (D3).
     */
    public static function games_overview(): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT g.id, g.name, g.type, g.year, g.min_players, g.max_players, g.playtime,
                    COUNT(DISTINCT c.id) AS copies,
                    COUNT(DISTINCT CASE WHEN c.lendable = 1 THEN c.id END) AS lendable,
                    COUNT(DISTINCT CASE WHEN c.lendable = 1 AND l.id IS NULL AND h.id IS NULL THEN c.id END) AS available,
                    MIN(l.due_at) AS next_due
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
            'SELECT l.*, m.name AS member_name, c.game_id
             FROM ' . MAUS_DB::table('loans') . ' l
             JOIN ' . MAUS_DB::table('members') . ' m ON m.id = l.member_id
             JOIN ' . MAUS_DB::table('copies') . ' c ON c.id = l.copy_id
             WHERE l.copy_id = %d AND l.returned_at IS NULL
             ORDER BY l.checked_out_at DESC LIMIT 1',
            $copy_id
        )) ?: null;
    }
}
