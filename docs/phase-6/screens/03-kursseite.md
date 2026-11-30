# Screen 03: Kursseite

Stand: 2026-11-30 · Datei: `design/screens/03-kursseite.html` · Mandant im Beispiel: Hochschule Lindenau, Kurs BWL-101 · Kernseite KS-04 [R], mobil KS-19
Kennzeichnung: **[F]** Fakt, **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Die Kursseite zeigt auf einen Blick, wo die Lernende steht und wie es weitergeht: Fortschritt und „Weiter lernen“ im Kurs-Header, ein Kursindex mit Erledigt und Offen, Abschnitte, die sich einklappen und den Zustand behalten, und Aktivitäten, deren Abschlussbedingungen als Text dastehen. Die kompakte Darstellung verhindert die langen Kursseiten, die Moodle-Nutzende kennen (PP-31).

## 2 Personas

- **P01 Lea, Lernende** (Hauptpersona).
- **P03 Mira, Kursautorin** (mittelbar): Abschnitte, Beschreibungen und Bedingungen kommen aus ihrem Kursaufbau; die Darstellung muss mit kurzen und langen Kursen funktionieren.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E03-001 | Kursstart mit „Weiter lernen“ | MVP | AK1 Fortschritt in Prozent und „Weiter lernen“ zur zuletzt besuchten offenen Aktivität; AK2 Zustand „Kursstart“ mit „Kurs starten“; AK3 Zustand „Ohne Abschlussverfolgung“ ohne Fortschritt und ohne Leerraum |
| US-E03-002 | Einklappbare Abschnitte mit gemerktem Zustand | MVP | AK1 aktueller Abschnitt offen, andere zu; AK2 Zustand wird gespeichert (Prototyp lokal, Theme als Nutzerpräferenz); AK3 Enter und Leertaste, `aria-expanded` |
| US-E03-003 | Aktivitätsabschluss verständlich anzeigen | MVP | AK1 jede Bedingung als Text „erledigt“ oder „offen“; AK2 „Als erledigt markieren“ ohne Neuladen, Kurs-Header und Index aktualisieren sich; AK3 Name des Buttons enthält Aktivität |
| US-E03-007 | Verständliche Zugangsvoraussetzungen | MVP | AK1 „Verfügbar, sobald Sie … abgeschlossen haben“ mit Link; AK2 Datum im Format der Sprache („Montag, 7. Dezember 2026, 8:00 Uhr“); AK3 „Gesperrt“ als Text |
| US-E03-008 | Videos mit Untertiteln und Transkript | MVP | Hinweis „mit Untertiteln“ und Transkript in der Aktivitätsbeschreibung |
| US-E03-009 | Vor und zurück zwischen Aktivitäten | MVP | Ziel der Index-Links; die Navigation selbst zeigt Screen 04 |
| US-E03-011 | Geschätzte Bearbeitungszeit | R2 | Minutenangaben an Aktivitäten und Abschnitten, entfallen ohne Wert |
| US-E06-017 | Eindeutiger Abgabestatus | MVP | AK1 „Entwurf, noch nicht eingereicht“ an der Aufgabe auf der Kursseite |
| US-E02-012 | Stabile Reihenfolge der Kurs-Sekundärnavigation | R1.5 | Bereichsnavigation Kurs, Noten, Ankündigungen, Teilnehmende, Kalender ohne „Mehr“-Menü |
| US-E12-006 | Seitenlayouts für Kernseiten | MVP | Layout „Kurs“ mit Kursindex und Inhaltsspalte |
| US-E08-005 | Persönlicher Fortschritt statt Vergleich | R1.5 | Fortschritt ohne Vergleich mit anderen |

## 4 Adressierte Pain Points

- **PP-31** Lange Kursseiten: kompakte Ansicht als Standard (Beschreibungen ausgeblendet, Bedingungen bleiben), nur der aktuelle Abschnitt offen, „Alle aufklappen“.
- **PP-10** Zu viele Klicks: „Weiter lernen“ springt zur Aktivität; Kursindex mit Status.
- **PP-19** Abgabestatus unklar: Status der Aufgabe als Text auf der Kursseite.
- **PP-15** Uneinheitliche Kursräume: Abschnitte und Aktivitäten folgen immer demselben Muster, unabhängig vom Kursformat.
- **PP-30** Versteckte Sekundärnavigation: alle Kursbereiche sichtbar, horizontal scrollbar statt „Mehr“.

## 5 Aufbau

