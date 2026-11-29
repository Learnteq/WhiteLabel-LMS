# Phase 5: Qualitätssicherung, Teststrategie und CI

Stand: 2026-11-14 · Verantwortlich: QA-Engineering · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument legt fest, wie [PRODUKTNAME] getestet wird: Teststufen, die CI-Matrix über Moodle, PHP und Datenbanken, Qualitätstore je Pull Request und je Release, die Definition of Done als prüfbare Checkliste, die Nutzung der Referenzseiten, Testdaten, Lasttests für Prüfungen und die Kompatibilitätsmatrix des Produkts. Zugehörige Entscheidung: [ADR-0023](../adr/0023-test-und-ci-strategie.md) (Test- und CI-Strategie). Verbindliche Grundlagen: [ADR-0009](../adr/0009-betrieb-vor-oberflaeche.md) (Betrieb ist MVP-Kern), [ADR-0010](../adr/0010-plugin-kuration.md) (Plugin-Kuration), [ADR-0012](../adr/0012-versionsstrategie.md) (Versionsstrategie), [Gesamtarchitektur](01-gesamtarchitektur.md), [Theme und Builder](02-theme-und-builder.md), [KI-Erweiterungspunkte](03-ki-erweiterungspunkte.md), [SaaS und Betrieb](04-saas-und-betrieb.md), [Kernseiten und Referenzseiten](../qa/referenzseiten.md).

## 0 Lesart

- **[F] Fakt:** im Quelltext belegt. Moodle-Kern zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“, das Prüfwerkzeug als „github.com/moodlehq/moodle-plugin-ci, Tag X, Pfad Y“ (Abruf 2026-11-14). Pfade ab 5.1 beginnen im Kern mit `public/`.
- **[A] Annahme:** nicht im Quelltext belegt. Alle Annahmen stehen gesammelt in Abschnitt 18 mit Prüfzeitpunkt.
- **[E] Empfehlung:** Entscheidung oder Vorschlag des QA-Engineerings.
- Stories per ID, Anforderungen per `R-xx-nn`, Kernseiten per `KS-nn`, Testdatensätze aus der Referenzseiten-Datei per `TD-nn`. Zusätzliche Datensätze dieses Dokuments heißen `DS-nn`, damit die Nummerierung der Referenzseiten-Datei unberührt bleibt.
- Aufwände sind Schätzungen in Personentagen (PT) mit Spanne, ohne QA-Zuschlag und ohne Design, wie in Phase 2.
- In Stories steht „Merge Request“. Die Plattform Forgejo (ADR-0019) nennt dasselbe „Pull Request“. Beide Begriffe meinen hier dasselbe.

## 1 Zusammenfassung

1. **PHP-Spanne je Zweig belegt.** Untergrenze aus `environment.xml`: 8.2 für 5.0 und 5.1, 8.3 für 5.2 und 5.3 [F]. Eine Obergrenze steht weder in `environment.xml` noch in `composer.json` noch in `setuplib.php` [F]. Die Kern-CI testet auf allen Zweigen 5.0 bis 5.3 und main mit PHP 8.4 als „highest PHP supported version“ [F]. Daraus folgt: 5.0 und 5.1 mit PHP 8.2, 8.3, 8.4; 5.2 und 5.3 mit PHP 8.3, 8.4. PHP 8.5 ist für keinen Zweig belegt und läuft nur als Frühwarnung.
2. **Matrix in drei Ringen** (ADR-0023). Ring 1 je Pull Request: 4 Zweige x kleinste und größte PHP-Version x 3 Datenbankfamilien = **24 blockierende Jobs** plus 1 Job Grundprüfungen. Ring 2 nächtlich: die übrigen 6 PHP-Kombinationen, 6 Datenbankversions-Varianten, 2 Läufe auf main und 1 Lauf PHP 8.5 = **15 zusätzliche Jobs**, nicht blockierend für Pull Requests, aber Voraussetzung jeder Release-Freigabe. Ring 3 je Release: Upgrade-Pfade, Kernseiten, Last, DAST, manuelle Prüfungen.
3. **Upgrade-Tests über alle Paare** innerhalb 5.0 bis 5.3 (6 Hauptpfade, 4 Patchpfade) auf allen 3 Datenbankfamilien, also **30 Upgrade-Läufe je Release**. Die drei Pfade ab 5.0 prüfen zusätzlich den Wechsel auf `public/` mit den offiziellen Images (US-E29-007/AK4).
4. **Doppel-Lauf ohne und mit KI-Paket:** Jeder Pull Request der Suite ist Lauf A (ohne KI-Paket). Lauf B (installiert, aktiv, deinstalliert) läuft ab R2 nächtlich und je Release über die 24 Kombinationen von Ring 1 (US-E29-008).
5. **Barrierefreiheit und Darstellung automatisiert auf den Kernseiten:** Behat mit dem axe-Schritt des Kerns (axe-core 4.13.0 in 5.3, 4.10.2 in 5.0 [F]), Visual Regression mit Playwright, Lighthouse CI. Alle Werkzeuge lesen die Seiten nur aus [referenzseiten.md](../qa/referenzseiten.md).
6. **Lasttest Prüfungen mit k6:** 1.000 gleichzeitige Testteilnahmen, 95. Perzentil unter 1,5 s, 0 verlorene Antworten; Lauf je Release auf der Referenzinstanz.
7. **Neue Aufwände:** 56 PT (Spanne 39 bis 85) im MVP und 3 PT (2 bis 5) in R2 für Bausteine, die weder im Phase-2-Backlog noch in den anderen Phase-5-Dokumenten geschätzt sind (Abschnitt 17). Dazu kommen je Hauptrelease 29 bis 49 PT manuelle Prüfungen, die im QA-Zuschlag von ca. 30 % aufgehen sollen.

## 2 Faktenbasis: unterstützte PHP- und Datenbankversionen

### 2.1 Belege

| Prüfung | Ergebnis | Beleg |
|---|---|---|
| PHP-Untergrenze | 5.0: 8.2.0, 5.1: 8.2.0, 5.2: 8.3.0, 5.3: 8.3.0 (`<PHP version="..." level="required">`) [F] | github.com/moodle/moodle, Zweig main, Pfad public/admin/environment.xml (Abschnitte `<MOODLE version="5.0">` bis `"5.3"`); identische Einträge in Zweig MOODLE_500_STABLE, Pfad admin/environment.xml |
| Eintrag für 6.0 | fehlt in main; main nutzt den Abschnitt 5.3 [F] | github.com/moodle/moodle, Zweig main, Pfad public/admin/environment.xml |
| PHP-Obergrenze im Installer | keine; `environment.xml` kennt nur `level="required"` als Untergrenze [F] | ebenda |
| PHP-Obergrenze in Composer | keine; `"php": ">=8.2.0"` (5.0, 5.1), `">=8.3.0"` (5.2, 5.3, main), kein `config.platform` [F] | github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis main, Pfad composer.json |
| PHP-Weichen in `setuplib.php` | nur eine Korrektur für PHP-FPM unter 8.1.18 bzw. 8.2.5, keine Obergrenze [F] | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/setuplib.php; Zweig MOODLE_500_STABLE, Pfad lib/setuplib.php |
| Sprachstand der Codeprüfung | `testVersion` 8.2- (5.0), 8.3- (5.3, main) [F] | github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad phpcs.xml.dist |
| Höchste getestete PHP-Version | 8.4 auf allen Zweigen; Kommentar: „MySQL builds always run with the lowest PHP supported version. PostgreSQL builds always run with the highest PHP supported version.“ [F] | github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis main, Pfad .github/workflows/push.yml |
| PHP 8.4 für 5.0 | Changelog des Prüfwerkzeugs: „Allow to run with PHP 8.4 (supported in Moodle 5.0)“ [F] | github.com/moodlehq/moodle-plugin-ci, Tag 4.5.11, Pfad docs/CHANGELOG.md (Version 4.5.7) |
| Datenbank-Untergrenzen | PostgreSQL 14 / 15 / 16 / 17, MariaDB 10.11.0 / 10.11.0 / 10.11.0 / 11.4.0, MySQL 8.4 durchgehend (5.0 / 5.1 / 5.2 / 5.3) [F] | public/admin/environment.xml, Zweig main; [Versionsfakten](data/moodle-versionsfakten.md) |
| Weitere Datenbanken laut Kern | `mssql` und `auroramysql` stehen in `environment.xml` [F]; sie sind nicht Teil von R-VK-04 und werden nicht getestet [E] | ebenda |
| Upgrade-Voraussetzung | 5.0 und 5.1: `requires="4.2.3"`; 5.2 und 5.3: `requires="4.4"` [F]. Damit ist jedes Paar innerhalb 5.0 bis 5.3 ein direkt zulässiger Upgrade-Pfad. | ebenda |
| Datenbank in der Kern-CI | PostgreSQL in der Mindestversion des Zweigs (14, 15, 16, 17), MySQL 8.4 [F] | .github/workflows/push.yml, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE |
| Prüfwerkzeug und neue Zweige | moodle-plugin-ci unterstützt die `public/`-Struktur ab 4.5.8 (MDL-83424) und empfiehlt PostgreSQL 15/16/17 und MariaDB 11 für 5.1/5.2/5.3 [F] | github.com/moodlehq/moodle-plugin-ci, Tag 4.5.11, Pfad docs/CHANGELOG.md |
| Patchstände am Stichtag | 5.0.12, 5.1.9, 5.2.5, 5.3.1, main 6.0dev [F] | github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis main, Pfad version.php bzw. public/version.php |

### 2.2 Abgeleitete Spannen

