# Phase 5: Aufwand und Releaseplan

Stand: 2026-11-14 · Verantwortlich: Chefarchitektur und Integration · Status: Entwurf zur Entscheidung durch den Auftraggeber (OP-1.02, OP-2.01, OP-5.T07)

Dieses Dokument führt die Aufwände aus Phase 2 und aus den Phase-5-Dokumenten 01 bis 07 ohne Doppelzählung zusammen, ergänzt die bisher nicht geschätzten Blöcke (Design, Dokumentation, Barrierefreiheitsprüfung, Projektleitung) und stellt zwei MVP-Optionen mit Teamszenarien gegenüber. Die Entscheidung über den MVP-Umfang liegt beim Auftraggeber. Übersicht über die Architektur: [00 Architekturübersicht](00-architektur-uebersicht.md).

## 0 Lesart

- Alle Werte sind **Schätzungen in Personentagen (PT)** mit Spanne „niedrig, mittel, hoch“. Gerechnet und berichtet wird mit dem mittleren Wert; die Spanne zeigt das Risiko.
- **[Q]** Quelle: Wert aus Phase 2 oder einem Phase-5-Dokument, mit Abschnitt. **[A]** Annahme dieser Konsolidierung, gesammelt in Abschnitt 11. **[E]** Empfehlung.
- Stories per ID aus [stories.csv](../phase-1/stories.csv) (375 Stories, davon 215 mit Release MVP).

## 1 Zusammenfassung

| | Option A „MVP wie geschnitten“ | Option B „MVP-Kern“ plus R1.5 |
|---|---|---|
| Stories im ersten Release | 215 (alle MVP-Stories) | 150 im MVP-Kern, 65 in R1.5 |
| Aufwand erstes Release | **2.727 PT** (2.161 bis 3.694) | **2.145 PT** (1.664 bis 2.919) |
| Aufwand R1.5 | entfällt | **592 PT** (505 bis 791) |
| Kalenderdauer bis erstes Release, 10 Personen | ca. 20 Monate (16 bis 27) | ca. 16 Monate (12 bis 22) |
| Kalenderdauer bis erstes Release, 6 Personen | ca. 30 Monate (24 bis 41) | ca. 24 Monate (19 bis 32) |
| Gleicher Funktionsumfang wie A erreicht, 10 Personen | ca. 20 Monate | ca. 20 Monate (16 plus 4,4) |
| Danach (beide Optionen) | R2 968 PT, KI-Paket R2 264 PT, R3 260 PT, KI-Paket R3 152 PT | gleich |
| Gesamt bis R3 einschließlich KI-Paket | **4.371 PT** (3.425 bis 5.957) | **4.381 PT** (3.433 bis 5.973) |

Kernaussagen:
1. **Die bisherigen Zahlen waren zu niedrig.** OP-2.01 nannte ca. 1.060 PT für das MVP, ohne Theme-Grundgerüst, SaaS-Plattform, Design, Dokumentation und Projektleitung. Konsolidiert liegt Option A bei rund 2.700 PT. Die größten Zusatzblöcke sind die SaaS-Plattform (383 PT ohne QA, [04](04-saas-und-betrieb.md) Abschnitt 15), Theme-Grundgerüst und Tokens (89 PT), der höhere Builder-Aufwand nach Bottom-up-Schätzung (185 statt 145 PT) und die Querschnittsblöcke.
2. **Die Reihenfolge laut Auftrag bleibt in beiden Optionen gleich:** Theme-Grundgerüst und Tokens, dann Builder, dann Plugins nach MVP-Priorität, zuletzt das KI-Paket (Abschnitt 6). Die SaaS-Plattform läuft wegen ADR-0009 als eigener Strang von Beginn an parallel.
3. **[E] Empfehlung: Option B.** Sie bringt das erste verkaufsfähige Release rund 4 Monate früher (10 Personen) bei praktisch gleichem Gesamtaufwand (Mehraufwand ca. 10 PT durch zwei Release-Zyklen), senkt das Risiko der beiden Hochrisiko-Eigenentwicklungen Pflichtschulungen und Aggregations-Reports im ersten Release und behält alles, was ADR-0009 zum MVP-Kern erklärt. Preis: Unternehmen und Verbände mit Pflichtschulungen, Team-Sicht und Audit-Zentrale bekommen ihr Paket erst mit R1.5 (Abschnitt 8).
4. **Teamgröße:** 10 Personen sind die Empfehlung. Mit 6 Personen dauert das erste Release rund 2 Jahre; der SaaS-Strang und der Builder werden dann zum Engpass.

## 2 Methode

### 2.1 Quellen ohne Doppelzählung

