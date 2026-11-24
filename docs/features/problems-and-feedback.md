# Problem reports and feedback

[← Index](README.md)

## Reporting a problem

Missing parts or damage, per copy:

- **Fehlt etwas oder ist etwas kaputt?** on every copy page, for every member, or
- **Nein, es fehlt etwas oder ist kaputt** after a return (also marks that return as incomplete).

The member describes it in a short text (required). The report is stored and **all admins get an email**.

## Resolving (admin members)

On the member pages, so the admin who resolved it is always known:

- `/ausleihe/issues` (**Gemeldete Probleme (N offen)** on an admin's start page): all open reports, oldest first, with links to the copies,
- the copy page: that copy's open reports.

**Erledigt …** opens a dialog that repeats the report and asks **Was wurde gemacht?** (required). **Als erledigt markieren** resolves it; **Abbrechen** closes the dialog, so a single mis-tap cannot resolve a report. The note is stored with the date and the admin.

WP admin → **Ausleihe → Issues** lists open and resolved reports read-only, resolved ones with who, when and what was done.

## Feedback

Every signed-in page has **Feedback geben** in the footer. It opens `/ausleihe/feedback` with the page the member came from.

- The text is stored with the page and a copy of the member's name (so it survives a reset), and **emailed to all admins**.
- **Zurück** in the footer returns to that page; **Noch etwas mitteilen** sends another.
- WP admin → **Ausleihe → Feedback** lists everything, newest first, with **Download CSV** (semicolons, opens correctly in Excel and Numbers).

The feedback link stays after the beta.
