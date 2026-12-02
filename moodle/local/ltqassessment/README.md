# local_ltqassessment: Bewertungs-Presets und Notenschema-Assistent

Plugin der Suite für Lehrende mit zwei Teilfunktionen, jede mit eigenem Feature-Schlüssel:

1. **Bewertungs-Presets** (`presets`): Presets der Instanz im Einstellungsformular von Aufgaben und Tests, z. B. Hausarbeit, Präsentation und Projekt mit geteilter Rastervorlage (US-E06-003), anonyme Prüfungsabgabe (US-E06-008) und Selbsttest (US-E06-005).
2. **Notenschema-Assistent** (`gradescheme`): Notenschema, Kategorien und Gewichte eines Kurses in vier Schritten mit Vorschau der Endnote, Notenbuchstaben (z. B. Hochschulnoten 1,0 bis 5,0, IHK-Noten 1 bis 6, Punkte 15 bis 0, bestanden oder nicht bestanden) und Rücknahme der letzten Änderung (US-E06-015).

Das Plugin schreibt nur über Kern-APIs (Grades API, Notenbuchstaben, Advanced Grading, File API) und legt keine Tabellen an. Presets liegen in `config_plugins` (07), der Stand zum Rückgängigmachen als Datei im Kurskontext (File API, siehe Teilfunktion 2).

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für die Feature-Schlüssel `local_ltqassessment:presets` und `local_ltqassessment:gradescheme`.
- Ordner nach `public/local/ltqassessment` kopieren und `php admin/cli/upgrade.php` ausführen. Die Installation legt drei geteilte Rastervorlagen (Hausarbeit, Präsentation, Projekt; je vier Kriterien mit vier Stufen 0, 2, 4 und 6 Punkte) und fünf Presets an.

## Rechte

| Recht | Kontext | Archetypen | Zweck |
|---|---|---|---|
| `local/ltqassessment:managepresets` | System | Manager | Presets der Instanz verwalten (`RISK_CONFIG`) |
| `local/ltqassessment:usepresets` | Kurs | Lehrende mit Bearbeitungsrecht, Manager | Presets im Einstellungsformular anwenden |
| `local/ltqassessment:managegradescheme` | Kurs | Lehrende mit Bearbeitungsrecht, Manager | Notenschema-Assistent (`RISK_DATALOSS`); zusätzlich `moodle/grade:manage` und für Notenbuchstaben `moodle/grade:manageletters` des Kerns |

## Teilfunktion 1: Bewertungs-Presets

**Verwaltung:** Website-Administration > Plugins > Lokale Plugins > Bewertungs-Presets und Notenschema > Bewertungs-Presets (`presets.php`, `preset.php`): Liste, Anlegen, Bearbeiten, Löschen mit Bestätigung. Ein Preset hat Name, Beschreibung, Aktivitätstyp und Einstellungen:

| Typ | Einstellungen |
|---|---|
| Aufgabe | Bewertungstyp (Punkte, Skala, keine), Höchstpunktzahl, Standardskala, Bewertungsmethode (einfach, Bewertungsraster, Bewertungsrichtlinie), geteilte Rastervorlage, Feedback als Kommentar, Feedbackdateien, anonyme Abgaben, bewertende Person verbergen, Bewertungsworkflow, Zuweisung von Bewertenden |
| Test | Frageverhalten, erlaubte Versuche (unbegrenzt oder 1 bis 10), Rückmeldung während des Versuchs, Gewichtung 0 im Bewertungsbuch |

**Anwenden:** Im Einstellungsformular von Aufgaben und Tests steht als erster Abschnitt „Bewertungs-Preset“ (Rückruf `coursemodule_standard_elements`). Die Lehrperson wählt ein Preset und drückt „Preset anwenden“. Das Formular erscheint wieder mit den Einstellungen des Presets (Rückruf `coursemodule_definition_after_data`); nichts ist gespeichert, andere Eingaben bleiben erhalten, jede Einstellung lässt sich vor dem Speichern ändern. Nach dem Speichern (Rückruf `coursemodule_edit_post_actions`) folgen die Teile, die die gespeicherte Aktivität brauchen:

