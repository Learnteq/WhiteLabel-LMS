# Register offener Punkte

Stand: 2026-11-23 · Wird nach jeder Phase fortgeschrieben.

Status: **erledigt** · **in Arbeit** · **vorbereitet** (Unterlagen fertig, Durchführung durch Menschen) · **Entscheidung Auftraggeber** · **blockiert** (Quelle oder Freigabe fehlt)

## Entscheidungen des Auftraggebers

| ID | Punkt | Grundlage | Status |
|---|---|---|---|
| OP-1.02 / OP-2.01 | MVP-Umfang: Option A „wie geschnitten“ oder Option B „MVP-Kern“ | Aufwand und Optionen in `phase-5/08-aufwand-und-releaseplan.md` | erledigt: Option B MVP-Kern (ADR-0025) |
| OP-1.07 | Produktname (ohne „Moodle“) | Markenrecht im Rechtsbriefing OP-1.04 | Entscheidung Auftraggeber |
| OP-4.05 | Hosting: Anbieter, Standort DE (ggf. CH), ohne US-Hyperscaler, Nachweise ISO 27001 oder BSI C5 | ADR-0019 (vorgeschlagen) | Entscheidung Auftraggeber (bewusst offen, Architektur anbieterneutral; Entscheidung vor Phase 7) |
| OP-4.06 | Preismodell und Paketpreise, Abrechnung durch Partner | Phase 8 | Entscheidung Auftraggeber |
| OP-5.PL-01 | Teamgröße und Start (Empfehlung 10 Personen) | `phase-5/08-aufwand-und-releaseplan.md` | erledigt: 10 Personen (ADR-0025) |
| OP-5.PL-02 | Pilotkunden und Zielgruppe des ersten Release | `phase-5/08-aufwand-und-releaseplan.md` | Entscheidung Auftraggeber |
| OP-5.SD-07 | Lizenz der SaaS-Schicht (Empfehlung AGPL-3.0-or-later, Deployment-Artefakte Apache-2.0) | ADR-0020, ADR-0021 | erledigt: Portal intern, Operator und Helm-Chart öffentlich Apache-2.0 (ADR-0020, ADR-0021) |
| OP-5.SD-04 bis 06 | RPO/RTO, Reaktionszeiten je Paket, Zählweise der Nutzerlimits, Testphase | `phase-5/04-saas-und-betrieb.md` | Entscheidung Auftraggeber |
| OP-5.BUD | Budgets: Penetrationstest, externer Konformitätsbericht (US-E18-012), Rechtsprüfung, SUS-Messungen | `phase-5/08-aufwand-und-releaseplan.md` | Entscheidung Auftraggeber |
| OE-01 | Gemeinsame White-Label-Store-App (R3) und Store-App je Partner; US-E04-010 bleibt Won't | `vision/oekosystem.md`, ADR-0026 | erledigt (2026-11-18): gemeinsame White-Label-Store-App für alle Mandanten in R3 (Organisation per Domain oder QR-Code, Branding zur Laufzeit, kein Fork der Moodle-App, US-E30-013); keine Store-App je Partner; US-E04-010 bleibt Won't mit Hinweis auf die gemeinsame App |
| OE-02 | Lizenz eigenständiger Apps (Empfehlung GPL-3.0-or-later für Server und Web, Apache-2.0 für SDK, ltq-design, native Hülle) | ADR-0026 | erledigt (2026-11-18): eigenständige Apps intern wie das SaaS-Portal; Moodle-Plugins, Theme und darin genutzte Teile von ltq-design GPL-3.0-or-later und öffentlich; SDKs und API-Beschreibung Apache-2.0 und öffentlich; kein veränderter AGPL-Code in internen Apps; Selbsthosting und Export ohne interne Apps (ADR-0026, ADR-0021) |
| OE-03 | Identität ohne eigenen Kunden-IdP: ltq-identity je Instanz oder geteilter Dienst mit Realm je Mandant | ADR-0026, ADR-0018 | Entscheidung Auftraggeber (vor R2, weil das Fundament in R2 liegt) |
| OE-04 | Kapazität Ökosystem in R2 (ca. 515 PT): R2 verlängern, Team vergrößern oder Apps nach R3 | `vision/oekosystem.md` Abschnitt 9 | erledigt (2026-11-18): Apps nach R3; R2 nur Plattform-Fundament, ca. 195 PT (133 bis 299) mit Zuschlägen; R3 ca. 1.165 PT (782 bis 1.836); bestehende Integrations-Stories behalten ihr Release (`vision/oekosystem.md` Abschnitt 7.2) |
| OE-05 | Epic E30 mit Story-Vorschlägen in den Backlog übernehmen | `vision/oekosystem-backlog-vorschlag.md` | erledigt (2026-11-18): E30 im Backlog (`phase-1/stories-E30-oekosystem.md`), 7 Stories R2, 8 Stories R3, IDs unverändert |
| OP-5.MA-04 | Ende der Pflege von 5.0 und zweite Wartungslinie: 5.0 ohne Sicherheitsfixes seit 5. Oktober 2026, 5.3 ist LTS bis 1. Oktober 2029. Empfehlung: keine zweite Wartungslinie vor dem ersten Release, Zielmatrix 5.3 LTS plus 6.x; berührt R-VK-01 | `op-5-produktentscheide.md` Abschnitt 5, Frage F2 | erledigt: Entscheidung Auftraggeber 2026-11-30, ADR-0029 |
| A-OE-09 | `communication_matrix` ist in 5.0 bis 5.3 Alpha, hinter einem experimentellen Schalter und an Synapse gebunden (Annahme widerlegt): Alpha-Komponente zulassen oder Rückfallweg für A07 (eigenständiger Dienst ohne automatische Kursräume) | `op-5-annahmen-kern.md` Abschnitt 1.4, `vision/oekosystem.md` Abschnitt 10 | erledigt: Entscheidung Auftraggeber 2026-11-30, ADR-0029 |
| OE-06 bis OE-09 | Geschäftsmodell je App und Provision, Öffnung des App-Verzeichnisses für Dritte, EUDI-Wallet (nach Rechtsprüfung), Matrix-Server je Zelle oder Partner | `vision/oekosystem.md` | Entscheidung Auftraggeber |

