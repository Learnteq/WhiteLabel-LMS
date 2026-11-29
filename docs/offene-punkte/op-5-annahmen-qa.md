# OP-5.QA-05, OP-5.QA-07: Annahmen der Qualitätssicherung geprüft

Stand: 2026-11-23 · Status: Desk-Prüfung abgeschlossen, Messungen und Pilot in Phase 7 offen · Bezug: ADR-0023, ADR-0012, ADR-0019, [Qualität und CI](../phase-5/06-qualitaet-und-ci.md) Abschnitte 2, 11, 14, 15 und 18, [SaaS und Betrieb](../phase-5/04-saas-und-betrieb.md) Abschnitt 2, US-E29-006, US-E23-010, US-E23-014

## Methode und Quellenlage

- **Moodle-Kern:** github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main, Stand der Zweige 2026-11-12 (Stable-Zweige) bzw. 2026-11-17 (main). Ausgewertet: alle Dateien unter `.github/workflows/`, `environment.xml`, `composer.json`, `setuplib.php`, Commit-Historie seit 2025-03 nach Hinweisen auf PHP 8.5, Quellcode der Zwischenspeicherung im Quiz. Eine `.gitlab-ci.yml` oder eigene Docker-Images enthält der Kern auf keinem dieser Zweige [F].
- **moodle-plugin-ci:** github.com/moodlehq/moodle-plugin-ci, Standardzweig am 2026-11-23 (Tags bis 4.5.13), Pfade docs/CHANGELOG.md, README.md, docs/index.md, composer.json, gha.dist.yml, .github/workflows/test.yml, src/Command/InstallCommand.php.
- **Lizenzen der Testwerkzeuge:** Lizenzdatei bzw. Paketangabe im Standardzweig des jeweiligen Repositorys, abgerufen am 2026-11-23 über raw.githubusercontent.com.
- **Gesperrte Quellen:** Release Notes und Entwicklerdokumentation von Moodle (moodle.org, docs.moodle.org, moodledev.io, tracker.moodle.org) waren nicht abrufbar. Aussagen daraus stammen nur aus Suchergebnissen und sind als solche gekennzeichnet.
- **Forgejo:** Dokumentation unter forgejo.org nur über Suchergebnisse (Seite „Forgejo Actions | GitHub Actions“, Versionen 11 bis 17); nicht direkt abgerufen.

## Ergebnis in Kürze

1. **A-Q03 bestätigt (im Kern):** Höchste in der Kern-CI getestete PHP-Version ist auf allen Zweigen 5.0 bis 5.3 und main 8.4. PHP 8.5 wird nirgends getestet, aber 5.3 und main enthalten bereits einzelne Anpassungen für PHP 8.5.
2. **A-Q04 bestätigt:** Die Zwischenspeicherung schickt das ganze Formular per POST an `autosave.ajax.php`, jedoch nur nach einer Änderung und frühestens `quiz/autosaveperiod` Sekunden (Standard 60) nach dieser Änderung.
3. **A-Q06 bestätigt:** Alle Lizenzangaben in 06, Abschnitt 15, stimmen mit der Lizenzdatei überein; das REUSE-Tool ist als Mischausdruck präzisiert.
4. **A-Q01 teilweise gestützt:** Die eigene CI von moodle-plugin-ci installiert 5.0, 5.1 und 5.2 auf PostgreSQL 17. Für MariaDB 11.4 auf 5.0 bis 5.2 gibt es keinen Beleg.
5. **A-Q05 präzisiert:** Forgejo Actions ist laut Projektdokumentation nicht vollständig kompatibel mit GitHub Actions; Dienste-Container nur mit Docker-Backend. Kleine Anpassungen der Workflows sind zu erwarten.
6. **A-Q02 und A-Q07** sind am Schreibtisch nicht prüfbar und bleiben bis Phase 7 bzw. zum ersten Release offen.
7. **OP-5.QA-05 Empfehlung:** PHP 8.4 auf allen Zweigen 5.0 bis 5.3 im SaaS-Betrieb. Die Matrix muss dafür nicht geändert werden.
8. **moodle-plugin-ci** unterstützt 5.0 bis 5.3 (aktuelle Version 4.5.13), PHP ab 7.4 ohne Obergrenze und die Datenbanktypen `pgsql`, `mariadb` und `mysqli`; die eigene CI des Werkzeugs prüft 5.0 bis 5.3 aber nur mit PHP 8.4 und PostgreSQL 17.