- **Rastervorlage** (US-E06-003): Die geteilte Vorlage wird mit den Mitteln von Advanced Grading (`gradingform_controller::get_definition_copy()`, `update_definition()`) in die Aufgabe kopiert, wenn diese noch kein Raster hat. Wie im Kern (`course/modlib.php`) nur mit `moodle/grade:managegradingforms` im Kontext der Aktivität; ohne das Recht zeigt das Formular des Kerns das Feld „Bewertungsmethode“ nicht, das Preset setzt es nicht, und der Hinweis nach „Preset anwenden“ sagt, dass Bewertungsmethode und Rastervorlage nicht übernommen werden (QA-A0.1.0-001). Bewerten per Klick oder Tastatur mit automatischer Summe und Anzeige für Lernende vor der Abgabe (AK1, AK2) sind Funktionen von `gradingform_rubric`.
- **Gewichtung 0** (US-E06-005 AK1): Die Notenposition des Tests erhält in der Aggregation „Natürlich“ eine Gewichtsüberschreibung 0, in „Gewichteter Mittelwert“ das Gewicht 0. Andere Aggregationen haben kein Gewicht je Position; die Position bleibt dann unverändert. Wie im Kern (Bewertungsbuch einrichten) nur mit `moodle/grade:manage` im Kurs; ohne das Recht bleibt das Gewicht unverändert, und der Hinweis nach „Preset anwenden“ sagt das (QA-A0.1.0-002). Der Notenschema-Assistent behält das Gewicht 0 bei (QA-A0.1.0-003).
- Ereignis `\local_ltqassessment\event\preset_applied` im Kontext der Aktivität.

**Presets ab Werk:** „Hausarbeit mit Bewertungsraster“, „Präsentation mit Bewertungsraster“, „Projekt mit Bewertungsraster“ (je 100 Punkte, Rastervorlage), „Anonyme Prüfungsabgabe“ (anonyme Abgaben, bewertende Person verborgen, Bewertungsworkflow und Zuweisung von Bewertenden für die Zweitkorrektur, US-E06-008 AK1; das Aufdecken der Identitäten mit Protokoll und Hinweis vorab ist Funktion von `mod_assign`, AK2) und „Selbsttest“ (sofortige Rückmeldung, unbegrenzte Versuche, Rückmeldung während des Versuchs, Gewichtung 0).

## Teilfunktion 2: Notenschema-Assistent

**Aufruf:** Kursmenü „Notenschema einrichten“ (Rückruf `extend_navigation_course`, in Boost unter „Mehr“), Seite `/local/ltqassessment/gradescheme.php?id=<Kurs>`. Ohne Flag oder Rechte fehlt der Eintrag; die Seite meldet `featuredisabled` bzw. die Rechte-Ausnahme des Kerns.

**Schritte (AK1, höchstens 4):**

1. **Schema:** Summe der Punkte (Natürlich, Standard des Kerns), gewichtete Kategorien oder bestanden/nicht bestanden; Notenbuchstaben (unverändert lassen, von Kategorie oder Website übernehmen, Hochschulnoten 1,0 bis 5,0, IHK-Noten 1 bis 6, Punkte 15 bis 0, bestanden/nicht bestanden); bis zu sechs Kategorien unter der Kurssumme. Gleichnamige vorhandene Kategorien werden weiterverwendet.
2. **Zuordnung:** jede bewertete Aktivität bzw. manuelle Notenposition zu einer Kategorie (Auswahlfeld je Position mit Punkten im Namen). Positionen mit Gewicht 0 in ihrer Kategorie (z. B. ein Selbsttest aus dem Preset) tragen den Zusatz „Gewicht 0, zählt nicht für die Endnote“; sie zählen weder für die Punkte einer Kategorie noch in der Vorschau und behalten beim Speichern in ihrer neuen Kategorie das Gewicht 0 (QA-A0.1.0-003).
3. **Gewichte:** Gewicht je Kategorie in Prozent (Komma oder Punkt), bei bestanden/nicht bestanden die Bestehensgrenze.
4. **Vorschau:** Tabelle mit drei fiktiven Beispielergebnissen, Rechenweg als Text (z. B. „0,4 × 92 % + 0,6 × 85 % = 87,80 %“), Endnote und Notenbuchstabe; Hinweis, für wie viele Teilnehmende mit Noten sich die Endnote ändert (AK2). Gespeichert wird erst nach dem Häkchen „Ich habe die Vorschau geprüft …“ und „Schema speichern“.

