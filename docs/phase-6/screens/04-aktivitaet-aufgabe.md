# Screen 04: Aktivität Aufgabe

Stand: 2026-11-30 · Datei: `design/screens/04-aktivitaet-aufgabe.html` · Mandant im Beispiel: Hochschule Lindenau, Aufgabe „Fallstudie Kostenrechnung“ in BWL-101 · Kernseite KS-05 [R]
Kennzeichnung: **[F]** Fakt, **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Lernende sollen nie wieder eine Frist verpassen, weil eine Datei nur als Entwurf gespeichert war. Der Abgabestatus steht ganz oben, als Text, mit Ton, Icon und Ablaufanzeige. „Jetzt einreichen“ ist ohne Scrollen sichtbar. Nach dem Einreichen gibt es eine Eingangsbestätigung mit Datum, Uhrzeit, Eingangsnummer und Dateinamen.

## 2 Personas

- **P01 Lea, Lernende** (Hauptpersona).
- **P02 Tobias, Lehrender** (mittelbar): Feedback, Bewertungsraster und Termine kommen von ihm; die Darstellung macht seine Rückmeldung sichtbar.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E06-017 | Eindeutiger Abgabestatus mit Eingangsbestätigung | MVP | AK1 „Entwurf, noch nicht eingereicht“ als Text, „Jetzt einreichen“ ohne Scrollen in 1 Klick (plus Bestätigung); AK2 „Eingereicht am 30.11.2026 um 14:52 Uhr“ mit Dateinamen und Bestätigung per Benachrichtigung; AK3 „Nicht eingereicht: Frist abgelaufen am 01.12.2026“ mit nächstem Schritt, ohne Häkchen und ohne „eingereicht“; AK4 Status als Überschrift, ohne Farbe lesbar |
| US-E03-003 | Aktivitätsabschluss verständlich anzeigen | MVP | Bedingungen „Einreichen“ und „Bewertung erhalten“ als Text im Kopf, je Zustand aktualisiert |
| US-E03-009 | Vor und zurück zwischen Aktivitäten | MVP | „Zurück: Kapitel 4“, „Weiter: Selbsttest Kapitel 4“, Ziele 64 px hoch (AK3 mindestens 44 px) |
| US-E06-003 | Bewertungsraster mit Vorlagen | MVP | Raster als Tabelle im Zustand „Bewertet“ |
| US-E06-007 | Mein Feedback an einem Ort | MVP | Link „Alle Rückmeldungen ansehen“ |
| US-E04-002 | Ausreichend große Bedienelemente | MVP | „Jetzt einreichen“ 48 px (primäre Aktion „Abgeben“ nach AK3), Upload per Schaltfläche statt nur Ziehen (AK2) |
| US-E18-002, US-E18-003 | Tastatur, Screenreader | MVP | Dialog mit Fokusfalle und Rückkehr, Statusüberschrift erhält Fokus nach dem Einreichen |

## 4 Adressierte Pain Points

- **PP-19** Lernende verstehen Abgabe- und Notenstatus nicht: Statuspanel mit sechs eindeutigen Zuständen, Stepper „Datei hochladen, Einreichen, Bewertung“, Eingangsnummer.
- **PP-10** Zu viele Klicks: Hauptaktion oben, vor und zurück am Ende.
- **PP-18** Verlorene Arbeit: „Zuletzt gespeichert … automatisch“ sichtbar.
- **PP-25** Barrieren: Upload ohne Drag-and-drop-Zwang, Fehler mit Ursache und Lösung.

## 5 Aufbau