## 1 Annahmen A-Q01 bis A-Q07

| ID | Annahme (06, Abschnitt 18) | Ergebnis | Beleg |
|---|---|---|---|
| A-Q01 | 5.0 bis 5.2 laufen mit PostgreSQL 17 und MariaDB 11.4 fehlerfrei | **teilweise gestützt, bleibt offen.** Die Kern-CI fährt PostgreSQL weiterhin nur in der Mindestversion des Zweigs (14, 15, 16, 17) [F]. Die eigene CI von moodle-plugin-ci installiert die Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main mit PHP 8.4 auf dem Dienst `postgres:17` und führt dort PHPUnit und Behat eines Testplugins aus [F]. Ob diese Läufe grün sind, ist ohne Zugriff auf die Laufergebnisse nicht belegt (Annahme: grün, weil der Zweig veröffentlicht wird). Für MariaDB 11.4 auf 5.0 bis 5.2 gibt es keinen Beleg; der Changelog empfiehlt MariaDB 11 nur mit Blick auf 5.3. Prüfung im ersten Nachtlauf bleibt nötig. | github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad .github/workflows/push.yml; github.com/moodlehq/moodle-plugin-ci, Standardzweig, Pfad .github/workflows/test.yml (Matrix mit `moodle-branch` MOODLE_500_STABLE bis main, `DB: 'pgsql'`); ebenda, Pfad docs/CHANGELOG.md, Version 4.5.11 |
| A-Q02 | Ein Job von Ring 1 dauert im Mittel höchstens 18 Minuten | **offen.** Weder Kern noch Werkzeug veröffentlichen Laufzeiten im Quelltext. Prüfung mit der Pilotkomponente `local_ltqconsole` in Phase 7. | keine Quelle |
| A-Q03 | PHP 8.5 ist für 5.0 bis 5.3 nicht offiziell unterstützt; der Kern belegt nur 8.4 als höchste Version | **im Kern bestätigt.** Abschnitt 2 dieses Dokuments. Offizielle Release Notes waren nicht abrufbar. Ein Suchergebnis (französische Seite „Moodle et PHP“ auf docs.moodle.org) nennt die Unterstützung von PHP 8.5 als „in Arbeit“ unter MDL-84684 und erwartet sie für 5.2 und später; nicht direkt geprüft. | Abschnitt 2 |
| A-Q04 | Die Zwischenspeicherung schickt das Formular an `autosave.ajax.php`; das k6-Skript bildet diesen Ablauf nach | **bestätigt, mit Präzisierung.** Das YUI-Modul `moodle-mod_quiz-autosave` ruft `Y.io(AUTOSAVE_HANDLER, {method: 'POST', form: {id: this.form}})` mit `AUTOSAVE_HANDLER = M.cfg.wwwroot + '/mod/quiz/autosave.ajax.php'` auf [F]. Ausgelöst wird das nur, wenn sich ein Feld geändert hat (`dirty`); der Zeitgeber startet bei der ersten Änderung und speichert nach `delay` = `quiz/autosaveperiod` Sekunden [F]. `attempt.php` lädt das Modul nur, wenn `quiz/autosaveperiod` gesetzt ist; Standard ist 60 [F]. `autosave.ajax.php` verlangt `sesskey` und `attempt` und ruft `process_auto_save` auf [F]. Folge für das k6-Skript: eine Zwischenspeicherung je virtueller Teilnehmender 60 s nach einer Antwortänderung, nicht starr alle 60 s; das Lastmodell (eine Änderung je Seitenwechsel alle 45 s) erzeugt damit höchstens eine Zwischenspeicherung je Minute. Ein Mitschnitt in Phase 7 bleibt sinnvoll für den genauen Request-Inhalt. | github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfade mod/quiz/yui/src/autosave/js/autosave.js, mod/quiz/attempt.php (Zeilen 101 bis 106), mod/quiz/settings.php (Zeilen 92 bis 93); Zweig MOODLE_503_STABLE, dieselben Pfade unter public/ sowie public/mod/quiz/autosave.ajax.php |
| A-Q05 | Forgejo Actions führt die Workflow-Syntax von moodle-plugin-ci ohne wesentliche Anpassung aus | **präzisiert, bleibt offen.** Laut Forgejo-Dokumentation (Suchergebnis) ist Forgejo Actions „nicht darauf ausgelegt, kompatibel zu sein“, kleine Anpassungen seien beim Umzug wahrscheinlich; Dienste-Container (Datenbanken) gibt es nur mit dem Docker-Backend, nicht mit LXC; das Standard-Image ist Debian mit Node.js statt Ubuntu. Die Vorlage von moodle-plugin-ci nutzt Dienste-Container mit bedingtem Image (`${{ matrix.database == 'pgsql' && 'postgres:17' \|\| '' }}`) und die Action `shivammathur/setup-php@v2` [F]. Beides ist im Pilot ausdrücklich zu prüfen: leeres Dienst-Image, Bezug externer Actions über einen Spiegel in DE, Runner-Image mit Ubuntu-Basis. | github.com/moodlehq/moodle-plugin-ci, Standardzweig, Pfad gha.dist.yml; forgejo.org, Seite „Forgejo Actions \| GitHub Actions“ (nur Suchergebnis) |
| A-Q06 | Lizenzangaben der CI-Werkzeuge laut Projektseiten | **bestätigt.** Abschnitt 4. | Abschnitt 4 |
| A-Q07 | Personenzahlen und Dauer der manuellen Prüfungen je Hauptrelease | **offen.** Erfahrungswert erst nach dem ersten Release; hängt an OP-5.QA-06 (Entscheidung Auftraggeber). | keine Quelle |

