# QA-Bericht local_ltqaudit 0.2.0

- Release: `local_ltqaudit` 0.2.0 (Version 2026122304, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 27 (Must, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqaudit` (Prüferrolle mit befristetem Lesezugriff, US-E25-001), Phase 7, Register offener Punkte. Der CI-Workflow ist unverändert; das Plugin hat seine sechs Einträge seit 0.1.0.
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1 und 2), ein unabhängiges Review am Quelltext (Runde 2). Zweites Review, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0; vier Befunde aus dem Review der Runde 2 sind repariert, aber nicht nachgetestet (Abschnitt 4). Diese Zahlen sagen nichts über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, das Einlesen von `install.xml` als XML und der Abgleich der Sprachschlüssel. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, der Upgrade-Schritt, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Auch die bestehenden Tests von 0.1.0 sind nach den Änderungen nicht erneut gelaufen. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N27-CI, OP-7.N27-01).

Geänderte bestehende Dateien (Regressionsrisiko): `index.php` (Anmeldung und Ablaufprüfung vor der Rechteprüfung, Eintrag je Ansicht einer Prüferin), `classes/external/get_security_log.php` (Ablaufprüfung), `classes/privacy/provider.php` (zweite Tabelle), `classes/local/catalogue.php` und `report.php` (drei eigene Einträge), `db/access.php`, `db/tasks.php`, `db/install.xml`, `db/uninstall.php`, `settings.php`, `version.php`, Sprachdateien, `tests/behat/behat_local_ltqaudit.php`, `tests/privacy/provider_test.php`.

Annahmen, nicht am Quelltext des Kerns nachgelesen und nicht ausgeführt:

- `create_role()`, `set_role_contextlevels()`, `assign_capability()`, `role_assign()` und `role_unassign()` mit Komponente und Kennung verhalten sich wie in `local_ltqteamview` (dort in der CI gelaufen).
- Nach `role_unassign()` für die angemeldete Person gilt die Rechteprüfung derselben Anfrage schon ohne die Rolle.
- `admin_externalpage_setup()` lässt eine Person ohne Website-Konfiguration auf eine externe Seite, wenn sie das Recht der Seite hat; ein vorheriges `require_login()` stört nicht.
- Der Upgrade-Schritt erzeugt dieselbe Tabelle wie `install.xml` (von Hand abgeglichen, nicht mit dem XMLDB-Editor erzeugt).
- Der Zweig MOODLE_502_STABLE insgesamt.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit neu: `auditors_test` (13 Testmethoden), `provider_test::test_auditor_grants`; bestehende Tests des Plugins | nicht gelaufen | keine | keine Testumgebung, OP-7.N27-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB; Upgrade von 0.1.0 | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat neu: `auditors.feature` (3 Szenarien ohne JavaScript), `auditors_accessibility.feature` (1 Szenario mit axe); bestehende Szenarien | nicht gelaufen | keine | OP-7.N27-CI |
| Performance | kein Leistungstest. Zusätzlich je Aufruf des Sicherheitsprotokolls zwei kleine Abfragen auf `local_ltqaudit_grant` (Index `userid, timeended`) und für Prüferinnen ein Eintrag je Ansicht; der bestehende `performance_test` ist nicht erneut gelaufen | nicht gelaufen | keine | OP-7.N27-CI |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N27-01 |
| Statisch | `php -l` für alle PHP-Dateien des Plugins; `install.xml` als XML lesbar; Sprachschlüssel Englisch und Deutsch gleich und sortiert (123); alle neuen Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien | grün | 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Die Rolle hat genau ein Recht vom Typ `read`; ein Test prüft die Liste der Rechte der Rolle und einige Schreibrechte des Kerns.
- Erteilen und Widerrufen verlangt `local/ltqaudit:manageauditors` (ohne Archetyp); Widerruf über POST mit `sesskey`, Erteilen über ein Formular des Kerns.
- Der Ablauf wird vor der Rechteprüfung geprüft (Seite und Web Service), nicht nur über die geplante Aufgabe.
- Protokolleinträge enthalten nur Kennungen, Zeitpunkte und feste Schlüsselwörter, keine Namen und keine Filterwerte.
- Der Anmeldename im Formular wird nur gegen aktive lokale Konten geprüft; die Meldung „kein aktives Konto“ verrät Personen mit dem Verwaltungsrecht, ob ein Anmeldename existiert. Diese Personen sehen die Nutzerliste ohnehin im Sicherheitsprotokoll.
- Offene Grenze: Das Leserecht kann weiterhin anderen Rollen ohne Frist gegeben werden (OP-7.N27-02).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus Tests keine: Es ist kein Test gelaufen. Die Befunde der Tabelle stammen aus einem Review am Quelltext gegen die Zweige 5.1 und 5.3 des Kerns (Runde 2); der Nachtest steht aus.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-AU0.2.0-001 | mittel (Datenschutz) | Bei einer Löschanfrage endete ein aktiver Zugriff der Person innerhalb der Transaktion. Der Kern hält Ereignisse für externe Beobachter bis zum Commit zurück; der Eintrag `role_unassigned` mit der Person entstand deshalb erst nach der Pseudonymisierung und blieb mit Personenbezug stehen | Der Zugriff endet vor Beginn der Transaktion | `provider_test::test_auditor_grants` (hätte vorher fehlgeschlagen: ein Eintrag mit der Person, Systemkontext weiter gemeldet) | offen (OP-7.N27-CI) |
| QA-AU0.2.0-002 | niedrig | Der Name der Person stand unmaskiert in der Erfolgsmeldung nach dem Erteilen; die Vorlage des Kerns gibt die Meldung roh aus | Name mit `s()` maskiert | keiner (Ausgabe einer Seite; von Hand zu prüfen, OP-7.N27-03) | offen |
| QA-AU0.2.0-003 | niedrig | Beim Ersetzen einer Erteilung wurde der Eintrag `auditor_ended` innerhalb der Transaktion geschrieben und sofort weitergeleitet; bei einem Abbruch wäre die weitergeleitete Zeile ohne Gegenstück in der Datenbank geblieben | Einträge ersetzter Erteilungen erst nach dem Commit | keiner (der Abbruch lässt sich im Test nicht ohne Eingriff in den Kern auslösen); der bestehende Test des Ersetzens prüft weiter beide Einträge | offen (OP-7.N27-CI) |
| QA-AU0.2.0-004 | niedrig (vermutet) | Zwei Leerzeilen nach dem Lizenzkopf in `auditors_test.php`; phpcs meldet das vermutlich als Warnung | eine Leerzeile entfernt | phpcs in der CI | offen (OP-7.N27-CI) |

Vom Review bestätigt, ohne Befund: Der Zugriff endet in derselben Anfrage auf Seite und Web Service (der Kern lädt die Rechte der Person nach `role_unassign()` neu); `upgrade.php` und `install.xml` stimmen überein; keine Regression in den Tests von 0.1.0 gefunden. Das Review hat nichts ausgeführt.

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, XML-Prüfung, Abgleich der Sprachschlüssel. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): ein unabhängiges Review am Quelltext, ohne Ausführung. Vier Befunde (1 mittel, 3 niedrig), alle repariert, einer mit Regressionstest. Ausgeführt nach der Reparatur: `php -l`. Kein Nachtest: PHPUnit und Behat sind weiterhin nicht gelaufen.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 27, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf (OP-7.N27-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N27-01).

### Nicht getestet

- alle neuen und alle bestehenden PHPUnit-Tests und Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- der Upgrade-Schritt von 0.1.0 und der Abgleich des Schemas mit `install.xml`
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- der verweigerte Zugriff nach Ablauf im Browser
- die geplante Aufgabe auf einer Site mit Cron
- die Seiten mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Zweig 5.2

### Offene Punkte

- OP-7.N27-CI: CI-Lauf für `local_ltqaudit` 0.2.0.
- OP-7.N27-01: zwei unabhängige Reviews.
- OP-7.N27-02: fachliche Entscheidungen.
- OP-7.N27-03: Nachweise von Hand.

## Nachtrag 2026-12-24: Berichtsquellen der Audit-Zentrale (US-E28-008)

Quelle: Review zum Pull Request 67. PHPUnit, Behat und CI sind nicht gelaufen; ausgeführt ist nur die Syntaxprüfung.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-AU0.2.0-005 | niedrig | Ein Klassenname mit mehr als 100 Zeichen fiel im Protokolleintrag unter `report` weg | Name wird gekürzt (Anfang und Ende bleiben) | `sources_test::test_long_class_name_is_recorded` | offen |
| QA-AU0.2.0-006 | niedrig | Ein Download durch eine Prüferin oder einen Prüfer stand nur als Ansicht im Protokoll | eigener Eintrag `source_downloaded` | `sources_test::test_auditor_download_is_recorded` | offen |
