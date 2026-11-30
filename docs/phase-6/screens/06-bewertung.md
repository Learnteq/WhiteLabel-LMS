# Screen 06: Bewertung

Stand: 2026-11-30 · Datei: `design/screens/06-bewertung.html` · Mandant im Beispiel: Hochschule Lindenau (`data-ltq-brand="lindenau"`) · Kernseite KS-16 [R]
Kennzeichnung: **[F]** Fakt (im Prototyp gemessen bzw. im Repository belegt), **[A]** Annahme, im Theme-Spike zu prüfen, **[E]** Empfehlung bzw. Entscheidung dieses Dokuments.

## 1 Zweck

Eine Abgabe öffnen, bewerten und zur nächsten springen, ohne die Ansicht zu wechseln. Liste der Abgaben, Dokument und Bewertungsraster stehen nebeneinander; „Speichern und nächste“ ist die einzige Hauptaktion. Fortschritt und Filter (offen, verspätet, ohne Abgabe) beantworten, wie viel Arbeit noch bleibt. Die Vorschau des Notenschemas zeigt als Dialog, wie die Endnote entsteht.

## 2 Personas

- **P02 Tobias, Lehrender** (Hauptpersona): bewertet 20 Exposés an einem Abend am 13-Zoll-Laptop, oft nur mit Tastatur.
- **P01 Lea, Lernende** (indirekt): erhält Raster, Punkte und Feedback; sieht die Bewertung erst nach Freigabe.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E06-001 | Abgabe in höchstens 3 Klicks bewerten | MVP | AK1 Eintrag öffnen (Klick 1, vom Dashboard US-E02-006 oder aus der Liste), bewerten, „Speichern und nächste“ öffnet die nächste offene Abgabe; AK2 bei 1280 × 800 sind Dokument und Bewertung gleichzeitig sichtbar, beide scrollen getrennt; AK3 Tab-Folge Raster, Feedback, „Speichern und nächste“; AK4 Dialog „Ungespeicherte Bewertung“ vor jedem Wechsel |
| US-E06-003 | Bewertungsraster mit Vorlagen | MVP | AK1 je Kriterium eine Stufe per Klick oder Pfeiltasten (Radiogruppe), Summe und Note werden automatisch berechnet |
| US-E06-009 | Bewertungsfortschritt sichtbar | MVP | AK1 „18 von 38 Abgaben bewertet“ mit Balken, Chips „Offen 20“, „Verspätet 3“, „Ohne Abgabe 4“; AK2 Filter in 1 Klick, Ergebnis wird angesagt |
| US-E06-015 | Assistent für Notenschema und Gewichtung | MVP | Dialog mit Schritt 4 von 4 „Vorschau“: Gewichte, 3 Beispielergebnisse mit Rechenweg als Text und Endnote (AK2), Hinweis auf 18 betroffene Teilnehmende; AK3 Summe ungleich 100 % sperrt „Schema speichern“ und nennt die Kategorie; AK4 Stepper mit „Schritt 4 von 4“, Tabelle mit Spalten- und Zeilenüberschriften |
| US-E02-006 | Lehrenden-Dashboard mit offenen Bewertungen | MVP | Einstieg in diesen Screen (Klick 1 der 3) |
| US-E06-008 | Anonyme Bewertung | MVP | vorbereitet: Liste und Panel zeigen Namen nur über `data-name`; bei aktiver anonymer Bewertung stehen dort Teilnehmernummern [E] |
| US-E12-003 | Light- und Dark-Modus | MVP | Umschalter in der Kopfleiste |
| US-E18-002, US-E18-003, US-E18-004 | Tastatur, Screenreader, Zoom 400 % | MVP | siehe Abschnitt 7 |
| US-E19-002 | CSP ohne Inline-Skripte | MVP | Daten der Abgaben als `data`-Attribute, kein Inline-Skript [F] |

## 4 Adressierte Pain Points

- **PP-08** Bewertungsbuch verwirrend und fehleranfällig: Rechenweg der Endnote als Text, Fehler bei Gewichten verhindern das Speichern.
- **PP-10** Zu viele Klicks: Liste, Dokument und Bewertung in einer Ansicht, „Speichern und nächste“, Strg + Enter.
- **PP-19** Lernende verstehen Notenstatus nicht: Badge „Für Lernende noch nicht sichtbar“ macht die Freigabe für Lehrende sichtbar.
- **PP-25** Barrieren für Tastatur und Screenreader: Raster als echte Radiogruppen, Ansagen bei Wechsel und Speichern.

