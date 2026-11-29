# ADR-0028: QA-Bericht je Release und verbindlicher Reparatur- und Patchzyklus

- Status: angenommen (Vorgabe Auftraggeber) · Datum: 2026-11-24 · Ergänzt: ADR-0023, ADR-0027 · Stories: US-E19-013, US-E23-004, US-E29-005, US-E29-017 · Anforderungen: R-DOD-01, R-SEC-03
- Kontext: Der Auftraggeber verlangt, dass zu jedem Major-Release Tests gebaut, ausgeführt und in QA-Berichten dokumentiert werden. Befunde sind anschließend zu reparieren und zu patchen.
- Entscheidung:
  1. **Tests mit jeder Story:** Tests entstehen mit jeder Story als Teil der Definition of Done, nicht nachträglich. Jeder behobene Fehler bekommt einen Regressionstest.
  2. **QA-Bericht:** Jedes Major-Release erhält einen vollständigen QA-Bericht nach `qa/qa-bericht-vorlage.md`, mit allen fünf Testarten und allen Release-Toren. Minor- und Patch-Releases sowie Hotfixes erhalten einen verkürzten Bericht.
  3. **Schwere und Freigabe:** Befunde werden nach Schwere eingestuft. Kritische und hohe Befunde blockieren die Freigabe. Mittlere sind nur mit dokumentierter Risikoakzeptanz und Frist zulässig.
  4. **Patchzyklus:** analysieren, an der betroffenen Stelle beheben, Regressionstest ergänzen, nachtesten, Bericht als neue Runde fortschreiben. Das wiederholt sich, bis die Freigabebedingung erfüllt ist. Fehler in Kern oder Drittplugins gehen upstream statt in einen Fork (ADR-0010), mit Gegenmaßnahme bis zum Fix.
  5. **Ablage:** Prozess in `qa/qa-prozess.md`, Berichte unter `qa/berichte/`.
- Alternativen: QA nur über CI-Protokolle ohne Bericht. Das ist für Audits und Kunden der öffentlichen Hand nicht ausreichend nachvollziehbar.
- Konsequenzen: Der QA-Aufwand je Major-Release steigt. Er ist im Block „CI und QA“ (30 % Zuschlag) enthalten und wird in Phase 7 nachgeschätzt. Der erste QA-Bericht entsteht mit dem MVP-Release-Kandidaten.
