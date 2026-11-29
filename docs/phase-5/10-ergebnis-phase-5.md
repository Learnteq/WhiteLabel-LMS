# Phase 5: Ergebnis Produktkonzept und Architektur

Stand: 2026-11-14 · Status: abgeschlossen, Entscheidungen des Auftraggebers offen

## Ergebnis

| Dokument | Inhalt | ADRs |
|---|---|---|
| [00-architektur-uebersicht.md](00-architektur-uebersicht.md) | Zielbild, Schichten, Komponenten, Laufzeit- und Deployment-Sicht | alle |
| [01-gesamtarchitektur.md](01-gesamtarchitektur.md) | Komponentenschnitt (30 MVP-Komponenten), Erweiterungspunkte des Kerns, Steuerkonsole, Deinstallation | 0011, 0012, 0013 |
| [02-theme-und-builder.md](02-theme-und-builder.md) | theme_ltq, Tokens, Farbmodi, 22 Overrides, Builder-Datenmodell, 24 Blocktypen, 12 Starter-Sites, Budgets | 0014, 0015 |
| [03-ki-erweiterungspunkte.md](03-ki-erweiterungspunkte.md) | 16 neutrale Erweiterungspunkte, KI-Paket mit 7 Komponenten, Datenfluss, EU-AI-Act-Einstufung | 0016, 0017 |
| [04-saas-und-betrieb.md](04-saas-und-betrieb.md) | Instanz je Mandant, Kubernetes, Provisionierung, Update-Wellen, Backups, Skalierung | 0018, 0019, 0020 |
| [05-open-source-security-privacy.md](05-open-source-security-privacy.md) | Repositories, Lizenzen, REUSE, SBOM, Bedrohungsmodell, Privacy | 0021, 0022 |
| [06-qualitaet-und-ci.md](06-qualitaet-und-ci.md) | CI-Matrix (24 Jobs je Pull Request, 15 nächtlich), Teststufen, Definition of Done | 0023 |
| [07-datenmodell-und-schnittstellen.md](07-datenmodell-und-schnittstellen.md) | Tabellen, Web Services, Events, Exportformate | 0024 |
| [08-aufwand-und-releaseplan.md](08-aufwand-und-releaseplan.md) | Aufwand, Optionen A und B, Teamszenarien | |
| [09-pruefprotokoll.md](09-pruefprotokoll.md) | 101 Aussagen gegen den Moodle-Kern 5.0 bis 5.3 geprüft: 89 bestätigt, 8 korrigiert, 4 Annahmen | |

## Kernentscheidungen
- **Clean Core technisch abgesichert:** Ein Code-Stand für 5.0 bis 5.3. Versionsunterschiede nur per Feature Detection in einer Kompatibilitätsschicht. Pfade nur über Kern-APIs, damit der public-Ordner ab 5.1 keine Rolle spielt (ADR-0012).
- **Eine Steuerkonsole:** Feature-Flags auf Instanz-, Kategorie- und Kursebene, ohne Datenverlust. Presets als versioniertes, signiertes JSON mit CLI (ADR-0013).
- **Theme und Builder getrennt:** Das Theme liefert Tokens und Slots, der Builder liegt in einem local-Plugin. Es gibt kein gespeichertes HTML, Rendering über Mustache, Barrierefreiheitsprüfung vor dem Veröffentlichen (ADR-0014, ADR-0015).
- **KI strikt getrennt:** 16 neutrale Erweiterungspunkte, die ohne Registrierung unsichtbar bleiben. Das KI-Paket nutzt ausschließlich das AI Subsystem, über einen eigenen Gateway-Provider für Kontingente, Region und Pseudonymisierung (ADR-0016, ADR-0017).
- **Betrieb:** Eine Instanz je Kunde mit eigener Datenbank. GitOps mit eigenem Operator. Ein öffentliches Helm-Chart für SaaS und Selbsthosting (ADR-0018, ADR-0020).

