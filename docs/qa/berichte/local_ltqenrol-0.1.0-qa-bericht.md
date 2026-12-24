# QA-Bericht local_ltqenrol 0.1.0

- Release: `local_ltqenrol` 0.1.0 (Version 2026122301, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 24, Schritt 3c (Should, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqenrol` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqenrol`), Phase 7, Register offener Punkte; Story US-E16-005 (Vereinfachte Einschreibemethoden)
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 (sechs Befunde aus Runde 2 repariert, aber nicht nachgetestet, Abschnitt 4). Diese Zahlen sagen wenig über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, der Abgleich der Sprachschlüssel und actionlint für den Workflow. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N24-CI, OP-7.N24-01).

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- public/lib/enrollib.php: `enrol_plugin::update_instance()` (übernimmt nur gesetzte Felder), `update_status()`, `validate_param_types()`, `enrol_get_instances()`.
- public/enrol/self/lib.php und public/enrol/guest/lib.php: `can_add_instance()`, `get_instance_defaults()`, `add_instance()`, `update_instance()` (erwartet `expirynotify` wie im eigenen Formular), `edit_instance_validation()` (Pflicht zum Schlüssel, Kennwortregeln, Gruppenschlüssel). Der Assistent bildet die Schlüsselprüfung nach, weil die Validierung des Kerns alle Felder seines Formulars erwartet. Unterschied der Zweige: 5.1 prüft Kennwortregeln mit `check_password_policy()`, 5.3 mit dem Dienst `\core\authentication\password`; `compat::check_password_policy()` wählt per Feature Detection.
- public/enrol/cohort/lib.php und public/enrol/meta/lib.php (in 5.1 und 5.3 gleich): `add_instance()` gleicht sofort ab, `edit_instance_validation()` prüft doppelte Synchronisation, erlaubte Kohorten, Rollen, Gruppen und Kurse; der Assistent ruft diese Validierung direkt auf.
- public/enrol/*/db/access.php: `enrol/self:config`, `enrol/guest:config`, `enrol/cohort:config` und `enrol/meta:config` haben `editingteacher` und `manager`.
- public/lib/tests/behat/behat_navigation.php: Seitentyp „enrolled users“ für den Nachweis im Szenario zur Kohorte.
- public/lib/form/course.php: Optionen `multiple`, `exclude`, `requiredcapabilities` der Kursauswahl.

Nicht am Quelltext gelesen und damit Annahmen: Zweig MOODLE_502_STABLE insgesamt; der Rückgabewert der Kursauswahl ohne Auswahl; die Einordnung eines eigenen Eintrags der Kursnavigation im Menü „Mehr“ (wie bei `local_ltqassessment`); das Verhalten von `passwordunmask` in Behat ohne JavaScript.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `assistant_test`, `access_test`, `lifecycle_test` (22 Testmethoden) | nicht gelaufen | keine | keine Testumgebung, OP-7.N24-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL (mit `theme_ltq` und `local_ltqconsole`) und MariaDB (mit `local_ltqconsole`) | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat `assistant.feature` (7 Szenarien ohne JavaScript), `accessibility.feature` (1 Szenario mit JavaScript und axe) | nicht gelaufen | keine | OP-7.N24-CI |
| Performance | kein Leistungstest. Die Seite liest die Einschreibemethoden eines Kurses und die verfügbaren Kohorten; das Anlegen einer Kohortensynchronisation oder Meta-Verknüpfung löst den Abgleich des Kerns für diesen Kurs in derselben Anfrage aus, wie auf der Seite des Kerns | nicht gelaufen | keine | OP-7.N24-03 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N24-01 |
| Statisch | `php -l` für alle 19 PHP-Dateien; Sprachschlüssel Englisch und Deutsch gleich und sortiert (37); alle Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien; actionlint 1.7.12 für den Workflow | grün | 19 Dateien, 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Die Seite prüft Anmeldung im Kurs, Feature-Schlüssel, `local/ltqenrol:manage` und `moodle/course:enrolconfig`. Je Methode gilt zusätzlich das Recht des Kern-Plugins; ohne dieses Recht fehlt der Abschnitt und gesendete Werte werden beim Anwenden verworfen (Test `test_methods_need_the_capability_of_the_plugin`).
- Schreiben nur über ein Formular des Kerns mit `sesskey`.
- Rollen: nur Rollen, die die Person im Kurs zuweisen darf (`get_assignable_roles()`); Kohorten und Meta-Kurse prüft die Validierung der Kern-Plugins (`moodle/cohort:view`, `enrol/meta:selectaslinked`, verborgene Kurse).
- Der Schlüssel steht wie im Kern lesbar im Formular für Personen mit dem Recht zur Konfiguration (OP-7.N24-02).
- Namen der Einschreibemethoden kommen formatiert aus dem Kern und werden in der Vorlage ohne zweite Maskierung ausgegeben, wie auf der Seite des Kerns.
- Das Plugin speichert keine Daten und löscht keine Einschreibemethode.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus dem unabhängigen Review gegen den Quelltext des Kerns (Runde 2, ohne Ausführung). Es ist weiterhin kein Test gelaufen.

| Nr. | Schwere | Befund | Reparatur | Nachtest |
|---|---|---|---|---|
| QA-EN0.1.0-001 | hoch | Das Formular rief `get_role()` auf; diese Funktion gibt es im Kern nicht. Die Seite brach ab, wenn die Rolle der bestehenden Selbsteinschreibung für die Person nicht zuweisbar war | Rolle aus der Tabelle `role` gelesen, wie im Kern-Plugin | neuer Test `test_self_role_of_the_instance_stays`; nicht gelaufen |
| QA-EN0.1.0-002 | mittel | Schlüssel mit mehr als 50 Zeichen führten zu einem Schreibfehler der Datenbank | Grenze 50 Zeichen in Formular und Prüfung, wie im Kern | neuer Test `test_long_key_is_refused`; nicht gelaufen |
| QA-EN0.1.0-003 | niedrig | Behat-Schritt für die Fenstergröße in einer Form, die es in 5.1 nicht gibt | `I change viewport size to` | Behat; nicht gelaufen |
| QA-EN0.1.0-004 | niedrig | Für eine neue Selbsteinschreibung wurde die Standardrolle der Website abgelehnt, wenn die Person sie nicht zuweisen darf; der Kern lässt sie zu | Standardrolle zugelassen | im Test zu -001; nicht gelaufen |
| QA-EN0.1.0-005 | niedrig, Verdacht | Dienst für Kennwortregeln mit führendem Rückstrich im Container angefragt | Klassenname ohne Rückstrich | keiner |
| QA-EN0.1.0-006 | hoch (eigene Durchsicht) | Zwei Behat-Szenarien erwarteten eine Fehlerseite; Behat wertet jede Fehlerseite des Kerns als Ausnahme | Szenarien prüfen den fehlenden Eintrag in der Navigation | Behat; nicht gelaufen |

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, Abgleich der Sprachschlüssel, actionlint, Abgleich der genannten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): ein unabhängiges Review gegen den Quelltext des Kerns, ohne Ausführung; mit der eigenen Durchsicht sechs Befunde (2 hoch, 1 mittel, 3 niedrig), alle repariert. Nachtest nicht gelaufen. Das zweite Review steht aus.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 24, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf der sechs Einträge (OP-7.N24-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N24-01).

### Nicht getestet

- alle PHPUnit-Tests und alle Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- Installation und Deinstallation auf einer Site
- Selbsteinschreibung und Gastzugang einer Person mit dem gesetzten Schlüssel im Browser
- AK2 auf einer Site mit Cron (Zeit bis zur Einschreibung eines neuen Kohortenmitglieds)
- die Seite mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Zweig 5.2 (auch nicht am Quelltext gelesen)

### Offene Punkte

- OP-7.N24-CI: CI-Lauf für `local_ltqenrol` 0.1.0.
- OP-7.N24-01: zwei unabhängige Reviews.
- OP-7.N24-02: fachliche Entscheidungen (Entfernen im Assistenten, mehrere Instanzen, Rechte).
- OP-7.N24-03: Nachweise von Hand.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Niedrig, behoben:** Eine Prüfung der Rollenauswahl bestand auch ohne die Option. Nicht nachgetestet.