**Prüfungen (AK3):** Gewichte ungleich 100 % („Summe 90 %. … Passen Sie die Kategorie „Hausarbeit“ an.“), eine Kategorie mit Höchstpunktzahl 0, eine Aktivität ohne Kategorie bei gewichteten Kategorien, doppelte Kategorienamen und ein Kurs ohne bewertete Aktivitäten verhindern das Weitergehen bzw. Speichern; die Meldung nennt Kategorie oder Aktivität; am Bewertungsbuch ändert sich nichts. Vor dem Speichern prüft der Assistent das ganze Schema erneut.

**Schreiben (nur Grades API):**

| Schema | Kurssumme | Kategorien | Positionen |
|---|---|---|---|
| Summe der Punkte | Natürlich | Natürlich | Gewichtsüberschreibung und Zusatzpunkte zurückgesetzt; Positionen mit Gewicht 0 behalten das Gewicht 0 |
| Gewichtete Kategorien | Gewichteter Mittelwert, 0 bis 100 Punkte | Natürlich, Gewicht der Kategorie = Prozent | wie oben; Kategorien außerhalb des Schemas zählen mit Gewicht 0 |
| Bestanden/nicht bestanden | Natürlich, Bestehensgrenze an der Kurssumme | Natürlich | wie oben |

Notenbuchstaben werden wie auf der Kernseite `grade/edit/letter/index.php` in `grade_letters` des Kurskontexts geschrieben, mit den Ereignissen `core\event\grade_letter_created`/`_deleted` und Invalidierung des Kern-Caches `core/grade_letters`; die Kurssumme zeigt dann Punkte und Buchstaben. Danach rechnet der Kern das Bewertungsbuch neu (`grade_regrade_final_grades()`). „Bewertungsbuch einrichten“ zeigt dieselben Kategorien, Aggregationen und Gewichte (AK1). Ereignis `\local_ltqassessment\event\gradescheme_applied` im Kurskontext; die Änderungen der Positionen stehen zusätzlich in der Notenhistorie des Kerns (Quelle `local_ltqassessment`).

**Notenbuchstaben und Rundung:** Der Buchstabe einer Prozentzahl wird wie in `grade_format_gradevalue_letter()` des Kerns ohne Rundung mit der Grenze verglichen (begrenzt auf 0 bis 100), „bestanden“ wie im Kern ohne Rundung mit der Bestehensgrenze (QA-A0.1.0-010). Der Rechenweg zeigt die Gewichte mit allen Nachkommastellen (z. B. „0,3333 × 92 %“), damit er zur Endnote passt (QA-A0.1.0-011). Die Buchstaben „bestanden“ und „nicht bestanden“ sowie Namen und Texte der Presets und Rastervorlagen ab Werk schreibt das Plugin in der Standardsprache der Website, nicht in der Sprache der Person, die das Schema anwendet oder das Plugin installiert (QA-A0.1.0-013).

**Vorschau gleich Kern (AK2):** Die Vorschau rechnet wie der Kern (gewichteter Mittelwert der Kategorie-Prozente, Kategorie als Summe ihrer Punkte, nur bewertete Positionen). Der PHPUnit-Test setzt drei Teilnehmende auf die Beispielergebnisse und vergleicht die Endnote des Kerns mit der Vorschau (Toleranz 0,01 Punkte). Die Zahl der betroffenen Teilnehmenden ist eine Schätzung mit derselben Rechnung über die vorhandenen Noten eingeschriebener Personen gegen die aktuelle Endnote des Kerns.

