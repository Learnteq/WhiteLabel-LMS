# Phase 5: Architekturübersicht [PRODUKTNAME]

Stand: 2026-11-14 · Verantwortlich: Chefarchitektur und Integration · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument ist der Einstieg in Phase 5. Es fasst Zielbild, Schichten, Komponenten, Laufzeit- und Deployment-Sicht zusammen, verweist auf die Fachdokumente 01 bis 08 und auf alle ADRs 0001 bis 0024 und protokolliert die Konsistenzkorrekturen über alle Phase-5-Dokumente (Abschnitt 9).

## 0 Lesart

- **[F] Fakt:** im Moodle-Kern belegt, zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“ (Abruf 2026-11-14). Pfade ab 5.1 beginnen mit `public/`.
- **[A] Annahme:** nicht belegt, mit Prüfzeitpunkt im jeweiligen Fachdokument.
- **[E] Empfehlung:** Entscheidung oder Vorschlag der Architektur.
- Stories per ID aus [stories.csv](../phase-1/stories.csv), Anforderungen per `R-xx-nn` aus der [Anforderungs-Checkliste](../anforderungen-checkliste.md). Aufwände stehen gesammelt in [08 Aufwand und Releaseplan](08-aufwand-und-releaseplan.md).

## 1 Zielbild auf einer Seite

**Was entsteht.** [PRODUKTNAME] ist ein eigenständiges White-Label-LMS auf unverändertem Moodle 5.0 bis 5.3 LTS, vorbereitet auf 6.0. Der Mehrwert entsteht in vier Schichten über dem Kern: Theme mit Design-System und Builder, kuratierte Plugin-Suite mit Steuerkonsole, optionales KI-Paket und SaaS-Schicht für Bestellung, Betrieb und Abrechnung. Alles ist Open Source (GPL-3.0-or-later für Theme und Plugins, ADR-0021) und läuft in Rechenzentren in Deutschland (ADR-0019, vorgeschlagen).

**Leitentscheidungen.**

| Nr. | Entscheidung | ADR |
|---|---|---|
| 1 | Kern unverändert; nur Hooks API, Output API, Events, Report Builder, Privacy API, AI Subsystem und Kern-CLI | R-CC-01, ADR-0011, ADR-0016 |
| 2 | Präfix `ltq` für Theme und Suite, `ltqai` für das KI-Paket; 30 MVP-Komponenten statt 48 Arbeitsnamen | ADR-0011 |
| 3 | Ein Code-Stand für 5.0 bis 5.3 mit Feature Detection in je einer Kompatibilitätsschicht; keine Versionsvergleiche | ADR-0012 |
| 4 | Jede Funktion über einen zentralen Flag-Dienst schaltbar (Instanz, Kategorie, Kurs), Presets als JSON mit CLI | ADR-0013 |
| 5 | Theme `theme_ltq` als Boost-Child mit Tokens `--ltq-*`, Brücke zu `--bs-*` und `--mds-*`, Farbmodi über den Kern ab 5.3 | ADR-0014 |
| 6 | Builder als eigenes Plugin `local_ltqbuilder` mit JSON-Schema, Mustache-Rendering und Eigenbau-Editor | ADR-0015 |
| 7 | 16 neutrale Erweiterungspunkte; ohne Registrierung keine Ausgabe | ADR-0004, ADR-0016 |
| 8 | KI-Paket aus 7 Komponenten, nur über `core_ai`, eigener Provider für Kontingente und Minimierung, standardmäßig nicht installiert | ADR-0003, ADR-0006, ADR-0017 |
| 9 | Eine Instanz je Kunde in eigener Zelle (Datenbank, Valkey, Volume, Namespace) | ADR-0018 |
| 10 | Kubernetes ohne Anbieterbindung, zwei Rechenzentren in Deutschland, nur offene Komponenten | ADR-0019 (vorgeschlagen) |
| 11 | Kontrollebene mit GitOps, eigenem Operator, Golden-Datenbank, Lago als Billing | ADR-0020 (vorgeschlagen) |
| 12 | Repository je Komponente, Lizenzen nach Schicht, DCO, Upstream first | ADR-0021 (vorgeschlagen) |
| 13 | ASVS 5.0 L2, CSP mit dokumentierter Kern-Ausnahme, SBOM, Privacy-Muster P0 bis P5 | ADR-0022 |
| 14 | CI in drei Ringen über 5.0 bis 5.3 und drei Datenbankfamilien, Doppel-Lauf ohne und mit KI-Paket | ADR-0023 |
| 15 | Datenmodell über XMLDB und `\core\persistent`, Web Services ohne Versionsnummer im Namen, JSON-Formate mit SemVer | ADR-0024 |

**Was das Zielbild nicht ist.** Kein Fork und kein Kernpatch; keine Mandanten innerhalb einer Instanz (ADR-0018); kein KI-Code in Theme und Suite (ADR-0004); keine Lizenzschlüssel oder Funktionssperren bei fehlender Verbindung zur SaaS-Schicht (ADR-0024, Entscheidung 9); keine US-Hyperscaler (Vorgabe bis OP-4.05).

**Messbare Ziele** aus der [Zusammenfassung](../00-zusammenfassung.md): SUS mindestens 80, Kernaufgaben in höchstens 3 Klicks, Lighthouse mindestens 95, 0 Kernänderungen, 100 % der Plugins mit Privacy Provider, Feature-Flag und Deinstallationstest, Testsuite grün ohne und mit KI-Paket.

## 2 Schichtendiagramm

