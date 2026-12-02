# Phase 5: Gesamtarchitektur und Komponentenschnitt

Stand: 2026-11-14 · Verantwortlich: Moodle-Architektur · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument beschreibt die Schichten von [PRODUKTNAME], den Komponentenschnitt der Plugin-Suite, die genutzten Erweiterungspunkte des Moodle-Kerns, die Steuerkonsole und das Deinstallationskonzept. Zugehörige Entscheidungen: [ADR-0011](../adr/0011-praefix-und-komponentenschnitt.md) (Präfix und Komponentenschnitt), [ADR-0012](../adr/0012-versionsstrategie.md) (Versionsstrategie), [ADR-0013](../adr/0013-feature-flags-und-presets.md) (Feature-Flags und Presets).

## 0 Lesart

- **[F] Fakt:** im Moodle-Kern belegt. Zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“ (Abruf 2026-11-14). Pfade ab 5.1 beginnen mit `public/`, in 5.0 fehlt dieses Präfix.
- **[A] Annahme:** nicht im Kern belegt, wird bis zum genannten Zeitpunkt geprüft. Alle Annahmen stehen gesammelt in Abschnitt 12.
- **[E] Empfehlung:** Entscheidung oder Vorschlag der Architektur.
- Stories werden per ID referenziert, Anforderungen per `R-xx-nn`. Aufwände sind Schätzungen in Personentagen (PT) ohne QA-Zuschlag (ca. 30 %) und ohne Design, wie in Phase 2.

## 1 Zusammenfassung

1. **Fünf Schichten, eine Abhängigkeitsrichtung.** Kern unverändert, Theme `theme_ltq` als Boost-Child, Plugin-Suite mit Präfix `ltq`, KI-Paket mit Präfix `ltqai`, SaaS-Schicht außerhalb von Moodle. Abhängigkeiten zeigen nur nach unten. Das KI-Paket kennt die Suite über neutrale Hooks, die Suite kennt das KI-Paket nicht (ADR-0004).
2. **30 MVP-Komponenten statt 48 Arbeitsnamen** (ADR-0011): 1 Theme, 1 Basis-Plugin (`local_ltqconsole`), 28 Fach-Plugins. Die 813 PT aus Phase 2 sind vollständig zugeordnet. Neu hinzu kommen drei Komponenten für bisher nicht abgedeckte Must-Stories (Inhalts-API und Metadaten, Terminologie, SaaS-Brücke). Die Aufwände außerhalb des Phase-2-Backlogs stehen ohne Doppelzählung in Abschnitt 11 und in den Fachdokumenten 02 bis 07; die konsolidierte Schätzung liegt in [Aufwand und Releaseplan](08-aufwand-und-releaseplan.md).
3. **Hooks API als Hauptmechanismus.** Die genutzten Kern-Hooks existieren in 5.0 und 5.3 gleichermaßen [F]. Weil der Hook-Manager Callbacks weder abfängt noch nach Plugin-Status filtert [F], kapseln alle Suite-Callbacks Fehler selbst und prüfen den Flag-Dienst.
4. **Steuerkonsole als zentrale Stelle.** `local_ltqconsole` hält Flag-Dienst, Freigaben nach ADR-0007, Paketsperren, Einstellungssuche, Erweiterungsübersicht und Integrationsstatus. `tool_ltqpresets` liefert JSON-Presets und CLI (ADR-0013).
5. **Ein Code-Stand für 5.0 bis 5.3** mit Feature Detection, kein Zweig je Moodle-Version (ADR-0012). React und Design-System-Komponenten des Kerns werden über Tokens gestaltet, nicht nachgebaut.
6. **Deinstallation:** Der Kern entfernt Tabellen, Einstellungen, Dateien, Tasks und Capabilities [F]. Jede Komponente räumt zusätzlich Nutzerpräferenzen, Flag-Einträge und eigene Sprachanpassungen ab. Ein CI-Test vergleicht die Datenbank vor Installation und nach Deinstallation.

## 2 Randbedingungen

| Thema | Festlegung | Quelle |
|---|---|---|
| Moodle-Versionen | 5.0.12, 5.1.9, 5.2.5, 5.3.1 LTS; main als 6.0dev | [Versionsfakten](data/moodle-versionsfakten.md) [F] |
| PHP | mindestens 8.2 (5.0, 5.1), 8.3 (ab 5.2); Sprachstand der Suite 8.2 | Versionsfakten [F], ADR-0012 |
| Datenbanken | PostgreSQL 14 bis 17, MariaDB 10.11 bzw. 11.4, MySQL 8.4 je nach Version | Versionsfakten [F] |
| Clean Core | kein Core-Hack, nur offizielle Erweiterungspunkte | R-CC-01 |
| KI | Default aus, eigenes Paket, nur AI Subsystem | ADR-0003, ADR-0004, ADR-0006 |
| Personenbezug | Auswertungen für Dritte nur nach Freigabe | ADR-0007, ADR-0008 |
| Plugin-Kuration | B nur bei vollständiger Erfüllung der Kriterien | ADR-0010 |
| Hosting | Annahme bis Entscheidung OP-4.05: Kubernetes ohne Anbieterbindung, Rechenzentren in Deutschland, keine US-Hyperscaler, nur offene Komponenten (PostgreSQL, Redis bzw. Valkey, S3-kompatibler Objektspeicher, Prometheus, Grafana, Loki). ADR-0019 mit Status „vorgeschlagen“. | Vorgabe Phase 5 |

## 3 Schichtenmodell

```mermaid
flowchart TB
  subgraph S5["Schicht 5: SaaS (außerhalb von Moodle)"]
    portal["Kundenportal, Bestellung, Billing"]
    operator["Provisionierung (Kubernetes-Operator, GitOps)"]
    ops["Monitoring, Logs, Backups, Update-Wellen"]
  end
  subgraph S4["Schicht 4: KI-Paket ltqai (optional, standardmäßig nicht installiert)"]
    aicore["local_ltqaicore"]
    aiplace["aiplacement_ltqai*"]
  end
  subgraph S3["Schicht 3: Plugin-Suite ltq"]
    console["local_ltqconsole (Basis: Flags, Registrierung, Konsole)"]
    presets["tool_ltqpresets (JSON, CLI)"]
    fach["Fach-Plugins: local_ltq*, block_ltq*, report_ltq*, tool_ltq*, tiny_ltq*, factor_ltq*"]
    bplug["Gebündelte Drittplugins (B), unverändert"]
  end
  subgraph S2["Schicht 2: Theme"]
    theme["theme_ltq (Boost-Child, Tokens, Layouts, Theme-Hooks)"]
    builderr["Rendering der Builder-Seiten"]
  end
  subgraph S1["Schicht 1: Moodle-Kern 5.0 bis 5.3, unverändert"]
    core["Hooks API, Output API, Events, Tasks, MUC, Privacy API, Report Builder, AI Subsystem"]
    boost["theme_boost"]
  end
  operator -->|"CLI: tool_ltqpresets, admin/cli"| presets
  ops -->|"HTTP: tool_ltqmetrics"| fach
  aicore -.->|"registriert sich über Hooks"| console
  aicore -->|"core_ai"| core
  fach --> console
  presets --> console
  fach --> core
  console --> core
  bplug --> core
  theme --> boost
  boost --> core
  fach -.->|"rendert in Slots"| theme
```

| Schicht | Darf nutzen | Darf nicht | Prüfung |
|---|---|---|---|
| 1 Kern | nichts von uns | geändert werden | Integritätsprüfung in CI und Betrieb (US-E29-016) |
| 2 Theme | Kern, `theme_boost` | Suite oder KI-Paket hart voraussetzen; KI-Code enthalten | statische Prüfung auf `ltqai` und `core_ai` (ADR-0011) |
| 3 Suite | Kern, `local_ltqconsole`, gebündelte Drittplugins (weich) | KI-Paket kennen; Theme voraussetzen | Abhängigkeitsprüfung in CI, Lauf ohne Theme |
| 4 KI-Paket | Kern (`core_ai`), Hooks von Suite und Theme | Kern-Plugins der Suite ändern; am AI Subsystem vorbei Modelle aufrufen | Testsuite ohne und mit KI-Paket (US-E29-008) |
| 5 SaaS | nur CLI, Web Services, Metrik-Endpunkt | direkte Datenbankzugriffe in Instanzen | Architekturvorgabe; Ausnahme Backup und Restore auf Datenbankebene |

**[E]** Die SaaS-Schicht spricht mit einer Instanz ausschließlich über drei Wege: CLI im Pod (`tool_ltqpresets`, Kern-CLI), Web Services mit eigenem Dienstkonto und den Metrik-Endpunkt von `tool_ltqmetrics`. Damit bleibt Self-Hosting ohne SaaS-Schicht vollständig möglich (R-OS-04).

## 4 Komponentenliste

Namensschema nach ADR-0011: `<plugintyp>_ltq<name>`, KI-Paket `<plugintyp>_ltqai<name>`. Spalte „Phase 2“ nennt die Arbeitsnamen und PT aus dem Eigenentwicklungs-Backlog. Abhängigkeiten: **hart** heißt `$plugin->dependencies`, **weich** heißt Kopplung über Hooks oder Feature Detection ohne Installationszwang.

