# QA-Bericht local_ltqreports 0.1.0

- Release: `local_ltqreports` 0.1.0 (Version 2026122305, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 28 (Must, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqreports` (Berichtsvorlagen im Report Builder, US-E10-001), CI-Workflow (sechs neue Einträge), Phase 7, Register offener Punkte
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1 und 2), ein unabhängiges Review am Quelltext (Runde 2). Zweites Review, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Befunde aus dem Review in Runde 2: 1 mittel, 4 niedrig, alle bearbeitet, Nachtest steht aus (Abschnitt 4). Offen nach der Reparatur: kritisch 0, hoch 0, mittel 0, niedrig 0. Diese Zahlen sagen wenig über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, das Einlesen der Vorlagen als JSON und von `install.xml` als XML, der Abgleich der Sprachschlüssel und actionlint für den Workflow. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N28-CI, OP-7.N28-01).

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- alle in den Vorlagen benutzten Kennungen von Spalten, Bedingungen und Filtern der Datenquellen `participants` und `users` und ihrer Entitäten (`course`, `course_category`, `user`, `enrol`, `enrolment`, `completion`, `access`); die Namen der Entitäten sind in beiden Zweigen gleich
- die Operatoren der Filter: `date::DATE_BEFORE` (9), `DATE_LAST` (4), `DATE_EMPTY` (2), `DATE_UNIT_DAY` (1), `select::EQUAL_TO` (1), `boolean_select::NOT_CHECKED` (2); der Filter `user:lastaccess` ist nicht auf einzelne Operatoren beschränkt, `enrolment:timecreated` und `access:timeaccess` erlauben die benutzten
- die Aggregationen `count` (jeder Spaltentyp) und `percent` (nur Ja/Nein-Spalten; `completion:completed` ist eine)
- `helpers\report::create_report()`, `add_report_column()`, `add_report_condition()`, `add_report_filter()`, `toggle_report_column_sorting()`, `delete_report()`, `base::set_condition_values()`, `permission::can_create_report()` und `require_can_create_report()`
- der Hook `before_http_headers` (wird am Anfang von `core_renderer::header()` ausgelöst) und `moodle_page::add_header_action()`
- `admin_externalpage_setup()` findet auch versteckte Seiten; das Ereignis `report_deleted` wird nach dem Löschen ausgelöst
- die Testbasisklasse `core_reportbuilder\tests\core_reportbuilder_testcase`

Annahmen, die weder gelesen noch ausgeführt sind:

- Der Zweig MOODLE_502_STABLE insgesamt.
- Der Seitenkopf der Administrationsseiten zeigt Kopfaktionen in Boost und in `theme_ltq` an.
- Die Editorseite des Report Builders zeigt den Namen des Berichts ohne JavaScript (Behat-Szenario ohne `@javascript`).
- Die Liste der eigenen Berichte ist ohne JavaScript im HTML enthalten.
- Das Format der Prozentwerte (der Test prüft nur den Anfang „50“ und „100“).
- Die Zählung über `user:username` funktioniert auf beiden Datenbanken wie im Editor des Kerns.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `creator_test` (18 Testmethoden, eine davon mit 5 Datensätzen), `lifecycle_test` (4 Testmethoden) | nicht gelaufen | keine | keine Testumgebung, OP-7.N28-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB; jede Vorlage wird gegen die Datenbank ausgeführt | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat `templates.feature` (3 Szenarien ohne JavaScript), `accessibility.feature` (2 Szenarien mit axe) | nicht gelaufen | keine | OP-7.N28-CI |
| Performance | kein Leistungstest. Die Berichte laufen im Report Builder des Kerns; die aggregierten Vorlagen gruppieren über alle Einschreibungen der Website. Der Hook im Seitenkopf vergleicht auf jeder Seite nur die Adresse | nicht gelaufen | keine | OP-7.N28-03 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N28-01 |
| Statisch | `php -l` für alle 18 PHP-Dateien; acht Vorlagen als JSON lesbar; `install.xml` als XML lesbar; Sprachschlüssel Englisch und Deutsch gleich und sortiert (36); alle Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien; actionlint für `.github/workflows/moodle-ci.yml` | grün | 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Erstellen verlangt den eingeschalteten Feature-Schlüssel und `permission::require_can_create_report()` des Kerns, dazu POST mit `sesskey`. Der Schlüssel der Vorlage wird nur gegen die Dateien des Plugins aufgelöst, nie als Pfad benutzt.
- Die Vorlagen sind Dateien im Code, keine Eingabe von Nutzenden. Texte kommen aus Sprachdateien und werden in der Vorlage maskiert ausgegeben.
- Das Plugin führt kein eigenes SQL auf Nutzerdaten aus; die Berichte laufen im Report Builder mit dessen Rechteprüfung und Zielgruppen.
- Offene Grenze: Die Berichte zeigen einzelne Personen. Die Mindestgruppengröße (US-E10-004) fehlt; wer einen Bericht sieht, entscheidet die Zielgruppe (OP-7.N28-02).
- Die Tabelle `local_ltqreports_origin` enthält keinen Personenbezug (`null_provider`).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus dem unabhängigen Review am Quelltext (Runde 2, ohne Ausführung). Es ist weiterhin kein Test gelaufen.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-RP0.1.0-001 | mittel | Der Abschlussanteil des Kerns (`completion:completed`, Prozent) rechnet nur über Teilnehmende mit Abschlussdatensatz. 10 Einschreibungen, davon 2 mit Datensatz und beide abgeschlossen, ergaben „10 Einschreibungen, 100 %“; die Beschreibung versprach den Anteil aller Teilnehmenden | Beide Vorlagen zeigen zusätzlich die Zahl der Abschlüsse (`completion:timecompleted`, Anzahl); Überschrift und Beschreibung des Anteils nennen die Bezugsgröße; README. Ein Anteil über alle Einschreibungen ist mit Spalten des Kerns nicht möglich und bleibt offen (OP-7.N28-02) | `test_participant_without_completion_record` (hätte vorher an der Spaltenliste und an den Zahlen scheitern müssen) | nicht gelaufen |
| QA-RP0.1.0-002 | niedrig | Scheitert das Aufräumen nach einer fehlerhaften Vorlage, ging der erste Fehler verloren. Die Ereignisse `report_created` und `report_deleted` eines nie gesehenen Berichts bleiben im Log (nicht repariert, bräuchte eine Vorprüfung aller Bezeichner) | Aufräumen in eigenem `try`; es wird immer `error_templatebroken` mit der ersten Meldung geworfen | keiner (Fehlerfall des Kerns nicht herstellbar) | nicht gelaufen |
| QA-RP0.1.0-003 | niedrig | Die Prüfung der Aggregation veränderte die gemeinsame Spalteninstanz der Berichtsquelle und kannte gesperrte Aggregationen nicht | Prüfung auf einer Kopie und gegen `get_disabled_aggregation()` | keiner; die bestehenden Datensätze „aggregation that does not fit“ und „unknown aggregation“ decken den Weg ab | nicht gelaufen |
| QA-RP0.1.0-004 | niedrig | Ungültiger Sitzungsschlüssel wurde stillschweigend übergangen; die erreichte Höchstzahl an Berichten zeigte sich erst nach dem Klick | `require_sesskey()`; Hinweis auf der Seite | keiner | nicht gelaufen |
| QA-RP0.1.0-005 | niedrig | Überschriften und Berichtsname werden in der Sprache der erstellenden Person gespeichert, ohne dass die Doku es sagte | README | entfällt | entfällt |

Verdacht aus dem Review, nicht belegt und nicht geändert: der Behat-Schritt `I should not see "Report templates"` bei ausgeschaltetem Feature könnte an verstecktem Navigationstext scheitern (im CI-Lauf zu beobachten, OP-7.N28-CI); „Einschreibungen“ zählt Einschreibungen statt Personen (jetzt im README).
## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, JSON- und XML-Prüfung, Abgleich der Sprachschlüssel, actionlint, Abgleich der genannten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): unabhängiges Review am Quelltext des Plugins und des Kerns (5.1 und 5.3, 5.2 ungelesen), ohne Ausführung: 1 Befund mittel, 4 niedrig, alle bearbeitet (Abschnitt 4). Ausgeführt nach der Reparatur: `php -l`, JSON-Prüfung, Abgleich der Sprachschlüssel. Nachtest durch PHPUnit und Behat steht aus (OP-7.N28-CI).

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 28, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf (OP-7.N28-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N28-01).

### Nicht getestet

- alle PHPUnit-Tests und Behat-Szenarien, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- jede Vorlage im Editor des Report Builders von Hand, Export eines Berichts
- der Knopf im Seitenkopf mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Laufzeit der aggregierten Berichte auf einer Site mit vielen Einschreibungen
- Zweig 5.2
- US-E10-004, -005 und -006 sind nicht umgesetzt und damit nicht geprüft

### Offene Punkte

- OP-7.N28-CI: CI-Lauf für `local_ltqreports` 0.1.0.
- OP-7.N28-01: zwei unabhängige Reviews.
- OP-7.N28-02: fachliche Entscheidungen.
- OP-7.N28-03: Nachweise von Hand.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Hoch, behoben:** Ein Test erwartete Vorlagenversion 1, zwei Vorlagen haben 2.
- **Niedrig, behoben:** An der Grenze für eigene Berichte blieben die Knöpfe stehen. Beides nicht nachgetestet.
