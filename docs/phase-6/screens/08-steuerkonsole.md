# Screen 08: Steuerkonsole

Stand: 2026-11-30 · Datei: `design/screens/08-steuerkonsole.html` · Mandant im Beispiel: Corvana Academy (Corporate Academy, Markenlayer `corvana`) · Kernseiten KS-20 und KS-25 [T]
Kennzeichnung: **[F]** Fakt (gemessen oder im Repository belegt), **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Die Steuerkonsole ersetzt für den Alltag der Instanz-Admins den Einstieg über hunderte Einstellungsseiten. Sie beantwortet drei Fragen an einem Ort: „Wo stelle ich das ein?“ (Suche über alle Einstellungen mit Alltagsbegriffen), „Was ist hier anders als normal?“ (Geändert-Status, Stufen, Abweichungen von der Vererbung) und „Was ist wo eingeschaltet?“ (Feature-Flags je Instanz, Kategorie und Schulung). Presets und Änderungsprotokoll machen Konfiguration übertragbar und prüffähig. Die klassische Moodle-Administration bleibt unverändert erreichbar.

## 2 Personas

- **P06 Sandra, Instanz-Admin** (Hauptpersona): betreut die Instanz neben anderen Aufgaben, braucht Orientierung statt Vollständigkeit.
- **P09 Frau Albers, Auditorin**: liest das Änderungsprotokoll und exportiert es als CSV.
- **P08 Learnteq Ops**: rollt Presets per Kommandozeile aus; seine Läufe erscheinen im Protokoll.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E14-002 | Durchsuchbare Einstellungen | MVP | Combobox über Einstellungen und Module mit Synonymen (`data-lv-terms`), Treffer mit Pfad und Hervorhebung; AK2 Treffer öffnet Bereich, klappt Gruppe auf, wechselt bei Bedarf die Stufe, markiert und fokussiert das Feld; AK3 Suche im Prototyp unter 10 ms; AK4 Treffer zu ausgeschaltetem Modul mit Badge „Modul aus“ und Link zum Flag |
| US-E14-003 | Einstellungen mit progressive Disclosure | MVP | Aufgabenbereiche und Gruppen, Stufen Basis, Erweitert, Experte; AK1 höchstens 10 Einstellungen je Gruppe in Basis, jede mit Klartext und Standard; AK2 Stufe als Präferenz gespeichert; AK3 Hinweis „2 geänderte Einstellungen in ausgeblendeten Stufen“; AK4 Link „Klassische Administration“ |
| US-E14-004 | Feature-Flags pro Instanz | MVP | Modulliste mit Status, Beschreibung, Abhängigkeiten, Datenzähler; Schalten mit 1 Klick (plus Bestätigung beim Ausschalten) |
| US-E14-005 | Deaktivieren ohne Datenverlust | MVP | AK3 Dialog nennt die Anzahl der Datensätze und „Nichts wird gelöscht“ |
| US-E14-006 | Feature-Flags pro Kategorie und Kurs | MVP | Ebene Instanz, Kategorie, Schulung; Herkunft je Wert („erbt von Kategorie Pflichtschulungen“, „eigener Wert“), „Vererbung wiederherstellen“; AK2 Tabelle „Abweichungen von der Vererbung“ mit Kontext und Sprung; Vererbungskette je Modul |
| US-E14-007 | Presets als JSON exportieren und importieren | MVP | Export des aktuellen Stands, Import über Dateiauswahl; Hinweis, dass keine Passwörter, Schlüssel oder Personendaten enthalten sind; AK3 übersprungene Einstellung wird gemeldet |
| US-E14-008 | Presets per CLI ausrollen | MVP | Befehl mit `--dry-run` und `--json` als Codeblock |
| US-E14-010 | Abhängigkeiten zwischen Feature-Flags | R2 | AK1 Ausschalten von „Pflichtschulungen“ nennt „Team-Sicht für Führungskräfte“ als betroffen, Button „Beide ausschalten“ oder „Abbrechen“; Einschalten zieht Voraussetzungen mit und meldet das |
| US-E14-011 | Änderungen aus Preset-Import und CLI im Protokoll | R2 | Auslöser Person, Preset-Import, Kommandozeile mit Prozesskennung; Filter nach Zeitraum, Bereich, Auslöser; CSV-Export |
| US-E14-012 | Preset-Vergleich vor dem Import | R2 | Differenz nach Bereichen mit Anzahl, Bereiche abwählbar (Builder-Seiten abgewählt) |
| US-E14-013 | Standardwerte anzeigen und zurücksetzen | R2 | Standard an jeder Einstellung, Markierung „Geändert“, Filter „Nur geänderte zeigen“, Zurücksetzen je Einstellung und je Gruppe mit Bestätigung und Protokollvermerk |
| US-E14-015 | Kontextuelle Hilfe | R1.5 | „Hilfe zu dieser Seite“ als Seitenpanel, lokal ausgeliefert, Fokus kehrt zurück |
| US-E25-003 | Änderungsprotokoll der Konfiguration | R1.5 | Reiter „Änderungsprotokoll“ mit altem und neuem Wert |
| US-E16-006 | Mehr-Faktor-Authentifizierung für privilegierte Rollen | MVP | Gruppe „Mehrstufige Anmeldung“ als Beispielinhalt |
| US-E12-003 | Light- und Dark-Modus | MVP | Gruppe „Farbmodi“ mit Standardmodus und Umschalter (AK8) |

