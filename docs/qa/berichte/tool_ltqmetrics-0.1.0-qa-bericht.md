# QA-Bericht tool_ltqmetrics 0.1.0

- Release: `tool_ltqmetrics` 0.1.0 (Version 2026120400, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 6, Schritt 3a (Metrik-Endpunkt, Sammler, Hook, Verwaltung, CLI), kein Release · Datum: 2026-12-01
- Umfang: `moodle/admin/tool/ltqmetrics` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `admin/tool/ltqmetrics`), Dokumente Gesamtarchitektur Abschnitt 4.1 (Abhängigkeit weich), 05 Risiko M10, 07 Abschnitt 8.4 (Änderung 2026-12-01, Tabelle auf Stand der Umsetzung), Phase 7, Register offener Punkte; Anhang mit Prüfskripten `docs/qa/berichte/anhang/tool_ltqmetrics-0.1.0/`; Stories US-E23-001 (Teil Instanzkennzahlen), US-E23-006 (Teil Versionen je Instanz)
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, `promtool check metrics` (Prometheus aus Quellen gebaut), Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq` (Hell und Dunkel); interner Listener lokal nachgestellt mit dem eingebauten PHP-Server und einem Router, der dieselben Server-Variablen setzt wie der nginx-Block im README (nginx war in der Arbeitsumgebung nicht verfügbar); Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security-Review mit Probe-Tests, QA-Review mit Playwright und Lastdaten), Entwicklung (Reparatur und Nachtest Runde 2), Produktleitung (Freigabe)

## 1 Zusammenfassung

Freigabe: Merge und Vorabversion (Alpha) aus QA-Sicht möglich, sobald der CI-Lauf grün ist (OP-7.M02); für den Betrieb in der Plattform zusätzlich interner Listener, Sperre im öffentlichen Server-Block und NetworkPolicy mit Plattform-Test (OP-7.M01); kein Produktiv-Release · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 · Runde 1: 21 Befunde aus zwei Reviews (8 Security, 13 QA), nach Zusammenführen der Duplikate 17 (0 kritisch, 1 hoch, 6 mittel, 10 niedrig), alle in Runde 2 behoben; bei QA-M0.1.0-013 ist der Prozesstest der CLI in der CI zurückgestellt (lokal als Prozess geprüft, OP-7.M04)

Der hohe Befund ist behoben. Der Kern leitet Anfragen, deren Host nicht zu `wwwroot` passt, vor dem Plugin mit 303 um; das lässt sich im Plugin nicht ändern, ohne Kerndateien anzufassen. Der Abruf läuft deshalb über einen internen Listener des Web-Pods auf einem eigenen Metrik-Port, der den Host von `wwwroot` setzt (QA-M0.1.0-001). Dazu kommen die NetworkPolicy nur auf diesen Port, die Sperre des Pfads im öffentlichen Server-Block und die neue Einstellung `listeneronly`, mit der das Plugin nur Anfragen über den Listener beantwortet (QA-M0.1.0-002). Nachgestellt mit `Host: moodle-web.instance-abc.svc`: über den öffentlichen Webserver weiterhin 303 (Kern), über den Listener 200 mit gültigen Metriken; Pfadvarianten am Listener 404; mit `listeneronly` über den öffentlichen Webserver 404, auch mit gefälschtem Header. Weitere Kernpunkte: aktive Konten nur noch stündlich und ab fünf Konten (QA-M0.1.0-003), Inventar aller Zusatz-Plugins für den CVE-Abgleich (QA-M0.1.0-004), Ausgaben von Sammlern und Beiträgern verderben weder HTTP-Antwort noch CLI und JSON (QA-M0.1.0-006), Diagnose bei 320 Pixel Breite ohne waagerechtes Scrollen und ohne axe-Verstoß (QA-M0.1.0-007), Header `Authorization` unter Apache (QA-M0.1.0-008), Reihenfolge 404, 403, 401 vor 405 und 503 (QA-M0.1.0-009), Rotation mit zwei Tokens und Zähler abgewiesener Abrufe (QA-M0.1.0-010).

Kennzahlen Runde 1 zu Runde 2: PHPUnit `tool_ltqmetrics` 36 zu 48 Tests (394 zu 541 Assertions, 1 Test lokal übersprungen, weil der Superuser jede Datei lesen kann; läuft in der CI); jede Behebung mit Gegenprobe: Mit zurückgenommener Änderung schlagen 8 der neuen Tests fehl (Abschnitt 4). Regression `local_ltqconsole` 81/447, `tool_ltqpresets` 93/1.002, `theme_ltq` 139/2.172, `local_ltqbuilder` 210/1.349 unverändert grün. Behat ohne JavaScript 10 Szenarien (83 zu 88 Schritte), Dry-Run 11 zu 12 Szenarien (94 zu 106 Schritte), 0 undefiniert. phpcs moodle-extra 0 Fehler, 0 Warnungen. `promtool check metrics` ohne Meldung (25 Familien, 64 Reihen). axe in Boost, `theme_ltq` Hell und Dunkel bei 1280, 375 und 320 Pixel: 0 Verstöße auf Einstellungen und Diagnose (21 Läufe). curl 21 Fälle, Listener 11 Fälle wie erwartet. Antwortzeit mit 1 Million Konten bei leerem Cache p95 305 ms, gefüllt p95 16 ms (Budget 500 ms). Frische Deinstallation und Installation auf der Entwicklungs-Site ohne Fehler. Sprachdateien je 63 Schlüssel, identisch und sortiert. `check_all.py` ohne Befund.

Entscheidung zur Abhängigkeit (unverändert, von beiden Reviews bestätigt): weich statt „hart: console“. Der Endpunkt braucht von der Konsole nur die Flag-Werte und muss gerade dann antworten, wenn die Konsole fehlt oder gestört ist. Deshalb laufen die MariaDB-Einträge der CI ohne Zusatz-Plugins.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 2. Kennzahlen der Runde 1 in Klammern.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Format, Familien, jeder Sammler mit Testdaten relativ zum Ausgangszustand; neu: aktive Konten je Stunde und Mindestgruppe, Plugin-Inventar mit Zusatz-Plugins, Quelle und Grenze, Upgrade ausstehend über Feature Detection, Registry mit Ausgabe eines Sammlers (auch verschachtelter Puffer), kurzer Zwischenspeicherung von Fehlschlägen, Hinweisen und Zähler abgewiesener Abrufe | grün | 48 Tests, 541 Assertions, 1 übersprungen (36, 394) | `vendor/bin/phpunit --testsuite tool_ltqmetrics_testsuite` |
| Integration | Token (neu: zwei Zeilen, drei Zeilen, ungültige zweite Zeile, ohne Leserecht), Header aus `getallheaders()`, Erlaubnisliste, Reihenfolge der Antworten mit Upgrade, `listeneronly`, 500 bei unerwartetem Fehler; Hook (neu: Label-Namen als Teil längerer Namen, Werte mit Leerraum, Namen der Plattform nur von `local_ltqplatform`, Beiträger mit `echo`, keine Ausgabe bei abgewiesenen Werten), CLI (neu: Hinweise auf stderr und im JSON, Exit-Code 0), keine Personendaten, Privacy; Regression Konsole, Presets, Theme, Builder | grün | Regression `local_ltqconsole` 81/447, `tool_ltqpresets` 93/1.002, `theme_ltq` 139/2.172, `local_ltqbuilder` 210/1.349 (unverändert) | `--testsuite local_ltqconsole_testsuite`, `tool_ltqpresets_testsuite`, `theme_ltq_testsuite`, `local_ltqbuilder_testsuite` |
| End-to-End | Behat ohne JavaScript: Einstellungen (neu: Standardwert von `listeneronly`, Fehlermeldung des Kerns und unveränderter Wert bei ungültigem Netz), Endpunkt per HTTP, Diagnose, Zugriff verweigert; mit JavaScript (CI): axe auf Einstellungen und Diagnose, neu bei 320 Pixel mit Prüfung auf waagerechtes Scrollen; curl gegen die Entwicklungs-Site (Abschnitt 2.1), interner Listener (Abschnitt 2.3), CLI als Prozess (Abschnitt 2.4); frische Deinstallation und Installation | grün ohne JavaScript, JavaScript in CI | 10 Szenarien, 88 Schritte (10, 83); Dry-Run 12 Szenarien, 106 Schritte, 0 undefiniert (11, 94); curl 21 Fälle, Listener 11 Fälle; CLI 6 Aufrufe | `vendor/bin/behat --tags="@tool_ltqmetrics&&~@javascript"`, `--dry-run`; `anhang/tool_ltqmetrics-0.1.0/listener-test.sh` |
| Performance | Antwortzeit bei leerem und gefülltem Cache mit erzeugten Testdaten, Abfragepläne; neu: Messskript und Datengenerator im Repository | grün | Budget 500 ms eingehalten (Abschnitt 2.2) | `anhang/tool_ltqmetrics-0.1.0/perf.sh`, `perf-data.php` |
| Sicherheit und Barrierefreiheit | Wiederholung der Probe-Tests aus den Reviews: abweichender Host, Pfadvarianten, gefälschte Header, Reihenfolge der Statuscodes ohne Token, Upgrade, Rotation; Datenschutz der aktiven Konten; axe mit WCAG 2.2 A und AA, Section 508, ARIA, Orientierung, Tastatur | grün | 0 Preisgabe des Zustands ohne Token (404/403/401 vor 405/503); axe 21 Läufe, 0 Verstöße (9, 0); Diagnose bei 320 und 375 Pixel ohne waagerechtes Scrollen (vorher 582 Pixel breit); 15 Tabulatorschritte bis „Collect all values again“, sichtbarer Fokus; Vorschau nach 19 weiteren Schritten fokussiert, mit Pfeiltasten scrollbar | `design/screenshots/metrics-diagnostics-*.png` |

### 2.1 Endpunkt per HTTP (Entwicklungs-Site, curl, Runde 2)

Token-Datei mit zwei Zeilen (aktuell und nächstes Token). Alle Fehlerantworten ohne Inhalt, alle Antworten des Plugins mit `Cache-Control: no-store` und ohne `Set-Cookie`.

| Fall | erwartet | Ergebnis |
|---|---|---|
| ausgeschaltet, Token gesendet | 404 | 404, 0 Byte |
| ausgeschaltet, POST ohne Token | 404 | 404, 0 Byte (Runde 1: 405) |
| eingeschaltet, kein Token konfiguriert | 404 | 404, 0 Byte |
| Token-Datei nicht vorhanden | 404 | 404, 0 Byte |
| drei Zeilen in der Token-Datei | 404 | 404, 0 Byte |
| ohne Header | 401 | 401, 0 Byte |
| falsches Token | 401 | 401, 0 Byte |
| Basic mit dem Token als Passwort | 401 | 401, 0 Byte |
| Token als Parameter `?token=` | 401 | 401, 0 Byte |
| richtiges Token (Zeile 1) | 200, `text/plain; version=0.0.4` | 200, 7.170 Byte |
| nächstes Token (Zeile 2) | 200 | 200, 7.170 Byte |
| HEAD | 200 ohne Inhalt | 200, nur Header |
| POST ohne Token | 401 | 401 (Runde 1: 405) |
| OPTIONS ohne Token | 401 | 401 (Runde 1: 405) |
| POST mit Token | 405, `Allow: GET, HEAD` | 405 |
| außerhalb der Erlaubnisliste, POST ohne Token | 403 | 403 (Runde 1: 405) |
| außerhalb der Erlaubnisliste, Token, `X-Forwarded-For: 10.42.0.5` | 403 | 403 |
| in der Erlaubnisliste, Token | 200 | 200 |
| Upgrade läuft, ohne Token | 401 | 401 (Runde 1: 503) |
| Upgrade läuft, mit Token | 503, `Retry-After: 60` | 503 |
| Host weicht von `wwwroot` ab, Token, öffentlicher Webserver | 303 (Kern, HTML, ohne `no-store`) | 303, 1.519 Byte; erwartetes Verhalten des Kerns, Abruf über den Listener (Abschnitt 2.3) |

`promtool check metrics` ohne Meldung (Exit-Code 0): 25 Familien, 64 Reihen. `ltq_plugin_info` listet auf der Entwicklungs-Site fünf Plugins der Suite mit `source="suite"`, keine Zusatz-Plugins vorhanden; `ltq_plugin_info_truncated 0`.

### 2.2 Performance

Entwicklungs-Site mit eingebautem PHP-Server (ein Prozess), PostgreSQL 17 lokal. „Kalt“: vor jedem Abruf wird der Cache `tool_ltqmetrics/snapshot` geleert, alle Sammler laufen (auch die stündliche Zählung der aktiven Konten). „Warm“: Werte aus dem Cache. Testdaten mit `perf-data.php` (Konten `qaperf_*` mit Zugriffen über 60 Tage, Adhoc-Aufgaben), danach entfernt und `VACUUM ANALYZE`.

| Datenbestand | kalt p50 / p95 / max | warm p50 / p95 / max | Sammler `users` | Sammler `adhoc` | Sammler `plugins` |
|---|---|---|---|---|---|
| Ausgangszustand (4 Konten, 6 Adhoc-Aufgaben) | 41 / 59 / 59 ms (n=10) | 11 / 16 / 16 ms (n=50) | 4 ms | 2 ms | 17 ms |
| 200.004 Konten, 50.006 Adhoc-Aufgaben | 118 / 143 / 155 ms (n=20) | 12 / 15 / 20 ms (n=100) | 57 ms | 22 ms | 18 ms |
| 1.000.004 Konten, 50.006 Adhoc-Aufgaben | 266 / 305 / 305 ms (n=20) | 13 / 16 / 20 ms (n=100) | 251 ms | 20 ms | 13 ms |

Runde 1 zum Vergleich: Ausgangszustand 21/25 ms, 1 Million Konten 266/299 ms kalt. Der Sammler `plugins` liest jetzt das Inventar aller Plugins (`core_plugin_manager::get_plugins()`, etwa 15 ms) und ist 300 Sekunden zwischengespeichert. Abfrageplan der aktiven Konten bei 1 Million: paralleler Sequenzscan, 129 ms (bei 200.000: 32 ms); die Aussage „Bereichsscan über den Index“ im README ist korrigiert. Beobachtung: Unmittelbar nach dem Löschen der Testdaten ohne `VACUUM` brauchte der Sammler `users` 403 ms bei 4 Konten (tote Zeilen); `perf-data.php remove` führt deshalb `VACUUM ANALYZE` aus, im Betrieb übernimmt das Autovacuum.

### 2.3 Interner Listener (QA-M0.1.0-001, -002)

`anhang/tool_ltqmetrics-0.1.0/listener-test.sh <moodle-wurzel> localhost:8053` (Entwicklungs-Site): Router `listener-router.php` auf 127.0.0.1:9180 mit denselben Server-Variablen wie der nginx-Block im README. Einstellungen werden vorübergehend gesetzt und danach wiederhergestellt.

| Fall | erwartet | Ergebnis |
|---|---|---|
| öffentlich, Service-Host, Token (Kern leitet um) | 303 | 303 |
| Listener, Service-Host `moodle-web.instance-abc.svc:9180`, Token | 200, Metriken | 200 |
| Listener, Service-Host, ohne Token | 401 | 401 |
| Listener, gefälschtes `X-Forwarded-For` außerhalb, Token | 200 (Header entfernt) | 200; auf der Entwicklungs-Site ignoriert `getremoteaddrconf` den Header ohnehin |
| Listener, `/admin//tool/...` | 404 | 404 |
| Listener, `metrics.php/x` | 404 | 404 |
| Listener, `/ADMIN/tool/...` | 404 | 404 |
| Listener, andere Seite | 404 | 404 |
| `listeneronly`: öffentlich, `wwwroot`-Host, Token | 404 | 404 |
| `listeneronly`: öffentlich, gefälschte Header `LTQMETRICS_LISTENER` und `Ltqmetrics-Listener` | 404 | 404 |
| `listeneronly`: Listener, Service-Host, Token | 200 | 200 |

