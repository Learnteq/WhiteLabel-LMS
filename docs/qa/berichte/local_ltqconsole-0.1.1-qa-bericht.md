# QA-Bericht local_ltqconsole 0.1.1

- Release: `local_ltqconsole` 0.1.1 (Version 2026122003, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 20, Patch ohne Datenbankänderung, neue geplante Aufgabe, kein Release · Datum: 2026-12-08 · Stand: Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI)
- Umfang: `moodle/local/ltqconsole` (OP-7.Z18: `lifecycle::purge()` behält Freigaben als Nachweis), Ereignis `approval_revoked` mit optionalem Feld `reason`, geplante Aufgabe `pseudonymise_approvals`, Privacy Provider; Kommentar in `moodle/local/ltqplatform/db/uninstall.php`; Quellen: `docs/phase-5/05-open-source-security-privacy.md` Abschnitte 9.1 (Muster P5) und 9.3 (Zuordnung `local_ltqconsole`: Freigaben bis Widerruf plus drei Jahre, danach Pseudonym), [QA-Bericht `local_ltqteamview` 0.1.0](local_ltqteamview-0.1.0-qa-bericht.md) (QA-TV0.1.0-010), [QA-Bericht `local_ltqconsole` 0.1.0](local_ltqconsole-0.1.0-qa-bericht.md), ADR-0007, ADR-0013, ADR-0024, OWASP ASVS 4.0.3 Stufe 2 (V7 Protokollierung, V8 Datenschutz), Art. 5 Abs. 2 DSGVO; Basis: Kopf a64be1c
- Testumgebung: Moodle 5.2.6+ (MOODLE_502_STABLE), PHP 8.3, PostgreSQL 16, PHPUnit 11.5, Behat ohne JavaScript (kein WebDriver), phpcs moodle-extra. Keine lokalen Läufe auf 5.1 und 5.3 (OP-7.Q05); die Einträge 5.1, 5.3 und MariaDB prüft die CI (OP-7.N20-CI).
- Verantwortlich: Entwicklung (Runde 1, Reparatur und Nachtest Runde 2), zwei unabhängige Reviews (Review A und B, gemeinsam für Inkrement 20), CI-Matrix (OP-7.N20-CI), Datenschutz und Produktleitung (Frist, OP-7.N20-01)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüner CI-Lauf (OP-7.N20-CI). Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0; zur Entscheidung: Frist und Rechtsgrundlage der Pseudonymisierung (OP-7.N20-01).