## 2 PHP-Versionen in der Kern-CI (OP-5.QA-05)

### 2.1 Getestete Versionen je Zweig

| Zweig | `push.yml` (PHPUnit): MySQL 8.4 mit | `push.yml`: PostgreSQL mit | `windows.yml` | `web-installer-test.yml` | `onebyone.yml` | `composed.yml` |
|---|---|---|---|---|---|---|
| 5.0 | PHP 8.2 | PHP 8.4, PostgreSQL 14 | PHP 8.2 und 8.4 | PHP 8.2, 8.4 | PHP 8.4, PostgreSQL 14 | nicht vorhanden |
| 5.1 | PHP 8.2 | PHP 8.4, PostgreSQL 15 | PHP 8.2 und 8.4 | PHP 8.2, 8.4 | PHP 8.4, PostgreSQL 14 | nicht vorhanden |
| 5.2 | PHP 8.3 | PHP 8.4, PostgreSQL 16 | PHP 8.3 und 8.4 | PHP 8.3, 8.4 | PHP 8.4, PostgreSQL 16 | wie `push.yml` |
| 5.3 | PHP 8.3 | PHP 8.4, PostgreSQL 17 | PHP 8.3 und 8.4 | PHP 8.3, 8.4 | PHP 8.4, PostgreSQL 17 | wie `push.yml` |
| main | PHP 8.3 | PHP 8.4, PostgreSQL 17 | PHP 8.3 und 8.4 | PHP 8.3, 8.4 | PHP 8.4, PostgreSQL 17 | wie `push.yml` |

Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main, Pfade .github/workflows/push.yml, windows.yml, web-installer-test.yml, onebyone.yml, composed.yml [F]. `push.yml` kommentiert die Matrix mit „MySQL builds always run with the lowest PHP supported version. PostgreSQL builds always run with the highest PHP supported version.“ und setzt `env: php: 8.4` für die übrigen Jobs [F]. main hat zusätzlich `analysis.yaml` (PHP 8.3) und `windows-rector.yml` (PHP 8.4). Keine Datei des Kerns nennt PHP 8.5 als Testversion [F].