### 4.1 Theme und Basis (MVP)

| Typ | Komponente | Zweck | Stories (Auswahl) | Rel. | Abhängigkeiten | Phase 2 (PT) |
|---|---|---|---|---|---|---|
| theme | `theme_ltq` | Boost-Child mit Design-Tokens, Farbmodi, Layouts, Branding, Theme-Hooks, Fallback-Rendering gebrandeter E-Mails vor 5.3 und allen Theme-Overrides der Phase 2 | US-E12-001, US-E12-003, US-E12-005, US-E12-006, US-E12-009, US-E12-010, US-E12-015, US-E15-001, US-E15-002, US-E15-004, US-E28-001, US-E18-001, US-E18-002, US-E18-003, US-E18-004, US-E18-008, US-E19-002, US-E02-002, US-E02-012, US-E04-001, US-E04-003, US-E06-017, US-E07-003, US-E10-008 | MVP | hart: `theme_boost`; weich: `local_ltqconsole`, `local_ltqbuilder` | theme_overrides_kurs_dashboard 25, theme_responsive 15, theme_kommunikation_overrides 16, theme_fortschritt 8, theme_bewertungsansicht 8, theme_kurseditor 8, theme_wl_darstellungsmenue 8, theme_lernpfad 7, theme_abgabestatus 6, theme_appstil 5, theme_diagramme_a11y 4 = 110 |
| local | `local_ltqconsole` | Basis der Suite: Flag-Dienst, Freigaben (ADR-0007), Paketsperren, Registrierungs-Hooks, Einstellungssuche und -ansicht, Hilfe, Setup-Assistent, Deinstallationsassistent, Erweiterungsübersicht, Integrationsstatus (Check API), Ereignis-Katalog | US-E14-001, US-E14-002, US-E14-003, US-E14-004, US-E14-005, US-E14-006, US-E14-009, US-E14-015, US-E17-008, US-E17-012, US-E19-014, US-E19-015, US-E21-006, US-E22-001, US-E22-004, US-E28-002, US-E28-010, US-E28-011; R2: US-E14-010, US-E14-013 | MVP | hart: keine | local_steuerkonsole 48, local_setupassistent 17, local_integrationsstatus 14 = 79 |
| tool | `tool_ltqpresets` | Preset-Engine (JSON-Schema, Import, Export, Vergleich), CLI, mitgelieferte Presets (souverän, Jugendschutz, Paket-Presets, Badge-Voreinstellung, Mobile, H5P) | US-E14-007, US-E14-008, US-E19-007, US-E19-016, US-E01-004, US-E04-005, US-E05-010, US-E08-001; R2: US-E14-011, US-E14-012, US-E01-010, US-E16-013, US-E05-014, US-E21-009; R3: US-E07-009 | MVP | hart: `local_ltqconsole` | local_presets 20, badge_preset 4 = 24 |
| local | `local_ltqbuilder` | Visueller Builder: Seiten, Blockbibliothek, Revisionen, Rechte, A11y-Prüfungen, Builder-Slots; Rendering über Templates, die `theme_ltq` überschreibt | US-E13-001, US-E13-002, US-E13-003, US-E13-006, US-E13-007, US-E13-008, US-E13-009, US-E13-010, US-E13-011, US-E28-009, US-E18-007, US-E20-004, US-E12-007, US-E12-011; R2: US-E13-004, US-E13-005, US-E13-012, US-E13-013, US-E02-008 | MVP | hart: `local_ltqconsole`; weich: `theme_ltq` | local_builder 145 (R2: local_dashboardvorlagen 10) |

**[E]** Die Builder-Architektur (Editor-Basis, Datenmodell, Revisionen) entscheidet [ADR-0015](../adr/0015-builder-architektur.md) (OP-2.02). Für den Komponentenschnitt gilt: Daten und Rechte in `local_ltqbuilder`, Darstellung über überschreibbare Templates, damit Builder-Seiten auch mit `theme_boost` lesbar bleiben.

### 4.2 Fach-Plugins im MVP

| Typ | Komponente | Zweck | Stories | Rel. | Abhängigkeiten | Phase 2 (PT) |
|---|---|---|---|---|---|---|
| block | `block_ltqnext` | „Als Nächstes“ und „Weiter lernen“ kursübergreifend | US-E02-001, US-E03-001 | MVP | hart: console | block_alsnaechstes 12 |
| block | `block_ltqgrading` | „Zu bewerten“ kursübergreifend | US-E02-006 | MVP | hart: console | block_zubewerten 15 |
| local | `local_ltqcompliance` | Pflichtschulungen: Zuweisung, Fristen, Zyklen, Erinnerung, Eskalation (Eskalation und Team-Status ab Werk aus, ADR-0007) | US-E11-001, US-E11-002, US-E11-003, US-E11-004, US-E11-005, US-E11-006, US-E11-008; R2: US-E11-009, US-E11-010, US-E11-011 | MVP | hart: console; weich: `local_ltqpdfua`, `local_ltqteamview`, `tool_dynamic_cohorts` | local_pflichtschulungen 60 (R2 +15) |
| local | `local_ltqpdfua` | Bibliothek für barrierefreie PDF-Nachweise (PDF/UA) | US-E11-007, US-E08-002; R2: US-E11-012 | MVP | hart: console | pdfua_nachweise 15 |
| local | `local_ltqcalendar` | Kalender-Abo mit rücksetzbarem Token; R3 CalDAV | US-E09-003; R3: US-E09-004 | MVP | hart: console | local_kalenderabo 6 (R3: local_caldav 20) |
| local | `local_ltqfeedback` | „Mein Feedback“ kursübergreifend | US-E06-007, US-E04-011 | MVP | hart: console | local_meinfeedback 12 |
| local | `local_ltqassessment` | Bewertungs-Presets (Teilfunktion `presets`) und Notenschema-Assistent (Teilfunktion `gradescheme`) | US-E06-003, US-E06-005, US-E06-008, US-E06-015; R2: US-E06-006, US-E06-013 | MVP | hart: console | local_assessmentpresets 10, local_notenschema 15 = 25 |
| local | `local_ltqexam` | Prüfungsmodus mit Sitzungsschutz und sichtbarer Speicherung | US-E06-016 | MVP | hart: console | local_pruefungsmodus 15 |
| local | `local_ltqreports` | Berichtsvorlagen und Empfängerregeln, Aggregation mit Mindestgruppengröße, Exportprotokoll (je eine Teilfunktion) | US-E10-001, US-E10-004, US-E10-005, US-E10-006; R2: US-E10-007, US-E10-009 | MVP | hart: console | local_berichtsvorlagen 12, local_aggregation_mindestgruppe 25, local_berichtsexport_log 5 = 42 |
| local | `local_ltqteamview` | Team-Sicht für Führungskräfte mit Transparenzseite; eigenes Plugin, damit Kunden es gar nicht installieren müssen (ADR-0007) | US-E10-003, US-E10-013 | MVP | hart: console | local_teamsicht 15 |
| report | `report_ltqprogress` | Kursreport für Lehrende | US-E10-002 | MVP | hart: console | report_kursfortschritt 8 |
| local | `local_ltqaudit` | Audit-Zentrale mit registrierbaren Berichtsquellen; Teilfunktion Security-Log (Weiterleitung sicherheitsrelevanter Ereignisse an das zentrale Logging) | US-E25-001, US-E25-002, US-E25-003, US-E25-004, US-E25-006, US-E25-008, US-E28-008, US-E19-010 | MVP | hart: console | local_auditzentrale 40, local_securitylog 6 = 46 |
| local | `local_ltqpaths` | Lernpfad-Assistent (Voraussetzungen in Serie) | US-E07-004; R2: US-E07-008 | MVP | hart: console | local_lernpfadassistent 8 (R2 +4) |
| local | `local_ltqsso` | SSO-Assistent für SAML2 und OIDC mit Attribut-Mapping | US-E16-001, US-E16-002, US-E16-006, US-E16-014, US-E01-002 | MVP | hart: console; weich: `auth_saml2` | local_ssoassistent 25 |
| factor | `factor_ltqrecovery` | MFA-Faktor Wiederherstellungscodes (Unterplugin von `tool_mfa`) | US-E16-006 | MVP | hart: console, `tool_mfa` | factor_recoverycodes 8 |
| local | `local_ltqenrol` | Einschreibe-Assistent über die Kern-Methoden | US-E16-005 | MVP | hart: console | local_enrolassistent 10 |
| tool | `tool_ltqexport` | Massenexport von Kursen (Kern-Backup, asynchron) und Datenexport in offenen Formaten | US-E20-002, US-E20-003, US-E20-001 | MVP | hart: console | tool_bulkbackup 10, local_datenexport 10 = 20 |
| tool | `tool_ltqmetrics` | Kennzahlen-Endpunkt im Prometheus-Format | US-E23-001, US-E23-006 | MVP | weich: console (nur Flag-Metrik per Feature Detection; Monitoring muss ohne Konsole antworten, Entscheidung Inkrement 6) | tool_metrics 6 |
| local | `local_ltqtemplates` | Kursvorlagen-Bibliothek | US-E05-001, US-E05-002 | MVP | hart: console | local_wl_coursetemplates 25 |
| tiny | `tiny_ltqa11yhint` | Barrierefreiheitshinweis beim Speichern (Unterplugin von `editor_tiny`) | US-E05-006, US-E03-008 | MVP | hart: console, `editor_tiny` | tiny_wl_a11yhint 7 |
| tool | `tool_ltqapidocs` | Dokumentation der Web Services und OpenAPI-Ausgabe der Suite | US-E17-011 | MVP | hart: console | tool_wsdoku 15 |
| local | `local_ltqxapi` | Datenschutz-Ergänzung zur xAPI-Brücke (Pseudonym, Standortbestätigung, Audit) | US-E28-007; R2: US-E17-004 | MVP | hart: console, `logstore_xapi` | xapi_lrs_datenschutz 10 |
| local | `local_ltqa11y` | Barrierefreiheitserklärung und Meldeformular | US-E18-005, US-E18-006 | MVP | hart: console | local_wl_a11ystatement 18 |
| local | `local_ltqcontent` **(neu)** | Metadaten-Modul mit „Herkunft des Inhalts“ (ADR-0005), lesende Inhalts-API mit Feldfilter, Kompetenzkennungen | US-E28-003, US-E28-004, US-E28-005, US-E28-006 | MVP | hart: console | nicht im Backlog |
| local | `local_ltqterms` **(neu)** | Terminologie, Texte und E-Mail-Vorlagen je Mandant; Oberfläche über `tool_customlang`, exportierbar im Preset; E-Mail-Branding ab 5.3 über Kern-Hook, davor über Template-Override in `theme_ltq` | US-E15-005, US-E15-006 | MVP | hart: console | nicht im Backlog |
| local | `local_ltqplatform` **(neu)** | SaaS-Brücke: Limit-Warnstufen in der Instanz, Prüfungsanmeldung im Testformular, Neuerungshinweise; wird bei Self-Hosting nicht installiert | US-E22-002, US-E23-014; R2: US-E23-016 | MVP | hart: console | nicht im Backlog |