Nicht lokal prüfbar: nginx-Block selbst, Sperre im öffentlichen Server-Block mit Pfadvarianten über den Ingress, NetworkPolicy. Diese Prüfungen gehören in den Plattform-Test (OP-7.M01).

### 2.4 Kommandozeile als Prozess (Entwicklungs-Site)

| Aufruf | erwartet | Ergebnis |
|---|---|---|
| `php public/admin/tool/ltqmetrics/cli/metrics.php --help` | 0, Beispiel mit `public/` | 0 |
| `... --bogus` | 4, Meldung auf stderr | 4, „Unknown option: --bogus“ |
| ohne Optionen | 0, nur Metriken auf stdout, stderr leer | 0, 114 Zeilen, stderr 0 Byte |
| `--check --refresh` | 0 | 0 |
| `--json` | 0, gültiges JSON, 8 Sammler | 0, `status` ok, 25 Familien |
| `php admin/tool/ltqmetrics/cli/metrics.php` (alter Pfad aus README) | Fehler | 1, Datei nicht gefunden; README und `cli_help` korrigiert |

### 2.5 Erstlauf (Runde 1, unverändert)

#### Endpunkt per HTTP (Runde 1)

| Fall | Erwartet | Ergebnis |
|---|---|---|
| ausgeschaltet, Token gesendet | 404, leer | 404, 0 Byte |
| eingeschaltet, kein Token konfiguriert | 404, leer | 404, 0 Byte |
| Token-Datei nicht lesbar | 404, leer | 404, 0 Byte |
| ohne Header | 401, `WWW-Authenticate: Bearer realm="ltqmetrics"` | wie erwartet |
| falsches Token | 401 | 401, 0 Byte |
| Basic-Anmeldung mit dem Token als Passwort | 401 | 401 |
| Token als Parameter `?token=` | 401 | 401 |
| richtiges Token | 200, `text/plain; version=0.0.4; charset=utf-8`, `Cache-Control: no-store`, kein `Set-Cookie` | wie erwartet, 6.565 Byte |
| HEAD | 200 ohne Inhalt | 200, 0 Byte |
| POST | 405, `Allow: GET, HEAD` | wie erwartet |
| Adresse außerhalb von `10.42.0.0/16` | 403 | 403, 0 Byte |
| Adresse in `127.0.0.1/32` | 200 | 200 |