1. **Kopfleiste** wie Screen 02.
2. **Aktivitäts-Header** (T12): Brotkrumen bis zur Aufgabe, Eyebrow „Aufgabe · BWL-101 …“, H1 „Fallstudie Kostenrechnung“, Meta (Fälligkeit, Einzelabgabe, 100 Punkte, 20 % der Modulnote), Abschlussbedingungen als Chips.
3. **Statuspanel** (Hauptspalte oben): farbiges Band mit Icon und H2 = Status, Erklärsatz; darunter Stepper, Kennwerte (Frist mit Restzeit, zuletzt gespeichert, Abgabeformat), Dateiliste mit Herunterladen und Entfernen, Aktionen „Jetzt einreichen“ (primär) und „Abgabe bearbeiten“.
4. **Aufgabenstellung**: Fließtext, nummerierte Arbeitsschritte, formale Anforderungen, Material als Dateiliste.
5. **Aktivitätsnavigation** (T17): zwei große Link-Karten.
6. **Seitenspalte** ab 1100 px: „Termine“ (geöffnet, fällig, verspätete Abgabe, Bewertung bis), Kalenderübernahme; „Fragen zur Aufgabe“ mit Lehrender, Sprechstunde, Nachricht, Forum.
7. **Dialog „Abgabe verbindlich einreichen?“**: Folgen erklärt, Datei genannt, Erklärung zur Eigenständigkeit als Pflicht-Checkbox, „Abbrechen“ und „Verbindlich einreichen“.

## 6 Zustände

| Zustand | Wert | Darstellung |
|---|---|---|
| Entwurf | `standard` | Ton Warnung, „Entwurf, noch nicht eingereicht“, Stepper Schritt 2 aktuell, Restzeit „noch 1 Tag und 9 Stunden“ |
| Eingereicht (Erfolg) | `eingereicht` | Ton Erfolg, „Eingereicht am 30.11.2026 um 14:52 Uhr“, Eingangsnummer, Bestätigung per E-Mail, Datei nur lesbar, „Eingangsbestätigung als PDF“ |
| Frist abgelaufen | `abgelaufen` | Ton Fehler, „Nicht eingereicht: Frist abgelaufen am 01.12.2026“, nächster Schritt „Lehrperson kontaktieren“, Hinweis zu Attest; kein Stepper, kein Häkchen (AK3) |
| Bewertet | `bewertet` | Ton Hinweis, „Bewertet: 87 von 100 Punkten“, Feedback als Zitat, Bewertungsraster als Tabelle, kommentierte PDF |
| Leer | `leer` | „Noch keine Abgabe“, Upload-Fläche mit „PDF auswählen“ |
| Upload-Fehler | `upload-fehler` | „Datei konnte nicht hochgeladen werden“ mit Größe, Grenze und Lösung; Dateifeld `aria-invalid` mit Fehlertext |
| Laden | über Kern | Upload-Fortschritt als unbestimmter `progress` der Komponentenbibliothek (nicht als eigener Prototyp-Zustand) |

Interaktion [F]: „Jetzt einreichen“ öffnet den Dialog; ohne Erklärung erscheint ein Fehler und der Fokus bleibt in der Checkbox; mit Erklärung schließt der Dialog, der Zustand wechselt zu „Eingereicht“, die Statusüberschrift erhält den Fokus und ein Toast bestätigt den Versand der Eingangsbestätigung.

## 7 Barrierefreiheit

**Landmarks:** banner, `main#inhalt`, `nav` „Brotkrumen“, `nav` „Aktivitäten im Kurs“, `aside` Prototyp, contentinfo; Dialog mit `aria-labelledby` und `aria-describedby`.

**Überschriften:** H1 Aufgabenname; H2 Status (je Zustand genau eine), „Aufgabenstellung“, „Termine“, „Fragen zur Aufgabe“; H3 „Formale Anforderungen“, „Material“; Dialog H2.

**Fokusreihenfolge:**
1. Sprunglink
2. Kopfleiste
3. Brotkrumen
4. Dateiaktionen im Statuspanel (Herunterladen, Entfernen)
5. „Jetzt einreichen“
6. „Abgabe bearbeiten“
7. Materiallinks
8. „Zurück: Kapitel 4“, „Weiter: Selbsttest Kapitel 4“
9. Seitenspalte: Kalender, Nachricht schreiben, Forum
10. Prototyp-Steuerung, Fußzeile
Im Dialog: Schließen, Erklärung, Abbrechen, Verbindlich einreichen; Esc schließt, Fokus kehrt zu „Jetzt einreichen“ bzw. nach dem Einreichen auf die Statusüberschrift.

