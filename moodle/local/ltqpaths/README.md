# local_ltqpaths: Lernpfad-Assistent

Eine Seite je Kurs, auf der Lehrende die Aktivitäten mit einem Klick zu einem linearen Lernpfad machen: Jede Aktivität öffnet sich, wenn die Aktivität davor abgeschlossen ist (US-E07-004). Der Assistent schreibt ausschließlich Voraussetzungen des Kerns (`availability_completion`) in die Aktivitäten. Er speichert nichts Eigenes und hat keine Tabellen.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqpaths`.
- Ordner nach `public/local/ltqpaths` kopieren und `php admin/cli/upgrade.php` ausführen. Keine Einstellungsseite.
- Auf der Website müssen Voraussetzungen (`enableavailability`) und die Abschlussverfolgung (`enablecompletion`) eingeschaltet sein, im Kurs die Abschlussverfolgung. Fehlt etwas davon, nennt die Seite den Grund und bietet keinen Knopf an.

## Aufruf und Rechte

- **Kurs:** Eintrag „Lernpfad-Assistent“ in der Kursnavigation (Rückruf `local_ltqpaths_extend_navigation_course()` in `lib.php`), Adresse `/local/ltqpaths/index.php?id=<Kurs>`.
- Die Seite verlangt den eingeschalteten Feature-Schlüssel, `local/ltqpaths:manage` (Archetypen `editingteacher` und `manager`, Kurskontext) und `moodle/course:manageactivities` des Kerns.
- Ohne Flag oder Recht fehlt der Eintrag; die Seite meldet `featuredisabled` bzw. die Rechte-Ausnahme des Kerns. Die Startseite hat keinen Assistenten.

## Was die Seite tut

Eine Tabelle zeigt alle Aktivitäten in der Reihenfolge der Kursseite: Schritt, Name und Art, die Voraussetzung, die jetzt gilt (in der Darstellung des Kerns), und was der Pfad ändert. Darunter steht der Knopf „Linear freischalten“.

| Lage der Aktivität | Wirkung |
|---|---|
| Davor steht keine Aktivität mit Abschlussverfolgung, ohne Voraussetzung | bleibt offen (erster Schritt) |
| Davor steht keine Aktivität mit Abschlussverfolgung, mit Voraussetzung (etwa nach dem Verschieben an den Anfang) | behält sie; nach ausdrücklicher Auswahl „ersetzen“ wird sie entfernt |
| Ohne Voraussetzung | bekommt die Voraussetzung „die vorherige Aktivität mit Abschlussverfolgung ist abgeschlossen“ |
| Hat schon genau diese Voraussetzung | bleibt unverändert |
| Hat eine andere Voraussetzung | behält sie; nur mit der Auswahl „Voraussetzungen ersetzen“ wird sie durch die des Pfads ersetzt (AK2) |

Regeln:

- Verlangt wird immer die letzte vorherige Aktivität **mit Abschlussverfolgung**. Eine Aktivität ohne Abschlussverfolgung bekommt selbst eine Voraussetzung, der nächste Schritt wartet aber nicht auf sie; die Tabelle weist darauf hin.
- Die Voraussetzung nennt die Aktivität mit ihrer Kennung, nicht „vorherige Aktivität“. Wer Aktivitäten danach verschiebt, ruft den Assistenten erneut auf; die Tabelle zeigt dann, was sich ändert.
- Die Auswahl zum Ersetzen erscheint nur, wenn es Aktivitäten mit anderer Voraussetzung gibt. Ersetzen ist nicht umkehrbar: Die alte Voraussetzung geht verloren.
- Abschnitte bekommen keine Voraussetzung. Ein Unterabschnitt (`mod_subsection`) ist kein Schritt: Die Aktivitäten darin folgen an seiner Stelle. Aktivitäten, die gerade gelöscht werden, bleiben außen vor.
- Der Assistent prüft nicht, ob eine verlangte Aktivität verborgen ist oder ob eine behaltene Voraussetzung mit dem Pfad einen Kreis bildet; beides zeigt die Tabelle nicht an (OP-7.N26-02).
- Teilnehmende sehen die Voraussetzung wie jede andere des Kerns auf der Kursseite.
- Den Pfad wieder aufheben geht über die Einstellungen der Aktivitäten im Kern; der Assistent entfernt keine Voraussetzungen.

## Web Service

`local_ltqpaths_apply_sequence(courseid, overwrite = false)` (Typ `write`, AJAX) setzt den Pfad wie der Knopf und liefert die Zahlen `set`, `replaced`, `kept`, `unchanged`. Es gelten dieselben Rechte und derselbe Feature-Schlüssel.

## Deinstallation

Die Deinstallation entfernt nur die Flags in der Steuerkonsole. Die gesetzten Voraussetzungen sind Daten des Kerns und wirken weiter (AK3).

## Datenschutz

Privacy Provider `null_provider` (Muster P0): keine eigenen personenbezogenen Daten. Jede geänderte Aktivität protokolliert der Kern mit dem Ereignis `course_module_updated`.

## Barrierefreiheit

Tabelle mit Beschriftung, Spalten- und Zeilenköpfen, auf schmalen Bildschirmen waagerecht scrollbar und mit der Tastatur erreichbar; Formular des Kerns (`moodleform`); Hinweise als Text, nicht nur als Farbe; kein eigenes JavaScript.

## Tests

- PHPUnit: `tests/local/sequencer_test.php` (auch Unterabschnitte), `tests/local/access_test.php`, `tests/external/apply_sequence_test.php`, `tests/lifecycle_test.php`.
- Behat: `tests/behat/paths.feature` (ein Szenario mit JavaScript für den Dialog der Voraussetzungen des Kerns), `tests/behat/accessibility.feature` (axe, auch bei 320 Pixeln).

Stand der Ausführung: siehe QA-Bericht `docs/qa/berichte/local_ltqpaths-0.1.0-qa-bericht.md`.

## Lizenz

GPL-3.0-or-later.