`promtool check metrics` ohne Meldung (Exit-Code 0), `prometheus_client.parser`: 23 Familien, 61 Reihen.

#### Performance (Runde 1)

Entwicklungs-Site mit eingebautem PHP-Server (ein Prozess), PostgreSQL 17 lokal. „Kalt“: vor jedem Abruf wird der Cache `tool_ltqmetrics/snapshot` geleert, alle Sammler laufen. „Warm“: Werte aus dem Cache, wie nach der geplanten Aufgabe. Testdaten per `generate_series`, danach wieder entfernt.

| Datenbestand | kalt p50 / p95 / max | warm p50 / p95 / max | Sammler `users` | Sammler `adhoc` |
|---|---|---|---|---|
| Ausgangszustand (4 Konten, 6 Adhoc-Aufgaben, 2 Kurse) | 21 / 25 / 25 ms (n=10) | 9 / 11 / 12 ms (n=50) | 1 ms | 2 ms |
| 200.004 Konten, 50.006 Adhoc-Aufgaben, 5.002 Kurse | 99 / 115 / 121 ms (n=20) | 11 / 15 / 39 ms (n=100) | 55 ms | 22 ms |
| 1.000.004 Konten, 50.006 Adhoc-Aufgaben, 5.002 Kurse | 266 / 299 / 301 ms (n=20) | 10 / 12 / 14 ms (n=100) | 225 ms | 24 ms |

