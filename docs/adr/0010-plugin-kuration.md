# ADR-0010: Kriterien für die kuratierte Plugin-Suite und Umgang mit verbreiteten Plugins außerhalb der Suite

- Status: angenommen · Datum: 2026-11-14 · Grundlage: Phase 2 (`docs/phase-2/`) · Anforderungen: R-OS-01, R-OS-06, R-OS-07, R-CC-02, R-DS-01, R-DS-02, R-VK-01
- Kontext: In Phase 2 wurden 362 Drittplugins bewertet, darunter alle 193 meistinstallierten laut Moodle Marketplace (Datenstand 2026-10). 72 der Top 100 fallen aus der Suite. Häufige Gründe:
  - keine Freigabe für 5.2 oder 5.3 (z. B. format_tiles, tool_certificate, format_onetopic)
  - Kern reicht (z. B. mod_hvp neben dem Kern-H5P)
  - eigenes Theme gesetzt
  - US-Cloud-Abhängigkeit (mod_zoom, local_o365)
  - CDN- oder Tracker-Verweise
  
  Wechselkunden haben diese Plugins aber oft im Einsatz.
- Entscheidung:
  1. **Bündeln (B) nur, wenn alle Kriterien erfüllt sind:**
     - kostenlos und GPL-kompatibel
     - Freigabe für 5.0 bis 5.3 laut offizieller API
     - aktive Pflege
     - Privacy Provider vorhanden
     - keine externen CDNs oder Tracker
     - CI oder Tests vorhanden
     - Story-Bezug
     - eigene Barrierefreiheitsprüfung (axe und Screenreader) vor Aufnahme
  2. **Pinning:** Gebündelte Plugins laufen mit gepinnter Version je Moodle-Zweig in unserer CI-Matrix (US-E29-007). Fehler gehen als Beitrag an den Maintainer, kein Fork (Upstream first).
  3. **Verbreitete Plugins mit fehlender 5.x-Freigabe** (format_tiles, format_onetopic, tool_certificate, mod_coursecertificate): Wir kontaktieren den Maintainer und bieten Mitarbeit an Tests und Freigabe für 5.2 und 5.3 an. Nach erfolgter Freigabe folgt eine Neubewertung.
  4. **Migration:** Der Migrationsprozess (E20) erkennt Plugins außerhalb der Suite und bietet je Plugin ein Mapping an, entweder auf eine Kernfunktion oder ein Suite-Plugin. Wo das nicht geht, erhält der Kunde eine klare Aussage vor Vertragsschluss. Ohne Mapping gehen keine Daten verloren: Aktivitäten unbekannter Plugins werden im Migrationsbericht aufgeführt.
  5. **Kostenpflichtige Plugins** werden nie gebündelt (R-OS-06).
- Alternativen:
  - (a) die Top 100 möglichst vollständig bündeln: Upgrade-Risiko (PP-03), Plugin-Wildwuchs, Datenschutzrisiken
  - (b) Forks verbreiteter Plugins: hohe Pflegelast, widerspricht Upstream first
- Konsequenzen: Die Suite ist schlank (MVP: 7 gebündelte Drittplugins, 27 konfigurierte Kernfunktionen). Gleichzeitig braucht es ein Mapping-Werkzeug für Migrationen, US-Story folgt in E20. Maintainer-Beziehungen werden Teil des Community-Prozesses (US-E29-013).
