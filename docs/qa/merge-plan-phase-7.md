# Merge-Plan für die offenen Pull Requests (Phase 7)

Stand 22.12.2026. Ergebnis einer Probe-Zusammenführung aller offenen PRs (27 bis 45) in einem Wegwerf-Arbeitsbaum. Der
Plan gibt keine Freigabe: PHPUnit und Behat sind für diese PRs nicht gelaufen.

## Vor dem Mergen

- Actions-Budget klären. Seit dem 21.12.2026 endet jeder Lauf mit `startup_failure`; die Ursache ist wahrscheinlich, aber
  nicht belegt, das Budget.
- Entscheidungen: PR 44 (keine Bestätigungsmail oberhalb der Grenze je Website), PR 45 (keine neue Entwurfsversion einer
  freigegebenen Vorlage ohne Kategorierecht).
- PR 43 (REUSE) ist unfertig: drei Lizenztexte und die Zuordnung einiger Verzeichnisse fehlen.

## Reihenfolge

29, 27, 41, 42, 43, 44, 45, 40, 39, 37, 38, 28, 30, 31, 32, 33, 34, 36, 35, 46

PR 46 bis 52 kamen nach der Probe dazu und waren nicht Teil von ihr. PR 47 gehört nach PR 36, PR 48 nach PR 40; PR 46 und 49 bis 52 bauen direkt auf `main` auf.

PR 36 baut auf PR 34 auf, PR 38 auf PR 37: erst die Basis mergen, ohne Squash.

## Konflikte

Konflikte gab es nur in drei Sammeldateien, nicht im Code:

| Datei | ab PR | Lösung |
|---|---|---|
| `docs/offene-punkte/README.md` | 40 | alle Zeilen beider Seiten behalten |
| `docs/phase-7/README.md` | 39 | alle Zeilen beider Seiten behalten |
| `.github/workflows/moodle-ci.yml` | 28, 30 bis 33, 35 | Fassung aus PR 29 behalten; Matrixzeilen unten ergänzen |

## Matrixzeilen für die neuen Plugins

PR 29 führt die Matrix in `.github/moodle-matrix.txt`. Beim Mergen der PRs 28, 30 bis 33 und 35 die jeweils sechs Zeilen
dort anhängen, sonst bricht `plan-matrix.sh` ab. Mit allen 36 Zeilen lief `TIER=full` auf dem Gesamtstand durch (168 Jobs).

```text
local/ltqcalendar|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
local/ltqcalendar|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
local/ltqcalendar|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqcalendar|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
local/ltqcalendar|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqcalendar|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
report/ltqprogress|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
report/ltqprogress|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
report/ltqprogress|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
report/ltqprogress|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
report/ltqprogress|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
report/ltqprogress|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
local/ltqenrol|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
local/ltqenrol|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
local/ltqenrol|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqenrol|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
local/ltqenrol|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqenrol|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
local/ltqterms|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
local/ltqterms|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
local/ltqterms|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqterms|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
local/ltqterms|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqterms|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
local/ltqpaths|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
local/ltqpaths|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
local/ltqpaths|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqpaths|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
local/ltqpaths|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqpaths|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
local/ltqreports|MOODLE_501_STABLE|8.2|pgsql|theme/ltq local/ltqconsole
local/ltqreports|MOODLE_501_STABLE|8.4|mariadb|local/ltqconsole
local/ltqreports|MOODLE_502_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqreports|MOODLE_502_STABLE|8.4|mariadb|local/ltqconsole
local/ltqreports|MOODLE_503_STABLE|8.3|pgsql|theme/ltq local/ltqconsole
local/ltqreports|MOODLE_503_STABLE|8.4|mariadb|local/ltqconsole
```

## Auf dem Gesamtstand geprüft

- 210 geänderte PHP-Dateien ohne Syntaxfehler, keine doppelten Sprachschlüssel.
- Privacy-Prüfung: 28 Plugins, 0 Befunde.
- Versionsnummern: doppelt geändert nur `local_ltqaudit` (PR 34, 36) und `local_ltqconsole` (PR 37, 38), aufsteigend.

Nicht geprüft: PHPUnit, Behat, Barrierefreiheit, phpcs, Mustache-Lint, Grunt, Doku-Prüfung (`check_all.py`, lokal kein Python).

PR 53 baut auf PR 29 auf und kommt zuletzt, danach `php .github/scripts/check-signatures.php --update`. PR 54 baut auf `main` auf.
PR 55 baut auf PR 29 auf.

## Nachtrag 2026-12-23: PR 54 bis 61

