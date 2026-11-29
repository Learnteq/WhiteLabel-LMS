# ADR-0027: Pflicht-Testtor vor jeder Produktionsfreigabe

- Status: angenommen (Vorgabe Auftraggeber) · Datum: 2026-11-24 · Ergänzt: ADR-0023 · Stories: US-E19-013, US-E23-004, US-E23-010, US-E29-006, US-E29-007 · Anforderungen: R-DOD-01, R-DOD-03, R-SEC-01, R-SEC-03, R-PERF-01
- Kontext: Der Auftraggeber verlangt, dass vor jeder Produktion immer Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests laufen. ADR-0023 deckt diese Arten weitgehend ab (Stufen S2, S4, S6, S10, S11). Es fehlten aber drei Dinge:
  - ein ausdrückliches Tor über alle fünf Arten,
  - End-to-End-Tests über die SaaS-Schicht,
  - Tests der Komponenten außerhalb von Moodle.
  
  Außerdem ließ die Hotfix-Regel den Performancetest entfallen.
- Entscheidung:
  1. **Tor Q-REL-00 „Fünf Testarten“** ist Voraussetzung jeder Produktionsfreigabe, also jedes Release, jeder Update-Welle und jedes Hotfixes. Es gilt für alle Komponenten: Moodle-Plugins, Theme, SaaS-Schicht (Portal, Kontroll-API, Operator, Billing-Adapter), Ökosystem-Apps und das Helm-Chart. Keine der fünf Arten darf entfallen.

     | Testart | Mindestumfang | Werkzeuge |
     |---|---|---|
     | Unit | alle Unit-Tests grün; neue und geänderte Logik mit Tests; Abdeckung der geänderten Zeilen mindestens 80 % | PHPUnit; Testframework der jeweiligen Sprache der SaaS-Komponenten |
     | Integration | Zusammenspiel der Komponenten mit Datenbanken (PostgreSQL, MariaDB, MySQL laut Matrix), Cache, Web Services, Hooks, Privacy API; Vertragstests der Erweiterungspunkte und APIs; SaaS-Schicht gegen Operator, Billing und Moodle-Instanz | PHPUnit (S2, S3), Gesamtsuite (S6), API-Vertragstests gegen OpenAPI |
     | End-to-End | Behat-Szenarien der Akzeptanzkriterien (S4) und durchgehende Abläufe auf Staging: Bestellung, Provisionierung, Login (SSO), Kurs aus Vorlage, Abgabe und Bewertung, Zertifikat, Export bzw. Exit; Upgrade-Pfad (S7) | Behat, Playwright |
     | Performance | Lasttest des Prüfungsszenarios mit Schwellen aus Q-REL-05, Frontend-Budgets und Lighthouse auf den Kernseiten | k6, Lighthouse CI |
     | Sicherheit | SAST, Abhängigkeits- und Image-Scan, DAST auf Staging, Advisory-Abgleich gebündelter Plugins, Security-Review; Penetrationstest durch externe Prüfstelle vor dem ersten Produktivbetrieb und danach mindestens jährlich sowie vor jedem Major-Release | Psalm-Taint, Trivy bzw. Grype, OWASP ZAP, externe Prüfung |

  2. **Hotfixes:** Bei kritischen Sicherheitsupdates darf der Umfang je Testart verkürzt werden, aber keine Art entfallen. Pflicht bleiben:
     - Unit- und Integrationstests der geänderten Komponenten,
     - die End-to-End-Kernabläufe,
     - ein verkürzter Lasttest von 15 Minuten mit denselben Schwellen,
     - SAST, Abhängigkeits-Scan und DAST.
  3. **Nachweis:** Der Freigabebericht (US-E19-013/AK4) enthält je Testart Ergebnis, Umfang und Protokoll. Fehlt eine Testart, ist die Freigabe technisch gesperrt.
- Alternativen: Freigabe nach Risikoabschätzung ohne Pflicht aller Arten. Das widerspricht der Vorgabe des Auftraggebers.
- Konsequenzen:
  - Die Hotfix-Regel in `phase-5/06-qualitaet-und-ci.md`, Abschnitt 5.2, ist angepasst.
  - Für Penetrationstests ist Budget nötig (OP-5.BUD).
  - Die SaaS-Komponenten brauchen eigene Unit- und Integrationstests. Der Aufwand ist in Block 7 „CI und QA“ des Aufwandsplans zu berücksichtigen, die Nachschätzung erfolgt in Phase 7.
