# Reservations and the games list

[← Index](README.md)

## Games list

`/ausleihe/spiele`, linked from the start page as **Alle Spiele ansehen und reservieren**. It exists because a borrowed game has no sticker on the shelf to scan (D12).

- One row per game (not per copy): name (copy titles first, BGG name underneath), expansion, players, playing time, status and one button.
- Status: "Verfügbar (1 von 2)", "Ausgeliehen, zurück bis spätestens …" (earliest due date, never who has it), "Nur vor Ort spielbar", or the member's own loan, hold or queue place.
- Pinned bar with search (finds own titles and BGG names) and quick filters **Alle / Verfügbar / Meine / Erweiterungen**.
- After a button, the page returns to the same row with the search kept, and the confirmation shows in the pinned bar.
- Retired copies are not counted.

## Two kinds of reservation

Both are per game: any copy will do. A member can have only one reservation per game, and cannot reserve a game they are borrowing.

| | Queue reservation | Pickup reservation |
|---|---|---|
| When | No copy can be borrowed right now | A copy is on the shelf right now |
| Button | **Reservieren** (games list or copy page) | **Für 3 Std. reservieren** (games list) |
| What happens | The member joins the queue and sees their place | One available copy is held at once |
| Hold | When a copy comes back, it is held for the first in line for **7 days** (`reservation_hold_days`) | **3 hours** (`pickup_hold_hours`), always, also at night |
| Emails | "Für dich zurückgelegt" when held; "Reservierung abgelaufen" if the hold runs out | None |
| Limit | None | At most **10** at once (`max_concurrent_loans`); current loans do not count, as they may come back in the same visit |
| Who | Every member, also new ones | Every member; new members are told to pick it up with the lending team |

If two members reserve the last copy at the same moment, only one gets the pickup hold; the other joins the queue.

## Holds

A held copy can only be borrowed by the member it is held for, or by an admin for them ("Für X ausleihen"). Others see "Für ein anderes Mitglied zurückgelegt bis … Bitte nicht mitnehmen." (D10). Pickup holds stay on the normal shelf; queue holds go to the **reservation shelf** (the returner is told).

- If the member borrows a different copy of the game, their reservation is fulfilled and the held copy goes to the next in line.
- When a hold runs out unused, it **expires** and the copy goes to the next in the queue (with a new 7-day hold and email). If the only copy was pickup-held, others could queue meanwhile.
- Expired holds are processed by the hourly job and also whenever the games list or a copy page loads, so a copy whose hold just ended goes to the queue before a walk-up borrower can take it.
- While anyone waits in the queue, loans of that game cannot be renewed.

## Statuses

`waiting` (in the queue) → `held` (copy held until `hold_until`) → `fulfilled` (borrowed), or `expired` / `cancelled`. `kind` is `queue` or `pickup`.

## Cancelling

- The member: **Reservierung aufheben** on the copy page or **Aufheben** in the games list.
- An admin: **Reservierung aufheben** for a hold, **Entfernen** in the queue shown on the copy page.

Cancelling a hold passes the copy to the next in line. WP admin → **Ausleihe → Reservations** lists all open reservations read-only.
