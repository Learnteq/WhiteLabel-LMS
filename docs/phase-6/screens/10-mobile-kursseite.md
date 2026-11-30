# Screen 10: Mobile Kursseite

Stand: 2026-11-30 · Datei: `design/screens/10-mobile-kursseite.html` · Mandant im Beispiel: Corvana Academy, Pflichtschulung „Datenschutz im Arbeitsalltag 2026“ · Kernseite KS-19 [R]
Kennzeichnung: **[F]** Fakt, **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Ein Kurs auf dem Smartphone, bedienbar mit einem Daumen: oben Titel, Dauer, Frist und Fortschritt, darunter Module als Akkordeon mit 56 px hohen Zeilen, unten eine feste Aktionsleiste „Weiter lernen“ über der Bottom-Navigation. Der Kursindex öffnet als Bottom Sheet.

## 2 Personas

- **P01 Lernende** (Sara Klein, Corvana Academy).
- **P03 Mira, Kursautorin** (mittelbar): Module, Lektionen und Freischaltregeln stammen aus ihrem Kursaufbau.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E04-001 | Vollständig responsive Oberfläche | MVP | 360 px Entwurf, 320 px geprüft |
| US-E04-002 | Ausreichend große Bedienelemente | MVP | App-Leiste 48 px, Modulköpfe und Lektionen 56 px, „Weiter lernen“ 48 px (AK3) |
| US-E03-001 | Kursstart mit „Weiter lernen“ | MVP | Aktionsleiste immer sichtbar, Fortschritt im Kopf |
| US-E03-002 | Einklappbare Abschnitte mit gemerktem Zustand | MVP | Module klappbar, Zustand gespeichert, aktuelles Modul offen |
| US-E03-003 | Aktivitätsabschluss verständlich anzeigen | MVP | Status je Lektion als Icon mit Namen „erledigt“ bzw. „offen“, Modulstatus im Namen |
| US-E03-007 | Verständliche Zugangsvoraussetzungen | MVP | „Verfügbar, sobald Sie Modul 2 abgeschlossen haben.“ |
| US-E03-008 | Videos mit Untertiteln | MVP | „Video, 4 Minuten, mit Untertiteln“ |
| US-E08-002 | Zertifikat als PDF mit Prüfcode | MVP | Zustand „Abgeschlossen“ mit „Zertifikat herunterladen“ |
| US-E11-007 | Gültigkeitsdatum auf Pflichtschulungszertifikaten | R1.5 | „gilt bis Dezember 2027“ |
| US-E02-004 | Flache Primärnavigation | MVP | Bottom-Navigation, „Kurse“ aktuell |
| US-E12-003 | Light- und Dark-Modus | MVP | Umschalter in der App-Leiste |

## 4 Adressierte Pain Points

- **PP-31** Lange Kursseiten und große Karten: Module als kompaktes Akkordeon, nur das aktuelle offen, Lektionen einzeilig mit Dauer.
- **PP-06** Mobile Funktionslücken: Kursindex, Fortschritt und Abschluss vollständig im Browser.
- **PP-10** Zu viele Klicks: „Weiter lernen“ immer in der Daumenzone.
- **PP-15** Uneinheitliche Kursräume: gleiches Muster wie die Desktop-Kursseite.

## 5 Aufbau

1. **App-Leiste** (sticky, 56 px): Zurück (48 px, Pfeil spiegelt in RTL), Kurztitel (abgeschnitten mit Auslassung, voller Titel steht in H1), Farbmodus, „Kursindex öffnen“.
2. **Kopf**: Eyebrow „Pflichtschulung · Compliance“, H1 Titel, Dauer und Frist, „2 von 5 Modulen erledigt“ mit 40 % und Balken.
3. **Module** (H2 mit „Alle aufklappen“): je Modul H3 mit Schalter (Nummer bzw. Häkchen oder Schloss, Titel, Lektionen und Minuten, Chevron). Offen: Lektionen mit Typ-Icon, Titel als Link, Art und Dauer, Status; die aktuelle Lektion mit Fläche und „Hier weitermachen“. Gesperrt: Klartext mit Bedingung.
4. **Aktionsleiste** fest über der Bottom-Navigation: „Weiter lernen“ volle Breite.
5. **Bottom Sheet „Kursindex“**: natives `dialog` mit Griff, Liste der Module mit Status-Icon, aktuelle Position markiert; ein Link schließt das Sheet und springt zum Modul.
6. **Fußzeile**, **Bottom-Navigation**, Prototyp-Steuerung.

## 6 Zustände

