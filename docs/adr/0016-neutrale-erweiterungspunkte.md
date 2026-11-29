# ADR-0016: Neutrale Erweiterungspunkte des Kerns für optionale Pakete

- Status: vorgeschlagen · Datum: 2026-11-14 · Stories: US-E28-001, US-E28-002, US-E28-003, US-E28-004, US-E28-005, US-E28-006, US-E28-007, US-E28-008, US-E28-009, US-E28-010, US-E28-011, US-E25-008, US-E13-004 · Anforderungen: R-KI-03, R-KI-05, R-KI-06, R-KI-10, R-CC-01, R-CC-03, R-DS-01, R-OS-04, R-VK-04, R-DOD-05 · Grundlage: [Phase 5, Erweiterungspunkte und KI-Paket](../phase-5/03-ki-erweiterungspunkte.md) Abschnitt 3, ADR-0004, ADR-0005, ADR-0011, ADR-0013, ADR-0015
- Kontext:
  - Theme und Plugin-Suite sollen ab dem MVP Erweiterungen durch optionale Pakete und Drittanbieter aufnehmen, ohne diese Pakete zu kennen (ADR-0004). Ohne Registrierung darf nichts sichtbar sein, auch kein Hinweis „nicht installiert“. Das Herkunftsfeld ist ein neutrales Kern-Metadatum (ADR-0005).
  - Fakten aus github.com/moodle/moodle (Abruf 2026-11-14):
    - Moodle-Hooks können von jedem Plugin definiert werden; der Hook-Manager ruft Callbacks ohne Ausnahmebehandlung auf und prüft die Existenz der Hook-Klasse nicht (Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php).
    - Report-Builder-Datenquellen werden über den Namensraum `<komponente>\reportbuilder\datasource` gefunden (Zweig MOODLE_503_STABLE, Pfad public/reportbuilder/classes/manager.php, `manager::get_report_datasources()`).
    - Editor-Erweiterungen sind TinyMCE-Plugins des Plugintyps `tiny` (Zweig MOODLE_503_STABLE, Pfad public/lib/editor/tiny/plugins/).
    - Die Ausgabe-Hooks des Kerns sind in 5.0 bis 5.3 bis auf `before_requirejs_config` und `before_import_map_config` (ab 5.3) gleich (Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad lib/classes/hook/output/ bzw. public/lib/classes/hook/output/).
    - Die Admin-Kategorie `ai` wird im Kern ohne Ausblende-Bedingung angelegt, anders als etwa `badges` (Zweig MOODLE_503_STABLE, Pfad public/admin/settings/top.php).
  - Ohne festgelegte Erweiterungspunkte würde jedes optionale Paket eigene Wege in Theme und Plugins suchen; das führt zu Template-Overrides, Querabhängigkeiten oder Code mit Paketbezug im Kern.