## 4 Adressierte Pain Points

- **PP-23** Administration unübersichtlich: Suche, Aufgabenbereiche, Stufen, Geändert-Status statt Einstellungsbaum.
- **PP-16** Steile Lernkurve und Funktionsfülle: Module nur dort, wo sie gebraucht werden; Basis zeigt das Wesentliche.
- **PP-13** Plugin-Wildwuchs: kuratierte Module mit Abhängigkeiten und Datenzählern, sauber schaltbar.
- **PP-03** Upgrades blockiert durch Plugins: Ausschalten ohne Datenverlust (US-E14-005).
- **PP-21** Kein erreichbarer Support: kontextuelle Hilfe auf der Seite.
- **PP-14** Reporting schwach: Protokoll mit Filter und CSV ohne IT-Hilfe.

## 5 Aufbau

1. **Kopfleiste** (T01): Corvana Academy, „Verwaltung“ aktuell, Benutzermenü Sandra Vogel.
2. **Seitenkopf** (T11, T08): Brotkrumen, Eyebrow mit Instanz und Version, H1 „Steuerkonsole“, Kurzbeschreibung; Aktionen „Hilfe zu dieser Seite“ und „Klassische Administration“.
3. **Einstellungssuche**: großes Suchfeld (48 px) mit Taste `/` bzw. Strg+K, Trefferliste als Overlay mit Pfad, Titel, Beschreibung, Badge „Geändert“ oder „Modul aus“ und Tastaturhinweisen.
4. **Überblick**: vier Kennzahlen (Module aktiv, abweichende Einstellungen, aktives Preset, letzte Änderung).
5. **Reiter** (APG Tabs): Einstellungen, Module und Funktionen (Badge mit Anzahl der Abweichungen), Presets, Änderungsprotokoll.
6. **Einstellungen**: links Aufgabenbereiche mit Anzahl geänderter Werte (unter 992 px horizontal scrollend über dem Inhalt), rechts Werkzeugleiste (Detailstufe, „Nur geänderte zeigen“), Bereichsüberschrift, Gruppen als einklappbare Karten mit Zähler und „Gruppe zurücksetzen“. Jede Einstellung: Label, Klartext, Standard, technischer Schlüssel nur in Stufe Experte, Steuerelement rechts, geänderte Werte mit Markenbalken an der Startkante. Gesperrte Werte („Vom Betrieb festgelegt“) sind sichtbar, aber nicht bedienbar. Speichern-Leiste erscheint erst bei ungespeicherten Änderungen.
7. **Module und Funktionen**: Ebenenwahl mit Kontextauswahl, Filter-Chips, Modulliste (Symbol, Name, Beschreibung, Fakten: Datensätze, Abhängigkeiten, personenbezogen; rechts Schalter, Herkunft, „Vererbung ansehen“), Karte „Vererbung“ mit Kette Instanz, Kategorie, Schulung, Tabelle „Abweichungen von der Vererbung“.
8. **Presets**: vier Preset-Karten (aktives hervorgehoben), Import mit Dateiauswahl und Vergleich nach Bereichen, CLI-Befehl.
9. **Änderungsprotokoll**: Filter, sortierbare Tabelle, CSV-Export.
10. **Prototyp-Leiste** am Ende (nicht Teil des Produkts).

## 6 Zustände

| Zustand | Wert (`?zustand=`) | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben, Bereich „Anmeldung und Konten“, Stufe Basis |
| Leer | `leer` | frische Instanz: Kennzahlen „0“ und „Noch keine“, Einstellungen als Leerzustand „Alle Einstellungen entsprechen dem Standard“, Protokoll „Keine Änderungen im gewählten Zeitraum“ |
| Laden | `laden` | Skeletons für Kennzahlen, Gruppen und Modulliste mit `aria-busy` und Text „wird geladen“ |
| Fehler | `fehler` | Alert „1 Änderung nicht gespeichert“ mit Sprung zum Feld; Mindestlänge „4“ mit `aria-invalid`, Fehlertext mit Ursache und Lösung; Speichern-Leiste „3 Änderungen nicht gespeichert“ |
| Erfolg | `erfolg` | Alert „3 Änderungen gespeichert“ mit Sprung ins Protokoll |
| Interaktiv | ohne Wert | Suche ohne Treffer („Keine Treffer für …“ mit Alternativen), Speichern und Verwerfen, Zurücksetzen, Modul ausschalten mit Abhängigkeitsdialog, Ebenenwechsel, Vergleich vor Import, Protokollfilter |

