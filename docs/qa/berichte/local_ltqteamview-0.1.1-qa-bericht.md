# QA-Bericht local_ltqteamview 0.1.1

- Release: `local_ltqteamview` 0.1.1 (Version 2026122001, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503], Abhängigkeit `local_ltqconsole` 2026113001) · Art: Inkrement 20, Patch ohne Datenbankänderung, kein Release · Datum: 2026-12-08 · Stand: Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI)
- Umfang: `moodle/local/ltqteamview`: Pflichtschulungen mit Status und Frist aus `\local_ltqcompliance\api::get_team_assignments()` (OP-7.Z02), dringendste Regel je Kurs, Statusseite mit Delegation, Entfernen der Umgehung für die Dateiauswahl (OP-7.Z17, Regel jetzt in `theme_ltq` 0.3.1), neue öffentliche Methoden für die Sichtbarkeit (QA-K0.1.1-001), Transparenzseite nach dem Umfang der Team-Compliance (QA-TV0.1.1-001); zusammen mit [`local_ltqcompliance` 0.1.1](local_ltqcompliance-0.1.1-qa-bericht.md), [`local_ltqconsole` 0.1.1](local_ltqconsole-0.1.1-qa-bericht.md) und [`theme_ltq` 0.3.1](theme_ltq-0.3.1-qa-bericht.md); Stories US-E10-003, US-E10-013, US-E19-015 AK3 und AK4; Quellen: [README `local_ltqteamview`](../../../moodle/local/ltqteamview/README.md), [QA-Bericht 0.1.0](local_ltqteamview-0.1.0-qa-bericht.md), `docs/offene-punkte/README.md` (OP-7.Z02, OP-7.Z12, OP-7.Z17), ADR-0007, ADR-0012, OWASP ASVS 4.0.3 Stufe 2, WCAG 2.2 AA; Basis: Kopf a64be1c
- Testumgebung: Moodle 5.2.6+ (MOODLE_502_STABLE), PHP 8.3, PostgreSQL 16, PHPUnit 11.5, Behat ohne JavaScript (kein WebDriver), phpcs moodle-extra. Keine lokalen Läufe auf 5.1 und 5.3 (OP-7.Q05); die Einträge 5.1, 5.3 und MariaDB prüft die CI (OP-7.N20-CI).
- Verantwortlich: Entwicklung (Runde 1, Reparatur und Nachtest Runde 2), zwei unabhängige Reviews (Review A und B, gemeinsam für Inkrement 20), CI-Matrix (OP-7.N20-CI)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüner CI-Lauf (OP-7.N20-CI). Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0.

- Runde 1 (Entwicklung): Kennzahlen am Ende von Runde 1: PHPUnit 58 Tests, 377 Assertions; Behat ohne JavaScript 10 Szenarien, 156 Schritte.
- Runde 2: Aus den Reviews von Inkrement 20 betrifft ein Befund dieses Plugin direkt (B-05, QA-TV0.1.1-001, niedrig, behoben). Die Reparaturen zu QA-K0.1.1-001 (Sichtbarkeit bei Delegation), -005 (abgelaufene Nachweise) und -010 (Testqualität) ändern dieses Plugin mit; sie sind im [QA-Bericht `local_ltqcompliance` 0.1.1](local_ltqcompliance-0.1.1-qa-bericht.md) geführt.
- Nachtest Runde 2 (lokal, Moodle 5.2.6+, frische Initialisierung): PHPUnit `local_ltqteamview` 60 Tests, 397 Assertions; Regression `local_ltqcompliance` 73 Tests, 601 Assertions, `local_ltqconsole` 84 Tests, 486 Assertions, `local_ltqaudit` 54 Tests, 594 Assertions; Behat ohne JavaScript 10 Szenarien, 156 Schritte (darunter D10 mit Delegation); Dry-Run 5 Szenarien, 156 Schritte, 0 undefiniert; phpcs moodle-extra 0 Fehler, 0 Warnungen.
- Umgehung in `styles.css` entfernt: Die Regel aus `theme_ltq` 0.3.1 gilt für jede Dateiauswahl in hell und dunkel; in Boost war der Befund nicht vorhanden (OP-7.Z17). Der axe-Lauf der Importseite mit `theme_ltq` läuft nur mit JavaScript in der CI (OP-7.N20-CI).

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `relations_test::test_visible_members_and_managers` (neu: `viewmember` verboten blendet die Person in `visible_members_of()`, `visible_managers_of()`, `access::is_visible_member()` und `status::team()` aus); `visibility_test::test_compliance_team_follows_scope` (neu: Datenart nach Umfang, ohne Methode von Compliance 0.1.1 wie bisher); `status_test::test_most_urgent_rule_wins`; `status_test::test_compliance_assignments_from_installed_plugin` (erweitert: abgelaufener Nachweis als überfällig mit Gültigkeitsende, Quelle von Compliance `''` und nach Einschalten von `relations` `teamview`) | grün | 60 Tests, 397 Assertions | `--testsuite local_ltqteamview_testsuite` |
| Integration | Regression `local_ltqcompliance`, `local_ltqconsole`, `local_ltqaudit` je einzeln; Tests mit installiertem `local_ltqcompliance` werden ohne das Plugin übersprungen | grün | 73, 84 und 54 Tests | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript `teamview.feature`, `visibility.feature`; JavaScript-Szenarien (`import.feature`, `accessibility.feature`) nur als Dry-Run | grün (ohne JavaScript), ausstehend (mit JavaScript) | 10 Szenarien, 156 Schritte; Dry-Run 5 Szenarien, 156 Schritte | OP-7.N20-CI |
| Sicherheit und Datenschutz | eine öffentliche Methode für die Sichtbarkeit (`viewmember`) für beide Plugins; Transparenzseite nennt nur Datenarten, die die Freigabe der Team-Compliance zeigt (ASVS V4.2.1, Art. 13 DSGVO, US-E10-013) | grün | PHPUnit wie oben | Abschnitt 4 |
| Statische Prüfung | phpcs moodle-extra einschließlich Tests; Sprachdateien en und de (zwei neue Zeichenketten, gleiche Schlüssel, sortiert); Gedankenstriche und verbotene Begriffe | grün | phpcs 0/0; 0 Treffer | Hilfsskripte |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