### 2.2 Offiziell unterstützte Höchstversion

- `environment.xml` kennt je Version nur `<PHP version="..." level="required">` als Untergrenze: 8.2.0 für 5.0 und 5.1, 8.3.0 für 5.2 und 5.3 [F]; keine Obergrenze, kein Eintrag zu PHP 8.5 (github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad admin/environment.xml; Zweige MOODLE_501_STABLE bis MOODLE_503_STABLE und main, Pfad public/admin/environment.xml).
- `composer.json`: `"php": ">=8.2.0"` (5.0, 5.1), `">=8.3.0"` (5.2, 5.3, main), kein `config.platform` [F].
- `setuplib.php`: einzige Versionsweiche `PHP_VERSION_ID < 80118 || (PHP_VERSION_ID >= 80200 && PHP_VERSION_ID < 80205)` für PHP-FPM, keine Obergrenze [F] (Zweig MOODLE_500_STABLE, Pfad lib/setuplib.php; Zweig MOODLE_503_STABLE, Pfad public/lib/setuplib.php).
- **Ergebnis:** Der Quelltext setzt keine technische Obergrenze. Als höchste unterstützte Version belegt der Kern nur über seine CI PHP 8.4, auf allen Zweigen 5.0 bis 5.3 [F].

### 2.3 Vorbereitung auf PHP 8.5

| Commit | Inhalt | Zweige |
|---|---|---|
| MDL-86462 (6dc5fbe1724) | Guzzle 7.10.0 und weitere Bibliotheken; Commit-Text: „The updates add support for PHP 8.5.“ | MOODLE_502_STABLE, MOODLE_503_STABLE, main |
| MDL-89015 (afa82a4f2d1) | nicht kanonische Typumwandlungen ersetzt, weil PHP 8.5 sie als veraltet markiert | MOODLE_503_STABLE, main |
| MDL-89723 (afc0c4c147e bzw. 8683cce19fd) | „PHP 8.5 setlocale needs string '0'“ | MOODLE_503_STABLE, main |

Beleg: Commit-Historie der genannten Zweige [F]. In MOODLE_500_STABLE und MOODLE_501_STABLE findet sich kein Commit mit Bezug auf PHP 8.5. Folge: 5.3 bereitet PHP 8.5 vor, ist aber nicht dafür freigegeben; 5.0 und 5.1 werden PHP 8.5 voraussichtlich nicht erhalten (Annahme).

### 2.4 Lebenszyklus von PHP

Laut php.net, Seite „Supported Versions“ (nur als Suchergebnis eingesehen, nicht direkt abrufbar): Sicherheitsunterstützung für PHP 8.2 bis 31.12.2026, für PHP 8.3 bis 31.12.2027, für PHP 8.4 bis 31.12.2028; aktive Unterstützung für PHP 8.4 bis 31.12.2026. Vor einer Festlegung an der Originalseite bestätigen.

### 2.5 Empfehlung für den SaaS-Betrieb [E]

| Zweig | PHP im SaaS | Begründung |
|---|---|---|
| 5.0 | 8.4 | höchste in der Kern-CI getestete Version, dort mit PostgreSQL getestet; PHP 8.2 endet am 31.12.2026. Gilt nur, solange 5.0 in der Matrix bleibt: Der Kern erhält seit dem 5. Oktober 2026 keine Sicherheitsfixes mehr ([Produktentscheide](op-5-produktentscheide.md), Abschnitt 5, OP-5.MA-04) |
| 5.1 | 8.4 | wie 5.0 |
| 5.2 | 8.4 | höchste getestete Version; 8.3 hat ein Jahr kürzere Sicherheitsunterstützung |
| 5.3 | 8.4 | höchste getestete Version; Wechsel auf 8.5 erst, wenn die Kern-CI von 5.3 PHP 8.5 als höchste Version führt |

