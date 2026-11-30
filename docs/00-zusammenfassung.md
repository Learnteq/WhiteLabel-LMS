# [PRODUKTNAME]: Zusammenfassung und Stand

Stand: 2026-11-18 · Verantwortlich: Chefarchitektur/Produktleitung · Status: Phasen 1 bis 5 abgeschlossen, Phase 6 kann beginnen

## Vision
[PRODUKTNAME] ist ein souveränes, offenes White-Label-Lernmanagementsystem für DACH und Europa: so einfach wie moderne SaaS-Plattformen, vollständig Open Source, ohne Lock-in, betrieben nur in Deutschland/EU. Basis ist ein unverändertes Moodle 5.1 bis 5.3 LTS (Clean Core, vorbereitet auf 6.0; 5.0 gestrichen nach ADR-0029). Der Mehrwert entsteht durch Design, Kuratierung, Betrieb und Service; KI ist ein optionales, getrenntes Paket und ab Werk aus. „Moodle“ erscheint nie im Produktnamen.

**Ökosystem:** Um das LMS herum entsteht ein vollständiges Ökosystem aus Apps, das Lernen, Lehren, Verwalten und Nachweisen über das LMS hinaus abdeckt. Dazu gehören Lern-App, Autoren-Studio, Verwaltungskonsole, Nachweis- und Zertifikats-App, Kommunikation, Analytics, Integrationen sowie Schnittstellen und Werkzeuge für Partner und Entwickler. Jede App ist eigenständig nutzbar. Gekoppelt wird nur über offene Standards (LTI 1.3, OIDC/SAML, xAPI, Open Badges 3.0, Web Services, Events). Das LMS bleibt das Herzstück, der Moodle-Kern bleibt unverändert, und KI-Funktionen bleiben auch im Ökosystem im getrennten KI-Paket. Nach den Entscheidungen des Auftraggebers vom 2026-11-18 (ADR-0026, angenommen) liefert R2 nur das Plattform-Fundament (gemeinsame Identität über OIDC, App-API `ltq_apps` mit Versionierung, signierte Webhooks, App-Registrierung je Instanz, Design-Paket `ltq-design`); alle eigenständigen Apps folgen frühestens in R3, darunter eine gemeinsame White-Label-Store-App für alle Mandanten. Eigenständige Apps außerhalb von Moodle sind intern wie das SaaS-Portal und nicht Teil des Open-Source-Versprechens. Offen bleiben alle LMS-seitigen Teile (Moodle-Plugins, Theme und die darin genutzten Teile von `ltq-design`, GPL-3.0-or-later) sowie SDKs und API-Beschreibung (Apache-2.0); Selbsthosting und Datenexport funktionieren vollständig ohne die internen Apps, weil alle Lern- und Nachweisdaten im LMS liegen. Konzept: [vision/oekosystem.md](vision/oekosystem.md), ADR-0026, Epic E30.

| Schicht | Inhalt |
|---|---|
| 1 Moodle-Kern | 5.1 bis 5.3 LTS, unverändert (ADR-0029) |
| 2 Theme | `theme_ltq` (Boost-Child), Design-Tokens, Farbmodi, visueller Builder, Starter-Sites |
| 3 Plugin-Suite | Präfix `ltq` (ADR-0011): Steuerkonsole `local_ltqconsole`, Presets, Builder, Fach-Plugins, kuratierte Drittplugins; jedes Modul einzeln schaltbar und sauber deinstallierbar |
| 4 KI-Paket | Präfix `ltqai`, 7 Komponenten nur über das AI Subsystem des Kerns (ADR-0017), frühestens R2 |
| 5 SaaS-Schicht | Bestellung, Provisionierung auf Kubernetes mit `ltq-operator`, Billing, Monitoring, Backups, Update-Wellen |
| 6 App-Ökosystem | eigenständige Apps rund um das LMS, gekoppelt über offene Standards und die neutralen Erweiterungspunkte (ADR-0016); Grundlagen im MVP, Plattform-Fundament in R2, Apps ab R3; eigenständige Apps intern, LMS-seitige Teile, SDKs und API-Beschreibung öffentlich (ADR-0026, angenommen) |

## Phasenstatus

| Phase | Ergebnis | Status |
|---|---|---|
| 1 User Stories | [Ergebnis Phase 1](phase-1/04-ergebnis-phase-1.md): 10 Personas, 30 Epics (E30 seit 2026-11-18), Stories mit AK, MoSCoW, Release | abgeschlossen (Interviews vorbereitet) |
| 2 Plugin-Analyse | [Ergebnis Phase 2](phase-2/04-ergebnis-phase-2.md): Entscheidungsmatrix, MVP-Liste, Eigenentwicklungs-Backlog | abgeschlossen |
| 3 Pain Points | [Ergebnis Phase 3](phase-3/02-ergebnis-phase-3.md): Top 30 Moodle-Schwächen mit Lösung | abgeschlossen |
| 4 Wettbewerb | [Ergebnis Phase 4](phase-4/02-ergebnis-phase-4.md): 15 LMS, Feature-Gap-Matrix, USPs | abgeschlossen |
| 5 Architektur | [Ergebnis Phase 5](phase-5/10-ergebnis-phase-5.md): Gesamtarchitektur, ADR-0011 bis ADR-0025, Aufwand und Releaseplan | abgeschlossen |
| 6 Design | [Ergebnis Phase 6](phase-6/10-ergebnis-phase-6.md): Design-System mit Tokens, 40 Komponenten, 14 High-Fidelity-Screens mit A11y-Annotationen | abgeschlossen |
| 7 Implementierung | `local_ltqconsole` 0.1.0 in `main` (CI grün auf 5.1 bis 5.3); als Nächstes `theme_ltq` | läuft |
| 8 SaaS und GTM | Pakete, Preislogik, Positionierung | offen |