1. **Kopfleiste** wie Screen 02, „Meine Kurse“ aktuell.
2. **Kurs-Header** (T11): Brotkrumen, Eyebrow mit Kurskürzel, Semester und ECTS, H1 Kurstitel, Lehrende, Teilnehmende, Vorlesungstermin; rechts Fortschrittsblock mit Ring 64 %, „9 von 14 Aktivitäten · nächste Frist morgen“ und „Weiter lernen“ (48 px). Darunter Bereichsnavigation als Links mit `aria-current`.
3. **Kursindex** (links, ab 992 px sticky): Zusammenfassung mit Ring und nächster Frist, Abschnitte einklappbar mit Zähler „2/5“, Aktivitäten mit Status-Icon (`role="img"`, Name „erledigt“ bzw. „offen“), aktuelle Position mit `aria-current="location"`. Unter 992 px als Schaltfläche „Kursindex anzeigen“ über dem Inhalt.
4. **Inhalt**: H2 „Kursinhalte“ mit Hinweis, dass Ansicht und Klappzustand gespeichert werden; Umschalter „Kompakt“ und „Ausführlich“; „Alle aufklappen“. Ankündigung als Alert. Abschnitte als Karten: Kopf mit Chevron, Titel, Badge („Abgeschlossen“, „Aktuelle Woche“, „Gesperrt“) und Fortschritt „2 von 5 erledigt“ mit schmalem Balken. Der aktuelle Abschnitt trägt einen Rahmen in Markenfarbe und eine Zusammenfassung mit Lernzeit.
5. **Aktivität** (T14 bis T16): Typ-Kachel (Farbe je Typ, nie für Status), Typ und Dauer, Titel als H4-Link, Beschreibung (nur ausführlich), Bedingungen als Chips mit Icon und Text, rechts Status („Erledigt“, „offen“, „Entwurf, noch nicht eingereicht“, „optional“). Die aktuelle Aktivität hat eine Markierung an der Startkante, „Hier weitermachen“ und „Als erledigt markieren“.
6. **Gesperrte Abschnitte**: Woche 4 mit Datum, Prüfungsvorbereitung mit Voraussetzung und Link.

## 6 Zustände

| Zustand | Wert | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben |
| Laden | `laden` | Abschnitte als Skeleton-Karten mit `aria-busy`, Text „Kursinhalte werden geladen“ |
| Kursstart | `neu` | Fortschrittsblock „Noch nicht begonnen“, Ring 0 %, „Kurs starten“ zur ersten Aktivität, Hinweis „Willkommen im Kurs“ (US-E03-001 AK2). Im Prototyp ändert sich nur der Header; die Status der Aktivitäten zeigen den Standardstand |
| Ohne Abschlussverfolgung | `ohne-abschluss` | Fortschritt, Bedingungen, Status und Zähler entfallen ohne Leerraum; „Weiter lernen“ führt zur zuletzt besuchten Aktivität (US-E03-001 AK3) |
| Erfolg (Interaktion) | ohne Wert | „Als erledigt markieren“ an Kapitel 4: Button wird „Erledigt“, Bedingung „erledigt“, Index-Icon, Abschnittszähler „3 von 5“, Header 71 % und Ring aktualisieren sich; Toast „Als erledigt markiert“ und Ansage im Live-Bereich [F] |

## 7 Barrierefreiheit

**Landmarks:** banner, `nav` „Hauptnavigation“, Suche, `main#inhalt`, `nav` „Brotkrumen“, `nav` „Kursbereiche“, `nav#kursindex` „Kursindex“, `aside` Prototyp, contentinfo, `nav` „Mobile Navigation“.

**Überschriften:** H1 Kurstitel; H2 „Kursinhalte“; H3 je Abschnitt (enthält die Klapp-Schaltfläche); H4 je Aktivität. Der Index nutzt keine Überschriften, damit die Hierarchie des Inhalts eindeutig bleibt.

**Fokusreihenfolge:**
1. Sprunglink „Zum Inhalt springen“
2. Sprunglink „Zum Kursindex springen“
3. Kopfleiste (wie Screen 02)
4. Brotkrumen
5. „Weiter lernen“
6. Bereichsnavigation (5 Links)
7. Kursindex: Abschnittsschalter und Aktivitätslinks (bzw. „Kursindex anzeigen“ unter 992 px)
8. „Kompakt“, „Ausführlich“, „Alle aufklappen“
9. Link der Ankündigung
10. je Abschnitt: Schalter, dann je Aktivität Titel-Link und ggf. „Als erledigt markieren“
11. Link zur Voraussetzung im gesperrten Abschnitt
12. Prototyp-Steuerung, Fußzeile

**Tastatur:** Abschnitte schalten mit Enter und Leertaste (natives `button`); Index-Links springen zur Aktivität und klappen den Zielabschnitt dabei auf; „Alle aufklappen“ wechselt zu „Alle einklappen“. Kein Fokusverlust beim Klappen.

