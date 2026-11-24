# Testing the plugin locally

How to run and test the Ausleihe plugin on the Mac before deploying it. Checked on 2026-11-24.

## What is set up

| Part | Where |
|---|---|
| Local site | **Local** app (LocalWP), site **maschaspielt**, files in `~/Code/Local Sites/maschaspielt` |
| WordPress | `app/public` in that folder; Apache, MySQL 8, PHP 8.3, single site |
| Plugin | `app/public/wp-content/plugins/mascha-ausleihe` is a **symlink** to `plugin/mascha-ausleihe` in this repo, so every edit applies at once (reload the page) |
| Database | name `local`, user `root`, password `root`, table prefix `wp_`; plugin tables are `wp_maus_*` |
| Email | Nothing leaves the Mac: **Mailpit** in Local catches every email |
| PHP errors | `~/Code/Local Sites/maschaspielt/logs/php/error.log` |

## Start

1. Open the **Local** app, select **maschaspielt**, press **Start site**.
2. **WP admin:** **WP Admin** button in Local, or `http://maschaspielt.local/wp-admin`. The plugin is under **Ausleihe** in the left menu.
   - User **`admin`**, password **`admin`** (email `dev-email@wpengine.local`). This is only for the local site on this Mac; never use it on the live site.
   - Without the password: turn on **One-click admin** (user `admin`) in the site's Overview in Local, then the WP Admin button signs you in. Or reset it: **Lost your password?** on `wp-login.php`, the email lands in Mailpit. Or in Local's **Open site shell**: `wp user update admin --prompt=user_pass`.
3. **Member pages:** `http://maschaspielt.local/ausleihe`. A copy's page is `http://maschaspielt.local/c/<code>`.
4. **Mailpit:** in Local, open the site's **Tools** tab → **Mailpit** → **Open Mailpit**.

## Test data

If the tables are empty (or after **Ausleihe → Reset**):

1. **Catalog:** **Ausleihe → CSV import**, upload a BGG export (e.g. `~/Downloads/collection.csv`), check the preview, **Apply**. To get a fresh export: BGG website → your collection → **Export** as CSV.
2. **Members:** **Ausleihe → Members** → import `docs/sample-data/members-sample.csv`: 12 fictional members, 2 admins, 5 trusted, 5 new, German and English. The addresses don't need to be real, because Mailpit catches all mail.
   - Use the version from git: `git checkout docs/sample-data/members-sample.csv` (a local edit with real addresses should never be committed).
   - The CSV must be a real CSV: in Numbers **File → Export To → CSV…** (Unicode UTF-8), not "Save as" with a `.csv` name.
   - `members-sample-semicolon-with-errors.csv` tests the update path and the error messages.

## Sign in as a member

1. Open `http://maschaspielt.local/ausleihe/login`, enter a member's address, **Link senden**.
2. Open the email in Mailpit and click the link, then **Anmelden**.
3. To be another member at the same time, use a private window or a second browser (each keeps its own session).

An admin member (role `admin` in the CSV) also sees **Mitglieder verwalten**, **Gemeldete Probleme** and the desk-flow buttons on copy pages.

## Tricks for testing

| To test | Do this |
|---|---|
| A specific copy | Copy its code from **Ausleihe → Catalog** and open `/c/<code>` (the stickers point to the live domain, so scanning one opens the live site, not Local) |
| Renewing, reminders, overdue | As an admin member, open the copy → **Ausleihe korrigieren** → set a due date (e.g. in 5 days, today, 8 days ago) |
| Reminder emails and expired holds now | **Ausleihe** overview → **Background job** → **Run now** (sends emails at any time of day). On Local WP-Cron also runs by itself on page loads |
| A hold that ran out | In Adminer, set `hold_until` of the row in `wp_maus_reservations` to a past time, then reload the games list or press **Run now** |
| Limits (10 loans, 10 pickups) | Temporarily lower `max_concurrent_loans` in `includes/class-settings.php`, and set it back afterwards |
| Phone layout | Chrome: `⌥⌘I`, then `⇧⌘M` and pick a phone. Safari: Develop → Enter Responsive Design Mode |
| On a real phone | Local → site overview → **Live Link** (needs a free Local account). Sign-in links in Mailpit start with `http://maschaspielt.local`; replace that part with the Live Link address before opening the link on the phone |
| Sticker layout | **Ausleihe → Stickers** → **Open printable sheets**; print at 100 %, margins none |
| Start over | **Ausleihe → Reset** (type `RESET`), then import the members again. Keeps the catalog |

## Look into the database

Local → site → **Database** tab → **Open Adminer**. **SQL command** runs queries, e.g. all open loans:

```sql
SELECT l.id, c.qr_code, g.name, m.name AS member, l.due_at
FROM wp_maus_loans l
JOIN wp_maus_copies c ON c.id = l.copy_id
JOIN wp_maus_games g ON g.id = c.game_id
JOIN wp_maus_members m ON m.id = l.member_id
WHERE l.returned_at IS NULL;
```

All times in the plugin tables are **UTC** (one or two hours behind German time).

## When something is wrong

| Symptom | Fix |
|---|---|
| `/ausleihe` or `/c/<code>` shows a WordPress 404 | WP admin → **Settings → Permalinks**: anything but "Plain", then **Save** (this also refreshes the URL rules) |
| "Ausleihe" missing in WP admin | **Plugins**: is "Mascha spielt – Ausleihe" active? Is the symlink still there (`ls -la "$HOME/Code/Local Sites/maschaspielt/app/public/wp-content/plugins"`)? |
| White page or "critical error" | Read the end of `logs/php/error.log` in the site folder |
| No email arrives | Look in Mailpit, not in your real inbox. Sign-in links are limited to 3 per address and 10 per IP per 15 minutes |
| A new database column is missing | The plugin updates its tables on the next page load when `MAUS_DB::VERSION` changes; reload any page. In Adminer, `wp_options` → `maus_db_version` shows the current version |

## Recreate the setup from scratch

Only needed on a new Mac or if the site is gone:

1. In Local: **+** → **Create a new site** → name `maschaspielt` → **Custom**: PHP 8.3, Apache, MySQL 8.0 → any admin user.
2. Link the plugin (adjust the path if the repo lives elsewhere):

   ```sh
   ln -s ~/Code/mascha-spielt-ausleihe/plugin/mascha-ausleihe \
     "$HOME/Code/Local Sites/maschaspielt/app/public/wp-content/plugins/mascha-ausleihe"
   ```

3. WP admin → **Plugins** → activate **Mascha spielt – Ausleihe**. This creates the `wp_maus_*` tables.
4. **Settings → Permalinks** → "Post name" → **Save**.
5. Import the test data (see above).

## Related

- Deploying to the live site: `tools/deploy.sh`, see `docs/design.md` §11.2 and §11.9.
- Building the members' manual: `uv run docs/anleitung/anleitung-spieleausleihe.py`.