| Block | Quelle [Q] | Abgrenzung |
|---|---|---|
| Eigenentwicklungen der Phase 2 | [Backlog](../phase-2/03-eigenentwicklungs-backlog.md): 813 PT MVP, 367 PT danach | Builder (145 PT) durch Bottom-up-Wert aus 02 ersetzt; Theme-Overrides (110 PT) unter Theme; `wl_a11y_ci` (15 PT) unter CI; Upstream-Beiträge (17 PT) unter Integration |
| Theme | [02](02-theme-und-builder.md) Abschnitt 9: 72 bis 106 PT | ersetzt den früheren Theme-Posten aus 01 Abschnitt 11 (K06 in 00) |
| Builder | [02](02-theme-und-builder.md) Abschnitt 9: Bottom-up 154 bis 215 PT, Spike 5 bis 7, Starter-Sites 27 bis 43 | Phase-2-Wert 145 PT entfällt |
| Erweiterungspunkte, `local_ltqcontent` | [03](03-ki-erweiterungspunkte.md) Abschnitt 12: 59 bis 91 PT | ersetzt Registrierungsrahmen und `local_ltqcontent` aus 01 (K06) |
| Weitere neue Suite-Bausteine | [01](01-gesamtarchitektur.md) Abschnitt 11: `local_ltqplatform`, `local_ltqterms`, Preset-Schema; [07](07-datenmodell-und-schnittstellen.md) Abschnitt 12: 15 bis 32 PT | `ltq-ci` aus 01 unter CI |
| SaaS-Plattform | [04](04-saas-und-betrieb.md) Abschnitt 15: MVP 276 bis 535, R2 121 bis 248, R3 39 bis 84 PT | `tool_ltqmetrics` und `tool_ltqexport` bleiben bei der Suite |
| Open Source und Sicherheit | [05](05-open-source-security-privacy.md) Abschnitt 12: MVP 72 bis 151, R2 9 bis 19 PT | Repository, REUSE, SBOM, Lizenz (18 bis 40) unter CI und Lieferkette; Rest unter Security |
| CI und Qualität | [06](06-qualitaet-und-ci.md) Abschnitt 17: MVP 39 bis 85, R2 2 bis 5 PT | nach Abgleich mit 05 (K07 in 00); manuelle Prüfungen je Release im QA-Zuschlag |
| KI-Paket | Backlog K12 (136 PT, davon 15 PT ruhend), [03](03-ki-erweiterungspunkte.md) Abschnitt 12: 96 bis 145 und 8 bis 14 PT | getrennt ausgewiesen (Abschnitt 5) |

### 2.2 Rechenregeln

1. Phase-2-Werte sind Punktschätzungen. Spanne: minus 10 % bis plus 30 % [A-8.01].
2. QA-Zuschlag 30 % auf die Entwicklungsblöcke Theme, Builder, Suite, Integration, SaaS und KI-Paket, wie in Phase 2 und [04](04-saas-und-betrieb.md) Abschnitt 15 [Q]. Er enthält Testautomatisierung je Story und die manuellen Prüfungen je Release aus [06](06-qualitaet-und-ci.md) Abschnitt 17.3 (29 bis 49 PT je Hauptrelease).
3. Design, Dokumentation, Barrierefreiheitsprüfung und Spikes sind Annahmen dieser Konsolidierung [A-8.03 bis A-8.06].
4. Projektleitung, Produkt- und Release-Management: 10 % (niedrig), 12 % (mittel), 15 % (hoch) auf alle übrigen Blöcke [A-8.07].
5. Nicht enthalten: externe Kosten (Rechtsprüfungen, Penetrationstest, externer Konformitätsbericht nach US-E18-012, Markenanmeldung), Infrastrukturkosten (Kostenmodell [04](04-saas-und-betrieb.md) Abschnitt 14), laufender Betrieb und Bereitschaft, Phase 8 (Go-to-Market).

## 3 Option A: konsolidierte Schätzung MVP, R2, R3 (ohne KI-Paket)

### 3.1 Übersicht

| Block | MVP | R2 | R3 |
|---|---|---|---|
| 1 Theme-Grundgerüst und Tokens | 199 (171 bis 249) | 27 (21 bis 34) | 0 |
| 2 Builder mit Starter-Sites | 226 (186 bis 265) | 50 (40 bis 62) | 0 |
| 3 Suite-Eigenentwicklungen | 656 (571 bis 854) | 196 (166 bis 269) | 81 (71 bis 108) |
| 4 Integration B-Plugins, Upstream, Kernkonfiguration | 63 (53 bis 84) | 113 (87 bis 148) | 6 (5 bis 8) |
| 5 SaaS-Plattform | 383 (276 bis 535) | 177 (121 bis 248) | 56 (39 bis 84) |
| 6 CI, QA-Zuschlag und Lieferkette | 581 (466 bis 776) | 172 (132 bis 233) | 43 (34 bis 60) |
| 7 Design (Phase 6) | 122 (93 bis 161) | 45 (35 bis 60) | 15 (10 bis 20) |
| 8 Dokumentation | 40 (30 bis 55) | 20 (15 bis 28) | 10 (8 bis 14) |
| 9 Security-Review und Sicherheitsarchitektur | 86 (60 bis 123) | 22 (15 bis 31) | 9 (6 bis 12) |
| 10 Barrierefreiheitsprüfung | 57 (41 bis 80) | 34 (25 bis 50) | 12 (8 bis 16) |
| 11 Spikes und Risikoabbau | 22 (18 bis 30) | 8 (5 bis 12) | 0 |
| 12 Projektleitung, Produkt- und Release-Management | 292 (196 bis 482) | 104 (66 bis 176) | 28 (18 bis 48) |
| **Summe** | **2.727 (2.161 bis 3.694)** | **968 (728 bis 1.351)** | **260 (199 bis 370)** |

### 3.2 Herleitung MVP

