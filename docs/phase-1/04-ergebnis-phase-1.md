# Phase 1: Ergebnis User Stories

Stand: 2026-11-14 · Status: abgeschlossen, Validierung durch Interviews offen

> Hinweis: Stand bei Phasenabschluss; aktuelle Zahlen in [../00-zusammenfassung.md](../00-zusammenfassung.md). OP-1.02 ist mit ADR-0025 entschieden (MVP-Kern, Option B, Release R1.5).

## Ergebnis
- **10 Personas** (P01 bis P10, abgeleitet): [01-personas.md](01-personas.md)
- **29 Epics** entlang der Nutzerreise, Story-Schema und Release-Regeln: [02-epics-und-schema.md](02-epics-und-schema.md)
- **359 Stories** mit Given/When/Then-AK, MoSCoW, Release und Komponente. Jede Story ohne Won't trägt Anforderungs-IDs (R-xx-nn) aus [../anforderungen-checkliste.md](../anforderungen-checkliste.md).
  - Lernen und Lehren: [stories-E01-E09.md](stories-E01-E09.md)
  - Steuern, Audit, KI: [stories-E10-E28-steuern-ki.md](stories-E10-E28-steuern-ki.md)
  - Design, Builder, Admin, Integrationen: [stories-E12-E17.md](stories-E12-E17.md)
  - Betrieb, Sicherheit, SaaS: [stories-E16-E29-betrieb.md](stories-E16-E29-betrieb.md)
- **Story Map und Index** (generiert): [03-story-index.md](03-story-index.md), [stories.csv](stories.csv) für Jira- oder GitLab-Import
- **Kernseiten für Tests** (KS-01 bis KS-30): [../qa/referenzseiten.md](../qa/referenzseiten.md)
- **Validator** `tools/build_index.py` prüft Pflichtfelder, Vokabular, verbotene Zeichen, KI-Trennung, KI nie im MVP, verwaiste Story-Verweise und Anforderungsbezug. Aktueller Stand: 0 Fehler.

| Must | Should | Could | Won't | MVP | R2 | R3 |
|---|---|---|---|---|---|---|
| 164 | 109 | 60 | 26 | 204 | 106 | 23 |

Komponenten: Plugin 172, Theme 85, SaaS 76, KI-Paket 26 (davon 0 im MVP).

## Qualitätssicherung
Den Review über alle Stories haben sechs unabhängige Linsen gemacht: Abdeckung, Konsistenz, Release-Schnitt, KI-Trennung und Recht, Testbarkeit, Personas und Didaktik. Dabei kamen 85 Funde zusammen. Jeder Fund wurde adversarial gegengeprüft: 68 wurden bestätigt und eingearbeitet, 17 verworfen (Duplikate oder widerlegt). Eine Endprüfung fand danach noch 8 Restmängel, die ebenfalls behoben sind.

Wesentliche Korrekturen:
- **Neu aufgenommene Lücken:**
  - Learnteq-Schnittstellen optional (US-E17-014)
  - SUS und Task-Success je Persona (US-E29-014)
  - Clean-Core-Prüfung in der CI (US-E29-016)
  - Security-Review vor jedem Release (US-E19-013)
  - Doku für Admins, Lehrende und Entwickler (US-E29-015)
  - Markenrecht (US-E15-013)
  - Managed-Instanz Enterprise (US-E23-013)
  - Kontextuelle Hilfe (US-E14-015)
  - Jugendschutz und Erziehungsberechtigte (US-E19-016, US-E16-012, US-E16-013)
  - Nachteilsausgleich (US-E06-014)
  - Kursevaluation (US-E06-013)
  - Fortbildungspunkte für Verbände (US-E11-012)
- **Dubletten aufgelöst:** Team-Sicht, Domain, SCORM/cmi5, xAPI, Zertifikate, Änderungsprotokoll, Darstellungspräferenzen, BigBlueButton.
- **MVP lückenlos verkaufsfähig gemacht:** Zahlungsabwicklung, AVV-Abschluss und Admin-Erstzugang sind jetzt Must.

