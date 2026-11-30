# Screen k05: Kurseditor mit KI-Paket (Gliederungsvorschlag)

Stand: 2026-11-30 · Datei: `design/screens/k05-kurseditor-ki.html` · Basis: Screen 05 `design/screens/05-kurseditor.html` (unverändert) · Mandant im Beispiel: Hochschule Lindenau, Kurs WA-101
Kennzeichnung: **[F]** Fakt (gemessen oder im Repository belegt), **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

Getrennte Variante nach ADR-0004, ADR-0016 und ADR-0017. Der Basis-Screen 05 enthält keinerlei KI-Elemente. k05 ist eine Kopie von 05, ergänzt ausschließlich um das, was das KI-Paket über neutrale Erweiterungspunkte beiträgt. Die Datei wird aus 05 erzeugt, damit beide gleich bleiben; nach Änderungen an 05 ist k05 neu zu erzeugen.

## 1 Zweck

Eine Kursautorin lässt sich aus Titel, Zielgruppe und Lernzielen einen Gliederungsentwurf vorschlagen, prüft und bearbeitet ihn und übernimmt nur, was sie will. Der Screen zeigt außerdem sichtbar, dass ohne KI-Paket oder ohne Freigabe nichts davon existiert: kein Button, kein Symbol, kein leerer Bereich.

## 2 Personas

- **P03 Mira, Kursautorin** (Hauptpersona).
- **P01 Lea, Lernende** (mittelbar): sieht übernommene Abschnitte erst nach Freigabe, mit Kennzeichnung der Herkunft.
- **P06 Sandra, Instanz-Admin** (mittelbar): Freigabe und Kontingent in k08.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E27-001 | Entwurf einer Kursgliederung | R2 | AK1 Titel, Zielgruppe, 3 Lernziele, „Entwurf erzeugen“, Vorschau als „KI-Entwurf, noch nicht geprüft“; AK2 Übernahme legt Abschnitte mit Kennzeichnung an, ohne Übernahme wird nichts angelegt („Verwerfen“); AK3 ohne Paket kein Button, kein Icon, kein leerer Bereich |
| US-E26-001 | Separates Paket, standardmäßig aus | R2 | AK2 Zustand „Installiert, nicht freigegeben“ zeigt keine KI-Elemente |
| US-E26-002 | Feingranulare Aktivierung | R2 | AK3 Funktion nur bei Freigabe für Kurs bzw. Kategorie und Rolle sichtbar |
| US-E26-004 | Datenminimierung und kein Training | R2 | AK1 Hinweis „Gesendet: Titel, Zielgruppe, Lernziele, vorhandene Abschnittstitel; nie gesendet: Namen, E-Mail-Adressen …“ |
| US-E26-006 | Kosten- und Nutzungslimits | R2 | Kontingent im Dialog; AK2 Zustand „Kontingent erschöpft“ ohne Kauf- oder Upgrade-Angebot, keine Anfrage |
| US-E26-007 | Kennzeichnung KI-generierter Inhalte | R2 | AK1 „Mit KI erstellt, von Kursautorin geprüft am 30.11.2026“ an übernommenen Abschnitten |
| US-E26-008 | Menschliche Freigabe | R2 | Entwurf editierbar, Übernahme nur per „prüfen und übernehmen“; Abschnitte bleiben für Lernende verborgen |
| US-E26-009 | Rückstandsfreie Abschaltung | R2 | AK1 Zustand „Nicht installiert“ entspricht exakt Screen 05 |
| US-E28-001 | Neutrale Ausgabe-Hooks im Theme | MVP | Auslöser in der Region `course_edit_tools` (EP-01), die nur mit Beitrag gerendert wird |
| US-E28-005 | Strukturierte Metadaten für Lernressourcen | R1.5 | Kennzeichnung über das neutrale Herkunftsfeld (EP-08) |
| US-E28-009 | Erweiterbare Builder- und Editor-Slots | R1.5 | Beitrag zum Editor ohne Template-Override |

## 4 Adressierte Pain Points