| Block | Position | PT (niedrig, mittel, hoch) | Quelle |
|---|---|---|---|
| 1 | Theme-Grundgerüst, 8 Layouts, Slot-Hook, Renderer, Kompatibilitätsschicht | 20, 25, 30 | [Q] 02 Abschnitt 9 |
| 1 | Token-System mit Brand-Layer, Bootstrap- und MDS-Brücke | 18, 22, 26 | [Q] 02 Abschnitt 9 |
| 1 | Farbmodi, RTL, Motion, Theme-CI, Schriften und Icons | 34, 42, 50 | [Q] 02 Abschnitt 9 |
| 1 | Theme-Overrides aus Phase 2 (11 Einträge, u. a. Kurs, Dashboard, Responsive, Kommunikation, Bewertung) | 99, 110, 143 | [Q] Backlog, [A-8.01] |
| 2 | Builder Bottom-up (Datenmodell, Editor, Vorschau, Rendering, Revisionen, Rechte, Prüfregeln, 16 Blöcke) | 154, 185, 215 | [Q] 02 Abschnitt 9, ADR-0015 |
| 2 | Spike Editor-Basis, Router, SCSS-Staging | 5, 6, 7 | [Q] 02 Abschnitt 9 |
| 2 | Starter-Site-Rahmen und Inhalte SS01 bis SS05 | 27, 35, 43 | [Q] 02 Abschnitt 9 |
| 3 | 27 Suite-Einträge aus Phase 2 (Konsole 79, Pflichtschulungen 60, Audit 46, Berichte 42, Presets 24 u. a.) | 473, 526, 684 | [Q] Backlog, [A-8.01] |
| 3 | Neutrale Erweiterungspunkte mit `local_ltqcontent` | 59, 75, 91 | [Q] 03 Abschnitt 12 |
| 3 | `local_ltqplatform`, `local_ltqterms`, Preset-Schema | 24, 34, 47 | [Q] 01 Abschnitt 11 |
| 3 | Datenmodell-Prüfungen, Schemadienst, Web-Service-Vertrag, Portabilität, Datenwörterbuch | 15, 21, 32 | [Q] 07 Abschnitt 12 |
| 4 | Integration der 7 B-Plugins (customcert 8, attendance 5, saml2 6, übrige je 3) | 28, 31, 40 | [Q] MVP-Liste Phase 2, [A-8.02] |
| 4 | Upstream-Beiträge `mod_customcert`, `tool_dynamic_cohorts` | 15, 17, 22 | [Q] Backlog |
| 4 | Presets für 27 konfigurierte Kernfunktionen mit Tests | 10, 15, 22 | [A-8.02] |
| 5 | SaaS-Plattform MVP (Operator, Portal, Billing, Wellen, Backups, Monitoring, Skalierung u. a.) | 276, 383, 535 | [Q] 04 Abschnitt 15.1 |
| 6 | `ltq-ci` und `ltq-devkit` | 18, 25, 35 | [Q] 01 Abschnitt 11 |
| 6 | A11y-Prüfpipeline `wl_a11y_ci` | 14, 15, 20 | [Q] Backlog |
| 6 | Runner, Matrix, Distribution, Upgrade-Tests, Testdaten, Kernseiten, Lighthouse, k6, Release-Tor | 39, 56, 85 | [Q] 06 Abschnitt 17.2 |
| 6 | Repository- und Community-Grundlage, REUSE, SBOM, Lizenzrichtlinie | 18, 27, 40 | [Q] 05 Abschnitt 12, ADR-0021 |
| 6 | QA-Zuschlag 30 % auf Blöcke 1 bis 5 | 377, 458, 596 | [Q] Phase 2 |
| 7 | Design-System und Komponentenbibliothek | 25, 30, 40 | [A-8.03] |
| 7 | Hi-Fi-Screens mit A11y-Annotationen (Lernende, Lehrende, Admin, Konsole, Builder, Portal) | 50, 65, 85 | [A-8.03] |
| 7 | Gestaltung Starter-Sites SS01 bis SS05 | 10, 15, 20 | [A-8.03] |
| 7 | Usability-Ausgangsmessung (OP-3.04) und Prototyptests | 8, 12, 16 | [A-8.03] |
| 8 | Doku für Admins, Lehrende, Entwickler je Komponente, Doku-Website (US-E29-015) | 30, 40, 55 | [A-8.04] |
| 9 | Scans, DAST, CSP, Disclosure, ASVS-Matrix, Review-Prozess, Bedrohungsmodell-Maßnahmen, Privacy-Testrahmen, Löschkonzept, AVV | 54, 77, 111 | [Q] 05 Abschnitt 12, ADR-0022 |
| 9 | Security-Reviews der Release-Kandidaten (2 bis 3 je MVP) | 6, 9, 12 | [Q] 05 Abschnitt 10.3 |
| 10 | Experten-Erstprüfung WCAG 2.2 AA und BITV auf KS-01 bis KS-30 mit Nachprüfung | 20, 28, 38 | [A-8.05] |
| 10 | Prüfung der 7 B-Plugins einschließlich Dunkelmodus (OP-2.04, OP-5.T03) | 10, 14, 21 | [A-8.05] |
| 10 | Screenreader- und Tastaturprüfung von Builder, Konsole, Portal (US-E13-011) | 8, 11, 15 | [A-8.05] |
| 10 | Barrierefreiheitserklärung des Produkts (US-E18-005) | 3, 4, 6 | [A-8.05] |
| 11 | Spikes aus 01, 02, 04, 05, 07 (u. a. A-5.06, A-5.S03, A-5.S06, A-5.S07, A-5.D05, Billing OP-5.SD-03) | 18, 22, 30 | [Q] Fachdokumente, [A-8.06] |
| 12 | Projektleitung 10 %, 12 %, 15 % | 196, 292, 482 | [A-8.07] |

### 3.3 Herleitung R2 und R3 (ohne KI-Paket)

| Release | Block | Inhalt | PT (niedrig, mittel, hoch) | Quelle |
|---|---|---|---|---|
| R2 | 1 | Hochkontrast, DTCG-Austausch, Komponenten-Referenz, Kategorie-Unterbranding | 21, 27, 34 | [Q] 02 Abschnitt 9 |
| R2 | 2 | Starter-Sites SS06 bis SS10, Blöcke B17 bis B24, Dashboard-Vorlagen | 40, 50, 62 | [Q] 02 Abschnitt 9, Backlog |
| R2 | 3 | Phase-2-Einträge R2 (QTI, OneRoster, Erreichbarkeit, Nachteilsausgleich, Konnektoren u. a., Erweiterungen Pflichtschulungen und Lernpfad) | 106, 118, 153 | [Q] Backlog, 01 Abschnitt 4.3 |
| R2 | 3 | Katalog, Onboarding, Qualitätscheckliste, Kurs-Assistent, Mobile | 52, 68, 101 | [Q] 01 Abschnitt 11 |
| R2 | 3 | xAPI-Profil, Router-Spike, Dashboard main | 8, 10, 15 | [Q] 07 Abschnitt 12 |
| R2 | 4 | weitere B-Plugins nach ADR-0010 (ca. 20 der 34 Kandidaten zu je 2 bis 4 PT), OB 3.0 upstream, `qtype_matrix`, `mod_learningmap` | 87, 113, 148 | [Q] Backlog, [A-8.02] |
| R2 | 5 | Partner, Managed-Instanz, Selbsthosting-Artefakte, Migration, Standortwahl u. a. | 121, 177, 248 | [Q] 04 Abschnitt 15.2 |
| R3 | 3 | SCIM, Einmal-Link, CalDAV, Leichte Sprache, Notizen, Lernrhythmus | 71, 81, 108 | [Q] Backlog, 01 Abschnitt 11 |
| R3 | 5 | Agent und Offline-Pakete, kundeneigene Schlüssel u. a. | 39, 56, 84 | [Q] 04 Abschnitt 15.2 |

