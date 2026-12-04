# Borrowing and returning

[← Index](README.md)

Everything about a single box happens on its **copy page** `/c/<code>`, which the sticker's QR code opens.

## The copy page

Shows the name (own title or BGG name) with the copy number, expansion, players, playing time, year, image (once the BGG API fills it) and the code, then **one status** with the matching buttons:

| Status | What the member sees and can do |
|---|---|
| Available | **Ausleihen** (trusted members and staff), with the due date. New members: "wende dich an das Ausleihe-Team" |
| Borrowed by me | Due date (warning if overdue), **Zurückgeben**, **Verlängern (noch N×)** once renewing is open |
| Borrowed by someone else | "Gerade ausgeliehen." Staff also see who and until when. Trusted members: **Ich habe es im Regal gefunden** |
| Held for me | "Für dich zurückgelegt bis …" and **Ausleihen** |
| Held for someone else | "… bitte nicht mitnehmen". Staff see for whom |
| Not lendable | "Nur vor Ort spielbar" |
| Retired | "nicht mehr in unserer Sammlung" |

Below: the reservation box (see [reservations](reservations-and-games-list.md)), **Fehlt etwas oder ist etwas kaputt?**, and for staff open problem reports, the queue and the title field.

Only staff see who has a game (D3).

## Borrowing

One tap on **Ausleihen**. The app checks that the copy is lendable, not held for someone else, and that the member has fewer than **10** games (`max_concurrent_loans`). The loan runs **28 days** (`loan_period_days`). Two people tapping at the same moment cannot both get the copy (the copy row is locked while the loan is created). If the member had a reservation for the game, it is fulfilled.

## Renewing

**Verlängern** appears in the **last 7 days** before the due date (`reminder_days_before_due`, the same moment the reminder email goes out), and also when the loan is overdue. Before that, the page says from when.

- Up to **2** renewals (`max_renewals`).
- Each renewal adds 28 days to the old due date (to today, if overdue).
- Not possible while anyone is waiting for the game in the queue.

## Returning

Put the box back on the shelf, scan it, tap **Zurückgeben**. The loan is closed at once. Then the page asks **Ist das Spiel vollständig?** (D7):

- **Ja, vollständig** – recorded as complete,
- **Überspringen** – nothing recorded,
- **Nein, es fehlt etwas oder ist kaputt** – opens the problem form and records the return as incomplete.

The question stays open for the returner for one hour. If the game is reserved, the page shows **"Dieses Spiel ist für X reserviert. Bitte leg es ins Reservierungsfach."** (D10) and the next person in the queue gets an email.

## Found on the shelf

On an open shelf, returns get forgotten. If the app shows a game as borrowed but it is on the shelf, any trusted member can tap **Ich habe es im Regal gefunden** (with a confirmation). The loan is closed, the finder recorded as returner, and staff who chose this notification get an email.

## Staff desk flow

Team members and admins do this on the copy page (§5.3):

- **Für ein Mitglied ausleihen:** pick any active member (also new ones); the list shows how many games each has. The 10-game limit does not apply here (staff may override, §4). For a copy held for someone, the button is **Für X ausleihen**.
- **Rückgabe buchen:** return anyone's loan, without the "found on shelf" email.
- **Ausleihe korrigieren:** change the borrower or the due date (due at the end of that day). Resets the reminders of that loan.
- **Ausleihe stornieren (falsch gebucht)** (admins): deletes a loan recorded by mistake, so it does not count in the history. Team members instead **request** the cancellation with a reason, and an admin approves or rejects it, see [roles-and-rights.md](roles-and-rights.md#cancellation-requests).

A page left open for a while cannot close a newer loan: every button carries the loan it was shown for, and the action only applies if that loan is still the open one.
