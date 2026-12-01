# Screen 07: Builder für die Startseite

Stand: 2026-11-30 · Dateien: `design/screens/07-builder.html` (Editor), `design/screens/07-builder-vorschau.html` (Vorschau im iframe, zugleich Live-Rendering) · Mandant im Beispiel: Corvana Academy (`data-ltq-brand="corvana"`) · Kernseiten KS-23 [T] (Editor), KS-21 [T] (Startseite)
Kennzeichnung: **[F]** Fakt (im Prototyp gemessen bzw. im Repository belegt), **[A]** Annahme, im Theme-Spike zu prüfen, **[E]** Empfehlung bzw. Entscheidung dieses Dokuments.

## 1 Zweck

Visueller Editor für die Startseite: Blöcke aus einer Bibliothek einfügen, anordnen, Inhalte im Eigenschaften-Panel pflegen und das Ergebnis in Mobil, Tablet und Desktop sowie Hell und Dunkel prüfen. Barrierefreiheit ist keine Empfehlung, sondern eine Bedingung: Blockierende Befunde sperren „Veröffentlichen“, ein Klick führt direkt zum betroffenen Feld. Revisionen machen jede Änderung nachvollziehbar und umkehrbar.

## 2 Personas

- **P03 Mira, Kursautorin bzw. Redakteurin der Academy** (Hauptpersona): gestaltet Startseite und Landingpages ohne Code.
- **P06 Sandra, Instanz-Admin**: veröffentlicht, stellt Revisionen wieder her, vergibt Rechte.
- **P01 Lea, Lernende** (indirekt): sieht die veröffentlichte Seite, auch mit Screenreader und im Dunkelmodus.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E13-001 | Startseite visuell gestalten | MVP | AK1 Builder öffnen, Block in der Bibliothek klicken (fügt nach dem gewählten Block ein), damit unter 3 Klicks; Ziehen in die Vorschau legt an der Stelle ab |
| US-E13-002 | Blockbibliothek | MVP | AK1 15 MVP-Blöcke nach Kategorien (Kopf, Inhalt, Medien, Struktur, Daten, Aktion) plus Login-Pflichtblock (nur Login-Seite, deaktiviert); AK2 Suche nach Name, Kategorie und Beschreibung mit Ansage „3 Blöcke gefunden“; AK3 Blöcke nur aus Tokens |
| US-E13-007 | Revisionen und Wiederherstellung | MVP | AK1 Liste mit Zeitpunkt, Person, Status (Entwurf, veröffentlicht, archiviert); AK2 Vergleich mit Badges „Hinzugefügt“, „Entfernt“, „Geändert“ aus Icon und Text sowie `del` und `ins`; AK3 Wiederherstellen legt Revision 49 an |
| US-E13-008 | Rollenrechte im Builder | MVP | AK3 Zustand „Gesperrt“: Hinweis mit Name der bearbeitenden Person, Panels `inert`, kein „Veröffentlichen“; AK1 ohne `publish` entfällt die Schaltfläche (Markup-Variante wie Zustand „Gesperrt“) |
| US-E13-009 | Barrierefreiheit durch den Builder erzwingen | MVP | AK1 Bild ohne Alternativtext blockiert, „Veröffentlichen“ springt auf das Feld; AK2 Kontrastwarnung sofort nach Auswahl mit Wert und Vorschlag („Akzent dunkel übernehmen (6,04:1)“); AK3 übersprungene Überschriftenebene mit Vorschlag H2 |
| US-E13-010 | Live-Vorschau | MVP (Should) | AK1 Eingaben in Überschrift und Text erscheinen ohne Neuladen in der Vorschau; AK2 Vorschau ist dieselbe Seite wie das Live-Rendering; AK3 „Sichtbar für“ je Block |
| US-E13-011 | Builder per Tastatur und Screenreader | MVP | AK1 Strukturbaum: Alt + Pfeil verschiebt, Position wird angesagt; AK2 Schaltflächen „nach oben“, „nach unten“ als Alternative zu Drag and Drop |
| US-E18-007 | Kontrastschutz im Builder | MVP | Hintergründe nur als Token-Auswahl, Kontrast als Wert neben der Auswahl |
| US-E12-003, US-E12-005 | Farbmodus, RTL | MVP | Editor mit eigenem Umschalter, Vorschau mit eigener Wahl Hell oder Dunkel; logische Eigenschaften |
| US-E13-014 | Freier HTML- und JavaScript-Block | Won't | nicht in der Bibliothek |