Begründung im Ganzen: Ein einheitliches Basis-Image vereinfacht Builds, Scans und Patches; 8.4 ist die einzige Version, die der Kern auf allen vier Zweigen testet, und die Kern-CI fährt sie gerade mit PostgreSQL, der Datenbank des Betriebs. Weil Images je Moodle-Version gebaut werden ([SaaS und Betrieb](../phase-5/04-saas-und-betrieb.md), Abschnitt 2), kann ein Zweig später allein auf 8.5 wechseln.

Folgen für die Matrix:

- Die Betriebskombination „Zweig x PHP 8.4 x PostgreSQL 17“ ist bereits Pflichtjob in Ring 1 (06, Abschnitt 3.2). Keine Änderung nötig.
- PHP 8.2 und 8.3 bleiben in der Matrix, weil US-E29-006 alle unterstützten Versionen verlangt (Selbstbetrieb und Managed-Instanzen). Nach dem 31.12.2026 läuft PHP 8.2 ohne Sicherheitsunterstützung; die Jobs mit 8.2 bleiben, solange `environment.xml` 8.2 als Untergrenze für 5.0 und 5.1 führt; Kundinnen und Kunden mit Selbstbetrieb erhalten einen Hinweis. Gibt der Auftraggeber die Empfehlung zu OP-5.MA-04 frei (5.0 verlässt die Matrix, 5.1 spätestens mit Ende seiner Sicherheitspflege am 19. April 2027), entfallen die Jobs mit PHP 8.2 mit dem Ausscheiden von 5.1 ([Produktentscheide](op-5-produktentscheide.md), Abschnitt 5.3).
- Der Frühwarnjob PHP 8.5 (Ring 2) bleibt auf 5.3. Führt die Kern-CI eines Zweigs PHP 8.5 als höchste Version, wird 8.5 dort über den wöchentlichen Abgleich (06, Abschnitt 3.4) zuerst N, nach 14 Tagen grün P; der SaaS-Wechsel folgt danach.
- Der wöchentliche Abgleich gegen die Kern-CI sollte zusätzlich `windows.yml` und `web-installer-test.yml` lesen, weil beide die PHP-Spanne je Zweig ebenfalls nennen (Vorschlag, keine Änderung an 06 ohne Auftrag).

## 3 moodle-plugin-ci: Zweige, PHP und Datenbanken

| Prüfpunkt | Ergebnis | Beleg |
|---|---|---|
| Aktuelle Version | 4.5.13 vom 2026-11-23; 4.5.12 vom 2026-11-22 bringt `--colourmode` für den Befehl `behat` (laut Changelog für Themes mit Farbmodi „like Boost from Moodle 5.3 onwards“), `--log-junit` und `--coverage-cobertura` für `phpunit`. 06 und ADR-0023 zitieren Tag 4.5.11 (Abruf 2026-11-14); die dort genannten Fakten bleiben richtig. | docs/CHANGELOG.md, Standardzweig; Tags per `git ls-remote` |
| Moodle 5.0 bis 5.3 | unterstützt: eigene CI prüft MOODLE_500_STABLE, MOODLE_501_STABLE, MOODLE_502_STABLE, MOODLE_503_STABLE und main; `public/`-Struktur ab 4.5.8 (MDL-83424); `--colourmode dark` nur ab 5.3 (Bedingung im Workflow schließt 5.0 bis 5.2 aus) | .github/workflows/test.yml; docs/CHANGELOG.md |
| Allgemeine Anforderung | „The requirements for Version 4 are PHP 7.4 or later and Moodle 3.8.3 or later.“ | docs/index.md |
| PHP 8.2, 8.3, 8.4 | zulässig: `composer.json` verlangt `"php": ">=7.4"`, ohne Obergrenze; Changelog 4.5.7: „Allow to run with PHP 8.4 (supported in Moodle 5.0)“. Die eigene CI prüft 5.0 bis 5.3 nur mit PHP 8.4; PHP 8.2 und 8.3 nur auf älteren Zweigen (4.2 bis 4.5). | composer.json; docs/CHANGELOG.md; .github/workflows/test.yml |
| PHP 8.5 | keine Aussage im Werkzeug; nicht getestet | ebenda |
| Datenbanken | Typen `mysqli`, `pgsql`, `mariadb` (Option `--db-type`); keine Versionsprüfung im Werkzeug; Vorlage nutzt `postgres:17` und `mariadb:11`; Changelog empfiehlt PostgreSQL 17 und MariaDB 11 für 5.3 | src/Command/InstallCommand.php; src/Installer/Database/; gha.dist.yml; docs/CHANGELOG.md 4.5.11 |
| Abdeckung in der eigenen CI des Werkzeugs | nur PostgreSQL 17; MariaDB und MySQL werden dort nicht geprüft | .github/workflows/test.yml |