- PR 54, 56, 58, 59, 60 und 61 bauen auf `main` auf, PR 55 auf PR 29, PR 57 auf PR 40.
- PR 59 erhöht `theme_ltq` auf 0.5.0; Versionsnummer mit dem Theme-Zweig zur Deinstallation abgleichen.
- PR 60 prüft Signaturen der Erweiterungspunkte: nach PRs mit geänderten Hooks oder Web Services `php docs/tools/check_extension_points.php --update` und die Entwicklerseite nachführen.
- PR 58 und PR 59, 61 ergänzen Sprachdateien und CHANGES; Konflikte dort beidseitig übernehmen.
- PR 37: AMD-Quellkarte am 2026-12-24 mit `grunt amd` neu erzeugt (Commit 3bbf870); aus dem Build kommt kein Hindernis mehr.
- PR 60 zusammen mit PR 29: die sechs Zeilen für `../devkit/local/ltqexample` aus `moodle-ci.yml` in `.github/moodle-matrix.txt` übernehmen und den Schritt `php docs/tools/check_extension_points.php` in den Job `docs` setzen.
- Nach PR 53 im Skript `check_extension_points.php` den Vergleich der Web-Service-Parameter und Rückgaben entfernen; dafür ist dann allein `check-signatures.php` zuständig.
- Probe vom 2026-12-23 mit allen 35 offenen PRs: Konflikte außerhalb der Doku nur in `moodle-ci.yml` und `TESTING.md`. Danach schlagen beide Signaturprüfungen erwartungsgemäß an (neue Funktionen aus PR 28, 30, 33 und 37, neue Feldbeschreibungen aus PR 50): beide Skripte einmal mit `--update` ausführen.
- PR 62 baut auf PR 29 auf, PR 63 auf PR 34, PR 64 auf `main`. PR 63 hat die Version 2026122308; beim Zusammenführen mit PR 36 muss die Version höher bleiben, sonst entfällt dessen Upgrade-Schritt. PR 62 bis 64 waren nicht Teil der Probe-Zusammenführung.
- Zweite Probe mit allen 38 offenen PRs: zusätzlich Konflikte in `TESTING.md` (PR 55, PR 62) und zwischen PR 63 und PR 36 in `local_ltqaudit` (`db/upgrade.php`, `version.php`, `CHANGES.md`, `README.md`). In `upgrade.php` beide Schritte nacheinander behalten (2026122306, dann 2026122308, je mit eigener schließender Klammer), Version 2026122308.

## Nachtrag 2026-12-23: weitere Zweige

- PR 65 (`ci/inline-skript-pruefung`) und PR 66 (`ci/gestaltungs-pruefungen`) bauen auf PR 29 auf. Beide ergänzen je einen Schritt im Job `docs` von `moodle-ci.yml`; beide Schritte behalten.
- PR 67 (`feature/berichts-datenquellen`) baut auf PR 34 auf. Version von `local_ltqaudit` dort 2026122310: beim Zusammenführen mit PR 36 und PR 63 diese höchste Nummer behalten und die Upgrade-Schritte 2026122306 und 2026122308 beide übernehmen. Eine Instanz, die vorher nur diesen Zweig installiert hat, führt diese Schritte nicht aus und muss neu aufgesetzt werden.
- PR 68 (`feature/login-hintergrund`) und PR 69 (`feature/kursseite-ausgabepunkt`) bauen auf `main` auf. Zusammen mit PR 59 erhöhen sie `theme_ltq`: nach dem Zusammenführen eine neue Version setzen, die höher ist als alle beteiligten (mindestens 2026122303), und die CHANGES-Abschnitte zu 0.5.0 vereinen. In `core_renderer::main_content()` die Zeile mit `ltq_add_course_region()` und den Lernpfad-Teil beide behalten.
- PR 64 enthält zusätzlich die vorgezogene Prüfung des Funktionsschlüssels in `local_ltqbuilder`, `local_ltqcontent` und `tool_ltqexport`.
- PR 65 bis 69 waren nicht Teil der beiden Probe-Zusammenführungen aller PRs.
- Prüfung vom 2026-12-24 mit `check-inline-script.php` (PR 65) und `check-design.php` (PR 66) auf den Ständen aller 43 offenen PRs ohne Dependabot: keine Befunde. Theme-CSS 27507 bis 27654 von 32768 Byte, Theme-JavaScript 9799 von 12288 Byte (gzip).
- Probe-Zusammenführung der Theme-Zweige auf `main` (PR 41, 42, 59, 64, 68, 69): keine Befunde, 27645 Byte CSS und 9799 Byte JavaScript. Konflikte in `theme_ltq` in `CHANGES.md` und `version.php` (ab PR 68) und in `core_renderer.php` (PR 69); dort auch die Methoden `ltq_learning_path()` und `ltq_add_course_region()` beide behalten.
- Die Größenprüfung misst nur SCSS, CSS und JavaScript aus Dateien. CSS, das PHP erzeugt (zum Beispiel das Login-Hintergrundbild aus PR 68), zählt nicht mit. PHPUnit und Behat sind dabei nicht gelaufen.
- PR 70 (`feature/kurs-ankuendigung`), 71 (`feature/setup-assistent`), 72 (`feature/login-sso-oben`), 73 (`test/deinstallation-metrics-presets`) und 74 (`test/tastaturszenarien`) bauen auf `main` auf und waren in keiner Probe-Zusammenführung. PR 70 und 72 erhöhen `theme_ltq` (gemeinsame neue Version nach dem Zusammenführen höher als 2026122400). Vor dem Merge von PR 37 oder 38 deren Versionsnummern und Upgrade-Schritte von `local_ltqconsole` über 2026122400 heben, sonst entfallen sie, wenn PR 71 vorher eingespielt wurde. Beide Prüfungen aus PR 65 und 66 melden auf den Ständen von PR 70 bis 74 keine Befunde.