- **PP-07** Kurserstellung aufwendig: schneller zur ersten Struktur, ohne Kontrolle abzugeben.
- **PP-27** Kursqualität hängt vom Können ab: Vorschlag folgt den Lernzielen und erkennt Dopplungen mit vorhandenen Abschnitten.
- **PP-16** Funktionsfülle: Funktion erscheint nur, wo sie freigegeben ist.

## 5 Aufbau (nur Ergänzungen gegenüber 05)

1. **Bearbeitungsleiste:** neben „Abschnitt aus Vorlage“ der Button „Gliederungsvorschlag“ mit Badge „KI“ (Region `course_edit_tools`).
2. **Leerzustand des Kurses:** zusätzlich „Gliederung vorschlagen lassen“ mit Badge „KI“.
3. **Dialog „Gliederungsvorschlag“** (groß):
   - Eingabe: Titel (nur lesen), Zielgruppe, drei Lernziele, Karte „Was gesendet wird“ (gesendet, nie gesendet, Verarbeitung im Learnteq-Gateway Frankfurt, kein Training), persönliches Kontingent mit Messbalken.
   - Läuft: Spinner, Text mit Provider und Dauer, „Abbrechen“.
   - Ergebnis: gestrichelt umrandeter Entwurfsbereich mit Badge „KI-Entwurf, noch nicht geprüft“, fünf Abschnitte mit editierbarem Titel und Beschreibung; drei neue vorausgewählt, zwei als „ähnelt vorhandenem Abschnitt“ abgewählt. Aktionen „Verwerfen“, „Eingaben ändern“, „3 Abschnitte prüfen und übernehmen“ (Zahl folgt der Auswahl).
   - Fehler: „Entwurf konnte nicht erstellt werden“, nichts angelegt, kein Kontingent verbraucht, „Erneut versuchen“.
4. **Übernommene Abschnitte:** erscheinen vor „Prüfungsphase“ in Inhalt und Kursgliederung, verborgen für Lernende, mit Herkunftshinweis.
5. **Prototyp-Leiste:** zusätzlich „KI-Paket: Nicht installiert, Installiert und nicht freigegeben, Freigegeben, Kontingent erschöpft“ mit Erklärung.

## 6 Zustände

| Zustand | Steuerung | Darstellung |
|---|---|---|
| Nicht installiert | `?paket=ohne` | identisch mit Screen 05; kein Element der Funktion im DOM-Fluss, keine Lücke [F: 0 sichtbare Elemente mit Paketbezug, eigener Lauf] |
| Installiert, nicht freigegeben | `?paket=aus` | wie „Nicht installiert“ (Prüfkette Glied 2 fehlt) |
| Freigegeben | `?paket=an` (Standard) | Auslöser sichtbar, Ablauf vollständig |
| Kontingent erschöpft | `?paket=limit` | Auslöser sichtbar; Dialog zeigt „Kontingent erschöpft“ als Warnung, kein „Entwurf erzeugen“, kein Upgrade-Angebot |
| Kurs leer | `?zustand=leer` (aus 05) | zusätzlicher Button im Leerzustand |
| Fehler | `?zustand=fehler` (aus 05) | Entwurf scheitert mit Fehlermeldung |
| Laden, Erfolg | aus 05 | unverändert |

## 7 Barrierefreiheit

**Landmarks und Überschriften:** wie Screen 05. Dialog mit H2 „Gliederungsvorschlag“, Ergebnis H3 „Entwurf mit 5 Abschnitten“, Fehler H3; übernommene Abschnitte H2 wie alle Abschnitte.

**Fokusreihenfolge (Ergänzung):**
1. … Bearbeitungsleiste: Bearbeitungsmodus, Mehrfachauswahl, „Abschnitt aus Vorlage“, **„Gliederungsvorschlag“**, Tastenkürzel
2. Im Dialog: Schließen, Zielgruppe, Lernziel 1 bis 3, „Schließen“, „Entwurf erzeugen“
3. Während des Erzeugens: „Abbrechen“ (erhält den Fokus)
4. Ergebnis: Überschrift (erhält den Fokus), je Abschnitt Checkbox, Titel, Beschreibung; dann „Verwerfen“, „Eingaben ändern“, „übernehmen“
5. Nach Übernahme: Fokus auf den Klappschalter des ersten übernommenen Abschnitts