## Wichtige Befunde aus dem Moodle-Kern
1. **Pseudonyme Nutzerkennung an KI-Anbieter:** Die Kern-Provider senden je Nutzer und Site einen stabilen SHA-256-Pseudonymwert an den Modell-Endpunkt, bei OpenAI schon seit 5.0. Der eigene Gateway-Provider nach ADR-0017 überträgt keine Nutzerkennung. Der Befund geht in die Drittlandbewertung ein (OP-5.FP02).
2. **Navigation ab 5.3 in React:** Haupt- und Sekundärnavigation werden ab 5.3 in React gerendert. Mustache-Overrides wirken dort nur noch für die Fallback-Darstellung ohne JavaScript. US-E02-004 muss ab 5.3 über Tokens und Hooks umgesetzt werden (OP-5.FP01).
3. **Dark Mode im Kern:** Er gibt es erst ab 5.3, experimentell und ab Werk aus. Für 5.0 bis 5.2 liefert das Theme eine eigene Schicht. Der Umschalter nach US-E12-003 funktioniert in allen Versionen.
4. **Hooks und local-Plugins:** Der Hook-Manager fängt keine Fehler ab, und local-Plugins lassen sich im Kern nicht deaktivieren. Deshalb kapselt jeder Callback und jeder Task der Suite Fehler selbst und prüft vorher das Feature-Flag.

## Aufwand (Schätzung, PT inkl. 30 % QA und Projektleitung)

| | Option A „MVP wie geschnitten“ | Option B „MVP-Kern“ plus R1.5 |
|---|---|---|
| Stories im ersten Release | 215 | 150, dann 65 in R1.5 |
| Erstes Release | 2.727 (2.161 bis 3.694) | 2.145 (1.664 bis 2.919) |
| Dauer bei 10 Personen | ca. 20 Monate | ca. 16 Monate |
| Dauer bei 6 Personen | ca. 30 Monate | ca. 24 Monate |
| Gesamt bis R3 mit KI-Paket | 4.371 | 4.381 |

**Empfehlung:** Option B mit 10 Personen. Das erste verkaufsfähige Release kommt etwa 4 Monate früher, bei praktisch gleichem Gesamtaufwand. Ausnahme: Sollen Unternehmen die ersten Pilotkunden sein, gehören die Pflichtschulungen mit 90 bis 130 PT zusätzlich in den MVP-Kern.

## Entscheidungen des Auftraggebers (2026-11-14)
- **Getroffen:** Option B MVP-Kern mit 10 Personen (ADR-0025; 150 Stories im MVP, 65 in R1.5). SaaS-Portal bleibt intern, Operator und Helm-Chart sind öffentlich unter Apache-2.0, damit Selbsthosting und Betreiberwechsel möglich bleiben (ADR-0020, ADR-0021).
- **Offen:** Hosting bleibt bewusst offen, die Architektur ist anbieterneutral, die Entscheidung fällt vor Phase 7. Die übrigen Punkte stehen im [Register](../offene-punkte/README.md). Ursprüngliche Liste:
1. MVP-Option A oder B, Teamgröße und Start (OP-1.02, OP-5.PL-01)
2. Pilotkunden und Zielgruppe des ersten Release (OP-5.PL-02)
3. Hosting (OP-4.05, ADR-0019 vorgeschlagen)
4. Lizenz der SaaS-Schicht; Empfehlung AGPL-3.0-or-later, Deployment-Artefakte Apache-2.0 (OP-5.SD-07)
5. Produktname und Markenanmeldung (OP-1.07)
6. RPO, RTO und Reaktionszeiten je Paket, Zählweise der Nutzerlimits (OP-5.SD-04 bis 06)
7. Budgets für Penetrationstest, externen Konformitätsbericht und Rechtsprüfung

## Nächster Schritt
Phase 6 (Design-System und High-Fidelity-Screens). Phase 6 kann sofort beginnen, sie hängt nicht an den offenen Entscheidungen. Phase 7 (Implementierung) startet mit dem Theme-Grundgerüst, sobald MVP-Option und Team feststehen.