Folge: Das Werkzeug trägt die Matrix aus 06 (5.0 bis 5.3, PHP 8.2 bis 8.4, PostgreSQL, MariaDB, MySQL). Die Kombinationen außer „PHP 8.4 x PostgreSQL 17“ sind in der CI des Werkzeugs selbst nicht abgedeckt; Fehler des Werkzeugs dort zeigen sich erst im eigenen Ring 1 (Annahme: geringes Risiko, weil das Werkzeug Datenbank und PHP-Version nur an den Kern durchreicht). Empfehlung [E]: Version in `ltq-ci` fest auf 4.5.13 setzen und Aktualisierungen über Pull Request mit vollem Ring-1-Lauf einführen.

## 4 Lizenzen der Testwerkzeuge (06, Abschnitt 15)

| Werkzeug | Repository (GitHub) | Lizenz laut Lizenzdatei bzw. Paketangabe | Befund |
|---|---|---|---|
| Playwright | microsoft/playwright | Apache-2.0 | wie dokumentiert |
| Lighthouse CI | GoogleChrome/lighthouse-ci | Apache-2.0 | wie dokumentiert |
| k6 | grafana/k6 (`LICENSE.md`) | AGPL-3.0 | wie dokumentiert |
| OWASP ZAP | zaproxy/zaproxy | Apache-2.0 | wie dokumentiert |
| Psalm | vimeo/psalm | MIT | wie dokumentiert |
| Syft, Grype | anchore/syft, anchore/grype | Apache-2.0 | wie dokumentiert |
| Trivy | aquasecurity/trivy | Apache-2.0 | wie dokumentiert |
| REUSE-Tool | fsfe/reuse-tool (`pyproject.toml`) | „Apache-2.0 AND CC0-1.0 AND CC-BY-SA-4.0 AND GPL-3.0-or-later“, Quellcode GPL-3.0-or-later | präzisiert: Mischausdruck |
| ScanCode Toolkit | aboutcode-org/scancode-toolkit (`NOTICE`) | Apache-2.0 für Software, CC-BY-4.0 für Lizenzdaten | wie dokumentiert |
| moodle-plugin-ci | moodlehq/moodle-plugin-ci | GPL Version 3 | wie dokumentiert |

Abgleich mit [OP-5 Annahmen des Betriebs](op-5-annahmen-betrieb.md), Abschnitt 1.2: keine Abweichung.

## 5 Verbleibende offene Fragen

1. A-Q01: MariaDB 11.4 und PostgreSQL 17 auf 5.0 bis 5.2 im ersten Nachtlauf (Phase 7).
2. A-Q02: Laufzeit je Ring-1-Job mit der Pilotkomponente (Phase 7).
3. A-Q05: Pilot auf Forgejo Actions mit Docker-Backend, leerem Dienst-Image und gespiegelten Actions (Phase 7).
4. A-Q07: Personenzahlen und Dauer manueller Prüfungen nach dem ersten Release; hängt an OP-5.QA-06.
5. A-Q03: Abgleich mit den offiziellen Release Notes von Moodle, sobald moodle.org und moodledev.io erreichbar sind; Stand von MDL-84684.
6. OP-5.QA-05: Festlegung durch DevOps; Lebenszyklusdaten von PHP an php.net bestätigen.
