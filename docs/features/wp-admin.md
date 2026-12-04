# WP admin

[← Index](README.md)

The **Ausleihe** menu in WP admin needs a WordPress login with the `manage_options` capability. Day-to-day work of the lending team (loans, reservations, members, problem reports) happens on the member pages instead; the WP admin pages are mostly lists and setup. Admin texts are in English.

| Page | What it does |
|---|---|
| **Ausleihe** (overview) | Counts of games and copies, open and overdue loans, open problem reports (with links). **Background job**: last and next run, **Run now** ([details](emails-and-background-job.md)) |
| **Catalog** | All copies with code, name (BGG name underneath if the copy has an own title), copy number, type, year, players, playing time, lendable, active/retired. Filters: All, Expansions, Duplicates, Retired. Search by name, title or code. Tick copies → **Print selected stickers** |
| **Loans** | Open, overdue (due date in red) or the latest 500 returned loans: borrower, dates, renewals, who returned it if not the borrower, completeness answer. Codes link to the copy page, where loans are changed |
| **Reservations** | All waiting and held reservations: game, member, kind (queue or 3-hour pickup), status, held copy, held until. Read-only |
| **Issues** | Open or resolved problem reports with reporter, text, and for resolved ones when, by whom and what was done. Read-only ([details](problems-and-feedback.md)) |
| **Stickers** | Print sticker sheets ([details](stickers.md)) |
| **Copy codes** | Download the table of copy codes, or upload it to give the copies these codes ([details](catalog-and-copies.md#the-code-table-backup-and-transfer)) |
| **Members** | Member list with "Welcomed" date, and the member CSV import ([details](members-and-sign-in.md#member-csv-import-wp-admin)) |
| **CSV import** | BGG collection import ([details](catalog-and-copies.md#bgg-csv-import)) |
| **Feedback** | All feedback, newest first, **Download CSV** ([details](problems-and-feedback.md#feedback)) |
| **Reset** | Deletes all usage data ([details](settings-and-modes.md#reset)) |