Nicht als eigene Komponente, aber MVP-Aufwand aus Phase 2: `neu:wl_a11y_ci` (15 PT) wird Teil der CI-Werkzeuge (Abschnitt 4.7); `neu:customcert_upstream` (12 PT) und `tool_dynamic_cohorts` (5 PT) sind Upstream-Beiträge (Abschnitt 4.5).

### 4.3 Eigenentwicklungen nach dem MVP

| Typ | Komponente | Zweck | Stories | Rel. | Abhängigkeiten | PT |
|---|---|---|---|---|---|---|
| local | `local_ltqquiet` | Erreichbarkeitszeiten im Messaging | US-E09-008 | R2 | console | 10 (Phase 2) |
| local | `local_ltqcompensation` | Nachteilsausgleich für Tests und Abgaben | US-E06-014 | R2 | console | 12 (Phase 2) |
| tiny | `tiny_ltqfeedback` | Feedback-Bausteine; nur falls `tiny_snippet` die Erweiterung ablehnt | US-E06-002 | R2 | console | 8 (Phase 2) |
| qformat | `qformat_ltqqti` | QTI-Import und -Export | US-E06-011, US-E17-006 | R2 | console | 25 (Phase 2) |
| local | `local_ltqworktime` | Geschätzte Bearbeitungszeit | US-E03-011 | R2 | console | 6 (Phase 2) |
| local | `local_ltqconnect` | Konnektor-Rahmen für Learnteq-Vorhaben, je Vorhaben ein Plugin `local_ltqconnect<name>` | US-E17-014 | R2 | console | 10 (Phase 2) |
| local | `local_ltqshop` | Kurs-Artikelanbieter für `local_shopping_cart`; nur falls Upstream-Beitrag scheitert | US-E16-007, US-E16-008 | R2 | console, `local_shopping_cart` | 8 (Phase 2) |
| local | `local_ltqcatalog` **(neu)** | Lernkatalog mit Filtern und Selbstbuchung | US-E02-013 | R2 | console | 20 (15 bis 30) |
| local | `local_ltqonboarding` **(neu)** | Profilvervollständigung und Startcheckliste | US-E01-006, US-E01-007 | R2 | console | 10 (8 bis 14) |
| local | `local_ltqquality` **(neu)** | Qualitätscheckliste vor Kursfreigabe | US-E05-013 | R2 | console | 10 (8 bis 15) |
| local | `local_ltqcoursewizard` **(neu)** | Kurz-Assistent für Kurseinstellungen | US-E05-011 | R2 | console | 8 (6 bis 12) |
| querschnitt | Mobile-Unterstützung der Suite **(neu)** | `db/mobile.php` in den Plugins mit Lernendensicht | US-E04-004 | R2 | je Plugin | 20 (15 bis 30) |
| enrol | Weiterentwicklung von `enrol_oneroster` (Moodle HQ) statt Neubau | OneRoster 1.2 | US-E17-007 | R2 | keine | 20 (Phase 2) |
| tool | `tool_ltqscim` | SCIM-2.0-Endpunkt | US-E16-010 | R3 | console | 20 (Phase 2) |
| auth | `auth_ltqmagiclink` | Anmeldung per Einmal-Link; nur falls `auth_magic` nicht portiert wird | US-E01-009 | R3 | console | 8 (Phase 2) |
| local | `local_ltqnotes` **(neu)** | Persönliche Notizen zu Aktivitäten | US-E03-010 | R3 | console | 8 (6 bis 12) |
| local | `local_ltqrhythm` **(neu)** | Lernrhythmus mit Erinnerung | US-E08-008 | R3 | console | 10 (8 bis 14) |
| Sprachpaket | `de_ls` über AMOS, keine Komponente | Leichte Sprache | US-E18-011 | R3 | keine | 15 (Phase 2) |

Offene Komponentenzuordnung: Warteliste US-E16-009 (R2) ist laut Story „kuratiertes Drittplugin oder Eigenentwicklung“; Entscheidung nach Plugin-Prüfung (OP-5.MA-05).

### 4.4 KI-Paket (R2 und R3, Präfix `ltqai`)

Verbindlich ist [ADR-0017](../adr/0017-ki-paket-architektur.md); Einzelheiten in [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md), Abschnitt 4. Das Namensregister übernimmt den Schnitt von dort.

| Typ | Komponente | Zweck | Stories | Rel. | Abhängigkeiten | Phase 2 (PT) |
|---|---|---|---|---|---|---|
| local | `local_ltqaicore` | Paketkern: Freischaltkette je Funktion, Mandant, Kategorie, Kurs, Rolle; Governance (Provider-Register, Region, AVV); Kontingente; Audit mit Berichtsquelle für `local_ltqaudit` (EP-11); Kennzeichnung über das Herkunftsfeld von `local_ltqcontent` (EP-08) | US-E26-001 bis US-E26-012, US-E25-007 | R2 (US-E26-012 R3) | hart: `local_ltqconsole`; weich: `local_ltqaudit`, `local_ltqcontent`; Kern `core_ai` | ki_basis 25, ki_audit 20, ki_governance 18, ki_kennzeichnung 18, ki_steuerung 15 = 96 |
| aiprovider | `aiprovider_ltqaigateway` | eigener Provider für OpenAI-kompatible Endpunkte selbst gehosteter Open-Weight-Modelle; Kontingentprüfung in `is_request_allowed()` | US-E26-003, US-E26-004, US-E26-006 | R2 | hart: `local_ltqaicore`; Kern `core_ai` | nein |
| aiplacement | `aiplacement_ltqaiauthor` | Autorenhilfe: Gliederung, Quizfragen, Vereinfachen, Übersetzungsentwurf | US-E27-001, US-E27-002, US-E27-004, US-E27-014 | R2 (004, 014: R3) | hart: `local_ltqaicore` | ki_gliederung 10, ki_fragenentwurf 15 |
| tiny | `tiny_ltqaiassist` | Editor-Aktionen: Alt-Text-Vorschlag (blockiert bis Kern-Action mit Bildeingabe), Vereinfachen | US-E27-003, US-E27-004 | R3 | hart: `local_ltqaicore`, `editor_tiny` | ki_alttext 15 (ruht) |
| aiplacement | `aiplacement_ltqailearn` | Lernhilfe mit technischem Dienstkonto statt echter Nutzer-ID | US-E27-005, US-E27-006 | R2 (006: R3) | hart: `local_ltqaicore` | nein |
| aiplacement | `aiplacement_ltqaiteach` | Lehrhilfe mit eigenem Datenschutz- und AI-Act-Status | US-E27-007, US-E27-008 | R3 | hart: `local_ltqaicore` | nein |
| aiplacement | `aiplacement_ltqaiadmin` | lesender Hilfeassistent für Admins | US-E27-015 | R3 | hart: `local_ltqaicore` | nein |

**[F]** Das AI Subsystem bietet die Plugintypen `aiprovider` und `aiplacement` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad lib/components.json) sowie die Hooks `core_ai\hook\before_provider_disabled`, `before_provider_deleted`, `after_ai_provider_form_hook` und `after_ai_action_settings_form_hook` (Pfad public/ai/classes/hook/). **[E]** Das in Phase 2 als B bewertete `aiprovider_openaicompatible` wird durch den eigenen Provider ersetzt, weil nur ein Provider vor dem Modellaufruf Kontingente und Datenminimierung erzwingen kann (ADR-0017, Entscheidung 3).

