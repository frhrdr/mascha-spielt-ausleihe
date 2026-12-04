# Ausleihe: feature documentation

What the lending app of Mascha spielt does, page by page and rule by rule. State: 2026-12-04 (plugin DB version 9, beta phase).

The app is the WordPress plugin `plugin/mascha-ausleihe` on machbarschaft-suedstadt.de. Members use it on their phones: they scan the QR sticker on a game box to borrow or return it, reserve games, and report problems. The lending team (admin members) manages members and corrects loans from the same phone pages; the catalog, stickers and lists are in WP admin.

## Contents

| File | What it covers |
|---|---|
| [roles-and-rights.md](roles-and-rights.md) | The four roles, what team members and admins may do, cancellation requests, notification settings |
| [members-and-sign-in.md](members-and-sign-in.md) | Roles, sign-in without passwords, sessions, welcome emails, managing members |
| [catalog-and-copies.md](catalog-and-copies.md) | Games and copies, the BGG CSV import, copy codes, copy numbers and own titles |
| [stickers.md](stickers.md) | The QR stickers: layout, printing, reprinting |
| [borrowing-and-returning.md](borrowing-and-returning.md) | The copy page, borrowing, renewing, returning, "found on the shelf", the admin desk flow |
| [reservations-and-games-list.md](reservations-and-games-list.md) | The games list, queue reservations, 3-hour pickup reservations, holds |
| [problems-and-feedback.md](problems-and-feedback.md) | Reporting missing parts or damage, resolving reports, the feedback form |
| [emails-and-background-job.md](emails-and-background-job.md) | Every email the app sends, reminders, the hourly job and the cron pinger |
| [wp-admin.md](wp-admin.md) | The pages under **Ausleihe** in WP admin |
| [settings-and-modes.md](settings-and-modes.md) | All settings in `class-settings.php`, beta mode, the reset |
| [data-model.md](data-model.md) | Database tables and what they hold |

Other documents: `docs/design.md` (design, decisions D1–D12, implementation status), `docs/local-testing.md` (running and testing the plugin on the Mac), `docs/anleitung/` (one-page German manual for members), `tools/deploy.sh` (deploying to the live site).

## Roles

| Role (`role`) | Shown as | Can do |
|---|---|---|
| `new` | neues Mitglied | Browse, see own loans, reserve, report problems, give feedback. Borrows **through the lending team**, not by scanning |
| `trusted` | Mitglied | Everything above, plus borrow, renew and return by scanning, and close a loan found on the shelf |
| `team` | Ausleihe-Team | Everything above, plus the desk flow (borrow and return for others, correct loans, request cancellations), queues, problem reports, copy titles, adding members, notification emails by choice |
| `admin` | Admin | Everything, plus giving the team and admin roles, changing email addresses, deactivating members, cancelling loans and deciding cancellation requests |

**Staff** means team members and admins. The full table of rights: [roles-and-rights.md](roles-and-rights.md). App roles are not WordPress users; WP admin (catalog, imports, stickers, lists) needs a WordPress login with the `manage_options` capability.

## Page map

Member pages (standalone mobile pages, German or English by the member's language):

| Address | Page | Who |
|---|---|---|
| `/ausleihe` | Start page: own loans and reservations, link to the games list; for staff links to problem reports, members and notifications, for admins also cancellation requests | signed in |
| `/ausleihe/spiele` | Games list with search and reserve buttons | signed in |
| `/c/<code>` | One copy (the sticker's QR code points here) | signed in |
| `/ausleihe/feedback` | Feedback form | signed in |
| `/ausleihe/issues` | Open problem reports | staff |
| `/ausleihe/notifications` | Notification settings | staff |
| `/ausleihe/cancellations` | Open cancellation requests | admins |
| `/ausleihe/members`, `/ausleihe/members/<id>`, `/ausleihe/members/new` | Member management | staff (some actions admins only) |
| `/ausleihe/login`, `/ausleihe/login/confirm`, `/ausleihe/logout` | Sign-in and sign-out | everyone |

Every page starts with the Mascha spielt logo top left, which links to the start page; during the beta a short notice beside it asks for feedback. Every signed-in page has a footer fixed to the bottom with **Feedback geben** and **Zur Übersicht** (plus page-specific back links).

The logo in the app is `plugin/mascha-ausleihe/assets/logo.png` (240 × 153 px, transparent outside the red shape, shown 80 px wide). The browser tab shows `assets/favicon.png` (64 × 64, the shape centred in a transparent square); `assets/apple-touch-icon.png` (180 × 180, white background) is the icon when a member adds the page to an iPhone home screen. All three are made from the original `docs/assets/logo-mascha-spielt.jpeg`.

WP admin: **Ausleihe** → Overview, Catalog, Loans, Reservations, Issues, Stickers, Copy codes, Members, CSV import, Feedback, Reset. See [wp-admin.md](wp-admin.md).

## Code map

| File (`plugin/mascha-ausleihe/includes/`) | Responsibility |
|---|---|
| `class-settings.php` | All rule values and settings in one place |
| `class-db.php` | Schema (`dbDelta`), version, reset |
| `class-auth.php` | Sign-in links, sessions, CSRF tokens |
| `class-members.php` | Members, member CSV import, welcome emails |
| `class-csv-import.php` | BGG collection CSV import |
| `class-copy-id.php` | Copy codes with check character |
| `class-copy-codes.php` | Code table download and upload (`data/copy-codes.csv`) |
| `class-copies.php` | Copy lookups, display names, games overview |
| `class-loans.php` | Borrow, renew, return, corrections, problem reports from returns |
| `class-reservations.php` | Queue and pickup reservations, holds |
| `class-issues.php` | Open problem reports, resolving |
| `class-feedback.php` | Feedback form and storage |
| `class-jobs.php` | Hourly background job |
| `class-mail.php` | Every email |
| `class-i18n.php` | German and English texts of the member pages and emails |
| `class-front.php` | Member pages: routing, start page, copy page, sign-in, shared layout |
| `class-front-games.php` | Games list |
| `class-front-members.php` | Member management pages |
| `class-front-staff.php` | Notification settings and cancellation requests |
| `class-admin.php` | WP admin pages |
| `class-stickers.php` | Sticker sheets |
