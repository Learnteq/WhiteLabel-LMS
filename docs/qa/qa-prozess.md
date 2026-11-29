# QA-Prozess je Release

Stand: 2026-11-24 · Grundlage: ADR-0023, ADR-0027, ADR-0028

## Ablauf
```mermaid
flowchart LR
  A["Tests bauen<br/>mit jeder Story"] --> B["Release-Kandidat<br/>Q-REL-00 bis Q-REL-11"]
  B --> C["QA-Bericht<br/>je Release"]
  C --> D{"Befunde?"}
  D -- "ja" --> E["Reparieren und patchen<br/>mit Regressionstest"]
  E --> F["Nachtest<br/>betroffene Testarten plus Regression"]
  F --> C
  D -- "nein, oder nur akzeptierte niedrige" --> G["Freigabe<br/>Produktion"]
```

## 1 Tests bauen
- Jede Story liefert ihre Tests mit. Das ist Teil der Definition of Done (`phase-5/06-qualitaet-und-ci.md`, Abschnitt 9):
  - Unit- und Integrationstests (PHPUnit bzw. Testframework der SaaS-Komponente)
  - Behat-Szenarien aus den Akzeptanzkriterien
  - bei Bedarf Last- und Sicherheitsprüfungen
- Ohne Tests wird kein Pull Request gemergt.
- Jeder behobene Fehler erhält einen Regressionstest, der den Fehler vorher nachweislich reproduziert.

## 2 Testen und QA-Bericht
- **Major-Release** (MVP, R1.5, R2, R3 und jede Hauptversion): vollständiger Durchlauf aller fünf Testarten (Q-REL-00) und aller Release-Tore Q-REL-01 bis Q-REL-11. Dazu kommt ein QA-Bericht nach [qa-bericht-vorlage.md](qa-bericht-vorlage.md).
- **Minor- und Patch-Releases sowie Hotfixes:** QA-Bericht im verkürzten Umfang nach ADR-0027 Nr. 2. Keine Testart entfällt.
- **Ablage:** `qa/berichte/<version>-qa-bericht.md`, mit Protokollen am Release-Tag. Berichte werden nicht nachträglich geändert; Nachtests erscheinen als neue Runde im selben Bericht.

## 3 Befunde einstufen

| Schwere | Beispiele | Freigabe | Frist bis Patch |
|---|---|---|---|
| kritisch | Datenverlust, Sicherheitslücke CVSS ab 9,0, Ausfall einer Kernaufgabe für alle | blockiert | sofort, Hotfix |
| hoch | Sicherheitslücke CVSS 7,0 bis 8,9, WCAG-AA-Verstoß bei Kernaufgabe, Lastschwelle verfehlt, Fehler ohne Umgehung | blockiert | vor Freigabe |
| mittel | Fehler mit Umgehung, Abweichung von AK ohne Datenrisiko | Freigabe nur mit dokumentierter Risikoakzeptanz der Produktleitung | nächstes Minor-Release, höchstens 30 Tage |
| niedrig | kosmetisch, Text | Freigabe möglich | Backlog, priorisiert |

## 4 Reparieren und patchen
1. Befund mit ID `QA-<version>-nnn` im Bericht und als Ticket anlegen. Dazu gehören Testart, Schwere, betroffene Komponente und Story, Reproduktion und Protokoll.
2. Die Ursache wird analysiert und an der betroffenen Stelle behoben. Für Fehlerbehebungen gilt das Minimalprinzip (Arbeitsregeln in `../README.md`).
3. Ein Regressionstest kommt in die Suite und läuft in jedem künftigen Release.
4. **Nachtest:** die betroffene Testart vollständig, dazu Unit, Integration und End-to-End der Komponente. Bei Sicherheitsbefunden kommt ein Nachweis gegen den ursprünglichen Angriff dazu.
5. Der Bericht wird als neue Runde fortgeschrieben, bis keine offenen Befunde der Stufe hoch oder kritisch bleiben.
6. Sicherheitslücken in gebündelten Drittplugins oder im Moodle-Kern werden nicht lokal geforkt. Der Fix geht upstream und gegebenenfalls über Responsible Disclosure (security.txt, US-E19-011). Bis dahin greift eine Gegenmaßnahme wie Feature-Flag oder Konfiguration, und eine Mindestversion wird gesetzt (US-E29-017).

## 5 Freigabe
Freigegeben wird erst, wenn alle Tore grün sind und keine offenen Befunde der Stufe hoch oder kritisch bestehen. Der Freigabebericht (US-E19-013/AK4) verweist auf den QA-Bericht.