```mermaid
flowchart TB
  subgraph L5["Schicht 5: SaaS (außerhalb von Moodle)"]
    portal["Kunden- und Partner-Portal"]
    capi["Kontroll-API (OpenAPI 3.1)"]
    oper["ltq-operator mit Wellen-Controller und Kapazitätsplaner"]
    bill["Billing (Lago) und E-Rechnung"]
    obs["Monitoring, Logs, Backups, Statusseite, Support"]
  end
  subgraph L4["Schicht 4: KI-Paket ltqai (optional, ab R2, standardmäßig nicht installiert)"]
    aicore["local_ltqaicore"]
    aiprov["aiprovider_ltqaigateway"]
    aipl["aiplacement_ltqaiauthor, ltqailearn, ltqaiteach, ltqaiadmin"]
    aitiny["tiny_ltqaiassist"]
  end
  subgraph L3["Schicht 3: Plugin-Suite ltq"]
    console["local_ltqconsole (Basis: Flag-Dienst, Freigaben, Registrierung)"]
    presets["tool_ltqpresets (JSON, CLI)"]
    builder["local_ltqbuilder (Daten des Builders)"]
    fach["26 Fach-Plugins: local_ltq*, block_ltq*, report_ltq*, tool_ltq*, tiny_ltq*, factor_ltq*"]
    bplug["7 gebündelte Drittplugins (B), unverändert"]
  end
  subgraph L2["Schicht 2: Theme"]
    theme["theme_ltq (Boost-Child, Tokens, Layouts, Slots, Ausgaberegionen)"]
  end
  subgraph L1["Schicht 1: Moodle-Kern 5.0 bis 5.3, unverändert"]
    core["Hooks API, Output API, Events, Tasks, MUC, Privacy API, Report Builder, Web Services, core_ai"]
    boost["theme_boost"]
  end
  portal --> capi --> oper
  capi --> bill
  oper -->|"Kern-CLI, tool_ltqpresets, erzwungene Einstellungen"| presets
  obs -->|"Metrik-Endpunkt tool_ltqmetrics"| fach
  aicore -.->|"registriert sich über neutrale Hooks"| console
  aipl -.->|"EP-01, EP-03"| theme
  aicore --> console
  aipl --> aicore
  aiprov --> core
  aitiny --> aicore
  aicore -->|"nur core_ai"| core
  presets --> console
  builder --> console
  fach --> console
  console --> core
  bplug --> core
  builder -.->|"rendert in Slots (EP-02)"| theme
  fach -.->|"Ausgaberegionen (EP-01)"| theme
  theme --> boost --> core
```

Durchgezogen: harte Abhängigkeit oder Aufruf; gestrichelt: Registrierung über Hooks ohne Installationszwang. Kein Pfeil zeigt auf Schicht 4; nur Schicht 4 nutzt `core_ai` ([01](01-gesamtarchitektur.md), Abschnitt 5). Die Registrierung an Hooks optionaler Plugins funktioniert ohne harte Abhängigkeit, weil der Hook-Manager Callbacks als Zeichenkette registriert und die Hook-Klasse nicht auf Existenz prüft [F] (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php, `add_component_callbacks()`).

**Zuordnung des Builders [E]:** Fachlich gehört der Builder zur Gestaltungsschicht 2 (R-PROD-05). Technisch ist er ein Plugin der Suite, damit Seiten, Revisionen und Rechte einen Theme-Wechsel oder die Deinstallation des Themes überstehen (R-CC-03, ADR-0015). Das Theme liefert Slots und Tokens, der Builder liefert Inhalte.

| Schicht | Darf nutzen | Darf nicht | Nachweis |
|---|---|---|---|
| 1 Kern | nichts von uns | geändert werden | Clean-Core-Vergleich je Build und im Betrieb (US-E29-016) |
| 2 Theme | Kern, `theme_boost` | Suite oder KI-Paket voraussetzen; KI-Code | statische Prüfung auf `ltqai` und `core_ai` (ADR-0011) |
| 3 Suite | Kern, `local_ltqconsole`, Drittplugins weich | KI-Paket kennen; Theme voraussetzen | Abhängigkeitsprüfung, Lauf ohne Theme |
| 4 KI-Paket | `core_ai`, neutrale Hooks von Theme und Suite | Suite ändern; Modelle am AI Subsystem vorbei aufrufen | Doppel-Lauf, Egress-Prüfung (ADR-0017, ADR-0023) |
| 5 SaaS | Kern-CLI, `tool_ltqpresets`, Web Services, Metrik-Endpunkt, Kapazitäts-API | direkte Datenbankzugriffe außer Backup und Restore | Architekturvorgabe, Selbsthosting ohne Schicht 5 (R-OS-04) |

## 3 Komponentenübersicht

Namensregister und Abhängigkeiten im Detail: [01 Gesamtarchitektur](01-gesamtarchitektur.md), Abschnitt 4. Stories sind eine Auswahl; vollständige Zuordnung dort und in [stories.csv](../phase-1/stories.csv).

### 3.1 Schichten 1 und 2

| Komponente | Schicht | Release | Stories (Auswahl) |
|---|---|---|---|
| Moodle-Kern 5.0.12, 5.1.9, 5.2.5, 5.3.1; main als 6.0dev | 1 | MVP | US-E29-006, US-E29-007, US-E29-016 |
| 27 konfigurierte Kernfunktionen (A), u. a. Report Builder, Kompetenzen, H5P, BigBlueButton, LTI 1.3, SCORM, `tool_mfa`, `auth_oauth2`, `tool_dataprivacy`, `tool_policy`; eingerichtet über Presets | 1 | MVP | US-E10-001, US-E17-001, US-E17-002, US-E17-003, US-E16-002, US-E16-006, US-E19-014 |
| `theme_ltq` | 2 | MVP (Hochkontrast, DTCG, Kategorie-Unterbranding R2) | US-E12-001, US-E12-003, US-E12-005, US-E12-006, US-E12-009, US-E12-010, US-E12-015, US-E15-001, US-E18-001, US-E28-001; R2: US-E12-002, US-E12-013, US-E15-011 |
| `local_ltqbuilder` | 2 fachlich, technisch Suite | MVP (Dashboard, Kurs-Startseiten, Blockvorlagen R2) | US-E13-001, US-E13-002, US-E13-007, US-E13-008, US-E13-009, US-E13-011, US-E12-007; R2: US-E13-004, US-E13-005, US-E12-008 |

### 3.2 Schicht 3: Plugin-Suite im MVP

