# Members and sign-in

[← Index](README.md)

## Members

The app keeps its own small member list (not WordPress users): name, email, role (`new`, `trusted`, `team`, `admin`, see [roles-and-rights.md](roles-and-rights.md)), language (`de`, `en`), active flag, optional `external_id` for a future club database, and when the welcome email went out. Nobody can register themselves; staff add members (D4).

The member's language decides the language of their pages and emails. Before sign-in, an English browser gets English and every other browser German. **English** / **Deutsch** at the top of the sign-in page switches the language (`?lang=…`), and a member's emailed sign-in link opens the confirmation page in that member's language.

## Sign-in without passwords

1. On `/ausleihe/login` the member enters their email address and taps **Link senden**.
2. The app emails a sign-in link. It works **once** and for **15 minutes** (`login_link_minutes`).
3. Opening the link shows a page with an **Anmelden** button; only pressing it signs in. (Mail scanners that open links can therefore not use them up.)
4. The member stays signed in for **30 days** (`session_days`) on that browser.

Details:

- The answer is the same for unknown, inactive and valid addresses, so the page does not reveal who is a member.
- At most 3 links per address and 10 per IP address in 15 minutes.
- Only hashes of links and session cookies are stored. The session cookie is HttpOnly, SameSite=Lax and Secure on HTTPS.
- If a member opened a sticker link while signed out, the sign-in link brings them back to that copy (`next`, limited to the app's own pages).
- **Abmelden** on the start page signs out on that browser.

## Welcome email

Contains a sign-in link that is valid for **7 days** (`welcome_link_days`), single use like any sign-in link, and a short explanation of scanning. When it went out is stored (`welcomed_at`).

Ways to send it, on `/ausleihe/members`:

- tick **Willkommens-E-Mail … jetzt senden** when adding a member (ticked by default),
- **Willkommens-E-Mail senden** / **Erneut senden (neuer Anmelde-Link)** on a member's page,
- **An alle N senden** on the list (admins only): every active member who never got one (e.g. after a CSV import).

Inactive members get no emails.

## Managing members (staff)

`/ausleihe/members`, linked as **Mitglieder verwalten** from a staff member's start page. What team members and admins may change differs, see [roles-and-rights.md](roles-and-rights.md#staff-rights).

- **List:** table with name, email, role, language and number of borrowed games; inactive members last and dimmed. A bar pinned to the top holds a search box (name or email, filters while typing), quick filters **Alle / Nicht begrüßt / Mit Ausleihen**, and "shown / total".
- **Add** (`+ Mitglied hinzufügen`): name, email, role, language. The email must be unique.
- **Edit** (tap a name): same fields, plus the welcome email, the member's borrowed games, and access.
- **Deactivate** (admins): the member and their history stay, but all their sessions and unused sign-in links end, and they cannot sign in. The confirmation warns if they still have games. **Wieder aktivieren** undoes it.
- Team members only give the roles `new` and `trusted`, see existing email addresses read-only, and cannot deactivate anyone. Admins give every role.
- Nobody can change their own role, and an admin cannot deactivate themselves, so the club always keeps one admin.

## Member CSV import (WP admin)

**Ausleihe → Members** in WP admin imports a CSV with the columns `name, email, role, language, external_id` (only name and email required; role defaults to `new`, language to `de`). Comma or semicolon separated, UTF-8.

- Members are matched by email (lower case). The import adds and updates; it never deletes or deactivates anyone, and sends no emails.
- A preview shows new, changed and unchanged members and every rejected line with the reason, before **Apply**.
- Numbers or Excel files renamed to `.csv`, UTF-16 and other encodings are rejected with instructions (in Numbers: **File → Export To → CSV…**, Unicode UTF-8).

Sample files: `docs/sample-data/members-sample.csv` (12 fictional members) and `members-sample-semicolon-with-errors.csv`.