| ID | Herkunft | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-TV0.1.1-001 | B-05 | niedrig | Transparenz (US-E10-013, US-E19-015 AK3) | Die Transparenzseite nannte für die Team-Compliance immer „Status und Frist“, obwohl `local_ltqcompliance` 0.1.1 nur die Felder aus dem Umfang der Freigabe zeigt | behoben | `compat::compliance_team_fields()` (Feature Detection auf `\local_ltqcompliance\local\compat::team_fields()`), `visibility::compliance_datatype()` mit `datatype:compliancestate`, `datatype:compliancestateonly`, `datatype:compliancemembership`; `visibility_test::test_compliance_team_follows_scope` | grün |

Mitgeänderte Reparaturen aus dem QA-Bericht von `local_ltqcompliance` 0.1.1: QA-K0.1.1-001 (`relations::can_view_member()`, `visible_members_of()`, `visible_managers_of()`, `@since` 0.1.1; `status::team()` und `access::can_view_member()` nutzen sie), QA-K0.1.1-005 (Integrationstest abgelaufener Nachweise), QA-K0.1.1-010 (feste Erwartung an `compliance_source()`).

## 5 Runden

- Runde 1 (2026-12-08): Entwicklung und Erstlauf, lokal auf Moodle 5.2.
- Runde 2 (2026-12-08): Reviews A und B für Inkrement 20, Reparatur und Nachtest lokal auf Moodle 5.2.6+ mit PostgreSQL 16.
- CI-Runde 1: ausstehend (OP-7.N20-CI), Merge-Bedingung.

## 6 Risikoakzeptanzen

Keine offenen Befunde. Die öffentliche Schnittstelle wächst additiv um drei Methoden mit `@since` 0.1.1; `local_ltqcompliance` 0.1.1 erkennt sie per Feature Detection und nutzt mit `local_ltqteamview` 0.1.0 seine eigene Quelle. Lokal nur Moodle 5.2 (OP-7.Q05).

## 7 Freigabe

Keine Freigabe: Inkrement 20, Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI).

Offene Punkte: OP-7.Z12 (D10, Bestätigung), OP-7.Z13, OP-7.Z14, OP-7.Z16, OP-7.N20-CI im [Register offener Punkte](../../offene-punkte/README.md).

Quellen: Moodle Developer Docs „Access API“ (https://moodledev.io/docs/apis/subsystems/access), „Privacy API“ (https://moodledev.io/docs/apis/subsystems/privacy); OWASP ASVS 4.0.3 (https://owasp.org/www-project-application-security-verification-standard/); WCAG 2.2 (https://www.w3.org/TR/WCAG22/); DSGVO Art. 13 (https://eur-lex.europa.eu/eli/reg/2016/679/oj).

## Nachtrag 2026-12-24: Tastaturszenario (US-E18-010 AK2)

Quelle: Review des Zweigs `test/tastaturszenarien`, Schritte gegen die Definitionen des Kerns 5.1 und 5.3 gelesen. Behat und CI: nicht ausgeführt.

| ID | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-TV0.1.1-002 | niedrig | `keyboard.feature` prüfte nach Enter auf „Show“ eine Überschrift, die schon vorher sichtbar war; das Szenario bestand auch, wenn Enter nichts auslöste | Filter per Tastatur auf „Overdue“ stellen und den Hinweis prüfen, der erst nach dem Absenden erscheint | `keyboard.feature` | behoben, Nachtest nicht ausgeführt |
