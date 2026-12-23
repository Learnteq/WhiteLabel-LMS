# QA-Bericht local_ltqaudit 0.4.0 (Entwurf, Runde 2)

Inkrement 34 der Phase 7: Datenschutznachweise (US-E25-004). Version 2026122308. Basis ist `local_ltqaudit` 0.2.0 (PR 34, nicht gemergt). Stand: nicht freigegeben.

## Gelaufene Prüfungen

| Prüfung | Ergebnis |
|---|---|
| `php -l` (PHP 8.4) über die neuen und geänderten PHP-Dateien | ohne Syntaxfehler |
| Beispiel-JSON des Templates `dataprotection.mustache` | gültiges JSON |
| Sprachschlüssel de und en | gleiche Schlüssel, neue Schlüssel sortiert |
| Verwendete Kern-Schnittstellen | an den Quellen von Moodle 5.1 und 5.3 gelesen, nicht ausgeführt |

## Nicht getestet

- PHPUnit (auch `tests/local/dataprotection_test.php`), Behat, CI: keine lokale Moodle-Umgebung.
- Integrations-, End-to-End-, Performance- und Sicherheitstests.
- Seite im Browser, Rechte der Prüferrolle auf der neuen Seite, Protokolleintrag der Ansicht, verweigerter Zugriff nach Ablauf.
- Barrierefreiheit, Darstellung in `theme_ltq`, Upgrade von 0.2.0 (auch der Schritt 2026122308), die Abhängigkeiten `tool_dataprivacy` und `tool_policy` bei der Installation.
- Die neuen und geänderten Tests aus Runde 2 und das geänderte Behat-Szenario in `auditors.feature`.
- Dass `dataprotection.php` Ablauf, Rechteprüfung und Protokollierung in dieser Reihenfolge aufruft: Die Tests bilden die Schritte nach und laden die Seite nicht; kein Test ruft sie im Browser als Prüferin auf.
- Moodle 5.2 (Quellen nicht gelesen); ob 5.2 und 5.3 beide Werkzeuge mitliefern, ist nur durch die Installation in der CI belegt, die noch nicht gelaufen ist.

## Befunde

Aus einem Review am Quelltext, ohne Ausführung. Aus Tests keine: Es ist kein Test gelaufen. Die Regressionstests sind weder vor noch nach der Reparatur gelaufen.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-AU0.4.0-001 | niedrig | Texte zur Prüferrolle (Erfolgsmeldung, Einleitung, Rollenbeschreibung) nannten nur das Sicherheitsprotokoll, die Rolle öffnet auch die Datenschutznachweise | Texte de und en ergänzt; Upgrade-Schritt 2026122308 für die Beschreibung vorhandener Rollen | `dataprotection_test::test_auditor_texts` | offen |
| QA-AU0.4.0-002 | niedrig | Ansichten der Datenschutznachweise erschienen als „Sicherheitsprotokoll angesehen“ | eigener Eintrag `local_ltqaudit:dataprotection_viewed` mit Bezeichnung de und en; ältere Einträge bleiben unverändert | `dataprotection_test::test_access_and_view_record`, `auditors_test::test_grant` | offen |
| QA-AU0.4.0-003 | niedrig | `tool_dataprivacy` und `tool_policy` fehlten in den Abhängigkeiten | in `version.php` mit `ANY_VERSION`; beides Kern-Plugins, CI-Matrix unverändert | `dataprotection_test::test_dependencies` | offen |
| QA-AU0.4.0-004 | niedrig | Sortierung „fehlende Provider zuerst“ nicht mit gemischten Daten prüfbar, Zugriffsregeln ohne PHPUnit-Test | `dataprotection::missing_first()` und `record_view()` herausgezogen, Tests ergänzt | `dataprotection_test::test_missing_first`, `test_access_and_view_record`, `test_view_record_with_feature_off` | offen |

`php -l` (PHP 8.4) nach der Reparatur ohne Syntaxfehler; de und en haben dieselben Sprachschlüssel.

## Offen

- AK2 nur teilweise erfüllt: kein Gültigkeitszeitraum je Richtlinienversion (OP-7.N34-02).
- OP-7.N34-01: CI, Reviews, fehlende Testarten.