## 4 Adressierte Pain Points

- **PP-04, PP-05** Veraltete Oberfläche, Institutionen wechseln: hochwertige Startseite ohne Theme-Programmierung, Mandantenfarben aus Tokens.
- **PP-32** Autorenwerkzeuge nicht barrierefrei, Prüfung lückenhaft: verbindliche Prüfung mit 11 Regeln, Builder selbst vollständig per Tastatur bedienbar.
- **PP-15** Uneinheitliche Auftritte: Blöcke nur mit Tokens, keine freien Farben oder CSS.
- **PP-16** Funktionsfülle: drei klar getrennte Bereiche, Eigenschaften nur für den gewählten Block.

## 5 Aufbau

1. App-Leiste (`header`): zurück, Marke, H1 „Startseite“ mit Status „Entwurf“, Speicherstatus; rechts Rückgängig, Wiederholen, Farbmodus des Editors, „Revisionen“, „Prüfen“ mit Fehlerzahl, „Veröffentlichen“.
2. Ab 992 px drei Spalten über volle Höhe (18, flexibel, 20 rem; ab 1400 px 20 und 22 rem), jede Spalte scrollt für sich:
   - **Links:** Reiter „Blöcke“ (Suche, Kacheln nach Kategorie) und „Struktur“ (geordnete Liste der Blöcke mit Nummer, Fehlerflagge, nach oben und unten; Tastenkürzel).
   - **Mitte:** Leiste „Vorschau“ mit Gerät (Mobil 390 px, Tablet 768 px, Desktop) und Farbmodus der Vorschau; darunter das iframe in einem Geräterahmen auf gepunktetem Grund.
   - **Rechts:** Reiter „Eigenschaften“ (Formular des gewählten Blocks) und „Prüfung“ (Zusammenfassung, Befunde mit „Beheben“, bestandene Regeln).
3. Unter 992 px: segmentierte Auswahl „Blöcke, Seite, Eigenschaften“ zeigt einen Bereich; die App-Leiste bricht um und ist nicht sticky.
4. Dialoge: „Startseite veröffentlichen?“, „Revisionen der Startseite“ (Verlauf, Vergleich).
5. Vorschau: Startseite der Corvana Academy aus 7 Blöcken (Hero, Kennzahlen, Kurskarten, Bild mit Text, Call to Action, FAQ, Testimonial) mit Kopfleiste und Fuß. Im iframe zeigt sie Blockbeschriftung, Auswahlrahmen und Fehlerflaggen; einzeln geöffnet ist sie die veröffentlichte Seite ohne Bearbeitungsebene.

## 6 Zustände

| Zustand | Auslöser | Darstellung |
|---|---|---|
| Standard | ohne Parameter | Entwurf mit 2 blockierenden Fehlern (R01 Alternativtext, R03 Überschriften) und 1 Warnung (R11 Budget); „Veröffentlichen“ `aria-disabled` |
| Leer | `?zustand=leer` | leere Arbeitsfläche mit „Starter-Vorlage Corporate Academy“ und „Hero einfügen“ |
| Laden | `?zustand=laden` | Skeleton im Geräterahmen, `aria-busy` |
| Fehler | `?zustand=fehler` | „Entwurf nicht gespeichert“, Änderungen bleiben im Browser, „Jetzt erneut speichern“ |
| Erfolg | `?zustand=erfolg` | alle Regeln erfüllt, Status „Veröffentlicht“ |
| Gesperrt | `?zustand=gesperrt` | Banner „Jonas Weber bearbeitet diese Seite seit 10:12“, nur lesen |
| Interaktiv | Aktionen | Kontrastfehler nach Wahl „Akzent mittel“ (2,26:1), Befund behoben, Block eingefügt, verschoben, rückgängig, Vergleich gleicher Revisionen |

## 7 Barrierefreiheit

### 7.1 Landmarken und Überschriften