**Rückgängig machen:** Vor jeder Änderung speichert der Assistent den Stand des Bewertungsbuchs (Aggregationen, Elternkategorien, Gewichte, Bereich, Bestehensgrenze und Anzeigeart der Kurssumme, eigene Notenbuchstaben) als JSON-Datei im Kurskontext (File API, Komponente `local_ltqassessment`, Bereich `snapshot`, ohne Nutzerkennung), ohne Noten und ohne Person; etwa 4 KB bei 40 Notenpositionen. Bis zum Review lag der Stand als `snapshot_<Kurs>` in `config_plugins`; weil der Kern bei jedem `get_config()` die ganze Konfiguration des Plugins in den Konfigurations-Cache lädt (auch in jedem Einstellungsformular von Aufgaben und Tests), wären die Stände aller Kurse mitgeladen worden (QA-A0.1.0-008). 07 verlangt keine eigenen Tabellen; die File API ist ein Kernspeicher. „Letzte Änderung rückgängig machen“ (mit Bestätigung und `sesskey`) stellt diesen Stand wieder her, entfernt leere Kategorien des Assistenten und löst `gradescheme_reverted` aus. Die Bestätigung sagt, dass seitdem auf „Bewertungsbuch einrichten“ und „Notenbuchstaben“ gemachte Änderungen an diesen Einstellungen ebenfalls überschrieben werden (QA-A0.1.0-007). Notenbuchstaben setzt die Rücknahme nur mit `moodle/grade:manageletters` zurück; ohne das Recht bleiben sie unverändert, und die Bestätigung sagt das (QA-A0.1.0-004). Es gibt genau einen Stand je Kurs; der Kern entfernt ihn mit dem Kurskontext (zusätzlich Beobachter `course_deleted`) und mit dem Plugin, der Assistent nach dem Rückgängigmachen. „Neu beginnen“ (`action=restart`) verlangt den `sesskey` (QA-A0.1.0-009).

**Ohne Flag** bleibt das gespeicherte Schema wirksam, weil es nur im Bewertungsbuch des Kerns liegt.

## Web Service

`local_ltqassessment_apply_gradescheme` (AJAX, schreibend, Anmeldung nötig; 07, Abschnitt 6.2). Als AJAX-Funktion schützt der Kern sie mit dem `sesskey`; sie prüft `validate_context()` des Kurses, das Flag (`featuredisabled`), `local/ltqassessment:managegradescheme` und `moodle/grade:manage`, bei Notenbuchstaben außer „unverändert“ zusätzlich `moodle/grade:manageletters`.

| Parameter | Bedeutung |
|---|---|
| `courseid` | Kurs (nicht die Startseite) |
| `type` | `natural`, `weighted` oder `passfail` |
| `letters` | `keep`, `inherit`, `university`, `ihk`, `points15`, `passfail` |
| `passpercent` | Bestehensgrenze in Prozent |
| `categories` | höchstens 6 Kategorien mit `name` und `weight` |
| `items` | Zuordnung `itemid` zu Kategorie-Index (`-1` ohne Kategorie); nur Notenpositionen des Kurses |
| `confirm` | ohne: nur Prüfung und Vorschau; mit: Schema schreiben |

Rückgabe: `applied`, `affected`, `graded`, `examples` (Beispiel, Rechenweg, Endnote, Ergebnis) und `errors` (Feld und Meldung mit Kategorie bzw. Aktivität). Ungültige Eingaben (unbekannter Typ, fremde Notenposition, falscher Index, leerer Name, mehr als 6 Kategorien) führen zu `invalid_parameter_exception`.

## Darstellung und Barrierefreiheit

