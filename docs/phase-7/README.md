# Phase 7: Umsetzung in Inkrementen

Stand: 2026-12-01 · Bezug: [Phase 5, Releaseplan](../phase-5/08-aufwand-und-releaseplan.md), [QA-Prozess](../qa/qa-prozess.md), [Register offener Punkte](../offene-punkte/README.md)

Phase 7 setzt die Moodle-Plugins in kleinen Inkrementen um. Jedes Inkrement endet mit einem QA-Bericht nach [Vorlage](../qa/qa-bericht-vorlage.md): Review (Runde 1), Reparatur mit Regressionstests und Nachtest (Runde 2), bei Bedarf eine CI-Runde. Inkremente sind Vorabversionen (MATURITY_ALPHA) und keine Releases; die Release-Tore Q-REL-01 bis Q-REL-11 laufen erst für den Release-Kandidaten.

## Inkremente

| Inkrement | Komponente und Version | Umfang | Status | QA-Bericht |
|---|---|---|---|---|
| 1 | `local_ltqconsole` 0.1.0 | Steuerkonsole: Flag-Dienst, Hook `feature_registration` (ADR-0013), Freigaben nach ADR-0007, Webservices, Privacy Provider | Review und Nachtest abgeschlossen; offen: Behat und Matrix 5.1/5.2 in der CI, Screenreader-Prüfung | [local_ltqconsole 0.1.0](../qa/berichte/local_ltqconsole-0.1.0-qa-bericht.md) |
| 2 | `theme_ltq` 0.1.0 | Boost-Child auf den Tokens aus Phase 6: SCSS-Callbacks, Markenfarbe mit Kontrastprüfung, Farbmodus, lokale Schriften, Template-Overrides, Privacy Provider | Review, Nachtest und CI-Runde abgeschlossen; ein niedriger Befund zurückgestellt | [theme_ltq 0.1.0](../qa/berichte/theme_ltq-0.1.0-qa-bericht.md) |
| 3 | `local_ltqbuilder` 0.1.0, `theme_ltq` 0.1.1 | Builder-Kern serverseitig ohne visuellen Editor: Datenmodell, Schema und Validator, Blockregister mit Hook, 7 Blocktypen, Rendering mit MUC, Revisionen und Sperre, Prüfregeln R01 bis R11, Verwaltung, Webservices, Vorschau mit Token, Privacy, Feature-Flag; Theme-Slot `frontpage`; Spike OP-5.T02 | Review (Runde 1) und Nachtest (Runde 2) abgeschlossen, alle 14 Review-Befunde behoben; offen: JavaScript-Szenarien und Matrix 5.1/5.2 in der CI (OP-7.B06) | [local_ltqbuilder 0.1.0](../qa/berichte/local_ltqbuilder-0.1.0-qa-bericht.md) |
| 4 | `local_ltqbuilder` 0.2.0, `theme_ltq` 0.1.2 | Teil A: visueller Editor auf den Webservices aus Inkrement 3 (Strukturbaum, Bibliothek, Eigenschaften, Prüfleiste, Live-Vorschau, Sperre, Rückgängig, Revisionsvergleich), Schriften in der Vorschau; Teil B: restliche MVP-Blocktypen B04 bis B16, Slot `login`, Starter-Sites SS01 bis SS05, Export und Import | Review (Runde 1) und Nachtest (Runde 2) abgeschlossen, alle 12 Review-Befunde behoben (1 hoch, 5 mittel, 6 niedrig); offen: JavaScript-Szenarien und Matrix 5.1/5.2 in der CI (OP-7.B06), Screenreader-Test (OP-7.B07), Restrisiko der Browser-Kopie (OP-7.B09) | [local_ltqbuilder 0.2.0](../qa/berichte/local_ltqbuilder-0.2.0-qa-bericht.md) |

## Ergebnisse und Entscheidungen

- [Spike OP-5.T02: Editor-Basis des Builders](spike-op-5-t02-editor-basis.md): Eigenbau statt GrapesJS bestätigt, [ADR-0015](../adr/0015-builder-architektur.md) angenommen.
- Offene Punkte aus Phase 7: OP-7.B01 bis OP-7.B09 im [Register offener Punkte](../offene-punkte/README.md); OP-7.B01 (Schriften), B02, B03 und B05 sind mit Inkrement 4 erledigt.
- Screenshots der Verwaltung, des Editors, der Starter-Sites und der Startseite in Hell und Dunkel: `design/screenshots/builder-*.png`.