### 4.5 Gebündelte Drittplugins und Upstream-Beiträge

Gebündelt im MVP (B, ADR-0010), Flag-Ebene laut Phase 2:

| Komponente | Zweck | Stories | Flag-Ebene | Koppelung an die Suite |
|---|---|---|---|---|
| `mod_customcert` | Zertifikate | US-E08-002, US-E08-003 | Kurs | Kernschalter für Aktivitätsmodule; Kursebene über `local_ltqconsole` (Aktivitätsauswahl) |
| `mod_attendance` | Anwesenheit | US-E09-007 | Kurs | wie oben; Bewertung nach ADR-0007 |
| `auth_saml2` | SAML2-SSO | US-E16-001, US-E16-014 | Instanz | Kernschalter für Authentifizierung; Assistent in `local_ltqsso` |
| `logstore_xapi` | xAPI-Export | US-E28-007 | Instanz | Kernschalter für Logstores; Ergänzung `local_ltqxapi` |
| `tiny_cloze` | Lückentext-Editor | US-E06-005 | Instanz | Kernschalter für TinyMCE-Plugins |
| `filter_multilang2`, `tiny_multilang2` | Mehrsprachige Inhalte | US-E15-008 | Instanz | Kernschalter für Filter und TinyMCE |

**[E]** Drittplugins erhalten keine Abhängigkeit zur Suite. `local_ltqconsole` zeigt sie trotzdem als Module an und schaltet sie über die jeweiligen Kernschalter. Kursebene für Aktivitätsmodule: Die Konsole blendet das Modul in der Aktivitätsauswahl aus, bestehende Instanzen bleiben unverändert.

Nach dem MVP (B, Kandidaten laut Phase 2): `block_xp`, `availability_xp`, `filter_shortcodes`, `mod_scheduler`, `mod_board`, `mod_kanban`, `qtype_gapfill`, `qtype_stack`, `qtype_formulas`, `qtype_coderunner`, `qbehaviour_adaptive_adapted_for_coderunner`, `filter_embedquestion`, `block_completion_progress`, `block_rbreport`, `report_transcript`, `report_coursesize`, `tool_muprog` mit Abhängigkeiten, `tool_mucertify`, `tool_murelation`, `local_bulkenrol`, `tool_mergeusers`, `paygw_stripe`, `paygw_novalnet`, `local_shopping_cart`, `tool_lifecycle`, `tool_objectfs`, `local_maintenance_livecheck`, `filter_filtercodes`, `tiny_c4l`, `mod_unilabel`, `mod_interactivevideo`, `mod_collabora`, `assignsubmission_collabora`, `local_accessibility`.

Upstream-Beiträge ohne eigene Komponente: `neu:customcert_upstream` (12 PT, MVP), `tool_dynamic_cohorts` (5 PT, MVP), `neu:core_badges_ob3` (45 PT, R2), `neu:xp_pseudonym_rangliste` (6 PT, R3), `qtype_matrix` (4 PT), `mod_learningmap` (4 PT).

### 4.6 Konfigurierte Kernfunktionen (A)

Die 27 Kernfunktionen aus Phase 2 bekommen keine Komponente. Sie werden über Presets eingerichtet (`tool_ltqpresets`) und in der Konsole als „Kernfunktion“ geführt. Beispiele: Report Builder, Kompetenzen (`tool_lp`), H5P, BigBlueButton, LTI 1.3, SCORM, `tool_mfa`, `auth_oauth2`, `tool_brickfield`, `tool_dataprivacy`, `tool_policy`, `tool_usertours` (US-E01-005), `cachestore_redis`. Prognosemodelle (`tool_analytics`) und Kern-KI sind im Preset „souverän“ aus und im SaaS gesperrt (ADR-0006, ADR-0008).

### 4.7 Werkzeuge außerhalb von Moodle

| Werkzeug | Zweck | Stories | PT |
|---|---|---|---|
| `ltq-ci` (Pipeline-Bausteine) | CI-Matrix, Deinstallationstest, Upgrade-Tests, Clean-Core-, Namens-, Abhängigkeits- und KI-Trennungsprüfung, REUSE, Lizenz-Allowlist, A11y-Prüfungen | US-E29-001, US-E29-003, US-E29-006, US-E29-007, US-E29-010, US-E29-016, US-E18-010, US-E12-010 | wl_a11y_ci 15 (Phase 2) plus neu, siehe Abschnitt 11 |
| `ltq-devkit` | Vorlage für neue Komponenten mit Flag-Anbindung, Privacy Provider, Ereignis-Katalog, Kompatibilitätsschicht, `composer.json` | US-E28-011, US-E29-015 | in Abschnitt 11 enthalten |

### 4.8 Abgleich mit Phase 2

- 48 MVP-Einträge mit 813 PT sind vollständig zugeordnet: 30 Komponenten (davon 3 neu ohne Phase-2-Eintrag), Upstream-Beiträge (17 PT) und CI-Werkzeug (15 PT).
- Story-Lücken der Phase 2, die jetzt eine Komponente haben: US-E28-001 bis US-E28-006, US-E28-008 bis US-E28-011, US-E15-005, US-E15-006, US-E22-002, US-E23-014, US-E12-001 bis US-E12-015 (Theme-Grundgerüst).

## 5 Abhängigkeitsgraph

```mermaid
flowchart LR
  boost["theme_boost (Kern)"]
  theme["theme_ltq"]
  console["local_ltqconsole"]
  presets["tool_ltqpresets"]
  builder["local_ltqbuilder"]
  audit["local_ltqaudit"]
  content["local_ltqcontent"]
  comp["local_ltqcompliance"]
  pdfua["local_ltqpdfua"]
  team["local_ltqteamview"]
  xapi["local_ltqxapi"]
  logx["logstore_xapi (B)"]
  sso["local_ltqsso"]
  saml["auth_saml2 (B)"]
  factor["factor_ltqrecovery"]
  mfa["tool_mfa (Kern)"]
  tiny["tiny_ltqa11yhint"]
  edt["editor_tiny (Kern)"]
  rest["übrige Fach-Plugins"]
  aicore["local_ltqaicore (KI)"]
  aipl["aiplacement_ltqai* (KI)"]
  coreai["core_ai (Kern)"]

  theme --> boost
  presets --> console
  builder --> console
  audit --> console
  content --> console
  comp --> console
  pdfua --> console
  team --> console
  xapi --> console
  xapi --> logx
  sso --> console
  factor --> console
  factor --> mfa
  tiny --> console
  tiny --> edt
  rest --> console
  aicore --> console
  aicore --> coreai
  aipl --> aicore

  builder -.-> theme
  theme -.-> console
  comp -.-> pdfua
  comp -.-> team
  sso -.-> saml
  aicore -.-> audit
  aicore -.-> content
```

Durchgezogen: harte Abhängigkeit (`$plugin->dependencies`). Gestrichelt: weiche Kopplung über Hooks oder Feature Detection.

Regeln **[E]**:
1. Kein Pfeil zeigt auf das KI-Paket. Keine Komponente außer dem KI-Paket zeigt auf `core_ai`.
2. Kein Pfeil zeigt von `local_ltqconsole` weg (außer zum Kern).
3. Harte Abhängigkeiten zwischen Fach-Plugins sind verboten; Ausnahmen sind Unterplugins (`factor`, `tiny`, `aiplacement`) und die Bindung an genau ein Drittplugin, das die Funktion trägt (`local_ltqxapi`). Jede Ausnahme steht in dieser Liste.
4. Weiche Kopplung bedeutet: Das Plugin funktioniert ohne Gegenstück vollständig, und es entsteht ohne Gegenstück kein leeres UI-Element (ADR-0004).

## 6 Erweiterungspunkte des Kerns

### 6.1 Hooks API: Mechanik

| Befund | Beleg | Folge für die Suite |
|---|---|---|
| Callbacks werden in `db/hooks.php` als Array `$callbacks` mit `hook`, `callback`, `priority` registriert. | [F] github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php (`add_component_callbacks()`) | Standardweg für alle Erweiterungen |
| Der Hook-Name wird als Zeichenkette gespeichert, ohne Prüfung, ob die Klasse existiert. | [F] ebenda | Weiche Kopplung an optionale Plugins ohne Abhängigkeit möglich (ADR-0004, ADR-0011) |
| `dispatch()` ruft jeden Callback ohne `try`/`catch` und ohne Prüfung des Plugin-Status auf. | [F] ebenda, `dispatch()` | Jeder Suite-Callback prüft den Flag-Dienst und fängt eigene Fehler ab; eigene Hooks sammeln Beiträge und rendern sie einzeln gekapselt (Abschnitt 6.6) |
| `$CFG->hooks_callback_overrides` kann Callbacks per `config.php` deaktivieren oder umpriorisieren. | [F] ebenda (`init_standard_callbacks()`) | Notabschaltung im Betrieb ohne Deployment |
| `get_callbacks_for_hook()` liefert alle Registrierungen eines Hooks. | [F] Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/manager.php | Grundlage der Erweiterungsübersicht (US-E28-010) |
| Der Hook-Cache liegt ab 5.2 im lokalen Cache statt in MUC. | [F] UPGRADING.md, Zweig MOODLE_503_STABLE, Abschnitt 5.2 | Nach Deployment Caches leeren (Teil des Rollouts) |
| Die 48 Hook-Klassen außerhalb von `core\hook` sind in 5.0 und 5.3 identisch, main ergänzt eine. | [F] Vergleich der Verzeichnisse `*/classes/hook/` in beiden Zweigen | Alle unten genutzten Hooks stehen ab 5.0 zur Verfügung, sofern nicht anders markiert |

