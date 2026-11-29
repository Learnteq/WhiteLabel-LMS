# Phase 2: Ergebnis Plugin-Analyse

Stand: 2026-11-14 · Status: abgeschlossen, Maintainer-Kontakte und Barrierefreiheitsprüfungen offen

> Hinweis: Stand bei Phasenabschluss; aktuelle Zahlen in [../00-zusammenfassung.md](../00-zusammenfassung.md). Der MVP-Zuschnitt dieser Phase entspricht Option A; verbindlich ist der MVP-Kern nach ADR-0025. Komponentennamen und KI-Paket-Schnitt folgen ADR-0011 und ADR-0017.

## Ergebnis
- **Dokumente:**
  - Entscheidungsmatrix: [01-entscheidungsmatrix.md](01-entscheidungsmatrix.md)
  - MVP-Liste: [02-mvp-liste.md](02-mvp-liste.md)
  - Eigenentwicklungs-Backlog: [03-eigenentwicklungs-backlog.md](03-eigenentwicklungs-backlog.md)
  
  Alle drei erzeugt `tools/build_matrix.py`, die Prüfung ergibt 0 Fehler.
- **Datengrundlage (Abruf 2026-11-14):**
  - Offizielle Plugin-API, 3288 Plugins: `data/plugin-verzeichnis.tsv`
  - Moodle Marketplace „Most installed“, 193 Plugins mit Installationszahl, Datenstand 2026-10: `data/popularitaet.json`, Methodik in `data/popularitaet-methodik.md`
  - Kerninventar Moodle 5.3.1, Build 20261112: `data/kern-plugins-moodle-5.3.1.txt`
  - Code-Evidenz je Plugin aus dem öffentlichen Repository: Privacy Provider, GPL-Header, Drittbibliotheken, CDN-Verweise, Tests, CI, letzter Commit. Liegt in `data/evidenz-*.json`, erzeugt von `tools/plugin_evidence.py`.
- **Umfang:**
  - 362 Drittplugins in 12 Kategorien bewertet
  - alle 193 meistinstallierten Plugins enthalten
  - dazu 9 Kern-Sammeleinträge und 70 Eigenentwicklungen ohne Vorlage
  - je Kategorie eine adversariale Gegenprüfung und eine abschließende Vollständigkeitsprüfung, die alle Must/MVP-Stories aus E02 bis E11, E16 und E17 abdeckt

| | A Core reicht | B bündeln | C eigenentwickeln | D weglassen |
|---|---|---|---|---|
| Drittplugins (362) | 51 | 42 | 3 | 266 |
| Top 100 nach Installationen | 11 | 17 | 0 | 72 |

Eigenentwicklungen: 73 Einträge, Schätzung **1180 PT** gesamt, davon **813 PT im MVP**. Darin nicht enthalten sind QA (ca. 30 %) und Design.

## MVP-Zuschnitt
- **7 gebündelte Drittplugins:** mod_customcert, mod_attendance, auth_saml2, logstore_xapi (mit Pseudonymisierung, ADR-0007), tiny_cloze, filter_multilang2, tiny_multilang2.
- **27 konfigurierte Kernfunktionen**, u. a.:
  - Report Builder, tool_lp, H5P, BigBlueButton, LTI 1.3, SCORM
  - tool_mfa, auth_oauth2 (statt auth_oidc), tool_brickfield, tool_dataprivacy, tool_policy
- **48 Eigenentwicklungen** mit 813 PT. Die größten:

| Komponente | PT | Risiko |
|---|---|---|
| Builder (local_builder) | 145 | hoch |
| Pflichtschulungen | 60 | hoch |
| Steuerkonsole | 48 | mittel |
| Audit-Zentrale | 40 | mittel |
| Kurs- und Dashboard-Overrides | 25 | mittel |
| datenschutzkonforme Aggregation | 25 | hoch |
| SSO-Assistent | 25 | mittel |
| Kursvorlagen | 25 | mittel |
| Presets | 20 | mittel |
| Barrierefreiheitserklärung | 18 | mittel |
| Setup-Assistent | 17 | mittel |