| Komponente | Schicht | Release | Stories (Auswahl) |
|---|---|---|---|
| `local_ltqconsole` (Basis) | 3 | MVP | US-E14-001, US-E14-002, US-E14-004, US-E14-005, US-E14-009, US-E19-015, US-E22-001, US-E28-010 |
| `tool_ltqpresets` | 3 | MVP | US-E14-007, US-E14-008, US-E19-007, US-E19-016 |
| `block_ltqnext` | 3 | MVP | US-E02-001, US-E03-001 |
| `block_ltqgrading` | 3 | MVP | US-E02-006 |
| `local_ltqcompliance` | 3 | MVP | US-E11-001, US-E11-002, US-E11-003, US-E11-004, US-E11-005 |
| `local_ltqpdfua` | 3 | MVP | US-E11-007, US-E08-002 |
| `local_ltqcalendar` | 3 | MVP (CalDAV R3) | US-E09-003; R3: US-E09-004 |
| `local_ltqfeedback` | 3 | MVP | US-E06-007, US-E04-011 |
| `local_ltqassessment` | 3 | MVP | US-E06-003, US-E06-005, US-E06-015 |
| `local_ltqexam` | 3 | MVP | US-E06-016 |
| `local_ltqreports` | 3 | MVP | US-E10-001, US-E10-004, US-E10-005, US-E10-006 |
| `local_ltqteamview` | 3 | MVP | US-E10-003, US-E10-013 |
| `report_ltqprogress` | 3 | MVP | US-E10-002 |
| `local_ltqaudit` | 3 | MVP | US-E25-001, US-E25-002, US-E25-003, US-E25-008, US-E28-008, US-E19-010 |
| `local_ltqpaths` | 3 | MVP | US-E07-004 |
| `local_ltqsso` | 3 | MVP | US-E16-001, US-E16-002, US-E16-014 |
| `factor_ltqrecovery` | 3 | MVP | US-E16-006 |
| `local_ltqenrol` | 3 | MVP | US-E16-005 |
| `tool_ltqexport` | 3 | MVP | US-E20-002, US-E20-003 |
| `tool_ltqmetrics` | 3 | MVP | US-E23-001, US-E23-006 |
| `local_ltqtemplates` | 3 | MVP | US-E05-001, US-E05-002 |
| `tiny_ltqa11yhint` | 3 | MVP | US-E05-006, US-E03-008 |
| `tool_ltqapidocs` | 3 | MVP | US-E17-011 |
| `local_ltqxapi` | 3 | MVP | US-E28-007 |
| `local_ltqa11y` | 3 | MVP | US-E18-005, US-E18-006 |
| `local_ltqcontent` (Inhalts-API, Feldprofile, Metadaten, Herkunftsfeld) | 3 | MVP | US-E28-003, US-E28-004, US-E28-005, US-E28-006 |
| `local_ltqterms` | 3 | MVP | US-E15-005, US-E15-006 |
| `local_ltqplatform` (SaaS-Brücke, bei Selbsthosting nicht installiert) | 3 | MVP | US-E22-002, US-E23-014, US-E20-008 |
| Gebündelte Drittplugins (B): `mod_customcert`, `mod_attendance`, `auth_saml2`, `logstore_xapi`, `tiny_cloze`, `filter_multilang2`, `tiny_multilang2` | 3 | MVP | US-E08-002, US-E09-007, US-E16-001, US-E28-007, US-E06-005, US-E15-008 |

Summe MVP: 30 Komponenten aus Theme und Suite (1 Theme, 1 Basis, 28 weitere einschließlich Builder und Presets), dazu 7 Drittplugins und 27 Kernfunktionen. Das Beispiel-Plugin `local_ltqexample` (US-E28-011) ist ein Testwerkzeug und wird nicht ausgeliefert.

### 3.3 Schicht 3 nach dem MVP

| Komponente | Schicht | Release | Stories |
|---|---|---|---|
| `local_ltqquiet`, `local_ltqcompensation`, `local_ltqworktime` | 3 | R2 | US-E09-008, US-E06-014, US-E03-011 |
| `tiny_ltqfeedback` (nur falls Upstream scheitert), `qformat_ltqqti` | 3 | R2 | US-E06-002, US-E06-011, US-E17-006 |
| `local_ltqconnect` mit Unterplugins je Learnteq-Vorhaben | 3 | R2 | US-E17-014 |
| `local_ltqshop` (nur falls Upstream scheitert) | 3 | R2 | US-E16-007, US-E16-008 |
| `local_ltqcatalog`, `local_ltqonboarding`, `local_ltqquality`, `local_ltqcoursewizard` | 3 | R2 | US-E02-013, US-E01-006, US-E01-007, US-E05-013, US-E05-011 |
| Mobile-Unterstützung der Suite (`db/mobile.php`) | 3 | R2 | US-E04-004 |
| Weiterentwicklung `enrol_oneroster`, OB 3.0 in Kern-Badges (Upstream) | 3 | R2 | US-E17-007, US-E08-009 |
| `tool_ltqscim`, `auth_ltqmagiclink` (nur falls Portierung scheitert), `local_ltqnotes`, `local_ltqrhythm` | 3 | R3 | US-E16-010, US-E01-009, US-E03-010, US-E08-008 |

### 3.4 Schicht 4: KI-Paket

| Komponente | Schicht | Release | Stories |
|---|---|---|---|
| `local_ltqaicore` | 4 | R2 (US-E26-012 R3) | US-E26-001, US-E26-002, US-E26-005, US-E26-006, US-E26-007, US-E26-009, US-E26-010, US-E25-007 |
| `aiprovider_ltqaigateway` | 4 | R2 | US-E26-003, US-E26-004, US-E26-006 |
| `aiplacement_ltqaiauthor` | 4 | R2 (US-E27-004, US-E27-014 R3) | US-E27-001, US-E27-002, US-E27-004, US-E27-014 |
| `tiny_ltqaiassist` | 4 | R3 | US-E27-003 (blockiert bis Kern-Action mit Bildeingabe), US-E27-004 |
| `aiplacement_ltqailearn` | 4 | R2 (US-E27-006 R3) | US-E27-005, US-E27-006 |
| `aiplacement_ltqaiteach` | 4 | R3 | US-E27-007, US-E27-008 (nur nach Freigabe, OP-5.K02) |
| `aiplacement_ltqaiadmin` | 4 | R3 | US-E27-015 |

### 3.5 Schicht 5 und Werkzeuge

