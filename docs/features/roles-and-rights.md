# Roles and rights

[← Index](README.md)

Four roles (D13). **Staff** means team members and admins together.

| Role (`role`) | Shown as | In short |
|---|---|---|
| `new` | neues Mitglied | Borrows through the lending team |
| `trusted` | Mitglied | Borrows, renews and returns by scanning |
| `team` | Ausleihe-Team | The lending team's day-to-day work: the desk flow, problem reports, adding members |
| `admin` | Admin | Everything, including roles, account changes and deleting loans |

## What every member can do

Browse the games list, see own loans and reservations, reserve (queue and 3-hour pickup), report problems, give feedback. Trusted members and staff also borrow, renew and return by scanning, and close a loan found on the shelf; new members borrow through the lending team.

## Staff rights

| Right | Team | Admin |
|---|:-:|:-:|
| See who has a game and until when, and for whom a copy is held (D3) | ✅ | ✅ |
| Borrow for any member, also new ones, without the 10-game limit; borrow a held copy for its holder | ✅ | ✅ |
| Record a return of anyone's loan (no "found on shelf" email) | ✅ | ✅ |
| Correct a loan: borrower and due date | ✅ | ✅ |
| **Request** the cancellation of a loan, with a reason | ✅ | – |
| **Cancel** a loan (deletes it from the history), approve or reject requests | – | ✅ |
| See a game's queue, remove someone from it, cancel a hold | ✅ | ✅ |
| See and resolve problem reports | ✅ | ✅ |
| Set a copy's own title | ✅ | ✅ |
| See the member list (with emails) | ✅ | ✅ |
| Add members; edit names and languages; send a welcome email | ✅ | ✅ |
| Give the roles `new` and `trusted` | ✅ | ✅ |
| Give or take the roles `team` and `admin` | – | ✅ |
| Change an existing member's email address (whoever controls it can sign in as that member) | – | ✅ |
| Deactivate and reactivate members | – | ✅ |
| Send the welcome email to everyone not welcomed yet | – | ✅ |
| Choose notification emails | ✅ (4 kinds) | ✅ (5 kinds) |

Safeguards: nobody can change their own role; an admin cannot deactivate themselves. So the club always keeps at least one admin.

The rules are enforced on the server (`MAUS_Members::save`, `MAUS_Loans`, …), not only by hiding buttons.

WP admin is separate: it needs a WordPress login, whatever the app role. In practice the people with a WordPress login should also be admins in the app.

## Cancellation requests

Team members cannot delete loans, because a deleted loan is gone from the history. Instead, on the copy page → **Ausleihe korrigieren**:

1. A team member fills in **Stornierung beantragen** with a reason (required). The loan stays as it is.
2. Staff see "Stornierung beantragt von … am …: „…“" in the loan's status.
3. Admins see **Stornierungsanfragen (N)** on their start page (`/ausleihe/cancellations`) and on the copy page, and **Stornieren** (deletes the loan) or **Ablehnen** (drops the request, the loan stays). Admins with the notification switched on get an email for each request.

Admins can still cancel a loan directly, without a request.

## Notification settings

`/ausleihe/notifications`, linked as **Benachrichtigungen** from a staff member's start page. Each staff member chooses which emails they get:

| Category | Email | Team | Admin |
|---|---|:-:|:-:|
| `issues` | A problem was reported | can choose | can choose |
| `found` | Someone found a borrowed game on the shelf | can choose | can choose |
| `overdue` | Weekly list of overdue loans (Mondays) | can choose | can choose |
| `feedback` | Feedback about the app | can choose | can choose |
| `cancel_requests` | The lending team requests a cancellation | – | can choose |

Until someone saves their choice (`members.notifications` is empty), team members get **none** and admins get **all** of them. A team member promoted to admin without a saved choice therefore starts getting everything. Member emails (sign-in, welcome, reminders, holds) are not affected.

## Migration (DB version 9)

Before version 9 the role `admin` meant the lending team. The upgrade turns every existing `admin` into `team`; nobody is an admin in the app afterwards. To make someone admin, import a one-line member CSV in WP admin → **Ausleihe → Members** (members are matched by email, the import updates the role), e.g.:

```csv
name,email,role
Frederik Harder,frederikharder@gmail.com,admin
```

From then on, admins give the admin role in the app.
