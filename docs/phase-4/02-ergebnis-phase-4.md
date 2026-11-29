# Phase 4: Ergebnis Wettbewerbsvergleich

Stand: 2026-11-14 · Status: abgeschlossen, Quellen teilweise eingeschränkt verifiziert

## Ergebnis
- **Hauptdokument:** [01-wettbewerbsvergleich.md](01-wettbewerbsvergleich.md). Es enthält Methodik, Kurzprofile, Bewertungsmatrix K01 bis K15, Feature-Gap-Matrix, Lückenliste, USPs, Positionierung, Quellenverzeichnis und Prüfprotokoll.
- **Daten:**
  - 15 Wettbewerber-Datensätze: `data/wettbewerber-*.json`
  - maschinenlesbare Gap-Matrix: `data/gap-matrix.json`
- **Verglichen:** Canvas, D2L Brightspace, Blackboard Learn Ultra, Docebo, TalentLMS, 360Learning, LearnWorlds, Absorb, Totara, Moodle Workplace, Open LMS, ILIAS, OpenOlat, iSpring Learn und MoodleCloud. Zum Vergleich stehen außerdem Standard-Moodle 5.3 und [PRODUKTNAME] (MVP und R2 als Zielbild) in der Matrix.
- **Umfang:** 111 Features in 15 Kriterien. Von 225 Kriterienbewertungen der Wettbewerber sind 185 belegt, 40 sind „nicht bewertet“.

## Kernbefunde

| | Mittelwert (1 bis 5) |
|---|---|
| Standard-Moodle 5.3 | 3,00 |
| bester Wettbewerber (D2L Brightspace) | 3,78 |
| [PRODUKTNAME] MVP (Zielbild) | 3,53 |
| [PRODUKTNAME] R2 (Zielbild) | 4,13 |

1. **Stärken und Schwächen von Standard-Moodle:** Moodle liegt bei Kommunikation, Standards, Barrierefreiheit, Datenschutz, Lizenz und Preis über dem Wettbewerbsmittel. Bei Bedienung, Autoring, Mobile, Analytics, Automatisierung, White-Label und E-Commerce liegt es darunter. Das deckt sich mit Phase 3.
2. **Stand von [PRODUKTNAME]:** Im MVP liegt [PRODUKTNAME] noch bei Mobile, Gamification, Analytics, KI (bewusst, ADR-0003), White-Label und E-Commerce unter dem Mittel. Ab R2 ist es nur noch bei Gamification (bewusst, ADR-0007) und KI darunter.
3. **Proprietäre Wettbewerber:** Der Markt ist bei Lizenz und Preis am schwächsten (Mittel K14 2,67, K15 2,58). 9 von 15 Anbietern veröffentlichen keine Preise. Lange Laufzeiten und kostenpflichtige Datenrückgabe kommen vor, etwa bei 360Learning.
4. **Hosting:** Mehrere Anbieter hosten nachweislich in den USA (TalentLMS, Blackboard Learn SaaS) oder übermitteln Daten in Drittländer. EU-Regionen gibt es oft nur in Enterprise-Paketen (Docebo).

## Lücken und Entscheidungen
- **26 Lücken:** 19 werden geschlossen, 7 bewusst nicht.
- **Geschlossen über bestehende Stories oder 5 neue:**
  - US-E02-013 Lernkatalog
  - US-E18-012 extern geprüfter Konformitätsbericht
  - US-E19-017 öffentliche Liste der Unterauftragsverarbeiter
  - US-E27-014 Übersetzungsentwurf (nur KI-Paket)
  - US-E27-015 Hilfeassistent für Admins (nur KI-Paket)
- **Bewusst nicht geschlossen:**
  - gebrandete Store-App je Mandant (Won't)
  - Ranglisten (ADR-0007)
  - Prämienshop (Won't)
  - KI-Avatare und KI-Video
  - vollständiges SCORM 2004 (Clean Core, Weg über cmi5)
  - Mandanten innerhalb einer Instanz (Trennung je Instanz)
  - Abrechnung nach aktiven Nutzern
- **KI-Lücken** werden ausschließlich im KI-Paket geschlossen.

## Top 5 USPs für Vertrieb und Ausschreibungen
1. Digitale Souveränität ab Werk (U09)
2. Betrieb ohne Upgrade- und Ausfallrisiko (U12, ADR-0009)
3. Clean Core mit kuratierter Suite (U11, ADR-0010)
4. Garantierter Exit mit Vollexport und Betreiberwechsel (U14)
5. Mitbestimmungsfeste Auswertungen (U10, ADR-0007, ADR-0008)

## Offene Punkte (Auszug, vollständig in Abschnitt 8 des Hauptdokuments)

| ID | Punkt | Art |
|---|---|---|
| OP-4.05 | **Hosting:** Anbieter und Standort (eigene Learnteq-Cloud in DE, ggf. CH), Verzicht auf US-Hyperscaler, Nachweise ISO 27001 oder BSI C5 | **geschäftsstrategisch, Entscheidung Auftraggeber** |
| OP-4.06 | **Preismodell:** Höhe der Paketpreise; dürfen Partner nach aktiven Nutzern abrechnen? | **geschäftsstrategisch, Entscheidung Auftraggeber** (Phase 8) |
| OP-4.01, OP-4.09 | Belege nachziehen: Herstellerseiten von Canvas, D2L, Blackboard, Docebo, TalentLMS, iSpring, 360Learning und Totara sind aus der Arbeitsumgebung nicht erreichbar. Die Befunde stützen sich auf Seitenauszüge. | Marktanalyse |
| OP-4.04 | Umfang der SCORM-2004-Unterstützung im Kern verifizieren | Moodle-Architekt |
| OP-4.07 | Zuordnung von Open LMS: Learning Pool laut Auftrag, Learning Technologies Group laut Quellen | Marktanalyse |

## Nächster Schritt
Phase 5 (Produktkonzept und Architektur). Sie bündelt die ADRs zu Mandantenstrategie, KI-Erweiterungspunkten, Open-Source-Strategie und Builder-Architektur mit belastbaren Aufwänden. Vorher brauche ich Ihre Richtung zu OP-4.05 (Hosting), weil sie das Deployment-Konzept bestimmt.