### 6.2 Genutzte Kern-Hooks

Alle Klassen existieren in den Zweigen MOODLE_500_STABLE bis MOODLE_503_STABLE und main [F], sofern die Spalte „ab“ nichts anderes sagt. Pfade für 5.3.

| Hook-Klasse | Pfad (Zweig MOODLE_503_STABLE) | ab | Nutzung |
|---|---|---|---|
| `core\hook\output\before_standard_head_html_generation` | public/lib/classes/hook/output/ | 5.0 | `theme_ltq`: Preload lokaler Fonts; `local_ltqbuilder`: strukturierte Daten der Landingpages |
| `core\hook\output\before_standard_top_of_body_html_generation` | ebenda | 5.0 | `local_ltqplatform`: Limit-Warnstufen für Admins (US-E22-002) |
| `core\hook\output\before_footer_html_generation` | ebenda | 5.0 | `local_ltqexam`: Speicherstatus-Live-Region im Prüfungsmodus; `local_ltqa11y`: sichtbarer Link zu Erklärung und Meldeformular am Ende des Inhalts (US-E18-005 AK3, US-E18-006; Nachtrag Inkrement 13: statt `before_standard_footer_html_generation`, weil Boost und `theme_ltq` den Standard-Fußbereich nur als Popover zeigen) |
| `core\hook\output\before_standard_footer_html_generation` | ebenda | 5.0 | derzeit nicht genutzt (bis Inkrement 13 `local_ltqa11y`) |
| `core\hook\output\after_standard_main_region_html_generation` | ebenda | 5.0 | `theme_ltq`: Auslöser für den Theme-Slot „nach Hauptbereich“ |
| `core\hook\output\before_html_attributes` | ebenda | 5.0 | `theme_ltq`: `data-bs-theme` auf 5.0 bis 5.2 (ADR-0012) |
| `core\hook\output\before_http_headers` | ebenda | 5.0 | `local_ltqexam`: `Cache-Control: no-store` für Prüfungsseiten |
| `core\hook\navigation\primary_extend` | public/lib/classes/hook/navigation/ | 5.0 | `local_ltqbuilder`: Landingpages; `local_ltqcatalog` (R2) |
| `core\hook\navigation\secondary_extend` | ebenda | 5.0 | `report_ltqprogress`, `local_ltqpaths`: Kurs-Sekundärnavigation |
| `core_user\hook\extend_user_menu` | public/user/classes/hook/ | 5.0 | `local_ltqfeedback`: „Mein Feedback“; `local_ltqteamview`: Transparenzseite (US-E10-013) |
| `core_user\hook\extend_default_homepage` | ebenda | 5.0 | `local_ltqbuilder`: gestaltete Startseite als Standard-Startseite wählbar |
| `core_user\hook\before_user_deleted` | ebenda | 5.0 | alle Plugins mit Nutzerdaten: eigene Tabellen bereinigen |
| `core_course\hook\after_form_definition`, `after_form_definition_after_data`, `after_form_validation`, `after_form_submission` | public/course/classes/hook/ | 5.0 | `local_ltqconsole`: Kursabweichungen der Flags im Kursformular (US-E14-006); `local_ltqcontent`: Kurs-Metadaten |
| `core_course\hook\after_course_created` | ebenda | 5.0 | `local_ltqtemplates`: Vorlage anwenden; `local_ltqconsole`: Flag-Cache |
| `core_course\hook\before_course_deleted` | ebenda | 5.0 | `local_ltqconsole`, `local_ltqcontent`: Kursbezogene Einträge löschen |
| `core_completion\hook\after_cm_completion_updated` | public/completion/classes/hook/ | 5.0 | `block_ltqnext`: Cache invalidieren; `local_ltqcompliance`: Status aktualisieren |
| `core_enrol\hook\after_user_enrolled`, `before_user_enrolment_removed` | public/enrol/classes/hook/ | 5.0 | `local_ltqcompliance`: Zuweisung und Fristen |
| `core\hook\access\after_role_assigned`, `after_role_unassigned` | public/lib/classes/hook/access/ | 5.0 | `local_ltqteamview`: Zuordnung über Kern-Rollen im Nutzerkontext |
| `core\hook\di_configuration` | public/lib/classes/hook/ | 5.0 | `local_ltqconsole`: Flag-Dienst und Registrierung im DI-Container (testbar) |
| `mod_quiz\hook\attempt_state_changed` | public/mod/quiz/classes/hook/ | 5.0 | `local_ltqexam`: Sitzungsschutz an Versuchsstatus koppeln |
| `core_ai\hook\before_provider_disabled`, `before_provider_deleted` | public/ai/classes/hook/ | 5.0 | nur `local_ltqaicore` |
| `core\hook\email\before_email_to_user` | public/lib/classes/hook/email/ | 5.3 | `local_ltqterms`: E-Mail-Branding; Fallback auf 5.0 bis 5.2: Template-Override `core/email_html` in `theme_ltq` (US-E15-005) |
| `core\hook\admin_setting_notification` | Zweig main, Pfad public/lib/classes/hook/ | 6.0 | `local_ltqconsole`: Hinweis „durch Paket gesperrt“ an Kern-Einstellungen; vorher nur in der Konsole |
| `core\hook\output\before_help_icon_rendered` | Zweig main, Pfad public/lib/classes/hook/output/ | 6.0 | `local_ltqconsole`: kontextuelle Hilfe (US-E14-015); vorher eigene Hilfe-Komponente |

**[E] Bewusst nicht genutzt:** `core\hook\after_config` (läuft bei jedem Aufruf, auch CLI; zu teuer für Flag-Logik), `core\hook\output\before_requirejs_config` und `before_import_map_config` (nur 5.3, die Suite liefert keine eigenen Modul-Mappings).

### 6.3 Output API, Renderer und Templates

| Mechanismus | Beleg | Nutzung |
|---|---|---|
| Theme-Vererbung `$THEME->parents`, SCSS-Callbacks `prescsscallback`, `extrascsscallback`, `$THEME->scss` | [F] Zweig MOODLE_503_STABLE, Pfad public/theme/boost/config.php | `theme_ltq` erbt von `boost`, Tokens fließen über die Callbacks ein (ADR-0012) |
| Renderer-Overrides über `theme_overridden_renderer_factory` | [F] ebenda (`$THEME->rendererfactory`) und public/lib/classes/output/renderer_factory/theme_overridden_renderer_factory.php | `theme_ltq` überschreibt Renderer nur, wo Templates nicht reichen; Liste der Overrides wird je Version getestet |
| Mustache-Template-Overrides `theme/<theme>/templates/<komponente>/` | [F] public/lib/classes/output/mustache_template_finder.php | Bevorzugter Weg für Theme-Anteile der Phase 2; jeder Override hat einen Upstream-Vermerk |
| `renderable`, `templatable`, `named_templatable`, `plugin_renderer_base` | [F] Zweig MOODLE_500_STABLE, Pfad lib/classes/output/ | Alle Suite-Oberflächen sind Renderables mit Templates, damit `theme_ltq` sie gestalten kann |
| `core\output\react_component_renderable`, `html_writer::react_component()` | [F] Zweig MOODLE_503_STABLE, Pfad public/lib/classes/output/react_component_renderable.php; UPGRADING.md 5.3 | Nicht im MVP; ab R2 nur mit Mustache-Fallback (ADR-0012) |
| Design-Tokens `--mds-*`, Bootstrap-Variablen `--bs-*` | [F] public/theme/boost/scss/design-system.scss; UPGRADING.md 5.3 | `theme_ltq` bildet seine Tokens darauf ab |
| E-Mail-Templates `core/email_html`, `core/email_text`, `core/email_subject` | [F] Zweig MOODLE_500_STABLE, Pfad lib/templates/ | Branding-Fallback vor 5.3 |

### 6.4 lib.php-Callbacks, die weiter nötig sind

Für diese Erweiterungen gibt es in 5.0 bis 5.3 keinen Hook. Sie werden nur genutzt, wo nötig, und in der Kompatibilitätsschicht beobachtet: Ein Callback entfällt, sobald `get_hooks_deprecating_plugin_callback()` des Hook-Managers einen Ersatz meldet.

