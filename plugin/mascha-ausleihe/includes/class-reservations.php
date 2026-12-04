<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Reservations per game (design §5.4, D5, D12). Any copy will do. Two kinds:
 *
 * queue  – the game is not available: wait in line; a returned copy is then
 *          held for reservation_hold_days (with an email)
 * pickup – a copy is on the shelf right now: it is held at once for
 *          pickup_hold_hours, so the member can come and get it (no emails)
 *
 * waiting   → in the queue
 * held      → a returned copy (held_copy_id) is kept for the member until hold_until;
 *             only they (or an admin for them) can borrow it
 * fulfilled → the member borrowed a copy of the game
 * expired   → the hold ran out; the copy goes to the next in the queue
 * cancelled → the member or an admin withdrew it
 *
 * Methods that change state return true or an error key ('err_<key>').
 */
final class MAUS_Reservations {

    private const ACTIVE = "('waiting','held')";

    /** The member's waiting or held reservation for the game. */
    public static function active_for(int $game_id, int $member_id): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . MAUS_DB::table('reservations') . ' WHERE game_id = %d AND member_id = %d AND status IN ' . self::ACTIVE,
            $game_id, $member_id
        )) ?: null;
    }

    /** The hold on this copy that has not run out, with the member's name. */
    public static function hold_on(int $copy_id): ?object {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            'SELECT r.*, m.name AS member_name FROM ' . MAUS_DB::table('reservations') . ' r
             JOIN ' . MAUS_DB::table('members') . " m ON m.id = r.member_id
             WHERE r.held_copy_id = %d AND r.status = 'held' AND r.hold_until > %s",
            $copy_id, gmdate('Y-m-d H:i:s')
        )) ?: null;
    }

    /** Waiting reservations for the game, first in line first, with member names. */
    public static function queue(int $game_id): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT r.*, m.name AS member_name FROM ' . MAUS_DB::table('reservations') . ' r
             JOIN ' . MAUS_DB::table('members') . " m ON m.id = r.member_id
             WHERE r.game_id = %d AND r.status = 'waiting' ORDER BY r.created_at, r.id",
            $game_id
        ));
    }

    /** 1-based place in the queue of a waiting reservation. */
    public static function position(object $reservation): int {
        global $wpdb;
        return 1 + (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . MAUS_DB::table('reservations') . "
             WHERE game_id = %d AND status = 'waiting' AND (created_at < %s OR (created_at = %s AND id < %d))",
            $reservation->game_id, $reservation->created_at, $reservation->created_at, $reservation->id
        ));
    }

    /** Somebody is waiting for the game, so loans of it cannot be renewed (§5.4). */
    public static function has_waiting(int $game_id): bool {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare(
            'SELECT 1 FROM ' . MAUS_DB::table('reservations') . " WHERE game_id = %d AND status = 'waiting' LIMIT 1",
            $game_id
        ));
    }

    /** Error key if a hold on the copy keeps $member_id from borrowing it, else null. */
    public static function blocks(object $copy, int $member_id): ?string {
        $hold = self::hold_on((int) $copy->id);
        return $hold && (int) $hold->member_id !== $member_id ? 'reserved' : null;
    }

    /**
     * Copies of the game that could be borrowed right now: lendable, not
     * retired, not on loan and not held for anyone.
     */
    public static function available_copies(int $game_id): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT c.* FROM ' . MAUS_DB::table('copies') . ' c
             WHERE c.game_id = %d AND c.retired = 0 AND c.lendable = 1
               AND NOT EXISTS (SELECT 1 FROM ' . MAUS_DB::table('loans') . ' l WHERE l.copy_id = c.id AND l.returned_at IS NULL)
               AND NOT EXISTS (SELECT 1 FROM ' . MAUS_DB::table('reservations') . " r WHERE r.held_copy_id = c.id AND r.status = 'held' AND r.hold_until > %s)",
            $game_id, gmdate('Y-m-d H:i:s')
        ));
    }

    /** Whether the member may reserve the game now; null means yes, else the error key. */
    public static function cannot_reserve(object $copy, object $member): ?string {
        global $wpdb;
        if ($copy->retired || !$copy->lendable) {
            return 'not_lendable';
        }
        if (self::active_for((int) $copy->game_id, (int) $member->id)) {
            return 'already_reserved';
        }
        if (self::borrowing((int) $copy->game_id, (int) $member->id)) {
            return 'already_borrowing';
        }
        return self::available_copies((int) $copy->game_id) ? 'available_now' : null;
    }

    /** Queue reservation from the copy page (only offered when no copy is available). @return true|string */
    public static function reserve(object $copy, object $member) {
        $why = self::cannot_reserve($copy, $member);
        return $why ?: self::reserve_game((int) $copy->game_id, $member);
    }

    /**
     * Reserve a game from the games list: a pickup hold on an available copy,
     * or a place in the queue when none is available. @return true|string
     */
    public static function reserve_game(int $game_id, object $member) {
        global $wpdb;
        $lendable = (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . MAUS_DB::table('copies') . ' WHERE game_id = %d AND retired = 0 AND lendable = 1', $game_id
        ));
        if (!$lendable) {
            return 'not_lendable';
        }
        if (self::active_for($game_id, (int) $member->id)) {
            return 'already_reserved';
        }
        if (self::borrowing($game_id, (int) $member->id)) {
            return 'already_borrowing';
        }
        $available = self::available_copies($game_id);
        // At most as many pickups at once as one can borrow; current loans do not count, they may come back in the same visit.
        if ($available && self::pickups_held((int) $member->id) >= MAUS_Settings::get('max_concurrent_loans')) {
            return 'pickup_limit';
        }
        foreach ($available as $copy) {
            if (self::pickup_hold($copy, $member)) {
                return true;
            }
        }
        // Nothing on the shelf (or just taken by someone else): join the queue.
        $ok = $wpdb->insert(MAUS_DB::table('reservations'), [
            'game_id'    => $game_id,
            'member_id'  => $member->id,
            'status'     => 'waiting',
            'kind'       => 'queue',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return $ok ? true : 'failed';
    }

    /** Holds the copy for the member if it is still free; the row lock stops two members getting the same copy. */
    private static function pickup_hold(object $copy, object $member): bool {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        $wpdb->query($wpdb->prepare('SELECT id FROM ' . MAUS_DB::table('copies') . ' WHERE id = %d FOR UPDATE', $copy->id));
        if (MAUS_Copies::open_loan((int) $copy->id) || self::hold_on((int) $copy->id)) {
            $wpdb->query('ROLLBACK');
            return false;
        }
        $now = time();
        $ok = $wpdb->insert(MAUS_DB::table('reservations'), [
            'game_id'      => $copy->game_id,
            'member_id'    => $member->id,
            'status'       => 'held',
            'kind'         => 'pickup',
            'created_at'   => gmdate('Y-m-d H:i:s', $now),
            'held_copy_id' => $copy->id,
            'hold_until'   => gmdate('Y-m-d H:i:s', $now + MAUS_Settings::get('pickup_hold_hours') * HOUR_IN_SECONDS),
        ]);
        $wpdb->query($ok ? 'COMMIT' : 'ROLLBACK');
        return (bool) $ok;
    }

    /** Pickup holds of the member that have not run out. */
    public static function pickups_held(int $member_id): int {
        global $wpdb;
        return (int) $wpdb->get_var($wpdb->prepare(
            'SELECT COUNT(*) FROM ' . MAUS_DB::table('reservations') . " WHERE member_id = %d AND kind = 'pickup' AND status = 'held' AND hold_until > %s",
            $member_id, gmdate('Y-m-d H:i:s')
        ));
    }

    private static function borrowing(int $game_id, int $member_id): bool {
        global $wpdb;
        return (bool) $wpdb->get_var($wpdb->prepare(
            'SELECT 1 FROM ' . MAUS_DB::table('loans') . ' l JOIN ' . MAUS_DB::table('copies') . ' c ON c.id = l.copy_id
             WHERE c.game_id = %d AND l.member_id = %d AND l.returned_at IS NULL LIMIT 1',
            $game_id, $member_id
        ));
    }

    /** The member withdraws their own, or an admin any. A held copy goes to the next in line. @return true|string */
    public static function cancel(int $reservation_id, object $by) {
        global $wpdb;
        $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MAUS_DB::table('reservations') . ' WHERE id = %d', $reservation_id));
        if (!$r || ((int) $r->member_id !== (int) $by->id && !MAUS_Members::is_staff($by))) {
            return 'not_allowed';
        }
        if (!self::close($r, 'cancelled')) {
            return 'reservation_gone';
        }
        if ($r->status === 'held' && $r->held_copy_id) {
            self::assign_copy((int) $r->held_copy_id);
        }
        return true;
    }

    /**
     * Call when a copy may have become free (returned, loan cancelled, hold
     * ended). Holds it for the first in the queue and emails them.
     * Returns the new hold, or null.
     */
    public static function assign_copy(int $copy_id): ?object {
        global $wpdb;
        $copy = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MAUS_DB::table('copies') . ' WHERE id = %d', $copy_id));
        if (!$copy || $copy->retired || !$copy->lendable || MAUS_Copies::open_loan($copy_id) || self::hold_on($copy_id)) {
            return null;
        }
        foreach (self::queue((int) $copy->game_id) as $next) {
            $now = time();
            // Claim atomically, so two runs cannot hold the same reservation twice.
            $claimed = $wpdb->query($wpdb->prepare(
                'UPDATE ' . MAUS_DB::table('reservations') . " SET status = 'held', held_copy_id = %d, hold_until = %s, notified_at = %s
                 WHERE id = %d AND status = 'waiting'",
                $copy_id, gmdate('Y-m-d H:i:s', $now + MAUS_Settings::get('reservation_hold_days') * DAY_IN_SECONDS), gmdate('Y-m-d H:i:s', $now), $next->id
            ));
            if ($claimed === 1) {
                $hold = self::hold_on($copy_id);
                $member = MAUS_Members::find((int) $next->member_id);
                if ($hold && $member) {
                    MAUS_Mail::hold_ready($member, MAUS_Copies::find_by_code($copy->qr_code), $hold);
                }
                return $hold;
            }
        }
        return null;
    }

    /**
     * After a loan was created: the borrower's reservation for the game is
     * fulfilled. If it held a different copy, that copy goes to the next in line.
     */
    public static function on_borrow(object $copy, int $member_id): void {
        $r = self::active_for((int) $copy->game_id, $member_id);
        if (!$r || !self::close($r, 'fulfilled')) {
            return;
        }
        if ($r->status === 'held' && $r->held_copy_id && (int) $r->held_copy_id !== (int) $copy->id) {
            self::assign_copy((int) $r->held_copy_id);
        }
    }

    /** Background job: holds that ran out expire and their copies move on. Tolerates late and double runs. */
    public static function expire_holds(): void {
        global $wpdb;
        $due = $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM ' . MAUS_DB::table('reservations') . " WHERE status = 'held' AND hold_until <= %s",
            gmdate('Y-m-d H:i:s')
        ));
        foreach ($due as $r) {
            if (!self::close($r, 'expired')) {
                continue; // another run got it
            }
            // Pickup holds just end (D12); a queue hold tells the member it went to the next person.
            $member = MAUS_Members::find((int) $r->member_id);
            if ($r->kind === 'queue' && $member && (int) $member->active) {
                $game = $wpdb->get_var($wpdb->prepare('SELECT name FROM ' . MAUS_DB::table('games') . ' WHERE id = %d', $r->game_id));
                MAUS_Mail::hold_expired($member, (string) $game);
            }
            self::assign_copy((int) $r->held_copy_id);
        }
    }

    /** The member's waiting and held reservations with game name and held copy code. */
    public static function for_member(int $member_id): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            'SELECT r.*, ' . MAUS_Copies::NAME_SQL . ' AS name, c.qr_code AS held_code, c.label AS held_label FROM ' . MAUS_DB::table('reservations') . ' r
             JOIN ' . MAUS_DB::table('games') . ' g ON g.id = r.game_id
             LEFT JOIN ' . MAUS_DB::table('copies') . ' c ON c.id = r.held_copy_id
             WHERE r.member_id = %d AND r.status IN ' . self::ACTIVE . ' ORDER BY r.status = \'held\' DESC, r.created_at',
            $member_id
        ));
    }

    /** Moves an active reservation to a final status; false if it was not active any more. */
    private static function close(object $r, string $status): bool {
        global $wpdb;
        return $wpdb->query($wpdb->prepare(
            'UPDATE ' . MAUS_DB::table('reservations') . ' SET status = %s, closed_at = %s WHERE id = %d AND status = %s',
            $status, gmdate('Y-m-d H:i:s'), $r->id, $r->status
        )) === 1;
    }
}