## 7 Barrierefreiheit

**Landmarks:** banner; `nav` „Hauptnavigation“; Suche der Kopfleiste; `main#inhalt`; `nav` „Brotkrumen“; `search` „Einstellungen“; `nav` „Aufgabenbereiche“; contentinfo mit Prototyp-Leiste. Dialoge (Hilfe, Modul ausschalten, Gruppe zurücksetzen) als native `dialog`.

**Überschriften:** H1 „Steuerkonsole“; H2 „Überblick“ (visuell versteckt); je Reiter H2 (Bereichstitel bzw. „Module und Funktionen“, „Presets“, „Änderungsprotokoll“); H3 je Gruppe bzw. Modul, „Vererbung“, „Abweichungen“, „Preset importieren“; H4 Vergleich.

**Fokusreihenfolge:**
1. Sprunglinks „Zum Inhalt springen“, „Zur Einstellungssuche springen“
2. Kopfleiste (Menü, Marke, Hauptnavigation, Suche, Farbmodus, Mitteilungen, Benutzermenü)
3. Brotkrumen, „Hilfe zu dieser Seite“, „Klassische Administration“
4. Einstellungssuche
5. Reiterliste (ein Tab-Stopp, Pfeiltasten wechseln)
6. Aufgabenbereiche (6 Links)
7. Detailstufe (3 Buttons), „Nur geänderte zeigen“
8. je Gruppe: Klappschalter, „Gruppe zurücksetzen“, dann je Einstellung Steuerelement(e) und „Auf Standard zurücksetzen“
9. Hinweis „Alle Stufen zeigen“
10. Speichern-Leiste („Verwerfen“, „Speichern“), sobald sichtbar
11. Prototyp-Leiste

Im Reiter Module: Ebene (3), Kontextauswahl, Filter-Chips, je Modul Schalter, „Vererbung wiederherstellen“ (nur bei eigenem Wert), „Vererbung ansehen“; Vererbungskarte; Abweichungstabelle (Scrollbereich fokussierbar) mit „Öffnen“.

**Tastatur:** `/` oder Strg+K fokussiert die Suche (nicht in Eingabefeldern). Combobox nach APG: Pfeil runter öffnet und wählt, Pfeil hoch, Eingabe öffnet den Treffer, Escape schließt bzw. leert. Tabs mit Pfeilen, Pos1, Ende (RTL gespiegelt). Dialoge mit Escape, Fokusfalle und Rückkehr zum Auslöser; nach „Abbrechen“ im Flag-Dialog steht der Schalter wieder auf „an“ und hat den Fokus.

**Screenreader und Live-Regionen:** Combobox mit `aria-expanded`, `aria-controls`, `aria-activedescendant`; Trefferzahl verzögert (350 ms) in eigener Statusregion („5 Treffer in 2 ms“). `#lv-live` (höflich) meldet Stufenwechsel, Zurücksetzen, Ebenenwechsel mit Zahl eigener Werte, geöffnete Einstellung mit Pfad, Filterergebnisse. Toasts bestätigen Speichern, Ausschalten, Import. Einstellungen mit mehreren Kontrollen sind `role="group"` mit Label und Beschreibung; Schalter haben `aria-labelledby` und `aria-describedby`; „Geändert“ und „Standard“ sind über `aria-describedby` angebunden. Zähler in der Bereichsnavigation tragen „geändert“ als versteckten Text. Herkunft eines Flags ist per `aria-describedby` am Schalter.

**Kontraste [F]:** axe-core (WCAG 2.0 bis 2.2 A, AA) 0 Verstöße in Hell, Dunkel, Hochkontrast, LTR und RTL bei 1280 und 360 px sowie in allen Zuständen und im Reiter Module bei 320 px (eigener Lauf). Geändert-Markierung ist nie nur Farbe: Badge „Geändert“ plus Balken.

**Zielgrößen:** Suchfeld 48 px, Gruppenschalter 44 px, Steuerelemente 40 px, Link-Buttons mindestens 24 px mit Abstand (WCAG 2.5.8).

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen: Bereichsnavigation wird zur horizontal scrollenden Liste, Einstellungen einspaltig, Modul-Seitenspalte unter den Text, Tabellen scrollen in fokussierbaren Bereichen.

