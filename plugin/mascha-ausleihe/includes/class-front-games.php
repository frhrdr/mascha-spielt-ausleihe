<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * /ausleihe/spiele: all games with availability, a search and a reserve
 * button per game, for every signed-in member (D12). Laid out like the
 * member list. A game on the shelf right now gets a pickup hold
 * (pickup_hold_hours); a game that is not available gets a queue place.
 */
final class MAUS_Front_Games {

    private const ERRORS = ['not_lendable', 'already_reserved', 'already_borrowing', 'pickup_limit', 'not_allowed', 'reservation_gone', 'failed'];

    public static function page(bool $post): void {
        $m = MAUS_Auth::current_member();
        if (!$m) {
            MAUS_Front::go('/ausleihe/login?next=' . rawurlencode('/ausleihe/spiele'));
        }
        // Holds that just ran out go to the queue first, so the list is accurate without waiting for the hourly job.
        MAUS_Reservations::expire_holds();
        if ($post) {
            self::action($m);
        }
        $l = $m->language;
        $query = mb_substr(trim((string) wp_unslash($_GET['q'] ?? '')), 0, 100);

        $loans = [];
        foreach (MAUS_Loans::open_for_member((int) $m->id) as $loan) {
            $loans[(int) $loan->game_id] = $loan;
        }
        $reservations = [];
        foreach (MAUS_Reservations::for_member((int) $m->id) as $r) {
            $reservations[(int) $r->game_id] = $r;
        }

        // A game shows its copies' own titles (e.g. German) when they have any, else the BGG name.
        $games = MAUS_Copies::games_overview();
        foreach ($games as $g) {
            $g->display = $g->titles ? implode(' / ', explode('|', $g->titles)) : $g->name;
        }
        usort($games, fn($a, $b) => strnatcasecmp($a->display, $b->display));
        $counts = ['all' => count($games), 'available' => 0, 'mine' => 0, 'expansion' => 0];
        $rows = '';
        foreach ($games as $g) {
            $id = (int) $g->id;
            $tags = [];
            if ((int) $g->available > 0) {
                $tags[] = 'available';
            }
            if (isset($loans[$id]) || isset($reservations[$id])) {
                $tags[] = 'mine';
            }
            if ($g->type === 'expansion') {
                $tags[] = 'expansion';
            }
            foreach ($tags as $tag) {
                $counts[$tag]++;
            }

            $facts = [];
            if ($g->type === 'expansion') {
                $facts[] = MAUS_I18n::t('expansion', $l);
            }
            if ($g->min_players) {
                $facts[] = MAUS_I18n::t('players', $l, $g->min_players . ($g->max_players && $g->max_players !== $g->min_players ? '–' . $g->max_players : ''));
            }
            if ($g->playtime) {
                $facts[] = MAUS_I18n::t('minutes', $l, $g->playtime);
            }

            [$status, $class, $button] = self::status($g, $loans[$id] ?? null, $reservations[$id] ?? null, $m);
            $rows .= '<tr id="g-' . $id . '" data-search="' . esc_attr(mb_strtolower($g->display . ' ' . $g->name)) . '" data-tags="' . esc_attr(implode(' ', $tags)) . '">'
                . '<td><strong>' . esc_html($g->display) . '</strong>'
                . ($g->display !== $g->name ? '<br><span class="muted">' . esc_html(MAUS_I18n::t('bgg_name', $l, $g->name)) . '</span>' : '')
                . ($facts ? '<br><span class="muted">' . esc_html(implode(' · ', $facts)) . '</span>' : '')
                . '<br><span class="' . $class . '">' . $status . '</span></td>'
                . '<td class="act">' . $button . '</td></tr>';
        }

        $chips = [];
        foreach ($counts as $tag => $n) {
            $chips[$tag] = MAUS_I18n::t('games_chip_' . $tag, $l) . ' ' . $n;
        }
        $head = '<th>' . esc_html(MAUS_I18n::t('games_col_game', $l)) . '</th><th></th>';

        // One form around the table: each button posts its own game or reservation id.
        $body = '<form method="post" action="' . esc_url(home_url('/ausleihe/spiele')) . '">'
            . '<input type="hidden" name="csrf" value="' . esc_attr(MAUS_Auth::csrf_token()) . '">'
            . '<input type="hidden" name="q" id="list-q" value="' . esc_attr($query) . '">'
            . MAUS_Front::filter_table($l, MAUS_I18n::t('games_search', $l), $chips, $head, $rows, $counts['all'], $query, self::notice($m))
            . '</form>'
            . '<p class="muted">' . esc_html(MAUS_I18n::t('games_hint', $l, MAUS_Settings::get('pickup_hold_hours'), MAUS_Settings::get('reservation_hold_days'))) . '</p>';
        MAUS_Front::page($l, MAUS_I18n::t('games_title', $l), $body);
    }