- Runde 1 (Entwicklung): `purge()` entfernt nur Flags, behält Freigaben und widerruft gültige zum Zeitpunkt der Deinstallation. Kennzahlen am Ende von Runde 1: PHPUnit 82 Tests, 467 Assertions; Behat ohne JavaScript 4 Szenarien, 44 Schritte.
- Runde 2 (Reviews und Reparatur): Befunde zu diesem Plugin A-02 und B-02 (Duplikat), A-03, B-09; zusammengeführt zu QA-C0.1.1-001 bis -003: 1 mittel, 2 niedrig, alle behoben mit Regressionstest oder Nachweis.
- Nachtest Runde 2 (lokal, Moodle 5.2.6+, frische Initialisierung, damit die neue Aufgabe registriert ist): PHPUnit `local_ltqconsole` 84 Tests, 486 Assertions; Regression aller Suiten mit `lifecycle::purge()` in der Deinstallation je einzeln (Abschnitt 2); Behat ohne JavaScript 4 Szenarien, 44 Schritte; Dry-Run 10 Szenarien, 132 Schritte, 0 undefiniert; phpcs moodle-extra 0 Fehler, 0 Warnungen.
- Abhängige Plugins: keine Anpassung der Versionsabhängigkeiten (2026113001) nötig. Die Signatur von `purge()` ist unverändert, kein Plugin setzt gelöschte Freigaben voraus, und das zusätzliche Feld `reason` des Ereignisses ist optional.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `lifecycle_test::test_purge_removes_flags_and_keeps_approvals_of_component` (Freigaben bleiben mit Umfang und Dokumentverweis; `usermodified` ist die deinstallierende Person; genau ein Ereignis `approval_revoked` mit `reason` = `uninstall` im Systemkontext; schon widerrufene Freigaben behalten Datum und Bearbeiter; andere Komponenten unberührt; zweiter Lauf ohne Wirkung und ohne Ereignis); `lifecycle_test::test_pseudonymise_revoked_after_retention` (neu, feste Testzeit, nur eigene Datensätze: Grenze genau drei Jahre, jüngere und gültige Freigaben behalten den Bezug, Aufgabe registriert und ausgeführt); `events_test::test_revocation_reason` (neu) und `test_documented_schema_matches_validation` (optionales Feld); `privacy/provider_test::test_approvals_after_purge` (Export an die deinstallierende Person, Pseudonymisierung) | grün | 84 Tests, 486 Assertions | `--testsuite local_ltqconsole_testsuite` |
| Integration | Deinstallationstests und Regression der Plugins, die `lifecycle::purge()` aufrufen oder `approval_revoked` beobachten, je Suite einzeln: `local_ltqcompliance` 73, `local_ltqteamview` 60, `local_ltqaudit` 54, `local_ltqplatform` 98, `tiny_ltqa11yhint` 27 Tests und die weiteren Suiten aus Abschnitt 5 | grün | siehe Abschnitt 5 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript der Konsole; JavaScript-Szenarien nur als Dry-Run | grün (ohne JavaScript), ausstehend (mit JavaScript) | 4 Szenarien, 44 Schritte; Dry-Run 10 Szenarien, 132 Schritte | OP-7.N20-CI |
| Sicherheit und Datenschutz | Widerruf bei Deinstallation protokolliert (wer, wann, welche Freigabe, Grund), Bearbeiter korrekt, Transaktion für Flags und Freigaben, Pseudonymisierung nach Frist, Privacy-Metadaten mit Frist (ASVS V7.1, V7.2, V8.3; Art. 5 Abs. 2 DSGVO; Muster P5) | grün (Review A und B mit Reparatur) | PHPUnit wie oben | Abschnitt 4 |
| Statische Prüfung | phpcs moodle-extra einschließlich Tests; Sprachdateien en und de (zwei neue Zeichenketten, gleiche Schlüssel, sortiert); Gedankenstriche und verbotene Begriffe | grün | phpcs 0/0; 0 Treffer | Hilfsskripte |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

| ID | Herkunft | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-C0.1.1-001 | A-02, B-02 | mittel | `lifecycle::purge()`, Ereignis `approval_revoked` | `purge()` widerrief per `set_field_select` ohne Ereignis und ohne Bearbeiter: `usermodified` blieb die erfassende Person, der Datensatz las sich wie deren Widerruf zum Zeitpunkt der Deinstallation; keine Protokollspur; zwei Aktualisierungen ohne Transaktion; die Begründung in CHANGES („Komponente nicht mehr installiert“) traf nicht zu, weil das Ereignis zu `local_ltqconsole` gehört (Duplikat, beide mittel) | behoben | offene Freigaben einzeln mit `revokedat`, `timemodified` und `usermodified` = `$USER->id` (0 ohne Sitzung) in einer delegierten Transaktion; danach je Freigabe `approval_revoked` mit `other.reason` = `uninstall` im Kontext der Freigabe bzw. im Systemkontext; Schema, Validierung und Beschreibung des Ereignisses mit optionalem `reason`; CHANGES, README und `privacy:metadata:approval:usermodified` berichtigt; `lifecycle_test::test_purge_removes_flags_and_keeps_approvals_of_component`, `events_test::test_revocation_reason`, `provider_test::test_approvals_after_purge` | grün |
| QA-C0.1.1-002 | A-03 | niedrig | Privacy Provider (Muster P5) | Frist und Löschung nach Fristablauf fehlten; Freigaben deinstallierter Plugins sammelten sich mit `usermodified` unbegrenzt; README schrieb „nicht festgelegt“ im Widerspruch zu 05 Abschnitt 9.3 | behoben | `lifecycle::pseudonymise_revoked()` und geplante Aufgabe `pseudonymise_approvals` (täglich, 2 Uhr): `usermodified` = 0 drei Jahre nach dem Widerruf; Frist im Docblock des Providers und in `privacy:metadata:approval`; README angeglichen; Bestätigung der vorläufigen Frist aus 05 in OP-7.N20-01; `lifecycle_test::test_pseudonymise_revoked_after_retention` | grün |
| QA-C0.1.1-003 | B-09 | niedrig | Doku, Register, andere Plugins | Register OP-7.Z02, Z12, Z17, Z18 nicht nachgezogen; Kommentar in `local_ltqplatform/db/uninstall.php` nannte weiter „flags and approvals“; kein Registerpunkt für die P5-Frist | behoben | Register aktualisiert (OP-7.Z02, Z17, Z18 umgesetzt, Z12 offen zur Bestätigung, neu OP-7.N20-CI, OP-7.N20-01 bis -03); Kommentar in `local_ltqplatform/db/uninstall.php` angeglichen (ohne Versionsänderung); die übrigen Plugins mit `purge()` nennen in Kommentar und README nur Flags (geprüft mit `grep`); Nachweis durch Lesen | grün |