Querschnitt R2 und R3 nach denselben Regeln wie im MVP; Security R2 enthält 13 PT (9 bis 19) aus [05](05-open-source-security-privacy.md) Abschnitt 12.

## 4 Option B: MVP-Kern und R1.5

### 4.1 Schnittregel

**MVP-Kern** umfasst laut OP-1.02 SaaS-Bestellung, Theme, Kurs, Bewertung, Datenschutz, Barrierefreiheit und Betrieb. Umgesetzt als Regel über [stories.csv](../phase-1/stories.csv):

1. alle MVP-Stories der Epics E01 (Ankommen), E03 (Kurs), E06 (Bewertung), E12 (Design-System), E18 (Barrierefreiheit), E19 (Sicherheit und Datenschutz), E21 bis E23 (SaaS) und E29 (Open Source, Releases);
2. die Must-Stories der MVP-Epics E02, E05, E13, E14, E15, E16, E20, E28;
3. als Ausnahmen zusätzlich: US-E13-010 (Vorschau, Kern des Editors nach ADR-0015), US-E14-006 (Flags je Kategorie und Kurs, R-CC-02), US-E14-008 (Preset-CLI, einziger Rollout-Weg der SaaS nach ADR-0013), US-E10-011 (Kern-Lernanalytics aus, ADR-0008), US-E17-001 bis US-E17-003 (LTI, SCORM, H5P als Kernkonfiguration), US-E17-011 (Web-Service-Doku), US-E04-001 und US-E04-002 (responsive);
4. ausgenommen: US-E12-011 (Could), US-E16-014 (Führungsbeziehung, gehört zur Team-Sicht), US-E28-008 (Berichtsquellen der Audit-Zentrale).

Ergebnis: 150 Stories im MVP-Kern (127 Must, 23 Should), 65 Stories in R1.5. Option A ist die Vereinigung beider Listen (215 Stories). R2 und R3 sind in beiden Optionen gleich.

### 4.2 Story-Liste MVP-Kern (150)

| Epic | Anzahl | Stories |
|---|---|---|
| E01 | 6 | US-E01-001, US-E01-002, US-E01-003, US-E01-004, US-E01-005, US-E01-008 |
| E02 | 6 | US-E02-001, US-E02-002, US-E02-003, US-E02-004, US-E02-006, US-E02-009 |
| E03 | 8 | US-E03-001, US-E03-002, US-E03-003, US-E03-005, US-E03-006, US-E03-007, US-E03-008, US-E03-009 |
| E04 | 2 | US-E04-001, US-E04-002 |
| E05 | 6 | US-E05-001, US-E05-002, US-E05-003, US-E05-004, US-E05-005, US-E05-006 |
| E06 | 10 | US-E06-001, US-E06-003, US-E06-004, US-E06-005, US-E06-007, US-E06-008, US-E06-009, US-E06-015, US-E06-016, US-E06-017 |
| E10 | 1 | US-E10-011 |
| E12 | 9 | US-E12-001, US-E12-003, US-E12-004, US-E12-005, US-E12-006, US-E12-007, US-E12-009, US-E12-010, US-E12-015 |
| E13 | 7 | US-E13-001, US-E13-002, US-E13-007, US-E13-008, US-E13-009, US-E13-010, US-E13-011 |
| E14 | 9 | US-E14-001, US-E14-002, US-E14-003, US-E14-004, US-E14-005, US-E14-006, US-E14-007, US-E14-008, US-E14-009 |
| E15 | 4 | US-E15-001, US-E15-002, US-E15-004, US-E15-013 |
| E16 | 5 | US-E16-001, US-E16-002, US-E16-004, US-E16-006, US-E16-012 |
| E17 | 4 | US-E17-001, US-E17-002, US-E17-003, US-E17-011 |
| E18 | 9 | US-E18-001, US-E18-002, US-E18-003, US-E18-004, US-E18-005, US-E18-006, US-E18-007, US-E18-008, US-E18-010 |
| E19 | 15 | US-E19-001, US-E19-002, US-E19-003, US-E19-004, US-E19-005, US-E19-006, US-E19-007, US-E19-008, US-E19-009, US-E19-010, US-E19-013, US-E19-014, US-E19-015, US-E19-016, US-E19-017 |
| E20 | 5 | US-E20-001, US-E20-002, US-E20-005, US-E20-008, US-E20-011 |
| E21 | 7 | US-E21-001, US-E21-002, US-E21-003, US-E21-004, US-E21-005, US-E21-006, US-E21-007 |
| E22 | 8 | US-E22-001, US-E22-002, US-E22-003, US-E22-004, US-E22-005, US-E22-006, US-E22-007, US-E22-008 |
| E23 | 11 | US-E23-001, US-E23-002, US-E23-003, US-E23-004, US-E23-005, US-E23-006, US-E23-007, US-E23-008, US-E23-010, US-E23-014, US-E23-015 |
| E28 | 5 | US-E28-001, US-E28-002, US-E28-003, US-E28-004, US-E28-011 |
| E29 | 13 | US-E29-001, US-E29-002, US-E29-003, US-E29-004, US-E29-005, US-E29-006, US-E29-007, US-E29-009, US-E29-010, US-E29-014, US-E29-015, US-E29-016, US-E29-017 |

