# Tests und Qualitätssicherung

Die CI testet nicht immer alles. Sie wählt pro Lauf eine Stufe, damit kleine PRs in wenigen Minuten durch sind und große Releases gründlich geprüft werden. Pflicht-Check für den Merge ist nur `gate`. Er schlägt fehl, sobald irgendein Job der gewählten Stufe fehlschlägt.

Dieses Dokument beschreibt die Technik der Pipeline. Der fachliche Ablauf (Runden, Befunde, Reviews, QA-Bericht, Release-Tore) steht in `docs/qa/qa-prozess.md`, die Teststrategie in ADR-0023 und ADR-0029.

## Stufen

| Stufe | Wann | Was läuft |
|---|---|---|
| docs | PR ändert nur Markdown und Doku | Doku-Prüfung (`docs/tools/check_all.py`), Privacy-Provider-Prüfung (`.github/scripts/check-privacy.php`, läuft in jeder Stufe), Web-Service-Signaturen gegen `tests/signatures/` (`.github/scripts/check-signatures.php`, läuft in jeder Stufe), Lizenzprüfung der Abhängigkeiten (`.github/scripts/check-licenses.php`), Gestaltungsprüfung des Themes (`.github/scripts/check-design.php`: keine Hex-Farbwerte außerhalb der Token-Datei, Größenbudget für CSS und JavaScript), Secret-Scan |
| quick | jede normale PR | betroffene Plugins auf dem neuesten Moodle-Zweig mit PostgreSQL: PHP-Lint, Codestil, PHPDoc, Plugin-Validierung, Savepoints, Mustache, Grunt, PHPUnit, Deinstallation ohne Reste; ohne Behat. Dazu Secrets im Arbeitsstand, Semgrep nur auf dem Diff, Schwachstellen in Abhängigkeiten |
| standard | Minor- und Patch-Release, PR an riskanten Dateien, Label `test:standard` | betroffene Plugins auf dem neuesten Moodle-Zweig mit PostgreSQL (mit Behat und axe) und mit MariaDB (ohne Behat). Upgrade aller Plugins auf dem neuesten Zweig mit PostgreSQL und MariaDB. Dazu Secrets in der ganzen Historie, Semgrep komplett, IaC |
| full | Label `test:full`, manueller Start, am 1. jedes Monats 02:17 UTC, Major-Release (`vX.0.0`, auch `-rc`) | alle Zeilen der Matrix mit Behat: Moodle 5.1, 5.2 und 5.3, je PostgreSQL 17 und MariaDB 11.4. Upgrade zusätzlich über Moodle 5.1 auf 5.2, 5.1 auf 5.3 und 5.2 auf 5.3. Dazu DAST mit ZAP und Lasttest gegen die Testinstanz (nur mit `STAGING_URL`), SBOM, Lizenzbericht, optional CodeQL |

Die Stufe wählt `.github/scripts/resolve-tier.sh`, die Jobs wählt `.github/scripts/plan-matrix.sh` aus `.github/moodle-matrix.txt`.

### Betroffene Plugins

Pull Requests und Pushes auf main prüfen nur betroffene Plugins:

- Ein Plugin ist betroffen, wenn sich Dateien unter `moodle/<plugin>/` ändern.
- Ab Stufe standard ist ein Plugin auch betroffen, wenn sich eines seiner Zusatz-Plugins ändert (letzte Spalte der Matrix). Eine Änderung an `local_ltqconsole` oder `theme_ltq` prüft deshalb fast die ganze Suite.
- Ändert sich die CI selbst (`.github/`, außer der Matrixdatei) oder eine Datei unter `moodle/` außerhalb der bekannten Plugins, gelten alle Plugins als betroffen.
- Label `test:full` an einer PR prüft die betroffenen Plugins auf der ganzen Matrix. Zeitplan, manueller Start und Tags prüfen immer alle Plugins.

Riskante Dateien stehen in `.github/test-risk-paths.txt` (Login, Rechte, Datenbank, Web Services, Datenschutz, Versionen, CI, Auslieferung). Wer dort etwas ändert, bekommt automatisch standard.

### Merge-Bedingung für Inkremente

Der QA-Prozess verlangt für jedes neue oder geänderte Plugin einen grünen Lauf auf allen sechs Kombinationen der Matrix. Dieser Nachweis entsteht mit dem Label `test:full` an der PR. Die Stufen quick und standard geben schnelle Rückmeldung während der Arbeit, sie ersetzen den Nachweis nicht.

### Neues Plugin aufnehmen

