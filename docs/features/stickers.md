# Stickers

[← Index](README.md)

Every box gets a sticker with a QR code. The phone camera opens the copy's page directly; the code printed on the sticker can be typed in if scanning fails (D1).

## What is on a sticker

Labels are **60 × 30 mm**, 3 × 9 = 27 per A4 sheet, for plain inkjet sticker paper, cut by hand along light lines.

- **Left:** the QR code (22 mm including the blank border a scanner needs), 1 mm below the top edge; underneath, outside that border, the 5-character code in large type.
- **Right, top:** the copy's name (own title or BGG name), 12 pt, at most 3 lines; longer names end in "…". Below it "2. Exemplar" for numbered copies.
- **Right, bottom**, below a thin line: the owner lines, so a lost box can be returned: "Machbarschaftsverein Südstadt e.V.", "Adelheid-Steinmann-Str. 2/4", "69126 Heidelberg" (`sticker_owner_lines`). The club name fills the full width, so a longer name would need a smaller font.

The QR code contains `https://machbarschaft-suedstadt.de/c/<code>` (`qr_base_url`), always the live site, also when printed from the local test site. The QR codes are drawn in the browser by the bundled `assets/qrcode.js`; the server needs no library.

## Printing

**Ausleihe → Stickers** in WP admin:

1. Choose **Only copies without a printed sticker** (normal case, e.g. after an import) or **All active copies**.
2. **Skip the first N labels** reuses a partly used sheet.
3. **Open printable sheets** opens the sheets in a new tab. Print with paper size A4, scale **100 %** (not "fit to page"), margins **none**. Black-only printing uses the water-resistant pigment black of the club's printer.
4. After a good print, press **Mark these as printed** on that tab. The copies then no longer count as unprinted.

## Reprinting

For single copies (damaged sticker, new title): **Ausleihe → Catalog**, tick the copies (retired ones too) and press **Print selected stickers**, optionally skipping labels on a partly used sheet.

## Geometry

Label size, grid and QR size are constants at the top of `class-stickers.php`; the styles are in the same file. A change can be checked without printing by opening the sheets in a browser, or headless (see `docs/design.md` §11.3).