| Komponente | Schicht | Release | Stories (Auswahl) |
|---|---|---|---|
| Kunden- und Partner-Portal (eine Anwendung mit Rollen) | 5 | MVP, Partnerfunktionen R2 | US-E21-001, US-E21-002, US-E21-005, US-E21-007, US-E19-009, US-E22-003, US-E22-008; R2: US-E24-002 |
| Kontroll-API (zugleich Partner-API ab R2) | 5 | MVP | US-E21-003; R2: US-E24-008 |
| `ltq-operator` mit CRD `LtqInstance`, GitOps mit Argo CD | 5 | MVP | US-E21-003, US-E19-008, US-E20-008 |
| Wellen-Controller | 5 | MVP | US-E23-004, US-E23-005 |
| Kapazitätsplaner und Reservepool | 5 | MVP | US-E23-010, US-E23-014 |
| Images je Moodle-Version, öffentliches Helm-Chart, Golden-Datenbank | 5 | MVP (Selbsthosting-Artefakte öffentlich R2) | US-E29-002, US-E21-003; R2: US-E20-006 |
| Billing-Adapter mit Lago, Zahlungsanbieter in der EU | 5 | MVP | US-E22-005, US-E22-007 |
| E-Rechnungsdienst (XRechnung, ZUGFeRD) | 5 | MVP | US-E22-006 |
| Paketkatalog und Limit-Dienst | 5 | MVP | US-E22-001, US-E22-002, US-E22-004 |
| Monitoring, Logs, Statusseite | 5 | MVP | US-E23-001, US-E23-006, US-E23-007, US-E23-008 |
| Backup und Restore-Test | 5 | MVP | US-E23-002, US-E23-003 |
| Support (Zammad), Identitäten (Keycloak) | 5 | MVP | US-E23-015 |
| Vollexport, Exit-Test, Migrationsanalyse | 5 | MVP | US-E20-001, US-E20-005, US-E20-011 |
| `ltq-ci`, `ltq-devkit`, `ltq-distribution`, `ltq-testdata` | Werkzeug | MVP | US-E29-001, US-E29-003, US-E29-006, US-E29-007, US-E29-010, US-E29-014, US-E18-010, US-E19-001, US-E28-011 |

## 4 Laufzeitsicht

### 4.1 Seitenaufruf mit Flag-Prüfung und neutraler Erweiterung

```mermaid
sequenceDiagram
  participant B as Browser
  participant G as Gateway
  participant W as Moodle-Web (PHP-FPM)
  participant T as theme_ltq
  participant P as Fach-Plugin
  participant F as local_ltqconsole features
  participant C as MUC und Request-Cache (Valkey)
  B->>G: GET Kursseite (TLS, CSP, HSTS)
  G->>W: Anfrage
  W->>T: Layout layout_course über Output API
  T->>T: Hook region_extend auslösen (EP-01)
  T->>P: Beitrag anfordern (Fabrikfunktion)
  P->>F: enabled(Schlüssel, Kurskontext)
  F->>C: Ausnahmen des Schlüssels
  C-->>F: Treffer oder Laden aus local_ltqconsole_flag
  F-->>P: an oder aus (Paketsperre und Abhängigkeiten geprüft)
  alt Flag an und Capability vorhanden
    P-->>T: Renderable
    T->>T: Rendern in try/catch, Fehler protokollieren
  else Flag aus oder keine Registrierung
    T->>T: keine Region, kein Abstand
  end
  W-->>B: HTML ohne Inline-Skripte aus Eigencode
```

Belege und Regeln: Der Hook-Manager ruft Callbacks ohne Ausnahmebehandlung auf [F] (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php, `dispatch()`); deshalb kapselt der Anbieter jeden Beitrag selbst ([03](03-ki-erweiterungspunkte.md), Abschnitt 3.1). Flag-Auflösung unter 2 ms je Seitenaufruf ist Ziel nach ADR-0013 (US-E14-006).

### 4.2 Bestellung bis Setup-Assistent

```mermaid
sequenceDiagram
  participant K as Kunde
  participant PO as Portal
  participant API as Kontroll-API
  participant GIT as Git (Instanzdefinitionen)
  participant ARGO as Argo CD
  participant OP as ltq-operator
  participant I as Instanz (Zelle)
  K->>PO: Paket wählen, Konto, AVV bestätigen (US-E21-001, US-E19-009)
  PO->>API: Bestellung
  API->>GIT: Commit LtqInstance (Paket, Größe, Versionen, Welle, Domain)
  GIT-->>ARGO: Änderung
  ARGO->>OP: Abgleich
  OP->>I: Namespace, Quoten, NetworkPolicy, PostgreSQL, Valkey, Volume, Secrets
  OP->>I: Golden-Datenbank einspielen, Route mit Wildcard-Zertifikat
  OP->>I: Job: tool_ltqpresets cli/apply.php mit Paket-Preset, packagefeatures als erzwungene Einstellung
  I-->>OP: Ergebnis ltq-cli-result
  OP-->>API: Status bereit (Ziel 95. Perzentil unter 10 Minuten)
  API->>K: E-Mail mit Einmal-Link
  K->>I: Setup-Assistent in local_ltqconsole (US-E14-001, US-E21-006)
```

Einzelheiten: [04](04-saas-und-betrieb.md), Abschnitt 5; Schnittstellen S1 bis S6: [07](07-datenmodell-und-schnittstellen.md), Abschnitt 8.

### 4.3 Update-Welle mit Rollback

```mermaid
flowchart LR
  rel["Release mit Image, Golden-Datenbank, SBOM, Signatur"] --> w0["Welle intern"]
  w0 --> w1["Welle 5 %"] --> w2["Welle 25 %"] --> w3["Welle 100 %"]
  subgraph je["je Instanz"]
    chk["Prüfung Sperrfenster (Prüfungsreservierung)"] --> stop["Cron stoppen, Wartungsmodus"]
    stop --> snap["Snapshot Datenbank"]
    snap --> up["admin/cli/upgrade.php --non-interactive"]
    up --> pre["Preset-Migration über tool_ltqpresets"]
    pre --> smoke["Smoke-Tests, Isolationstest"]
    smoke -->|"Fehler"| rb["Rollback: Snapshot und vorheriges Image"]
    smoke -->|"grün"| ok["Wartungsmodus aus, Cron an"]
  end
  w1 -.-> je
```

[F] `upgrade.php` verweigert Code, der älter ist als die Datenbank (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad admin/cli/upgrade.php, Prüfung `downgradedcore`); Rollback heißt deshalb immer Snapshot plus vorheriges Image (ADR-0020, [04](04-saas-und-betrieb.md), Abschnitt 6).

### 4.4 KI-Anfrage (nur mit KI-Paket, ab R2)