### 4.3 Story-Liste R1.5 (65)

| Epic | Anzahl | Stories |
|---|---|---|
| E02 | 2 | US-E02-011, US-E02-012 |
| E04 | 3 | US-E04-003, US-E04-005, US-E04-011 |
| E05 | 3 | US-E05-008, US-E05-009, US-E05-010 |
| E07 | 3 | US-E07-001, US-E07-003, US-E07-004 |
| E08 | 4 | US-E08-001, US-E08-002, US-E08-003, US-E08-005 |
| E09 | 6 | US-E09-001, US-E09-002, US-E09-003, US-E09-005, US-E09-006, US-E09-007 |
| E10 | 8 | US-E10-001, US-E10-002, US-E10-003, US-E10-004, US-E10-005, US-E10-006, US-E10-008, US-E10-013 |
| E11 | 8 | US-E11-001, US-E11-002, US-E11-003, US-E11-004, US-E11-005, US-E11-006, US-E11-007, US-E11-008 |
| E12 | 1 | US-E12-011 |
| E13 | 2 | US-E13-003, US-E13-006 |
| E14 | 1 | US-E14-015 |
| E15 | 3 | US-E15-005, US-E15-006, US-E15-008 |
| E16 | 3 | US-E16-003, US-E16-005, US-E16-014 |
| E17 | 2 | US-E17-008, US-E17-012 |
| E20 | 2 | US-E20-003, US-E20-004 |
| E24 | 1 | US-E24-001 |
| E25 | 7 | US-E25-001, US-E25-002, US-E25-003, US-E25-004, US-E25-005, US-E25-006, US-E25-008 |
| E28 | 6 | US-E28-005, US-E28-006, US-E28-007, US-E28-008, US-E28-009, US-E28-010 |

### 4.4 Komponenten je Stufe

| Stufe | Komponenten |
|---|---|
| MVP-Kern (20 von 30) | `theme_ltq`, `local_ltqconsole`, `tool_ltqpresets`, `local_ltqbuilder` (ohne Landingpages und Login-Gestaltung), `block_ltqnext`, `block_ltqgrading`, `local_ltqfeedback`, `local_ltqassessment`, `local_ltqexam`, `local_ltqtemplates`, `tiny_ltqa11yhint`, `local_ltqsso`, `factor_ltqrecovery`, `tool_ltqexport` (nur Massenexport), `tool_ltqmetrics`, `tool_ltqapidocs`, `local_ltqa11y`, `local_ltqcontent` (ohne Metadaten und Herkunftsfeld), `local_ltqplatform`, `local_ltqaudit` (nur Teilfunktion Security-Log für US-E19-010); B-Plugins `auth_saml2`, `tiny_cloze` |
| R1.5 (10 plus Teilfunktionen) | `local_ltqcompliance`, `local_ltqpdfua`, `local_ltqreports`, `local_ltqteamview`, `report_ltqprogress`, `local_ltqpaths`, `local_ltqcalendar`, `local_ltqenrol`, `local_ltqxapi`, `local_ltqterms`; Audit-Zentrale in `local_ltqaudit`, Datenexport in `tool_ltqexport`, Metadaten in `local_ltqcontent`, Landingpages und Login im Builder, Theme-Overrides Kommunikation, Fortschritt, Lernpfad, Diagramme, App-Stil; B-Plugins `mod_customcert`, `mod_attendance`, `logstore_xapi`, `filter_multilang2`, `tiny_multilang2`; Upstream-Beiträge `mod_customcert`, `tool_dynamic_cohorts` |

Die Schnittregel aus ADR-0011 trägt diesen Zuschnitt: Teilfunktionen sind Feature-Schlüssel, die in R1.5 ohne Datenmigration dazukommen (ADR-0013).

### 4.5 Aufwand Option B

| Block | MVP-Kern | R1.5 | Änderung gegenüber Option A MVP |
|---|---|---|---|
| 1 Theme-Grundgerüst und Tokens | 159 (135 bis 197) | 40 (36 bis 52) | Overrides Kommunikation 16, Fortschritt 8, Lernpfad 7, Diagramme 4, App-Stil 5 nach R1.5 |
| 2 Builder | 213 (176 bis 249) | 13 (10 bis 16) | Landingpages mit Routing und Login-Slot nach R1.5 |
| 3 Suite-Eigenentwicklungen | 378 (327 bis 494) | 278 (245 bis 360) | 242 PT aus Phase 2, Metadaten (EP-08), Audit-Registrierungen (EP-11, EP-12), `local_ltqterms` nach R1.5 |
| 4 Integration | 21 (16 bis 30) | 42 (37 bis 55) | 5 B-Plugins und Upstream-Beiträge nach R1.5 |
| 5 SaaS-Plattform | 383 (276 bis 535) | 0 | unverändert, weil Bestellung, Betrieb und Abrechnung MVP-Kern sind |
| 6 CI, QA-Zuschlag und Lieferkette | 469 (368 bis 632) | 112 (98 bis 145) | Grundaufbau unverändert, QA-Zuschlag folgt dem Umfang |
| 7 Design | 107 (81 bis 141) | 15 (12 bis 20) | weniger Screens im ersten Release |
| 8 Dokumentation | 30 (22 bis 42) | 10 (8 bis 13) | 20 statt 30 Komponenten |
| 9 Security | 86 (60 bis 123) | 9 (6 bis 12) | zusätzlicher Review für R1.5 |
| 10 Barrierefreiheitsprüfung | 47 (34 bis 65) | 10 (7 bis 15) | 2 statt 7 B-Plugins im ersten Release |
| 11 Spikes | 22 (18 bis 30) | 0 | unverändert |
| 12 Projektleitung | 230 (151 bis 381) | 63 (46 bis 103) | |
| **Summe** | **2.145 (1.664 bis 2.919)** | **592 (505 bis 791)** | MVP-Kern plus R1.5 = 2.737 PT, rund 10 PT mehr als Option A |