| Callback | Beleg | Nutzung |
|---|---|---|
| `extend_navigation_course`, `extend_settings_navigation`, `extend_navigation_category_settings` | [F] Zweig MOODLE_503_STABLE, Pfad public/lib/classes/navigation/settings_navigation.php | Kursmenüs von `report_ltqprogress`, `local_ltqassessment`, `local_ltqpaths`; Kategorieeinstellungen der Flags |
| `coursemodule_standard_elements`, `coursemodule_validation`, `coursemodule_edit_post_actions` | [F] public/course/moodleform_mod.php, public/course/modlib.php | `local_ltqplatform`: Prüfungsanmeldung im Testformular (US-E23-014); `local_ltqcontent`: Herkunftsfeld an Aktivitäten |
| `status_checks`, `security_checks`, `performance_checks` | [F] public/lib/classes/check/manager.php | Integrationsstatus der Konsole (US-E17-012), Sicherheitsprüfungen der Suite |
| `pluginfile`, `get_fontawesome_icon_map` | [F] Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main, Pfade lib/filelib.php und lib/classes/output/icon_system_fontawesome.php (ab 5.1 mit Präfix public/); kein Hook-Ersatz (A-5.04) | Dateiauslieferung, Icons |

### 6.5 Weitere Kern-APIs

| API | Beleg | Pflicht für jede Komponente |
|---|---|---|
| Events (`core\event\base`, Beobachter in `db/events.php`) | [F] Zweig MOODLE_500_STABLE, Pfad lib/classes/event/base.php | Jede schreibende Aktion löst ein Ereignis aus; Katalog und Vertragstest (US-E28-002) |
| Tasks (`core\task\scheduled_task`, `adhoc_task`, `db/tasks.php`) | [F] lib/classes/task/ | `execute()` prüft zuerst den Flag-Dienst, weil `local`-Plugins nicht abschaltbar sind und ihre Tasks immer laufen (`task_base::is_component_enabled()`, public/lib/classes/task/task_base.php) |
| MUC (`core_cache\cache::make()`, `db/caches.php`) | [F] Zweig MOODLE_500_STABLE, Pfad cache/classes/cache.php | Flag-Auflösung, Builder-Seiten, `block_ltqnext`; Redis bzw. Valkey als Anwendungs-Store |
| Privacy API (`core_privacy\local\metadata\provider`, `request\plugin\provider`, `core_userlist_provider`) | [F] privacy/classes/local/ | In jedem Plugin, auch ohne Personenbezug (`null_provider`); unabhängig vom Flag aktiv |
| Report Builder (`core_reportbuilder\datasource`, `system_report`, `local\report\base::is_available()`) | [F] Zweig MOODLE_503_STABLE, Pfade public/reportbuilder/classes/datasource.php, local/report/base.php; Erkennung über `core_component::get_component_classes_in_namespace(null, 'reportbuilder\datasource')` in manager.php | Datenquellen von `local_ltqcompliance`, `local_ltqaudit`, `local_ltqreports`; `is_available()` koppelt an den Flag-Dienst |
| Check API (`core\check\check`) | [F] lib/classes/check/check.php | Integrationsstatus, Clean-Core-Prüfung im Betrieb |
| Web Services (`db/services.php`, `core_external`) | [F] Löschung über `\core_external\util::delete_service_descriptions()` bei Deinstallation (public/lib/adminlib.php) | Lesende Inhalts-API (`local_ltqcontent`), Konsole für SaaS |
| Admin-Einstellungen, erzwungene Einstellungen `$CFG->forced_plugin_settings` | [F] config-dist.php | Paketsperren, Sperre von Kern-KI und Prognosemodellen |
| Konfigurationsprotokoll `add_to_config_log()` | [F] public/lib/datalib.php | Preset-Importe und Flag-Änderungen (US-E14-011) |
| AI Subsystem (`core_ai\manager`, Plugintypen `aiprovider`, `aiplacement`) | [F] public/ai/classes/manager.php | Nur KI-Paket |

### 6.6 Eigene neutrale Erweiterungspunkte der Suite

Der vollständige Katalog EP-01 bis EP-16 mit Payload und Stabilitätsstufe steht in [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md), Abschnitt 3.2 (ADR-0016). Die Werteliste „Herkunft des Inhalts“ ist fest (dort Abschnitt 3.4); optionale Pakete setzen nur Werte und den Text „Verfahren“, sie erweitern die Liste nicht.

Die Suite definiert eigene Hook-Klassen (Hooks API ist für Plugin-Hooks offen). Fremde Plugins, auch das KI-Paket, registrieren sich dort per `db/hooks.php`, ohne dass die Suite sie kennt (ADR-0004).

| Hook-Klasse | Anbieter | Zweck | Stories |
|---|---|---|---|
| `\local_ltqconsole\hook\feature_registration` (EP-13) | `local_ltqconsole` | Feature-Schlüssel anmelden (ADR-0013) | US-E14-004 |
| `\local_ltqconsole\hook\settings_registration` | `local_ltqconsole` | Einstellungen für Suche und progressive Disclosure anmelden | US-E14-002, US-E14-003 |
| `\local_ltqaudit\hook\report_sources` (EP-11) | `local_ltqaudit` | Berichtsquellen mit Pflicht-Capability anmelden | US-E28-008, US-E25-007 |
| `\local_ltqaudit\hook\retention_categories` (EP-12) | `local_ltqaudit` | Aufbewahrungskategorien mit Frist und Löschfunktion anmelden | US-E28-008, US-E25-008 |
| `\theme_ltq\hook\region_extend` (EP-01) | `theme_ltq` | Ausgaberegionen im Theme, z. B. `course_after_sections`, `activity_after_main`, `dashboard_top` | US-E28-001 |
| `\theme_ltq\hook\slot_content` (EP-02) | `theme_ltq` | Layout-Slots (frontpage, login, ab R2 dashboard und coursehome), die die Kernausgabe ersetzen | US-E28-001, US-E13-004 |
| `\local_ltqbuilder\hook\block_types` (EP-03) | `local_ltqbuilder` | Blocktypen für die Blockbibliothek | US-E28-009 |

Muster für alle Slots **[E]**: Der Hook sammelt nur Beiträge (Renderable oder Callable mit Komponentenname). Der Anbieter rendert jeden Beitrag einzeln in `try`/`catch`, protokolliert Fehler mit Komponentennamen und lässt fehlerhafte Beiträge weg (US-E28-001 AK3, US-E28-008 AK5). Ohne Beiträge entsteht kein Element und kein Abstand (US-E28-001 AK2). Editor-Aktionen laufen über den TinyMCE-Plugin-Mechanismus des Kerns, nicht über eigene Hooks.

### 6.7 Verboten

- Änderungen an Kerndateien, Kopien von Kernklassen, Monkey-Patching über `$CFG->alternative_component_cache` oder Autoloader-Tricks.
- Versionsvergleiche außerhalb der Kompatibilitätsschicht (ADR-0012).
- Bootstrap-4-Kompatibilitätsklassen, direkte Imports aus `theme_boost/bootstrap/*`, relative SCSS-Pfade in den Kern.
- Inline-JavaScript (R-SEC-02), externe CDNs, Fonts, Tracker (R-DS-02).
- Direkte Modellaufrufe am AI Subsystem vorbei (R-KI-04).

## 7 Steuerkonsole `local_ltqconsole`

### 7.1 Aufgaben

| Bereich | Inhalt | Stories |
|---|---|---|
| Module | Liste aller Suite-Plugins, Drittplugins und Kernfunktionen mit Status, Kurzbeschreibung, Abhängigkeiten, Paketstatus; Schalten mit höchstens 2 Klicks | US-E14-004 |
| Flags je Ebene | Instanz, Kategorie, Kurs; Übersicht aller Abweichungen | US-E14-006 |
| Deaktivieren ohne Datenverlust | Dialog mit Anzahl betroffener Datensätze | US-E14-005, US-E22-004 |
| Freigaben | Personenbezogene Auswertungen erst nach dokumentierter Freigabe | US-E19-015 |
| Paketsperren | Anzeige „im Paket nicht enthalten“, nicht schaltbar | US-E22-001 |
| Presets | Einstieg in `tool_ltqpresets` (Import, Export, Vergleich) | US-E14-007, US-E14-012 |
| Einstellungen | Suche, progressive Disclosure, Standardwerte | US-E14-002, US-E14-003, US-E14-013 |
| Hilfe | Kontextuelle Hilfe in Konsole, Builder, Editor | US-E14-015 |
| Setup-Assistent | Ersteinrichtung, Übergabe aus dem Bestellprozess | US-E14-001, US-E21-006 |
| Erweiterungsübersicht | Je Erweiterungspunkt registrierte Plugins mit Version und Status | US-E28-010 |
| Integrationsstatus | Check-API-Klassen (BigBlueButton, LRS, SSO) | US-E17-008, US-E17-012 |
| Deinstallation | Assistent mit Export, Datensatzzahl, Blockade bei Abhängigkeiten; Ausführung durch den Kern | US-E14-009 |
| Kern-KI-Sperre | Anzeige und Prüfung der Sperre nach ADR-0006 | US-E19-014 |

### 7.2 Datenmodell

```mermaid
erDiagram
  local_ltqconsole_flag {
    int id
    char feature
    int contextid
    int state
    char reason
    int usermodified
    int timemodified
  }
  local_ltqconsole_approval {
    int id
    char feature
    int contextid
    char legalbasis
    char responsible
    char documentref
    int approvedat
    int usermodified
  }
  local_ltqconsole_flag }o--|| context : "contextid"
  local_ltqconsole_approval }o--|| context : "contextid"
```

