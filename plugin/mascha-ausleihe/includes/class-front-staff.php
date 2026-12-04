<?php

if (!defined('ABSPATH')) {
    exit;
}

/** Member pages only for staff (D13): notification settings, and cancellation requests for admins. */
final class MAUS_Front_Staff {

    /** /ausleihe/notifications: which staff emails this member gets. */
    public static function notifications_page(bool $post): void {
        $m = self::staff_or_leave('/ausleihe/notifications');
        $l = $m->language;
        if ($post) {
            if (MAUS_Auth::csrf_ok((string) ($_POST['csrf'] ?? ''))) {
                MAUS_Members::set_notifications($m, array_map('strval', (array) ($_POST['notify'] ?? [])));
                MAUS_Front::go('/ausleihe/notifications?done=1');
            }
            MAUS_Front::go('/ausleihe/notifications');
        }
        $boxes = '';
        foreach (MAUS_Members::notification_choices($m) as $category) {
            $boxes .= '<label class="check"><input type="checkbox" name="notify[]" value="' . esc_attr($category) . '"'
                . (MAUS_Members::wants($m, $category) ? ' checked' : '') . '> ' . esc_html(MAUS_I18n::t('notify_' . $category, $l)) . '</label>';
        }
        $body = (isset($_GET['done']) ? '<p class="ok">' . esc_html(MAUS_I18n::t('done_saved', $l)) . '</p>' : '')
            . '<p>' . esc_html(MAUS_I18n::t('notifications_intro', $l)) . '</p>'
            . ($m->notifications === null ? '<p class="muted">' . esc_html(MAUS_I18n::t(MAUS_Members::is_admin($m) ? 'notifications_default_admin' : 'notifications_default_team', $l)) . '</p>' : '')
            . '<form method="post" action="' . esc_url(home_url('/ausleihe/notifications')) . '">'
            . '<input type="hidden" name="csrf" value="' . esc_attr(MAUS_Auth::csrf_token()) . '">'
            . $boxes
            . '<button>' . esc_html(MAUS_I18n::t('save', $l)) . '</button></form>';
        MAUS_Front::page($l, MAUS_I18n::t('notifications_title', $l), $body);
    }

    /** /ausleihe/cancellations: admins decide the team's cancellation requests. */
    public static function cancellations_page(bool $post): void {
        $m = self::staff_or_leave('/ausleihe/cancellations');
        if (!MAUS_Members::is_admin($m)) {
            MAUS_Front::go('/ausleihe');
        }
        $l = $m->language;
        if ($post) {
            $result = 'failed';
            $loan = MAUS_Loans::find((int) ($_POST['loan'] ?? 0));
            if (MAUS_Auth::csrf_ok((string) ($_POST['csrf'] ?? '')) && $loan && $loan->returned_at === null) {
                $result = ($_POST['do'] ?? '') === 'approve' ? MAUS_Loans::cancel($loan, $m) : MAUS_Loans::reject_cancel($loan, $m);
            }
            MAUS_Front::go('/ausleihe/cancellations?' . ($result === true ? 'done=' . (($_POST['do'] ?? '') === 'approve' ? 'cancelled' : 'cancel_rejected') : 'err=1'));
        }
        $notice = '';
        if (isset($_GET['err'])) {
            $notice = '<p class="warn">' . esc_html(MAUS_I18n::t('err_failed', $l)) . '</p>';
        } elseif (in_array($_GET['done'] ?? '', ['cancelled', 'cancel_rejected'], true)) {
            $notice = '<p class="ok">' . esc_html(MAUS_I18n::t('done_' . $_GET['done'], $l)) . '</p>';
        }
        $requests = MAUS_Loans::cancel_requests();
        $list = $requests ? '<ul class="loans">' : '<p>' . esc_html(MAUS_I18n::t('no_cancel_requests', $l)) . '</p>';
        foreach ($requests as $r) {
            $list .= '<li><a href="' . esc_url(home_url('/c/' . $r->qr_code)) . '">' . esc_html(trim($r->name . ' ' . $r->label)) . '</a><br>'
                . '<span class="muted">' . esc_html(MAUS_I18n::t('cancel_request_line', $l, $r->member_name, MAUS_Front::date($r->checked_out_at, $l), (string) $r->requested_by_name, MAUS_Front::date($r->cancel_requested_at, $l))) . '</span><br>'
                . esc_html($r->cancel_reason)
                . MAUS_Front::button_form('/ausleihe/cancellations', 'approve', MAUS_I18n::t('cancel_approve', $l), ['loan' => $r->id], '', MAUS_I18n::t('cancel_loan_confirm', $l))
                . MAUS_Front::button_form('/ausleihe/cancellations', 'reject', MAUS_I18n::t('cancel_reject', $l), ['loan' => $r->id], 'secondary')
                . '</li>';
        }
        MAUS_Front::page($l, MAUS_I18n::t('cancel_requests_title', $l), $notice . $list . ($requests ? '</ul>' : ''));
    }

    private static function staff_or_leave(string $path): object {
        $m = MAUS_Auth::current_member();
        if (!$m) {
            MAUS_Front::go('/ausleihe/login?next=' . rawurlencode($path));
        }
        if (!MAUS_Members::is_staff($m)) {
            MAUS_Front::go('/ausleihe');
        }
        return $m;
    }
}