```mermaid
sequenceDiagram
  participant U as Person mit Capability
  participant PL as aiplacement_ltqai*
  participant AC as local_ltqaicore
  participant M as core_ai manager
  participant GW as aiprovider_ltqaigateway
  participant LLM as Modell in deutschem Rechenzentrum
  U->>PL: Funktion auslösen (nur sichtbar, wenn Glieder 1 bis 8 erfüllt)
  PL->>AC: Prüfkette, Payload-Minimierung M1 bis M7
  AC->>M: process_action(generate_text)
  M->>GW: is_request_allowed()
  GW-->>M: Kontingent frei
  M->>GW: Anfrage ohne Nutzerkennung
  GW->>LLM: OpenAI-kompatibler Endpunkt
  LLM-->>GW: Antwort
  GW-->>M: Antwort
  M-->>AC: Antwort
  AC->>AC: Audit mit Pseudonym, Herkunftsfeld machine
  AC-->>PL: Entwurf zur Freigabe
```

[F] Vor dem Modellaufruf ruft der Kern nur `provider::is_request_allowed()` auf; einen Hook davor gibt es nicht (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/ai/classes/process_base.php). Details und Prüfkette: [03](03-ki-erweiterungspunkte.md), Abschnitte 2 und 5.

## 5 Deployment-Sicht

Hosting-Annahme bis zur Entscheidung OP-4.05: Kubernetes ohne Anbieterbindung, Rechenzentren in Deutschland, keine US-Hyperscaler, nur offene Komponenten (ADR-0019, vorgeschlagen).

```mermaid
flowchart TB
  user["Nutzende: Browser, Moodle-App"]
  subgraph RZ1["Rechenzentrum 1, Deutschland"]
    subgraph PROD["Produktionscluster (CNCF-konformes Kubernetes)"]
      gw["Envoy Gateway, cert-manager, CSP und Kopfzeilen"]
      subgraph CELL["Zelle je Instanz (Namespace, NetworkPolicy deny all)"]
        web["Web: nginx und PHP-FPM, HPA"]
        cron["Cron und Adhoc-Worker (KEDA)"]
        pg[("PostgreSQL 17, CloudNativePG")]
        vk[("Valkey")]
        md[("moodledata auf CephFS")]
      end
      subgraph SHARED["Plattformdienste ohne Kundendaten in Ruhe"]
        op["ltq-operator, Wellen-Controller, Kapazitätsplaner"]
        argo["Argo CD"]
        obs["Prometheus, Alertmanager, Thanos, Grafana, Fluent Bit, Loki"]
        sec["OpenBao, External Secrets, Kyverno, Harbor mit Trivy"]
        ceph["Ceph mit Rook"]
        mail["Mail-Relay, Egress-Proxy"]
      end
      bbb["BigBlueButton mit Scalelite (VMs, optional)"]
    end
    subgraph CP["Kontrollebene (eigener Cluster oder Knotengruppe)"]
      portal["Portal, Kontroll-API"]
      gitr["Forgejo: Instanzdefinitionen, Quellcode, CI-Runner"]
      lago["Lago, E-Rechnung"]
      kc["Keycloak, Zammad"]
    end
  end
  subgraph RZ2["Rechenzentrum 2, Deutschland, mindestens 5 km entfernt"]
    s3[("S3 mit Object Lock: WAL, Basis-Backups, restic")]
    dr["Wiederanlauf-Kapazität"]
  end
  status["Statusseite bei zweitem Anbieter in DE oder EU"]
  self["Selbsthosting beim Kunden: gleiches Helm-Chart ohne Operator"]
  user --> gw --> web
  web --> pg
  web --> vk
  web --> md
  cron --> pg
  portal --> gitr --> argo --> op --> CELL
  portal --> lago
  pg -->|"WAL, Basis-Backup"| s3
  md -->|"restic"| s3
  obs --> web
  md --- ceph
  status -.-> gw
  gitr -.->|"öffentliches Helm-Chart, Images"| self
```

| Thema | Festlegung | Quelle |
|---|---|---|
| Isolation | eigene Datenbank, eigener Valkey, eigenes Volume, eigene Zugangsdaten je Instanz; Isolationstest in jeder Welle | ADR-0018, US-E19-008 |
| Cluster-Betrieb des Kerns | geteiltes `tempdir`, `cachedir`, `backuptempdir`; knotenlokales `localcachedir` [F] (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad config-dist.php) | [04](04-saas-und-betrieb.md), Abschnitt 4.2 |
| Sitzungen, Cache, Locks | `\core\session\redis`, `cachestore_redis`, `postgres_lock_factory` [F] (ebenda, Pfade config-dist.php, public/lib/classes/lock/); Valkey-Kompatibilität [A] (A-5.S02) | ADR-0019 |
| Web-Root | `public/` ab 5.1, Image je Moodle-Version [F] (Zweig MOODLE_501_STABLE, Pfad composer.json, `"haspublicdir": true`) | ADR-0012 |
| Backups | PITR für PostgreSQL, restic für moodledata, Object Lock 35 Tage in RZ 2, wöchentlicher Restore-Test | ADR-0019, US-E23-002, US-E23-003 |
| Prüfungskapazität | reaktive Skalierung plus Reservierung über Reservepool | ADR-0009, US-E23-010, US-E23-014 |
| CI | Forgejo Actions mit eigenen Runnern in Deutschland, ca. 96 bis 128 vCPU [A] | ADR-0023 |

## 6 Querschnitt

