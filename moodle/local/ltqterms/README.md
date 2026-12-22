# local_ltqterms: Terminologie

Terminologie-Sätze ersetzen Begriffe von Moodle auf der ganzen Website, zum Beispiel „Schulung“ statt „Kurs“ und „Mitarbeitende“ statt „Teilnehmer/innen“ (US-E15-006). Die Texte stehen im lokalen Sprachpaket des Kerns, also dort, wo auch die Sprachanpassung (`tool_customlang`) sie ablegt. Sprachpakete werden nicht verändert.

Stand: Version 0.1.0, Reifegrad Alpha. Die gebrandeten E-Mail-Vorlagen (US-E15-005) und der Export im Preset gehören zum selben Baustein, sind aber noch nicht umgesetzt.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqterms`.
- Ordner nach `public/local/ltqterms` kopieren und `php admin/cli/upgrade.php` ausführen.
- Das Datenverzeichnis muss für den Webserver beschreibbar sein (`$CFG->langlocalroot`), wie für die Sprachanpassung des Kerns.

## Aufruf und Rechte

- Website-Administration, Sprache, „Terminologie“ (`/local/ltqterms/index.php`).
- Recht `local/ltqterms:manage` (Archetyp `manager`, Systemkontext) und eingeschalteter Feature-Schlüssel. Ohne Schlüssel fehlt die Seite in der Administration.

## Terminologie-Sätze

Die Sätze stehen in `classes/local/sets.php`. Jeder Satz ist für Deutsch und Englisch gepflegt (AK3) und nennt je Sprache die ersetzten Zeichenketten und Suchwörter für die Prüfliste.

| Satz | Englisch | Deutsch |
|---|---|---|
| Corporate | Training, Trainings, My trainings, Available trainings, Training category, Training categories, Employees, All employees | Schulung, Schulungen, Meine Schulungen, Verfügbare Schulungen, Schulungsbereich, Schulungsbereiche, Mitarbeitende, Alle Mitarbeitenden |

Der Satz „Corporate“ ersetzt in dieser Version acht zentrale Zeichenketten der Komponente `core` (unter anderem Hauptnavigation „Meine Kurse“ und „Teilnehmer/innen“). Zusammengesetzte Texte des Kerns, in denen „Kurs“ vorkommt, bleiben, bis sie in den Satz aufgenommen sind; die Prüfliste zeigt neue davon.

## Regeln

- **Aktivieren** schreibt die Texte des Satzes für alle installierten Sprachen des Satzes in das lokale Sprachpaket und merkt sich jede geschriebene Zeichenkette in `local_ltqterms_owned`. Es ist immer höchstens ein Satz aktiv; ein aktiver Satz wird vorher entfernt.
- **Bestehende Anpassungen bleiben:** Hat eine Zeichenkette schon eine Anpassung aus der Sprachanpassung des Kerns, wird sie nicht überschrieben und als „unverändert gelassen“ gemeldet.
- **Entfernen** löscht nur die Anpassungen, die das Plugin geschrieben hat und die seither niemand geändert hat (Vergleich über den gespeicherten Hash des Textes). Nachträglich geänderte Texte bleiben und gehören danach der Administration. Die Seite zeigt vorher alle betroffenen Zeichenketten mit Zustand.
- **Aktualisierungen von Moodle** lassen das lokale Sprachpaket unberührt, die Anpassungen bleiben. Die Seite listet Zeichenketten, die ein Suchwort des Satzes enthalten und seit der Aktivierung oder der letzten Prüfung hinzugekommen sind (AK2). Durchsucht werden `core` und die kursnahen Komponenten aus `sets.php`, nicht alle Plugins; „Liste als geprüft markieren“ setzt den Stand neu.
- **Arbeitskopie der Sprachanpassung:** Hat jemand die Sprache in der Sprachanpassung des Kerns geöffnet, führt das Plugin die betroffenen Zeilen der Arbeitskopie mit, damit das Speichern dort den alten Stand nicht zurückbringt.
- **Deinstallation** entfernt die eigenen Anpassungen wie „Entfernen“, dazu Tabelle, Einstellungen und Flags.

## Daten

| Tabelle | Inhalt |
|---|---|
| `local_ltqterms_owned` | Sprache, Komponente, Zeichenkette, Hash des geschriebenen Textes, Zeitpunkt. Keine personenbezogenen Daten |

Abweichung vom Datenmodell (Phase 5, 07 Abschnitt 4.10): zusätzliche Spalte `texthash`, damit das Entfernen nachträgliche Änderungen erkennt. Die Tabelle `local_ltqterms_mail` kommt mit den E-Mail-Vorlagen.

Einstellungen in `config_plugins`: `activeset`, `languages`, `baseline` (bekannte Zeichenketten der Prüfliste als JSON).

Ereignis `\local_ltqterms\event\terminology_updated` (Satz und Aktion `applied` oder `removed`, Audit-Kategorie `setting`).

Privacy Provider `null_provider` (Muster P0).

## Tests

- PHPUnit: `tests/local/localpack_test.php`, `tests/local/sets_test.php`, `tests/local/terminology_test.php`, `tests/local/access_test.php`, `tests/lifecycle_test.php`.
- Behat: `tests/behat/terminology.feature` (ohne JavaScript), `tests/behat/accessibility.feature` (axe, auch bei 320 Pixeln).

Stand der Ausführung: siehe QA-Bericht `docs/qa/berichte/local_ltqterms-0.1.0-qa-bericht.md`.

## Lizenz

GPL-3.0-or-later.
