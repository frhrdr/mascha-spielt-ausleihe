# Emails and the background job

[← Index](README.md)

## Every email

All emails are plain text in the recipient's language, sent with WordPress's `wp_mail` from the site's sending address.

| Email | To | When |
|---|---|---|
| Sign-in link | the member | they request one (15 minutes, single use) |
| Welcome | the member | staff send it (7-day link) |
| Reminder: due in a week | the borrower | 7 days before the due date; renewing opens now |
| Reminder: due today | the borrower | on the due date (also the first overdue email if runs were missed) |
| Reminder: overdue | the borrower | every 7 days after the due-date email while overdue |
| Held for you | the member | a returned copy is held for them (queue reservation); different text for new members |
| Reservation expired | the member | their 7-day hold ran out; the game goes to the next person |
| Overdue summary | staff who chose it | Mondays, if any loan is overdue |
| Found on the shelf | staff who chose it | a member closed someone else's loan |
| Problem reported | staff who chose it | a member reported missing parts or damage |
| Feedback | staff who chose it | a member sent feedback |
| Cancellation requested | admins who chose it | a team member asks to cancel a loan |

"Staff who chose it": each team member and admin picks these on **Benachrichtigungen**; until they do, admins get all of them and team members none ([details](roles-and-rights.md#notification-settings)). Pickup reservations send no emails. Inactive members get none.

## Background job

An hourly WordPress cron event (`maus_jobs`):

1. Expire holds that ran out (any time of day): the member gets "Reservierung abgelaufen" (queue holds only), the copy goes to the next in line.
2. Between **8:00 and 20:00** (`mail_from_hour`, `mail_until_hour`, D11): send the three reminder kinds.
3. Mondays in that window: the overdue summary to the staff who chose it, once per week.

Late, missing or doubled runs are harmless: every reminder is recorded on the loan before it is sent (`reminded_before_at`, `reminded_due_at`, `reminded_overdue_at`), and a lock stops two runs at the same time. Renewing or correcting a loan resets its reminders.

Emails triggered by someone's action (sign-in, "held for you" after a return, admin notices) go out immediately, at any hour.

## The cron pinger

On the live host WordPress's own cron is switched off (`DISABLE_WP_CRON`) and there is no system crontab. A job on **cron-job.org** calls `https://machbarschaft-suedstadt.de/wp-cron.php?doing_wp_cron` every 15 minutes, which runs due WordPress events, including this one.

To check it: WP admin → **Ausleihe** overview → **Background job** shows the last and next run and warns if the last run is more than 3 hours ago. **Run now** runs the job at once, sending emails at any time of day (for testing). On the local test site WordPress cron runs on page loads.