Sechs Zeilen in `.github/moodle-matrix.txt` ergänzen (je Moodle-Zweig PostgreSQL mit der kleinsten und MariaDB mit der größten PHP-Version), in der letzten Spalte die Plugins, von denen es hart abhängt. Die Begründung der Zusatz-Plugins steht als Kommentar am Schritt „Zusatz-Plugins bereitstellen“ in `.github/workflows/moodle-ci.yml`.

## Testarten

| Testart | Wo | Werkzeug |
|---|---|---|
| Unit und Integration | `moodle/<typ>/<name>/tests/` | PHPUnit mit echter Datenbank über moodle-plugin-ci |
| Deinstallation je Plugin | `.github/scripts/check-uninstall.php`, letzter Schritt jedes Plugin-Jobs | installiert die Hauptinstanz, deinstalliert mit `admin/cli/uninstall_plugins.php` und prüft 0 Tabellen, Konfigurationseinträge, Dateien, Tasks und Capabilities (US-E14-009 AK1). Grenze: nur Daten aus der Installation, keine Nutzdaten; AK1 ist damit nur zum Teil abgedeckt |
| End-to-End | `moodle/<typ>/<name>/tests/behat/` | Behat mit Chrome; Barrierefreiheit mit axe (`@accessibility`) |
| Regression | im Plugin bei der betroffenen Klasse, mit Befund-ID; übergreifend in `tests/regression/` | PHPUnit, Behat |
| Upgrade | `.github/scripts/upgrade-test.sh` | installiert den vorherigen Stand aller Plugins (letztes Tag `v*` ohne Release-Kandidaten, ohne Tag der Zielbranch der PR bzw. der Stand vor dem Push), dann `upgrade.php` und `check_database_schema.php` des neuen Stands |
| Performance | `tests/perf/` | k6 gegen die Testinstanz, Schwellen im Skript; angemeldete Abläufe (`angemeldet.js`) nur mit Variable `PERF_LOGIN_USER` und Secret `PERF_LOGIN_PASSWORD` eines Testkontos ohne Administrationsrechte |
| Sicherheit | `.github/workflows/security.yml` | Gitleaks, Semgrep, Trivy, ZAP, SBOM, optional CodeQL |
| Dokumentation | `docs/tools/` | `check_all.py` |

## Regeln im Alltag

1. Neue oder geänderte Logik bekommt Unit-Tests im selben PR.
2. Jeder Bugfix bekommt einen Regressionstest. Ohne diesen Test wird der Fix nicht gemergt.
3. Neue Oberfläche bekommt mindestens ein Behat-Szenario und eine Prüfung mit axe.
4. Rollen und Rechte: pro geschützter Seite und pro Web Service ein Test, dass eine fremde oder fehlende Anmeldung abgewiesen wird.
5. Flaky Tests sofort aus dem Pflichtlauf nehmen und im Register offener Punkte führen. Spätestens nach einer Woche repariert oder gelöscht.
6. PHPUnit und Behat laufen ohne Wiederholung.
7. Schlägt `gate` fehl: Ursache beheben, nicht Schwellen senken oder Jobs abschalten.

## Sicherheitsfunde

- Secrets: Schlüssel sofort beim Anbieter sperren und neu erzeugen. Aus der Historie löschen reicht nicht.
- Abhängigkeiten (Trivy): Update einspielen. Geht das nicht, Eintrag in `.trivyignore` mit Begründung, Ticket und Ablaufdatum (`exp:JJJJ-MM-TT`).
- Semgrep: Fund beheben. Falschmeldungen mit `nosemgrep: <regel>` und kurzer Begründung in derselben Zeile.
- ZAP: Regeln in `.zap/rules.tsv` auf WARN oder IGNORE setzen nur mit Begründung im Kommentar.

## Einstellungen im Repository

| Variable | Zweck |
|---|---|
| `STAGING_URL` | Adresse der Testinstanz für DAST und Lasttest. Ohne Wert werden beide übersprungen. |
| `ZAP_ACTIVE` | `true` schaltet den aktiven ZAP-Scan ein. Nur gegen die Testinstanz, nie gegen Produktion. |
| `ENABLE_CODEQL`, `CODEQL_LANGUAGES` | CodeQL in full. In privaten Repositories nur mit GitHub Code Security. |

Branch Protection für `main`: PR mit Review, Check `gate` als Pflicht, keine Force-Pushes. Labels `test:full` und `test:standard` anlegen.

## Lokal

```
bash .github/scripts/plan-matrix.sh   # mit TIER, EVENT und CHANGED_FILES: welche Jobs würden laufen
pre-commit install                    # Secret-Scan vor jedem Commit
```

Vor Major-Releases zusätzlich die manuelle Prüfung nach `QA-RELEASE-CHECKLIST.md` und der QA-Bericht nach `docs/qa/qa-bericht-vorlage.md`.