| Thema | Kurzfassung | Dokument |
|---|---|---|
| Versionen | ein Code-Stand, Weichen nur in `\<komponente>\local\compat`, Upgrade-Test über den `public/`-Wechsel | [01](01-gesamtarchitektur.md) Abschnitt 9, ADR-0012 |
| Sicherheit | ASVS 5.0 L2, CSP mit Kern-Ausnahme `'unsafe-inline'` bis zur Nonce-Unterstützung im Kern, Gates G1 bis G4, Bedrohungsmodell N1 bis N17 | [05](05-open-source-security-privacy.md) Abschnitte 7, 8, 10, ADR-0022 |
| Datenschutz | Privacy Provider in jeder Komponente auch bei ausgeschaltetem Flag, Muster P0 bis P5, Löschkonzept, AVV und TOM | [05](05-open-source-security-privacy.md) Abschnitt 9, [07](07-datenmodell-und-schnittstellen.md) Abschnitt 5 |
| Barrierefreiheit | Tokens mit Kontrastprüfung, Builder-Prüfregeln vor Veröffentlichung, axe-Schritt des Kerns in Light und Dark auf 30 Kernseiten | [02](02-theme-und-builder.md) Abschnitte 4 und 5.7, [06](06-qualitaet-und-ci.md) Abschnitt 8 |
| Performance | Theme-CSS höchstens 60 KB gzip zusätzlich zu Boost, Theme-JavaScript höchstens 40 KB gzip initial, Lighthouse mindestens 95 | [02](02-theme-und-builder.md) Abschnitt 8, [06](06-qualitaet-und-ci.md) Abschnitt 8 |
| Portabilität | Kernformate vor Eigenformaten, Manifest mit Prüfsummen, Rundlauftests, Exit-Test je Release | [07](07-datenmodell-und-schnittstellen.md) Abschnitt 9, [04](04-saas-und-betrieb.md) Abschnitt 15 |
| Open Source | Repository je Komponente, REUSE, SBOM, DCO, Upstream first mit 10 % Kapazität | [05](05-open-source-security-privacy.md) Abschnitte 3 bis 6, ADR-0021 |
| KI-Trennung | statische Prüfung auf `ltqai` und `core_ai` außerhalb des Pakets, DOM-Vergleich ohne Registrierung, Doppel-Lauf | [03](03-ki-erweiterungspunkte.md) Abschnitt 9, ADR-0023 |

## 7 Dokumentlandkarte Phase 5

| Nr. | Dokument | Inhalt | ADRs |
|---|---|---|---|
| 00 | dieses Dokument | Zielbild, Schichten, Komponenten, Laufzeit, Deployment, Konsistenzprotokoll | alle |
| 01 | [Gesamtarchitektur und Komponentenschnitt](01-gesamtarchitektur.md) | Namensregister, Abhängigkeitsgraph, Kern-Hooks, Steuerkonsole, Deinstallation, Versionsweichen | 0011, 0012, 0013 |
| 02 | [Theme, Tokens und Builder](02-theme-und-builder.md) | Theme-Aufbau, Token-Modell, Farbmodi, Builder-Datenmodell, Blockbibliothek, Starter-Sites, Budgets | 0014, 0015 |
| 03 | [Erweiterungspunkte, KI-Paket, KI-Compliance](03-ki-erweiterungspunkte.md) | AI Subsystem im Kern, EP-01 bis EP-16, KI-Komponenten, Prüfkette, Minimierung, AI-Act-Einstufung, Doppel-Lauf | 0016, 0017 |
| 04 | [SaaS und Betrieb](04-saas-und-betrieb.md) | Mandantenmodell, Deployment, Provisionierung, Wellen, Backups, Skalierung, Pakete, Kostenmodell | 0018, 0019, 0020 |
| 05 | [Open Source, Sicherheit, Datenschutz](05-open-source-security-privacy.md) | Repositories, Lizenzen, REUSE, SBOM, ASVS, CSP, Bedrohungsmodell, Privacy-Muster, Löschkonzept | 0021, 0022 |
| 06 | [Qualität und CI](06-qualitaet-und-ci.md) | CI-Ringe, Upgrade-Tests, Doppel-Lauf, Kernseiten, Definition of Done, Lasttest, Testdaten | 0023 |
| 07 | [Datenmodell und Schnittstellen](07-datenmodell-und-schnittstellen.md) | Tabellen, Privacy-Metadaten, Web Services, Ereignisse, SaaS-Schnittstellen, Portabilität, JSON-Formate | 0024 |
| 08 | [Aufwand und Releaseplan](08-aufwand-und-releaseplan.md) | konsolidierte Schätzung, Optionen A und B, Teamszenarien, Empfehlung | 0003, 0009 |
| data | [Moodle-Versionsfakten](data/moodle-versionsfakten.md) | Releases, PHP, Datenbanken, `public/` je Version | 0012, 0023 |

## 8 ADR-Übersicht 0001 bis 0024