## 5 Aufbau

1. Kopfleiste (T01, breite Variante).
2. Kompakter Seitenkopf (T11): Brotkrumen, H1 „Exposé zur Hausarbeit bewerten“, Frist, Raster, Teilnehmende; Aktionen „Notenschema“ (Dialog) und „Bewertungsbuch“.
3. Fortschrittsleiste: Zahl und Balken, Filter-Chips.
4. Arbeitsbereich ab 1200 px dreispaltig (17 rem, flexibel, 23 bis 27 rem), Dokument und Panel sticky mit eigener Höhe; 992 bis 1199 px Liste oben eingeklappt, darunter Dokument und Panel; unter 992 px alles untereinander.
5. Abgabenliste: Avatar, Name, Eingang, Status-Badge (Eingereicht, Verspätet, Keine Abgabe, Note), aktuelle Abgabe mit Balken und `aria-current`.
6. Dokumentansicht: Dateiname, Seitenzahl, Zoom, Download; gerenderte PDF-Seiten mit Markierung.
7. Bewertungspanel: Person, Eingang, Position „1 von 20 offen“, vor und zurück; Status; Raster mit 4 Kriterien als Stufenkarten; Summe „42 von 50 Punkten“, „Note 2,0 · 84,0 %“; Feedback; Mitteilung bei Freigabe; Fuß mit Speicherstatus, „Entwurf speichern“, „Speichern und nächste“.
8. Dialoge: „Ungespeicherte Bewertung“, „Notenschema und Gewichtung“.

## 6 Zustände

| Zustand | Auslöser | Darstellung |
|---|---|---|
| Standard | ohne Parameter | Jana Petersen geöffnet, Raster ausgefüllt, ungespeicherte Änderungen |
| Leer | `?zustand=leer` oder letzte Abgabe gespeichert | „Alle Abgaben bewertet“ mit „Bewertungen freigeben“ und „4 Teilnehmende ohne Abgabe anschreiben“ |
| Laden | `?zustand=laden` | Skeletons für Liste, Dokument und Panel, `aria-busy` |
| Fehler | `?zustand=fehler` | Speichern schlägt fehl: Meldung im Panel, Fokus auf „Erneut speichern“, Eingaben bleiben |
| Erfolg | `?zustand=erfolg` bzw. nach Speichern | Erfolgsmeldung bzw. Toast „Bewertung für … gespeichert“, nächste Abgabe geöffnet, Liste und Zähler aktualisiert |
| Unvollständig | Speichern ohne alle Kriterien | Hinweis am Raster, Fokus auf das erste offene Kriterium |
| Notenschema fehlerhaft | Gewichte ändern | „Summe 90 %. … Passen Sie die Kategorie „Hausarbeit“ an.“, Felder `aria-invalid`, Speichern gesperrt |

## 7 Barrierefreiheit

### 7.1 Landmarken und Überschriften

- `header`, `nav` „Hauptnavigation“, Suche; `main`; `nav` „Brotkrumen“; Region „Bewertungsfortschritt“ (`section` mit H2); `nav` „Abgaben“; Region „Abgabe als Dokument“ und scrollbare Region „Dokumentseiten 1 und 2 von 6“ (fokussierbar); Formular „Bewertung für Jana Petersen“; `footer`.
- H1 Seitentitel; H2 Bewertungsfortschritt (versteckt), Abgaben, Abgabe als Dokument (versteckt), Name der Person im Panel; H3 Bewertungsraster. Die Überschriften der PDF-Seite sind Teil des Dokuments, nicht der Seitenstruktur.

### 7.2 Fokusreihenfolge

1. Sprunglink
2. Kopfleiste
3. Brotkrumen, „Notenschema“, „Bewertungsbuch“
4. Filter-Chips
5. Abgabenliste (Zusammenfassung unter 1200 px, dann Einträge)
6. Zoom, Download, Dokumentbereich
7. Vorherige, nächste Abgabe
8. Raster: 4 Radiogruppen, je ein Tab-Stopp
9. Feedback
10. Mitteilung bei Freigabe
11. „Entwurf speichern“, „Speichern und nächste“
12. Zustandsleiste

### 7.3 Tastaturbedienung

- Raster: Tab zur Gruppe, Pfeiltasten wählen die Stufe (native Radios). Strg + Enter im Formular speichert und öffnet die nächste Abgabe (`aria-keyshortcuts`).
- Wechsel mit ungespeicherten Änderungen öffnet einen modalen Dialog mit drei Wegen: Abbrechen, Verwerfen und wechseln, Speichern und wechseln.
- Nach dem Wechsel liegt der Fokus auf dem Namen der Person (`tabindex="-1"`), nicht am Seitenanfang.