    /** @return array{0: string, 1: string, 2: string} status HTML, its CSS class, button HTML */
    private static function status(object $g, ?object $loan, ?object $r, object $m): array {
        $l = $m->language;
        $id = (int) $g->id;
        $cancel = fn(object $r) => '<button class="chip" name="cancel" value="' . (int) $r->id . '" onclick="return confirm(' . esc_attr(wp_json_encode(MAUS_I18n::t('cancel_reservation_confirm', $l))) . ')">'
            . esc_html(MAUS_I18n::t('games_cancel', $l)) . '</button>';

        if ($loan) {
            return [esc_html(MAUS_I18n::t('games_mine_loan', $l, MAUS_Front::date($loan->due_at, $l))), 'ok-text', ''];
        }
        if ($r && $r->status === 'held') {
            $until = MAUS_Front::until($r->hold_until, $l, $r->kind === 'pickup');
            $text = MAUS_I18n::t($m->role === 'new' ? 'games_held_mine_new' : 'games_held_mine', $l, $until);
            $link = $r->held_code ? ' <a href="' . esc_url(home_url('/c/' . $r->held_code)) . '">' . esc_html($r->held_code) . '</a>' : '';
            return [esc_html($text) . $link, 'ok-text', $cancel($r)];
        }
        if ($r) {
            return [esc_html(MAUS_I18n::t('reserved_position', $l, MAUS_Reservations::position($r))), 'ok-text', $cancel($r)];
        }
        if (!(int) $g->lendable) {
            return [esc_html(MAUS_I18n::t('status_onsite', $l)), 'muted', ''];
        }
        if ((int) $g->available > 0) {
            return [esc_html(MAUS_I18n::t('games_available', $l, (int) $g->available, (int) $g->lendable)), 'ok-text',
                '<button class="chip" name="reserve" value="' . $id . '">' . esc_html(MAUS_I18n::t('games_pickup', $l, MAUS_Settings::get('pickup_hold_hours'))) . '</button>'];
        }
        $text = $g->next_due
            ? MAUS_I18n::t('games_on_loan', $l, MAUS_Front::date($g->next_due, $l))
            : MAUS_I18n::t('games_held_other', $l);
        return [esc_html($text), 'late', '<button class="chip" name="reserve" value="' . $id . '">' . esc_html(MAUS_I18n::t('reserve', $l)) . '</button>'];
    }

    /** Reserve or cancel, then back to the same row with the search kept (POST → redirect → GET). */
    private static function action(object $m): void {
        $q = mb_substr(trim((string) wp_unslash($_POST['q'] ?? '')), 0, 100);
        $back = '/ausleihe/spiele?' . ($q !== '' ? 'q=' . rawurlencode($q) . '&' : '');
        if (!MAUS_Auth::csrf_ok((string) ($_POST['csrf'] ?? ''))) {
            MAUS_Front::go('/ausleihe/spiele');
        }
        if (isset($_POST['reserve'])) {
            $game = (int) $_POST['reserve'];
            $result = MAUS_Reservations::reserve_game($game, $m);
            MAUS_Front::go($back . ($result === true ? 'done=reserved&g=' . $game : 'err=' . $result) . '#g-' . $game);
        }
        if (isset($_POST['cancel'])) {
            $result = MAUS_Reservations::cancel((int) $_POST['cancel'], $m);
            MAUS_Front::go($back . ($result === true ? 'done=cancelled' : 'err=' . $result));
        }
        MAUS_Front::go('/ausleihe/spiele');
    }

    /** Shown inside the pinned bar, so it is visible after jumping to the row. */
    private static function notice(object $m): string {
        $l = $m->language;
        $err = (string) ($_GET['err'] ?? '');
        if (in_array($err, self::ERRORS, true)) {
            return '<p class="warn">' . esc_html(MAUS_I18n::t('err_' . $err, $l, MAUS_Settings::get('max_concurrent_loans'), MAUS_Settings::get('pickup_hold_hours'))) . '</p>';
        }
        $done = (string) ($_GET['done'] ?? '');
        if ($done === 'cancelled') {
            return '<p class="ok">' . esc_html(MAUS_I18n::t('done_reservation_cancelled', $l)) . '</p>';
        }
        if ($done === 'reserved') {
            $r = MAUS_Reservations::active_for((int) ($_GET['g'] ?? 0), (int) $m->id);
            if (!$r) {
                return '';
            }
            $text = $r->status === 'held'
                ? MAUS_I18n::t($m->role === 'new' ? 'done_pickup_new' : 'done_pickup', $l, MAUS_Front::until($r->hold_until, $l, true))
                : MAUS_I18n::t('done_reserved', $l);
            return '<p class="ok">' . esc_html($text) . '</p>';
        }
        return '';
    }
}