- Formulare des Kerns (Forms API) mit beschrifteten Feldern, Fehlermeldungen am Feld, normale Auswahlfelder statt Autocomplete; keine eigenen Skripte, kein AMD-Modul.
- Assistent: Fortschritt als geordnete Liste mit `aria-current="step"` und versteckt „erledigt“, Überschrift und Seitentitel „Schritt x von 4: …“ (AK4); Hauptschaltfläche zuerst, damit Enter in einem Textfeld den Schritt abschickt und nicht zurückgeht.
- Vorschautabelle mit `caption`, Spalten- und Zeilenüberschriften (`th scope`), in einem fokussierbaren Bereich mit eigenem waagerechtem Scrollen bei schmalen Bildschirmen.
- „Preset anwenden“ überspringt wie die Schaltflächen des Kerns ohne Speichern die Prüfungen im Browser (`data-skip-validation`).
- Farben aus den Tokens von `theme_ltq` (hell und dunkel), sonst aus den Bootstrap-Variablen von Boost, zuletzt statische Werte; bis 320 Pixel ohne waagerechtes Scrollen der Seite.
- Design nach Screen 06 (Dialog „Notenschema und Gewichtung“, Schritt 4 von 4): als Seite des Plugins statt Dialog umgesetzt, siehe Abgrenzungen.

## Leistung

Kein eigener Cache: Presets kommen aus der Konfiguration (Cache des Kerns), der Assistent liest das Bewertungsbuch einmal je Aufruf. Abfragen von Bewertungsbuch und Vorschau (Kurskategorie, Notenpositionen, Kategorien, Kurssumme, Noten der eingeschriebenen Personen), unabhängig von der Größe des Kurses:

| Fall | Abfragen | Zeit |
|---|---|---|
| 5 Positionen, 10 Teilnehmende mit Noten | 9 | 4 ms |
| 30 Positionen, 100 Teilnehmende mit Noten | 9 | 51 ms |
| Presets im Einstellungsformular, 1 bzw. 30 Kurse | 0 | unter 1 ms |

Gemessen mit `tests/performance_test.php` (`LOCAL_LTQASSESSMENT_PERF=1`, PostgreSQL 17, PHP 8.3, Moodle 5.3.1, Caches gefüllt). Der Test prüft, dass der große Fall nicht mehr Abfragen braucht als der kleine, mit fester Obergrenze 10 (Presets: 2).

## Feature-Flags

| Schlüssel | Ab Werk | Ebenen | Aus |
|---|---|---|---|
| `local_ltqassessment:presets` | an | Instanz, Kursbereich, Kurs | Abschnitt im Formular fehlt, gespeicherte Einstellungen bleiben |
| `local_ltqassessment:gradescheme` | an | Instanz, Kursbereich, Kurs | Kursmenü fehlt, Seite und Web Service melden `featuredisabled`, gespeichertes Schema bleibt wirksam |

## Datenschutz (Muster P0)

Keine personenbezogenen Daten: Presets sind Konfiguration ohne Person, Stände zum Rückgängigmachen sind Dateien im Kurskontext mit dem Aufbau des Bewertungsbuchs ohne Noten und ohne Nutzerkennung (`privacy\provider` als `null_provider`). Noten, Raster und Notenbuchstaben bleiben Daten des Kerns. Ereignisse schreibt der Kern ins Protokoll.

## Deinstallation

Entfernt die Flags der Steuerkonsole und die geteilten Rastervorlagen der Installation, die seitdem niemand geändert hat; geänderte Vorlagen, Kopien in Aktivitäten, angewendete Einstellungen und geschriebene Notenschemata bleiben als Daten des Kerns. Konfiguration (Presets) und Dateien (Stände zum Rückgängigmachen) entfernt der Kern mit dem Plugin.

## Versionsunterschiede (ADR-0012)