**Reduzierte Bewegung:** Overlay der Suche (200 ms), Speichern-Leiste (280 ms), Hilfepanel (280 ms), Markierung des Suchtreffers (1,4 s Farbübergang) laufen über Motion-Tokens und entfallen bei reduzierter Bewegung; die Markierung bleibt dann als Fläche sichtbar.

## 8 Dunkelmodus und RTL

- Dunkel: Gruppen und Module auf `surface-default`, Suchtreffer auf `surface-selected`, Speichern-Leiste invertiert (`surface-inverse`). Hochkontrast: 2 px Rahmen um Gruppen, Modulliste, Presets, Vererbungsknoten; in `forced-colors` Markierung und aktiver Treffer in `Highlight`.
- RTL: Bereichsnavigation rechts, Geändert-Balken und Treffer-Markierung an der rechten Kante, Chevron eingeklappt nach links, Pfeile im Vergleich gespiegelt (`ltq-icon--dir`), Schalterknopf gespiegelt.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | Admin-Seite im Layout `admin` (`layout_standard`) | `local_ltqconsole` registriert eine `admin_externalpage`; Navigation über `primary_extend` (Hook ab 5.0 [F]). Ab 5.3 rendert React die Primär- und Sekundärnavigation; Eintrag „Verwaltung“ daher über Hook und Tokens, nicht über Template (OP-5.FP01) |
| Kopfleiste, Seitenkopf, Brotkrumen | T01, T10, T11, T08 | wie alle Screens |
| Hilfe | T21 `core/help_icon` bzw. ab 6.0 Hook `before_help_icon_rendered` | Hilfetexte als Sprachstrings und lokale Doku-Seiten (US-E14-015 AK3) |
| Einstellungssuche | `admin_category`, `admin_setting` des Kerns als Quelle | Index aus Kern-Einstellungen plus Synonymliste je Einstellung in `local_ltqconsole`, Web Service für Treffer; „Modul aus“ aus dem Flag-Dienst [A: Ladezeit 300 ms auf Referenzinstanz messen] |
| Einstellungen | `admin_setting::write_setting()` und `get_defaultsetting()` | Stufe und „Basis“-Zuordnung als Metadaten je Einstellung in der Konsole, Stufe als Nutzerpräferenz; klassische Seiten unverändert (US-E14-003 AK4) |
| Vom Betrieb festgelegt | `$CFG->forced_plugin_settings` bzw. `config.php` | Anzeige „Vom Betrieb festgelegt“ für erzwungene Werte |
| Feature-Flags | eigener Flag-Dienst (ADR-0013) mit Registrierung über `\local_ltqconsole\hook\feature_registration` (EP-13) | Auflösung Schulung vor Kategorie vor Instanz mit Cache (US-E14-006 AK4), Datenzähler und Abhängigkeiten aus der Registrierung |
| Presets | `tool_ltqpresets` (ergänzt Kern-Admin-Presets) | Export, Import, Vergleich, CLI |
| Protokoll | Kern-Tabelle `config_log` plus eigene Einträge für Flags und Tokens | Bericht über Report Builder, Quelle über EP-11 in der Audit-Zentrale (R1.5) |
| Ausblendbare Bereiche | EP-15 | über Preset „Souverän“ konfigurierbar, im Screen ohne Bezug zu einzelnen Kategorien |
| Erweiterungen | Registrierungen an EP-13 und EP-14 | zusätzliche Reiter oder Gruppen entstehen nur mit Beitrag; ohne Beitrag kein Platzhalter (ADR-0016) |
| Template-Overrides | keine neuen | eigene Templates `local_ltqconsole/...`; kein Override aus T01 bis T22 nötig außer den globalen |

## 10 Offene Designfragen

1. Speichern sofort je Feld oder gesammelt mit Speichern-Leiste? Prototyp: gesammelt, weil zusammengehörige Werte (Passwortregeln) atomar geprüft werden. Nutzertest mit P06.
2. Soll die Suche auch Inhalte der klassischen Administration finden, die die Konsole nicht abbildet, mit Sprung dorthin?
3. Ebene „Schulung“: Auswahl per Liste skaliert nicht bei 10.000 Schulungen; Vorschlag Suchfeld mit Vorschlägen.
4. Synonympflege: zentral durch Learnteq oder je Mandant erweiterbar (Terminologie aus US-E15-006)?
5. Darf „Gruppe zurücksetzen“ auf den Kern-Standard oder auf den Preset-Standard zurückführen? Prototyp nennt „Standard des Presets“; Wahl im Dialog anbieten?