## 5 KI-Paket (beide Optionen, zuletzt)

| Release | Inhalt | PT (niedrig, mittel, hoch) | Quelle |
|---|---|---|---|
| R2 | `local_ltqaicore`, `aiplacement_ltqaiauthor` (Gliederung, Quizfragen) aus Phase 2 | 109, 121, 157 | [Q] Backlog K12, [A-8.01] |
| R2 | `aiprovider_ltqaigateway`, Lernhilfe, Lauf B der Doppel-CI, Mehraufwand Freischaltkette | 29, 36, 44 | [Q] 03 Abschnitt 12 |
| R2 | QA-Zuschlag 30 % | 41, 47, 60 | Regel 2.2 |
| R2 | Rechtsprüfung DSFA und Kennzeichnung (intern), Spikes A2 bis A4 aus 03, Design der KI-Varianten, Doku, Review | 23, 32, 44 | [Q] 03 Abschnitt 12, [A-8.03] |
| R2 | Projektleitung | 20, 28, 46 | Regel 2.2 |
| **R2** | **Summe KI-Paket** | **222, 264, 351** | |
| R3 | Vereinfachen, Übersetzung, Lernbegleiter, Forenzusammenfassung, Feedback-Entwurf (nur nach Freigabe OP-5.K02), Admin-Hilfe | 67, 84, 101 | [Q] 03 Abschnitt 12 |
| R3 | QA, Compliance und Upstream, Design, Doku, Review, Projektleitung | 48, 68, 90 | Regel 2.2, [Q] 03 Abschnitt 12 |
| **R3** | **Summe KI-Paket** | **115, 152, 191** | |

`ki_alttext` (15 PT, Phase 2) ruht bis zu einer Kern-Action mit Bildeingabe (OP-5.K08) und ist nicht eingeplant. Der Doppel-Lauf A (ohne KI-Paket) läuft ab dem MVP und ist in Block 3 enthalten.

## 6 Reihenfolge und Releaseplan

### 6.1 Reihenfolge laut Auftrag

| Schritt | Inhalt | Voraussetzung für |
|---|---|---|
| 0 | `ltq-ci` mit Pilotkomponente `local_ltqconsole`, Runner, Matrix; Plattform-Grundlage der SaaS | alle Komponenten, ADR-0023 |
| 1 | **Theme-Grundgerüst und Tokens:** `theme_ltq` mit Layouts, Token-System, Farbmodi, Kompatibilitätsschicht, Budgets | Builder, alle Oberflächen, Design-Abnahme |
| 2 | **Builder:** Spike Editor-Basis (OP-5.T02), dann `local_ltqbuilder` mit Blöcken und Starter-Sites | Startseite, Login, Starter-Sites |
| 3a | **Plugins Priorität 1 (Basis):** `local_ltqconsole`, `tool_ltqpresets`, `tool_ltqmetrics`, `local_ltqplatform`, neutrale Erweiterungspunkte mit `local_ltqcontent` | SaaS-Pakete, Erweiterbarkeit |
| 3b | **Plugins Priorität 2 (Lernen und Lehren, Must):** `block_ltqnext`, `block_ltqgrading`, `local_ltqassessment`, `local_ltqexam`, `local_ltqfeedback`, `local_ltqtemplates`, `tiny_ltqa11yhint`, `local_ltqsso`, `factor_ltqrecovery`, `local_ltqa11y`, `tool_ltqexport`, `tool_ltqapidocs`, Theme-Overrides | MVP-Kern |
| 3c | **Plugins Priorität 3 (Steuern und Nachweise):** `local_ltqcompliance`, `local_ltqpdfua`, `local_ltqreports`, `local_ltqteamview`, `report_ltqprogress`, `local_ltqaudit`, `local_ltqpaths`, `local_ltqxapi`, `local_ltqcalendar`, `local_ltqenrol`, `local_ltqterms` | Option A: MVP; Option B: R1.5 |
| 4 | R2-Umfang | |
| 5 | **KI-Paket** zuletzt, nach dem ersten R2-Stand, mit Doppel-Lauf B | R2, R3 |

Parallel ab Schritt 0: SaaS-Plattform (ADR-0009), Phase 6 Design (Vorlauf etwa 2 Monate vor den Oberflächen), Security- und Privacy-Grundlagen.

### 6.2 Releaseplan Option B, Szenario 10 Personen (mittlere Werte)

Beispielstart 2027-01-04 [A-8.09]; Monate sind Kalendermonate.

```mermaid
gantt
  title Option B mit 10 Personen (mittlere Werte)
  dateFormat YYYY-MM-DD
  axisFormat %m.%Y
  section Grundlagen
  CI, Matrix, Pilot Konsole              :g1, 2027-01-04, 60d
  Design-System und Screens (Phase 6)    :g2, 2027-01-04, 120d
  section Theme und Builder
  Theme-Grundgerüst und Tokens           :t1, 2027-01-04, 90d
  Spike Editor-Basis                     :t2, 2027-02-15, 15d
  Builder und Starter-Sites              :t3, after t1, 180d
  section Plugins
  Priorität 1 Basis                      :p1, 2027-02-01, 120d
  Priorität 2 Lernen und Lehren          :p2, after p1, 180d
  section SaaS
  Plattform, Operator, Provisionierung   :s1, 2027-01-04, 210d
  Portal, Billing, Wellen, Backups       :s2, after s1, 180d
  section Abnahme
  Lasttest, BITV, Security G2 und G3     :a1, 2028-01-10, 90d
  Pilotbetrieb                           :a2, 2028-02-14, 60d
  MVP-Kern                               :milestone, m1, 2028-04-24, 0d
  section Danach
  R1.5 Priorität 3                       :r15, 2028-04-24, 135d
  R2                                     :r2, after r15, 220d
  KI-Paket R2                            :k2, after r2, 60d
```

