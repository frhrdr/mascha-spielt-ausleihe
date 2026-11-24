# /// script
# requires-python = ">=3.10"
# dependencies = ["reportlab"]
# ///
"""Builds anleitung-spieleausleihe.pdf: a one-page A4 user manual (German) for members during the beta.

    uv run docs/anleitung/anleitung-spieleausleihe.py

uv installs Python and reportlab by itself (see the header above). Needs the
Arial fonts that ship with macOS.
The facts (loan period, renewals, hold days ...) match MAUS_Settings in the plugin;
update both together.
"""
from pathlib import Path

from reportlab.lib.colors import HexColor, white
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import BaseDocTemplate, Frame, FrameBreak, PageTemplate, Paragraph, Table, TableStyle, KeepTogether, Spacer

OUT = Path(__file__).with_suffix('.pdf')
FONTS = Path('/System/Library/Fonts/Supplemental')
pdfmetrics.registerFont(TTFont('Arial', str(FONTS / 'Arial.ttf')))
pdfmetrics.registerFont(TTFont('Arial-Bold', str(FONTS / 'Arial Bold.ttf')))
pdfmetrics.registerFontFamily('Arial', normal='Arial', bold='Arial-Bold')

GREEN = HexColor('#2c5d4a')
GREEN_LIGHT = HexColor('#e1efe8')
BLUE_LIGHT = HexColor('#dbe8f5')
BLUE_DARK = HexColor('#173a5e')
GREY = HexColor('#555555')

body = ParagraphStyle('body', fontName='Arial', fontSize=10.3, leading=13.8, spaceAfter=3)
head = ParagraphStyle('head', fontName='Arial-Bold', fontSize=12, leading=14.5, textColor=GREEN, spaceBefore=8, spaceAfter=2.2)
box_text = ParagraphStyle('box', parent=body, textColor=BLUE_DARK, spaceAfter=0)

PAGE_W, PAGE_H = A4
MARGIN = 13 * mm
HEADER_H = 25 * mm
GAP = 7 * mm
COL_W = (PAGE_W - 2 * MARGIN - GAP) / 2


def btn(label):
    """A button label as it appears in the app."""
    return f'<b>„{label}“</b>'


def section(title, *paragraphs):
    return KeepTogether([Paragraph(title, head)] + [Paragraph(p, body) for p in paragraphs])


def box(paragraphs, background):
    t = Table([[Paragraph(p, box_text)] for p in paragraphs], colWidths=[COL_W])
    t.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), background),
        ('LEFTPADDING', (0, 0), (-1, -1), 6), ('RIGHTPADDING', (0, 0), (-1, -1), 6),
        ('TOPPADDING', (0, 0), (-1, -1), 2.5), ('BOTTOMPADDING', (0, 0), (-1, -1), 2.5),
        ('TOPPADDING', (0, 0), (-1, 0), 6), ('BOTTOMPADDING', (0, -1), (-1, -1), 6),
    ]))
    return t


def header(canvas, doc):
    canvas.saveState()
    canvas.setFillColor(GREEN)
    canvas.rect(0, PAGE_H - HEADER_H, PAGE_W, HEADER_H, stroke=0, fill=1)
    canvas.setFillColor(white)
    canvas.setFont('Arial-Bold', 17)
    canvas.drawString(MARGIN, PAGE_H - 12 * mm, 'Spieleausleihe von Mascha spielt')
    canvas.setFont('Arial', 10)
    canvas.drawString(MARGIN, PAGE_H - 18.5 * mm, 'Kurzanleitung  ·  Beta-Version  ·  machbarschaft-suedstadt.de/ausleihe')
    canvas.setFillColor(GREY)
    canvas.setFont('Arial', 7)
    canvas.drawRightString(PAGE_W - MARGIN, 7 * mm, 'Fragen? Sprich das Ausleihe-Team an oder nutze „Feedback geben“ in der App.')
    canvas.restoreState()