**Tastatur:** natives `dialog` mit Escape und Rückkehr zum Auslöser; alle Felder nativ.

**Screenreader und Live-Regionen:** Ansagen über den Live-Bereich des Kurseditors: „Entwurf wird erstellt“, „Entwurf mit 5 Abschnitten erstellt. 3 sind neu und vorausgewählt“, „Abgebrochen, es wurde nichts gesendet“; Fehler ohne Lernziel dringend. Die KI-Herkunft steht als Text („KI-Funktion“, „KI-Entwurf, noch nicht geprüft“, „Mit KI erstellt, von Kursautorin geprüft am …“), nie nur als Symbol; es gibt kein Sparkle-Symbol. Checkboxen heißen „Abschnitt n übernehmen“, Messbalken mit `aria-valuetext`.

**Kontraste [F]:** axe-core 0 Verstöße in Hell, Dunkel, Hochkontrast, LTR und RTL bei 1280 und 360 px; zusätzlich Zustand „Kontingent erschöpft“ mit geöffnetem Dialog bei 1280 und 320 px.

**Zielgrößen, Reflow, Bewegung:** Button 32 px wie die übrigen Werkzeuge der Leiste; Dialog bei 320 px vollbreit ohne horizontales Scrollen; Spinner und Dialog über Motion-Tokens, bei reduzierter Bewegung statisch.

## 8 Dunkelmodus und RTL

- Entwurfsbereich auf `surface-sunken` mit gestricheltem `border-control`; Herkunftshinweis in Info-Farben mit Text; Hochkontrast mit kräftigen Rahmen.
- RTL wie Screen 05; Badges und Herkunft folgen der Leserichtung.

## 9 Umsetzung in Moodle

| Teil | Kern bzw. Erweiterungspunkt | Umsetzung |
|---|---|---|
| Auslöser | EP-01 `theme_ltq\hook\region_extend`, Region `course_edit_tools` | Beitrag von `aiplacement_ltqaiauthor`; Region rendert nur mit Beitrag, daher kein leerer Container (ADR-0016, Entscheidung 3) |
| Sichtbarkeit | Prüfkette Glieder 1 bis 8 in `local_ltqaicore` (Phase 5, 03, Abschnitt 5) | Paket gebucht, Funktion freigeschaltet, Placement aktiv, ab 5.1 `is_action_enabled_in_context()`, Capability `aiplacement/ltqaiauthor:outline`, DSFA, Nutzerverzicht |
| Anfrage | `core_ai\manager::process_action()` mit `generate_text` | Payload nur aus EP-06 mit Feldprofil (EP-07): Titel, Lernziele, Abschnittstitel |
| Kontingent | Glied 9, `aiprovider_ltqaigateway::is_request_allowed()` | Meldung „Kontingent erschöpft“ ohne Angebot |
| Übernahme | Kern-Kursformat-API | Abschnitte verborgen anlegen; Herkunft über EP-08 (`machine_edited`, prüfende Rolle, Datum) |
| Anzeige der Herkunft | EP-01 bzw. `local_ltqcontent` | neutraler Hinweis, bleibt nach Deinstallation als Feld erhalten (US-E26-009 AK4) |
| Kurseditor | T13, T14 und Paket `neu:theme_kurseditor` | unverändert gegenüber 05; reaktiver Kurseditor beachten |
| Navigation ab 5.3 | React-Navigation | nicht betroffen, Beitrag liegt in der Bearbeitungsleiste (OP-5.FP01) |

## 10 Offene Designfragen

1. Wortlaut der Kennzeichnung („Mit KI erstellt, von Kursautorin geprüft am …“) juristisch prüfen (OP-5.K05).
2. Soll der Auslöser in der Bearbeitungsleiste oder nur im Leerzustand und im Menü „Abschnitt hinzufügen“ erscheinen? Weniger Präsenz senkt das Risiko, KI als Standardweg zu empfinden.
3. Abgleich mit vorhandenen Abschnitten: Ähnlichkeit serverseitig oder durch das Modell? Vorschlag: serverseitig, nachvollziehbar.
4. Badge „KI“ am Button: reicht Text, oder braucht es eine einheitliche, neutrale Kennzeichnung für alle Paketbeiträge?