- Entscheidung:
  1. **Katalog.** Theme und Suite bieten 16 Erweiterungspunkte EP-01 bis EP-16 nach Abschnitt 3.2 des Grundlagendokuments. Arten: eigene Hooks (Ausgaberegionen des Themes `theme_ltq\hook\region_extend`, Layout-Slots, Blocktypen des Builders, Berichtsquellen, Aufbewahrungskategorien, Feature-Registrierung), Events mit Katalog, lesende Web Services mit Feldprofilen, strukturierte Metadaten mit Herkunftsfeld, Kompetenzkennungen, xAPI-Ausgang, Erweiterungsübersicht, ausblendbare Verwaltungsbereiche sowie die Kern-Mechanismen TinyMCE-Plugins und Nutzerpräferenzen.
  2. **Neutralität.** Kein Erweiterungspunkt, keine Payload, kein Sprachstring und keine Dokumentation nennt ein bestimmtes optionales Paket oder dessen Technologie. Die statische Prüfung aus ADR-0011 gilt auch für die Dokumentation der Erweiterungspunkte.
  3. **Unsichtbarkeit ohne Registrierung.** Regionen, Gruppen, Menüs und Berichtskacheln entstehen erst mit mindestens einem Beitrag. Die Prüfung erfolgt per DOM-Vergleich gegen eine Referenz ohne Registrierung.
  4. **Fehlerisolation.** Eigene Hooks sammeln Beiträge als Fabrikfunktionen ein; der auslösende Code ruft jede einzeln mit Ausnahmebehandlung auf, protokolliert Fehler mit Komponentenname und rendert die Seite vollständig.
  5. **Pflichtangaben je Registrierung:** Komponente, Capability, Feature-Schlüssel nach ADR-0013. Registrierungen ohne Capability werden abgewiesen und im Entwicklerlog gemeldet.
  6. **Kern vor Eigenbau.** Wo der Kern einen Mechanismus hat (Events, Web Services, Report Builder, TinyMCE, Nutzerpräferenzen, Backup), wird er genutzt; eigene Hooks nur, wo der Kern keinen Punkt bietet.
  7. **Stabilitätsstufen** stabil, experimentell, Kern mit den Zusagen aus Abschnitt 3.3 des Grundlagendokuments. Stabile Punkte ändern sich nur abwärtskompatibel, Entfernen erst nach einem Release mit Deprecation-Hinweis.
  8. **Vertragstests und Beispiel-Plugin.** Jeder stabile Punkt hat eine eingecheckte Signaturdatei und einen Vertragstest auf allen Versionen der CI-Matrix. Das Beispiel-Plugin `local_ltqexample` registriert sich an allen eigenen Hooks und enthält keinen Bezug zu einem optionalen Paket.
  9. **Herkunftsfeld.** `local_ltqcontent` führt die Werte `manual`, `imported`, `template`, `machine`, `machine_edited` mit Verfahren, prüfender Rolle und Datum. Abbildung auf LOM und IPTC Digital Source Type nach Abschnitt 3.4. Die Anzeige ist neutral formuliert und nur bei gesetztem Wert sichtbar.
  10. **Ausblendbare Verwaltungsbereiche** (EP-15) sind ein allgemeiner Mechanismus der Konsole. Das Preset „souverän“ belegt ihn mit den Kern-Kategorien `ai` und `aireports`; das ist Konfiguration, kein Code mit Paketbezug.
- Alternativen:
  - (a) Optionale Pakete überschreiben Templates des Themes: Konflikte zwischen Paketen, Theme-Updates brechen Pakete, kein Vertragstest möglich.
  - (b) Nur Kern-Hooks ohne eigene Punkte: Kursseiten-Regionen, Builder-Blöcke und Berichtsquellen der Audit-Zentrale wären nicht erreichbar.
  - (c) Erweiterungspunkte mit Paketbezug (z. B. „Assistenz-Slot“): einfacher zu erklären, verletzt aber R-KI-03 und ADR-0004.
  - (d) Statusanzeige „Erweiterung nicht installiert“ an jedem Punkt: verletzt R-KI-06.
- Konsequenzen:
  - Die Erweiterungspunkte sind öffentliche Schnittstellen mit Pflegeaufwand und Deprecation-Prozess. Ihr Katalog ist Teil der Entwicklerdoku (US-E29-015).
  - Aufwand außerhalb des Phase-2-Backlogs im MVP: 59 bis 91 PT (Schätzung, Abschnitt 12 des Grundlagendokuments). Die Komponentennamen `local_ltqcontent` (Inhalts-API, Feldprofile, Metadaten und Herkunftsfeld) und `local_ltqaudit` sind im Namensregister der Gesamtarchitektur bestätigt (OP-5.K09, erledigt); der frühere Arbeitsname `local_ltqmeta` entfällt.
  - Ohne `theme_ltq` gibt es die Ausgaberegionen EP-01 nicht; Erweiterungen müssen dann auf Kern-Hooks ausweichen oder entfallen. Das ist für das Produkt akzeptiert, weil `theme_ltq` gesetzt ist.
  - Die Wirksamkeit von `$ADMIN->prune()` aus einem local-Plugin ist eine Annahme mit Spike.