Option A legt Priorität 3 vor das erste Release; der Meilenstein verschiebt sich um rund 4 Monate (10 Personen) bzw. 6,5 Monate (6 Personen).

## 7 Teamgröße und Kalenderdauer

### 7.1 Annahmen

- 15 PT je Person und Monat netto nach Urlaub, Krankheit, Abstimmung und Upstream-Arbeit [A-8.08].
- Effizienz 1,0 bei 6 Personen, 0,9 bei 10 Personen (Abstimmungsaufwand) [A-8.08]. Kapazität: 90 PT im Monat (6 Personen), 135 PT im Monat (10 Personen).
- Dauer = Aufwand geteilt durch Kapazität; geprüft gegen den kritischen Pfad (Abschnitt 7.3).

### 7.2 Szenarien

| Stufe | Aufwand mittel (Spanne) | 6 Personen | 10 Personen |
|---|---|---|---|
| Option A MVP | 2.727 (2.161 bis 3.694) | 30,3 Monate (24,0 bis 41,0) | 20,2 Monate (16,0 bis 27,4) |
| Option B MVP-Kern | 2.145 (1.664 bis 2.919) | 23,8 Monate (18,5 bis 32,4) | 15,9 Monate (12,3 bis 21,6) |
| Option B R1.5 | 592 (505 bis 791) | 6,6 Monate (5,6 bis 8,8) | 4,4 Monate (3,7 bis 5,9) |
| R2 | 968 (728 bis 1.351) | 10,8 Monate (8,1 bis 15,0) | 7,2 Monate (5,4 bis 10,0) |
| KI-Paket R2 | 264 (222 bis 351) | 2,9 Monate (2,5 bis 3,9) | 2,0 Monate (1,6 bis 2,6) |
| R3 | 260 (199 bis 370) | 2,9 Monate (2,2 bis 4,1) | 1,9 Monate (1,5 bis 2,7) |
| KI-Paket R3 | 152 (115 bis 191) | 1,7 Monate (1,3 bis 2,1) | 1,1 Monate (0,9 bis 1,4) |

| Rolle (Vollzeitäquivalente) | 6 Personen | 10 Personen |
|---|---|---|
| Projekt- und Produktleitung, Release-Management | 1 | 1,5 |
| UX, UI und Design-System | 0,5 | 1 |
| Barrierefreiheit und QA | 0,5 | 1 |
| Moodle-Entwicklung Frontend (Theme, Builder) | 1,5 | 2,5 |
| Moodle-Entwicklung Backend (Suite) | 1 | 1,5 |
| Plattform und DevOps (SaaS, CI) | 1,5 | 2,5 |

### 7.3 Kritischer Pfad

- **Theme vor Builder:** Theme-Grundgerüst und Tokens (89 PT plus QA) mit 1,5 bis 2,5 Frontend-Kräften dauern 3 bis 4 Monate; der Builder (213 bis 226 PT plus QA) danach 6 bis 9 Monate. Zusammen 9 bis 13 Monate, also innerhalb der Gesamtdauer.
- **SaaS-Strang:** 383 PT plus QA (ca. 500 PT) brauchen bei 2,5 Kräften rund 13 bis 15 Monate, bei 1,5 Kräften rund 22 Monate. Bei 10 Personen liegt der Strang knapp unter der Dauer von Option B; jede Verzögerung dort verschiebt das Release. Bei 6 Personen ist er der Engpass.
- **Über 10 Personen** sinkt die Dauer kaum weiter, weil Theme, Builder und SaaS-Strang sequenzielle Anteile haben [A-8.08].

## 8 Vergleich und Empfehlung

| Kriterium | Option A | Option B |
|---|---|---|
| Zeit bis zum ersten verkaufsfähigen Release (10 Personen) | ca. 20 Monate | ca. 16 Monate |
| Zielgruppen ab erstem Release (R-PROD-09) | alle, einschließlich Unternehmen mit Pflichtschulungen und Nachweisen | Hochschulen, Schulen, Bildungsanbieter, öffentliche Hand; Unternehmen und Verbände mit Pflichtschulungen ab R1.5 |
| USPs aus Phase 4 im ersten Release | alle fünf | Souveränität, Betrieb ohne Ausfallrisiko, Clean Core, Exit; „mitbestimmungsfeste Auswertungen“ (U10) erst mit R1.5 |
| Risiko im ersten Release | enthält Pflichtschulungen (60 PT, Risiko hoch) und Aggregation (25 PT, Risiko hoch) | Hochrisiko-Eigenentwicklungen außer Builder in R1.5; Lernen aus dem Pilotbetrieb fließt ein |
| ADR-0009 (Betrieb ist MVP-Kern) | erfüllt | erfüllt |
| ADR-0003 (KI nie im MVP), Erweiterungspunkte ab MVP | erfüllt | erfüllt; EP-08, EP-11, EP-12 folgen mit R1.5 vor jedem KI-Paket |
| Gesamtaufwand bis R3 | 4.371 PT | 4.381 PT |
| Wettbewerbsbild (Phase 4, Zielbild MVP 3,53) | wie bewertet | bei Analytics und Compliance zunächst schwächer, mit R1.5 gleich |