## Fachliche Punkte

| ID | Punkt | Ergebnis | Status |
|---|---|---|---|
| OP-1.01 | Personas und Must-Stories in Interviews validieren | Research-Kit: `research-kit/` (Rekrutierung, Leitfäden, Auswertung) | vorbereitet |
| OP-1.03 | Reicht die Abdeckung der Führungskraft (P05)? | `research-kit/02-interviewleitfaeden.md` Abschnitt 6, Entscheidungsregel in `research-kit/04-auswertung-vorlage.md` | vorbereitet |
| OP-1.04 | Rechtseinstufungen juristisch prüfen | Fragenkatalog: `op-1.04-rechtspruefung-briefing.md` (Stand 2026-11-15, mit OP-5.FP02, OP-5.K05 und OP-5.QA-03); Prüfung durch Kanzlei bzw. Datenschutzbeauftragte nach Beauftragung | vorbereitet |
| OP-1.05 | KI und Analytics des Moodle-Kerns je Version verifizieren | `op-1.05-kern-ki-und-analytics.md`; ADR-0006/0008 verifiziert; US-E19-014 um AK4 (report_aiusage ab 5.3) und AK5 (Provider-Instanzen überwachen) ergänzt | erledigt (Test auf laufender Instanz in Phase 7) |
| OP-1.06 | Kandidaten-Plugins aus Stories bewerten | Phase 2 | erledigt |
| OP-2.02 | Builder-Architektur | ADR-0015 (vorgeschlagen) | erledigt |
| OP-2.03 | Maintainer kontaktieren | Entwürfe für 8 Plugins: `op-2.03-maintainer-kontakte.md`; vor Versand klären: Absenderkonto (F1), Freigabe der Personentage (F2), mod_attendance erst nach A11y-Audit (F6) | vorbereitet, Versand nach Freigabe |
| OP-2.04 | Barrierefreiheitsprüfung der B-Plugins (axe, NVDA, VoiceOver) | Phase 7 auf laufender Testinstanz | geplant für Phase 7 |
| OP-2.05 | Sicherheitshistorie der B-Plugins | `op-2.05-sicherheitshistorie.md`: 42 Repositories geprüft; Auflagen für mod_customcert (über 10 Advisories 2026, u. a. CVE-2026-30884 kritisch), logstore_xapi, auth_saml2; neue Story US-E29-017 (Advisory-Monitoring, Mindestversionen) | erledigt bis auf MSA-Abgleich (moodle.org gesperrt) |
| OP-2.06 | Story Plugin-Mapping bei Migration | US-E20-011 | erledigt |
| OP-2.07 | Boost-Child statt Boost-Union-Child | laut Auftrag | erledigt |
| OP-3.01 | Belege gegen Originalseiten prüfen (Bewertungsportale) | Hosts in der Netzwerkfreigabe nötig | blockiert |
| OP-3.02 | Admin- und Betreiber-Interviews zu Upgrades und Steuerkonsole | `research-kit/02-interviewleitfaeden.md` Abschnitte 7 und 9 (PP-02, PP-03, PP-23) | vorbereitet |
| OP-3.03 | Lastprofil für Prüfungen und Skalierungskosten | `phase-5/04-saas-und-betrieb.md`, Lasttest mit k6 (ADR-0023) | erledigt (Messung in Phase 7) |
| OP-3.04 | SUS-Ausgangsmessung auf Standard-Moodle 5.3 | `research-kit/03-usability-test-baseline.md` | vorbereitet |
| OP-4.01 / OP-4.09 | Wettbewerbsbelege nachziehen | Herstellerseiten in der Netzwerkfreigabe nötig | blockiert |
| OP-4.02 | Zielbild-Bewertungen validieren | Zuordnungsregel SUS zu K01 in `research-kit/04-auswertung-vorlage.md` Abschnitt 6; Standard-Moodle nach Ausgangsmessung, [PRODUKTNAME] nach Umsetzung | geplant für Phase 7 |
| OP-4.03 | Fünf Story-Vorschläge übernehmen | US-E02-013, US-E18-012, US-E19-017, US-E27-014, US-E27-015 | erledigt |
| OP-4.04 | SCORM-2004-Umfang im Kern | `op-4.04-scorm-2004.md`: Sequenzierung unvollständig, cmi5 nicht im Kern; L-F66 bestätigt; US-E20-011/AK5 | erledigt (Test mit ADL-Referenzpaketen in Phase 7) |
| OP-4.07 | Eigentümer von Open LMS | `op-4.07-open-lms-eigentuemer.md`: Learning Technologies Group, nicht Learning Pool; Datensatz und Kurzprofil korrigiert | erledigt (Vollzug LTG-Übernahme durch General Atlantic nicht verifiziert) |
| OP-4.08 | Positionierung gegenüber Wettbewerbern mit KI-Schwerpunkt | Phase 8 | geplant |
| OP-5.FP01 | US-E02-004 (Hauptnavigation) ab 5.3 über Tokens und Hooks, weil die Navigation in React gerendert wird | `phase-5/09-pruefprotokoll.md`; Hinweis in US-E02-004 angepasst (ab 5.3 Tokens und `primary_extend`, bis 5.2 zusätzlich Template-Overrides) | erledigt (Nachweis im Theme-Spike, Phase 7); Upstream-Vorschlag Nr. 5 in `op-5-upstream-vorschlaege.md` nur bei bestätigter Lücke im Theme-Spike |
| OP-5.FP02 | Pseudonymwert der Kern-KI-Provider in Drittlandbewertung und Verarbeitungsverzeichnis aufnehmen | `phase-5/09-pruefprotokoll.md`; Befund in ADR-0017 (Kontext, Entscheidung 5, Konsequenzen); Prüfpunkt RP-66 und Block B.8 im Rechtsbriefing OP-1.04 | erledigt (rechtliche Bewertung mit OP-1.04) |
| OP-5.SD-08 | Hinweis in US-E23-014 nannte US-E23-010 noch als Could/R2 | Story-Pflege: Hinweis auf Must, MVP korrigiert (ADR-0009) | erledigt |
| OP-5.SP-10 | US-E19-001 AK2 auf Kapitel von OWASP ASVS 5.0 umstellen | Story-Pflege: AK2 nennt V1, V2, V6, V7, V8 nach ADR-0022 | erledigt |
| OP-5.QA-03 | Synthetischer statt anonymisierter Referenzdatensatz für US-E29-007 | Story-Pflege: AK1 und Hinweis auf synthetischen Datensatz umgestellt; Prüfpunkt RP-67 und Block B.9 im Rechtsbriefing OP-1.04 | erledigt |
| OP-5.K05 | Wortlaut der Kennzeichnung: „Maschinell erstellt“ als neutraler Kernwert statt „Mit KI erstellt“ (US-E26-007/AK1) | `phase-5/03-ki-erweiterungspunkte.md`; Prüfpunkt RP-65 und Block A.3 im Rechtsbriefing OP-1.04 (Art. 50 EU AI Act); US-E26-007 bleibt bis zur Antwort unverändert | offen bis Rechtsprüfung (OP-1.04) |
| OP-5.K07 | US-E27-005 über eigenes Placement statt `aiplacement_courseassist` | Story-Pflege: Hinweis in US-E27-005 nennt `aiplacement_ltqailearn` (ADR-0017) | erledigt |
| OP-5.K08 | US-E27-003 blockiert bis zu einer Kern-Action mit Bildeingabe | Story-Pflege: US-E27-003 auf R3 verschoben, Hinweis auf Upstream-Vorschlag; Einreichung upstream in Phase 7; Entwurf `describe_image` (Nr. 4, 12 PT) in `op-5-upstream-vorschlaege.md` | erledigt (Upstream-Vorschlag vorbereitet, Einreichung nach Freigabe durch die Produktleitung und Duplikatprüfung im Tracker) |
| OP-5.MA-05 | Warteliste US-E16-009: Drittplugin oder Eigenentwicklung | `op-5-produktentscheide.md` Abschnitt 1: Eigenentwicklung `enrol_ltqwaitlist`, 12 PT (9 bis 18, Schätzung), R2; kein Drittplugin erfüllt ADR-0010 (keine Freigabe für 5.3, kein automatisches Nachrücken); US-E16-009 angepasst | erledigt (Eintrag ins Namensregister und Abschnitt 4 der Gesamtarchitektur offen, Moodle-Architekt) |
| OP-5.MA-06 | Upstream-Vorschläge an Moodle HQ: JSON und CLI für Admin-Presets, Zeilen-Nachbearbeitung im Report Builder, Hook vor `core_ai`-Aktionen | Entwürfe Nr. 1 bis 3 in `op-5-upstream-vorschlaege.md` (8, 5 und 3 PT, Schätzung); keine Blockade, eigene Lösungen nach ADR-0013, A-5.D05, ADR-0017 | vorbereitet (Einreichung nach Freigabe der Aufwandsangebote durch die Produktleitung und Duplikatprüfung im Tracker) |
| OP-5.MA-07 | Annahmen A-5.01 bis A-5.06 prüfen | `op-5-annahmen-kern.md` Abschnitt 2: A-5.01 bis A-5.04 und A-5.06 bestätigt, A-5.05 offen bis Release 6.0 | erledigt (Desk-Prüfung; Laufzeittests zu A-5.02 und A-5.06 in Phase 7) |
| OP-5.K04 | Metadatenzeilen in `ai_action_register` nach Deinstallation des KI-Pakets | `op-5-annahmen-kern.md` Abschnitt 4: Zeilen bleiben, Spalte `provider` enthält `aiprovider_ltqaigateway`; Bereinigung braucht eigene Auswahl nach Provider; `phase-5/03-ki-erweiterungspunkte.md` Abschnitt 7 korrigiert | technisch erledigt; rechtliche Bewertung offen (DSB-Beratung) |
| OP-5.DA-03 | Lizenz der Schemadateien | `op-5-produktentscheide.md` Abschnitt 3: `GPL-3.0-or-later OR CC0-1.0` wie das Builder-Schema, OpenAPI-Ausgabe Apache-2.0; ADR-0024, Entscheidung 5 | erledigt (Aufnahme reiner CC0-Dateien im Plugin-Verzeichnis ungeprüft, moodle.org gesperrt) |
| OP-5.DA-05 | Upstream-Vorschläge an `logstore_xapi`: Registrierung externer Transformer, Pseudonym-Option | Entwurf Nr. 8 (4 PT) in `op-5-upstream-vorschlaege.md`, Nr. 9 in `op-2.03-maintainer-kontakte.md` Abschnitt 3; A-5.D02 bestätigt: Release 5.4.0 hat keinen Registrierungsweg, Ansatzpunkt ist die für 6.0 geplante Umstellung (Issue #911) | vorbereitet (Einreichung nach Freigabe durch die Produktleitung) |
| OP-5.DA-06 | xAPI-Statements aus Pflichtschulungen | `op-5-produktentscheide.md` Abschnitt 4: Profil `ltq-compliance` bleibt, neue Story US-E11-013 (Could, R2), abhängig von OP-5.DA-05 | erledigt |
| OP-5.DA-09 | Spam-Schutz der anonymen Barrieremeldung ohne externe Dienste | `op-5-produktentscheide.md` Abschnitt 2: Ratenbegrenzung, Honeypot, signierter Zeitstempel, optionale Rechenaufgabe (Standard aus), kein reCAPTCHA; 3 PT in `local_ltqa11y`; US-E18-006 angepasst | erledigt (Grenzwerte im Security-Review und Lasttest, Phase 7) |
| OP-5.DA-10 | Upstream-Vorschläge an Moodle HQ: Download-Ereignis im Report Builder (F-D09), Rücksetzen des Kalender-Tokens je Nutzer (F-D16) | Entwürfe Nr. 6 und 7 (2 und 4 PT) in `op-5-upstream-vorschlaege.md`; F-D09 und F-D16 auch für main bestätigt | vorbereitet (Einreichung nach Freigabe durch die Produktleitung und Duplikatprüfung im Tracker) |
| OP-5.DA-11 | Annahmen A-5.D01 bis A-5.D09 prüfen | `op-5-annahmen-kern.md` Abschnitt 3: A-5.D02, A-5.D05 bestätigt; A-5.D04, A-5.D07 teilweise; A-5.D01 widerlegt (Kern bietet IMS CC 1.1 im Kurs-Backup); A-5.D03, A-5.D06 teilweise widerlegt; A-5.D08, A-5.D09 offen | erledigt (Desk-Prüfung; Laufzeittests und Lasttest in Phase 7) |
| OP-5.QA-05 | PHP-Version im SaaS-Betrieb | `op-5-annahmen-qa.md` Abschnitt 2.5: Empfehlung PHP 8.4 auf allen Zweigen, keine Änderung der Matrix; 5.0 nur, solange es nach OP-5.MA-04 in der Matrix bleibt | vorbereitet (Festlegung durch DevOps; Lebenszyklusdaten an php.net bestätigen) |
| OP-5.QA-07 | Annahmen A-Q01 bis A-Q07 prüfen | `op-5-annahmen-qa.md` Abschnitt 1: A-Q03, A-Q04, A-Q06 bestätigt; A-Q01 teilweise gestützt; A-Q05 präzisiert | erledigt (Desk-Prüfung; A-Q01, A-Q02, A-Q05 in Phase 7, A-Q07 nach dem ersten Release) |
| OP-5.SD-03 | Billing-System Lago oder Kill Bill | `op-5-annahmen-betrieb.md` Abschnitt 3: Lago ohne Premium-Lizenz, Mahnstufen im Billing-Adapter; Kill Bill Rückfalloption | erledigt (Desk-Analyse); Spike 5 PT offen (KoSIT-Validierung, Reverse Charge, Partner-Sammelrechnung, Valkey) |
| OP-5.SD-09 | ACME-Zertifizierungsstelle | `op-5-annahmen-betrieb.md` Abschnitt 4: Let's Encrypt primär, Actalis als Ausweichlösung für Kundendomains, kostenpflichtiges ACME-Konto einer EU-CA für das Wildcard-Zertifikat | vorbereitet (Freigabe durch Datenschutz und DevOps; Angebote einer EU-CA einholen) |
| OP-5.SD-10 | Annahmen A-5.S01 bis A-5.S12 prüfen | `op-5-annahmen-betrieb.md` Abschnitte 1 und 2: A-5.S01 bestätigt, A-5.S02 teilweise gestützt, A-5.S12 teilweise bestätigt; Lizenzen am 2026-11-23 nachgeprüft | erledigt (Desk-Prüfung; A-5.S03 bis A-5.S11 nur über Spikes, Lasttests und Angebote in Phase 7) |
| A-OE-01 | Übernahme der Moodle-Passwort-Hashes in Keycloak ohne Reset | `op-5-annahmen-kern.md` Abschnitt 1.1: Moodle nutzt SHA-512-crypt mit optionalem Pepper (Altbestand bcrypt); Keycloak bringt keinen passenden Hash-Provider mit, eigener Provider über ein internes SPI nötig | offen (Spike R2; Rückfallweg Einladung zum Setzen eines Passworts) |
| A-OE-02 | Token-Fluss über `tool_mobile` für `ltq_apps` ohne Kernänderung | `op-5-annahmen-kern.md` Abschnitt 1.2: bestätigt mit Bedingung, App-Nutzende brauchen `moodle/webservice:createtoken` im Systemkontext, übrige Dienste auf `restrictedusers` | offen (Sicherheitsprüfung im Spike R2, RS-06) |
| A-OE-03 | Kern ohne ausgehende Webhooks | `op-5-annahmen-kern.md` Abschnitt 1.3: bestätigt; Webhooks in `local_ltqapps` bleiben nötig | erledigt |
| A-OE-10 | Push nur über Plattformdienste, ohne Inhalt | `op-5-annahmen-kern.md` Abschnitt 1.5: Kern sendet ab Werk Nachrichtentext, Betreff und Absendername im Klartext; ohne Inhalt nur mit `encryptnotifications` oder eigenem Ausgabekanal | offen (Datenschutzprüfung R-DS-03 mit US-E04-007) |
| OP-6.02 bis OP-6.06 | Technische Punkte aus dem Design-System (Kern-Templates je Zweig, MDS-Brücke, Speicherung Farbmodus, dunkler Hochkontrast, Icon-Sprite) | `phase-6/01-design-system.md` Abschnitt 16 | geplant für Phase 7 (theme_ltq) |

## Blockierte Punkte: benötigte Freigaben
Folgende Hosts sind aus der Arbeitsumgebung nicht erreichbar. Eine Freigabe in der Netzwerkkonfiguration löst OP-2.05 (vollständig), OP-3.01, OP-4.01 und OP-4.09:
moodle.org, docs.moodle.org, tracker.moodle.org, moodledev.io, g2.com, capterra.com, gartner.com, trustradius.com, peerspot.com, omr.com, instructure.com, d2l.com, anthology.com, docebo.com, 360learning.com, talentlms.com, ispring.com, totara.com.