- Editor: `header` (App-Leiste), Region „Bearbeitungssperre“ (nur gesperrt), `main` mit drei `section`-Bereichen (Blöcke und Seitenstruktur, Vorschau, Eigenschaften und Prüfung), `footer`. Das iframe trägt den Titel „Vorschau der Startseite der Corvana Academy“.
- Überschriften Editor: H1 „Startseite“; H2 je Bereich (zwei davon visuell versteckt); H3 Kategorien der Bibliothek, Block im Eigenschaften-Panel, Tastenkürzel.
- Vorschau (eigenes Dokument): `header`, `nav`, `main`, `footer`; H1 im Hero, H2 je Block, H3 Kurstitel. Genau so prüft die Regel R03; im Entwurf wird die H2 der Kennzahlen als H4 gerendert, um den Befund zu zeigen.

### 7.2 Fokusreihenfolge

1. Sprunglink „Zur Arbeitsfläche springen“
2. Zurück, Rückgängig, Wiederholen, Farbmodus, Revisionen, Prüfen, Veröffentlichen
3. (unter 992 px) Bereichsauswahl
4. Reiter „Blöcke“ bzw. „Struktur“, Suche, Kacheln bzw. Strukturliste
5. Gerät, Farbmodus der Vorschau, iframe
6. Reiter „Eigenschaften“ bzw. „Prüfung“, Formularfelder bzw. „Beheben“
7. Zustandsleiste

### 7.3 Tastaturbedienung

- Strukturliste: Pfeil hoch und runter wechseln den Block, Alt + Pfeil verschiebt; „nach oben“ und „nach unten“ als Schaltflächen; Rückgängig stellt die letzte Reihenfolge her.
- Bibliothek: Enter oder Leertaste auf einer Kachel fügt nach dem gewählten Block ein; Ziehen ist nur eine Abkürzung.
- „Veröffentlichen“ bleibt fokussierbar (`aria-disabled`), damit Tastaturnutzende erfahren, warum es gesperrt ist; ein Druck setzt den Fokus auf das erste fehlerhafte Feld (US-E13-009 AK1).
- „Beheben“ wählt den Block, öffnet „Eigenschaften“ und fokussiert das Feld. Reiter, Dialoge und Menüs nach APG.

### 7.4 Ansagen und Live-Bereiche

- `#lt-live`: „Kennzahlen nach oben verschoben, jetzt Position 1 von 7.“, „Block FAQ eingefügt an Position 4 von 8.“, Vorschaugerät und -modus, Revision wiederhergestellt.
- `#lt-alert`: „Veröffentlichen gesperrt: 2 Fehler. Erster Fehler: R01 Alternativtext im Block Bild mit Text.“; Kontrast unter 4,5:1 mit Vorschlag.
- Prüfungszusammenfassung `role="status"`; Suchtreffer der Bibliothek `role="status"`; Kontrastwert `aria-live="polite"`; Fehlerzahl in „Prüfen“ und im Reiter mit verstecktem Wort „Fehler“.
- Felder mit Befund: `aria-invalid`, Fehlertext per `aria-describedby`, Fehler steht vor dem Hilfetext.

### 7.5 Kontraste, Zielgrößen, Zoom, Bewegung

- Kontrastwerte der Token-Hintergründe des Call to Action mit Weiß, berechnet mit `tools/lib/color.mjs` für Corvana [F]: Akzent dunkel 6,04:1, Primär 5,01:1, Akzent mittel 2,26:1 (nicht zulässig); Akzent hell mit dunkler Schrift 15,56:1.
- Kacheln mindestens 120 × 76 px, Strukturzeilen 40 px, Icon-Buttons 32 px [F].
- Reflow ohne horizontales Scrollen bei 360 px [F]; Vorschau unter 992 px mit 70 % der Viewport-Höhe.
- Bewegung: Gerätewechsel animiert die Breite 280 ms, neue Blöcke blenden 280 ms ein, Scrollen zur Auswahl springt bei reduzierter Bewegung; Zählanimation der Kennzahlen nur ohne reduzierte Bewegung (R07).