| Zweig | PHP (Untergrenze [F], Obergrenze aus Kern-CI [F]) | PHP-Anzahl | PostgreSQL | MariaDB | MySQL |
|---|---|---|---|---|---|
| 5.0 | 8.2, 8.3, 8.4 | 3 | ab 14 | ab 10.11 | 8.4 |
| 5.1 | 8.2, 8.3, 8.4 | 3 | ab 15 | ab 10.11 | 8.4 |
| 5.2 | 8.3, 8.4 | 2 | ab 16 | ab 10.11 | 8.4 |
| 5.3 | 8.3, 8.4 | 2 | ab 17 | ab 11.4 | 8.4 |
| main (6.0dev) | 8.3, 8.4 | 2 | ab 17 | ab 11.4 | 8.4 |

Vollständiges Kreuzprodukt für 5.0 bis 5.3: (3 + 3 + 2 + 2) PHP-Versionen x 3 Datenbankfamilien = **30 Kombinationen**. US-E29-006 fordert „alle jeweils unterstützten PHP-Versionen“; alle 30 laufen mindestens nächtlich.

Obergrenzen bei Datenbanken: `environment.xml` nennt nur Mindestversionen [F]. Der Betrieb fährt einheitlich PostgreSQL 17 ([SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 2). Dass 5.0 bis 5.2 mit PostgreSQL 17 und mit MariaDB 11.4 fehlerfrei laufen, ist nicht im Kern belegt, weil die Kern-CI dort nur die Mindestversion fährt [A-Q01]. Genau deshalb testet Ring 1 PostgreSQL 17 auf allen Zweigen, und Ring 2 prüft zusätzlich die Mindestversionen.

### 2.3 Weitere Fakten für die Testwerkzeuge

| Thema | Fakt | Beleg |
|---|---|---|
| axe im Behat des Kerns | Schritt `the page should meet accessibility standards`, Standard-Tags `wcag2a`, `wcag21a`, `wcag22a`, `wcag2aa`, `wcag21aa`, `wcag22aa`, `section508`, `cat.aria` u. a. [F] | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/tests/behat/behat_accessibility.php; gleiche Tags in Zweig MOODLE_500_STABLE, Pfad lib/tests/behat/behat_accessibility.php |
| axe-Version | 4.10.2 in 5.0, 4.13.0 in 5.3, Lizenz MPL-2.0 [F] | lib/thirdpartylibs.xml (5.0), public/lib/thirdpartylibs.xml (5.3) |
| axe-Schalter | axe ist im Behat-Lauf standardmäßig aktiv, Abschaltung nur mit `--no-axe` [F] | public/admin/tool/behat/cli/init.php und util_single_run.php, Zweig MOODLE_503_STABLE |
| Farbmodus im Behat | Option `--colourmode` (z. B. `dark`) nur in 5.3, nicht in 5.0 bis 5.2 [F] | public/admin/tool/behat/cli/init.php, Zweige MOODLE_501_STABLE bis MOODLE_503_STABLE; admin/tool/behat/cli/init.php, Zweig MOODLE_500_STABLE |
| Nutzerpräferenzen im Behat-Generator | Entität `user preferences` ab 5.0 [F] | lib/behat/classes/behat_core_generator.php, Zweig MOODLE_500_STABLE |
| Testdaten aus Szenariodateien | `admin/tool/generator/cli/runtestscenario.php` führt Feature-Dateien mit `core_data_generator`-Schritten gegen eine Instanz aus, ab 5.0 [F] | Zweig MOODLE_500_STABLE, Pfad admin/tool/generator/cli/runtestscenario.php; Zweig MOODLE_503_STABLE, Pfad public/admin/tool/generator/cli/runtestscenario.php |
| Größenstufen des Site-Generators | `maketestsite.php --size` mit XS, S, M, L, XL, XXL [F] | public/admin/tool/generator/cli/maketestsite.php, Zweig MOODLE_503_STABLE |
| Testversuch im Quiz | Endpunkte `startattempt.php`, `processattempt.php`, `autosave.ajax.php`; Web-Service-Funktionen `mod_quiz_start_attempt`, `mod_quiz_save_attempt`, `mod_quiz_process_attempt` [F] | mod/quiz/ (5.0) bzw. public/mod/quiz/ (5.3), Datei db/services.php |
| Prüfwerkzeug | moodle-plugin-ci 4.5.11 (GPL-3.0) mit den Befehlen `phplint`, `phpmd`, `codechecker`, `phpdoc`, `validate`, `savepoints`, `mustache`, `grunt`, `phpunit` (u. a. `--coverage-pcov`, `--fail-on-warning`), `behat` (u. a. `--auto-rerun`, `--selenium`), `install` (u. a. `--extra-plugins`, `--db-type`) [F] | github.com/moodlehq/moodle-plugin-ci, Tag 4.5.11, Pfade src/Command/ und LICENSE |

## 3 CI-Matrix

### 3.1 Drei Ringe

```mermaid
flowchart LR
  subgraph R1["Ring 1: je Pull Request, blockierend"]
    m24["24 Jobs: 5.0 bis 5.3 x PHP min und max x PostgreSQL 17, MariaDB min, MySQL 8.4"]
    g1["1 Job Grundprüfungen: Lizenz, REUSE, statische Regeln, Doku"]
  end
  subgraph R2["Ring 2: nächtlich, blockiert die Release-Freigabe"]
    n6["6 Jobs: PHP 8.3 auf 5.0 und 5.1 x 3 Datenbanken"]
    n6b["6 Jobs: Datenbankversionen (PostgreSQL min, MariaDB 11.4)"]
    nmain["2 Jobs: main (6.0dev), nicht blockierend"]
    n85["1 Job: PHP 8.5 auf 5.3, nicht blockierend"]
  end
  subgraph R3["Ring 3: je Release-Kandidat"]
    up["30 Upgrade-Läufe"]
    ks["Kernseiten: axe, Lighthouse, VR, Requests, CSP"]
    kib["Lauf B mit KI-Paket (ab R2)"]
    last["Lasttest, DAST, manuelle Prüfungen"]
  end
  R1 --> R2 --> R3
```

### 3.2 Ring 1: Pflicht je Pull Request (24 + 1 Jobs)

Regel [E]: je Zweig die kleinste und die größte belegte PHP-Version (ADR-0012, Punkt 10), jede mit allen drei Datenbankfamilien. PostgreSQL läuft in Ring 1 in der Betriebsversion 17, MariaDB in der Mindestversion des Zweigs, MySQL in 8.4.

| Zweig | PHP | PostgreSQL 17 | MariaDB (min) | MySQL 8.4 | Jobs |
|---|---|---|---|---|---|
| 5.0 | 8.2 | x | x (10.11) | x | 3 |
| 5.0 | 8.4 | x | x (10.11) | x | 3 |
| 5.1 | 8.2 | x | x (10.11) | x | 3 |
| 5.1 | 8.4 | x | x (10.11) | x | 3 |
| 5.2 | 8.3 | x | x (10.11) | x | 3 |
| 5.2 | 8.4 | x | x (10.11) | x | 3 |
| 5.3 | 8.3 | x | x (11.4) | x | 3 |
| 5.3 | 8.4 | x | x (11.4) | x | 3 |
| **Summe** | | | | | **24** |

Jeder der 24 Jobs führt mit moodle-plugin-ci aus (US-E29-006/AK1): `phplint`, `codechecker` (Moodle-Standard), `phpdoc`, `validate`, `savepoints`, `mustache`, `grunt`, `phpunit`, `behat` (axe aktiv) und zusätzlich den Lebenszyklustest (Installation, Flag aus und an, Deinstallation, Neuinstallation; US-E29-010, US-E14-005). Die Gesamtdauer liegt unter 60 Minuten durch Parallelisierung (US-E29-006/AK4) [A-Q02].

Der **Grundprüfungsjob** läuft einmal je Pull Request, weil seine Prüfungen nicht von Zweig oder Datenbank abhängen:

- REUSE-Konformität (US-E29-001), Lizenz-Allowlist für Composer und npm (US-E29-003/AK1), Schwachstellenscan der Abhängigkeiten mit Block ab CVSS 7,0 (US-E19-005/AK1)
- statische Regeln aus ADR-0011 und ADR-0012: Namensschema `ltq`, kein Vergleich mit `$CFG->version`, `$CFG->release`, `$CFG->branch` außerhalb `\<komponente>\local\compat` (US-E12-010), keine Bootstrap-4-Klassen, keine Referenz auf `ltqai` oder `core_ai` in Theme und Suite (US-E29-008/AK2, Prüfung T1 aus [KI-Erweiterungspunkte](03-ki-erweiterungspunkte.md), Abschnitt 9), keine Überschreibung von Kern-Pfaden und keine als intern markierten Kern-APIs (US-E29-016/AK3)
- statischer Scan auf externe Hosts in Templates, SCSS und JavaScript (US-E19-007, R-DS-02) und auf Inline-Skripte im Eigencode (US-E19-002, R-SEC-02)
- Doku-Linter (Abschnitt 13), CHANGELOG-Eintrag vorhanden (US-E29-005)

### 3.3 Ring 2: nächtlich (15 zusätzliche Jobs)

| Gruppe | Kombinationen | Jobs | blockiert |
|---|---|---|---|
| Mittlere PHP-Version | 5.0 und 5.1 x PHP 8.3 x PostgreSQL 17, MariaDB min, MySQL 8.4 | 6 | Release |
| PostgreSQL-Mindestversion | 5.0 x PG 14, 5.1 x PG 15, 5.2 x PG 16, jeweils PHP 8.4 (5.3 hat 17 als Minimum, schon in Ring 1) | 3 | Release |
| MariaDB 11.4 auf älteren Zweigen | 5.0, 5.1, 5.2 x MariaDB 11.4, jeweils PHP 8.4 [A-Q01] | 3 | Release |
| main (6.0dev) | PHP 8.3 x MySQL 8.4 und PHP 8.4 x PostgreSQL 17, Muster der Kern-CI | 2 | nein (US-E29-012) |
| PHP 8.5 Frühwarnung | 5.3 x PHP 8.5 x PostgreSQL 17 [A-Q03] | 1 | nein |
| **Summe** | | **15** | |

Zusammen mit Ring 1 sind das **39 Jobs je Nacht** auf Ebene der Gesamtsuite (Abschnitt 4.2) und decken alle 30 unterstützten Kombinationen ab. Auf Ebene einzelner Komponenten läuft Ring 2 nur für Repositories mit Änderungen seit dem letzten grünen Nachtlauf [E], weil 30 Komponenten x 39 Jobs die Runner-Kapazität sprengen würden (Abschnitt 16.3).

Ein roter Nachtlauf in einer blockierenden Gruppe erzeugt automatisch ein Ticket im betroffenen Repository und sperrt die Release-Freigabe, bis der nächste Nachtlauf grün ist. Für main gilt US-E29-012: Ergebnisse und Deprecation-Warnungen im Dashboard, neue Deprecation erzeugt ein Ticket (R2).

### 3.4 Pflege der Matrix

- Die Matrix steht an genau einer Stelle als Datei `matrix.yml` im Repository `ltq-ci` [E]. Die Workflows aller Repositories binden sie ein.
- Ein wöchentlicher Job liest `environment.xml` und `.github/workflows/push.yml` der Kernzweige und meldet jede Abweichung zu `matrix.yml` als Ticket. So wird die Matrix bei jedem neuen Moodle-Release innerhalb von 14 Tagen aktualisiert (US-E29-006/AK2).
- Neuer Moodle-Zweig: zuerst Ring 2 (nicht blockierend), nach 14 Tagen grün in Ring 1. 6.0 kommt so in die Matrix und in `$plugin->supported` (ADR-0012, Punkt 1).
- Auslaufender Zweig: Entscheidung OP-5.MA-04. Bis dahin bleiben alle vier Zweige Pflicht.

## 4 Teststufen und Pipelines

### 4.1 Teststufen

| Stufe | Inhalt | Werkzeug | Ebene | Lauf |
|---|---|---|---|---|
| S1 Statische Analyse | Syntax, Moodle-Codestil, PHPDoc, Mustache, ESLint, Stylelint, Savepoints, Grunt-Build-Abgleich, Gherkin-Lint, Regeln aus 3.2 | moodle-plugin-ci, eigene Regeln in `ltq-ci` | Komponente | jeder Pull Request |
| S2 Unit- und Integrationstests | Dienste, Flag-Dienst, Privacy Provider (Export, Löschung), Web Services mit Capability-Prüfung, Hooks mit Fehlerkapselung, Kompatibilitätsschicht | PHPUnit | Komponente | jeder Pull Request, Ring 1 |
| S3 Vertragstests | neutrale Erweiterungspunkte gegen Signaturdateien (US-E28-011, US-E28-002), Template- und Renderer-Overrides gegen Kern-Templates | PHPUnit, eigener Vergleich | Komponente, Theme | jeder Pull Request |
| S4 Funktions- und Oberflächentests | Akzeptanzkriterien der Stories als Szenarien, je Plugin mindestens ein reines Tastatur-Szenario (US-E18-010/AK2), axe-Schritt auf jeder Plugin-Seite in Light und Dark (US-E18-010/AK3), Klickzahl der Kernaufgaben (US-E29-014, Hinweis) | Behat mit axe | Komponente | jeder Pull Request, Ring 1 |
| S5 Lebenszyklus | Installation, Flag aus und an ohne Datenverlust (US-E14-005/AK1), identisches Verhalten 5.0 und 5.3 (US-E14-004/AK3), Deinstallation ohne Reste, Neuinstallation (US-E29-010) | Skript in `ltq-ci`, PHPUnit, Behat | Komponente | jeder Pull Request |
| S6 Gesamtsuite | alle Komponenten und gepinnten Drittplugins zusammen, Installationsreihenfolge, Deinstallation in Reihenfolge, Vergleich mit frischem Standard-Moodle ([Gesamtarchitektur](01-gesamtarchitektur.md), Abschnitt 8), Clean-Core-Vergleich gegen den offiziellen Tag (US-E29-016/AK1), Lauf A | moodle-plugin-ci mit `--extra-plugins`, eigene Skripte | Distribution | nächtlich, Release |
| S7 Upgrade | Plugin-Version n-1 nach n, alle Moodle-Paare, `public/`-Wechsel (Abschnitt 6) | eigene Pipeline, Images | Distribution | nächtlich (Teilmenge), Release |
| S8 Kernseiten | axe, Lighthouse, Tastatur, Zoom und Reflow, Visual Regression, Headless-Request-Test, CSP-Prüfung, kein KI-Bedienelement (Abschnitt 8) | Behat, Playwright, Lighthouse CI | Distribution | nächtlich, Release |
| S9 KI-Trennung | Lauf A (immer), Lauf B Teil 1 bis 3 (ab R2), Prüfungen T1 bis T12 (Abschnitt 7) | wie S4 bis S6 | Distribution | Lauf A immer, Lauf B nächtlich und Release |
| S10 Last und Kapazität | Prüfungsszenario, Bestellspitze, Skalierungsverhalten (Abschnitt 11) | k6 | Referenzinstanz | Release, vierteljährlich Produktion |
| S11 Sicherheit | SAST, Abhängigkeits- und Image-Scan, DAST, Security-Review (Abschnitt 12) | Psalm-Taint, Trivy bzw. Grype, OWASP ZAP | alle | Pull Request, wöchentlich, Release |
| S12 Manuell | BITV-Prüfschritte, Screenreader-Kernaufgaben, SUS und Task-Success je Persona, explorative Tests | Protokollvorlagen in `docs/qa/` | Release-Kandidat | je Release |
| S13 Betrieb | Smoke-Tests je Welle, Restore- und Exit-Test, tägliche Integritätsprüfung | Wellen-Controller, Betriebsjobs ([SaaS und Betrieb](04-saas-und-betrieb.md)) | Produktion | laufend |

```mermaid
flowchart TB
  s12["S12 Manuell: BITV, Screenreader, SUS"]
  s10["S10 Last, S11 DAST"]
  s7["S7 Upgrade, S8 Kernseiten, S9 KI-Trennung"]
  s6["S6 Gesamtsuite"]
  s4["S4 Behat mit axe, S5 Lebenszyklus"]
  s2["S2 PHPUnit, S3 Vertragstests"]
  s1["S1 Statische Analyse"]
  s12 --- s10 --- s7 --- s6 --- s4 --- s2 --- s1
```

Lesart: unten viele schnelle Prüfungen je Pull Request, oben wenige teure je Release. Ein Fehler wird auf der niedrigsten Stufe abgesichert, auf der er reproduzierbar ist [E].

### 4.2 Pipelines

```mermaid
flowchart LR
  subgraph K["Komponenten-Pipeline (je Repository)"]
    k1[Grundprüfungen] --> k2[Ring 1: 24 Jobs S1 bis S5]
  end
  subgraph D["Distributions-Pipeline (ltq-distribution)"]
    d1[Versionen pinnen: Komponenten, Drittplugins, Kern-Tags] --> d2[S6 Gesamtsuite: 39 Kombinationen nächtlich]
    d2 --> d3[S7 Upgrade]
    d2 --> d4[S8 Kernseiten je Zweig]
    d2 --> d5[S9 Lauf B ab R2]
  end
  subgraph R["Release-Pipeline"]
    r1[Release-Kandidat taggen] --> r2[Images je Zweig, Golden-Datenbank, SBOM]
    r2 --> r3[S10 Last, S11 DAST auf Staging]
    r3 --> r4[S12 manuelle Protokolle]
    r4 --> r5{Release-Tor}
    r5 -->|grün| r6[Signieren, veröffentlichen, Welle starten]
  end
  K -->|Tag der Komponente| D -->|grüner Nachtlauf| R
```

- **Komponenten-Pipeline:** je Repository (Theme, jedes Plugin, KI-Paket), Ring 1. Blockiert den Pull Request.
- **Distributions-Pipeline** [E]: ein Repository `ltq-distribution` pinnt Komponenten, gebündelte Drittplugins (mit Mindestversionen nach US-E29-017/AK2) und Kern-Tags. Ein Pull Request dort (etwa eine neue Komponentenversion) löst S6 auf den 24 Kombinationen von Ring 1 aus; nächtlich laufen alle 39.
- **Release-Pipeline:** baut Images je Zweig mit `public/`-Weiche, Golden-Datenbank und SBOM (ADR-0020, [SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 15.1) und wertet das Release-Tor aus (Abschnitt 5.2).

## 5 Qualitätstore

### 5.1 Je Pull Request (blockierend)

| Tor | Bedingung | Stories, Anforderungen |
|---|---|---|
| Q-PR-01 Matrix | alle 24 Jobs von Ring 1 grün; kein übersprungener oder als riskant markierter PHPUnit-Test (`--fail-on-skipped`, `--fail-on-risky` nur für Theme und Suite [E]) | US-E29-006/AK3, R-VK-04 |
| Q-PR-02 Statik | Grundprüfungsjob grün (Codestil 0 Fehler, 0 Warnungen in geänderten Dateien) | US-E12-010, US-E29-016/AK3 |
| Q-PR-03 Lebenszyklus | Deinstallation ohne Reste und Neuinstallation grün, Flag aus und an mit identischer Prüfsumme | US-E29-010, US-E14-005/AK1, R-CC-02, R-CC-03 |
| Q-PR-04 Barrierefreiheit | 0 axe-Verstöße serious und critical auf jeder neuen oder geänderten Plugin-Seite in Light und Dark, Tastatur-Szenario vorhanden | US-E18-010/AK1 bis AK3 |
| Q-PR-05 Lizenz | REUSE konform, keine Abhängigkeit außerhalb der Allowlist ohne dokumentierte Ausnahme | US-E29-001, US-E29-003/AK1, AK2, R-OS-05 |
| Q-PR-06 Schwachstellen | kein Befund ab CVSS 7,0 in Abhängigkeiten | US-E19-005/AK1, R-SEC-03 |
| Q-PR-07 KI-Trennung | Prüfung T1 grün (keine Referenz auf `ltqai` oder `core_ai`); der Pull Request läuft ohne KI-Paket (Lauf A) | US-E29-008/AK2, R-KI-03, ADR-0004 |
| Q-PR-08 Abdeckung | Zeilenabdeckung von `classes/` sinkt nicht; neuer Code mindestens 80 % [E] | R-DOD-01 |
| Q-PR-09 Review | mindestens eine Freigabe durch eine Person, die nicht Autor ist; bei Authentifizierung, Rechteprüfung, Datei-Upload oder Web Services zusätzlich die benannte Security-Reviewerin per Branch-Regel | US-E19-013/AK3, R-SEC-01 |
| Q-PR-10 Doku | Doku-Linter grün, CHANGELOG-Eintrag, betroffene Admin-, Lehrenden- oder Entwicklerdoku geändert | US-E29-005, US-E29-015, R-DOD-05 |
| Q-PR-11 Budgets (Theme und Plugins mit CSS oder JS) | Budgets aus [Theme und Builder](02-theme-und-builder.md), Abschnitt 8, eingehalten | US-E12-009, R-PERF-03 |

Instabile Tests: Ein Behat-Szenario darf mit `--auto-rerun=1` einmal wiederholt werden [F: Option vorhanden]. Wer nur im zweiten Versuch grün ist, wird automatisch als „instabil“ erfasst. Instabile Szenarien kommen in eine Quarantäne-Liste mit Ticket und Frist von 10 Arbeitstagen; in Quarantäne laufen sie weiter, blockieren aber nicht. Szenarien zu Prüfungen (Quiz), Rechteprüfung und Datenschutz dürfen nie in Quarantäne [E].

### 5.2 Je Release (blockierend für die Freigabe)

Voraussetzung jeder Produktionsfreigabe ist zusätzlich das Tor **Q-REL-00 „Fünf Testarten“** nach [ADR-0027](../adr/0027-pflicht-testtor-vor-produktion.md): Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests für alle Komponenten einschließlich SaaS-Schicht und Apps; keine Art darf entfallen.

| Tor | Bedingung | Stories, Anforderungen |
|---|---|---|
| Q-REL-01 Matrix | letzte drei Nachtläufe der Gesamtsuite in allen blockierenden Gruppen von Ring 1 und Ring 2 grün (39 Kombinationen, davon 36 blockierend) | US-E29-006, R-DOD-01 |
| Q-REL-02 Upgrade | alle 30 Upgrade-Läufe grün, jeder unter 10 Minuten, `public/`-Prüfungen grün | US-E29-007/AK1 bis AK4, US-E23-004/AK3 |
| Q-REL-03 Kernseiten | alle Prüfungen der Tabelle „Verwendung in Tests“ aus [referenzseiten.md](../qa/referenzseiten.md) grün, auf allen vier Zweigen | US-E18-001, US-E12-009, US-E19-007, US-E19-002, US-E19-014/AK3 |
| Q-REL-04 KI-Trennung | Lauf A grün; ab R2 zusätzlich Lauf B Teil 1 bis 3 grün über die 24 Kombinationen | US-E29-008/AK1, AK3, R-KI-12 |
| Q-REL-05 Last | Prüfungsszenario: 95. Perzentil unter 1,5 s, Fehlerrate unter 0,1 %, 0 verlorene Antworten; Herunterskalieren nach 15 Minuten | US-E23-010/AK1, AK2, US-E23-014/AK1 |
| Q-REL-06 Sicherheit | Security-Review-Protokoll vorhanden, 0 offene Befunde hoch oder kritisch, DAST auf Staging ohne High ohne Risikoakzeptanz, Abgleich der Advisories gebündelter Plugins | US-E19-013/AK1, AK2, US-E19-005/AK3, US-E29-017/AK4 |
| Q-REL-07 Lieferkette | SBOM je Artefakt (CycloneDX oder SPDX), THIRD-PARTY-NOTICES erzeugt, Distributionsprüfung der Drittplugins grün, Mindestversionen eingehalten, Clean-Core-Vergleich grün; ab R2 Signatur und reproduzierbarer Build | US-E29-002, US-E29-003/AK3, AK4, US-E29-017/AK2, US-E29-016/AK1, US-E29-011 |
| Q-REL-08 Barrierefreiheit manuell | BITV-Prüfprotokoll je neuer oder geänderter Plugin-Seite, Screenreader-Kernaufgaben protokolliert | US-E18-010/AK4, US-E18-003, R-A11Y-01 |
| Q-REL-09 Usability | SUS je Persona mit Must-Stories im Release mindestens 80, Task-Success mindestens 80 %, höchstens 3 Klicks bei Kernaufgaben, Ergebnisse anonymisiert in `docs/` | US-E29-014/AK1 bis AK4, R-UX-03 |
| Q-REL-10 Doku und Changelog | Changelog nach Keep a Changelog, Migrationsschritte bei Major, Doku für Admins, Lehrende, Entwickler aktuell, Doku-Linter grün | US-E29-005, US-E29-015 |
| Q-REL-11 Exit und Restore | Exit-Test und Restore-Test des Release grün | US-E20-005, US-E23-003 |

Das Release-Tor wertet die Pipeline maschinell aus und legt einen Freigabebericht mit allen Protokollen am Release-Tag ab; die Auditorin ruft ihn ab (US-E19-013/AK4) [E]. Ausnahmen gibt es nur für Q-REL-09 mit dokumentierter Ausnahme des Auftraggebers (US-E29-014/AK1).

Kritisches Sicherheitsupdate (US-E23-004/AK4): Q-REL-01 verkürzt auf einen grünen Lauf der 24 Kombinationen von Ring 1, Q-REL-02 auf die Patchpfade, Q-REL-05 auf einen Lasttest von 15 Minuten mit denselben Schwellen (ADR-0027); Q-REL-08 und Q-REL-09 entfallen, wenn sich keine Oberfläche ändert. Q-REL-00 gilt immer. Q-REL-06 und Q-REL-07 gelten immer [E].

## 6 Upgrade-Tests

### 6.1 Pfade

| Nr. | Quelle | Ziel | Art | Besonderheit |
|---|---|---|---|---|
| U1 | 5.0 (vorletzter Patchstand) | 5.0 (letzter Patchstand) | Patch | |
| U2 | 5.1 vorletzter | 5.1 letzter | Patch | |
| U3 | 5.2 vorletzter | 5.2 letzter | Patch | |
| U4 | 5.3 vorletzter | 5.3 letzter | Patch | |
| U5 | 5.0 | 5.1 | Haupt | `public/`-Wechsel (AK4) |
| U6 | 5.0 | 5.2 | Haupt | `public/`-Wechsel, PHP 8.2 nach 8.3 |
| U7 | 5.0 | 5.3 | Haupt | `public/`-Wechsel, PHP 8.2 nach 8.3, MariaDB 10.11 nach 11.4, Farbmodus-Übernahme nach `theme_boost_colourmode` (ADR-0012, Punkt 7) |
| U8 | 5.1 | 5.2 | Haupt | PHP 8.2 nach 8.3 |
| U9 | 5.1 | 5.3 | Haupt | PHP, MariaDB, Farbmodus |
| U10 | 5.2 | 5.3 | Haupt | MariaDB, Farbmodus |

Jeder Pfad läuft auf PostgreSQL, MariaDB und MySQL: **10 x 3 = 30 Läufe** (US-E29-007/AK2). Die Suite wechselt in jedem Lauf gleichzeitig von der Vorversion n-1 auf n (US-E29-007/AK1). Wo das Ziel eine höhere PHP- oder Datenbank-Mindestversion hat, wechselt der Lauf vor dem Moodle-Upgrade die Laufzeit (PHP-Image) bzw. führt ein Datenbank-Upgrade durch, so wie es der Wellen-Controller in der Produktion tut [E]. Alle Paare sind laut `environment.xml` direkte Pfade (Abschnitt 2.1) [F].

### 6.2 Ablauf und Prüfungen

```mermaid
sequenceDiagram
  autonumber
  participant P as Upgrade-Pipeline
  participant Q as Quell-Instanz (Image Zweig x, Suite n-1)
  participant DB as Datenbank
  participant Z as Ziel-Instanz (Image Zweig y, Suite n)
  P->>Q: DS-01 einspielen, Zählung je Tabelle sichern
  P->>Z: gleiche Datenbank und moodledata einhängen
  P->>Z: admin/cli/upgrade.php --non-interactive, Zeit messen
  Z->>DB: Upgrade-Schritte Kern und Suite
  P->>DB: Zählung je Plugin-Tabelle vergleichen
  P->>Z: HTTP-Prüfungen: Login, KS-04, Plugin-Endpunkt
  P->>Z: HTTP-Prüfung: config.php und Dateien außerhalb public nicht abrufbar
  P->>Z: Behat-Rauchtest auf 5 Kernseiten
```

Prüfungen je Lauf:

- fehlerfreies Upgrade, Laufzeit unter 10 Minuten auf der Referenzgröße (US-E29-007/AK3)
- Datensatzzahlen aller Plugin-Tabellen unverändert oder gemäß Migrationsliste der Komponente (US-E29-007/AK1); die Migrationsliste ist Teil des Pull Requests, der einen Upgrade-Schritt einführt [E]
- Behat-Rauchtest auf KS-01, KS-02, KS-04, KS-16, KS-20 mit axe
- bei U5 bis U7 zusätzlich US-E29-007/AK4: Docroot zeigt auf `public/`, alle Plugins liegen in den Pfaden der neuen Struktur, `config.php` ohne alte Pfade, Login, Kursseite und ein Plugin-Endpunkt mit HTTP 200, `config.php` und Dateien außerhalb von `public/` mit HTTP 403 oder 404. Der Lauf nutzt die offiziellen Images und das Helm-Chart ([SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 15.1; Selbsthosting-Artefakte nach US-E20-006 ab R2). Die Quell-Instanz startet mit Docroot auf dem Wurzelverzeichnis und einer `config.php` aus einer echten 5.0-Installation, mit mindestens einem gebündelten Drittplugin.
- Fehlerbild mit Benennung des fehlenden Schritts, z. B. „Docroot nicht auf public umgestellt“ oder „Plugin local_ltqconsole im alten Pfad“ (US-E29-007/AK4)

Nächtlich laufen die 10 Pfade auf PostgreSQL 17, je Release alle 30 [E].

## 7 Doppel-Lauf ohne und mit KI-Paket

Grundlage ist das Testkonzept in [KI-Erweiterungspunkte](03-ki-erweiterungspunkte.md), Abschnitt 9, mit den Prüfungen T1 bis T12. Dieses Dokument legt die Einbettung in die Matrix fest.

| Lauf | Wo | Kombinationen | ab | blockiert |
|---|---|---|---|---|
| Lauf A (ohne KI-Paket, Preset „souverän“) | jeder Pull Request von Theme und Suite, Gesamtsuite nächtlich | 24 (Pull Request), 39 (nächtlich) | MVP | Pull Request und Release |
| Lauf B Teil 1 (installiert, alle Funktionen aus): alle Tests grün, DOM identisch zu A | Gesamtsuite | 24 | R2 | Release |
| Lauf B Teil 2 (Funktionen an): KI-Szenarien mit Test-Provider ohne Netz | Gesamtsuite, Pull Requests des KI-Pakets | 24 | R2 | Release, Pull Request im KI-Paket |
| Lauf B Teil 3 (deinstalliert): Suite grün, keine Reste mit Präfix `ltqai` | Gesamtsuite | 24 | R2 | Release |

- Teil 1 bis 3 laufen nacheinander im selben Job auf derselben Instanz, damit die Rückstandsprüfung den tatsächlichen Verlauf misst [E].
- In Teil 2 ruft kein Test ein externes Modell auf. Ein Test-Provider des KI-Pakets liefert feste Antworten; der Egress-Proxy der CI verwirft jeden anderen Ausgang (T7) [E].
- Die Pipelines des KI-Pakets laufen immer mit installierter Suite, damit Brüche an neutralen Erweiterungspunkten sofort auffallen; die Pipelines der Suite installieren das KI-Paket nie [E], ADR-0004.

## 8 Kernseiten: Barrierefreiheit, Visual Regression, Lighthouse

### 8.1 Nutzung der Referenzseiten-Datei

- Alle automatisierten Seitenprüfungen lesen ihre Ziele ausschließlich aus der Tabelle „Kernseiten“ in [referenzseiten.md](../qa/referenzseiten.md) (US-E18-001/AK5). `ltq-ci` erzeugt daraus beim Lauf eine maschinenlesbare Liste mit KS-ID, Pfad, Rolle, Testdatensatz, Kennzeichen und Testarten [E]. Eine KS-ID ohne auflösbaren Pfad lässt den Lauf fehlschlagen.
- Platzhalter wie `{QA-Kurs}` oder `{Aufgabe}` löst die Pipeline über die festen Kurzbezeichnungen der Testdatensätze TD-02 und TD-03 auf, nie über Datenbank-IDs [E].
- Die Gültigkeitstabelle je Release (Ersatzseiten für KS-26, KS-29, KS-30) gilt unverändert; die Pipeline liest sie mit.
- Änderungen an der Datei erfolgen per Pull Request mit neuer Version und neu erzeugten Baselines im selben Pull Request (Abschnitt „Versionierung“ der Datei).

### 8.2 Prüfungen je Kernseite

| Prüfung | Seiten | Varianten | Werkzeug | Schwelle |
|---|---|---|---|---|
| axe | 30 | Light, Dark; [R] zusätzlich Viewport 360 x 800 | Behat-Schritt des Kerns, axe aktiv [F] | 0 serious, 0 critical |
| Tastatur | 30 | Light | Behat-Szenario je Seite, nur Tastatur | keine Tastaturfalle, sichtbarer Fokus |
| Zoom 400 % und Reflow | 30 | Light; [R] 320 px | Playwright | keine horizontale Scrollleiste außer Ausnahmen nach WCAG 1.4.10 |
| Lighthouse | 30 Accessibility, 20 [R] Performance und Best Practices mobil | Light, Dark | Lighthouse CI, Median aus 3 Läufen | ≥ 95 je Kategorie; LCP ≤ 2,5 s, CLS ≤ 0,1 im Labor |
| Visual Regression | 20 [R] | Light, Dark, RTL x 5.0 bis 5.3 | Playwright-Screenshots | Abweichung zur Baseline 0,1 % [E]; Token-Vergleich 5.0 gegen 5.3 nach US-E12-001/AK3 |
| Visual Regression Branding-Import | 10 [T] | Light | Playwright | unter 1 % (US-E20-004/AK2) |
| Headless-Request-Test | 30 | Light | Playwright mit Netzprotokoll | 0 Anfragen an fremde Hosts (US-E19-007/AK1) |
| CSP-Header | 30 | | Playwright | Header vorhanden, keine Verletzungsberichte (US-E19-002/AK2) |
| Kein KI-Bedienelement | 30 | Lauf A, B1, B3 | Behat-Schritt mit Selektorliste T3 | 0 Treffer (US-E19-014/AK3) |

Dark Mode im Behat:

- 5.3: Kernoption `--colourmode=dark` beim Initialisieren [F]. Weil moodle-plugin-ci diese Option nicht durchreicht [F: nicht unter den Optionen des Befehls `behat`], initialisiert `ltq-ci` für den Dark-Lauf mit dem Kern-Skript selbst [E].
- 5.0 bis 5.2: Dark Mode kommt aus `theme_ltq` (ADR-0012, Punkt 7). Das Szenario setzt die Präferenz `theme_ltq_colourmode` über den Generator `user preferences` [F] im Hintergrund.

Visual Regression: Screenshots entstehen nach dem Laden der Testdatensätze mit festen Zeitstempeln, lokal gebündelten Schriften, abgeschalteten Animationen (`prefers-reduced-motion`) und maskierten dynamischen Bereichen (Uhrzeiten, relative Datumsangaben) [E]. Lighthouse läuft auf fest zugeordneten Runnern mit fester CPU-Drosselung, weil Performance-Werte sonst schwanken [E]. Ergebnisse speichert ein selbst betriebener Lighthouse-CI-Server in DE.

## 9 Definition of Done (prüfbare Checkliste)

Die Checklisten setzen R-DOD-01 bis R-DOD-05 um. Jeder Punkt ist ein Häkchen im Pull-Request- bzw. Release-Template; Punkte mit „automatisch“ prüft die Pipeline, die übrigen bestätigt eine benannte Person.

### 9.1 Je Story bzw. Pull Request

- [ ] Alle Akzeptanzkriterien der Story haben einen Test (PHPUnit oder Behat) mit der AK-Nummer im Testnamen oder Tag, z. B. `@US-E14-004 @AK2`; manuelle AK haben eine Protokollvorlage.
- [ ] Ring 1 grün: 24 Jobs, Grundprüfungsjob (automatisch).
- [ ] Neue oder geänderte Seiten: axe in Light und Dark ohne serious und critical, Tastatur-Szenario vorhanden (automatisch).
- [ ] Schreibende Aktionen lösen ein Ereignis aus und stehen im Ereignis-Katalog (US-E28-002), Vertragstest grün (automatisch).
- [ ] Neue personenbezogene Daten sind im Privacy Provider deklariert, Export und Löschung getestet.
- [ ] Capability-Prüfung, `sesskey`, Parametertypen, Ausgabe-Escaping, SQL-Platzhalter geprüft (Moodle-Security-Checkliste); bei sensiblen Bereichen Freigabe der Security-Reviewerin.
- [ ] Keine Versionsweiche außerhalb `local\compat`, kein Bootstrap 4, keine Referenz auf das KI-Paket (automatisch).
- [ ] Keine externen Hosts, keine Inline-Skripte (automatisch).
- [ ] Budgets eingehalten (automatisch, nur Theme und Oberflächen).
- [ ] REUSE, Lizenz-Allowlist, Schwachstellenscan grün (automatisch).
- [ ] CHANGELOG-Eintrag, Doku für betroffene Zielgruppen geändert, Doku-Linter grün.
- [ ] Review durch eine zweite Person.

### 9.2 Je Komponente (vor dem ersten Release und bei jedem Major)

- [ ] `$plugin->supported = [500, 503]`, Ring 1 und Ring 2 grün (R-DOD-01).
- [ ] Ohne KI-Paket vollständig nutzbar; Lauf A grün (R-DOD-01, R-KI-01).
- [ ] Jede Seite der Komponente automatisch mit axe geprüft und manuell nach BITV-Test protokolliert (R-DOD-02, US-E18-010/AK4).
- [ ] Privacy Provider vollständig, Security-Review protokolliert (R-DOD-03).
- [ ] GPL-3.0-or-later, REUSE konform, SBOM-Eintrag, `thirdpartylibs.xml` vollständig (R-DOD-04).
- [ ] Feature-Flag in der Steuerkonsole, Abschalten ohne Datenverlust, Deinstallation ohne Reste, Neuinstallation (R-DOD-04, US-E14-005, US-E29-010).
- [ ] Upgrade-Schritte mit Migrationsliste, Upgrade-Test n-1 nach n grün.
- [ ] Doku für Admins, Lehrende, Entwickler vorhanden (R-DOD-05, US-E29-015).
- [ ] README, LICENSE, CONTRIBUTING, SECURITY, CHANGELOG im Repository (US-E29-004/AK2).
- [ ] Bei gebündelten Drittplugins zusätzlich: Kriterien aus ADR-0010 erfüllt, Mindestversion hinterlegt (US-E29-017/AK2).

### 9.3 Je Release

- [ ] Q-REL-01 bis Q-REL-11 grün bzw. mit dokumentierter Ausnahme nach Abschnitt 5.2.
- [ ] Freigabebericht am Release-Tag abgelegt.
- [ ] Wellen-Plan mit Sperrfenstern für angemeldete Prüfungen (US-E23-014/AK3) erstellt.

## 10 Testdaten

### 10.1 Grundsätze

- **Keine echten Personendaten in CI und Staging** [E]. Alle Datensätze sind synthetisch. US-E29-007 verlangt einen synthetischen Referenzdatensatz gleicher Größe und Struktur statt des früher genannten „anonymisierten Referenzdatensatzes“; ein aus Kundendaten anonymisierter Datensatz wäre eine Verarbeitung nach DSGVO und bräuchte eine eigene Rechtsgrundlage (OP-5.QA-03, erledigt; Bestätigung im Rechtsbriefing OP-1.04).
- **Daten als Code:** Jeder Datensatz ist eine versionierte Szenariodatei im Repository `ltq-testdata` und wird mit `runtestscenario.php` [F] und den Behat-Generatoren der Komponenten erzeugt. Daten der Suite kommen über die Generatoren der jeweiligen Komponente (`tests/generator`), damit jede Komponente ihre eigenen Daten kennt.
- **Feste Kurzbezeichnungen** statt IDs, feste Zeitstempel relativ zu einem Stichtag, deutsche und arabische Testtexte, Testnamen mit Präfix `qa-`.
- **Erzeugte Datenbank-Abzüge** für teure Datensätze (DS-01, DS-02) baut die Pipeline je Zweig und Release einmal und legt sie im Objektspeicher in DE ab; jeder Lauf startet vom Abzug.

### 10.2 Datensätze

| ID | Inhalt | Erzeugung | genutzt von |
|---|---|---|---|
| TD-01 bis TD-06 | Kernseiten-Datensätze laut [referenzseiten.md](../qa/referenzseiten.md) | Szenariodateien | S4, S8 |
| DS-01 | Upgrade-Referenz: 1.000 Nutzer, 100 Kurse, je Kurs Aufgaben, Tests mit Versuchen, Foren, Bewertungen, Badges, Abschlüsse; Daten jeder Suite-Komponente (Flags, Presets, Builder-Seiten, Pflichtschulungen, Audit-Einträge); ein gebündeltes Drittplugin mit Daten (z. B. `mod_customcert`) | `maketestsite.php` [F] als Grundlast plus Szenariodateien der Suite, je Quellzweig erzeugt | S7 (US-E29-007/AK1) |
| DS-02 | Prüfungslast: 2.000 Testnutzer, 2 Prüfungskurse, je ein Test mit 20 Fragen (Multiple Choice, Lückentext, Freitext), Zeitbegrenzung 90 Minuten, Prüfungsmodus (US-E06-016) | Szenariodatei, Abzug je Release | S10 |
| DS-03 | Lebenszyklus je Komponente: alle Tabellen der Komponente mit mindestens einem Datensatz, Dateien, Präferenzen, geplante und Adhoc-Aufgaben | Generator der Komponente | S5 (US-E29-010/AK1, AK2) |
| DS-04 | Presets und Pakete: alle Paket-Presets, ein Preset jeder Schema-Version für die Migration | JSON-Dateien | S4, S6 (US-E14-007, US-E22-001) |
| DS-05 | Branding-Paket „QA-Marke“ für den Import in eine frische Instanz | Exportdatei | S8 [T] (US-E20-004/AK2) |
| DS-06 | KI-Lauf: freigegebene und nicht freigegebene KI-Entwürfe mit Herkunftsfeld, Test-Provider mit festen Antworten | Szenariodatei des KI-Pakets | S9 Lauf B (R2) |
| DS-07 | Migration: 5.0-Instanz mit Docroot im Wurzelverzeichnis, `config.php` einer echten Installation, einem gebündelten Drittplugin | Abzug einer Installation über das offizielle 5.0-Paket | S7 U5 bis U7 (US-E29-007/AK4) |

## 11 Lasttests für Prüfungen

### 11.1 Ziel und Lastmodell

Abnahme nach US-E23-010/AK1 und US-E23-014/AK1: 1.000 gleichzeitige Testteilnahmen, 95. Perzentil der Antwortzeit unter 1,5 s. Lastmodell aus [SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 8.2 [A, dort A-5.S08]: ein Seitenwechsel je 45 s, Zwischenspeicherung alle 60 s (Standard `quiz/autosaveperiod` [F], Beleg dort), Spitzenfaktor 2,5 bei Start und Abgabe.

### 11.2 Werkzeug

[E] **k6** (AGPL-3.0, nur intern als Werkzeug, keine Auslieferung) für das Prüfungsszenario, weil Szenarien als JavaScript im Repository versioniert werden, Schwellen als Code das Release-Tor direkt auswerten und Ergebnisse per Remote Write nach Prometheus und Grafana fließen. Der JMeter-Testplan des Kerns (`tool_generator`, `maketestplan.php` [F]) bleibt als Grundlast für allgemeines Kursverhalten im Einsatz, wie in [SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 8.2, beschrieben. Die Lastgeneratoren laufen im eigenen Cluster in DE, getrennt von der Instanz unter Last.

### 11.3 Szenario „Prüfung“

| Phase | Dauer | Verhalten je virtueller Teilnehmenden |
|---|---|---|
| Anmeldung | 5 min, gleichmäßig ansteigend auf 1.000 | Login, Dashboard, Kursseite |
| Start | 60 s für alle 1.000 | `startattempt.php` mit `sesskey` [F] |
| Bearbeitung | 60 min | Seitenwechsel über `processattempt.php` im Mittel alle 45 s, Zwischenspeicherung als POST des ganzen Formulars an `autosave.ajax.php` 60 s nach einer Antwortänderung (`quiz/autosaveperiod`), also höchstens einmal je Minute [F: Endpunkte und Ablauf, A-Q04 bestätigt, [OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 1] |
| Abgabe | 5 min | letzte Seite, Abgabe, Übersicht |
| Abklingen | 20 min | keine Last; Beobachtung des Herunterskalierens |

Schwellen (k6 `thresholds`, Release-Tor Q-REL-05):

- 95. Perzentil aller Seitenaufrufe in Bearbeitung und Abgabe unter 1,5 s; Zwischenspeicherung unter 1,0 s [E]
- Fehlerrate (HTTP 5xx, Zeitüberschreitung) unter 0,1 %
- **0 verlorene Antworten:** Nach dem Lauf vergleicht ein Prüfskript die gespeicherten Antworten in der Datenbank mit dem Protokoll der gesendeten Antworten; jede Abweichung lässt den Lauf fehlschlagen [E]
- Herunterskalieren auf die Mindestzahl Pods innerhalb von 15 Minuten nach Lastende (US-E23-010/AK2)

Varianten je Release: (a) mit Reservierung nach US-E23-014, Pods vorab hochgefahren; (b) ohne Reservierung, nur reaktive Skalierung mit 300 Teilnahmen (Schwellwert aus US-E23-014) [E]; (c) Bestellspitze mit 50 gleichzeitigen Bestellungen im Portal (US-E21-003). Vierteljährlich läuft (a) auf der Produktionsplattform außerhalb der Geschäftszeiten.

## 12 Sicherheit, Lizenz und Lieferkette in der CI

| Prüfung | Werkzeug [E] | Lauf | Schwelle | Stories |
|---|---|---|---|---|
| Abhängigkeits-Scan | Grype bzw. Trivy auf `composer.lock`, `package-lock.json`, SBOM | Pull Request, täglich | Block ab CVSS 7,0 | US-E19-005/AK1, AK2 |
| Image-Scan | Trivy in Harbor (ADR-0019) | Build, täglich | kritisch: Ticket in 24 h | US-E19-005/AK2 |
| SAST | Psalm-Taint-Analyse und eigene Regeln zur Moodle-Security-Checkliste (`required_param` mit Typ, `require_capability` vor Schreibzugriff, `sesskey`) | Pull Request | 0 neue Befunde hoch | US-E19-013/AK1, R-SEC-01 |
| DAST | OWASP ZAP mit Anmeldung als TD-03-Rollen gegen die Staging-Instanz | wöchentlich, Release | 0 High ohne Risikoakzeptanz | US-E19-005/AK3 |
| REUSE | `reuse lint` | Pull Request | konform | US-E29-001 |
| Lizenz-Allowlist | Lizenzfelder aus Composer und npm, ScanCode für gebündelte Dateien | Pull Request | nur Allowlist, Ausnahmen mit Begründung und Prüfer | US-E29-003/AK1, AK2 |
| THIRD-PARTY-NOTICES | aus der SBOM erzeugt | Release | Datei vorhanden und verlinkt | US-E29-003/AK3 |
| Distributionsprüfung Drittplugins | Lizenz, Lizenzschlüssel, Pflichtaufruf proprietärer Dienste | Distributions-Pull-Request | Fehlschlag bei Verstoß | US-E29-003/AK4, R-OS-06 |
| Mindestversionen und Advisories | Abgleich der gepinnten Versionen mit Advisories der Plugin-Repositories | täglich, Distributions-Pull-Request | Ticket in 24 h, Build-Abbruch unter Mindestversion | US-E29-017/AK1, AK2 |
| SBOM | Syft, CycloneDX 1.5 | Release | je Artefakt | US-E29-002 |
| Clean Core | Vergleich des Kern-Codes im Image mit dem offiziellen Tag | Build | 0 Abweichungen außerhalb Plugin-Pfaden und `config.php` | US-E29-016/AK1 |

## 13 Doku-Linter

Die Dokumentation ist Code (ADR-0001) und durchläuft dieselben Tore:

- `tools/lint_docs.py`: verbotene Zeichen, unzulässige Verweise, lokale Arbeitspfade (vorhanden)
- `phase-1/tools/build_index.py`: Pflichtfelder der Stories, Vokabular, verwaiste Story-Verweise (vorhanden)
- `tools/check_all.py`: Gesamtprüfung mit Story-Validator, Plugin-Matrix, Doku-Linter, Prüfung relativer Markdown-Links, ADR-Register und Anforderungsabdeckung (vorhanden)
- neu [E]: Prüfung, dass jede in `docs/` zitierte Story-ID und KS-ID existiert, Prüfung von Sprungmarken und Verweisen in Codeformatierung, Syntaxprüfung aller Mermaid-Blöcke, Prüfung, dass jede ADR die Pflichtfelder Status, Datum, Stories, Anforderungen, Kontext, Entscheidung, Alternativen, Konsequenzen hat

## 14 Kompatibilitätsmatrix des Produkts

### 14.1 Moodle, PHP, Datenbank

Legende: **P** Pflicht je Pull Request (Ring 1), **N** nächtlich und Release-Tor (Ring 2), **F** Frühwarnung, nicht blockierend, **n. u.** nicht unterstützt.

| Zweig | PHP | PostgreSQL 17 | PostgreSQL min | MariaDB min | MariaDB 11.4 | MySQL 8.4 | Status des Produkts |
|---|---|---|---|---|---|---|---|
| 5.0 | 8.2 | P | | P (10.11) | | P | unterstützt |
| 5.0 | 8.3 | N | | N | | N | unterstützt |
| 5.0 | 8.4 | P | N (14) | P | N | P | unterstützt |
| 5.1 | 8.2 | P | | P (10.11) | | P | unterstützt |
| 5.1 | 8.3 | N | | N | | N | unterstützt |
| 5.1 | 8.4 | P | N (15) | P | N | P | unterstützt |
| 5.2 | 8.3 | P | | P (10.11) | | P | unterstützt |
| 5.2 | 8.4 | P | N (16) | P | N | P | unterstützt |
| 5.3 | 8.3 | P | (= 17) | P (11.4) | (= min) | P | unterstützt |
| 5.3 | 8.4 | P | (= 17) | P (11.4) | (= min) | P | unterstützt |
| 5.3 | 8.5 | F | | | | | n. u. bis Beleg [A-Q03] |
| main (6.0dev) | 8.3, 8.4 | F (8.4) | | | | F (8.3) | Vorbereitung (US-E29-012) |
| alle | 8.1 und älter | | | | | | n. u. ([F] Untergrenze) |
| 5.2, 5.3 | 8.2 | | | | | | n. u. ([F] Untergrenze 8.3) |

Datenbankversionen unter der Mindestversion eines Zweigs sind nicht unterstützt [F]. Microsoft SQL Server und Aurora MySQL nennt der Kern, das Produkt unterstützt sie nicht [E]. Die SaaS betreibt PostgreSQL 17 und PHP 8.4 auf allen Zweigen [E: Empfehlung zu OP-5.QA-05 mit Begründung in [OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 2.5; Festlegung durch DevOps].

### 14.2 Browser und Hilfsmittel [E]

| Ebene | Automatisiert | Manuell je Release |
|---|---|---|
| Browser | Chrome (Selenium 4 als Standard von moodle-plugin-ci ab 4.5.8 [F]) in Ring 1; Firefox nächtlich in der Gesamtsuite; Playwright mit Chromium, Firefox und WebKit für Kernseiten | Safari auf macOS und iOS, Chrome auf Android |
| Screenreader | nicht automatisierbar | NVDA mit Firefox und Chrome, VoiceOver mit Safari (macOS, iOS), TalkBack mit Chrome |
| Viewports | 360 x 800, 1280 x 800, 320 px Reflow | Tablet quer |

### 14.3 Gebündelte Drittplugins

Jedes gebündelte Drittplugin läuft in der Distributions-Pipeline in seiner gepinnten Version über alle Kombinationen. Ist ein Plugin auf einem Zweig nicht grün, wird es für diesen Zweig nicht ausgeliefert und die Steuerkonsole zeigt das; es gibt keinen lokalen Patch (ADR-0010, R-OS-07). Der Zustand je Plugin und Zweig erscheint in der Versionsmatrix des Betriebs (US-E23-006).

## 15 Werkzeuge und Lizenzen

Alle Werkzeuge laufen nur in der CI und werden nicht ausgeliefert; ihre Lizenz hat damit keine Folgen für die GPL-Suite. Ausgenommen ist axe-core, das der Kern selbst mitliefert [F].

| Werkzeug | Zweck | Lizenz |
|---|---|---|
| Forgejo Actions mit eigenen Runnern in DE | CI-Plattform (ADR-0019) | GPL-3.0-or-later (laut ADR-0019) |
| moodle-plugin-ci 4.5.x | Moodle-Prüfungen, PHPUnit, Behat | GPL-3.0 [F] |
| axe-core | Barrierefreiheit im Behat | MPL-2.0 [F] |
| Playwright | Visual Regression, Requests, CSP, Zoom | Apache-2.0 [F] |
| Lighthouse CI | Lighthouse-Läufe und Server | Apache-2.0 [F] |
| k6 | Lasttests | AGPL-3.0 [F] |
| OWASP ZAP | DAST | Apache-2.0 [F] |
| Psalm | SAST | MIT [F] |
| Syft, Grype, Trivy | SBOM, Scans | Apache-2.0 [F] |
| REUSE-Werkzeug, ScanCode | Lizenzprüfung | REUSE-Werkzeug: Quellcode GPL-3.0-or-later, Paket „Apache-2.0 AND CC0-1.0 AND CC-BY-SA-4.0 AND GPL-3.0-or-later“; ScanCode: Apache-2.0, Lizenzdaten CC-BY-4.0 [F] |

Lizenzen an der Lizenzdatei bzw. Paketangabe des jeweiligen Repositorys geprüft (Abruf 2026-11-23, [OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 4).

## 16 Kapazität der CI

### 16.1 Rechenbedarf [A-Q02]

| Lauf | Jobs | mittlere Dauer [A] | Runner-Stunden |
|---|---|---|---|
| je Pull-Request-Push einer Komponente | 25 | 18 min | 7,5 |
| Gesamtsuite nächtlich | 39 | 75 min | 49 |
| Upgrade nächtlich (PostgreSQL) | 10 | 25 min | 4 |
| Kernseiten nächtlich (4 Zweige) | 4 | 90 min | 6 |
| Lauf B nächtlich (ab R2) | 24 | 90 min | 36 |

Bei 15 Pull-Request-Pushes am Tag ergibt das rund 113 Runner-Stunden tagsüber und rund 59 (MVP) bzw. 95 (ab R2) Runner-Stunden nachts.

### 16.2 Folgerung

[E] Ein fester CI-Pool von 96 bis 128 vCPU (Runner mit 4 vCPU und 8 GiB) im Cluster in DE reicht für das MVP, wenn Ring 2 auf Komponentenebene nur geänderte Repositories prüft. Release-Läufe (30 Upgrade-Läufe, Lasttest) laufen in einem Wartungsfenster und belegen zusätzlich den Reservepool der Plattform. Kostenschätzung und Hardware gehören zur Hosting-Entscheidung (OP-4.05, ADR-0019).

### 16.3 Warum nicht jede Komponente nächtlich voll

30 Komponenten x 39 Kombinationen ergäben 1.170 Jobs je Nacht. Weil die Gesamtsuite alle Komponenten in jeder der 39 Kombinationen gemeinsam prüft, deckt sie dieselben Fehlerklassen mit 39 Jobs ab. Komponenten ohne Änderung seit dem letzten grünen Lauf werden daher nicht einzeln wiederholt [E].

## 17 Aufwände

### 17.1 Bereits geschätzt (nicht doppelt zählen)

| Baustein | Quelle | PT |
|---|---|---|
| A11y-Prüfpipeline `neu:wl_a11y_ci` (axe, Lighthouse Accessibility, Tastaturhilfen) | Phase-2-Backlog | 15 |
| `ltq-ci` und `ltq-devkit` (Matrix 5.0 bis 5.3 plus main, Deinstallations- und Upgrade-Tests auf Komponentenebene, statische Prüfungen, Composer, Vorlage) | [Gesamtarchitektur](01-gesamtarchitektur.md), Abschnitt 11 | 25 (18 bis 35) |
| Theme-CI: Stylelint, Budgets, visuelle Baselines über die Matrix, Vertragstests der Overrides | [Theme und Builder](02-theme-und-builder.md), Abschnitt 9 | 10 bis 14 |
| Lauf A (DOM-Referenz, Selektorliste, Egress) und Lauf B (R2) | [KI-Erweiterungspunkte](03-ki-erweiterungspunkte.md), Abschnitt 12 | 3 bis 5 (MVP), 8 bis 12 (R2) |
| SAST und DAST (Psalm-Taint, ZAP), Lizenzrichtlinie mit THIRD-PARTY-NOTICES und Distributionsprüfung | [Open Source, Sicherheit und Datenschutz](05-open-source-security-privacy.md), Abschnitt 12 | 9 + 5 + 8 |
| Lasttests als Teil von Skalierung und Kapazitätsplaner, Lasttest 50 Bestellungen, Images mit SBOM, Wellen-Smoke-Tests, Restore- und Exit-Test, Scans im Betrieb | [SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 15.1 | in den dortigen Positionen |

### 17.2 Neu (nicht im Phase-2-Backlog und in keinem anderen Phase-5-Dokument)

| Baustein | Inhalt | Stories | Rel. | PT (Spanne) |
|---|---|---|---|---|
| CI-Runner und Caches in DE | Forgejo-Runner auf Kubernetes, Images je PHP-Version mit Erweiterungen, Kern-Checkout- und Composer-Cache, Datenbank-Service-Images, Selenium, Egress-Proxy | US-E29-006/AK4 | MVP | 8 (6 bis 12) |
| Matrix-Quelle mit Abgleich | `matrix.yml`, wöchentlicher Abgleich gegen `environment.xml` und Kern-CI, Ticket bei Abweichung | US-E29-006/AK2 | MVP | 2 (1 bis 3) |
| Distributions-Pipeline | Repository `ltq-distribution`, Pinning, Gesamtsuite über 39 Kombinationen, Deinstallation in Reihenfolge, Vergleich mit Standard-Moodle | US-E29-010, US-E29-016 | MVP | 5 (4 bis 8) |
| Upgrade-Tests auf Distributionsebene | 10 Pfade x 3 Datenbanken, Laufzeitwechsel PHP und Datenbank, `public/`-Prüfungen mit Images und Webserver, Zeitmessung | US-E29-007/AK2 bis AK4 | MVP | 6 (4 bis 9) |
| Testdaten | `ltq-testdata`, Szenariodateien TD-01 bis TD-06, DS-01 bis DS-05 und DS-07, Abzüge je Zweig | US-E29-007/AK1, US-E18-001/AK5 | MVP | 8 (6 bis 12) |
| Kernseiten-Läufe außerhalb A11y | Headless-Request-Test, CSP-Prüfung, Zoom und Reflow mit Playwright, Auflösung der KS-Liste | US-E19-007/AK1, US-E19-002/AK2, US-E18-004 | MVP | 3 (2 bis 5) |
| Lighthouse CI für Performance | Server in DE, Assertions je KS, Median aus 3 Läufen, feste Runner | US-E12-009/AK2, R-PERF-02 | MVP | 4 (3 bis 6) |
| Visual Regression Branding-Import | 10 [T] mit DS-05 in frischer Instanz | US-E20-004/AK2 | MVP | 2 (2 bis 4) |
| k6-Prüfungsszenario | Skript, Schwellen als Code, Prüfung auf verlorene Antworten, Varianten a bis c, Lastgeneratoren im Cluster | US-E23-010, US-E23-014 | MVP | 6 (4 bis 9) |
| Advisories | Advisory-Abgleich der gebündelten Drittplugins, Mindestversionen (THIRD-PARTY-NOTICES und Distributionsprüfung: Open Source, Sicherheit und Datenschutz, Abschnitt 12) | US-E29-017/AK1, AK2 | MVP | 3 (2 bis 4) |
| Release-Tor und Nachweisablage | Auswertung Q-REL-01 bis Q-REL-11, Freigabebericht, Protokollvorlagen BITV, Screenreader, SUS | US-E19-013/AK4, US-E18-010/AK4, US-E29-014/AK3 | MVP | 5 (3 bis 7) |
| Instabile Tests | Erkennung, Quarantäne-Liste, Ticket mit Frist | US-E29-006 | MVP | 2 (1 bis 3) |
| Doku-Linter-Erweiterung | Story- und KS-ID-Prüfung, interne Links, Mermaid-Syntax, ADR-Pflichtfelder | US-E29-015 | MVP | 2 (1 bis 3) |
| **Summe MVP** | | | | **56 (39 bis 85)** |
| Dashboard main und Deprecation-Tickets | Ergebnisse je Plugin, automatische Tickets | US-E29-012 | R2 | 3 (2 bis 5) |

### 17.3 Laufender Aufwand je Hauptrelease [A-Q07]

| Tätigkeit | PT je Hauptrelease |
|---|---|
| SUS und Task-Success (mindestens 5 Personen je Persona mit Must-Stories, Auswertung) | 12 bis 18 |
| BITV-Prüfung neuer und geänderter Seiten | 8 bis 15 |
| Screenreader-Kernaufgaben | 3 bis 5 |
| Security-Review | 4 bis 8 |
| Lasttest-Durchführung und Auswertung | 2 bis 3 |
| **Summe** | **29 bis 49** |

Dieser Aufwand gehört zum QA-Zuschlag von ca. 30 % aus Phase 2 und ist dort einzuplanen, nicht zusätzlich.

## 18 Annahmen

| ID | Annahme | Prüfung bis |
|---|---|---|
| A-Q01 | 5.0 bis 5.2 laufen mit PostgreSQL 17 und MariaDB 11.4 fehlerfrei, obwohl die Kern-CI dort nur die Mindestversion fährt. Teilweise gestützt (2026-11-23): die CI von moodle-plugin-ci installiert 5.0 bis 5.2 auf PostgreSQL 17; für MariaDB 11.4 kein Beleg ([OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 1) | erster Nachtlauf Ring 1 und 2, Phase 7 |
| A-Q02 | Ein Job von Ring 1 dauert im Mittel höchstens 18 Minuten; mit 25 parallelen Runner-Plätzen bleibt ein Pull Request unter 60 Minuten | Pilotkomponente `local_ltqconsole`, Phase 7 |
| A-Q03 | PHP 8.5 ist für 5.0 bis 5.3 nicht offiziell unterstützt; der Kern belegt nur 8.4 als höchste Version. Im Kern bestätigt (2026-11-23): keine Kern-CI testet 8.5; 5.3 und main enthalten erste Anpassungen für PHP 8.5 (MDL-89015, MDL-89723) ([OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 2) | Abgleich mit den Release Notes von Moodle bei jedem Patchstand |
| A-Q04 | bestätigt (2026-11-23): Die Zwischenspeicherung schickt das ganze Formular per POST an `autosave.ajax.php`, nur nach einer Änderung und `quiz/autosaveperiod` Sekunden danach; das k6-Skript bildet diesen Ablauf nach ([OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 1) | Mitschnitt für den Request-Inhalt, Phase 7 |
| A-Q05 | Forgejo Actions führt die Workflow-Syntax von moodle-plugin-ci ohne wesentliche Anpassung aus. Präzisiert (2026-11-23): Forgejo nennt sich nicht vollständig kompatibel; Dienste-Container nur mit Docker-Backend; kleine Anpassungen erwartet ([OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 1) | Pilot, Phase 7 |
| A-Q06 | bestätigt (2026-11-23) an der Lizenzdatei je Repository; REUSE-Werkzeug als Mischausdruck präzisiert ([OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 4); keine Auslieferung | erledigt; ScanCode-Lauf je Version bleibt |
| A-Q07 | Personenzahlen und Dauer der manuellen Prüfungen je Hauptrelease | erstes Release |

## 19 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.QA-01 | erledigt (ADR-0012 korrigiert, Composer-Weg auf allen Zweigen in der CI): ADR-0012 nannte für 5.0 kein `"provide": {"moodle/lms": ...}` in `composer.json`. Der Kern zeigt in Zweig MOODLE_500_STABLE, Pfad composer.json, `"provide": {"moodle/lms": "5.0"}`. ADR-0012 korrigieren und prüfen, ob der Composer-Weg damit auch für 5.0 in die CI gehört (US-E12-010/AK8). | Faktenkorrektur | Moodle-Architekt |
| OP-5.QA-02 | erledigt: k6 für das Prüfungsszenario, JMeter-Plan des Kerns als Grundlast; Skript hier, Durchführung und Kalibrierung in der SaaS-Position (04, Abschnitte 8.2 und 15.1 angepasst). Ursprünglich: [SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 8.2, nennt JMeter, dieses Dokument k6 für das Prüfungsszenario und JMeter als Grundlast. Abgrenzung der Aufwände zur Position „Skalierung und Kapazitätsplaner“ (22 PT) klären. | Abstimmung | DevOps, QA |
| OP-5.QA-03 | erledigt: synthetischer statt anonymisierter Referenzdatensatz für US-E29-007; Story-Text angepasst, Bestätigung im Rechtsbriefing OP-1.04 (RP-67) | Story-Pflege | Produktleitung |
| OP-5.QA-04 | Grenzwert Visual Regression für [R] (Vorschlag 0,1 %) nach Baseline-Messung bestätigen (OP-5.T01) | Messung | Frontend, QA, Phase 7 |
| OP-5.QA-05 | PHP-Version im SaaS-Betrieb festlegen. Empfehlung (2026-11-23, [OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md), Abschnitt 2.5): 8.4 auf allen Zweigen, weil die Kern-CI aller Zweige 8.4 als höchste Version mit PostgreSQL testet und PHP 8.2 am 31.12.2026 die Sicherheitsunterstützung verliert; keine Änderung der Matrix nötig; Wechsel eines Zweigs auf 8.5 erst nach Aufnahme in dessen Kern-CI | Betrieb | DevOps |
| OP-5.QA-06 | Personenzahl für SUS (US-E29-014) im MVP: Must-Stories betreffen nahezu alle Personas; Rekrutierung und Budget je Release | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber, UX-Research |
| OP-5.QA-07 | Annahmen A-Q01 bis A-Q07 prüfen. Desk-Prüfung erledigt (2026-11-23, [OP-5 Annahmen QA](../offene-punkte/op-5-annahmen-qa.md)): A-Q03, A-Q04, A-Q06 bestätigt; A-Q01 teilweise gestützt, A-Q05 präzisiert; A-Q01, A-Q02, A-Q05, A-Q07 offen bis Phase 7 bzw. erstes Release | Prüfung | QA, Phase 7 |

## 20 Nächster Schritt

Freigabe mit dem Phasenergebnis 5. In Phase 7 zuerst Runner, `matrix.yml` und `ltq-ci` mit der Pilotkomponente `local_ltqconsole` aufsetzen, A-Q01, A-Q02 und A-Q05 im ersten Nachtlauf prüfen, danach `ltq-testdata` und die Distributions-Pipeline. Kernseiten-Läufe und Lasttest folgen, sobald `theme_ltq` und die Referenzinstanz stehen.