Hinweis ohne eigenen Befund: `local_ltqaudit` übernimmt aus `other` von `approval_revoked` nur `feature` (Katalog). Das Feld `reason` steht im Standardprotokoll des Kerns; die Aufnahme in das Sicherheitsprotokoll ist als OP-7.N20-03 registriert.

## 5 Runden

- Runde 1 (2026-12-08): Entwicklung und Erstlauf, lokal auf Moodle 5.2.
- Runde 2 (2026-12-08): Reviews A und B für Inkrement 20, Reparatur und Nachtest lokal auf Moodle 5.2.6+ mit PostgreSQL 16. Regression je Suite einzeln: `local_ltqconsole` 84 Tests, 486 Assertions; `local_ltqcompliance` 73, 601; `local_ltqteamview` 60, 397; `local_ltqaudit` 54, 594; `local_ltqplatform` 98, 511; `tiny_ltqa11yhint` 27, 123; `theme_ltq` 421, 3289 (10 übersprungen, zweigabhängig); weitere Suiten mit `purge()` in der Deinstallation: `block_ltqgrading` 37, 185; `block_ltqnext` 67, 249; `factor_ltqrecovery` 35, 893; `local_ltqa11y` 47, 379; `local_ltqassessment` 38, 314; `local_ltqcontent` 98, 907; `local_ltqexam` 43, 365; `local_ltqfeedback` 54, 246; `local_ltqtemplates` 44, 765; `tool_ltqapidocs` 28, 1737; `tool_ltqexport` 62, 479; alle grün.
- CI-Runde 1: ausstehend (OP-7.N20-CI), Merge-Bedingung.

## 6 Risikoakzeptanzen

Keine offenen Befunde. Zur Entscheidung (OP-7.N20-01): Die Frist von drei Jahren nach dem Widerruf stammt aus der als vorläufig gekennzeichneten Zuordnung in 05 Abschnitt 9.3; die Freigabe selbst bleibt ohne Personenbezug unbegrenzt erhalten, auch für deinstallierte Plugins. Lokal nur Moodle 5.2 (OP-7.Q05).

## 7 Freigabe

Keine Freigabe: Inkrement 20, Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI). OP-7.Z18 gilt erst mit CI-Lauf und Merge als erledigt.

Offene Punkte: OP-7.N20-CI, OP-7.N20-01, OP-7.N20-03 im [Register offener Punkte](../../offene-punkte/README.md).

Quellen: Moodle Developer Docs „Events API“ (https://moodledev.io/docs/apis/core/events), „Task API“ (https://moodledev.io/docs/apis/subsystems/task), „Privacy API“ (https://moodledev.io/docs/apis/subsystems/privacy), „Data manipulation API“ (https://moodledev.io/docs/apis/core/dml) für delegierte Transaktionen; OWASP ASVS 4.0.3 (https://owasp.org/www-project-application-security-verification-standard/); DSGVO Art. 5 (https://eur-lex.europa.eu/eli/reg/2016/679/oj).