Ergebnis QA [F]: `07-builder.html` und `07-builder-vorschau.html` je 10 Läufe, 0 axe-Verstöße, keine CSP-Verstöße, keine fremden Anfragen, kein horizontales Scrollen. Die Vorschauseite wird mit `frame-ancestors 'self'` ausgeliefert, alle anderen Seiten mit `'none'` (`tools/qa.mjs`).

## 8 Dark Mode und RTL

- Editor und Vorschau haben getrennte Farbmodi: Der Editor folgt dem Umschalter in der App-Leiste, die Vorschau der Wahl „Hell“ oder „Dunkel“ in der Vorschauleiste und wird per `postMessage` umgeschaltet, ohne die Wahl zu speichern.
- Platzhalterbilder und der Call to Action nutzen globale Skalen und behalten ihre Farbe; die Prüfung R02 rechnet deshalb in beiden Modi.
- RTL: Spalten spiegeln, Blockbeschriftung und Fehlerflagge tauschen die Ecken, „Bild am Anfang“ und „Bild am Ende“ statt links und rechts.

## 9 Umsetzung in Moodle

| Bereich | Umsetzung |
|---|---|
| Plugin | `local_ltqbuilder` (ADR-0015, Entscheidung 1): Daten als JSON nach Schema, Blockregister, Editor, Revisionen, Rechte, Prüfregeln R01 bis R11 serverseitig |
| Slot | Theme-Hook `theme_ltq\hook\slot_content`, Slot `frontpage` im Layout `layout_frontpage`; ohne Builder Kern-Startseite (Phase 5, 3.3) |
| Rendering | Mustache-Template je Blocktyp (B01 bis B15), MUC-Cache; die Vorschauseite entspricht diesem Rendering |
| Vorschau | iframe mit `sandbox="allow-scripts"` ohne `allow-same-origin`, kurzlebiges Vorschau-Token, Kommunikation nur per `postMessage` mit Herkunftsprüfung (ADR-0015, Entscheidung 7 und 8). Der Prototyp lädt das iframe ohne `sandbox`, weil die Vorschau den Farbmodus über dieselben Module setzt; die Nachrichten prüfen Herkunft und Quelle bereits [E] |
| Editor | Eigenbau auf der reaktiven Bibliothek des Kerns (`core/reactive`, ab 5.0), sortierbare Listen, modale Formulare; Budget 80 KB initial |
| Rechte | `local/ltqbuilder:edit`, `:publish`, `:managetemplates`; ohne `:publish` kein Button und Webservice-Abweisung |
| Revisionen | unveränderlich, Wiederherstellen erzeugt neue Revision, Ereignis im Log; Aufbewahrung 50, veröffentlichte 90 Tage |
| Neue Blocktypen | Hook `local_ltqbuilder\hook\block_registration`; der Builder kennt keine optionalen Pakete (ADR-0004, ADR-0016) |
| Kern-Templates | keine Overrides T01 bis T22 im Editor; die Startseite selbst nutzt T01 (Kopfleiste), T03 (Fuß), T18 (Kurskarten im Block B06) |
| ab 5.3 | Primärnavigation der Startseite rendert der Kern in React; Gestaltung über Tokens und `primary_extend` (OP-5.FP01). React-Renderables werden für den Editor erst für 6.0 neu bewertet (ADR-0015, Alternative b) |

## 10 Offene Designfragen

1. Gesperrtes „Veröffentlichen“: `aria-disabled` mit Sprung zum Fehler (Prototyp) oder echtes `disabled` wie in Phase 5, 5.7 beschrieben? Vorschlag: `aria-disabled`, Phase 5 entsprechend präzisieren.
2. Drag and Drop aus der Bibliothek in ein sandboxed iframe ohne `allow-same-origin`: Datenübergabe per `postMessage` statt `dataTransfer` im Spike prüfen [A].
3. Tablet- und Mobilvorschau bei schmaler Mittelspalte: skalierte Darstellung oder echte Breite mit Scrollen?
4. Warnungen (R08, R11) vor der Veröffentlichung bestätigen lassen oder nur anzeigen?
5. Ansicht als Rolle (US-E13-010 AK3): eigener Schalter in der Vorschauleiste oder nur über „Sichtbar für“ je Block?