## Entscheidungen (ADR)

| ADR | Entscheidung |
|---|---|
| [0001](../adr/0001-docs-as-code.md) | Doku als Docs-as-Code im Repository |
| [0002](../adr/0002-story-schema.md) | Stabile IDs für Personas, Epics, Stories |
| [0003](../adr/0003-release-schnitt.md) | MVP ohne KI; Hochrisiko-KI nur als Won't |
| [0004](../adr/0004-ki-beitraege-ueber-registrierung.md) | KI-Beiträge zu Kernmodulen nur über neutrale Registrierungspunkte; ohne KI-Paket kein Hinweis „nicht installiert“ |
| [0005](../adr/0005-herkunftsfeld-neutral.md) | „Herkunft des Inhalts“ ist ein neutrales Kern-Metadatum |
| [0006](../adr/0006-kern-ki-gesperrt.md) | KI des Moodle-Kerns ohne KI-Paket deaktiviert und im SaaS gesperrt |
| [0007](../adr/0007-personenbezogene-auswertungen.md) | Personenbezogene Auswertungen für Dritte nur nach dokumentierter Freigabe |
| [0008](../adr/0008-kern-lernanalytics-aus.md) | Prognosemodelle der Lernanalytics ab Werk aus |

Bewusst ausgeschlossen (Won't, 26 Stories), u. a.:
- automatische Benotung, Proctoring, Emotionserkennung, automatische Zulassung, KI-Täuschungserkennung (EU AI Act)
- Verhaltensmonitoring, Online-Status, Ranglisten für Personalentscheidungen (DSGVO, BetrVG)
- US-Social-Logins, US-Cloud-Speicher, Plagiatsprüfung außerhalb der EU (Souveränität)
- freier HTML/JS-Block (CSP, Barrierefreiheit)
- Laufzeit-Installation von Drittplugins
- native App je Mandant
- Konvertierung in fremde LMS-Formate

## Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-1.01 | Personas und Must-Stories in Interviews validieren (je Persona ≥ 5) | Validierung | UX-Research |
| OP-1.02 | **MVP-Umfang:** 204 Stories (149 Must) sind für ein erstes Release groß. Option A: MVP so lassen (ca. 12 bis 15 Monate). Option B: „MVP-Kern“ mit SaaS-Bestellung, Theme, Kurs, Bewertung, Datenschutz, A11y (ca. 110 Stories), Rest als R1.5. Aufwände folgen aus Phase 2 und 5. | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber |
| OP-1.03 | Führungskraft (P05) ist nur in 5 Stories Hauptpersona. Nach den Interviews prüfen, ob E10 und E11 genügen. | Validierung | UX-Research |
| OP-1.04 | Rechtseinstufungen (EU AI Act, BetrVG, Jugendschutz, Landesrecht) sind vorläufig, juristische Prüfung nötig | Recht | Compliance, Phase 5 |
| OP-1.05 | Umfang des Moodle-Kern-AI-Subsystems und der Analytics je Version 5.0 bis 5.3 in den Release Notes verifizieren (ADR-0006, ADR-0008) | Faktenprüfung | Moodle-Architekt, Phase 2 |
| OP-1.06 | Kandidaten-Plugins aus den Story-Hinweisen (z. B. mod_scheduler, Zertifikate, Gamification) bewerten | Analyse | Phase 2 |
| OP-1.07 | Produktname festlegen (Platzhalter [PRODUKTNAME]; „Moodle“ nicht im Namen) | **geschäftsstrategisch** | Auftraggeber |

## Nächster Schritt
Phase 2 Plugin-Analyse. Recherche auf moodle.org/plugins, Bewertung der Top 100 plus thematisch relevante Plugins, Entscheidung A/B/C/D je Plugin mit Story-IDs, Quellen und Abrufdatum. Parallel dazu Phase 3 (Pain Points) und Phase 4 (Wettbewerb), weil sie unabhängig sind.