Abfragepläne bei 1 Million Konten: Fenster der aktiven Konten als Bitmap-Index-Scan über `lastaccess` (176 ms bei 211.000 Treffern); bei 200.000 Konten mit zwei Dritteln aktiver Testkonten wählt PostgreSQL einen parallelen Sequenzscan (32 ms), weil die Selektivität gering ist. `MAX(lastruntime)` als Index-Only-Scan (0,03 ms). Die geplante Aufgabe brauchte 44 ms und 7 Abfragen. `logstore` wird nicht gelesen.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht durchlaufen, weil Inkrement und kein Release-Kandidat.

## 4 Befunde

Runde 1: Erstlauf ohne eigenen Befund. Zwei unabhängige Reviews (Security S-001 bis S-008, QA F-001 bis F-013) mit 21 Befunden; Duplikate zusammengeführt (S-001 und F-001, S-002 und F-006, S-004 und F-003, S-006 und F-002; bei abweichender Schwere gilt die höhere). Gegenprobe der Regressionstests: Mit zurückgenommenen Änderungen (Ausgabepuffer, kurze Zwischenspeicherung von Fehlschlägen, Stundenbindung, `getallheaders()`, `listeneronly`, Muster der Label-Namen) schlagen `test_invalid_samples_are_rejected`, `test_label_rules`, `test_printing_contributor`, `test_token_comparison`, `test_listener_only`, `test_users_active_does_not_follow_single_logins`, `test_failed_run_is_cached_briefly` und `test_printing_and_slow_collectors` fehl; mit den Änderungen sind alle grün.

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-M0.1.0-001 (S-001, F-001) | Betrieb | hoch | README, `metrics.php` / US-E23-001 AK2, KEDA | Abruf über die Service-Adresse (Host weicht von `wwwroot` ab) wird vom Kern in `initialise_fullme()` mit 303 und HTML auf `wwwroot` umgeleitet, bevor das Plugin läuft; dokumentierte Scrape-Konfiguration und KEDA laufen ins Leere | behoben | Interner Listener (nginx, Port 9180, nur der Endpunkt, `HTTP_HOST` und `HTTPS` wie `wwwroot`, `X-Forwarded-For` und `Client-IP` entfernt) im README; Scrape als ServiceMonitor je Instanz auf den Port `metrics`; Kernverhalten unter „Endpunkt“ und „Bekannte Grenzen“; Regressionstest `anhang/tool_ltqmetrics-0.1.0/listener-test.sh` | Listener 200 mit Service-Host, öffentlich weiterhin 303 (Abschnitt 2.3) |
| QA-M0.1.0-002 (S-002, F-006) | Sicherheit | mittel | README, `settings.php`, `classes/local/access.php`, `endpoint.php`, 05 M10, 07 / Risiko M10 | NetworkPolicy öffnete den ganzen Webport 8080; Schutz nach außen beruhte nur auf einer nicht durchgesetzten Ingress-Regel, umgehbar mit Pfadvarianten | behoben | NetworkPolicy nur auf Port 9180; Sperre `location ~* ^/admin/+tool/+ltqmetrics/+metrics\.php { return 404; }` im öffentlichen Server-Block; neue Einstellung `listeneronly`: nur Anfragen mit Server-Variable `LTQMETRICS_LISTENER=1` (von Clients nicht setzbar), sonst 404; 05 M10 und 07 angeglichen. Test `access_test::test_listener_only` | Pfadvarianten am Listener 404, öffentlich mit `listeneronly` 404 auch mit gefälschtem Header; Ingress und NetworkPolicy im Plattform-Test (OP-7.M01) |
| QA-M0.1.0-003 (S-003) | Datenschutz | mittel | `classes/local/collectors/users.php`, Sprachstring `privacy:metadata` / P0, Art. 25 DSGVO | Gleitendes Fenster von `ltq_users_active` mit 5 Minuten Cache zeigte auf kleinen Instanzen zeitgenau Wiederanmeldung und letzten Zugriff einer bestimmbaren Person | behoben | Fenster ab voller Stunde, Zählung einmal je Stunde im Cache (`hourly_active_counts()`), Werte unter 5 als 0 (`MIN_GROUP`, `publishable()`); Hilfetext, README „Nutzerzahlen“ und Begründung des `null_provider` präzisiert. Test `collectors_test::test_users_active_does_not_follow_single_logins` (Zugriff innerhalb der Stunde ändert den Wert nicht, auch nicht nach Ablauf des Sammler-Caches; nächste Stunde zählt ihn) | grün; Entwicklungs-Site mit 4 Konten gibt 0 aus |
| QA-M0.1.0-004 (S-004, F-003) | Abnahmekriterium | mittel | `classes/local/collectors/plugins.php`, `compat.php` / US-E23-006 AK1 und AK3, US-E29-002 | `ltq_plugin_info` nur für `ltq*`-Plugins; Versionen gebündelter Drittplugins fehlten für den CVE-Abgleich, ohne Abgrenzung | behoben | `compat::plugin_inventory()`: Plugins der Suite und alle Nicht-Standard-Plugins (`is_standard()`, `versiondb`, `release`), Label `source` (`suite`, `addon`), Suite zuerst, Grenze 200, Rest in `ltq_plugin_info_truncated`; Standard-Plugins über `ltq_build_info` (README, 07). Test `collectors_test::test_plugins` (echtes Inventar ohne Standard-Plugins, Zusatz-Plugin erscheint, Grenze mit 205 Plugins) | grün; `promtool` ohne Meldung |
| QA-M0.1.0-005 (S-005) | Datenschutz | niedrig | `classes/hook/metrics_collection.php`, `registry.php` | Sperrliste der Label-Namen nur exakt (`user_id`, `learner`, `course_name` kamen durch), Klarnamen als Werte angenommen, Namen der Plattform von jedem Plugin nutzbar | behoben | `DENIED_LABEL_PATTERN` für Teile längerer Namen, Werte ohne Leerraum, `ltq_limit_usage_ratio` und `ltq_exam_reserved_participants` nur von `local_ltqplatform` (Komponente im Hook). Tests `metrics_collection_test::test_label_rules`, `test_invalid_samples_are_rejected` (26 abgewiesene Werte), `test_valid_contributor` mit Fixture `platform` | grün; Kurskurznamen ohne Leerraum bleiben unerkannt (README, Bekannte Grenzen) |
| QA-M0.1.0-006 (S-006, F-002) | Robustheit | mittel | `classes/local/registry.php`, `hook/metrics_collection.php`, `cli.php`, `metrics.php` | Ausgaben von Sammlern und Beiträgern (`echo`, `debugging()` in der CLI auf stdout) verdarben HTTP-Antwort, Textausgabe und `--json`; kein Zeitbudget | behoben | `registry::run()` puffert und verwirft jede Ausgabe, Sammler mit Ausgabe gilt als fehlgeschlagen („Unexpected output“); Abweisungen ohne `debugging()`, Gründe als Hinweise in Diagnose, stderr und JSON; Hinweis bei Dauer über 2 Sekunden; `metrics.php` puffert zusätzlich. Tests `registry_test::test_printing_and_slow_collectors`, `metrics_collection_test::test_printing_contributor` (Fixture `noisy`), `cli_test::test_warnings` | grün; CLI auf der Entwicklungs-Site: stderr leer, stdout nur Metriken |
| QA-M0.1.0-007 (F-004) | Barrierefreiheit | mittel | `templates/diagnostics.mustache` / WCAG 1.4.10, 2.1.1 | Diagnose bei 320 Pixel 582 Pixel breit; zwei `scrollable-region-focusable` (serious) | behoben | Konfigurationstabelle in `.table-responsive`, Wertzellen `text-break`, alle Scrollbereiche mit `tabindex="0"`, `role="region"` und `aria-labelledby`; Behat-Szenario „Diagnostics meet the accessibility standards at a narrow width“ mit neuem Schritt `the ltq metrics page should not scroll horizontally` | Playwright in drei Darstellungen bei 320 und 375 Pixel: 0 Pixel Überlauf, 0 Verstöße. Die Einstellungsseite ist 4 Pixel breiter als 320; Ursache ist das Raster `.form-item.row` der Admin-Einstellungen des Kerns (Kernseiten `sitepolicies` 59, `http` 188 Pixel), nicht das Plugin |
| QA-M0.1.0-008 (F-005) | Funktion | mittel | `classes/local/access.php`, `metrics.php`, README / R-OS-04 | Docblock versprach `getallheaders()`, gelesen wurden nur `HTTP_AUTHORIZATION` und `REDIRECT_HTTP_AUTHORIZATION`; unter Apache mod_php immer 401 | behoben | `authorization_header($server, $headers)` mit `getallheaders()` als dritter Quelle, ohne Beachtung der Groß- und Kleinschreibung; Apache-Hinweise im README (`CGIPassAuth On`, `SetEnvIf`). Test `access_test::test_token_comparison` | grün |
| QA-M0.1.0-009 (S-007) | Sicherheit | niedrig | `classes/local/endpoint.php`, `metrics.php` | 503 bei Upgrade für jeden Aufrufer und 405 vor der Erlaubnisliste verrieten Zustand und Existenz des Endpunkts | behoben | Reihenfolge 404, 403, 401, dann 405 und 503; Upgrade als Parameter von `handle()`. Tests `access_test::test_order_of_the_checks`, `test_endpoint_answers` | curl: POST und OPTIONS ohne Token 401, außerhalb 403, ausgeschaltet 404, Upgrade ohne Token 401 |
| QA-M0.1.0-010 (S-008) | Sicherheit | niedrig | `classes/local/access.php`, `registry.php`, README | Abgewiesene Abrufe weder gezählt noch protokolliert; Rotation nur mit Ausfall; Beispiel mit gemeinsamem Token aller Instanzen | behoben | Counter `ltq_metrics_auth_failures_total{reason}` (ohne Token und Adresse) und Alarmbeispiel; Token-Datei mit bis zu zwei Zeilen, zeitkonstanter Vergleich mit allen (`token_matches_any()`), mehr Zeilen oder ungültige Zeile schalten ab; Token je Instanz und ServiceMonitor je Namespace im README. Tests `access_test::test_token_rotation`, `test_order_of_the_checks`, `registry_test::test_auth_failure_counter` | curl: beide Tokens 200, drei Zeilen 404 |
| QA-M0.1.0-011 (F-007) | Robustheit | niedrig | `classes/local/registry.php` | Fehlgeschlagener Lauf wurde für die volle Zwischenspeicherdauer gecacht | behoben | Fehlschläge höchstens `FAILURE_TTL` (15 Sekunden). Test `registry_test::test_failed_run_is_cached_briefly` | grün |
| QA-M0.1.0-012 (F-008) | Doku | niedrig | README, `cli_help` en und de | CLI-Beispiel ohne `public/` | behoben | Pfad `public/admin/tool/ltqmetrics/cli/metrics.php` mit Hinweis auf `admin/cli` des Kerns | Aufruf mit neuem Pfad Exit-Code 0 |
| QA-M0.1.0-013 (F-009) | Testqualität | niedrig | Tests | `ltq_upgrade_pending=1`, 503, 500 und Datei ohne Leserecht ungetestet; Exit-Codes des echten Skripts nur über die Klasse | behoben bis auf den Prozesstest | Detektor `upgradepending` in `compat` (Test `collectors_test::test_site`), 503 in `test_endpoint_answers` und `test_order_of_the_checks`, 500 über `endpoint::handle_safely()` (`test_unexpected_error`), Datei ohne Leserecht (`test_unreadable_token_file`, als Superuser übersprungen). Zurückgestellt: Prozesstest der CLI in der CI, weil ein Prozess die `config.php` der Website lädt und nicht die Testumgebung (OP-7.M04) | CLI-Prozess lokal mit Exit-Codes 0 und 4 (Abschnitt 2.4) |
| QA-M0.1.0-014 (F-010) | Testqualität | niedrig | `tests/behat/settings.feature` | „Invalid networks are refused“ prüfte nur das Fehlen von „Changes saved“ | behoben | Prüfung der Kernmeldung „These IP addresses are invalid: not a network“ (`validateiperror`, in 5.1 bis 5.3 gleich), des Feldwerts und des unveränderten gespeicherten Werts nach Neuladen | Behat grün |
| QA-M0.1.0-015 (F-011) | Performance | niedrig | QA-Bericht, README | Messung nicht wiederholbar dokumentiert; Aussage „Bereichsscan über den Index“ unzutreffend | behoben | `anhang/tool_ltqmetrics-0.1.0/perf.sh` und `perf-data.php` mit Aufräumschritt; README: Sequenzscan bei geringer Selektivität, lineares Wachstum, Schutz durch Aufgabe und Cache | Messung mit dem Skript wiederholt (Abschnitt 2.2) |
| QA-M0.1.0-016 (F-012) | Doku | niedrig | 07 Abschnitt 8.4 | Änderungsnotiz unvollständig, Tabelle widersprüchlich zum umgesetzten Stand | behoben | Tabelle auf den umgesetzten Stand gebracht (alle Familien und Labels, Ergänzungen markiert), Abrufweg, Token und Reihenfolge ergänzt | `check_all.py` ohne Befund |
| QA-M0.1.0-017 (F-013, Teil von S-008) | Doku | niedrig | README / US-E23-001 AK2 | Offen, ob Token je Instanz; Alarm `LtqCronStalled` löste sich bei fehlender Reihe auf | behoben | Token je Instanz festgelegt, ServiceMonitor je Namespace; Regel mit `ltq_metrics_collector_up{collector="cron"} == 0` und fehlender Reihe bei erreichbarem Ziel, eigener Alarm `LtqMetricsDown`, Hinweis zur Schwelle für genau 15 Minuten | Durchsicht |