| Zustand | Wert | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben |
| Laden | `laden` | Module als Skeleton-Karten mit `aria-busy`, Fortschritt und Aktionsleiste bleiben |
| Abgeschlossen (Erfolg) | `abgeschlossen` | 5 von 5 und 100 % im Erfolgston, Karte „Schulung abgeschlossen“ mit Ergebnis und Gültigkeit, Aktionsleiste „Zertifikat herunterladen“ |
| Gesperrt | im Standard | Module 3 bis 5 mit Schloss und Bedingung |
| Leer | n/a | eine Schulung ohne Module wird nicht veröffentlicht (Qualitätscheck US-E05-013, Kursautorin); kein eigener Zustand |

## 7 Barrierefreiheit

**Landmarks:** `header` (App-Leiste, banner), `main#inhalt`, `aside` Prototyp, `footer`, `nav` „Hauptnavigation“ (Bottom-Navigation), im Sheet `nav` „Module der Schulung“.

**Überschriften:** H1 Schulungstitel; H2 „Module“ bzw. „Schulung abgeschlossen“; H3 je Modul (enthält den Schalter); Sheet H2 „Kursindex“.

**Fokusreihenfolge:**
1. Sprunglink
2. Zurück
3. Farbmodus
4. Kursindex öffnen
5. „Alle aufklappen“
6. Modul 1 bis 5 (Schalter), im offenen Modul die Lektionslinks
7. Prototyp-Steuerung, Fußzeile
8. Aktionsleiste „Weiter lernen“
9. Bottom-Navigation
Im Sheet: Schließen, dann fünf Modul-Links; Esc oder Tippen auf den Hintergrund schließt, Fokus kehrt zu „Kursindex öffnen“ zurück.

**Tastatur:** Modulschalter mit Enter und Leertaste, `aria-expanded`; Sheet mit Fokusfalle (natives `showModal`).

**Screenreader und Live-Regionen:** Der Modulschalter liest „Modul 2: Personenbezogene Daten erkennen, 3 Lektionen · 9 Minuten, in Bearbeitung“ (Status visuell verborgen ergänzt); Lektionsstatus als `role="img"` mit Namen; der Kurztitel der App-Leiste ist kein Heading, damit H1 eindeutig bleibt. „Weiter lernen“ nennt Lektion und Modul. Ansagen beim Auf- und Zuklappen aller Module über den Live-Bereich.

**Kontraste [F]:** axe-core 0 Verstöße in allen Zuständen, Hell, Dunkel und Hochkontrast. Erledigt-Status Grün mit Häkchen und Namen, offen als Kreis mit Namen; Farbe nie allein.

**Zielgrößen:** alle Ziele mindestens 44 px, Lektionszeilen und Modulköpfe 56 px, ganze Lektionszeile klickbar.

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen. Fokussierte Elemente bleiben über Aktionsleiste und Bottom-Navigation sichtbar (`scroll-padding-block-end` 8 rem, WCAG 2.4.11).

**Reduzierte Bewegung:** Sheet gleitet mit 280 ms aus dem unteren Rand (Herkunft erklärt), Chevron dreht in 150 ms; bei reduzierter Bewegung sofort.

## 8 Dunkelmodus und RTL

- Dunkel: Aktionsleiste und Navigation mit 94 % deckender Fläche und Unschärfe; aktuelles Modul mit Rahmen in Markenfarbe Stufe 400.
- RTL: Zurück-Pfeil zeigt nach rechts, Chevrons und Index gespiegelt, Fortschrittsbalken füllt von rechts.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/course/view.php` | `layout_course`; unter 768 px App-Leiste statt Kopfleiste, Aktionsleiste aus T11-Kontext |
| Module, Lektionen | T13 Abschnitt, T14 Aktivität, T15 Abschluss, T16 Voraussetzung | gleiche Overrides wie Screen 03, mobile Darstellung nur per CSS |
| Kursindex als Sheet | `core_courseformat/local/courseindex/courseindex` [A], Drawer des Kerns | Darstellung des Kern-Drawers als Sheet unter 768 px (KS-19) |
| Bottom-Navigation | T02 | siehe Screen 10 Dashboard; ab 5.3 OP-5.FP01 |
| Zertifikat | `mod_customcert` bzw. Plugin aus Phase 2 (US-E08-002) | Link aus dem Abschlusszustand |
| Fortschritt | Completion API, T20 | nur lesend |

## 10 Offene Designfragen

1. Aktionsleiste und Bottom-Navigation zusammen belegen 120 px. Ausblenden der Bottom-Navigation beim Scrollen nach unten? Risiko für Orientierung; Nutzertest.
2. Kurztitel in der App-Leiste: abgeschnitten oder zweizeilig?
3. Gesperrte Module eingeklappt anzeigen (heute) oder als einzeilige Liste ohne Schalter?
4. Rückweg: „Zurück zur Startseite“ oder zur letzten Ansicht (Browserverlauf)?
