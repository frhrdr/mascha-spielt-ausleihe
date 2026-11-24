# Catalog and copies

[← Index](README.md)

## Games and copies

- A **game** is a title on BoardGameGeek (BGG): name, year, players, playing time, weight, base game or expansion.
- A **copy** is one physical box. Loans, stickers and problem reports are per copy; reservations are per game, because any copy will do.
- Expansions are games of their own, with their own copies, stickers and the same rules as base games (D2).
- A copy is **lendable** by default. A copy that is not lendable shows "Nur vor Ort spielbar" and cannot be borrowed or reserved.
- Nothing is deleted: a copy that disappears from the BGG collection is **retired**. It keeps its code and history, and its page says "Dieses Spiel ist nicht mehr in unserer Sammlung."

## BGG CSV import

The catalog comes from the club's BGG collection. The BGG API needs a token that has not arrived yet, so for now the collection is exported on the BGG website (collection → Export, CSV) and uploaded under **Ausleihe → CSV import** in WP admin.

- Only owned items (`own = 1`) are imported; `itemtype` tells base games from expansions.
- Copies are matched by BGG's collection id (`collid`), so duplicate boxes of one game stay separate.
- A **preview** lists new games and copies, updated games, copies to retire and copies that cannot be retired because they are on loan (those are flagged instead), before **Apply**. Everything is applied in one transaction.
- Uploading the same file again changes nothing. An empty file is refused.
- A copy whose `collid` comes back in a later export is reactivated with its old code, so its old sticker works again.
- The export has no images, no links from expansions to base games and no German names; those would come from the API later.

## Copy codes

Every copy gets a code of 5 characters, e.g. `K7Q2X`: 4 random characters and 1 check character, from the Crockford alphabet (no I, L, O, U). The check character catches every single mistyped character and every swap of two neighbours. Codes are never reused, not even from retired copies.

When a code is typed in, lower case and the look-alikes O/I/L are accepted and corrected (`/c/k7q2x` leads to `/c/K7Q2X`). A code with a wrong check character shows "Code ungültig".

Capacity: 31⁴ = 923,521 codes.

## Copy numbers

When the club owns several boxes of the same game, the import labels them `#1`, `#2`, … . The app shows the label after the name ("Wingspan: European Expansion #2"); the sticker spells it out as "2. Exemplar".

## Own titles per copy

The BGG export only has BGG's main name, mostly English. Each copy can therefore have its **own title**, e.g. the German one printed on the box:

- Admin members enter it on the copy page under **Titel dieses Exemplars** (**Titel speichern**). An empty field means the BGG name.
- Wherever one copy is shown (copy page, stickers, loans, reservations, emails, WP admin lists), its title is used, else the BGG name. The copy page and the WP admin catalog then also show "Auf BoardGameGeek: …".
- The games list shows a game's copy titles with the BGG name underneath, sorts by them, and finds both names.
- The BGG import never changes titles. Stickers printed before a title was entered keep the old name until reprinted.
