# Screen 02: Dashboard Lernende

Stand: 2026-11-30 · Datei: `design/screens/02-dashboard-lernende.html` · Mandant im Beispiel: Hochschule Lindenau · Kernseite KS-02 [R], Arabisch KS-29
Kennzeichnung: **[F]** Fakt, **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Nach dem Login beantwortet das Dashboard eine Frage: „Was muss ich als Nächstes tun?“ Eine einzige Hauptaktion („Weiter lernen“) führt in 1 Klick zur dringendsten offenen Aktivität. Darunter folgen Fristen, persönlicher Fortschritt, Mitteilungen und die Kurse.

## 2 Personas

- **P01 Lea, Lernende** (Hauptpersona): BWL, 3. Semester, 4 laufende Kurse, nutzt Laptop und Smartphone. Erfolgsmaß: nächste Aufgabe in 1 Klick.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E02-001 | „Als Nächstes“ auf dem Dashboard | MVP | Karte „Als Nächstes“: nächste offene Aktivität nach Frist; AK1 1 Klick; AK2 Zustand „Alles erledigt“ mit Link zum Kurskatalog; AK3 Linkname aus Aktivität, Kurs und Frist; AK4 Block fehlt ohne Leerraum, wenn das Feature aus ist |
| US-E02-002 | Fristen der nächsten 7 Tage | MVP | AK1 chronologisch, „Überfällig“ oben und als Text; AK2 1 Klick; AK3 mobil direkt unter „Als Nächstes“ (Quellreihenfolge) |
| US-E02-003 | Kursübersicht mit Fortschritt | MVP | AK1 Karte mit Bild, Titel, Prozent als Zahl und Balken; AK2 Filter ohne Neuladen; AK3 Muster aus Markenfarben statt Bild |
| US-E02-004 | Flache Primärnavigation | MVP | 4 Hauptpunkte ohne „Mehr“-Menü |
| US-E02-005 | Globale Suche | MVP | Suchfeld in der Kopfleiste |
| US-E02-009 | Konsistente Orientierung und Sprunglinks | MVP | Sprunglink, gleiche Kopfleiste auf allen Screens |
| US-E02-011 | Gebündelte Benachrichtigungen | R1.5 | Mitteilungen nach Kurs gruppiert, „Alle gelesen“ in 1 Klick, Zähler im Namen der Glocke |
| US-E06-017 | Eindeutiger Abgabestatus | MVP | AK1: „Entwurf, noch nicht eingereicht“ als Text in „Als Nächstes“ und in der Fristenliste |
| US-E08-005 | Persönlicher Fortschritt statt Vergleich | R1.5 | Karte „Ihr Wintersemester“ vergleicht nur mit der eigenen Vorwoche, keine Werte anderer |
| US-E12-003 | Light- und Dark-Modus | MVP | Umschalter in der Kopfleiste und Optionen im Benutzermenü, ein Zustand (AK6) |
| US-E04-001, US-E04-002 | Responsiv, Zielgrößen | MVP | Bottom-Navigation unter 768 px, Hauptaktion 48 px |

## 4 Adressierte Pain Points

- **PP-10** Inhalte schwer auffindbar, zu viele Klicks: „Weiter lernen“ öffnet die Aktivität direkt; jede Frist ist 1 Klick entfernt.
- **PP-19** Abgabe- und Notenstatus unklar: Status jeder Frist als Text („Entwurf, noch nicht eingereicht“, „eingereicht“, „überfällig“, „offen“).
- **PP-12** Benachrichtigungen zu viel: gruppiert nach Kurs, als gelesen markierbar, „neu“ als Text.
- **PP-04** Oberfläche veraltet: ruhige Karten, eine Akzentfläche, klare Typo-Hierarchie.

## 5 Aufbau

