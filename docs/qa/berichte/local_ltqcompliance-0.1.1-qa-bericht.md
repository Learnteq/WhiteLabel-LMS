# QA-Bericht local_ltqcompliance 0.1.1

- Release: `local_ltqcompliance` 0.1.1 (Version 2026122000, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503], Abhängigkeit `local_ltqconsole` 2026113001) · Art: Inkrement 20, Patch (additiv, ohne Datenbankänderung), kein Release · Datum: 2026-12-08 · Stand: Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI)
- Umfang: `moodle/local/ltqcompliance` (OP-7.Z02 vollständig, Entscheidung D10 aus OP-7.Z12 mit dem vorgeschlagenen Standard), zusammen mit `local_ltqteamview` 0.1.1 ([QA-Bericht](local_ltqteamview-0.1.1-qa-bericht.md)), `local_ltqconsole` 0.1.1 ([QA-Bericht](local_ltqconsole-0.1.1-qa-bericht.md)) und `theme_ltq` 0.3.1 ([QA-Bericht](theme_ltq-0.3.1-qa-bericht.md)); Stories US-E11-005, US-E11-006, US-E10-003 AK1, US-E19-015 AK4; Quellen: `docs/offene-punkte/README.md` (OP-7.Z02, OP-7.Z12), [README `local_ltqteamview`](../../../moodle/local/ltqteamview/README.md), [QA-Bericht `local_ltqcompliance` 0.1.0](local_ltqcompliance-0.1.0-qa-bericht.md), [QA-Bericht `local_ltqteamview` 0.1.0](local_ltqteamview-0.1.0-qa-bericht.md) (QA-TV0.1.0-001), `docs/phase-1/stories-E10-E28-steuern-ki.md`, `docs/phase-1/stories-E16-E29-betrieb.md`, `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9, ADR-0007, ADR-0012, ADR-0013, OWASP ASVS 4.0.3 Stufe 2 (V4 Zugriffskontrolle, V7 Protokollierung, V8 Datenschutz), WCAG 2.2 AA; Basis: Kopf a64be1c
- Testumgebung: Moodle 5.2.6+ (MOODLE_502_STABLE), PHP 8.3, PostgreSQL 16, PHPUnit 11.5, Behat ohne JavaScript (kein WebDriver), phpcs moodle-extra; Kern-Quellen 5.2 und 5.3 für den Abgleich. Keine lokalen Läufe auf 5.1 und 5.3 (5.3 braucht PostgreSQL 17, OP-7.Q05); die Einträge 5.1 und 5.3 und MariaDB prüft die CI (OP-7.N20-CI).
- Verantwortlich: Entwicklung (Runde 1, Reparatur und Nachtest Runde 2), zwei unabhängige Reviews (Review A: Sicherheit und Beschäftigtendatenschutz; Review B: Funktion, Testqualität, Barrierefreiheit und Doku), CI-Matrix (OP-7.N20-CI), Produktleitung (Bestätigung D10, OP-7.Z12)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüner CI-Lauf (OP-7.N20-CI). Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0.

- Runde 1 (Entwicklung): `api::get_team_assignments()`, Delegation an `\local_ltqteamview\api\relations`, Umfang der Freigabe in `report::team_matrix()`, D10, Profilfeld-Zweig mit gemerkten Werten gelöschter Führungskräfte und Anmeldename nur ohne Selbstregistrierung. Kennzahlen am Ende von Runde 1: PHPUnit 69 Tests, 558 Assertions; Behat ohne JavaScript 7 Szenarien, 99 Schritte.
- Runde 2 (Reviews und Reparatur): Review A 7 Befunde (A-01 bis A-07), Review B 9 Befunde (B-01 bis B-09). Befunde zu diesem Plugin nach Zusammenführen (A-04 mit B-01): 10 Befunde QA-K0.1.1-001 bis -010, davon 2 mittel und 8 niedrig, alle behoben mit Regressionstest oder Nachweis. Die Befunde zu `local_ltqconsole` (A-02, A-03, B-02, B-09) stehen als QA-C0.1.1-001 bis -003 im QA-Bericht der Konsole, B-05 als QA-TV0.1.1-001 im QA-Bericht der Team-Sicht.
- Nachtest Runde 2 (lokal, Moodle 5.2.6+, nach Abgleich, Upgrade und frischer Initialisierung von PHPUnit und Behat): PHPUnit `local_ltqcompliance` 73 Tests, 601 Assertions; Regression `local_ltqteamview` 60 Tests, 397 Assertions, `local_ltqconsole` 84 Tests, 486 Assertions; Behat ohne JavaScript 7 Szenarien, 99 Schritte; Dry-Run der JavaScript-Szenarien 6 Szenarien, 135 Schritte, 0 undefiniert; phpcs moodle-extra 0 Fehler, 0 Warnungen.
- US-E11-006 AK1 und AK4: Team-Compliance zeigt nur die Felder der Freigabe; Einleitung und Listenbeschriftung nennen nur, was sichtbar ist (QA-K0.1.1-006). US-E10-003 AK1: Pflichtschulungen kommen mit Status und Frist in die Team-Sicht, abgelaufene Nachweise als überfällig (QA-K0.1.1-005). US-E19-015 AK4: fail closed bei Freigaben ohne Umfang, mit Warnung auf der Einstellungsseite (QA-K0.1.1-009).

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `team_test` (14 Tests): Team-Zuweisungen nur mit den Feldern `userid`, `courseid`, `ruleid`, `status`, `timedue`; abgelaufene Nachweise vor und nach `process_deadlines` als überfällig mit Gültigkeitsende; Delegation mit Stellvertreter-Klasse einschließlich ausgeblendeter Person; Delegation mit installiertem `local_ltqteamview` (keine Delegation ohne Zuweisung der Rolle, Verbot von `viewmember` blendet die Person in Team, Matrix, `is_member()` und Erinnerung aus, ungesperrtes Feld ohne Delegation, Rolle ohne Feld mit Delegation); Umfang der Freigabe mit Vorlage (Beschriftung `teammembers`) und Web Service; D10 mit Override und mit installiertem `local_ltqteamview` (Relations aus: Eintrag bleibt; Relations an: Eintrag fehlt; einziges Mitglied ausgeblendet: nicht wirksam); gelöschte Führungskraft über Anmeldename und E-Mail-Adresse; Profilwerte mit Leerzeichen; Selbstregistrierung; Hinweis der Einstellungsseite | grün | 14 Tests in `team_test` | `--testsuite local_ltqcompliance_testsuite` |
| Integration | Regression der Suite (alle 73 Tests), `local_ltqteamview` und `local_ltqconsole` je einzeln; Tests mit installiertem `local_ltqteamview` werden ohne das Plugin oder ohne `relations::visible_members_of()` übersprungen | grün | 73 Tests, 601 Assertions; `local_ltqteamview` 60, `local_ltqconsole` 84 Tests | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript `learner.feature` (unter anderem nur Status, nur Mitglieder ohne Status) und D10-Szenario in `teamview.feature` von `local_ltqteamview` (mit Delegation); JavaScript-Szenarien nur als Dry-Run | grün (ohne JavaScript), ausstehend (mit JavaScript) | 7 Szenarien, 99 Schritte; Dry-Run 6 Szenarien, 135 Schritte | OP-7.N20-CI |
| Sicherheit und Datenschutz | eine Quelle und ein Zugriffsmodell für Team-Sicht und Team-Compliance (`viewmember`), D10 nur bei gleichem Team, Delegation erst mit Zuweisungen der Rolle, wirksame Quelle sichtbar, Datenminimierung der Schnittstelle, einheitlicher Vergleich der Profilwerte, `retiredvalues` im Privacy Provider (ASVS V4.1.3, V4.2.1, V8.3; Art. 5 Abs. 1 Buchst. c DSGVO) | grün (Review A mit Reparatur) | PHPUnit wie oben | Abschnitt 4 |
| Barrierefreiheit | Vorlage `team`: Liste der Mitglieder mit eigenem Namen, Einleitung nach Umfang (WCAG 2.2 1.3.1, 2.4.6); axe-Läufe mit JavaScript in der CI | grün (PHPUnit-Rendertest), ausstehend (axe in der CI) | `test_team_matrix_follows_scope` | OP-7.N20-CI |
| Statische Prüfung | phpcs moodle-extra einschließlich Tests; Sprachdateien en und de mit gleichen Schlüsseln und sortiert; Gedankenstriche und verbotene Begriffe; `lint_docs.py` | grün | phpcs 0/0; 0 Treffer | Hilfsskripte |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

Runde 2: Review A (A-01 bis A-07) und Review B (B-01 bis B-09), zusammengeführt; Befunde dieses Plugins:

| ID | Herkunft | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-K0.1.1-001 | A-01 | mittel | Delegation (US-E10-003, US-E11-005, US-E11-006) | Bei Delegation gab `team::members_of()` und `managers_of()` alle Rollenzuweisungen zurück; eine Person, für die `local/ltqteamview:viewmember` im Nutzerkontext verboten ist, blieb in Team-Compliance, Erinnerung, `is_member()` und Eskalation sichtbar und erreichbar (zwei Zugriffsmodelle für eine Quelle) | behoben | neue öffentliche Methoden `relations::can_view_member()`, `visible_members_of()`, `visible_managers_of()` in `local_ltqteamview` 0.1.1 (`@since`); Compliance delegiert nur an diese (`compat::RELATIONS_METHODS`); `team_test::test_delegation_with_installed_teamview`, `test_delegation_to_teamview`; `relations_test::test_visible_members_and_managers` | grün |
| QA-K0.1.1-002 | A-04, B-01 | mittel | D10 (OP-7.Z12) | `compat::teamview_effective()` prüfte nicht, ob Compliance an die Team-Sicht delegiert, und zählte Mitglieder ohne `viewmember`; der Eintrag „Team-Compliance“ konnte verschwinden, während Compliance ein anderes Team kannte oder die Team-Sicht „kein Team“ zeigte (Link nicht erreichbar). Eine reine Rollenquelle in `local_ltqteamview` (`nofield`) wurde nie delegiert (Duplikat: A-04 niedrig, B-01 mittel, höhere Stufe übernommen) | behoben | `teamview_effective()` verlangt `teamview_relations()` und sichtbare Mitglieder (`visible_members_of()`), dieselbe Bedingung wie `status::team()` und `index.php`; Delegation auch bei `source_problem()` = `nofield`; `team_test::test_teamview_effective_with_installed_teamview`, `test_teamview_effective_detection`; Behat D10 in `teamview.feature` | grün |
| QA-K0.1.1-003 | A-05 | niedrig | Delegation, Eskalation | Das Umschalten auf die Rolle von `local_ltqteamview` war auf der Einstellungsseite nicht sichtbar; direkt nach dem Einschalten von `relations` ohne abgeleitete Zuweisungen hatten alle Führungskräfte kein Team und Eskalationen keine Empfänger | behoben | Delegation erst bei mindestens einer Zuweisung der Rolle (`count_assignments()`); Einstellungsseite zeigt die wirksame Quelle (`team::settings_notice()`, `effectivesource:*`); README: Freigaben müssen die Quelle abdecken; `team_test::test_delegation_with_installed_teamview`, `test_settings_notice` | grün |
| QA-K0.1.1-004 | A-06 | niedrig | Schnittstelle (Datenschutz) | `get_team_assignments()` lieferte `cycle`, `timecompleted` und `timeexpires`, die kein Aufrufer braucht; die Doku hielt nicht fest, dass die Freigabe der Team-Sicht die Pflichtschulungen umfassen muss | behoben | Rückgabe nur `userid`, `courseid`, `ruleid`, `status`, `timedue`; README beider Plugins (Zweckbindung, § 26 BDSG, § 87 Abs. 1 Nr. 6 BetrVG); `team_test::test_get_team_assignments` | grün |
| QA-K0.1.1-005 | B-03 | niedrig | Schnittstelle, Team-Sicht (US-E10-003 AK1) | Abgelaufene Nachweise fehlten in `get_team_assignments()`; die Team-Sicht zeigte den Kurs dann als abgeschlossene Einschreibung, die Team-Compliance als abgelaufen | behoben | Status `expired` und abgeschlossene Nachweise mit verstrichenem Gültigkeitsende als `overdue` mit Gültigkeitsende als Frist; `team_test::test_get_team_assignments_expired_and_cycles`, `status_test::test_compliance_assignments_from_installed_plugin` (`local_ltqteamview`) | grün |
| QA-K0.1.1-006 | B-04 | niedrig | Vorlage `team` (WCAG 2.2 1.3.1, 2.4.6) | Ohne Status nannte die Einleitung „Status und Frist“ und die Liste trug die Beschriftung der Tabelle; ohne Frist nannte die Einleitung die Frist | behoben | `teamintronostate`, `teamintronodue`, `teammembers`; `team.php` wählt die Einleitung nach Umfang; `team_test::test_team_matrix_follows_scope` | grün |
| QA-K0.1.1-007 | A-07 | niedrig | Profilfeld-Zweig, Privacy | `retire_account()` und `prune_retired()` verglichen ungetrimmt, `managers_of()` getrimmt: ein Wert mit Leerzeichen aus einem Import wurde beim Löschen nicht gemerkt und ein späteres Konto gebunden; `retiredvalues` fehlte im Privacy Provider | behoben | `team::persons_naming()` (LIKE als Vorfilter, Vergleich getrimmt und ohne Groß- und Kleinschreibung) für `retire_account()`, `prune_retired()` und `members_of()`; Docblock des Privacy Providers; `team_test::test_profile_values_with_spaces` | grün |
| QA-K0.1.1-008 | B-07 | niedrig | Profilfeld-Zweig, Doku | Restrisiko nicht dokumentiert: Der gemerkte Wert schützt nur vor neuen Konten, nicht vor einem bestehenden Konto, das den Wert (etwa die E-Mail-Adresse) später übernimmt | behoben (Doku) | README „Gelöschte Führungskraft“ und „Bekannte Grenzen“ mit Empfehlung `role` oder Delegation; Nachweis durch Lesen | grün |
| QA-K0.1.1-009 | B-08 | niedrig | Update von 0.1.0 (US-E19-015 AK4) | Freigaben aus 0.1.0 ohne Umfang schalten die Team-Compliance nach dem Update stumm auf „nur Namen“, ohne Hinweis für Admins | behoben | Warnung `scopewarning` auf der Einstellungsseite, solange die aktive Freigabe kein `completionstate` hat; CHANGES nennt die Verhaltensänderung; `team_test::test_settings_notice` | grün |
| QA-K0.1.1-010 | B-06 | niedrig | Testqualität | Falscher Kommentar im Delegationstest (prüfte `nofield`, nicht ein ungesperrtes Feld), D10-Positivfall nur mit Override, wirkungslose Assertion auf `compliance_source()` in `local_ltqteamview`, kein Test des Abgleichs über die E-Mail-Adresse | behoben | ungesperrtes Feld und `nofield` getrennt geprüft; `test_teamview_effective_with_installed_teamview`; `status_test` erwartet `''` und nach Einschalten von `relations` `teamview`; `test_deleted_manager_matched_by_email` | grün |

Verworfen: keiner. Die Teile von B-09 zu Register und Uninstall-Kommentaren sind als QA-C0.1.1-003 im QA-Bericht von `local_ltqconsole` geführt.

## 5 Runden

- Runde 1 (2026-12-08): Entwicklung und Erstlauf, lokal auf Moodle 5.2 (Kennzahlen in Abschnitt 1).
- Runde 2 (2026-12-08): zwei Reviews, Reparatur aller zehn Befunde und Nachtest, lokal auf Moodle 5.2.6+ mit PostgreSQL 16; PHPUnit und Behat neu initialisiert (neue geplante Aufgabe in `local_ltqconsole`).
- CI-Runde 1: ausstehend (OP-7.N20-CI), Merge-Bedingung.

## 6 Risikoakzeptanzen

Keine offenen Befunde. Hinweise zur Entscheidung:

- D10 ist mit dem vorgeschlagenen Standard umgesetzt und präzisiert (nur bei Delegation und gleichem Team); Bestätigung der Produktleitung in OP-7.Z12.
- Delegation auch bei reiner Rollenquelle von `local_ltqteamview` (`nofield`): Die Rolle pflegen dann nur Admins und der Import mit zwei Rechten; das entspricht der als sicher eingestuften Quelle `role` (QA-K0.1.0-001).
- Restrisiko gemerkter Werte bei bestehenden Konten (QA-K0.1.1-008) ist dokumentiert; Empfehlung Quelle `role` oder Delegation. Entfernen des Profilfeld-Zweigs in R2 bleibt Teil von OP-7.Z02.
- Lokal nur Moodle 5.2 (OP-7.Q05).

## 7 Freigabe

Keine Freigabe: Inkrement 20, Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI). OP-7.Z02 gilt erst mit CI-Lauf und Merge als erledigt; OP-7.Z12 bleibt zur Bestätigung offen.

Offene Punkte: OP-7.Z12, OP-7.N20-CI im [Register offener Punkte](../../offene-punkte/README.md).

Quellen: Moodle Developer Docs „Access API“ (https://moodledev.io/docs/apis/subsystems/access), „Privacy API“ (https://moodledev.io/docs/apis/subsystems/privacy), „Admin settings“ (https://moodledev.io/docs/apis/subsystems/admin); OWASP ASVS 4.0.3 (https://owasp.org/www-project-application-security-verification-standard/); WCAG 2.2 (https://www.w3.org/TR/WCAG22/); DSGVO Art. 5 (https://eur-lex.europa.eu/eli/reg/2016/679/oj); § 26 BDSG (https://www.gesetze-im-internet.de/bdsg_2018/__26.html); § 87 BetrVG (https://www.gesetze-im-internet.de/betrvg/__87.html).

## Nachtrag 2026-12-24: Ereignisschema (US-E28-002)

Quelle: Commits 940672d und 0c3bbca. Ein Review mit Befunden zu dieser Änderung ist nicht festgehalten. Die Schwere ist nachträglich eingestuft. PHPUnit und CI sind nicht gelaufen.

| ID | Schweregrad | Befund | Reparatur | Regressionstest | Nachtest |
|---|---|---|---|---|---|
| QA-E28-002 | niedrig | Das Schema von `assignment_completed` verlangte `timeexpires` als Zahl und ließ keinen leeren Wert zu; `cycle` hatte keine Untergrenze | Schema angepasst (940672d) | `sync_test`, `notifier_test` | offen |

Zu den Ereignisklassen der übrigen Komponenten aus 972eecd und zu den Tests aus 0c3bbca sind keine Befunde festgehalten.
