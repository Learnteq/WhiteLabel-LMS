# Phase 1: Epics und Story-Schema

Stand: 2026-11-18 · siehe ADR-0002; E30 seit ADR-0026 (Entscheidung Auftraggeber 2026-11-18)

## ID-Schema
- Persona: `P01` bis `P10` (siehe 01-personas.md)
- Epic: `E01` bis `E30`
- Story: `US-Exx-nnn`, z. B. `US-E05-003`. IDs sind stabil; gestrichene Stories behalten ihre ID mit Status „verworfen“.
- Akzeptanzkriterium: `US-Exx-nnn/AKn`

## Pflichtfelder je Story

```markdown
### US-E05-001: Kurztitel
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich … damit …
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul (vorläufig):** Builder
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given … When … Then …
  - AK2: Given … When … Then …
- **Hinweise:** optional (Abhängigkeiten, Standards, Story-Referenzen)
```

Erlaubte Werte:
- Priorität: Must, Should, Could, Won't
- Release: MVP, R1.5, R2, R3 (Won't-Stories: „n/a“); R1.5 seit ADR-0025
- Komponente: Theme, Plugin, KI-Paket, SaaS (Builder gehört zu Theme; Steuerkonsole zu Plugin)

## Epics (Story Map, Backbone von links nach rechts entlang der Nutzerreise)

30 Epics E01 bis E30.

| Aktivität | Epic | Titel | Haupt-Personas | Komponente(n) |
|---|---|---|---|---|
| Ankommen | E01 | Login, Registrierung, Onboarding | P01, P02 | Theme, Plugin |
| Ankommen | E02 | Dashboard und Navigation | P01, P02, P05 | Theme, Plugin |
| Lernen | E03 | Kursseite und Aktivitäten erleben | P01 | Theme, Plugin |
| Lernen | E04 | Mobile Nutzung und Offline | P01 | Theme, Plugin |
| Lernen | E07 | Kompetenzen, Lernpfade, Programme | P01, P04 | Plugin |
| Lernen | E08 | Engagement: Gamification, Badges, Zertifikate | P01, P04 | Plugin |
| Lernen | E09 | Kommunikation, Kollaboration, Termine, Anwesenheit | P01, P02 | Plugin |
| Lehren | E05 | Kurserstellung und Kurseditor | P03, P02 | Theme, Plugin |
| Lehren | E06 | Bewertung und Feedback | P02 | Theme, Plugin |
| Steuern | E10 | Reporting und Analytics | P04, P05, P02 | Plugin |
| Steuern | E11 | Compliance-Training und Pflichtschulungen | P04, P05, P09 | Plugin |
| Gestalten | E12 | Design-System, Layouts, Starter-Sites | P06, P03 | Theme |
| Gestalten | E13 | Visueller Builder | P06, P03 | Theme |
| Gestalten | E15 | White-Label und Mehrsprachigkeit | P06, P07 | Theme, Plugin, SaaS |
| Verwalten | E14 | Setup-Assistent, Einstellungen, Steuerkonsole, Presets | P06 | Plugin, Theme |
| Verwalten | E16 | Authentifizierung, Einschreibung, E-Commerce | P06, P01 | Plugin |
| Verwalten | E17 | Integrationen und offene Standards | P06, P10, P03 | Plugin |
| Verwalten | E30 | App-Ökosystem und Plattform-Fundament | P10, P06, P08, P01 | Plugin, Theme, SaaS |
| Querschnitt | E18 | Barrierefreiheit | alle | Theme, Plugin |
| Querschnitt | E19 | Sicherheit und Datenschutz | P06, P08, P09 | Plugin, SaaS |
| Querschnitt | E20 | Datenportabilität und Exit | P06, P07, P10 | Plugin, SaaS |
| Betreiben | E21 | SaaS: Bestellung und Provisionierung | P06, P07, P08 | SaaS |
| Betreiben | E22 | SaaS: Pakete, Billing, Limits | P06, P07, P08 | SaaS |
| Betreiben | E23 | SaaS: Betrieb, Monitoring, Backups, Wellen-Updates | P08, P06 | SaaS |
| Betreiben | E24 | Partner und Reseller | P07 | SaaS |
| Prüfen | E25 | Audit und Nachweise | P09 | Plugin, SaaS |
| Prüfen | E29 | Open-Source-Compliance, Releases, Community | P10, P08 | Plugin, SaaS |
| KI (optional) | E28 | KI-Readiness: neutrale Erweiterungspunkte im Kern | P10, P06 | Plugin, Theme |
| KI (optional) | E26 | KI-Paket: Aktivierung, Governance, Provider | P06, P09 | KI-Paket |
| KI (optional) | E27 | KI-Funktionen für Autoren, Lehrende, Lernende | P03, P02, P01 | KI-Paket |

## Regeln für Release-Schnitte
- **MVP**: verkaufsfähiges SaaS-Paket „Starter/Professional“ für DACH; vollständig ohne KI; WCAG 2.2 AA; Moodle 5.0 bis 5.3.
- **R1.5** (seit ADR-0025): Ergänzung des MVP-Kerns um Pflichtschulungen, Team-Sicht, Audit-Zentrale, Aggregations-Reports u. a.; Zielgruppe Unternehmen und Verbände.
- **R2**: Partner/Reseller, erweiterte Analytics, Programme, KI-Paket Grundfunktionen.
- **R3**: internationale Märkte, Enterprise/On-Premise-Komfort, erweiterte KI-Funktionen.
- Stories der Komponente KI-Paket sind nie MVP. E28 (neutrale Erweiterungspunkte) ist MVP, weil sonst später Umbau nötig wird.
- Stories, die nach EU AI Act Hochrisiko wären oder verbotene Praktiken berühren, werden als Won't mit Begründung geführt.