1. **Kopfleiste** (T01): Marke, Hauptnavigation (Dashboard aktuell, Meine Kurse, Kalender, Noten), Suche, Farbmodus, Nachrichten (2), Mitteilungen (3), Benutzermenü mit Farbmodus-Optionen, „Mein Feedback“, „Darstellung und Bedienung“. Unter 992 px öffnet der Menü-Button die Navigation als Sheet-Dialog.
2. **Begrüßung**: Datum und Semesterwoche, H1 „Guten Tag, Lea“, Zusammenfassung in einem Satz, sekundär „Kalender öffnen“.
3. **Hauptspalte**: Karte „Als Nächstes“ (Kurs, Aktivität als H3, Status-Chip, Frist, Hauptaktion, „Danach: …“ als zweiter Schritt, Kursring 64 %); Karte „Fristen in den nächsten 7 Tagen“ nach Tagen gruppiert (Uhrzeit, Typ-Icon, Titel als Link, Kurs und Typ, Status-Chip).
4. **Seitenspalte** ab 1100 px: „Ihr Wintersemester“ (Ring 58 %, 42 von 72, „im Plan“, drei Kennzahlen, Vergleich nur mit der eigenen Vorwoche); „Mitteilungen“ nach Kurs gruppiert.
5. **Meine Kurse**: Filter (Laufend 4, Abgeschlossen 2, Favoriten 1, Alle 6) mit Statuszeile, Kurskarten im Raster ab 15,5 rem.
6. **Fußzeile** und **Bottom-Navigation** (unter 768 px).

## 6 Zustände

`02-dashboard-lernende.html?zustand=<wert>` oder Prototyp-Steuerung.

| Zustand | Wert | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben |
| Laden | `laden` | Skeletons für alle Bereiche, `aria-busy="true"` an den Containern, Text „Fristen werden geladen“; Schimmer endet bei reduzierter Bewegung |
| Fehler | `fehler` | Fristenkarte zeigt Alert „Fristen konnten nicht geladen werden“ mit „Erneut versuchen“ (lädt, dann Ansage „Fristen wurden geladen“); übrige Bereiche bleiben nutzbar |
| Alles erledigt (Erfolg) | `erledigt` | „Als Nächstes“ wird Leerzustand „Alles erledigt“ mit Link zum Kurskatalog (US-E02-001 AK2), Fristen und Mitteilungen leer |
| Leer, neu eingeschrieben | `leer` | „Noch keine Kurse“ mit Kurskatalog und Hilfe zum Studienstart; Fortschritt erklärt, wann er erscheint |
| Interaktiv | ohne Wert | Filter blendet Karten ohne Neuladen um und meldet „2 Kurse angezeigt“ (`role="status"`); „Alle gelesen“ entfernt „neu“, den Zähler und ändert den Namen der Glocke zu „Mitteilungen, keine neuen“ |

## 7 Barrierefreiheit

**Landmarks:** `header` (banner) mit `nav` „Hauptnavigation“ und Suche (`role="search"`); `main#inhalt`; `aside` Prototyp; `footer` mit `nav` „Rechtliches und Hilfe“; `nav` „Mobile Navigation“; Dialog „Navigation“ enthält `nav` „Hauptnavigation, mobil“.

**Überschriften:** H1 „Guten Tag, Lea“; H2 „Als Nächstes“, „Fristen in den nächsten 7 Tagen“, „Ihr Wintersemester“, „Mitteilungen“, „Meine Kurse“; H3 Aktivität in „Als Nächstes“, Tagesgruppen der Fristen, Kursgruppen der Mitteilungen, Kurstitel. Lückenlos [F].

**Fokusreihenfolge:**
1. Sprunglink „Zum Inhalt springen“
2. Menü-Button (nur unter 992 px)
3. Marke
4. Hauptnavigation (4 Links)
5. Suche
6. Farbmodus
7. Nachrichten, Mitteilungen
8. Benutzermenü
9. „Kalender öffnen“
10. „Weiter lernen“
11. „Selbsttest Kapitel 4“ (Danach)
12. „Alle Termine“, dann jede Frist in zeitlicher Reihenfolge
13. „Alle gelesen“, Mitteilungen-Link im Kartenfuß
14. Kursfilter (4 Schaltflächen), Kurskarten (je 1 Link)
15. Prototyp-Steuerung, Fußzeile, Bottom-Navigation (mobil)

Auf Mobilgeräten folgt die Seitenspalte unter den Fristen; die Reihenfolge bleibt gleich, weil die Quellreihenfolge der visuellen entspricht.

**Tastatur:** Benutzermenü nach APG (Pfeile, Pos1, Ende, Esc, Tippsuche); Filter sind Toggle-Schaltflächen mit `aria-pressed`; Sheet-Dialog mit Fokusfalle, Esc schließt, Fokus kehrt zum Menü-Button zurück.