`context` ist die Kerntabelle. Flags verweisen nur auf System-, Kategorie- und Kurskontexte. Deklarationen (Standardwert, Ebenen, Abhängigkeiten) stehen nicht in der Datenbank, sie kommen bei jedem Cache-Aufbau aus dem Hook `feature_registration`. Dadurch hinterlässt ein deinstalliertes Plugin keine Deklaration.

### 7.3 Flag-Auflösung

```mermaid
sequenceDiagram
  participant P as Fach-Plugin
  participant F as features (local_ltqconsole)
  participant R as Request-Cache
  participant A as MUC-Anwendungscache
  participant D as Datenbank
  P->>F: enabled("local_ltqreports:aggregation", Kurskontext)
  F->>R: Ergebnis für Schlüssel und Kontext?
  alt Treffer
    R-->>F: an oder aus
  else kein Treffer
    F->>A: Ausnahmen des Schlüssels
    alt nicht im Cache
      A->>D: SELECT contextid, state WHERE feature = ?
      D-->>A: Ausnahmen
    end
    A-->>F: Ausnahmen je contextid
    F->>F: Kontextpfad von unten nach oben, dann Instanz, dann Standard
    F->>F: Paketsperre und Abhängigkeiten prüfen
    F->>R: Ergebnis merken
  end
  F-->>P: true oder false
```

Ein Schlüssel hat in der Praxis wenige Ausnahmen; die Auflösung ist eine Schleife über die Kontext-IDs des Pfades (`context::get_parent_context_ids()`, [F] public/lib/classes/context.php). Beim Schreiben eines Flags wird nur der Cacheeintrag dieses Schlüssels invalidiert.

### 7.4 Rechte

| Capability | Kontext | Standardrolle |
|---|---|---|
| `local/ltqconsole:view` | System | Manager |
| `local/ltqconsole:manageflags` | System, Kategorie, Kurs | Manager; auf Kurs zusätzlich Kursverwaltung nur, wenn der Schlüssel Kursebene erlaubt |
| `local/ltqconsole:approve` | System | keine (wird ausdrücklich vergeben, ADR-0007) |
| `tool/ltqpresets:import`, `tool/ltqpresets:export` | System | Manager |

Jede schreibende Aktion prüft Capability und `sesskey`, Web-Service-Funktionen zusätzlich den Kontext (US-E14-004 AK4).

### 7.5 Schnittstellen

- **SaaS:** Provisionierung schreibt `packagefeatures` als erzwungene Einstellung und wendet das Paket-Preset per CLI an (ADR-0013). Paketwechsel sind Preset-Anwendungen.
- **KI-Paket:** registriert seine Schlüssel über `feature_registration` und erscheint in der Konsole nur, wenn installiert. Ohne KI-Paket gibt es keinen KI-Eintrag und keinen Hinweis „nicht installiert“ (ADR-0004).
- **Learnteq-Vorhaben:** optionale Konnektoren melden sich wie jedes andere Plugin an (US-E17-014).

## 8 Deinstallationskonzept

### 8.1 Ziel

Nach Deinstallation aller Komponenten liegt ein Standard-Moodle vor: keine Tabelle, kein Konfigurationseintrag, keine Datei, kein Task, keine Capability, kein Ereigniseintrag in Beobachterlisten, keine Nutzerpräferenz und kein Cache-Eintrag mit einem `ltq`-Komponentennamen (US-E14-009, US-E29-010, R-CC-03). Inhalte, die Kunden mit Kernfunktionen angelegt haben (Kurse, Kompetenzrahmen, Kurs-Custom-Fields, Kern-Einstellungen aus Presets), gehören dem Kunden und bleiben.

### 8.2 Was der Kern übernimmt

`uninstall_plugin()` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/adminlib.php) erledigt [F]:
- Unterplugins zuerst deinstallieren
- Tag-Bereiche entfernen
- `db/uninstall.php` des Plugins aufrufen (`xmldb_<plugin>_uninstall()`)
- Web-Service-Beschreibungen, Kalenderereignisse, geplante Tasks, Inbound-Message-Handler, Logs und `log_display` löschen
- `unset_all_config_for_plugin()`, xAPI-States, Message-Provider
- Plugin-Tabellen laut `db/install.xml` löschen
- `capabilities_cleanup()`
- alle Dateien der Komponente im File-Pool löschen
- alle Caches leeren

Nicht enthalten ist das Löschen von Nutzerpräferenzen [F, kein Aufruf in `uninstall_plugin()`].

### 8.3 Was jede Komponente selbst tut

| Pflicht | Umsetzung |
|---|---|
| Nutzerpräferenzen `<komponente>_*` löschen | `db/uninstall.php` |
| Flag-Einträge und Freigaben der Komponente löschen | Aufruf `\local_ltqconsole\api\lifecycle::purge('<komponente>')` in `db/uninstall.php`; zusätzlich nächtlicher Konsistenz-Task der Konsole für Komponenten, die nicht mehr existieren |
| Eigene Sprachanpassungen entfernen | nur `local_ltqterms`: entfernt die von ihm angelegten Anpassungen, listet vorher die betroffenen Zeichenketten |
| Kern-Einstellungen, die das Plugin beim Installieren gesetzt hat | nur auf Wunsch zurücksetzen; der Deinstallationsassistent listet sie (Kern-Einstellungen sind Kundenentscheidung) |
| Builder-Inhalte | `local_ltqbuilder` bietet vorher den Export an (US-E14-009 AK2); Startseite fällt auf die Kern-Startseite zurück |
| Herkunftsfeld | Werte bleiben nach Deinstallation des KI-Pakets erhalten (ADR-0005); erst die Deinstallation von `local_ltqcontent` entfernt sie |

### 8.4 Reihenfolge

```mermaid
flowchart TD
  a["1. KI-Paket: aiplacement_ltqai*, tiny_ltqaiassist, aiprovider_ltqaigateway, dann local_ltqaicore"] --> b["2. Unterplugins: factor_ltqrecovery, tiny_ltqa11yhint"]
  b --> c["3. Fach-Plugins und tool_ltqpresets (beliebige Reihenfolge)"]
  c --> d["4. local_ltqconsole (Kern blockiert, solange Abhängige installiert sind)"]
  d --> e["5. Theme: Standard-Theme auf boost setzen, dann theme_ltq deinstallieren"]
  e --> f["6. Gebündelte Drittplugins nach Kundenwunsch"]
```

**[F]** Der Kern blockiert die Deinstallation, solange ein anderes Plugin abhängt (`core_plugin_manager::can_uninstall_plugin()` und `other_plugins_that_require()`, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/plugin_manager.php); US-E14-009 AK3 ist damit Kernverhalten. Das aktive Standard-Theme lässt sich nicht deinstallieren (`plugininfo\theme::is_uninstall_allowed()`, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/plugininfo/theme.php).

### 8.5 Nachweis

- **CI je Komponente (US-E29-010):** Schema-Abzug und Zählung (Tabellen, `config_plugins`, `capabilities`, `task_scheduled`, `message_providers`, `user_preferences`, `files`) vor Installation, nach Installation mit generierten Testdaten, nach Deinstallation. Erwartet: Zustand nach Deinstallation gleich Zustand vor Installation. Danach Neuinstallation ohne Fehler.
- **CI Gesamtsuite:** Installation aller Komponenten, Deinstallation in der Reihenfolge aus 8.4, Vergleich mit einem frischen Standard-Moodle derselben Version.
- **KI-Paket (R-KI-05):** Deinstallation hinterlässt keinen KI-Eintrag in Konsole, Audit-Zentrale und Builder; Kern-KI ist danach wieder gesperrt.

## 9 Versionsstrategie im Überblick

Verbindlich ist [ADR-0012](../adr/0012-versionsstrategie.md). Liste der Weichen der Kompatibilitätsschicht:

| Thema | Erkennung | 5.0 | 5.1 | 5.2 | 5.3 | 6.0dev | Verhalten |
|---|---|---|---|---|---|---|---|
| public-Verzeichnis | `property_exists($CFG, 'root')` | nein | ja | ja | ja | ja | Pfade nur über Kern-APIs; Container-Web-Root `public/` ab 5.1 |
| Farbmodus im Kern | `class_exists('\theme_boost\colour_mode')` | nein | nein | nein | ja | ja | ab 5.3 Kern-Umschalter, sonst eigener |
| E-Mail-Hook | `class_exists('\core\hook\email\before_email_to_user')` | nein | nein | nein | ja | ja | sonst Template-Override |
| React-Renderable | `interface_exists('\core\output\react_component_renderable')` | nein | nein | nein | ja | ja | Suite nutzt es im MVP nicht |
| Design-System-Tokens | CSS-Fallback-Kette `var(--mds-x, var(--bs-y))` | nein | nein | nur SCSS | SCSS und CSS-Variablen `--mds-*` | wie 5.3 | Theme-Tokens setzen beide |
| Bootstrap | keine Erkennung nötig | 5.3.3 | 5.3.3 | 5.3.3 | 5.3.8 (`^5.3.8`) | 5.3.8 (`^5.3.8`) | nur Bootstrap-5-API |
| Hook-Ersatz für Callbacks | `get_hooks_deprecating_plugin_callback()` | ja | ja | ja | ja | ja | `is_deprecated_plugin_callback()` nicht verwenden (ab 5.1 endgültig veraltet und Aufruf wirft eine Ausnahme, ab 5.2 entfernt) |
| Admin-Hinweis-Hook | `class_exists('\core\hook\admin_setting_notification')` | nein | nein | nein | nein | ja | sonst Hinweis nur in der Konsole |

