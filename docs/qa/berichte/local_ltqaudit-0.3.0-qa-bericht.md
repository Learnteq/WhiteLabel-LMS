# QA-Bericht local_ltqaudit 0.3.0

- Release: `local_ltqaudit` 0.3.0 (Version 2026122306, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 29 (Must, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqaudit` (Änderungsprotokoll der Konfiguration, US-E25-003), Phase 7, Register offener Punkte. Der Stand baut auf 0.2.0 (Inkrement 27) auf, das selbst nicht getestet und nicht gemergt ist. Der CI-Workflow ist unverändert.
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Befunde aus dem Review in Runde 2: 1 hoch, 1 mittel, 6 niedrig; alle bis auf einen niedrigen repariert, Nachtest steht aus (Abschnitt 4). Offen: kritisch 0, hoch 0, mittel 0, niedrig 1. Diese Zahlen sagen wenig über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien und der Abgleich der Sprachschlüssel. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, der Upgrade-Schritt, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Auch die bestehenden Tests von 0.1.0 und 0.2.0 sind nach den Änderungen nicht erneut gelaufen. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N29-CI, OP-7.N29-01).

Geänderte bestehende Dateien (Regressionsrisiko): `classes/local/seclog.php` (neuer Filter `eventnames` in `where()`), `classes/local/catalogue.php` und `report.php` (drei eigene Einträge), `db/tasks.php`, `db/upgrade.php`, `settings.php`, `version.php`, Sprachdateien, `tests/behat/behat_local_ltqaudit.php`.

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- `add_to_config_log()` legt die Zeile in `config_log` an und löst `config_log_created` mit deren Kennung aus
- `admin_setting_configpasswordunmask` schreibt nur Sternchen ins Konfigurationslog (nur in 5.1 gelesen)
- `role_fix_names()` setzt das Feld `localname`; `uninstall_plugin()` entfernt die Einstellungen des Plugins und damit dessen Zeile `version`
- `capability_assigned` und `capability_unassigned` tragen die Rolle als Objektkennung
- die Texte `allow`, `prevent`, `prohibit`, `inherit` in `core_role`

Annahmen, die weder gelesen noch ausgeführt sind:

- der Zweig MOODLE_502_STABLE
- Einträge mit gleicher Sekunde erscheinen in der Reihenfolge ihrer Kennung (die Tests verlassen sich darauf)

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit neu: `changelog_test` (17 Testmethoden); bestehende Tests des Plugins | nicht gelaufen | keine | keine Testumgebung, OP-7.N29-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB; Upgrade von 0.2.0 | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat neu: `changes.feature` (2 Szenarien ohne JavaScript), `changes_accessibility.feature` (1 Szenario mit axe); bestehende Szenarien | nicht gelaufen | keine | OP-7.N29-CI |
| Performance | kein Leistungstest. Die Seite filtert das Sicherheitsprotokoll über `eventname IN (...)` ohne eigenen Index und liest je Seite höchstens 50 Zeilen aus `config_log` und die betroffenen Rollen. Der Vergleich der Plugins liest eine Zeile je Plugin aus `config_plugins` | nicht gelaufen | keine | OP-7.N29-03 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N29-01 |
| Statisch | `php -l` für alle PHP-Dateien des Plugins; Sprachschlüssel Englisch und Deutsch gleich und sortiert (152); alle neuen Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien | grün | 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Die Seite verlangt dasselbe Recht wie das Sicherheitsprotokoll und prüft vorher den Ablauf einer Prüferrolle. Sie schreibt nichts außer dem Eintrag über die Ansicht einer Prüferin. Der Vergleich der Plugins läuft nur in der geplanten Aufgabe: Ein erster Entwurf löste ihn auch beim Öffnen der Seite aus und hätte dabei die IP-Adresse der lesenden Person an einen Eintrag ohne Person gehängt, den weder Auskunft noch Löschung erfasst hätten. Das ist vor dem Review entfernt.
- Werte werden als reiner Text an die Vorlage gegeben und dort maskiert ausgegeben.
- Geheimnisse: Zeilen, in denen der Kern selbst Sternchen gespeichert hat, gelten immer als Geheimnis. Darüber hinaus ist die Erkennung am Namen eine Heuristik. Eine Einstellung mit einem Geheimnis und einem unauffälligen Namen würde mit Wert angezeigt; das ist die wichtigste offene Grenze dieser Version (OP-7.N29-02).
- Die Seite macht Werte aus `config_log` für Personen mit dem Leserecht sichtbar, also auch für Prüferinnen ohne Website-Konfiguration. Bisher sahen diese Werte nur Website-Admins im Bericht des Kerns. Das ist der Zweck der Story, aber eine Erweiterung des Leserechts.
- Die Plugin-Einträge enthalten nur Komponentennamen und Versionsnummern.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus dem unabhängigen Review am Quelltext (Runde 2, ohne Ausführung; Kern 5.1, 5.2 und 5.3 gelesen). Es ist weiterhin kein Test gelaufen.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-AU0.3.0-001 | hoch | Alle drei Behat-Szenarien wären auf 5.2 und 5.3 gescheitert: `forcelogin` liegt dort auf der Seite „Login settings“, nicht mehr unter „Site security settings“ | Szenarien nutzen `forceloginforprofileimage`, das in allen drei Zweigen auf `sitepolicies` liegt | die Szenarien selbst | nicht gelaufen |
| QA-AU0.3.0-002 | mittel | Die Namensregel verbarg auch die Passwortregeln des Kerns (`minpasswordlength`, `passwordpolicy`, `tokenduration` und weitere), also gerade das, was eine Prüfung sehen muss (AK1) | Ausnahmeliste `PUBLIC_CORE_SETTINGS`, nur für den Kern | `test_password_rules_are_shown` | nicht gelaufen |
| QA-AU0.3.0-003 | niedrig | Versionen wurden als Ganzzahl verglichen; eine Kern-Aktualisierung nur in den Nachkommastellen blieb unbemerkt | Versionen als Text | `test_plugins` (Kern mit geänderten Nachkommastellen) | nicht gelaufen |
| QA-AU0.3.0-004 | niedrig | Der Geheimtext einer verschlüsselten Einstellung (`admin_setting_encryptedpassword`) mit unauffälligem Namen wäre angezeigt worden | Werte mit dem Präfix der Kern-Verschlüsselung gelten als Geheimnis | `test_encrypted_value` | nicht gelaufen |
| QA-AU0.3.0-005 | niedrig | Rollennamen mit „&“ doppelt maskiert | Name vor der Ausgabe dekodiert | `test_role_name_with_ampersand` | nicht gelaufen |
| QA-AU0.3.0-006 | niedrig | Nach geleertem oder wiederhergestelltem `config_log` hätte der Wert einer anderen Einstellung unter dem alten Namen erscheinen können | Zeile wird gegen Name und Plugin geprüft | `test_row_of_another_setting` | nicht gelaufen |
| QA-AU0.3.0-007 | niedrig | Vier neue Dateien hatten zwei Leerzeilen nach dem Lizenzkopf (vermutlich ein phpcs-Befund) | eine Leerzeile | entfällt | nicht gelaufen |
| QA-AU0.3.0-008 | niedrig | Die Seite zählt über `eventname IN (...)` ohne passenden Index | nicht repariert: Index oder Eingrenzung nach Kategorie nach einer Messung (OP-7.N29-03) | entfällt | offen |

Hinweise des Reviews ohne Änderung: weitere Namensmuster für Geheimnisse (`dsn`, `webhook`, `cert`, `pin`) und Adressen mit eingebetteten Zugangsdaten in gewöhnlichen Textfeldern bleiben sichtbar (OP-7.N29-02).
## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, Abgleich der Sprachschlüssel. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): unabhängiges Review am Quelltext ohne Ausführung, 8 Befunde (Abschnitt 4), 7 repariert. Ausgeführt nach der Reparatur: `php -l`, Abgleich der Sprachschlüssel. Nachtest durch PHPUnit und Behat steht aus (OP-7.N29-CI).

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 29, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: Merge von Inkrement 27, grüner CI-Lauf (OP-7.N29-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N29-01).

### Nicht getestet

- alle neuen und alle bestehenden PHPUnit-Tests und Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- der Upgrade-Schritt von 0.2.0
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- echte Installation, Aktualisierung und Deinstallation eines Plugins
- Änderungen über die Kommandozeile und über Voreinstellungen
- die Seite mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Laufzeit bei einem großen Sicherheitsprotokoll
- Zweig 5.2

### Offene Punkte

- OP-7.N29-CI: CI-Lauf für `local_ltqaudit` 0.3.0.
- OP-7.N29-01: zwei unabhängige Reviews.
- OP-7.N29-02: fachliche Entscheidungen.
- OP-7.N29-03: Nachweise von Hand.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Mittel, behoben:** Rollenänderungen in einem Kurs sahen aus wie systemweite; der Kontext steht jetzt dabei (US-E25-003).
- **Niedrig, behoben:** Leerer alter Wert bei entfernten Rechten. Beides nicht nachgetestet. Für 0.2.0 (Prüferzugänge) kein Befund.

## Nachtrag 2026-12-23: Gegenprüfung der Reparaturen

Statisch, ohne Ausführung.

- **Mittel, behoben:** Ein neuer Test hätte wegen des zufälligen Kurznamens des Testkurses nie bestanden. PHPUnit nicht gelaufen.