- **KI-Paket (R2, separat):**
  - B: aiprovider_openaicompatible (für selbst gehostete Open-Weight-Modelle über OpenAI-kompatible Endpunkte)
  - C: KI-Basis, Audit, Steuerung, Governance, Kennzeichnung, Fragenentwurf, Alternativtexte, Gliederung
  - D: 24 Plugins, u. a. wegen Direktaufrufen an Modelle am AI Subsystem vorbei, Freemium-Modellen oder Hochrisiko-Einstufung

## Wesentliche Befunde
1. **Viele populäre Plugins sind für 5.x nicht vollständig freigegeben.** Beispiele: format_tiles (5.0 und 5.1), tool_certificate (bis 5.2), mod_hvp (bis 5.2). Das bestätigt PP-03 aus Phase 3.
2. **Der Kern deckt mehr ab als angenommen.** H5P, BigBlueButton, MFA, Report Builder, Barrierefreiheitsprüfung (Brickfield), Kurs-Übersicht (seit 5.0), Subsections (ab 5.1) und Farbmodi (nur in 5.3, Feature Detection nötig, R-VK-03) sind enthalten.
3. **Ausschlüsse wegen Souveränität:**
   - mod_zoom und local_o365: US-Cloud, local_o365 zusätzlich mit kritischer CVE 2026 laut Sekundärquelle
   - theme_moove: Google Fonts, Analytics
   - mehrere Plugins mit CDN-Verweisen
4. **Barrierefreiheit:** Für kein Drittplugin gibt es einen belastbaren Nachweis. Vor dem Bündeln ist eine eigene Prüfung Pflicht (ADR-0010).
5. **Sicherheitshistorie:** nicht verifiziert. Moodle Security Advisories und NVD sind aus der Umgebung gesperrt, die Websuche fand nur Einzelbefunde.

## Entscheidungen
- **ADR-0010:** Kriterien der Suite (B nur bei vollständiger Erfüllung). Dazu Version-Pinning mit CI, Maintainer-Kooperation statt Fork und ein Migrations-Mapping für Plugins außerhalb der Suite.
- Bestätigt durch die Daten: ADR-0006 (Kern-KI mit 7 Providern, darunter Ollama), ADR-0007, ADR-0008.

## Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-2.01 | **MVP-Aufwand:** Eigenentwicklungen 813 PT plus QA ergeben ca. 1.060 PT, ohne Design, SaaS-Plattform und Theme-Grundgerüst. Das konkretisiert OP-1.02 (MVP-Umfang). | **geschäftsstrategisch, Entscheidung Auftraggeber** nach Phase 5 | Auftraggeber |
| OP-2.02 | Builder-Architektur (local-Plugin für Daten plus Theme-Rendering, Editor-Basis, z. B. GrapesJS: Lizenz und Barrierefreiheit prüfen) | ADR in Phase 5 | Moodle-Architekt |
| OP-2.03 | Maintainer kontaktieren: format_tiles, format_onetopic, tool_certificate, mod_coursecertificate (5.2/5.3), mod_customcert (Upstream-Beiträge), logstore_xapi (Pseudonymisierung) | Community | Produktleitung |
| OP-2.04 | Eigene Barrierefreiheitsprüfung aller B-Plugins im MVP (axe, NVDA, VoiceOver) | QA | A11y-Experte |
| OP-2.05 | Sicherheitshistorie aller B-Plugins aus den Moodle Security Advisories nachtragen. Dafür moodle.org freigeben oder manuell prüfen. | Security | Security-Berater |
| OP-2.06 | erledigt: US-E20-011 Plugin-Mapping bei Migration (Must, MVP) | Backlog | Produktleitung |
| OP-2.07 | Boost-Child oder Boost-Union-Child: Boost Union ist der stärkste Benchmark. Der Auftrag gibt Boost-Child vor, Boost Union dient als Referenz und Upstream-Partner. | bestätigt laut Auftrag | Architekt |

## Nächster Schritt
Phase 4 (Wettbewerbsvergleich mit 14 LMS). Phase 5 bündelt danach Architektur, Builder-ADR und belastbare Aufwände.