Bootstrap [F]: 5.3.3 in 5.0 bis 5.2 (github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_502_STABLE, Pfad theme/boost/thirdpartylibs.xml bzw. public/theme/boost/thirdpartylibs.xml, Eintrag scss/bootstrap), 5.3.8 in 5.3 und main (Pfad lib/thirdpartylibs.xml, Eintrag bundles/bootstrap).

## 10 Querschnitt in der Architektur

- **Sicherheit (R-SEC-01, R-SEC-02):** Capability und `sesskey` an jedem Einstiegspunkt; Ausgaben über Templates; kein Inline-JavaScript; Web Services mit Feldfilter (US-E28-004).
- **Datenschutz (R-DS-01):** Privacy Provider in jeder Komponente, unabhängig vom Flag; personenbezogene Auswertungen über Freigaben der Konsole; Ereignis-Katalog markiert Datenschutzrelevanz (US-E28-002 AK2).
- **Barrierefreiheit (R-A11Y-01):** Alle Oberflächen als Renderables mit Templates, damit Theme-Korrekturen überall greifen; axe-Schritte je Plugin in CI (US-E18-010).
- **Performance (R-PERF-01):** Flag-Auflösung unter 2 ms; Hook-Callbacks ohne Datenbankzugriff, wenn das Flag aus ist; keine zusätzlichen JavaScript-Bündel außerhalb der Seiten, die sie brauchen.

## 11 Aufwände für Bausteine außerhalb des Phase-2-Backlogs

Abgrenzung (Konsolidierung durch die Chefarchitektur): Theme-Grundgerüst, Tokens, Farbmodi, RTL und Theme-CI sind in [Theme und Builder](02-theme-und-builder.md), Abschnitt 9, geschätzt (72 bis 106 PT). Registrierungsrahmen, Ereignis-Katalog, Erweiterungsübersicht und `local_ltqcontent` sind in [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md), Abschnitt 12, geschätzt (59 bis 91 PT). Diese Positionen standen hier zuvor ein zweites Mal und sind entfernt.

| Baustein | Inhalt | Stories | Rel. | PT (Spanne) |
|---|---|---|---|---|
| `local_ltqplatform` | Limit-Warnstufen, Prüfungsanmeldung im Testformular, Schnittstelle zum Kapazitätsplaner | US-E22-002, US-E23-014 | MVP | 15 (10 bis 20) |
| `local_ltqterms` | Terminologie-Oberfläche über `tool_customlang`, E-Mail-Vorlagen mit Hook und Fallback, Preset-Export, saubere Entfernung | US-E15-005, US-E15-006 | MVP | 11 (8 bis 15) |
| Preset-Schema und Migrationen | JSON-Schema 1.0, Sperrliste, Migration älterer Schema-Versionen, Paket-Presets | US-E14-007, US-E22-001 | MVP | 8 (6 bis 12) |
| `ltq-ci` und `ltq-devkit` | Matrix 5.0 bis 5.3 plus main, Deinstallations- und Upgrade-Tests, statische Prüfungen (Versionsvergleiche, Bootstrap 4, KI-Trennung, Namensschema), Composer-Pakete, Komponentenvorlage | US-E29-001, US-E29-003, US-E29-005, US-E29-006, US-E29-007, US-E29-010, US-E12-010 | MVP | 25 (18 bis 35) |
| **Summe MVP** | | | | **59 (42 bis 82)** |
| `local_ltqcatalog` | Lernkatalog | US-E02-013 | R2 | 20 (15 bis 30) |
| `local_ltqonboarding` | Profil und Startcheckliste | US-E01-006, US-E01-007 | R2 | 10 (8 bis 14) |
| `local_ltqquality` | Qualitätscheckliste | US-E05-013 | R2 | 10 (8 bis 15) |
| `local_ltqcoursewizard` | Kurz-Assistent | US-E05-011 | R2 | 8 (6 bis 12) |
| Mobile-Unterstützung der Suite | `db/mobile.php` für Lernendensichten | US-E04-004 | R2 | 20 (15 bis 30) |
| `local_ltqnotes`, `local_ltqrhythm` | Notizen, Lernrhythmus | US-E03-010, US-E08-008 | R3 | 18 (14 bis 26) |

Einordnung: Die Gesamtschätzung über alle Phase-5-Dokumente mit QA, Design, Dokumentation, Sicherheit, Barrierefreiheit und Projektleitung steht in [Aufwand und Releaseplan](08-aufwand-und-releaseplan.md). Sie ersetzt die Zahl aus OP-2.01 (ca. 1.060 PT inkl. QA).

## 12 Annahmen

| ID | Annahme | Prüfung bis |
|---|---|---|
| A-5.01 | bestätigt (2026-11-23): Der Kern definiert keinen Installationsweg für Plugins per Composer (`composer.json` Typ `moodle-core`); composer/installers kennt Moodle-Typen, aber Pfade ohne `public/` und ohne `aiprovider`, `aiplacement`. Pfade für 5.1 bis 5.3 im Projekt anpassen ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 2.1) | Phase 7, CI-Aufbau |
| A-5.02 | bestätigt (2026-11-23) am Code: `block_base::get_content_for_output()` liefert außerhalb des Bearbeitungsmodus nichts, wenn `is_empty()` wahr ist; die Kategorie- und Kursebene der Blöcke stützt sich darauf ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 2.2) | Phase 7, Behat |
| A-5.03 | bestätigt und präzisiert (2026-11-23): Bootstrap 5.3.3 in 5.0 bis 5.2, 5.3.8 in 5.3. In 5.2 liegen Design-Tokens nur als SCSS vor (public/theme/boost/scss/design-system.scss importiert `_index.legacy`), CSS-Variablen `--mds-*` erst ab 5.3 ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 2.3) | erledigt |
| A-5.04 | bestätigt (2026-11-23): `pluginfile` und `get_fontawesome_icon_map` sind in 5.0 bis 5.3 und in main lib.php-Callbacks ohne Hook-Ersatz ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 2.4) | erledigt; erneut mit 6.0 |
| A-5.05 | 6.0 übernimmt die in main sichtbaren Hooks unverändert. | Release 6.0 |
| A-5.06 | bestätigt (2026-11-23) am Code: Die Aktivitätsauswahl filtert über `course_allowed_module()` mit `mod/<modul>:addinstance` im Kurskontext; ein Rollen-Override blendet das Modul aus. Ausnahmen: Module ohne diese Capability, Site-Admins ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 2.6) | Phase 7, Spike 2 PT (nur noch Laufzeitverhalten) |

## 13 Offene Punkte

| ID | Punkt | Verantwortlich |
|---|---|---|
| OP-5.MA-01 | erledigt: [ADR-0015](../adr/0015-builder-architektur.md); offen bleibt der Spike Editor-Basis (OP-5.T02) | Builder-Rolle, Phase 5 |
| OP-5.MA-02 | erledigt: [ADR-0017](../adr/0017-ki-paket-architektur.md) legt den Schnitt fest, Abschnitt 4.4 ist angeglichen; Kern-Action mit Bildeingabe upstream unter OP-5.K08 | KI-Rolle, Phase 5 |
| OP-5.MA-03 | erledigt: geteiltes `moodledata` auf CephFS im MVP, `tool_objectfs` ab R2 für Größe L prüfen ([SaaS und Betrieb](04-saas-und-betrieb.md), Abschnitt 4.3) | DevOps, Phase 5 |
| OP-5.MA-04 | Ende der Pflege von 5.0 und Zeitpunkt der zweiten Wartungslinie (ADR-0012, Punkt 2) | Produktleitung |
| OP-5.MA-05 | Warteliste US-E16-009: Drittplugin oder Eigenentwicklung | Moodle-Architekt, R2-Planung |
| OP-5.MA-06 | Upstream-Vorschläge einreichen: JSON und CLI für `tool_admin_presets`, Zeilen-Nachbearbeitung im Report Builder, Hook vor `core_ai`-Aktionen | Moodle-Architekt |
| OP-5.MA-07 | Annahmen A-5.01 bis A-5.06 prüfen; Desk-Prüfung erledigt (2026-11-23): A-5.01 bis A-5.04 und A-5.06 bestätigt, A-5.05 offen bis 6.0; Laufzeittests zu A-5.02 und A-5.06 offen ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md)) | Moodle-Architekt, Phase 7 |

## 14 Nächster Schritt

Freigabe des Komponentenschnitts mit dem Phasenergebnis 5. Danach legt Phase 7 die Repositories nach Namensregister an, beginnend mit `theme_ltq`, `local_ltqconsole`, `tool_ltqpresets` und den CI-Bausteinen.
