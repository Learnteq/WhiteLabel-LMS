# QA-Bericht report_ltqprogress 0.1.0

- Release: `report_ltqprogress` 0.1.0 (Version 2026122300, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 23, Schritt 3c (Steuern und Nachweise, Must, R1.5), kein Release · Datum: 2026-12-23
- Umfang: `moodle/report/ltqprogress` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `report/ltqprogress`), Phase 7, Register offener Punkte; Story US-E10-002 (Kursfortschritt für Lehrende)
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs, OP-7.N23-02). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 (vier Befunde aus einem Review am Quelltext repariert, Nachtest nicht gelaufen). Diese Zahlen sagen nichts über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, der Abgleich der Sprachschlüssel und actionlint für den Workflow. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N23-CI, OP-7.N23-01).

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- public/lib/completionlib.php: `get_tracked_users()` (aktiv Eingeschriebene mit `moodle/course:isincompletionreports`, je Gruppe), `get_activities()`, `count_modules_completed()` (als abgeschlossen zählen „complete“ und „complete pass“); der Bericht zählt gleich.
- public/mod/assign/locallib.php: `get_submission_group()` (Team ist die einzige Gruppe der Person in der Gruppierung, sonst das Standardteam 0); der Bericht bildet das nach.
- public/message/lib.php und public/message/classes/api.php: `message_post_message()`, `can_send_message()`, `MESSAGE_MAX_LENGTH`; public/message/externallib.php als Vorbild für die Prüfung je Empfänger.
- public/report/progress/lib.php: Callback `extend_navigation_course` für den Eintrag unter den Berichten des Kurses.
- public/lib/classes/output/checkbox_toggleall.php und die Vorlagen `core/checkbox-toggleall-toggler` und `core/checkbox-toggleall-target`: Die Vorlage gibt das Etikett des Kästchens ohne Maskierung aus; der Bericht maskiert den Namen deshalb selbst.

Nicht am Quelltext gelesen und damit Annahmen: `\core_availability\info_module::filter_user_list()`, `\core\report_helper`, `groups_print_course_menu()`, der Generator von `mod_assign`, die Felder der Nachrichten im Test-Sink.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `collector_test`, `messenger_test`, `get_course_progress_test`, `lifecycle_test` (21 Testmethoden) | nicht gelaufen | keine | keine Testumgebung, OP-7.N23-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL 17 (mit `theme_ltq` und `local_ltqconsole`) und MariaDB 11.4 (mit `local_ltqconsole`) | nicht gelaufen | keine | CI startet nicht, OP-7.N23-02 |
| End-to-End | Behat `report.feature` (6 Szenarien ohne JavaScript), `accessibility.feature` (1 Szenario mit JavaScript und axe) | nicht gelaufen | keine | OP-7.N23-CI |
| Performance | kein Leistungstest. Nach dem Entwurf hängt die Zahl der Abfragen nicht von der Zahl der Teilnehmenden ab, außer je Aufgabe mit Zugriffsbeschränkung und je Gruppierung mit Teamabgabe; nicht gemessen | nicht gelaufen | keine | OP-7.N23-04 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N23-01 |
| Statisch | `php -l` für alle 26 PHP-Dateien; Sprachschlüssel Englisch und Deutsch gleich und sortiert (32); alle Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien; actionlint 1.7.12 für den Workflow | grün | 26 Dateien, 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Bericht, Nachrichtenseite und Web Service prüfen Anmeldung im Kurs, Feature-Schlüssel, `report/ltqprogress:view` und `moodle/course:viewparticipants`.
- Getrennte Gruppen: ohne `moodle/site:accessallgroups` nur Mitglieder der eigenen Gruppen; eine fremde Gruppe oder eine Gruppe eines anderen Kurses wird abgelehnt.
- Empfänger einer Nachricht werden auf die Personen beschränkt, die die sendende Person im Bericht sieht; fremde Nutzer-IDs werden verworfen. Zusätzlich gelten `moodle/site:sendmessage`, `moodle/course:bulkmessaging` und je Empfänger die Prüfung des Kerns.
- Das Senden läuft über ein Formular des Kerns mit `sesskey`. Die Nachricht ist reiner Text.
- Namen in der Vorlage werden maskiert, auch im Etikett der Kästchen.
- Das Plugin speichert keine Daten. Offen ist, ob letzter Zugriff und Inaktivität beim Betreiber eine Mitbestimmung auslösen (OP-7.N23-03).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus dem unabhängigen Review am Quelltext des Kerns (Zweige 5.1 und 5.3, ohne Ausführung). Ein Regressionstest, der vorher fehlschlägt und danach besteht, ließ sich mangels Testumgebung für keinen Befund ausführen.