**[E] Empfehlung: Option B mit 10 Personen.** Begründung:
1. Erstes Release etwa 4 Monate früher, bei praktisch gleichem Gesamtaufwand und gleichem Endstand nach rund 20 Monaten.
2. Alles, was Phase 3 als gewichtigste Pain Points benennt (Last, Upgrades, Plugin-Brüche, `public/`-Wechsel), ist im MVP-Kern; ebenso Bestellung, Abrechnung, Datenschutz, Barrierefreiheit und Exit.
3. Die zwei hoch riskanten Fach-Eigenentwicklungen und ihr Mitbestimmungs- und Datenschutzbedarf (ADR-0007) bekommen Zeit für Interviews (OP-1.03, OP-3.02) und Rechtsprüfung (OP-5.DA-07).
4. Der Komponentenschnitt (ADR-0011) und der Flag-Dienst (ADR-0013) machen R1.5 zu einer reinen Erweiterung ohne Migration.

Bedingung der Empfehlung: Wenn Unternehmen mit Pflichtschulungen die ersten Pilotkunden sein sollen, ist Option A oder eine Variante B mit `local_ltqcompliance` im MVP-Kern (plus ca. 90 bis 130 PT einschließlich QA, Querschnitt und Projektleitung [A]) zu wählen. Die Entscheidung liegt beim Auftraggeber.

## 9 Risiken mit Wirkung auf den Aufwand

| Risiko | Wirkung | Gegenmaßnahme |
|---|---|---|
| Builder-Editor aufwendiger als geplant (A5 in 02) | bis plus 30 PT über der hohen Spanne | Spike OP-5.T02 vor Beginn, Abbruchkriterium |
| Valkey-, CephFS- und Lastannahmen nicht haltbar (A-5.S02, A-5.S04, A-5.S08) | Plattformumbau, Option `tool_objectfs` früher | Lasttest im ersten Plattform-Inkrement |
| Drittplugins für 5.2 und 5.3 nicht freigegeben (Phase 2, Befund 1) | Integrationsaufwand steigt | Maintainer-Kontakte OP-2.03 vor Phase 7 |
| Rechtsprüfungen ändern Anforderungen (OP-1.04, OP-5.SP-01) | Nacharbeiten in Löschkonzept, Pflichtschulungen, KI | Prüfung vor Implementierung der betroffenen Komponenten |
| Hosting-Entscheidung abweichend (OP-4.05) | Plattform-Grundlage ändert sich | ADR-0019, Konsequenzen: nur Speicher und Knoten betroffen |
| Teamaufbau dauert länger | Kalenderdauer steigt linear | Kernrollen Frontend und Plattform zuerst besetzen |

## 10 Entscheidungen für den Auftraggeber

| ID | Frage | Empfehlung |
|---|---|---|
| OP-1.02, OP-2.01, OP-5.T07 | Option A oder Option B (mit R1.5) | Option B |
| neu: OP-5.PL-01 | Teamgröße und Startzeitpunkt | 10 Personen, Kernrollen Frontend und Plattform zuerst |
| neu: OP-5.PL-02 | Pilotkunden und Zielgruppe des ersten Releases | Hochschule, Schule oder Bildungsanbieter; Unternehmen ab R1.5 |
| OP-4.05 | Hosting | ADR-0019 wie vorgeschlagen; Voraussetzung für den SaaS-Strang |
| OP-5.QA-06 | Budget für SUS-Messungen je Release | 5 Personen je Persona mit Must-Stories |
| OP-5.K02 | Feedback-Entwurf mit KI (R3) | nur nach Rechtsprüfung |
| extern | Budget für Penetrationstest, externen Konformitätsbericht, Rechtsprüfungen | vor dem ersten Release einplanen |

## 11 Annahmen

| ID | Annahme | Prüfung |
|---|---|---|
| A-8.01 | Spanne der Phase-2-Punktschätzungen minus 10 % bis plus 30 % | Nachkalkulation nach den ersten 5 Komponenten |
| A-8.02 | Integration je B-Plugin ohne Phase-2-Wert 3 PT im MVP, 2 bis 4 PT in R2; Presets für 27 Kernfunktionen 10 bis 22 PT | erste Integration (`auth_saml2`) |
| A-8.03 | Design: Design-System 25 bis 40, Hi-Fi-Screens 50 bis 85, Starter-Sites 10 bis 20, Usability-Messung 8 bis 16 PT im MVP | Phase 6, Planung |
| A-8.04 | Dokumentation für Admins, Lehrende und Entwickler 30 bis 55 PT im MVP, zusätzlich zu Entwicklerdoku in 03 und 07 und Betriebsdoku in 04 | Doku-Konzept Phase 7 |
| A-8.05 | Barrierefreiheitsprüfung durch interne Expertise; externer Bericht (US-E18-012) als externe Kosten | Angebot extern |
| A-8.06 | Spike-Pool 18 bis 30 PT im MVP aus den Annahmen der Fachdokumente | Phase 7 |
| A-8.07 | Projektleitung, Produkt- und Release-Management 10 bis 15 % | Projektorganisation |
| A-8.08 | 15 PT je Person und Monat netto; Effizienz 0,9 ab 10 Personen | erste 3 Monate Phase 7 |
| A-8.09 | Beispielstart Phase 7 am 2027-01-04 nach Freigabe von Phase 5 und Vorlauf Phase 6 | Freigabe |

## 12 Nächster Schritt

Entscheidung des Auftraggebers zu Option und Teamgröße (Abschnitt 10). Danach Planung der ersten drei Monate von Phase 7 nach Abschnitt 6.1: `ltq-ci` mit `local_ltqconsole`, Theme-Grundgerüst und Tokens, Plattform-Grundlage, Spike Editor-Basis; parallel Phase 6. Die Schätzung wird nach den ersten fünf Komponenten nachkalkuliert (A-8.01, A-8.08).
