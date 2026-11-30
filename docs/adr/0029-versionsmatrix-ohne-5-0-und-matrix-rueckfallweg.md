# ADR-0029: Versionsmatrix ohne Moodle 5.0 und Rückfallweg für Matrix

- Status: angenommen (Entscheidungen Auftraggeber 2026-11-30) · Datum: 2026-11-30 · Ändert: R-VK-01, ADR-0012 Nr. 1, ADR-0023 (Matrix), ADR-0026 (A07) · Grundlage: `offene-punkte/op-5-produktentscheide.md` (OP-5.MA-04), `offene-punkte/op-5-annahmen-kern.md` (A-OE-09)
- Kontext:
  - Moodle 5.0 erhält seit dem 5. Oktober 2026 keine Sicherheitsfixes mehr. Ein Betrieb auf 5.0 widerspricht OWASP ASVS L2, dem Security-Review (US-E19-013) und der DSGVO-Pflicht zu angemessener Sicherheit.
  - `communication_matrix` ist im Kern 5.0 bis 5.3 als Alpha gekennzeichnet, liegt hinter einem experimentellen Schalter und ist fest an Synapse gebunden.
- Entscheidung:
  1. **Versionsmatrix:** unterstützt werden Moodle 5.1, 5.2 und 5.3 LTS, vorbereitet auf 6.x. 5.1 und 5.2 bleiben nur bis zum Ende ihrer Sicherheitspflege in der Matrix. Im SaaS laufen ausschließlich Versionen mit Sicherheitspflege.
  2. **Plugin-Metadaten:** `$plugin->requires = 2025100600` (5.1) und `$plugin->supported = [501, 503]` statt [500, 503] in ADR-0012 Nr. 1.
  3. **CI:** Jobs für 5.0 entfallen aus Ring 1 und Ring 2 (ADR-0023). Die Zahl der Jobs wird in Phase 7 beim Aufbau der Pipeline neu festgelegt.
  4. **Migration:** Der Upgrade-Pfad von 5.0 auf 5.1, 5.2 und 5.3 bleibt getestet (US-E29-007, US-E20-011), weil Wechselkunden von 5.0 kommen. Dazu gehört auch der Wechsel auf das public-Verzeichnis. Laufzeitunterstützung für 5.0 gibt es nicht.
  5. **Matrix (A07):** Die Kommunikations-App nutzt nicht den Alpha-Provider des Kerns. Sie bindet Matrix über die standardisierte Client-Server-API an und ist damit nicht an Synapse gebunden. Der Kern-Provider wird neu bewertet, sobald er im Kern als stabil gekennzeichnet ist.
- Alternativen:
  - 5.0 nur für Selbsthosting: verworfen, weil auch Selbsthoster ohne Sicherheitspflege gefährdet sind und der Testaufwand bliebe.
  - 5.0 voll behalten: verworfen wegen des Sicherheitskonflikts.
  - Kern-Alpha für Matrix zulassen: verworfen wegen des Risikos von Brüchen bei Kern-Updates.
- Konsequenzen:
  - R-VK-01 ist angepasst.
  - Nennungen von „5.0 bis 5.3“ in älteren Dokumenten gelten als historischer Stand. Für Laufzeit und CI gilt diese ADR.
  - Feature Detection für 5.0-Besonderheiten entfällt, das vereinfacht die Kompatibilitätsschicht.
  - Der Aufwand für A07 steigt für die eigene Anbindung um geschätzt 5 bis 10 PT in R3 (Annahme, Nachschätzung in Phase 7).