| ADR | Titel | Status | Bezug in Phase 5 |
|---|---|---|---|
| [0001](../adr/0001-docs-as-code.md) | Dokumentation als Docs-as-Code | angenommen | Doku-Linter in CI ([06](06-qualitaet-und-ci.md) Abschnitt 13) |
| [0002](../adr/0002-story-schema.md) | Story-Schema mit stabilen IDs | angenommen | Story-Referenzen in allen Dokumenten |
| [0003](../adr/0003-release-schnitt.md) | Release-Schnitt MVP, R2, R3; KI nie im MVP | angenommen | KI-Paket ab R2 ([08](08-aufwand-und-releaseplan.md)) |
| [0004](../adr/0004-ki-beitraege-ueber-registrierung.md) | KI-Beiträge nur über neutrale Registrierung | angenommen | EP-01 bis EP-16, ADR-0016 |
| [0005](../adr/0005-herkunftsfeld-neutral.md) | Herkunft des Inhalts als neutrales Kern-Metadatum | angenommen | `local_ltqcontent`, EP-08 |
| [0006](../adr/0006-kern-ki-gesperrt.md) | Kern-KI ohne KI-Paket deaktiviert und gesperrt | angenommen | Preset „souverän“, ADR-0013, ADR-0017 |
| [0007](../adr/0007-personenbezogene-auswertungen.md) | Personenbezogene Auswertungen nur nach Freigabe | angenommen | `local_ltqconsole_approval`, `local_ltqteamview` |
| [0008](../adr/0008-kern-lernanalytics-aus.md) | Prognosemodelle ab Werk aus | angenommen | Preset „souverän“ |
| [0009](../adr/0009-betrieb-vor-oberflaeche.md) | Betriebsstabilität ist MVP-Kern | angenommen | Skalierung, Wellen, Upgrade-Tests, Option B |
| [0010](../adr/0010-plugin-kuration.md) | Kriterien der Plugin-Suite | angenommen | 7 B-Plugins, Dunkelmodus-Prüfung (OP-5.T03) |
| [0011](../adr/0011-praefix-und-komponentenschnitt.md) | Präfix `ltq` und Komponentenschnitt | angenommen | [01](01-gesamtarchitektur.md) Abschnitt 4 |
| [0012](../adr/0012-versionsstrategie.md) | Versionsstrategie 5.0 bis 5.3 und 6.0 | angenommen | [01](01-gesamtarchitektur.md) Abschnitt 9 |
| [0013](../adr/0013-feature-flags-und-presets.md) | Feature-Flags und Presets | angenommen | [01](01-gesamtarchitektur.md) Abschnitt 7 |
| [0014](../adr/0014-theme-und-token-architektur.md) | Theme- und Token-Architektur | vorgeschlagen | [02](02-theme-und-builder.md) Abschnitte 3 und 4 |
| [0015](../adr/0015-builder-architektur.md) | Builder-Architektur | vorgeschlagen | [02](02-theme-und-builder.md) Abschnitte 5 bis 7 |
| [0016](../adr/0016-neutrale-erweiterungspunkte.md) | Neutrale Erweiterungspunkte | vorgeschlagen | [03](03-ki-erweiterungspunkte.md) Abschnitt 3 |
| [0017](../adr/0017-ki-paket-architektur.md) | Architektur des KI-Pakets | vorgeschlagen | [03](03-ki-erweiterungspunkte.md) Abschnitte 4 bis 9 |
| [0018](../adr/0018-mandantenstrategie.md) | Mandantenstrategie: Instanz je Kunde in eigener Zelle | angenommen | [04](04-saas-und-betrieb.md) Abschnitt 3 |
| [0019](../adr/0019-hosting-und-plattform.md) | Hosting und Plattform in Deutschland | vorgeschlagen, Hosting bewusst offen (Entscheidung vor Phase 7) | [04](04-saas-und-betrieb.md) Abschnitt 4 |
| [0020](../adr/0020-saas-portal-provisionierung-billing.md) | SaaS-Portal, Provisionierung, Billing | vorgeschlagen (hängt an ADR-0019 und OP-4.05); Lizenz der SaaS-Schicht entschieden 2026-11-14 (OP-5.SD-07) | [04](04-saas-und-betrieb.md) Abschnitte 5 bis 9 |
| [0021](../adr/0021-open-source-strategie.md) | Open-Source-Strategie | angenommen (SaaS-Schicht nach Entscheidung des Auftraggebers 2026-11-14); Forgejo-Plattform vorgeschlagen (OP-5.SP-06, OP-5.SP-09) | [05](05-open-source-security-privacy.md) Abschnitte 3 bis 5, 11 |
| [0022](../adr/0022-security-und-privacy-architektur.md) | Security- und Privacy-Architektur | vorgeschlagen | [05](05-open-source-security-privacy.md) Abschnitte 6 bis 10 |
| [0023](../adr/0023-test-und-ci-strategie.md) | Test- und CI-Strategie | vorgeschlagen | [06](06-qualitaet-und-ci.md) |
| [0024](../adr/0024-datenmodell-und-api-konventionen.md) | Datenmodell- und API-Konventionen | vorgeschlagen | [07](07-datenmodell-und-schnittstellen.md) |

## 9 Konsistenzprüfung und Änderungsprotokoll

Geprüft wurden die Dokumente 01 bis 07 und ADR-0011 bis ADR-0024 auf Komponentennamen, Präfixe, ADR-Querverweise, Story-IDs, Fakten aus dem Kern und Aufwände. Alle referenzierten Story-IDs existieren in [stories.csv](../phase-1/stories.csv) (375 Stories), alle ADR-Verweise zeigen auf 0001 bis 0024. Folgende Korrekturen sind direkt in den Dateien eingearbeitet:

| Nr. | Befund | Korrektur | Dateien |
|---|---|---|---|
| K01 | ADR-0012 behauptete, 5.0 deklariere `moodle/lms` nicht. [F] Zweig MOODLE_500_STABLE, Pfad composer.json enthält `"provide": {"moodle/lms": "5.0"}`; 5.1 bis 5.3 führen ihre Version, main noch `"5.3"`. | Kontext und Entscheidung 8 korrigiert: Composer-Weg auf allen Zweigen ab 5.0 und in der CI auf allen Zweigen geprüft. OP-5.QA-01 erledigt. | ADR-0012, ADR-0023, 06 |
| K02 | Widerspruch zur React-Verfügbarkeit: 02 und ADR-0015 nannten React erst ab 5.3 und „`public/lib/js/esm` in 5.2 nicht vorhanden“. [F] Zweig MOODLE_502_STABLE enthält `public/lib/js/esm/src/react_autoinit.ts` und `public/lib/classes/output/mustache_react_helper.php`; `react_component_renderable` erst ab 5.3. | Faktenzeile in 02 und Kontext sowie Alternative (b) in ADR-0015 korrigiert; die Entscheidung (kein React im MVP) bleibt. | 02, ADR-0015 |
| K03 | KI-Paket in 01 (`aiplacement_ltqaiquestions`, `aiplacement_ltqaioutline`, `tiny_ltqaialttext`, Drittplugin `aiprovider_openaicompatible`) widersprach ADR-0017 (7 Komponenten). | 01 Abschnitt 4.4 und Deinstallationsreihenfolge auf ADR-0017 umgestellt. | 01 |
| K04 | Metadaten und Herkunftsfeld liefen unter zwei Namen (`local_ltqmeta` in 03 und ADR-0016, `local_ltqcontent` in 01 und 07). | Einheitlich `local_ltqcontent`; Kennzeichnung „Arbeitsname“ für `local_ltqcontent` und `local_ltqaudit` entfernt. OP-5.K09 erledigt, OP-5.DA-01 teilweise. | 03, 07, ADR-0016 |
| K05 | Theme-Hooks uneinheitlich: 01 nannte drei Einzel-Hooks und `provenance_values`, 02 und 03 `region_extend` und `slot_content` mit fester Werteliste. | 01 Abschnitt 6.6 auf den EP-Katalog aus 03 umgestellt, `retention_categories` ergänzt, `provenance_values` entfernt (Werteliste fest nach ADR-0005). | 01 |
| K06 | Doppelzählung: 01 Abschnitt 11 schätzte Theme-Grundgerüst (45 PT), Registrierungsrahmen (15 PT) und `local_ltqcontent` (30 PT) zusätzlich zu 02 Abschnitt 9 (72 bis 106 PT) und 03 Abschnitt 12 (59 bis 91 PT). | Positionen in 01 entfernt, Summe MVP von 149 (109 bis 202) auf 59 (42 bis 82) PT; Einordnungstexte in 01 und 04 verweisen auf 08. | 01, 04, 07 |
| K07 | Doppelzählung: 06 Abschnitt 17.2 schätzte SAST, DAST, THIRD-PARTY-NOTICES und Distributionsprüfung, die 05 Abschnitt 12 bereits enthält. | 06 Summe MVP von 64 (44 bis 98) auf 56 (39 bis 85) PT; Bereits-geschätzt-Tabelle ergänzt; ADR-0023 angepasst. | 06, ADR-0023 |
| K08 | Lastwerkzeug: 04 nannte JMeter für das Prüfungsszenario, ADR-0023 k6. | 04 auf k6 für das Prüfungsszenario und JMeter-Plan des Kerns als Grundlast umgestellt; Abgrenzung der Aufwände (Skript in 06, Durchführung in 04). OP-5.QA-02 erledigt. | 04, 06 |
| K09 | 04 nannte „ASVS V4“, ADR-0022 legt ASVS 5.0 fest. | auf ASVS 5.0, Kapitel V8 (Autorisierung) umgestellt. Story-Text US-E19-001 bleibt offen (OP-5.SP-10). | 04 |
| K10 | ADR-0020 stand auf „angenommen“, obwohl es auf ADR-0019 (vorgeschlagen, OP-4.05) aufbaut und die Lizenz der SaaS-Schicht Entscheidung des Auftraggebers ist (OP-5.SD-07, OP-5.SP-09). | Status „vorgeschlagen“ mit Begründung. | ADR-0020 |
| K11 | Präzisierungen aus dem Bedrohungsmodell (N5, N7, N8) standen nur in 05 und ADR-0022 (OP-5.SP-12). | In ADR-0013 Entscheidung 7 (Sperrliste, signierte Paket-Presets) und ADR-0015 Entscheidung 7 sowie 02 Abschnitt 5.8 (Vorschau ohne `allow-same-origin`, Vorschau-Token) übernommen. OP-5.SP-12 erledigt. | ADR-0013, ADR-0015, 02, 05 |
| K12 | Offene Punkte waren durch andere Dokumente bereits beantwortet. | OP-5.MA-01 (ADR-0015), OP-5.MA-02 (ADR-0017), OP-5.MA-03 (04 Abschnitt 4.3), OP-5.T04 (ADR-0022) als erledigt markiert; Verweise „Security-ADR dieser Phase“ und „eigenes Builder-ADR“ durch ADR-Nummern ersetzt. | 01, 02 |

