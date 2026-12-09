# Architecture Decision Records

Format: Kontext, Entscheidung, Alternativen, Konsequenzen, Status. Nummerierung fortlaufend, nie wiederverwendet.

| ADR | Titel | Status | Phase |
|---|---|---|---|
| [0001](0001-docs-as-code.md) | Dokumentation als Docs-as-Code | angenommen | 1 |
| [0002](0002-story-schema.md) | Persona-, Epic- und Story-Schema mit stabilen IDs | angenommen | 1 |
| [0003](0003-release-schnitt.md) | Release-Schnitt MVP/R2/R3 und KI nie im MVP; ergänzt um R1.5 durch [ADR-0025](0025-mvp-kern-und-team.md) | angenommen | 1 |
| [0004](0004-ki-beitraege-ueber-registrierung.md) | KI-Beiträge zu Kernmodulen nur über neutrale Registrierung | angenommen | 1 |
| [0005](0005-herkunftsfeld-neutral.md) | „Herkunft des Inhalts“ als neutrales Kern-Metadatum | angenommen | 1 |
| [0006](0006-kern-ki-gesperrt.md) | KI-Funktionen des Moodle-Kerns ohne KI-Paket deaktiviert und gesperrt | angenommen | 1 |
| [0007](0007-personenbezogene-auswertungen.md) | Personenbezogene Auswertungen nur nach dokumentierter Freigabe | angenommen | 1 |
| [0008](0008-kern-lernanalytics-aus.md) | Prognosemodelle der Moodle-Lernanalytics ab Werk aus | angenommen | 1 |
| [0009](0009-betrieb-vor-oberflaeche.md) | Betriebsstabilität ist MVP-Kern | angenommen | 3 |
| [0010](0010-plugin-kuration.md) | Kriterien der Plugin-Suite und Umgang mit verbreiteten Plugins außerhalb | angenommen | 2 |
| [0011](0011-praefix-und-komponentenschnitt.md) | Präfix „ltq“ und Komponentenschnitt der Plugin-Suite | angenommen | 5 |
| [0012](0012-versionsstrategie.md) | Versionsstrategie für Moodle 5.0 bis 5.3 und Vorbereitung auf 6.0 | angenommen | 5 |
| [0013](0013-feature-flags-und-presets.md) | Feature-Flag- und Preset-Mechanismus der Suite | angenommen | 5 |
| [0014](0014-theme-und-token-architektur.md) | Theme- und Token-Architektur | vorgeschlagen | 5 |
| [0015](0015-builder-architektur.md) | Builder-Architektur | angenommen | 5 |
| [0016](0016-neutrale-erweiterungspunkte.md) | Neutrale Erweiterungspunkte des Kerns für optionale Pakete | vorgeschlagen | 5 |
| [0017](0017-ki-paket-architektur.md) | Architektur des KI-Pakets | vorgeschlagen | 5 |
| [0018](0018-mandantenstrategie.md) | Mandantenstrategie: eine Instanz je Kunde in eigener Zelle | angenommen | 5 |
| [0019](0019-hosting-und-plattform.md) | Hosting und Plattform: Kubernetes ohne Anbieterbindung in Rechenzentren in Deutschland | vorgeschlagen, Hosting bewusst offen (Entscheidung vor Phase 7) | 5 |
| [0020](0020-saas-portal-provisionierung-billing.md) | SaaS-Portal, Provisionierung und Billing aus offenen Komponenten | vorgeschlagen (hängt an ADR-0019 und OP-4.05); Lizenz der SaaS-Schicht entschieden 2026-11-14 (OP-5.SD-07) | 5 |
| [0021](0021-open-source-strategie.md) | Open-Source-Strategie: Repository je Komponente, Lizenzen nach Schicht, DCO und Upstream first | angenommen (SaaS-Schicht nach Entscheidung des Auftraggebers 2026-11-14; Ökosystem-Apps nach Entscheidung 2026-11-18, ADR-0026); Forgejo-Plattform vorgeschlagen (OP-5.SP-06, OP-5.SP-09) | 5 |
| [0022](0022-security-und-privacy-architektur.md) | Security- und Privacy-Architektur | vorgeschlagen | 5 |
| [0023](0023-test-und-ci-strategie.md) | Test- und CI-Strategie | vorgeschlagen | 5 |
| [0024](0024-datenmodell-und-api-konventionen.md) | Datenmodell- und API-Konventionen | vorgeschlagen | 5 |
| [0025](0025-mvp-kern-und-team.md) | MVP-Kern (Option B) mit 10 Personen | angenommen (Entscheidung Auftraggeber) | 5 |
| [0026](0026-app-oekosystem.md) | App-Ökosystem rund um das LMS | angenommen (Entscheidungen Auftraggeber 2026-11-18: E30 im Backlog, R2 nur Fundament und Apps ab R3, gemeinsame Store-App R3, eigenständige Apps intern); Identität ohne Kunden-IdP offen (OE-03) | Vision |
| [0027](0027-pflicht-testtor-vor-produktion.md) | Pflicht-Testtor vor jeder Produktionsfreigabe | angenommen | 5 |
| [0028](0028-qa-berichte-und-patchzyklus.md) | QA-Bericht je Release und verbindlicher Reparatur- und Patchzyklus | angenommen | 5 |
| [0029](0029-versionsmatrix-ohne-5-0-und-matrix-rueckfallweg.md) | Versionsmatrix ohne Moodle 5.0 und Rückfallweg für Matrix | angenommen | 5 |
| [0030](0030-visuelle-richtung-theme.md) | Visuelle Richtung des Themes „Premium-SaaS-Standard“ | angenommen (Entscheidungen Auftraggeber 2026-12-09) | 7 |