| Nr. | Schwere | Befund | Reparatur | Nachtest |
|---|---|---|---|---|
| QA-RP0.1.0-001 | hoch | `index.php` rief `\core\report_helper::save_selected_report()` auf. Die Methode ist in 5.1 endgültig veraltet und wirft eine Ausnahme, in 5.2 und 5.3 gibt es sie nicht mehr. Die Berichtsseite hätte auf keinem Zweig geladen | Aufruf entfernt; der Bericht `report_progress` des Kerns ruft nur `print_report_selector()` auf | nicht gelaufen; die Behat-Szenarien öffnen die Seite (OP-7.N23-CI) |
| QA-RP0.1.0-002 | hoch (Test) | `report.feature`: „Mark as done“ ohne JavaScript. Der Knopf des Kerns arbeitet nur mit JavaScript, der Abschluss wäre nie gesetzt worden | Szenario mit `@javascript` markiert | nicht gelaufen |
| QA-RP0.1.0-003 | hoch (Test) | `report.feature`: Szenario mit Fehlerseite für Teilnehmende. Behat wertet jede Fehlerseite des Kerns nach jedem Schritt als Ausnahme; das Szenario hätte nie bestehen können | Szenario prüft jetzt, dass Teilnehmende keinen Weg zum Bericht finden; die Ablehnung prüfen weiter die PHPUnit-Tests (`test_student_is_refused`) | nicht gelaufen |
| QA-RP0.1.0-004 | niedrig | `message.php`: Namen abgelehnter Empfänger standen unmaskiert in der Meldung nach der Weiterleitung, die der Kern ohne Maskierung ausgibt | Namen mit `s()` maskiert | nicht gelaufen |

Hinweise des Reviews ohne Reparatur (niedrig, offen in OP-7.N23-04): Sortierung der zusammengeführten Liste bei mehreren eigenen Gruppen nicht nach der Sortierung der Datenbank; eigene Gruppen ohne Rücksicht auf die Standardgruppierung des Kurses; Teamabgaben mit „alle Mitglieder müssen abgeben“ zählen nur den Status der Gruppe; Konstruktor mit Eigenschaften in der Signatur in `classes/output/report.php` ohne Vorbild in der Suite (phpcs offen).

## 5 Runden

- Runde 1 (2026-12-23): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, Abgleich der Sprachschlüssel, actionlint, Abgleich der genannten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): ein unabhängiges Review am Quelltext des Kerns (5.1 und 5.3, 5.2 nur für QA-RP0.1.0-001), vier Befunde repariert (Abschnitt 4). Die zuvor als Annahme geführten Schnittstellen (`filter_user_list()`, `report_helper`, `groups_print_course_menu()`, Generator von `mod_assign`, Felder im Test-Sink) hat das Review am Quelltext geprüft; bis auf QA-RP0.1.0-001 stimmen sie. Ausgeführt weiterhin nur `php -l`. Das zweite Review steht aus.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 23, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf der sechs Einträge (OP-7.N23-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N23-01).

### Nicht getestet

- alle PHPUnit-Tests und alle Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, `savepoints`
- Installation und Deinstallation auf einer Site
- der Bericht mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Leistung mit 25, 300 und 2.000 Teilnehmenden
- Usability mit Lehrenden (Verständlichkeit von „offene Abgaben“ und „inaktiv“)

### Offene Punkte

- OP-7.N23-CI: CI-Lauf für `report_ltqprogress` 0.1.0.
- OP-7.N23-01: zwei unabhängige Reviews.
- OP-7.N23-02: CI startet nicht (`startup_failure`).
- OP-7.N23-03: fachliche Entscheidungen (Grenze der Inaktivität, Mitbestimmung, Feature-Schlüssel je Kurs).
- OP-7.N23-04: Leistung, Nachweise von Hand, Grenzen der Berechnung.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Hoch, behoben:** Das Behat-Szenario zum Zugriff durch Teilnehmende konnte nicht bestehen (Ausnahmeseite bricht den Schritt ab) und ist entfernt; PHPUnit deckt den Fall ab. Nicht nachgetestet.