Die Ergebnisdokumente der Phasen sind historische Stände; aktuelle Zahlen stehen hier.

## Kennzahlen (Backlog laut `phase-1/stories.csv`)

| Release | Stories | davon Must |
|---|---|---|
| MVP (MVP-Kern) | 150 | 127 |
| R1.5 | 65 | 30 |
| R2 | 116 | 18 |
| R3 | 34 | 2 |
| n/a (Won't) | 26 | 0 |
| **Gesamt** | **391** | **177** |

KI-Paket: 15 Stories in R2, 8 in R3, 5 Won't; keine KI im MVP und in R1.5. App-Ökosystem (E30): 7 Stories in R2 (Fundament, davon 3 Must), 8 in R3 (Apps und ihr Betrieb, davon 2 Must); Aufwand Ökosystem mit QA und Projektleitung ca. 195 PT in R2 (133 bis 299) und ca. 1.165 PT in R3 (782 bis 1.836), danach ca. 146 PT ([Konzept](vision/oekosystem.md), Abschnitt 7.2). Aufwand Option B: MVP-Kern ca. 2.145 PT (1.664 bis 2.919), R1.5 ca. 592 PT; bei 10 Personen ca. 16 Monate bis zum ersten Release ([Aufwand und Releaseplan](phase-5/08-aufwand-und-releaseplan.md)). 26 ADRs, davon 17 angenommen und 9 vorgeschlagen ([ADR-Register](adr/README.md)).

## Entscheidungen
- **MVP-Kern, Option B (ADR-0025):** 150 Stories im ersten Release mit SaaS-Bestellung, Theme, Kurs, Bewertung, Datenschutz, Barrierefreiheit, Betrieb und Exit; 65 Stories (u. a. Pflichtschulungen, Team-Sicht, Audit-Zentrale) folgen in R1.5. Planung mit 10 Personen.
- **SaaS-Portal intern (ADR-0020, ADR-0021):** Portal, Kontroll-API, Billing und E-Rechnung bleiben intern. `ltq-operator`, Helm-Chart, Compose-Dateien und CRD-Schemata sind öffentlich unter Apache-2.0, damit Selbsthosting und Betreiberwechsel möglich bleiben. Theme, Plugins und KI-Paket sind GPL-3.0-or-later.
- **Hosting offen (ADR-0019, OP-4.05):** bewusst offen, die Architektur ist anbieterneutral (Kubernetes ohne Anbieterbindung, Rechenzentren in Deutschland, keine US-Hyperscaler). Die Entscheidung fällt vor Phase 7.
- **Präfix `ltq` (ADR-0011):** Komponentennamen `<plugintyp>_ltq<name>`, KI-Paket `<plugintyp>_ltqai<name>`; das Namensregister steht in der [Gesamtarchitektur](phase-5/01-gesamtarchitektur.md), Abschnitt 4.
- **App-Ökosystem (ADR-0026, Entscheidungen 2026-11-18):** Epic E30 im Backlog; R2 nur Plattform-Fundament, Apps ab R3; gemeinsame White-Label-Store-App für alle Mandanten in R3, keine Store-App je Partner, US-E04-010 bleibt Won't; eigenständige Apps intern, LMS-seitige Teile, SDKs und API-Beschreibung öffentlich. Offen: OE-03 und OE-06 bis OE-09.
- **KI strikt getrennt (ADR-0003 bis ADR-0006, ADR-0016, ADR-0017):** neutrale Erweiterungspunkte ohne sichtbare Reste, Gateway-Provider ohne Nutzerkennung als Voreinstellung.

## Offene Punkte
Alle offenen Punkte mit Status stehen im [Register offener Punkte](offene-punkte/README.md). Wichtigste Entscheidungen des Auftraggebers: Hosting (OP-4.05), Produktname (OP-1.07), Preismodell (OP-4.06), Pilotkunden (OP-5.PL-02), RPO/RTO und Reaktionszeiten (OP-5.SD-04 bis 06), Budgets (OP-5.BUD), Identität im Ökosystem (OE-03, vor R2). Die Rechtsprüfung (OP-1.04) ist mit einem [Fragenkatalog](offene-punkte/op-1.04-rechtspruefung-briefing.md) vorbereitet.

## Grundsätze
- Dokumentation als Docs-as-Code in diesem Repository, ADRs in `adr/` (ADR-0001).
- Fakten, Annahmen und Empfehlungen werden in allen Dokumenten sichtbar getrennt.
- Messbare Ziele: SUS mindestens 80 je Persona, Lighthouse mindestens 95, 0 Core-Änderungen, jedes Plugin mit Privacy Provider, Feature-Flag und Deinstallationstest, Testsuite grün ohne und mit KI-Paket über die volle Versionsmatrix.
