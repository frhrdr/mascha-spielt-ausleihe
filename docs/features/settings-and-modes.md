# Settings, beta mode and reset

[← Index](README.md)

## Settings

All rule values live in one array at the top of `plugin/mascha-ausleihe/includes/class-settings.php` (D9). There is no settings page: change the value, then deploy.

| Setting | Value | Meaning |
|---|---|---|
| `beta_mode` | `true` | Banner on every member page asking for feedback (see below) |
| `loan_period_days` | 28 | Loan period; also what each renewal adds |
| `max_renewals` | 2 | Renewals per loan |
| `max_concurrent_loans` | 10 | Games a member may have at once (borrowing by scan); also the limit of simultaneous 3-hour pickup reservations |
| `reservation_hold_days` | 7 | How long a returned copy is held for the first in the queue |
| `pickup_hold_hours` | 3 | How long a pickup reservation holds a copy that is on the shelf |
| `reminder_days_before_due` | 7 | First reminder this many days before the due date; renewing opens at the same moment |
| `overdue_reminder_days` | 7 | Interval of overdue reminders |
| `mail_from_hour`, `mail_until_hour` | 8, 20 | Background-job emails only between these hours (local time) |
| `login_link_minutes` | 15 | Validity of a sign-in link |
| `session_days` | 30 | How long a member stays signed in |
| `welcome_link_days` | 7 | Validity of the link in the welcome email |
| `qr_base_url` | `https://machbarschaft-suedstadt.de` | Address in the QR codes; always the live site |
| `sticker_owner_lines` | 3 lines | Club name and address at the bottom of each sticker |

Texts of the member pages and emails are in `class-i18n.php` (German and English side by side).

## Beta mode

Since 2026-11-02 the app runs as a **beta**: loans are real, and with `beta_mode = true` every member page shows "Beta-Version: Klappt etwas nicht wie erwartet, sag es uns bitte über „Feedback geben“ unten auf der Seite." Emails are not marked. To end the beta, set `beta_mode` to `false` and deploy; the feedback link stays. (An earlier plan for a trial without real loans and a reset afterwards was dropped, see `docs/design.md` §11.9.)

## Reset

WP admin → **Ausleihe → Reset** deletes **all usage data** in one go: loans, reservations, problem reports, members, sign-in sessions and unused sign-in links; feedback only if ticked.

It keeps games, copies, their codes and own titles, sticker print dates, WordPress users and settings, so printed stickers keep working. It shows the current row counts and only runs after typing `RESET`.

Since loans are real, a reset on the live site would lose who has which game. Make a database backup in the IONOS control panel first. On the local test site it is the quick way to start over (see `docs/local-testing.md`).