`classes/local/compat.php`: Flag der Steuerkonsole, Uhr aus dem DI-Container, Liste der Frageverhalten (`question_engine::get_behaviour_options()`), Löschen von Aktivitäten in Tests (`cmactions::delete()` ab 5.2, sonst `course_delete_module()`). Alle genutzten Rückrufe, Klassen, Tabellen und Spalten sind in 5.1, 5.2 und 5.3 vorhanden (siehe QA-Bericht).

## Abgrenzungen

- **Eintrag „Selbsttest“ in der Aktivitätsauswahl** (US-E06-005 AK1): Einträge der Aktivitätsauswahl kann nur ein Aktivitätsmodul liefern (`<modname>_get_shortcuts`); ein eigenes Modul widerspräche dem Hinweis „Preset ist eine Aktivitätsvorlage, kein neues Modul“. Umsetzung als Preset „Selbsttest“ im Formular des Tests (ein Auswahlfeld und eine Schaltfläche mehr). Sofortiges Feedback mit erneutem Versuch (AK2) und Vorlesbarkeit (AK3) sind Funktionen von `mod_quiz`. Abweichung von einem Must-Kriterium der Stufe mittel nach `qa-prozess.md` (QA-A0.1.0-005): Risikoakzeptanz der Produktleitung ausstehend, Register OP-7.A02.
- **Dialog statt Seite** (Screen 06): Der Assistent ist eine eigene Seite mit Kernformularen ohne JavaScript; ein modaler Dialog in der Bewertungsansicht folgt mit den Theme-Overrides der Bewertungsansicht. Fehlerfelder tragen ohne JavaScript kein `aria-invalid`, weil die Formulare des Kerns nur `is-invalid` und die Verknüpfung zur Meldung setzen. Register OP-7.A03.
- **Notenbuchstaben auf Kursbereichsebene** und frei wählbare Grenzen: bleiben bei der Kernseite „Notenbuchstaben“; der Assistent schreibt die Buchstaben des Kurses.
- **Verschachtelte Kategorien** werden nicht angelegt; der Assistent verteilt auf eine Ebene unter der Kurssumme. Weitere Aggregationen (Mittelwert, Median usw.) stellt die Kernseite ein.
- **Rücknahme:** nur die letzte Änderung je Kurs; die Reihenfolge der Positionen und Positionen, die nach der Änderung hinzukamen, bleiben, wie sie sind. Spätere Änderungen an den zurückgesetzten Feldern auf den Kernseiten werden nicht einzeln erkannt, sondern mit überschrieben; die Bestätigung nennt das (QA-A0.1.0-007).
- **Export und Import der Presets als JSON:** verlangt keine Story; Presets der Instanz verteilt `tool_ltqpresets`.
- **R2:** Peer-Feedback mit `mod_workshop` (US-E06-006) und Kursevaluation aus Vorlage mit `mod_feedback` (US-E06-013) sind nicht enthalten; die Presets sind dafür um weitere Aktivitätstypen erweiterbar.
- Keine Funktion mit KI und keine KI-Erweiterungspunkte (03; ADR-0016).

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqassessment_testsuite` (Notenbuchstaben, Prüfregeln mit Kategorienamen, unverändertes Bewertungsbuch bei Fehlern, gewichtete Kategorien gegen die Berechnung des Kerns, betroffene Teilnehmende, Rücknahme, bestanden/nicht bestanden, mehrere Kurse, Leerzustand, Sitzungsstand, Ereignisse, Presets mit Speicherung, Formular und Anwenden, Rastervorlage, Gewichtung 0, Gewicht 0 bleibt beim Anwenden des Schemas, Rechte des Kerns für Raster, Gewicht und Notenbuchstaben, Grenzwerte der Notenbuchstaben, Rechenweg, Speicherort der Stände, Flag aus, Web Service mit ungültigen Eingaben und Rechten, Leistung, Privacy, Installation und Deinstallation, Kursmenü).
- Behat ohne JavaScript: `presets.feature`, `gradescheme.feature`; mit JavaScript und axe: `accessibility.feature` (Boost auch bei 320 Pixel, `theme_ltq` hell und dunkel, ohne `theme_ltq` übersprungen).