**Screenreader und Live-Regionen:** Abschnittsschalter mit `aria-expanded` und `aria-controls`; Abschnittsfortschritt als `progress` mit Label aus Titel und Zähler; Bedingungen als Liste „Abschlussbedingungen“ mit Text; der Abschluss-Button heißt „Als erledigt markieren: Kapitel 4: Teilkostenrechnung“ bzw. nach dem Markieren „Erledigt: Kapitel 4: Teilkostenrechnung“ (US-E03-003 AK3). Ansagen über den Live-Bereich: Ansicht gewechselt, alle Abschnitte auf- bzw. zugeklappt, Abschluss mit neuem Kursfortschritt. Gesperrte Abschnitte nennen „Gesperrt“ und die Bedingung im Text.

**Kontraste [F]:** axe-core 0 Verstöße in allen Zuständen, Hell und Dunkel bei 320 px sowie Hell, Dunkel, Hochkontrast bei 1280 und 360 px. Typfarben der Kacheln stammen aus Statusflächen, tragen aber keine Bedeutung allein; der Typ steht als Text darüber.

**Zielgrößen:** Abschnittsschalter 44 px hoch, Index-Links 40 px, „Weiter lernen“ 48 px, Abschluss-Button 32 px (Desktop) mit ausreichendem Abstand (WCAG 2.5.8).

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen; Aktivitäten stellen den Status unter den Titel; der Index wird zur Schaltfläche über dem Inhalt; die Bereichsnavigation scrollt in sich.

**Reduzierte Bewegung:** Chevron-Drehung und Ringanimation laufen über Motion-Tokens (150 ms und 400 ms) und entfallen bei reduzierter Bewegung; Scrollen zum Ziel springt dann.

## 8 Dunkelmodus und RTL

- Dunkel: Abschnitte `surface-default` der Dunkelpalette, aktuelle Aktivität mit `surface-selected` zu 55 %. Hochkontrast: 2 px Rahmen um Abschnitte, aktuelle Aktivität mit Kontur statt Fläche.
- RTL: Index rechts, Markierung der aktuellen Aktivität an der rechten Kante (logische Eigenschaft), Chevron eingeklappt zeigt nach links (`rotate(90deg)` in RTL), Ring gespiegelt.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/course/view.php`, Layout `course` | `layout_course` mit Slot `coursehome` oberhalb der Abschnitte (R2) |
| Kurs-Header | T11 `core/full_header` | Fortschritt und „Weiter lernen“ aus Completion API und Log-Store (nur lesend), Renderer `theme_ltq\output\core_renderer` |
| Abschnitt | T13 `core_courseformat/local/content/section` | einklappbar, Zustand als Kern-Benutzereinstellung je Kurs [A: Präferenzname im Spike prüfen]; reaktiver Kurseditor beachten (Risiko hoch) |
| Aktivität | T14 `core_courseformat/local/content/cm` | Typ-Kachel, Dauer (US-E03-011, R2), Beschreibung je Ansicht |
| Abschluss | T15 `core_courseformat/local/content/cm/completion` | Bedingungen als Text, manueller Abschluss über die Kern-Funktion ohne Neuladen |
| Voraussetzungen | T16 `core_courseformat/local/content/cm/availability` | Klartext mit Link, Datum in Sprache und Zeitzone |
| Kursindex | `core_courseformat/local/courseindex/courseindex` [A] | Status je Aktivität, aktuelle Position; Drawer unter 992 px |
| Abgabestatus | Paket `neu:theme_abgabestatus` (Phase 5) | „Entwurf, noch nicht eingereicht“ an der Aufgabe |
| Bereichsnavigation | Sekundärnavigation des Kerns | bis 5.2 Layout und Override; ab 5.3 React, dann Knotenreihenfolge vor dem Rendern und Tokens (OP-5.FP01, US-E02-012) |
| Ansicht kompakt | Theme | Präferenz je Person; reine Darstellung, keine Datenänderung |
| Erweiterungen | neutrale Ausgaberegion `theme_ltq\hook\region_extend` (ADR-0016) | ohne Registrierung unsichtbar, kein Platzhalter |

## 10 Offene Designfragen

1. Standardansicht: „Kompakt“ für alle, oder je Kurs durch die Autorin wählbar? Vorschlag: Kompakt als Standard, Person entscheidet.
2. Anrede in Voraussetzungen: US-E03-007 AK1 formuliert mit „du“, die Oberfläche siezt. Vorschlag: Anrede als Mandanteneinstellung, Prototyp mit „Sie“; Story-Text angleichen.
3. Optionale Aktivitäten: zählen nicht zum Fortschritt; reicht die Kennzeichnung „optional“ oder braucht es eine eigene Gruppe?
4. Kursindex bei sehr großen Kursen (über 15 Abschnitte): Suche im Index oder nur Abschnitte ohne Aktivitäten?
5. Typfarben der Aktivitäten: helfen sie beim Scannen oder konkurrieren sie mit Statusfarben? Nutzertest mit Graustufen.