**Tastatur:** Dialog als natives `dialog` mit `showModal` (Fokusfalle, Esc); Dateiauswahl über das native Dateifeld, das Label ist als Schaltfläche gestaltet und zeigt den Fokus.

**Screenreader und Live-Regionen:** Der Status ist eine Überschrift und wird damit bei Fokus und Navigation vorgelesen (AK4: Aktivitätsname im H1, Status im H2 direkt danach). Nach dem Einreichen erhält die Statusüberschrift den Fokus (`tabindex="-1"`), zusätzlich meldet der Toast-Bereich (`role="status"`) den Versand. Upload-Ergebnis über den Live-Bereich der Seite. Icon-Buttons heißen „fallstudie-kostenrechnung-hoffmann.pdf herunterladen“ bzw. „… entfernen“. Bewertungsraster mit `caption`, `scope` und fokussierbarem Scrollbereich.

**Kontraste [F]:** axe-core 0 Verstöße in allen sechs Zuständen, Hell und Dunkel bei 320 px sowie in allen Modi bei 1280 und 360 px. Jeder Zustand ist ohne Farbe am Text der Überschrift erkennbar (Graustufentest nach AK4).

**Zielgrößen:** Hauptaktionen 48 px, Navigation vor und zurück 64 px, Icon-Buttons 40 px.

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen; Statusband stapelt Icon und Text, Aktionen werden volle Breite; nur das Bewertungsraster darf in seinem eigenen Container scrollen (US-E04-001 AK4).

**Reduzierte Bewegung:** Dialog und Toast erscheinen mit Motion-Tokens (280 ms), bei reduzierter Bewegung sofort.

## 8 Dunkelmodus und RTL

- Dunkel: Statusband nutzt die dunklen Rückmeldeflächen (Stufe 950) mit Text Stufe 200; Icon-Kreis auf `surface-default`.
- Hochkontrast: Band mit Rahmen Stufe 900, keine Schatten.
- RTL: Stepper läuft von rechts nach links, „Zurück“ rechts, „Weiter“ links, Pfeile gespiegelt; Zahlen im Raster bleiben endbündig.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/mod/assign/view.php`, Layout `incourse` | `layout_incourse` |
| Aktivitäts-Header | T12 `core/activity_header` | Bedingungen als Text, Termine aus der Aktivität |
| Statuspanel, Dateien | Abgabestatus von `mod_assign` | Paket `neu:theme_abgabestatus` aus dem Phase-2-Backlog (Template-Overrides mit Vertragstest) [A: Templatenamen je Zweig im Spike bestätigen]; keine eigene Datenhaltung |
| Einreichen, Erklärung | `mod_assign` Einreichungsschritt und Erklärung zur Eigenständigkeit (Kern-Einstellung) | Dialog im Theme; Kernformular bleibt Rückfall ohne JavaScript |
| Eingangsbestätigung | Kern-Benachrichtigung zur Abgabe | aktiviert im Preset; Eingangsnummer und PDF [A: Quelle der Nummer im Spike klären, z. B. Abgabe-ID] |
| Feedback, Raster | `mod_assign` Feedback-Plugins, Bewertungsraster des Kerns | Darstellung im Theme |
| Vor und zurück | T17 `core_course/activity_navigation` | Override mit großen Zielen und Sperrgrund |
| Fortschritt | T20 `core/progress_bar` | nur Upload |

## 10 Offene Designfragen

1. Eingangsnummer: Kern-ID verwenden oder eigenes, lesbares Format (Kurs, Aufgabe, laufende Nummer)?
2. Restzeit: ab wann relativ („noch 9 Stunden“) und ab wann Warnton (Vorschlag: unter 24 Stunden)?
3. „Abgabe bearbeiten“ und „Jetzt einreichen“ gleichzeitig: Reicht die sekundäre Gewichtung, oder soll „Bearbeiten“ ins Menü?
4. Zustand „Verspätet eingereicht“, wenn der Kurs Spätabgaben erlaubt: Ton Warnung mit Verspätung in Stunden, Gestaltung noch offen.
5. Gruppenabgabe: Wer reicht ein, wer sieht die Bestätigung? Eigene Variante nötig.