story = [
    box([
        f'<b>Beta-Version:</b> Die Ausleihe läuft schon richtig. Klappt etwas nicht wie erwartet, sag es uns '
        f'bitte über {btn("Feedback geben")} unten auf jeder Seite.',
    ], BLUE_LIGHT),

    section('1. Anmelden – ohne Passwort',
        f'Du bekommst eine <b>Willkommens-E-Mail</b> mit einem Anmelde-Link (7 Tage gültig). Öffne ihn '
        f'<b>auf dem Handy</b>, mit dem du später scannst, und tippe auf {btn("Anmelden")}.',
        f'Danach bleibst du 30 Tage angemeldet. Später oder auf einem anderen Gerät: '
        f'<b>machbarschaft-suedstadt.de/ausleihe</b> öffnen, E-Mail-Adresse eingeben, {btn("Link senden")} '
        f'– der neue Link kommt per E-Mail, ist 15 Minuten gültig und funktioniert einmal.'),

    section('2. Ein Spiel öffnen',
        'Jede Schachtel hat einen Aufkleber mit <b>QR-Code</b> und einem <b>5-stelligen Code</b>. '
        'Scanne den QR-Code mit der normalen Handykamera – es öffnet sich die Seite dieses Spiels mit '
        'seinem Status (verfügbar, ausgeliehen, zurückgelegt …).',
        'Klappt das Scannen nicht, tippe die Adresse ein: <b>machbarschaft-suedstadt.de/c/</b> und dahinter '
        'den Code vom Aufkleber, z. B. …/c/K7Q2X.',
        f'Ohne Schachtel in der Hand: Auf der Startseite führt {btn("Alle Spiele ansehen und reservieren")} '
        f'zur Liste aller Spiele mit Suche.'),

    section('3. Ausleihen',
        f'Steht das Spiel auf „Verfügbar“, tippe auf {btn("Ausleihen")}. Die Ausleihe dauert <b>4 Wochen</b>; '
        f'du kannst bis zu <b>10 Spiele</b> gleichzeitig haben. Erweiterungen zählen wie eigene Spiele.',
        'Neue Mitglieder leihen zunächst über das Ausleihe-Team aus – die App zeigt dir das dann an.'),

    section('4. Zurückgeben',
        f'Stell das Spiel ins Regal, scanne es und tippe auf {btn("Zurückgeben")}. Danach fragt die App, '
        f'ob das Spiel vollständig ist: {btn("Ja, vollständig")}, {btn("Überspringen")} oder melden, was fehlt.',
        '<b>Steht dort „reserviert für …“</b>, leg das Spiel bitte ins <b>Reservierungsfach</b>.'),

    FrameBreak(),
    section('5. Verlängern',
        f'In der <b>letzten Woche vor der Rückgabe</b> bekommst du eine Erinnerung. Ab dann erscheint auf der '
        f'Spielseite {btn("Verlängern")}: noch einmal 4 Wochen, bis zu 2-mal. Wartet jemand auf das Spiel, '
        f'geht Verlängern nicht.'),

    section('6. Reservieren',
        f'In der Spieleliste (Startseite → {btn("Alle Spiele ansehen und reservieren")}):',
        f'<b>Im Regal:</b> {btn("Für 3 Std. reservieren")} – ein Exemplar ist 3 Stunden für dich zurückgelegt. '
        f'Hol es in der Zeit ab und leih es aus.',
        f'<b>Ausgeliehen:</b> {btn("Reservieren")} – du kommst in die Warteschlange. Sobald ein Exemplar zurück '
        f'ist, bekommst du eine E-Mail und es liegt <b>7 Tage</b> für dich im Reservierungsfach.',
        'Solange etwas für dich zurückgelegt ist, kann nur noch du es ausleihen.'),

    section('7. Im Regal gefunden?',
        f'Zeigt die App ein Spiel als ausgeliehen, obwohl es im Regal steht, wurde die Rückgabe vergessen. '
        f'Tippe auf {btn("Ich habe es im Regal gefunden")} – das Ausleihe-Team wird informiert.'),

    section('8. Etwas fehlt oder ist kaputt',
        f'Auf jeder Spielseite: {btn("Fehlt etwas oder ist etwas kaputt?")} – kurz beschreiben, absenden. '
        f'Das Ausleihe-Team kümmert sich darum.'),

    section('9. Deine Übersicht und E-Mails',
        f'<b>machbarschaft-suedstadt.de/ausleihe</b> (unten {btn("Zur Übersicht")}) zeigt deine Ausleihen mit '
        f'Rückgabedatum und deine Reservierungen.',
        'Erinnerungen kommen eine Woche vor der Rückgabe, am Rückgabetag und wöchentlich, solange ein Spiel '
        'überfällig ist.'),

    Spacer(1, 9),
    box([
        '<b>Dein Feedback hilft uns, die Ausleihe zu verbessern.</b>',
        f'Unten auf jeder Seite steht {btn("Feedback geben")}. Schreib uns, was unklar war, was nicht '
        f'geklappt hat oder was dir fehlt – gern auch, welches Handy du benutzt. Die Seite, auf der du '
        f'gerade warst, wird automatisch mitgeschickt.',
    ], GREEN_LIGHT),
]

doc = BaseDocTemplate(str(OUT), pagesize=A4, title='Spieleausleihe – Kurzanleitung (Beta-Version)',
                      author='Mascha spielt', leftMargin=MARGIN, rightMargin=MARGIN, topMargin=MARGIN, bottomMargin=MARGIN)
top = PAGE_H - HEADER_H - 5 * mm
height = top - 11 * mm
frames = [Frame(MARGIN, 11 * mm, COL_W, height, id='left', leftPadding=0, rightPadding=0, topPadding=0, bottomPadding=0),
          Frame(MARGIN + COL_W + GAP, 11 * mm, COL_W, height, id='right', leftPadding=0, rightPadding=0, topPadding=0, bottomPadding=0)]
doc.addPageTemplates([PageTemplate(id='page', frames=frames, onPage=header)])
doc.build(story)
print(OUT)