**Screenreader und Live-Regionen:** „Weiter lernen“ hat den Namen „Weiter lernen: Fallstudie Kostenrechnung einreichen, Kurs BWL-101, Frist morgen 23:59 Uhr, Status Entwurf, noch nicht eingereicht“ (US-E02-001 AK3; sichtbarer Text am Anfang, WCAG 2.5.3). Kurskarten haben genau einen Link mit dem Kurstitel. Ringe sind `role="img"` mit Wert im Namen, Balken native `progress` mit Label. Zähler stehen im Namen der Icon-Buttons („Mitteilungen, 3 neu“). Filterergebnis per `role="status"`, übrige Ansagen über den Live-Bereich der Seite.

**Kontraste [F]:** nur Token-Paare; axe-core 0 Verstöße in allen fünf Zuständen in Hell und Dunkel bei 320 px sowie in Hell, Dunkel und Hochkontrast bei 1280 px und 360 px. Status nie nur über Farbe: jeder Chip hat Text und Icon.

**Zielgrößen:** Hauptaktion 48 px, Listenzeilen 44 px, Bottom-Navigation 56 px, Kurskarten ganzflächig klickbar.

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen in allen Zuständen. Fristen brechen unter 576 px um: Uhrzeit entfällt (steht im Tagestitel und in der Unterzeile), Status rückt unter den Titel.

**Reduzierte Bewegung:** Skeleton-Schimmer, Karten-Hover und Ringanimation folgen den Motion-Tokens; bei reduzierter Bewegung keine Animation.

## 8 Dunkelmodus und RTL

- Dunkel: Karten auf `neutral-900`, „Als Nächstes“ mit dezentem Verlauf aus `surface-selected`; Kursmuster bleiben in Markenfarben (Bildersatz).
- Hochkontrast: Verlauf der Karte „Als Nächstes“ entfällt, Rahmen 2 px.
- RTL: Seitenspalte links, Pfeile gespiegelt, Fristen-Uhrzeit am rechten Rand, Zähler an der logischen Endkante. Geprüft in der RTL-Variante [F].

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/my/`, Layout `mydashboard` | `layout_dashboard` (Phase 5, 3.3), Fristen und Kurse oben; Slot `dashboard` ab R2 |
| „Als Nächstes“ | Plugin `block_ltqnext` | Completion API und Kalender-API, Feature-Flag (AK4) |
| Fristen | `block_timeline` ist ab 5.3 React und nicht per Mustache überschreibbar [F] | eigenes Template im Dashboard-Layout auf Basis der Kalender-API (Phase 5, 3.4); `block_timeline` optional |
| Kurskarten | T18 `core_course/coursecard`, T19 `block_myoverview/view-cards` | Muster aus Markenfarben, Fortschritt als Zahl und Balken (T20 `core/progress_bar`) |
| Mitteilungen | Core Messaging und Notification API | Darstellung im Theme, Gruppierung nach Kurs (US-E02-011, R1.5) |
| Kopfleiste | T01 `theme_boost/navbar`, T10 `core/user_menu`, T06 | Renderer `theme_ltq\output\core_renderer` liefert Kontext; ab 5.3 rendert React die Primärnavigation, Gestaltung dann über Tokens und `primary_extend` (OP-5.FP01), Mustache nur als Fallback ohne JavaScript |
| Mobile Navigation | T02 `theme_boost/primary-drawer-mobile` | Bottom-Navigation als Ergänzung zu T02, Ziele aus der Steuerkonsole über `primary_extend` |
| Sprunglinks | T07 `core/skip_links` | unverändert plus zusätzliche Sprungziele |

## 10 Offene Designfragen

1. Auswahlregel für „Als Nächstes“ bei gleichrangigen Fristen: Kursreihenfolge oder zuletzt besuchter Kurs?
2. Überfällige Einträge: Wie lange bleiben sie oben (bis Fristende plus 7 Tage, oder bis die Lehrperson schließt)?
3. „Im Plan“ setzt ein Semesterziel voraus (US-E08-005 AK4, freiwillig). Ohne Ziel entfällt der Satz; Formulierung im Nutzertest prüfen.
4. Kursfilter: Bleibt die Auswahl gespeichert (Nutzerpräferenz) oder startet jede Sitzung mit „Laufend“?
5. Mitteilungen auf dem Dashboard und in der Glocke doppeln sich; Vorschlag: Dashboard zeigt höchstens 4, Rest in der Glocke.