Bei Abschluss dieser Prüfung offen und an die Produktleitung übergeben: Story-Pflege OP-5.SD-08 (Hinweis in US-E23-014), OP-5.SP-10 (ASVS-Kapitel in US-E19-001), OP-5.QA-03 (Referenzdatensatz in US-E29-007), OP-5.K05, OP-5.K07 und OP-5.K08 (KI-Stories). Inzwischen erledigt sind OP-5.SD-08, OP-5.SP-10, OP-5.QA-03, OP-5.K07 und OP-5.K08; OP-5.K05 bleibt bis zur Rechtsprüfung offen ([Register](../offene-punkte/README.md)).

## 10 Entscheidungen des Auftraggebers aus Phase 5

| ID | Entscheidung | Empfehlung der Architektur | Dokument |
|---|---|---|---|
| OP-1.02, OP-2.01, OP-5.T07 | MVP-Umfang: Option A „MVP wie geschnitten“ oder Option B „MVP-Kern“ mit R1.5 (entschieden: Option B, ADR-0025) | Option B | [08](08-aufwand-und-releaseplan.md) |
| OP-4.05, OP-5.SD-01 | Hosting: Learnteq-Cloud oder deutscher Anbieter, zwei Rechenzentren (bewusst offen, Entscheidung vor Phase 7) | ADR-0019 wie vorgeschlagen | [04](04-saas-und-betrieb.md) |
| OP-5.SD-04, OP-5.SD-05 | Wiederanlaufziel bei Ausfall RZ 1, RPO, RTO und Reaktionszeiten je Paket | Standard: Wiederanlauf aus RZ 2 in 24 bis 72 h nach Paket [A]; warmer Standby als kostenpflichtige Option | [04](04-saas-und-betrieb.md) |
| OP-5.SD-06, OP-5.DA-08 | Zählweise des Nutzerlimits, Testphase, Schwelle der Prüfungsreservierung | Durchsetzung über angelegte, nicht gesperrte Konten, Abrechnung nach aktiven Nutzenden im Monat; Reservierung ab 300 Teilnehmenden | [04](04-saas-und-betrieb.md) |
| OP-5.SD-07, OP-5.SP-09 | Öffentlichkeit und Lizenz der SaaS-Schicht (entschieden: Portal intern, Operator und Helm-Chart öffentlich unter Apache-2.0) | AGPL-3.0-or-later, Deployment-Artefakte Apache-2.0 | ADR-0020, ADR-0021 |
| OP-5.SP-05 | neutrale Sicherheits-Kontaktdomain für Partnerinstanzen | ja | [05](05-open-source-security-privacy.md) |
| OP-5.SP-06, OP-1.07 | Produktname und Markenanmeldung | vor erstem öffentlichen Repository | ADR-0021 |
| OP-5.DA-02 | Basis-URI für Schemata und xAPI-IRIs | markenneutrale Domain | [07](07-datenmodell-und-schnittstellen.md) |
| OP-5.K02 | Feedback-Entwurf mit KI (US-E27-008) | erst nach Rechtsprüfung, sonst Won't | [03](03-ki-erweiterungspunkte.md) |
| OP-5.QA-06 | Personenzahl und Budget für SUS je Release | 5 Personen je Persona mit Must-Stories | [06](06-qualitaet-und-ci.md) |
| OP-4.06 | Preismodell und Partnerabrechnung | Phase 8 | Phase 4 |

## 11 Nächster Schritt

Freigabe des Phasenergebnisses 5 mit Entscheidung zu OP-1.02 (Option A oder B) und OP-4.05 (Hosting). Danach Phase 6 (Design-System und Hi-Fi-Screens auf Basis von ADR-0014) parallel zum Aufbau von `ltq-ci`, `theme_ltq` und `local_ltqconsole` in Phase 7 in der Reihenfolge aus [08](08-aufwand-und-releaseplan.md), Abschnitt 6.