### 7.4 Ansagen und Live-Bereiche

- `#lt-live`: „Abgabe von Malik Haddad geöffnet. 1 von 19 offen.“, Filter („3 Einträge: verspätet“), Zoom, Entwurf gespeichert.
- `#lt-alert`: Speicherfehler, unvollständiges Raster, Gewichtsfehler.
- Summe als `output` (Status), Note mit `aria-live="polite"`; Gewichtssumme im Dialog `aria-live="polite"`; Toasts in der Toast-Region des Design-Systems.

### 7.5 Kontraste, Zielgrößen, Zoom, Bewegung

- Gewählte Stufe: Rahmen, Fläche, Häkchen und Farbe der Punkte, nicht nur Farbe. Status in der Liste immer als Text.
- Stufenkarten mindestens 84 × 60 px, Chips 32 px, Listeneinträge 44 px [F].
- Reflow ohne horizontales Scrollen bei 360 px [F]; Tabelle im Dialog in fokussierbarem Scrollbereich.
- PDF-Seite bleibt hell (Bildausnahme wie bei Kurskarten), Text darauf `neutral-900` auf Weiß.
- Zoom der Seite per `transform` mit 200 ms; bei reduzierter Bewegung sofort.

Ergebnis QA [F]: 10 Läufe, 0 axe-Verstöße, keine CSP-Verstöße, kein horizontales Scrollen.

## 8 Dark Mode und RTL

- Dunkel: Panels auf `surface-default`, Dokumentbereich `surface-sunken`; die PDF-Seite bleibt hell wie das Original. Gewählte Stufen nutzen `surface-selected` und `action-primary-bg`.
- RTL: dreispaltiges Raster spiegelt automatisch (Liste rechts); vor und zurück mit `ltq-icon--dir`; der Akzentbalken des aktuellen Eintrags sitzt an der Startkante.

## 9 Umsetzung in Moodle

| Bereich | Kern | Umsetzung |
|---|---|---|
| Seite | `mod_assign` Bewertungsansicht `/mod/assign/view.php?id=…&action=grader` | Template-Overrides `neu:theme_bewertungsansicht` (Phase 5, 3.4) mit Vertragstest; Layout `layout_standard` mit eingeklapptem Drawer |
| Liste | Benutzerauswahl der Bewertungsansicht [A: Template-Namen je Zweig 5.0 bis 5.3 prüfen] | Darstellung als Liste mit Status, Filter über die Kernfilter der Aufgabe |
| Fortschritt | Zusammenfassung der Aufgabe | Zahlen und Filterlinks (US-E06-009), keine eigene Datenhaltung |
| Dokument | PDF-Anmerkungen `assignfeedback_editpdf` | nur Rahmen und Werkzeugleiste im Token-Design; Rendering des Kerns |
| Raster | `gradingform_rubric` | Override des Bewertungs-Templates als Stufenkarten; Berechnung durch den Kern |
| Speichern und nächste | Webservice der Bewertungsansicht | Prüfung auf ungespeicherte Änderungen bleibt im Kern-JS; Theme gestaltet den Dialog über `core/modal` [A] |
| Notenschema | `local_ltqassessment` (US-E06-015) über Core Grades API | Dialog als modales Formular des Plugins |
| Kopfleiste, Header | T01, T08, T10, T11 | ab 5.3 Navigation in React, Anpassung über Tokens (OP-5.FP01) |

## 10 Offene Designfragen

1. Zählt das Wählen von Rasterstufen als Klicks im Sinne von US-E06-001 AK1? Mit Raster sind es 1 + Anzahl Kriterien + 1. Vorschlag: AK auf „ohne Raster“ präzisieren oder Tastaturkürzel 0 bis 3 je Kriterium ergänzen.
2. Note überschreiben bei Raster: als ausklappbares Feld unter der Summe oder nur im Bewertungsbuch?
3. Liste zwischen 992 und 1199 px: eingeklappt oben oder als schmale Spalte mit Avataren?
4. Freigabe der Bewertungen: im Seitenkopf oder nur im Leerzustand „Alle Abgaben bewertet“?
5. Feedback-Bausteine (US-E06-002, R2) und Audiofeedback (US-E06-004): Platz als Werkzeugleiste über dem Feedbackfeld reservieren?