## 5 Runden

- Runde 1 (2026-12-01): Erstlauf der Entwicklung, ohne eigenen Befund.
- Review (2026-12-01): zwei unabhängige Reviews, 21 Befunde (Security 1 hoch, 3 mittel, 4 niedrig; QA 6 mittel, 7 niedrig).
- Runde 2 (2026-12-01): Reparatur aller 17 zusammengeführten Befunde mit Regressionstests und Gegenprobe, vollständiger Nachtest: PHPUnit Plugin und Regression, Behat ohne JavaScript und Dry-Run, phpcs, axe per Playwright in drei Darstellungen und drei Breiten, frische Deinstallation und Installation, curl, interner Listener, CLI als Prozess, Performance, `check_all.py`. Ausgangszustand der Entwicklungs-Site danach wiederhergestellt (Endpunkt aus, keine Token-Datei, `allowedips` leer, `listeneronly` 0, Theme Boost, Testdaten entfernt, Caches geleert).

## 6 Risikoakzeptanzen

Keine nötig: Alle mittleren Befunde sind behoben. Zur Kenntnis der Produktleitung: Die Schutzschichten 1 und 2 aus QA-M0.1.0-002 (Listener-Port und Sperre im öffentlichen Server-Block) liefert die Plattform; bis zum Plattform-Test (OP-7.M01) ist ihre Wirkung nur lokal nachgestellt. Abweichung von 07 (Abruf erhebt abgelaufene Werte selbst) ist in 07 Abschnitt 8.4 übernommen.

## 7 Freigabe

Keine Freigabe: Inkrement 6, kein Release. Merge und Vorabversion (Alpha) sind aus QA-Sicht möglich, sobald der CI-Lauf grün ist (OP-7.M02). Für den Betrieb in der Plattform sind interner Listener, Sperre im öffentlichen Server-Block, NetworkPolicy und Token je Instanz umzusetzen und im Plattform-Test zu prüfen (OP-7.M01).

### Offene Punkte

- OP-7.M01: Plattform-Seite des Abrufs (interner Listener, Sperre, NetworkPolicy, ServiceMonitor, Token je Instanz in OpenBao) mit Negativtest über den öffentlichen Ingress.
- OP-7.M02: CI-Lauf mit dem JavaScript-Szenario (auch 320 Pixel) und der Matrix 5.1/5.2 (sechs Einträge).
- OP-7.M03: `local_ltqplatform` liefert `ltq_limit_usage_ratio` und `ltq_exam_reserved_participants` über den Hook.
- OP-7.M04: Prozesstest der CLI (Exit-Codes des echten Skripts) in einer Umgebung mit installierter Website, etwa im Plattform-Test oder als eigener CI-Schritt.
