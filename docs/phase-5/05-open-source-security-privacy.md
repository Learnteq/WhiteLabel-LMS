# Phase 5: Open Source, Sicherheit und Datenschutz

Stand: 2026-11-14 · Verantwortlich: Open-Source-, Security- und Datenschutzberatung · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument legt fest, wie [PRODUKTNAME] als Open-Source-Produkt veröffentlicht, lizenziert, abgesichert und datenschutzkonform betrieben wird. Es enthält die Repository-Landkarte, das REUSE-Konzept, die SBOM-Werkzeugkette, die Lizenzkompatibilitätsregeln, das Bedrohungsmodell nach STRIDE, das Privacy-Konzept je Plugin-Typ und den Prozess für das Security-Review vor jedem Release. Zugehörige Entscheidungen: [ADR-0021](../adr/0021-open-source-strategie.md) (Open-Source-Strategie) und [ADR-0022](../adr/0022-security-und-privacy-architektur.md) (Security- und Privacy-Architektur). Es baut auf der [Gesamtarchitektur](01-gesamtarchitektur.md), [Theme und Builder](02-theme-und-builder.md), [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md) sowie [SaaS und Betrieb](04-saas-und-betrieb.md) auf.

## 0 Lesart

- **[F] Fakt:** im Moodle-Kern belegt, zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“ (Abruf 2026-11-14). Pfade ab 5.1 beginnen mit `public/`, in 5.0 fehlt dieses Präfix.
- **[A] Annahme:** nicht im Kern belegt. Dazu zählen alle Angaben zu externen Normen, Werkzeugen und deren Lizenzen; sie stehen gesammelt in Abschnitt 13 und werden bis zum genannten Zeitpunkt geprüft.
- **[E] Empfehlung:** Entscheidung oder Vorschlag dieser Rolle.
- Rechtliche Einordnungen sind fachliche Einschätzungen, keine Rechtsberatung. Sie gehen in die juristische Prüfung aus OP-1.04 ein.
- Aufwände sind Schätzungen in Personentagen (PT) ohne QA-Zuschlag, wie in Phase 2 und den anderen Dokumenten der Phase 5.

## 1 Zusammenfassung

1. **Ein Repository je Moodle-Komponente, dazu ein Distributions-Repository.** Theme, Suite-Plugins und KI-Paket liegen je Komponente in einem eigenen öffentlichen Repository auf einer selbst betriebenen Forgejo-Instanz in Deutschland. `ltq-distribution` fixiert die Versionen aller Komponenten, Drittplugins und Kernstände je Release und trägt die Gesamt-SBOM (ADR-0021).
2. **Lizenzen nach Schicht:** Moodle-Komponenten GPL-3.0-or-later, Betriebsschicht (`ltq-operator`, Helm-Chart, Compose, CRD-Schemata) und Deployment-Artefakte Apache-2.0, Dokumentation CC-BY-SA-4.0, Starter-Site-Inhalte CC0-1.0, Marke ohne Lizenz. SaaS-Portal, Kontroll-API, Billing-Adapter und E-Rechnung bleiben intern (Entscheidung des Auftraggebers 2026-11-14, ADR-0020, ADR-0021, OP-5.SD-07).
3. **Lizenzregeln als Code:** Eine Allowlist mit drei Klassen (frei, Einzelfreigabe, verboten) prüft jede Abhängigkeit in CI. GPL-2.0-only, PHP-3.01, SSPL, BUSL und alle NC- oder ND-Lizenzen sind ausgeschlossen.
4. **REUSE in jeder Datei**, kombiniert mit dem Moodle-Lizenzkopf; Binär- und erzeugte Dateien über `REUSE.toml`; `thirdpartylibs.xml` mit SPDX-Ausdrücken.
5. **SBOM nach CycloneDX** für jedes Plugin-Archiv, jedes Image und die Distribution, zentral in Dependency-Track mit täglichem Abgleich gegen gespiegelte Schwachstellendaten, ohne Abfluss der SBOM an Dritte.
6. **ASVS 5.0 Level 2 als Abnahmemaßstab**, je Kapitel einer Schicht zugeordnet. Der Kern erzeugt Inline-Skripte ohne Nonce [F]; eine CSP ohne `'unsafe-inline'` ist auf Kernseiten deshalb ohne Kernänderung nicht erreichbar. Eigencode bleibt frei von Inline-Skripten (CI-Sperre), die CSP wird am Gateway gesetzt, und eine Nonce-Unterstützung wird upstream vorgeschlagen (ADR-0022, Antwort auf OP-5.T04).
7. **STRIDE-Modelle** für Builder, Steuerkonsole, Presets-Import, Portal und Multi-Instanz-Betrieb ergeben 54 Bedrohungen mit Maßnahmen und 17 neue Anforderungen an andere Komponenten (N1 bis N17, Abschnitt 8.9).
8. **Privacy:** sechs Provider-Muster P0 bis P5, Zuordnung für alle 30 MVP-Komponenten, Löschkonzept mit Fristen je Datenkategorie, AVV- und TOM-Paket nach dem Standard-Datenschutzmodell.
9. **Security-Review in vier Gates** (Merge, Release-Kandidat, Freigabe, nach Release) mit Vier-Augen-Prinzip, blockierenden Schwellen und Fristen für Korrekturen.
10. **Aufwand** außerhalb des Phase-2-Backlogs und ohne Doppelzählung mit [SaaS und Betrieb](04-saas-und-betrieb.md): **MVP 104 PT (Spanne 72 bis 151)**, R2 13 PT (9 bis 19), dazu laufend 3 bis 6 PT je Release (Abschnitt 12).

## 2 Faktenbasis aus dem Moodle-Kern

| Thema | Befund | Beleg |
|---|---|---|
| Lizenz des Kerns | GPL Version 3; `composer.json` deklariert `"license": "GPL-3.0-or-later"` | [F] github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade COPYING.txt und composer.json |
| Lizenzkopf | Jede PHP-Datei und jedes Mustache-Template trägt den Hinweis „either version 3 of the License, or (at your option) any later version“; SPDX-Kennungen verwendet der Kern nicht | [F] Zweig MOODLE_503_STABLE, Pfade public/lib/classes/encryption.php und public/theme/boost/templates/columns2.mustache |
| Drittbibliotheken | `thirdpartylibs.xml` mit freien Lizenznamen statt SPDX (z. B. „MIT“, „BSD“, „Apache“, „LGPL“, „PHP“); 51 Einträge „MIT“, 10 „BSD“, 10 „Apache“, 1 „Apache 2.0“, 4 „LGPL“, 3 „PHP“, 3 „GPL“, 1 „MPL“, 1 „BSD/LGPL“ | [F] Zweig MOODLE_503_STABLE, Pfad public/lib/thirdpartylibs.xml |
| Schriften im Kern | Noto Sans mit Lizenz „OFL“ 1.1 in `theme_boost` | [F] Zweig MOODLE_503_STABLE, Pfad public/theme/boost/thirdpartylibs.xml |
| Marke | Die GPL gewährt kein Recht an der Marke Moodle; „Moodle“ darf nicht im Namen von Software, Firmen oder Domains stehen | [F] Zweig MOODLE_503_STABLE, Pfad TRADEMARK.txt |
| Meldeweg des Kerns | Sicherheitsbefunde nicht öffentlich melden, sondern über das Meldeformular von Moodle | [F] Zweig MOODLE_503_STABLE, Pfade .github/SECURITY.md und CONTRIBUTING.md |
| Inline-Skripte | `page_requirements_manager` erzeugt Inline-Skripte über `html_writer::script()`, u. a. für `M.cfg`, AMD-Initialisierung, Sprachstrings, React-Autoinit und `jsenabled`; das Wort „nonce“ kommt in der Klasse nicht vor | [F] Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad lib/classes/output/requirements/page_requirements_manager.php bzw. public/lib/classes/output/requirements/page_requirements_manager.php |
| CSP-Einstellung | Die Sicherheitseinstellungen des Kerns kennen `cookiesecure`, `allowframembedding`, `curlsecurityblockedhosts`, `curlsecurityallowedport`, `passwordpolicy`, `lockoutthreshold`, aber keine Content Security Policy | [F] Zweige MOODLE_500_STABLE bis main, Pfad admin/settings/security.php bzw. public/admin/settings/security.php |
| Kopfzeilen per Hook | `core\hook\output\before_http_headers` existiert in 5.0 und 5.3 | [F] Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad lib/classes/hook/output/ bzw. public/lib/classes/hook/output/ |
| Geheimnisse | `\core\encryption` nutzt libsodium; Schlüssel unter `$CFG->secretdataroot` oder `dataroot/secret`, Erzeugung abschaltbar über `$CFG->nokeygeneration` | [F] Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad lib/classes/encryption.php bzw. public/lib/classes/encryption.php; config-dist.php |
| Passwort-Pepper | `$CFG->passwordpeppers` mit Mindestentropie-Prüfung | [F] Zweig MOODLE_503_STABLE, Pfade config-dist.php und public/lib/classes/authentication/password.php |
| Härtung per config.php | `preventexecpath` (keine Programmpfade über die Oberfläche), `disableupdateautodeploy`, `disableupdatenotifications`, `forced_plugin_settings`, `hooks_callback_overrides` | [F] Zweig MOODLE_503_STABLE, Pfade config-dist.php und public/lib/classes/hook/manager.php |
| Sicherheitsprüfungen | Check API mit u. a. `preventexecpath`, `displayerrors`, `unsecuredataroot`, `publicpaths`, `cookiesecure`, `riskxss`, `passwordpolicy`, `antivirus` | [F] Zweig MOODLE_503_STABLE, Pfad public/lib/classes/check/ |
| Privacy API | Schnittstellen `metadata\provider`, `metadata\null_provider`, `request\plugin\provider`, `request\core_userlist_provider`, `request\user_preference_provider`, `request\plugin\subplugin_provider`; Metadatentypen `database_table`, `external_location`, `subsystem_link`, `user_preference` | [F] Zweig MOODLE_503_STABLE, Pfad public/privacy/classes/local/ |
| Prüfung aller Provider | Ein Kern-Test prüft für jede installierte Komponente den Provider, u. a. `test_all_providers_compliant` und `test_userdata_provider_implements_userlist` | [F] Zweig MOODLE_503_STABLE, Pfad public/privacy/tests/privacy/provider_test.php |
| Aufbewahrung | `tool_dataprivacy` mit Zwecken, Kategorien und `expired_contexts_manager` | [F] Zweig MOODLE_503_STABLE, Pfad public/admin/tool/dataprivacy/classes/ |
| Log-Frist | `logstore_standard/loglifetime` hat den Standardwert 0 (unbegrenzt) | [F] Zweig MOODLE_503_STABLE, Pfad public/admin/tool/log/store/standard/settings.php |
| Externe Standardziele | `filter_mathjaxloader` lädt standardmäßig von cdn.jsdelivr.net; Push-Nachrichten der App laufen standardmäßig über `https://messages.moodle.net` | [F] Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad filter/mathjaxloader/settings.php; Zweig MOODLE_503_STABLE, Pfad public/message/output/airnotifier/classes/manager.php |
| MFA | `tool_mfa` mit Faktoren, die eigene Privacy Provider haben (z. B. `factor_totp`) | [F] Zweig MOODLE_503_STABLE, Pfad public/admin/tool/mfa/factor/totp/classes/privacy/provider.php |

Folgerungen **[E]**:
- Der Moodle-Lizenzkopf bleibt, SPDX-Zeilen kommen hinzu (Abschnitt 5). Die Lizenznamen in `thirdpartylibs.xml` sind für eine SBOM nicht maschinenlesbar; die Suite verwendet SPDX-Ausdrücke, und für den Kern entsteht eine Zuordnungstabelle.
- Die CSP gehört an das Gateway, nicht in ein Plugin, weil sie auch für statische Dateien, `pluginfile.php` und Fehlerseiten gelten muss und nicht von PHP-Fehlern abhängen darf.
- `loglifetime`, MathJax-Quelle und Push-Dienst sind Standardwerte des Kerns, die das Preset „souverän“ (US-E19-007) überschreiben muss.

## 3 Repository-Landkarte

### 3.1 Struktur

```mermaid
flowchart LR
  subgraph PUB["Forgejo, Organisation ltq (öffentlich)"]
    direction TB
    subgraph M["Moodle-Komponenten, GPL-3.0-or-later"]
      th["theme_ltq"]
      co["local_ltqconsole, tool_ltqpresets, local_ltqbuilder"]
      fp["26 Fach-Plugins des MVP, je ein Repository"]
      ex["local_ltqexample"]
    end
    subgraph K["KI-Paket, GPL-3.0-or-later"]
      ai["local_ltqaicore, aiprovider_ltqaigateway, aiplacement_ltqai*, tiny_ltqaiassist"]
    end
    subgraph W["Werkzeuge und Daten"]
      dist["ltq-distribution"]
      ci["ltq-ci, ltq-devkit"]
      ss["ltq-starter-sites, CC0-1.0"]
      docs["ltq-docs, CC-BY-SA-4.0"]
      adv["ltq-advisories, CC0-1.0"]
    end
    subgraph S["Betriebsschicht, Apache-2.0"]
      op["ltq-operator, Apache-2.0"]
      dep["ltq-deploy: Helm, Compose, CRD-Schemata, Apache-2.0"]
    end
    brand["ltq-brand, Marke ohne Lizenz"]
  end
  subgraph INT["Forgejo, Organisation ltq-intern (nicht öffentlich)"]
    infra["ltq-infra, ltq-instances"]
    sec["ltq-security"]
    strat["ltq-strategy, ltq-runbooks-intern"]
    saas["ltq-portal, ltq-control-api, ltq-einvoice, Billing-Adapter"]
  end
  dist -->|"fixiert Versionen"| M
  dist -->|"fixiert Versionen"| K
  ci -->|"Pipelines"| M
  ci -->|"Pipelines"| K
  op -->|"rendert"| dep
  infra -->|"Sollzustand für"| op
  saas -->|"Commit LtqInstance"| infra
  sec -->|"nach Veröffentlichung"| adv
  PUB -->|"Lesespiegel"| cb["Codeberg (Spiegel)"]
```

**[E]** Plattform: Forgejo mit eigenen Runnern in Deutschland (ADR-0019, Komponententabelle). Öffentliche Repositories werden nach Codeberg gespiegelt (nur lesend), damit sie auch bei Ausfall der eigenen Instanz und ohne Konto bei Learnteq sichtbar sind. Issues und Merge Requests laufen ausschließlich auf der eigenen Instanz. Jedes Moodle-Plugin wird zusätzlich im Moodle-Plugin-Verzeichnis eingereicht (US-E29-004 AK3).

### 3.2 Öffentliche Repositories

| Repository | Inhalt | Lizenz (SPDX) | Weitere Lizenzen im Repository | Stories |
|---|---|---|---|---|
| `theme_ltq` | Boost-Child, Tokens, Layouts, Templates, ES-Module | GPL-3.0-or-later | Schriften OFL-1.1, Icons MIT oder ISC (ADR-0014) | US-E12-001, US-E29-001 |
| `local_ltqconsole` | Basis der Suite | GPL-3.0-or-later | keine | US-E14-004 |
| `tool_ltqpresets` | Preset-Engine, CLI, mitgelieferte Presets | GPL-3.0-or-later | Preset-Dateien ebenfalls GPL-3.0-or-later | US-E14-007, US-E14-008 |
| `local_ltqbuilder` | Builder, Blockschemata, JSON Schema | GPL-3.0-or-later | JSON Schema zusätzlich CC0-1.0, damit Dritte es frei nachnutzen | US-E13-001 |
| 26 Fach-Plugins (`block_ltqnext` bis `local_ltqplatform`, Namensregister der Gesamtarchitektur, Abschnitt 4.2) | je Komponente ein Repository | GPL-3.0-or-later | gebündelte Bibliotheken mit eigener Lizenz laut `thirdpartylibs.xml` | US-E29-004 |
| `local_ltqexample` | Beispiel-Plugin für alle Erweiterungspunkte (ADR-0016) | GPL-3.0-or-later | keine | US-E28-011 |
| KI-Paket (7 Komponenten nach ADR-0017) | je Komponente ein Repository in der Gruppe `ltqai` | GPL-3.0-or-later | keine Modelle im Repository (03-ki-erweiterungspunkte, Abschnitt 11) | US-E26-001 |
| `ltq-distribution` | Versionsmanifest (Kern, Suite, Drittplugins, KI-Paket), Release Notes, Gesamt-SBOM, THIRD-PARTY-NOTICES, Prüfsummen | GPL-3.0-or-later (Skripte) | Manifeste und SBOM CC0-1.0 | US-E29-002, US-E29-003, US-E29-005 |
| `ltq-ci` | Pipeline-Bausteine, statische Prüfungen, Lizenz-Allowlist, synthetischer Referenzdatensatz | GPL-3.0-or-later | Referenzdatensatz CC0-1.0 | US-E29-001, US-E29-003, US-E29-006, US-E29-007 |
| `ltq-devkit` | Komponentenvorlage mit Flag-Anbindung, Privacy Provider, REUSE-Kopf | GPL-3.0-or-later | keine | US-E28-011, US-E29-015 |
| `ltq-deploy` | Container-Definitionen, Helm-Chart, Compose-Dateien, CRD-Schemata | Apache-2.0 | keine | US-E20-006 |
| `ltq-operator` | Kubernetes-Operator, Wellen-Controller, Kapazitätsplaner | Apache-2.0 | keine | US-E21-003, US-E23-004, US-E20-006 |
| `ltq-starter-sites` | Builder-Pakete der Starter-Sites: Seiten-JSON, Texte, Bilder | CC0-1.0 | Bilder nur CC0 oder Eigenproduktion (OP-5.T08) | US-E12-007 |
| `ltq-docs` | Produkt-, Admin-, Lehrenden- und Entwicklerdoku, ADRs, Architektur | CC-BY-SA-4.0 | Werkzeuge GPL-3.0-or-later, Code-Beispiele CC0-1.0 | US-E29-015 |
| `ltq-advisories` | veröffentlichte Sicherheitshinweise als CSAF-Dokumente | CC0-1.0 | keine | US-E19-004 |
| `ltq-brand` | Wortmarke, Logo, Markenrichtlinie | LicenseRef-LTQ-Marke (keine Nutzungslizenz, Nutzung nur nach Markenrichtlinie) | Richtlinientext CC-BY-4.0 | US-E15-013 |

Hinweise **[E]**:
- Repository-Namen sind gleich den Komponentennamen (ADR-0011) und enthalten nie „moodle“ (Abschnitt 11.4).
- Die Lizenz für das Builder-Schema ist doppelt angegeben (`GPL-3.0-or-later OR CC0-1.0`), damit externe Werkzeuge Builder-Dokumente erzeugen können, ohne unter die GPL zu fallen.
- Die Lizenz der SaaS-Schicht hat der Auftraggeber am 2026-11-14 entschieden (ADR-0020, Entscheidung 10; ADR-0021, Entscheidung 3; OP-5.SD-07): Operator und Deployment-Artefakte sind öffentlich unter Apache-2.0, damit Selbsthosting und Betreiberwechsel ohne das Portal möglich bleiben; Portal und kaufmännische Dienste sind intern (Abschnitt 3.3).

### 3.3 Interne Repositories

| Repository | Inhalt | Grund für Nichtveröffentlichung | Zugriff |
|---|---|---|---|
| `ltq-instances` | Instanzdefinitionen `LtqInstance` (ADR-0020) | Kundenbezug, Vertragsdaten | Kontrollebene, Betrieb |
| `ltq-infra` | Clusterkonfiguration, Netzbereiche, Inventar, Argo-CD-Anwendungen | Angriffsfläche, Betriebsdetails | Betrieb |
| `ltq-security` | Meldungen unter Embargo, Penetrationstestberichte, Risikoakzeptanzen, Bedrohungsmodelle mit Ausnutzungsdetails | Vertraulichkeit bis zur Veröffentlichung | Security-Team |
| `ltq-strategy` | Marktanalysen (Phase 3 und 4), Preise, Vertragsentwürfe, Entscheidungen mit dem Auftraggeber | Geschäftsgeheimnisse | Produktleitung |
| `ltq-runbooks-intern` | Runbooks mit internen Adressen und Eskalationskontakten | Angriffsfläche | Betrieb |
| `ltq-portal`, `ltq-control-api`, `ltq-einvoice`, Billing-Adapter | Kunden- und Partner-Portal, Kontroll-API, E-Rechnung, Anbindung des Abrechnungssystems (US-E21-001, US-E24-008, US-E22-005, US-E22-006) | Entscheidung des Auftraggebers 2026-11-14 (ADR-0020, ADR-0021); kein veränderter AGPL-Code, unveränderte AGPL-Dienste nur getrennt | Kontrollebene, Entwicklung |

**[E]** Regeln:
- Geheimnisse stehen in keinem Repository, auch nicht in internen. `ltq-instances` und `ltq-infra` enthalten nur Verweise auf OpenBao (ADR-0019). gitleaks prüft jeden Commit in allen Organisationen.
- Kundenspezifische Brandings liegen als Preset in `ltq-instances`; Rechte an Logos und Texten bleiben beim Kunden.
- Reale Kundendaten werden nie für Tests verwendet. Der Referenzdatensatz für Upgrade-Tests (US-E29-007) ist synthetisch und öffentlich.
- Dieses Planungsrepository wird mit Beginn von Phase 7 geteilt: öffentliche Teile (ADRs, Architektur, Stories) nach `ltq-docs`, Phase 3, Phase 4, Kostenmodelle und Auftraggeber-Entscheidungen nach `ltq-strategy`.

## 4 Lizenzen und Kompatibilität

### 4.1 Lizenz je Artefaktart

| Artefakt | Lizenz | Begründung |
|---|---|---|
| Moodle-Plugins und Theme, inkl. JavaScript, Templates, Sprachdateien | GPL-3.0-or-later | Plugins laufen im Prozess des Kerns und sind abgeleitete Werke; gleiche Lizenz wie der Kern [F, composer.json] (R-OS-01) |
| KI-Paket | GPL-3.0-or-later | wie oben (03-ki-erweiterungspunkte, Abschnitt 11) |
| Betriebsschicht (`ltq-operator`, Preset- und Export-Werkzeuge) | Apache-2.0 | Exit und Selbsthosting ohne Portal (R-OS-04, US-E20-006); Entscheidung des Auftraggebers (ADR-0020, ADR-0021) |
| SaaS-Portal und kaufmännische Dienste (Portal, Kontroll-API, Billing-Adapter, E-Rechnung) | intern, keine öffentliche Lizenz | Entscheidung des Auftraggebers 2026-11-14 (ADR-0020, ADR-0021) |
| Deployment-Artefakte (Helm, Compose, Container-Definitionen, CRD-Schemata) | Apache-2.0 | Kunden und Partner übernehmen sie in eigene Infrastruktur; Patentklausel; einseitig GPLv3-kompatibel [A] |
| Dokumentation | CC-BY-SA-4.0 | Weitergabe unter gleichen Bedingungen; einseitig kompatibel zu GPLv3 [A] |
| Code-Beispiele in der Dokumentation | CC0-1.0 | Kopieren in eigene Plugins ohne Namensnennungspflicht |
| Starter-Site-Inhalte, Referenzdaten, Manifeste, Advisories | CC0-1.0 | Kunden veröffentlichen geänderte Texte auf eigenen Seiten; eine Namensnennungspflicht wäre dort nicht erfüllbar |
| Schriften | OFL-1.1, nur als eigene Dateien | Schriften sind ein Aggregat neben dem Code, kein Bestandteil des Programms [A] |
| Marke und Logo von [PRODUKTNAME] | keine Lizenz | Markenrecht, Abschnitt 11.4 |

### 4.2 Kompatibilitätsregeln (Allowlist)

**[E]** Die Allowlist liegt als Datei in `ltq-ci` und wird gegen die SBOM jedes Artefakts geprüft. Klasse A darf ohne Rückfrage einfließen, Klasse B braucht eine dokumentierte Einzelfreigabe mit Begründung und Prüfer (US-E29-003 AK2), Klasse C bricht die Pipeline ab (US-E29-003 AK1). Die Einordnung beruht auf den Lizenzlisten von FSF und OSI und ist vor dem ersten Release juristisch zu bestätigen [A].

| Klasse | Lizenzen (SPDX) | Gilt für | Bedingung |
|---|---|---|---|
| A | GPL-3.0-or-later, GPL-3.0-only, GPL-2.0-or-later, LGPL-2.1-or-later, LGPL-3.0-or-later, MPL-2.0, Apache-2.0, MIT, MIT-0, BSD-2-Clause, BSD-3-Clause, ISC, 0BSD, Zlib, BSL-1.0, PSF-2.0, Unicode-3.0, X11, CC0-1.0 | Moodle-Komponenten, SaaS-Dienste, Werkzeuge | Lizenztext unter `LICENSES/`, Eintrag in `thirdpartylibs.xml` bzw. SBOM |
| B (SaaS-Schicht) | AGPL-3.0-or-later, AGPL-3.0-only | Portal, Kontroll-API, Operator, Werkzeuge | nur als unveränderter, getrennt betriebener Dienst; kein AGPL-Code im internen Portal oder im Apache-2.0-Operator (ADR-0021) |
| B | AGPL-3.0-* in Moodle-Komponenten, LGPL-2.1-only, EPL-2.0 mit GPL als Sekundärlizenz, Artistic-2.0, CC-BY-4.0 und CC-BY-SA-4.0 (Inhalte, Daten), OFL-1.1 (nur Schriftdateien), Unlicense | alle | Freigabe durch Lizenzverantwortliche; bei AGPL in Plugins Prüfung der Folgen für Betreiber |
| C | GPL-2.0-only, LGPL-2.0-only, EPL-1.0, CDDL-1.0, CDDL-1.1, BSD-4-Clause, PHP-3.0, PHP-3.01, JSON, SSPL-1.0, BUSL-1.1, Elastic-2.0, Commons Clause, alle CC-BY-NC-* und CC-BY-ND-*, proprietäre Lizenzen, Dateien ohne Lizenzangabe | alle | Abbruch, keine Ausnahme |

Sonderfälle **[E]**:
- **Kern-Bibliotheken mit Lizenz „PHP“ oder „GPL“ ohne Version** [F, public/lib/thirdpartylibs.xml] liegen im unveränderten Kern und sind nicht Gegenstand unserer Allowlist. Sie erscheinen in der Gesamt-SBOM mit der Zuordnung aus Abschnitt 6.3 und werden, falls nötig, upstream angesprochen.
- **Gebündelte Drittplugins (B nach ADR-0010)** durchlaufen dieselbe Prüfung als eigenes Artefakt. Ein Plugin, das einen Lizenzschlüssel oder einen proprietären Dienst als Pflicht voraussetzt, fällt in Klasse C (US-E29-003 AK4, R-OS-06).
- **Apache-2.0** ist nur mit GPLv3 kompatibel, nicht mit GPLv2 [A]. Das ist unkritisch, weil Kern und Suite GPL-3.0-or-later sind; bei Upstream-Beiträgen an Projekte unter GPL-2.0-only dürfen wir keinen Apache-2.0-Code einbringen.
- **Container-Images** sind Aggregate aus Betriebssystempaketen, Kern, Suite und Laufzeit. Sie bekommen keine Gesamtlizenz, sondern eine SBOM mit Lizenz je Paket.
- **KI-Modelle** gehören nicht zur Distribution; ihre Lizenzprüfung regelt 03-ki-erweiterungspunkte, Abschnitt 11 (OP-5.K06).
- **Assets aus dem Builder**, die Kunden hochladen, sind Kundendaten, nicht Teil der Distribution.

### 4.3 Pflichten bei Weitergabe

| Fall | Pflicht | Umsetzung **[E]** |
|---|---|---|
| SaaS-Betrieb | GPL verlangt keine Quellweitergabe ohne Verbreitung; AGPL verlangt Quellzugang für Nutzer des Netzwerkdienstes [A] | Theme, Plugins, Operator und Deployment-Artefakte sind öffentlich; das interne Portal enthält keinen AGPL-Code (ADR-0021). Portal und Instanz verlinken im Fußbereich auf „Quellcode und Lizenzen“ mit Version |
| Download von Plugin-Archiven | Lizenztext, Hinweise, Quellcode | Archiv enthält `LICENSES/`, `REUSE.toml`, `thirdpartylibs.xml`, Quellcode der Module neben `amd/build` |
| Container-Images (Selbsthosting, On-Premise) | Vollständiger korrespondierender Quellcode aller GPL-Bestandteile des Images, auch der Betriebssystempakete [A] | Je Release ein Quellpaket mit Dockerfile, Paketliste und Quellarchiven der Distribution, verlinkt aus der SBOM (R2 mit US-E20-006) |
| Offline-Paket On-Premise | wie Container-Images | Quellpaket wird in das signierte Offline-Paket gelegt (US-E23-012, R3) |
| THIRD-PARTY-NOTICES | Copyright-Hinweise aller Abhängigkeiten | aus der SBOM erzeugt, im Archiv und in der Administration verlinkt (US-E29-003 AK3) |

## 5 REUSE-Konzept

Ziel: `reuse lint` ist in jedem Repository konform, sonst blockiert der Merge (US-E29-001). Grundlage ist die REUSE-Spezifikation 3.x mit `REUSE.toml` [A].

### 5.1 Kopfzeilen je Dateityp

| Dateityp | Kopf **[E]** |
|---|---|
| PHP | Moodle-Lizenzkopf unverändert, danach im Datei-Docblock `@copyright 2026 Learnteq UG (haftungsbeschränkt)` und `@license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later`, zusätzlich die Zeilen `SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)` und `SPDX-License-Identifier: GPL-3.0-or-later` |
| Mustache | Lizenzkommentar wie im Kern [F, columns2.mustache] plus die beiden SPDX-Zeilen im selben Kommentar |
| JavaScript-Quellen (`amd/src`), SCSS | Blockkommentar mit Moodle-Hinweis und SPDX-Zeilen |
| Erzeugte Dateien (`amd/build/*.min.js`, Source Maps, kompiliertes CSS) | kein Kopf; Pfadmuster in `REUSE.toml` mit Lizenz und Hinweis „erzeugt aus amd/src“ |
| JSON, Bilder, Schriften, SVG-Sprites | Pfadmuster in `REUSE.toml` |
| Sprachdateien `lang/*/` | PHP-Kopf wie oben |
| Vendierte Bibliotheken | Originalkopf unverändert; `REUSE.toml` mit `precedence = "closest"` für den Bibliothekspfad, Eintrag in `thirdpartylibs.xml` |
| Python, Shell, YAML in Werkzeugen | nur SPDX-Zeilen, wie in diesem Repository bereits üblich |

Kopf für Beiträge Dritter: Wer eine Datei wesentlich ändert, darf eine eigene Zeile `SPDX-FileCopyrightText` ergänzen. Die CI erzwingt das nicht; die DCO-Zeile im Commit belegt die Herkunft (Abschnitt 11.2).

### 5.2 Ablage

- `LICENSES/` enthält genau die Lizenztexte, die im Repository vorkommen (`reuse download --all`).
- `thirdpartylibs.xml` führt im Feld `license` einen SPDX-Ausdruck (z. B. `MIT`, `Apache-2.0`, `GPL-3.0-or-later`) statt freier Namen. Dass das Moodle-Plugin-Verzeichnis und `core_component` SPDX-Werte annehmen, ist eine Annahme mit Spike [A].
- Eine Prüfung in `ltq-ci` gleicht `thirdpartylibs.xml`, `REUSE.toml` und die Lizenzangaben von Composer und npm ab. Abweichungen brechen die Pipeline ab.
- Für Schriften und Icons gilt zusätzlich `ADR-0014`, Punkt 9.

### 5.3 Prüfung im Release-Archiv

- `reuse lint` läuft im Repository und ein zweites Mal im entpackten Plugin-Archiv, weil Build-Schritte Dateien hinzufügen.
- Das Archiv enthält `LICENSES/` und `REUSE.toml`. Ob der Plugin-Validator des Moodle-Verzeichnisses zusätzliche Dateien im Wurzelverzeichnis akzeptiert, wird im Spike mit `local_ltqexample` geprüft [A].
- REUSE-Konformität ist Teil der Definition of Done (R-DOD-04).

## 6 SBOM- und Lieferketten-Werkzeugkette

### 6.1 Ablauf

```mermaid
flowchart LR
  src["Repository mit Tag"] --> build["Build: Plugin-Archiv, Image"]
  build --> cyc["SBOM je Artefakt: cyclonedx-php-composer, cyclonedx-npm, Konverter thirdpartylibs.xml"]
  build --> syft["Syft: SBOM je Image"]
  build --> scan["ScanCode: Lizenzen vendierter Dateien, Schriften, Assets"]
  cyc --> merge["cyclonedx-cli: zusammenführen, validieren"]
  syft --> merge
  scan --> policy["Lizenz-Allowlist und REUSE-Abgleich"]
  merge --> policy
  policy -->|"Klasse C"| stop["Abbruch"]
  policy -->|"bestanden"| vuln["OSV-Scanner, Grype: Schwachstellen, Offline-Datenbank"]
  vuln -->|"CVSS ab 7,0"| stop
  vuln --> sign["Signatur und Attestierung: cosign"]
  sign --> pub["Veröffentlichung: Release, Registry, ltq-distribution"]
  pub --> dt["Dependency-Track: täglicher Abgleich ausgerollter Releases"]
  dt --> inv["Versionsmatrix der Instanzen (US-E23-006)"]
  dt --> tick["Ticket bei neuem Befund"]
```

### 6.2 Werkzeuge

Lizenzangaben an der Lizenzdatei des jeweiligen Repositorys geprüft (Abruf 2026-11-19, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 1.2); ScanCode bestätigt sie je aufgenommener Version.

| Aufgabe | Werkzeug | Lizenz (geprüft) | Einsatz |
|---|---|---|---|
| SBOM PHP | cyclonedx-php-composer | Apache-2.0 | je Plugin mit `composer.json` |
| SBOM JavaScript | cyclonedx-npm | Apache-2.0 | Theme, Builder, Komponenten mit npm-Abhängigkeiten |
| SBOM Images, Verzeichnisse | Syft | Apache-2.0 | Images (Betriebssystempakete, Kern, Suite) |
| Zusammenführen, Validieren, Umwandeln | cyclonedx-cli | Apache-2.0 | Gesamt-SBOM der Distribution; SPDX-2.3-Ausgabe auf Anfrage |
| Lizenzerkennung im Dateibestand | ScanCode Toolkit | Apache-2.0 (Lizenzdaten CC-BY-4.0) | vendierte Bibliotheken, Schriften, Bilder, Kern-`thirdpartylibs` |
| REUSE-Prüfung | REUSE-Tool | GPL-3.0-or-later (Paketangabe: Apache-2.0 AND CC0-1.0 AND CC-BY-SA-4.0 AND GPL-3.0-or-later) | jedes Repository und jedes Archiv |
| Lizenzrichtlinie | eigene Prüfung in `ltq-ci` über CycloneDX-Lizenzfelder; OSS Review Toolkit (Apache-2.0) als Ausbaustufe | GPL-3.0-or-later | Allowlist aus Abschnitt 4.2 |
| Schwachstellen in Abhängigkeiten | OSV-Scanner, Grype; `composer audit`, `npm audit` | Apache-2.0, Apache-2.0, MIT, Artistic-2.0 | Merge und Release |
| Images | Trivy (in Harbor, ADR-0019) | Apache-2.0 | Build und täglich im Betrieb |
| SBOM-Ablage, Dauerüberwachung | OWASP Dependency-Track | Apache-2.0 | alle veröffentlichten Releases |
| Signatur | cosign | Apache-2.0 | Images, Archive, SBOM-Attestierung |
| Durchsetzung im Cluster | Kyverno (ADR-0019) | Apache-2.0 | nur signierte Images (US-E29-011 AK1) |

### 6.3 Inhalt, Format, Ablage

- **Format [E]:** CycloneDX JSON, mindestens Version 1.5 (US-E29-002 AK1), mit `licenses` als SPDX-Ausdruck, `purl` je Komponente und Hashwerten. SPDX 2.3 nur als Exportformat.
- **Ebenen:** SBOM je Plugin-Archiv, je Image und je Distribution. Die Distributions-SBOM verweist auf die Einzel-SBOMs und enthält zusätzlich Kern-Version, Moodle-Drittbibliotheken und gebündelte Drittplugins (US-E29-002 AK2).
- **Kern-Bibliotheken:** Ein Konverter in `ltq-ci` liest `thirdpartylibs.xml` des Kerns und der Plugins, bildet die freien Lizenznamen über eine gepflegte Zuordnungstabelle auf SPDX ab (z. B. „Apache“ auf `Apache-2.0` nach Prüfung der Bibliothek) und markiert nicht eindeutig zuordenbare Einträge als `NOASSERTION` mit Ticket.
- **Ablage:** am Release als Asset, im Image als Attestierung (cosign), in `ltq-distribution` je Release und in Dependency-Track.
- **Datenhaltung [E]:** Schwachstellendatenbanken (OSV, Grype, Trivy) werden gespiegelt und offline genutzt. SBOMs werden nie an externe Dienste hochgeladen. Abfragen an öffentliche Datenbanken übertragen nur Paketnamen und Versionen, keine Kundendaten.
- **Abgleich:** Dependency-Track kennt je Instanz die ausgerollte Distribution aus der Versionsmatrix. Neue CVEs ergeben innerhalb von 24 h die Liste betroffener Releases und Instanzen (US-E29-002 AK3).
- **VEX (R2):** Für nicht ausnutzbare Befunde entstehen CycloneDX-VEX-Aussagen, damit Kunden nicht wiederholt nachfragen.

### 6.4 Signatur und Herkunft

- **[E]** cosign mit eigenem Schlüsselpaar in OpenBao (Transit), kein schlüsselloser Modus mit öffentlicher Infrastruktur außerhalb der EU. Öffentlicher Schlüssel in jedem Repository unter `SECURITY.md` und in `ltq-distribution`.
- Plugin-Archive erhalten SHA-256-Prüfsummen und eine Signatur; reproduzierbare Archive (gleiche Zeitstempel, sortierte Einträge) sind Ziel für R2 (US-E29-011 AK2).
- Provenienz nach SLSA als Attestierung ab R2 (US-E29-011). Der Aufwand für die Signatur steht in SaaS und Betrieb, Abschnitt 15.2.

## 7 Security-Architektur

### 7.1 ASVS-L2-Mapping

**[E]** Maßstab ist OWASP ASVS 5.0.0 (Mai 2025), Level 2 [belegt: Repository OWASP/ASVS, Tag v5.0.0_release, Pfade 5.0/en und 5.0/mappings/mapping_v4.0.3_to_v5.0.0.yml; [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 5]. US-E19-001 AK2 nannte ursprünglich die Kapitel nach ASVS 4.0.3 (V2 Authentifizierung, V3 Sitzung, V4 Zugriff, V5 Validierung) und nennt inzwischen die entsprechenden Kapitel V6, V7, V8 sowie V1 und V2 nach ASVS 5.0 (OP-5.SP-10, erledigt); diese Kapitel sind release-blockierend. Die offizielle Abbildung ist nicht eins zu eins: Einzelne frühere Anforderungen liegen jetzt u. a. in V3, V11, V13 oder V15; die Matrix führt die Herkunft je Anforderung über die Mapping-Datei. Die Matrix führt je Anforderung den Status erfüllt, nicht anwendbar mit Begründung oder offen mit Ticket (US-E19-001 AK1) und wird je Release als PDF im Portal bereitgestellt (AK3).

| Kapitel (ASVS 5.0) | Kern liefert | Theme und Suite | SaaS-Schicht | Nachweis |
|---|---|---|---|---|
| V1 Kodierung und Bereinigung | HTML Purifier [F, public/lib/htmlpurifier], `format_text`, Mustache-Escaping [A] | keine dreifachen Mustache-Klammern für Nutzereingaben ohne Bereinigung; nur DML mit Platzhaltern (US-E19-003 AK3); Builder speichert kein HTML (ADR-0015) | Portal: Templating mit automatischem Escaping | statische Prüfung, Unit-Tests |
| V2 Validierung und Geschäftslogik | Parametertypen der Kern-API [A] | JSON Schema für Builder und Presets; Größen- und Tiefenlimits | serverseitige Preisberechnung, Paketvalidierung | Tests je Endpunkt |
| V3 Sicherheit im Web-Frontend | `cookiesecure`, `allowframembedding` [F] | kein Inline-Skript im Eigencode (US-E19-002 AK1) | CSP und Kopfzeilen am Gateway (Abschnitt 7.2) | CSP-Prüfung der Referenzseiten (US-E19-002 AK2) |
| V4 API und Web Services | externe Funktionen mit Capability-Deklaration [A] | Capability und Kontext in jeder Funktion (US-E19-003 AK2), Feldprofile (US-E28-004) | OpenAPI 3.1, Scopes, Autorisierung je Partner-ID (ADR-0020) | Autorisierungstests |
| V5 Dateiverarbeitung | File API, Antivirus-Prüfung [F, check/environment/antivirus.php] | Typprüfung, SVG-Bereinigung, ZIP-Limits (Abschnitt 8) | ClamAV als eigener Dienst [A] | Tests mit präparierten Dateien |
| V6 Authentifizierung | `tool_mfa`, Passwortrichtlinie, `lockoutthreshold`, Pepper [F] | `factor_ltqrecovery`, SSO-Assistent | MFA Pflicht für Portal und Betrieb (Keycloak, ADR-0020) | Preset prüft MFA für Admin-Rollen |
| V7 Sitzungsverwaltung | Sitzungen über Redis-Protokoll [F, config-dist.php] | Prüfungsmodus mit Sitzungsschutz (US-E06-016) | Sitzungsende bei Widerruf von Support-Zugängen (US-E24-007 AK2) | Tests |
| V8 Autorisierung | Capabilities und Kontexte | Freigaben nach ADR-0007, Rechte des Builders (ADR-0015) | Mandantentrennung in der Kontrollebene | Rechte-Matrix je Komponente |
| V9 Eigenständige Token | JWT für LTI 1.3 [A] | signierte Presets, Vorschau-Token des Builders (Abschnitt 8.3) | Instanz-Token der Kapazitäts-API | Tests |
| V10 OAuth und OIDC | `auth_oauth2` [A] | SSO-Assistent | Keycloak | Konfigurationsprüfung |
| V11 Kryptografie | `\core\encryption` mit libsodium [F] | keine eigene Kryptografie, nur Kern-API | Verschlüsselung von Volumes und Backups (US-E19-008 AK3) | Konfigurationsprüfung |
| V12 Sichere Kommunikation | `sslproxy`, `reverseproxy` [F, config-dist.php] | keine | TLS 1.2 oder höher, intern TLS (US-E19-008 AK2) | TLS-Test je Welle |
| V13 Konfiguration | `preventexecpath`, `disableupdateautodeploy`, Check API [F] | Preset „souverän“, Sperrliste im Preset-Import | schreibgeschütztes Code-Dateisystem, Geheimnisse aus OpenBao | Check API im Monitoring |
| V14 Datenschutz | Privacy API, `tool_dataprivacy` [F] | Provider je Komponente (Abschnitt 9) | Löschkonzept, Datensparsamkeit in Logs | Provider-Tests, Löschprotokolle |
| V15 Sichere Programmierung und Architektur | keine | Clean Core, Abhängigkeitsrichtung (ADR-0011), SBOM | Lieferkette (Abschnitt 6) | SBOM, Bedrohungsmodell |
| V16 Sicherheitsprotokollierung und Fehlerbehandlung | Logstore, Konfigurationsprotokoll | Security-Log in `local_ltqaudit` (US-E19-010) | zentrale Logs (US-E23-008), Hash-Verkettung (US-E25-010, R2) | Log-Prüfung |
| V17 WebRTC | keine | keine | BigBlueButton als eigener Dienst, eigenes Bedrohungsmodell | nicht anwendbar für die Instanz |

### 7.2 Content Security Policy und Kopfzeilen

Fakten: Der Kern erzeugt in 5.0 bis main Inline-Skripte ohne Nonce, darunter `M.cfg` mit dem sitzungsabhängigen `sesskey` [F, page_requirements_manager.php]. Er bietet keine CSP-Einstellung [F, admin/settings/security.php]. Eine Policy mit Hashes ist deshalb nicht möglich (Inhalte ändern sich je Anfrage), eine Policy mit Nonce nicht ohne Kernänderung.

**[E]** Entscheidung in zwei Stufen:
1. **Eigencode ist CSP-streng:** 0 Inline-Skripte, Inline-Eventhandler, `javascript:`-URLs und `style`-Attribute in Ausgaben von Theme und Suite, geprüft in CI (US-E19-002 AK1). Damit ist der Eigencode bereit für eine Policy ohne `'unsafe-inline'`.
2. **Ausgelieferte Policy (MVP):** am Gateway je Instanz, gleich für SaaS und Selbsthosting (Beispielkonfiguration in `ltq-deploy`):

```text
Content-Security-Policy:
  default-src 'self';
  script-src 'self' 'unsafe-inline';
  style-src 'self' 'unsafe-inline';
  img-src 'self' data: blob:;
  font-src 'self';
  connect-src 'self';
  media-src 'self' blob:;
  frame-src 'self' <freigegebene Einbettungsquellen der Instanz>;
  worker-src 'self' blob:;
  object-src 'none';
  base-uri 'self';
  form-action 'self' <Identitätsanbieter der Instanz>;
  frame-ancestors <Mandantenkonfiguration, Standard 'self'>;
  upgrade-insecure-requests;
  report-to csp-endpoint
```

- Die Ausnahmen `'unsafe-inline'` für Skripte und Stile sind Kern-Ursachen und stehen mit Fundstelle in einer versionierten Ausnahmeliste (US-E19-002 AK3). Ob der Kern zusätzlich `'unsafe-eval'` braucht, misst ein Lauf im Modus `Content-Security-Policy-Report-Only` über alle 30 Referenzseiten [A].
- Parallel läuft eine strenge Zielrichtlinie im Report-Only-Modus (`script-src 'self'` ohne Inline), damit Fortschritte im Kern sichtbar werden.
- Der Operator erzeugt `frame-src`, `form-action` und `frame-ancestors` aus der Instanzkonfiguration (BigBlueButton-Pool, LTI-Werkzeuge, Identitätsanbieter, Einbettung durch Kundenportale).
- Das Inline-Skript des Kern-Farbmodus wird im SaaS über `$CFG->hooks_callback_overrides` abgeschaltet (ADR-0014, Punkt 6). Damit ist OP-5.T04 beantwortet: weder Hash noch Nonce ist auf 5.0 bis 5.3 möglich.
- **Upstream:** Vorschlag an Moodle HQ für eine Nonce je Anfrage in `page_requirements_manager` und einen Hook zum Auslesen für Kopfzeilen (OP-5.SP-03). Sobald ein Kernstand das bietet, schaltet die Kompatibilitätsschicht auf `script-src 'self' 'nonce-…'` um.

Weitere Kopfzeilen am Gateway **[E]**:

| Kopfzeile | Wert | Hinweis |
|---|---|---|
| Strict-Transport-Security | `max-age=31536000; includeSubDomains` für Learnteq-Domains | Kundendomains erst nach Validierung (US-E21-005), ohne `preload` |
| X-Content-Type-Options | `nosniff` | |
| Referrer-Policy | `strict-origin-when-cross-origin` | |
| Permissions-Policy | `geolocation=(), camera=(), microphone=(), payment=(), usb=()` | Kamera und Mikrofon laufen über BigBlueButton auf eigener Domain [A] |
| Cross-Origin-Opener-Policy | `same-origin-allow-popups` | Anmeldung über Identitätsanbieter in Pop-ups bleibt möglich [A] |
| Cache-Control für angemeldete Seiten | `no-store` | setzt der Kern auf Seiten mit Sitzung [A], das Gateway überschreibt nicht |
| Server, X-Powered-By | entfernt | ADR-0020 und 04-saas-und-betrieb, Abschnitt 4.4 |

### 7.3 Geheimnisse

**[E]**, abgestimmt mit ADR-0019 und 04-saas-und-betrieb, Abschnitt 4.4:

| Geheimnis | Ablage | Erzeugung und Rotation | Zugriff |
|---|---|---|---|
| Datenbank-, Valkey-, Bucket-Zugang je Instanz | OpenBao, Auslieferung über External Secrets | Operator bei Provisionierung; Rotation jährlich und bei Verdacht | nur Pods der Instanz |
| Schlüssel von `\core\encryption` | OpenBao, eingehängt als `secretdataroot`; `nokeygeneration = true` [F] | einmalig je Instanz, keine automatische Rotation (verschlüsselte Werte hängen daran) [A] | nur Pods der Instanz |
| `passwordpeppers` | OpenBao, in `config.php` aus der Umgebung | je Instanz; neuer Pepper mit höherem Index, alte bleiben bis zur Umstellung [F, config-dist.php] | nur Pods der Instanz |
| Web-Service-Token des Dienstkontos der Kontrollebene | OpenBao | je Instanz, Rotation alle 90 Tage, Rolle mit minimalen Capabilities | Operator |
| Signaturschlüssel (cosign, Presets) | OpenBao Transit | Rotation alle 2 Jahre, Widerrufsliste in `ltq-distribution` | Release-Pipeline |
| OpenPGP-Schlüssel für security.txt und Meldungen | Security-Team, Smartcard oder OpenBao | jährliche Verlängerung | Security-Team |
| Backup-Schlüssel (restic, S3) | OpenBao in RZ 1 plus versiegelte Kopie offline | getrennt von den Daten (US-E19-008 AK3) | Backup-Jobs, Notfallprozess |

Regeln: Kein Geheimnis in Git, Images, Presets (ADR-0013) oder Logs. gitleaks läuft bei jedem Push; ein Fund sperrt den Merge und löst Rotation aus, auch wenn der Commit verworfen wird.

### 7.4 Härtung jeder Instanz über config.php

**[E]** Der Operator setzt in jeder SaaS-Instanz und das Helm-Chart als Standard beim Selbsthosting:

| Einstellung | Wert | Wirkung | Beleg |
|---|---|---|---|
| `preventexecpath` | `true` | Admins können keine Programmpfade über die Oberfläche setzen; schließt einen Weg zur Codeausführung durch Kunden-Admins | [F] config-dist.php |
| `disableupdateautodeploy` | `true` | keine Plugin-Installation über die Oberfläche (Won't: Laufzeit-Installation) | [F] config-dist.php |
| `disableupdatenotifications` | `true` | keine Update-Abfragen an externe Server; Updates nur über Wellen | [F] config-dist.php |
| `curlsecurityblockedhosts` | Cluster-, Dienst- und Metadatennetze, Kontrollebene | Schutz gegen Server-Side Request Forgery zusätzlich zum Egress-Proxy | [F] admin/settings/security.php |
| `forced_plugin_settings` | Kern-KI gesperrt (ADR-0006), `filter_mathjaxloader` mit lokaler Quelle, `logstore_standard/loglifetime = 365`, BigBlueButton-Ziel (04-saas-und-betrieb, Abschnitt 4.5) | Paketsperren und Datensparsamkeit, die Kunden-Admins nicht ändern können | [F] config-dist.php |
| `cookiesecure` | `true` | Cookies nur über TLS | [F] admin/settings/security.php |
| Push-Benachrichtigungen der App | abgeschaltet, bis OP-5.SP-07 entschieden ist | kein Datenfluss an `messages.moodle.net` | [F] airnotifier/classes/manager.php |
| Debug-Ausgabe | aus, erzwungen | keine Stacktraces an Nutzer | [F] check/environment/displayerrors.php |

### 7.5 Schwachstellenmanagement

| Ebene | Werkzeug (Lizenzen geprüft, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 1.2) | Zeitpunkt | Schwelle **[E]** | Story |
|---|---|---|---|---|
| Eigener PHP-Code | moodle-cs über PHP_CodeSniffer (GPL-2.0-or-later laut `composer.json` von moodle-cs, BSD-3-Clause), PHPStan (MIT), Psalm mit Taint-Analyse (MIT), eigene Regeln in `ltq-ci` | jeder Merge Request | jeder Befund der Taint-Analyse blockiert | US-E19-003, US-E19-005 |
| Eigener JavaScript-Code | ESLint mit Kernregeln und Regel gegen Inline-Skripte (MIT) | jeder Merge Request | blockierend | US-E19-002 |
| Geheimnisse | gitleaks (MIT) | jeder Push, alle Organisationen | blockierend | |
| Abhängigkeiten | OSV-Scanner, Grype, `composer audit`, `npm audit` | Merge, Release, täglich über Dependency-Track | CVSS ab 7,0 blockiert den Merge (US-E19-005 AK1) | US-E19-005, US-E29-002 |
| Images | Trivy in Harbor | Build und täglich | neuer kritischer Befund: Ticket in 24 h (US-E19-005 AK2) | US-E19-005 |
| Laufende Instanz | OWASP ZAP (Apache-2.0) mit Anmeldeskript für Moodle | wöchentlich auf Staging je Release | 0 High ohne Risikoakzeptanz (US-E19-005 AK3) | US-E19-005 |
| Kern und Drittplugins | Moodle Security Advisories, Hinweise der Maintainer | laufend | Bewertung in 2 Werktagen | OP-2.05 |
| Extern | Penetrationstest durch unabhängigen Dienstleister | jährlich ab R2 | High und Critical in 30 Tagen behoben (US-E19-011 AK2) | US-E19-011 |

Bewertung nach CVSS 4.0 [A], ergänzt um die Ausnutzbarkeit im Betrieb (z. B. nur mit Admin-Rechten). Behebungsfristen **[E]**:

| Schweregrad | SaaS ausgerollt | Release für Selbsthosting |
|---|---|---|
| Kritisch (ab 9,0) | 7 Tage (US-E19-004 AK3) | 7 Tage |
| Hoch (7,0 bis 8,9) | 30 Tage | 30 Tage |
| Mittel | nächstes reguläres Release, höchstens 90 Tage | ebenso |
| Niedrig | nach Planung | nach Planung |

Gebündelte Drittplugins: Bei einer ungepatchten Schwachstelle schaltet das Preset das Plugin über den Kernschalter ab oder nimmt es aus der Distribution, bis upstream behoben ist. Ein Fork bleibt ausgeschlossen (ADR-0010).

### 7.6 security.txt und Responsible Disclosure

**[E]**
- **security.txt** nach RFC 9116 [A] unter `/.well-known/security.txt` für jede Instanz, jede Kundendomain und die Produktwebsite, ausgeliefert vom Gateway (Route aus 04-saas-und-betrieb, Abschnitt 4.4). Felder: `Contact` (E-Mail-Adresse und Meldeformular), `Expires` (höchstens 12 Monate, automatisch erneuert), `Encryption` (OpenPGP-Schlüssel), `Policy`, `Acknowledgments`, `Preferred-Languages: de, en`, `Canonical`. Die Datei ist OpenPGP-signiert (US-E19-004 AK1).
- **Partnerinstanzen:** Der Kontakt nennt eine neutrale Sicherheitsadresse des Betreibers ohne Learnteq-Bezug in der Domain, damit White-Label erhalten bleibt (US-E24-003 AK2). Entscheidung zur Domain: OP-5.SP-05.
- **Richtlinie (Policy):** Geltungsbereich (Instanzen, Portal, Repositories), Safe-Harbor-Zusage für Forschung in gutem Glauben, ausgeschlossene Tests (Last, Social Engineering, Daten anderer Kunden), Fristen: Eingangsbestätigung in 2 Werktagen, Ersteinschätzung in 5 Werktagen (US-E19-004 AK2), koordinierte Veröffentlichung nach Behebung, spätestens nach 90 Tagen in Absprache.
- **Weiterleitung:** Kernlücken gehen über das Meldeformular von Moodle [F, .github/SECURITY.md], Lücken in gebündelten Drittplugins vertraulich an den Maintainer. Bis zur Behebung nur Abhilfen über Konfiguration, Gateway-Regeln oder Abschalten.
- **Advisories:** als CSAF-2.0-Dokument [A] in `ltq-advisories`, menschenlesbar in der Doku, Hinweis an Kunden im Portal. CVE-Kennungen über eine CVE-Vergabestelle; ob Learnteq selbst Vergabestelle wird, entscheidet sich nach dem ersten Betriebsjahr (OP-5.SP-08).
- **Meldepflichten:** Der Cyber Resilience Act sieht Meldepflichten für aktiv ausgenutzte Schwachstellen vor, die nach unserer Kenntnis ab September 2026 gelten [A]. Ob Learnteq für die herunterladbare Distribution als Hersteller gilt und ob NIS2 für den SaaS-Betrieb greift, prüft die Rechtsprüfung (OP-5.SP-01). Bis dahin wird der Prozess so ausgelegt, dass eine Frühwarnung binnen 24 h möglich ist.

## 8 Bedrohungsmodell (STRIDE)

### 8.1 Methode

- Kategorien: Spoofing (S), Tampering (T), Repudiation (R), Information Disclosure (I), Denial of Service (D), Elevation of Privilege (E).
- Risiko vor Maßnahmen als Produkt aus Eintrittswahrscheinlichkeit und Auswirkung, je 1 bis 3; Restrisiko nach Maßnahmen als niedrig, mittel oder hoch.
- Maßnahmen mit Bezug auf vorhandene Stories oder ADRs; neue Anforderungen tragen die Kennung **N** und sind in Abschnitt 8.9 gesammelt.
- Die Modelle werden bei jeder Änderung eines Einstiegspunkts aktualisiert (Gate G2, Abschnitt 10). Details mit Ausnutzungswegen liegen in `ltq-security`.

### 8.2 Datenflüsse in der Instanz

```mermaid
flowchart LR
  subgraph EXT["Außerhalb, nicht vertrauenswürdig"]
    anon["Anonyme Besucher"]
    user["Angemeldete Nutzende"]
    editor["Redaktion mit Builder-Rechten"]
    admin["Kunden-Admin"]
    file["Preset-Datei, Builder-ZIP"]
  end
  subgraph GW["Grenze 1: Gateway mit TLS, CSP, Ratenbegrenzung"]
    gw["Gateway"]
  end
  subgraph INST["Grenze 2: Instanz-Namespace"]
    web["Moodle Web-Pod: Kern, Theme, Suite"]
    prev["Vorschau des Builders, eigener Ursprung"]
    cli["CLI-Job: tool_ltqpresets"]
    db[("PostgreSQL der Instanz")]
    muc[("Valkey: Sitzungen, MUC")]
    md[("moodledata")]
  end
  subgraph CTRL["Grenze 3: Kontrollebene"]
    opr["Operator"]
  end
  anon --> gw
  user --> gw
  editor --> gw
  admin --> gw
  file -->|"Upload"| gw
  gw --> web
  gw --> prev
  web --> db
  web --> muc
  web --> md
  prev -->|"nur lesend, Vorschau-Token"| web
  opr -->|"signiertes Paket-Preset"| cli
  cli --> db
```

### 8.3 Builder (`local_ltqbuilder`)

| Nr. | Kat. | Bedrohung | Risiko | Maßnahmen | Rest |
|---|---|---|---|---|---|
| B1 | S | Übernahme einer Redaktionssitzung, Veröffentlichung manipulierter Startseite | 2 x 3 | MFA für Rollen mit `local/ltqbuilder:publish` (N1), sesskey, Sitzungsablauf | niedrig |
| B2 | T | Gespeichertes XSS über Rich-Text-Felder oder Blockattribute | 3 x 3 | kein gespeichertes HTML außer bereinigtem Rich-Text, Werte nur aus Aufzählungen (ADR-0015), Ausgabe über Mustache mit Escaping, CSP | mittel (wegen `'unsafe-inline'` im Kern) |
| B3 | T | Seiten-JSON per Web Service an der Schemaprüfung vorbei | 2 x 3 | Schemaprüfung serverseitig bei jedem Speichern, nicht nur im Editor; Typprüfung je Blocktyp | niedrig |
| B4 | T | Builder-ZIP beim Import: Pfadmanipulation, ZIP-Bombe, aktive Inhalte in SVG | 2 x 3 | Pfade normalisieren, nur Allowlist von Dateitypen, Grenzen für Größe, Dateizahl und Entpackungsfaktor, SVG-Bereinigung, Import nur mit `:managetemplates` (N2) | niedrig |
| B5 | R | Bestreiten einer Veröffentlichung | 2 x 2 | unveränderliche Revisionen mit Urheber, Kern-Ereignis je Veröffentlichung, Security-Log (US-E19-010) | niedrig |
| B6 | I | Zwischengespeicherte Seitenvariante einer Rolle wird einer anderen Rolle ausgeliefert | 2 x 3 | Cache-Schlüssel mit Sichtbarkeitsvariante (ADR-0015), keine personenbezogenen Inhalte im Seiten-Cache, dynamische Blöcke mit Rechteprüfung je Anfrage, Test mit zwei Rollen (N3) | niedrig |
| B7 | I | Vorschau „Ansicht als Rolle“ zeigt Daten, die die Redaktion nicht sehen darf | 2 x 2 | Vorschau rendert dynamische Blöcke mit Beispieldaten statt echten Daten (N4) | niedrig |
| B8 | E | Vorschau-`iframe` mit `allow-scripts` und `allow-same-origin` hebt die Sandbox auf | 2 x 3 | Vorschau ohne `allow-same-origin`, ausgeliefert über eine Vorschau-URL mit kurzlebigem, an Seite und Revision gebundenem Token; `postMessage` mit Herkunftsprüfung (N5, Annahme mit Spike) | niedrig |
| B9 | E | Kategorie-Redaktion bearbeitet Seiten außerhalb ihres Kontexts | 2 x 2 | Capability-Prüfung im Kontext der Seite bei jeder Aktion, Tests je Kontextebene | niedrig |
| B10 | D | Sehr große Dokumente oder tief verschachtelte Blöcke verlangsamen Rendering | 2 x 2 | Grenzen für Dokumentgröße, Blockzahl und Tiefe; Render-Cache; Budget-Regel (ADR-0015, Punkt 9) | niedrig |
| B11 | T | Fremdes Plugin registriert einen Blocktyp mit unsicherem Template | 1 x 3 | nur installierte Plugins (keine Laufzeit-Installation), Registrierung verlangt Capability (ADR-0016), Security-Review für Suite-Plugins | niedrig |
| B12 | I | Einbettungsblock lädt Inhalte externer Anbieter ohne Einwilligung | 2 x 2 | nur freigegebene Quellen, Zwei-Klick-Lösung (US-E19-007), `frame-src` aus Instanzkonfiguration | niedrig |

### 8.4 Steuerkonsole (`local_ltqconsole`)

| Nr. | Kat. | Bedrohung | Risiko | Maßnahmen | Rest |
|---|---|---|---|---|---|
| K1 | S | Übernahme eines Admin-Kontos | 2 x 3 | MFA für Site-Admins als Preset-Pflicht (N1), Sperre nach Fehlversuchen (`lockoutthreshold` [F]) | niedrig |
| K2 | T | CSRF auf Flag-Änderung | 2 x 2 | sesskey an jeder Aktion (US-E19-003 AK1) | niedrig |
| K3 | E | Kunden-Admin hebt Paketsperren oder die Sperre der Kern-KI auf | 3 x 3 | Sperren über `forced_plugin_settings` in `config.php`, nicht in der Datenbank (ADR-0013, ADR-0006); Operator prüft nach jedem Update | niedrig |
| K4 | E | Kunden-Admin setzt Programmpfade und erreicht Codeausführung | 2 x 3 | `preventexecpath = true` [F]; schreibgeschütztes Code-Dateisystem | niedrig |
| K5 | T | Freigabe nach ADR-0007 ohne Rechtsgrundlage oder durch Unbefugte | 2 x 3 | eigene Capability, Pflichtfelder Rechtsgrundlage, Datum, Verantwortlicher; optional Vier-Augen-Freigabe je Instanz (N6) | niedrig |
| K6 | R | Bestreiten einer Konfigurationsänderung | 2 x 2 | Kern-Konfigurationsprotokoll, Ereignis je Änderung (US-E14-011), Security-Log | niedrig |
| K7 | I | Einstellungssuche oder Integrationsstatus zeigen Passwörter, interne Hosts oder Fehlermeldungen | 2 x 2 | Passwortfelder maskiert, Statusdetails nur mit Capability, keine Stacktraces | niedrig |
| K8 | D | Massenänderung von Flags löst Neubau von Caches und Theme auf allen Pods aus | 1 x 2 | Ratenbegrenzung der Neubauten, Ausführung als Adhoc-Task | niedrig |
| K9 | I | Ereignis-Katalog oder Erweiterungsübersicht verraten installierte Komponenten an Nichtberechtigte | 1 x 1 | nur mit Admin-Capability | niedrig |

### 8.5 Presets-Import (`tool_ltqpresets`)

| Nr. | Kat. | Bedrohung | Risiko | Maßnahmen | Rest |
|---|---|---|---|---|---|
| P1 | S | Gefälschtes Paket-Preset ändert Paketumfang | 2 x 3 | Paket-Presets der Kontrollebene mit Ed25519 signiert, CLI prüft im SaaS mit `--require-signature` (N7) | niedrig |
| P2 | T | Preset setzt sicherheitskritische Einstellungen (Programmpfade, `curlsecurityblockedhosts` leer, Authentifizierungsquellen, `allowframembedding`) | 3 x 3 | Sperrliste nicht importierbarer Einstellungen, die nur in `config.php` gesetzt werden dürfen (N8); Differenzanzeige vor dem Anwenden | niedrig |
| P3 | T | Eigenes SCSS im Preset liest über `@import` Dateien vom Server oder lädt externe Quellen | 2 x 3 | SCSS-Validierung ohne `@import` außerhalb des Themes, ohne externe `url()`; Staging-Kompilierung (ADR-0014, US-E12-015) (N9) | niedrig |
| P4 | I | Export enthält Geheimnisse | 2 x 3 | Passwort-Einstellungen über den Einstellungsbaum ausgeschlossen, Sperrliste (ADR-0013); zusätzlich Mustererkennung für Schlüssel vor dem Download (N10) | niedrig |
| P5 | D | Sehr große oder tief verschachtelte JSON-Datei | 2 x 2 | Größen- und Tiefenlimit vor dem Parsen | niedrig |
| P6 | E | CLI läuft mit mehr Rechten als nötig | 1 x 3 | Ausführung als Web-Nutzer im Pod, keine Root-Rechte, nur über den Operator (ADR-0013) | niedrig |
| P7 | R | Unklar, wer ein Preset angewendet hat | 2 x 2 | Protokoll mit Akteur oder Dienstkonto, Prüfsumme der Datei, Ereignis je Änderung | niedrig |
| P8 | T | Preset verweist über `idnumber` auf fremde Kategorien und überschreibt Flags | 1 x 2 | Plan als Differenz mit Bestätigung, Trockenlauf (`--dry-run`) | niedrig |

### 8.6 Datenflüsse der Plattform

```mermaid
flowchart LR
  subgraph EXT["Außerhalb"]
    kunde["Kundin im Portal"]
    partner["Partner, Partner-API"]
    pay["Zahlungsanbieter EU"]
    forsch["Sicherheitsforschende"]
  end
  subgraph CP["Grenze A: Kontrollebene"]
    portal["Portal und Kontroll-API"]
    kc["Keycloak mit MFA"]
    bill["Billing und E-Rechnung"]
    git[("ltq-instances in Forgejo")]
    argo["Argo CD"]
    opr["ltq-operator"]
    bao[("OpenBao")]
  end
  subgraph CL["Grenze B: Produktionscluster"]
    nsA["Namespace Instanz A"]
    nsB["Namespace Instanz B"]
    obs["Monitoring und Logs mit Mandantenkennung"]
  end
  subgraph RZ2["Grenze C: RZ 2"]
    bkp[("Backups mit Object Lock")]
  end
  kunde --> kc
  partner --> kc
  kc --> portal
  pay -->|"signierte Webhooks"| bill
  portal --> bill
  portal -->|"Commit LtqInstance"| git
  git --> argo
  argo --> opr
  opr --> bao
  opr --> nsA
  opr --> nsB
  nsA --> obs
  nsB --> obs
  nsA --> bkp
  nsB --> bkp
  forsch -->|"security.txt"| portal
```

### 8.7 Portal und Kontroll-API

| Nr. | Kat. | Bedrohung | Risiko | Maßnahmen | Rest |
|---|---|---|---|---|---|
| O1 | S | Kontoübernahme durch Credential Stuffing | 3 x 3 | MFA Pflicht (TOTP oder WebAuthn), Ratenbegrenzung, Benachrichtigung bei neuer Anmeldung | niedrig |
| O2 | E | Zugriff auf Instanzen, Rechnungen oder Exporte anderer Kunden über geratene IDs | 3 x 3 | Autorisierung je Kunde und Partner in jeder Abfrage, UUIDs, Autorisierungstests je Endpunkt (ADR-0020) | niedrig |
| O3 | E | Partner sieht Kunden anderer Partner | 2 x 3 | Partner-ID als Pflichtfilter in der Datenzugriffsschicht, Tests (04-saas-und-betrieb, Abschnitt 10) | niedrig |
| O4 | T | Manipulierter Preis oder Paket in der Bestellung | 2 x 3 | Preise und Pakete nur serverseitig aus dem Katalog | niedrig |
| O5 | S | Gefälschte Zahlungsmeldung per Webhook | 2 x 3 | Signaturprüfung, Abgleich mit dem Zahlungsanbieter vor Statuswechsel | niedrig |
| O6 | I | Download-Link eines Vollexports gelangt an Dritte | 2 x 3 | verschlüsselter Export (US-E20-001 AK1), kurzlebige signierte URL, Download nur nach Anmeldung, Protokoll | niedrig |
| O7 | R | Bestreiten der AVV-Annahme oder Kündigung | 2 x 2 | versionierte Ausfertigung mit Zeitstempel (US-E19-009 AK1), unveränderliches Protokoll | niedrig |
| O8 | D | Massenhafte Testphasen binden Kapazität | 3 x 2 | E-Mail-Bestätigung, Ratenbegrenzung je Adresse und Netz, Rechenaufgabe statt Bildrätsel ohne Drittanbieter (N11), Warm-Pool-Grenze | mittel |
| O9 | T | Übernahme einer Kundendomain nach Kündigung (verwaiste DNS-Einträge) | 2 x 2 | Validierung bei Anlage (US-E21-005), Entfernen von DNS und Zertifikat bei Löschung (US-E20-008 AK2) | niedrig |
| O10 | E | Kompromittiertes Portal steuert alle Instanzen | 1 x 3 | Portal hat keine Cluster-Rechte, schreibt nur validierte `LtqInstance`-Objekte; Operator validiert erneut (Schema, Paketkatalog, Grenzen) (N12) | mittel |
| O11 | I | Support sieht Instanzdaten ohne Zustimmung | 2 x 3 | Zugang nur nach Zustimmung, zeitlich begrenzt, persönliches Konto mit MFA, protokolliert (US-E24-007, 04-saas-und-betrieb, Abschnitt 13) | niedrig |
| O12 | S | Phishing mit gefälschter Portal-Domain | 2 x 2 | feste Portal-Domain, DMARC mit `p=reject`, Hinweis in E-Mails | mittel |

### 8.8 Multi-Instanz-Betrieb

| Nr. | Kat. | Bedrohung | Risiko | Maßnahmen | Rest |
|---|---|---|---|---|---|
| M1 | S | Pod von Instanz A verbindet sich mit Datenbank oder Valkey von Instanz B | 2 x 3 | eigene Zugangsdaten je Instanz, NetworkPolicy „deny all“, Isolationstest je Welle (ADR-0018, US-E19-008 AK1) | niedrig |
| M2 | T | Manipuliertes Image wird ausgerollt | 1 x 3 | nur signierte Images aus Harbor (Kyverno, US-E29-011), schreibgeschütztes Dateisystem, tägliche Prüfsummen gegen Release-Manifest (US-E29-016) | niedrig |
| M3 | E | Ausbruch aus dem Container | 1 x 3 | Pod Security Standard „restricted“, kein Root, seccomp `RuntimeDefault`, keine `hostPath`-Volumes, Knoten-Updates in Wellen | niedrig |
| M4 | I | Server-Side Request Forgery aus Moodle (RSS, Repository, LTI, Datei-URL) auf interne Dienste | 3 x 3 | Egress-Proxy, `curlsecurityblockedhosts` [F] mit internen Netzen, NetworkPolicy für ausgehenden Verkehr | niedrig |
| M5 | I | Logs oder Metriken einer Instanz für andere Kunden sichtbar | 2 x 2 | Mandantenkennung in Loki, Kundensicht nur gefiltert, keine Personendaten in Metriken (US-E23-001 AK4) | niedrig |
| M6 | I | Backup einer Instanz bei falschem Restore in fremde Instanz | 1 x 3 | eigener Bucket und Schlüssel je Instanz, Restore nur in isolierten Namespace (04-saas-und-betrieb, Abschnitt 7) | niedrig |
| M7 | D | Lastspitze einer Instanz verdrängt andere | 3 x 2 | Quoten, LimitRanges, HPA, Reservepool für Prüfungen (ADR-0009, US-E23-010, US-E23-014) | mittel |
| M8 | E | Operator-Konto mit Cluster-Admin-Rechten wird missbraucht | 1 x 3 | Rollen je Namespace, nur benötigte Ressourcen, Break-Glass mit Vier-Augen-Prinzip und Protokoll | niedrig |
| M9 | R | Unklar, wer in einer Instanz administrative Eingriffe vorgenommen hat | 2 x 2 | Kubernetes-Audit-Log, Git-Historie, persönliche Konten, Security-Log in der Instanz | niedrig |
| M10 | I | `tool_ltqmetrics` von außen erreichbar | 2 x 2 | nur intern über einen eigenen Metrik-Port des Web-Pods (interner Listener, Einstellung `listeneronly`), Sperre des Pfads im öffentlichen Server-Block, NetworkPolicy auf den Metrik-Port, Token je Instanz, keine Personendaten (aktive Konten stündlich, ab fünf Konten); Stand 2026-12-01, README von `tool_ltqmetrics` | niedrig |
| M11 | T | Gemeinsamer Mail-Relay versendet im Namen fremder Kunden | 2 x 2 | Absender je Instanz festgelegt, DKIM je Domain (US-E24-005) | niedrig |
| M12 | I | Geteilter BigBlueButton-Pool liefert Aufzeichnungen an fremde Instanz | 1 x 3 | Geheimnis je Instanz (A-5.S11), Aufzeichnungen je Instanz im eigenen Bucket | mittel (bis Spike) |
| M13 | E | Kunden-Admin installiert Code über Plugin-Upload | 2 x 3 | `disableupdateautodeploy` [F], schreibgeschütztes Code-Dateisystem (A-5.S03) | niedrig |

### 8.9 Neue Anforderungen aus dem Bedrohungsmodell

| N | Anforderung | Zuständige Komponente | Bezug |
|---|---|---|---|
| N1 | Preset „souverän“ erzwingt MFA für Site-Admins und Rollen mit Builder-Veröffentlichung | `tool_ltqpresets`, `tool_mfa` | B1, K1 |
| N2 | Builder-ZIP-Import mit Grenzen und Dateityp-Allowlist | `local_ltqbuilder` | B4 |
| N3 | Test „zwei Rollen, eine Seite“ gegen Cache-Verwechslung | `local_ltqbuilder` | B6 |
| N4 | Vorschau rendert dynamische Blöcke mit Beispieldaten | `local_ltqbuilder` | B7 |
| N5 | Vorschau-URL mit Token, `iframe` ohne `allow-same-origin` | `local_ltqbuilder`, Präzisierung zu ADR-0015 Punkt 7 und 8 | B8 |
| N6 | Optionale Vier-Augen-Freigabe für ADR-0007-Freigaben | `local_ltqconsole` | K5 |
| N7 | Signierte Paket-Presets, Prüfung in der CLI | `tool_ltqpresets`, Kontrollebene | P1 |
| N8 | Sperrliste sicherheitskritischer Einstellungen im Import | `tool_ltqpresets`, Ergänzung zu ADR-0013 Punkt 7 | P2 |
| N9 | SCSS ohne `@import` außerhalb des Themes und ohne externe `url()` | `theme_ltq` | P3 |
| N10 | Mustererkennung für Schlüssel im Preset-Export | `tool_ltqpresets` | P4 |
| N11 | Schutz der Testphase ohne Drittanbieter-Captcha | Portal | O8 |
| N12 | Zweite Validierung von `LtqInstance` im Operator | `ltq-operator` | O10 |
| N13 | Gateway setzt CSP und Kopfzeilen aus der Instanzkonfiguration | Operator, `ltq-deploy` | Abschnitt 7.2 |
| N14 | Sperrliste interner Netze in `curlsecurityblockedhosts` als erzwungene Einstellung | Operator | M4 |
| N15 | CSP-Report-Endpunkt mit Kürzung der Adressen auf Pfad ohne Parameter | Gateway, Logs | Abschnitt 7.2 |
| N16 | Statische Prüfung auf dreifache Mustache-Klammern mit Nutzerdaten | `ltq-ci` | B2 |
| N17 | Preset „souverän“ setzt lokale MathJax-Quelle, `loglifetime` und schaltet Push ab | `tool_ltqpresets` | Abschnitt 7.4 |

Der Aufwand für N2 bis N10 ist in den Schätzungen von Builder, Presets und Konsole nicht ausgewiesen und steht deshalb in Abschnitt 12.

## 9 Privacy-Konzept

### 9.1 Provider-Muster

**[E]** Jede Komponente wählt genau ein Muster oder eine Kombination. Das Muster steht in der Komponentendoku und im Kopf der Klasse `privacy\provider`. Der Provider bleibt bei ausgeschaltetem Flag aktiv (ADR-0013).

| Muster | Wann | Kern-Schnittstellen [F, public/privacy/classes/local/] | Pflichten |
|---|---|---|---|
| P0 Keine Personendaten | Komponente speichert und überträgt keine personenbezogenen Daten | `metadata\null_provider` | Begründung in `get_reason()` mit Sprachstring; Prüfung im Review, dass wirklich keine Tabelle eine Nutzer-ID trägt |
| P1 Nur Präferenzen | Komponente speichert nur Nutzerpräferenzen | `metadata\provider`, `request\user_preference_provider` | Export der Präferenzen; Löschung über die Kontolöschung des Kerns [A] |
| P2 Eigene Tabellen | Komponente speichert Daten mit Nutzerbezug | `metadata\provider`, `request\plugin\provider`, `request\core_userlist_provider` | Export, Löschung je Kontext und je Nutzerliste; Test nach US-E19-006 AK2 und AK3 |
| P3 Kern-Subsysteme | Daten liegen in Kern-Speichern (Dateien, Bewertungen, Ereignisse) | `subsystem_link` in den Metadaten | Delegation an den Kern-Helfer, z. B. Dateien der eigenen Dateibereiche |
| P4 Übermittlung nach außen | Daten gehen an externe Systeme (LRS, Identitätsanbieter, Modell-Anbieter) | `external_location` | Nennung des Empfängers, AVV-Pflicht, Minimierung vor Übermittlung |
| P5 Aufbewahrungspflicht | Daten unterliegen einer Pflicht zur Nachweisführung (Audit, Freigaben, Schulungsnachweise) | wie P2 | Löschanfrage führt zur Pseudonymisierung statt Löschung; Frist und Rechtsgrundlage deklariert; Löschung nach Fristablauf über Task |

### 9.2 Je Plugin-Typ

| Plugin-Typ | Typische Daten | Regelmuster | Besonderheiten **[E]** |
|---|---|---|---|
| `theme` | Farbmodus, Darstellungsmenü | P1 | Cookie für nicht Angemeldete (ADR-0014) speichert nur den gewählten Modus; Einordnung als technisch erforderlich nach TDDDG ist Annahme (OP-5.SP-02) |
| `local` | je nach Fachfunktion | P2, oft mit P5 | Kontexte korrekt setzen; Nutzerlisten für Kurs- und Kategoriekontexte |
| `tool` | Protokolle von Admin-Aktionen, Exportaufträge | P0 oder P2 mit P3 | Exportdateien mit Ablaufdatum in eigenem Dateibereich |
| `block` | meist keine eigenen Daten, ggf. Einklappzustand | P0 oder P1 | Daten nur aus Kern lesen, keine Kopien |
| `report` | liest Kerndaten | P0 | keine Speicherung von Berichtsergebnissen mit Personenbezug; Exportprotokoll liegt in `local_ltqreports` |
| `tiny` | meist keine | P0 oder P1 | keine Übertragung von Editorinhalten nach außen |
| `factor` (MFA) | gehashte Faktorwerte | P2 | Muster wie Kern-Faktoren [F, factor_totp] |
| `qformat` (R2) | keine | P0 | Import und Export laufen in der Sitzung |
| `auth` (R3) | Einmal-Token | P2 | kurze Ablaufzeit, Löschung nach Nutzung |
| `aiprovider`, `aiplacement`, `tiny_ltqai*` (KI-Paket) | Audit mit Pseudonym, Prompts im Kernregister | P2, P4, P5 | Regeln aus ADR-0017, Punkt 5 und 6 |
| Gebündelte Drittplugins (B) | je Plugin | laut Plugin | Privacy Provider ist Aufnahmekriterium (ADR-0010); Export- und Löschtest wie bei Eigenentwicklungen |
| SaaS-Dienste (außerhalb von Moodle) | Vertragskontakte, Rechnungen, Tickets, Logs | eigener Prozess | Auskunft und Löschung über Portal-Funktion und Ticketprozess; Rechnungen mit gesetzlicher Aufbewahrung |

### 9.3 Zuordnung der MVP-Komponenten (vorläufig)

| Komponente | Muster | Personendaten | Aufbewahrung **[E]** |
|---|---|---|---|
| `theme_ltq` | P1 | Farbmodus, Schrift- und Kontrasteinstellungen | bis Kontolöschung |
| `local_ltqconsole` | P2, P5 | Freigaben (Verantwortliche), Paketsperren ohne Personenbezug | Freigaben bis Widerruf plus 3 Jahre, danach Pseudonym |
| `tool_ltqpresets` | P2 | Importprotokoll mit Akteur | 3 Jahre (Kategorie Audit-Protokoll, US-E25-008) |
| `local_ltqbuilder` | P2, P5 | Urheber von Revisionen, Bearbeitungssperren | Revisionen nach ADR-0015; bei Löschanfrage Pseudonym für Urheber (OP-5.T09) |
| `block_ltqnext` | P1 | Einklappzustand, Anzahl Einträge, je Kurs eigenes Zieldatum und gemeldeter Meilenstein | bis Kontolöschung |
| `block_ltqgrading` | P0 | keine (liest Kerndaten) | |
| `local_ltqcompliance` | P2, P5 | Zuweisungen, Fristen, Erinnerungen, Nachweise | Nachweise nach Kundenregel (z. B. Arbeitsschutz), Standard 3 Jahre nach Ablauf |
| `local_ltqpdfua` | P0 | keine eigene Speicherung (Bibliothek) [A] | |
| `local_ltqcalendar` | P2 | Abo-Token je Nutzer | bis Zurücksetzen oder Kontolöschung |
| `local_ltqfeedback` | P1 | Zeitpunkt des letzten Besuchs als Nutzerpräferenz `local_ltqfeedback_lastseen` für die Markierung „Neu“ (US-E06-007 AK2); sonst Sicht auf Kerndaten; Export und Löschung im Nutzerkontext | bis Kontolöschung |
| `local_ltqassessment` | P0 | keine | |
| `local_ltqexam` | P2 | Sitzungsschutzereignisse, Speicherbestätigungen, keine Verhaltensdaten | bis Ende der Einsichtsfrist der Prüfung, Standard 1 Jahr |
| `local_ltqreports` | P2, P5 | Empfängerregeln, Exportprotokoll | Exportprotokoll 3 Jahre |
| `local_ltqteamview` | P3 | keine eigenen Tabellen; Verknüpfungen zu `core_role` (abgeleitete Rollenzuweisung), `core_user` und `profilefield` (Profilfeld der Führungskraft) und `core_message`; Anfrage-Schnittstellen ohne eigene Daten, weil der Kern sie neben Verknüpfungen verlangt (`component_is_compliant()`); Anzeige nur nach Freigabe (ADR-0007) | Abgleichswert gelöschter Führungskräfte in der Einstellung `retiredvalues`, bis kein Profilfeld ihn mehr nennt |
| `report_ltqprogress` | P0 | keine | |
| `local_ltqaudit` | P2, P5 | Sicherheits- und Prüfprotokolle, Prüferzugänge | 3 Jahre (US-E19-010 AK2, US-E25-008) |
| `local_ltqpaths` | P0 | keine | |
| `local_ltqsso` | P0 | nur Konfiguration | |
| `factor_ltqrecovery` | P2 | gehashte Wiederherstellungscodes | bis Erneuerung oder Kontolöschung |
| `local_ltqenrol` | P0 | keine | |
| `tool_ltqexport` | P2, P3 | Exportaufträge, Exportdateien | Dateien 7 Tage, Auftragsprotokoll 1 Jahr |
| `tool_ltqmetrics` | P0 | nur Zählwerte ohne Personenbezug | |
| `local_ltqtemplates` | P2 | Urheber von Vorlagen | bei Löschanfrage Pseudonym |
| `tiny_ltqa11yhint` | P1 | „Nicht mehr anzeigen“ | bis Kontolöschung |
| `tool_ltqapidocs` | P0 | keine | |
| `local_ltqxapi` | P2, P4 | Pseudonym-Zuordnung, Übermittlung an LRS | Zuordnung bis Kontolöschung; LRS nach AVV des Kunden |
| `local_ltqa11y` | P2 | Barrierenmeldungen mit optionalen Kontaktdaten | 2 Jahre nach Erledigung, anonyme Meldung möglich |
| `local_ltqcontent` | P0 | Herkunftsfeld mit Rolle statt Person (ADR-0016) | |
| `local_ltqterms` | P0 | keine | |
| `local_ltqplatform` | P1, P2 | Status der Neuerungshinweise (US-E23-016 AK2), Prüfungsanmeldungen mit anmeldender Person | Anmeldungen 90 Tage nach Termin |

Prüfungen **[E]**:
- Der Kern-Test `provider_test.php` [F] läuft für jede Komponente in der CI-Matrix.
- Ein gemeinsamer Generator in `ltq-devkit` erzeugt einen Testnutzer mit Daten in allen installierten Komponenten. Danach Export mit Prüfung, dass jede Komponente mit Daten im Archiv vorkommt (US-E19-006 AK2), und Löschung mit Datenbanksuche nach Nutzer-ID und E-Mail-Adresse in allen Tabellen der Suite (US-E19-006 AK3). Treffer sind nur in Tabellen mit Muster P5 und deklarierter Frist zulässig.

### 9.4 Datenminimierung

**[E]** Regeln für alle Schichten:
1. Keine externen Ressourcen beim Seitenaufruf (R-DS-02, US-E19-007); geprüft im Headless-Test der 30 Referenzseiten.
2. Kern-Standards mit Datenabfluss werden im Preset überschrieben: MathJax lokal, Push abgeschaltet bis OP-5.SP-07, Update-Abfragen aus, `loglifetime` 365 statt unbegrenzt [F, Abschnitt 2].
3. Personenbezogene Auswertungen für Dritte nur nach Freigabe (ADR-0007), Prognosemodelle aus (ADR-0008), Aggregation mit Mindestgruppengröße (`local_ltqreports`).
4. Kontrollebene ohne Daten der Lernenden (04-saas-und-betrieb, Abschnitt 3).
5. Logs der Plattform: volle IP 7 Tage, danach gekürzt bis 30 Tage (04-saas-und-betrieb, Abschnitt 12); CSP-Berichte ohne Parameter und ohne IP.
6. Metriken nur als Zählwerte ohne Namen, E-Mail-Adressen oder Nutzer-IDs.
7. Herkunftsfeld speichert Rollen, keine Personen (ADR-0016).
8. Testdaten nur synthetisch.
9. Neue Datenfelder in Suite-Plugins brauchen im Review eine Zweckangabe; ohne Zweck kein Feld.

### 9.5 Löschkonzept

**[E]** Aufbau in Anlehnung an DIN 66398 [A]: Datenkategorien, Regelfristen, Auslöser, Mechanismus, Nachweis. Die Fristen sind Standardwerte; Kunden als Verantwortliche können sie für ihre Instanz innerhalb der Grenzen ändern. Rechtliche Fristen prüft OP-5.SP-01.

| Datenkategorie | Ort | Regelfrist | Auslöser | Mechanismus | Nachweis |
|---|---|---|---|---|---|
| Konto- und Lerndaten | Instanz | nach Zweck und Kundenregel | Löschanfrage, Ablauf der Aufbewahrung | `tool_dataprivacy` mit Zwecken und `expired_contexts_manager` [F], Privacy Provider | Anfrageprotokoll des Kerns |
| Standardlog | Instanz | 365 Tage | Zeitablauf | `logstore_standard/loglifetime` per Preset (Kern-Standard 0 = unbegrenzt [F]) | Löschprotokoll in `local_ltqaudit` (US-E25-008 AK1) |
| Audit- und Sicherheitsprotokoll | Instanz | 3 Jahre | Zeitablauf | Task in `local_ltqaudit` | US-E25-008 AK2 |
| KI-Audit (nur mit KI-Paket) | Instanz | 180 Tage, 30 bis 730 | Zeitablauf | Aufbewahrungskategorie an EP-12 (ADR-0017) | Löschprotokoll |
| Exportdateien | Instanz, Portal | 7 Tage | Zeitablauf | Task | Protokoll |
| Plattformlogs mit IP | Loki | 7 Tage voll, 30 Tage gekürzt | Zeitablauf | Aufbewahrung in Loki | Konfiguration im TOM-Anhang |
| CSP-Berichte | Loki | 30 Tage | Zeitablauf | wie oben | |
| Metriken | Prometheus, Thanos | 13 Monate | Zeitablauf | Aufbewahrung | |
| Backups | RZ 2 | 35 Tage | Zeitablauf | Object Lock (04-saas-und-betrieb, Abschnitt 7) | Backup-Protokoll |
| Instanz nach Vertragsende | Cluster | 30 Tage Nur-Lese, danach Löschung | Vertragsende | Deprovisionierung (US-E20-008) | Löschprotokoll je Datenkategorie (US-E20-008 AK3) |
| Abgelaufene Testphase | Cluster | 30 Tage nach Ablauf | Ablauf | wie oben (US-E21-002 AK4) | wie oben |
| Vorschau-Instanz | Cluster | 7 Tage nach Update | Update | Operator (US-E23-016 AK1) | Protokoll |
| Kundenkonto im Portal | Kontrollebene | Vertragsende plus 3 Jahre | Vertragsende | Löschlauf mit Ausnahme Rechnungen | Protokoll |
| Rechnungen und Buchungsbelege | Billing | gesetzliche Frist (8 oder 10 Jahre) [A] | Ablauf | Archiv mit Fristverwaltung | Archivprotokoll |
| AVV-Ausfertigungen | Portal | Vertragsdauer plus 3 Jahre [A] | Vertragsende | Löschlauf | Protokoll |
| Support-Tickets | Zammad | 2 Jahre nach Schließen | Zeitablauf | Zammad-Aufbewahrung | |
| Sicherheitsmeldungen | `ltq-security` | 3 Jahre nach Veröffentlichung | Zeitablauf | manuell, jährlicher Lauf | Protokoll |

### 9.6 AVV, TOM, Verzeichnis, DSFA

**[E]**
- **Rollen:** Kunde ist Verantwortlicher, Learnteq Auftragsverarbeiter. Im Partnerfall: Endkunde Verantwortlicher, Partner Auftragsverarbeiter, Learnteq Unterauftragsverarbeiter (04-saas-und-betrieb, Abschnitt 10). Für Vertragsdaten, Abrechnung und Sicherheitsmeldungen ist Learnteq selbst Verantwortlicher.
- **AVV-Vorlage** nach Art. 28 DSGVO mit Anlagen: TOM, Unterauftragsverarbeiter, Löschkonzept (9.5), Standorte, Weisungs- und Kontrollrechte, Meldung von Verletzungen binnen 24 h an den Kunden. Elektronischer Abschluss im Portal (US-E19-009). Text und Unterauftragsverarbeiter-Strategie entscheidet der Auftraggeber (US-E19-009, Hinweis).
- **TOM** gegliedert nach den Gewährleistungszielen des Standard-Datenschutzmodells (SDM) [A], damit Behörden und Hochschulen sie direkt prüfen können. Jede Maßnahme verweist auf ihren Nachweis:

| Gewährleistungsziel | Maßnahmen (Auszug) | Nachweis |
|---|---|---|
| Datenminimierung | Abschnitt 9.4, Preset „souverän“ | Preset-Export, Headless-Test |
| Verfügbarkeit | Backups, Restore-Tests, Skalierung | Restore-Protokolle (US-E23-003), Statusseite |
| Integrität | signierte Images, Clean-Core-Prüfung, Hash-Verkettung (R2) | SBOM, Prüfsummenbericht (US-E29-016) |
| Vertraulichkeit | Zelle je Instanz, Verschlüsselung, MFA, Geheimnisse in OpenBao | Isolationstest (US-E19-008 AK1), ASVS-Matrix (US-E19-001) |
| Nichtverkettung | eigene Datenbank je Instanz, Pseudonyme für xAPI und KI-Audit | Architektur, Provider-Tests |
| Transparenz | Transparenzseite (US-E10-013), Trust-Seite (US-E19-017), Ereignis-Katalog | Seiten, Doku |
| Intervenierbarkeit | Export, Löschung, Widerruf von Freigaben | Provider-Tests (US-E19-006), Löschprotokolle |

- **Unterauftragsverarbeiter:** Kategorien Rechenzentrum und Infrastruktur, zweites Rechenzentrum für Backups, Statusseite, Zahlungsanbieter (soweit Auftragsverarbeitung), Zertifizierungsstelle (nur Domainnamen), optional Inferenz im KI-Add-on und Videokonferenz, wenn nicht selbst betrieben. Konkrete Liste hängt an ADR-0019 und OP-5.SD-01. Darstellung nach US-E19-017.
- **Verzeichnis von Verarbeitungstätigkeiten:** Vorlage für Kunden (Verarbeitung „Lernplattform“) mit Kategorien aus den Privacy-Metadaten aller Komponenten, automatisch erzeugt aus `get_metadata()` der installierten Komponenten [E, Werkzeug in Abschnitt 12]. Learnteq führt ein eigenes Verzeichnis als Auftragsverarbeiter (Art. 30 Abs. 2 DSGVO).
- **DSFA-Unterstützung:** Kunden mit Minderjährigen, Prüfungen oder Team-Sichten brauchen häufig eine DSFA. Learnteq liefert ein Paket aus Systembeschreibung, Datenflüssen (Abschnitt 8), Risiken mit Maßnahmen und TOM. Die KI-spezifische DSFA steht in 03-ki-erweiterungspunkte, Abschnitt 10.

## 10 Prozess Security-Review vor Release

### 10.1 Ablauf

```mermaid
flowchart TB
  mr["Merge Request"] --> g1{"G1 Merge: automatische Prüfungen, Review, ggf. Security-Review"}
  g1 -->|"Befund blockierend"| fix1["Korrektur"]
  fix1 --> mr
  g1 -->|"bestanden"| main["Hauptzweig"]
  main --> rc["Release-Kandidat mit Tag rc"]
  rc --> g2{"G2 Release-Kandidat: Review-Protokoll, ASVS-Matrix, Bedrohungsmodell, DAST, Privacy-Tests, SBOM"}
  g2 -->|"High oder Critical offen"| fix2["Korrektur oder Risikoakzeptanz"]
  fix2 --> rc
  g2 -->|"bestanden"| g3{"G3 Freigabe: Security-Lead und Release-Verantwortliche"}
  g3 --> pub["Signieren, SBOM, Advisories, Veröffentlichung"]
  pub --> wave["Update-Wellen (ADR-0009)"]
  pub --> g4["G4 nach Release: Dependency-Track, Meldungen, Fristen"]
  g4 -->|"neuer Befund"| patch["Patch-Release"]
  patch --> g2
```

### 10.2 Gates

| Gate | Prüfungen **[E]** | Blockiert bei | Nachweis | Story |
|---|---|---|---|---|
| G1 Merge | moodle-cs, PHPStan, Psalm-Taint, ESLint mit Inline-Skript-Regel, gitleaks, REUSE, Lizenz-Allowlist, Abhängigkeitsscan, Privacy-Provider-Test, Namens- und KI-Trennungsprüfung (ADR-0011), DCO; Review durch eine Person, die nicht Autorin ist; Security-Review durch benannte Reviewerin bei Änderungen an Authentifizierung, Rechteprüfung, Datei-Upload, Web Services, Import, Kryptografie (CODEOWNERS) | jedem roten Schritt, CVSS ab 7,0, fehlender Freigabe | Pipeline-Protokoll, Review im Merge Request | US-E19-003, US-E19-005 AK1, US-E19-013 AK3, US-E29-001, US-E29-003, US-E29-013 AK2 |
| G2 Release-Kandidat | Review-Protokoll mit Prüferin (nicht Autorin), Diff seit letztem Release, Moodle-Sicherheitscheckliste (Capability, sesskey, Parametertypen, Escaping, SQL-Platzhalter), aktualisierte ASVS-Matrix, Bedrohungsmodell bei neuen Einstiegspunkten, DAST auf Staging, Export- und Löschtest, SBOM ohne Klasse C, Markenprüfung „Moodle“ (US-E15-013 AK1) | offenem Befund High oder Critical ohne Risikoakzeptanz, offener ASVS-Kontrolle in V1, V2, V6, V7, V8 | Review-Protokoll im Release, ASVS-Matrix | US-E19-013 AK1, AK2, US-E19-001 AK2 |
| G3 Freigabe | Bestätigung durch Security-Lead und Release-Verantwortliche; Prüfung der Risikoakzeptanzen (Ablaufdatum, Begründung) | fehlender Bestätigung | signiertes Freigabeprotokoll | US-E19-013 |
| G4 nach Release | Dependency-Track, Meldungen aus Disclosure, Advisories von Moodle und Maintainern | neuer Befund ab Hoch: Patch-Release nach Fristen aus 7.5 | Ticket, Advisory | US-E19-004, US-E29-002 AK3 |

### 10.3 Rollen und Regeln

- **Security-Lead** (Learnteq, mit Vertretung): verantwortet Matrix, Ausnahmen, Disclosure und Freigabe G3.
- **Security-Reviewerinnen:** mindestens zwei benannte Personen je Schicht (Moodle-Komponenten, SaaS-Dienste), geschult in den Moodle-Sicherheitsrichtlinien und ASVS.
- **Security-Champion** je Entwicklungsteam: erste Ansprechperson, pflegt Bedrohungsmodelle.
- **Risikoakzeptanz:** nur schriftlich mit Begründung, Ablaufdatum (höchstens 90 Tage für High), Verantwortlicher und Ausgleichsmaßnahme; Critical nie akzeptierbar.
- **Nachweise** sind für die Audit-Zentrale abrufbar (US-E19-013 AK4) und gehen in die TOM-Anlage.
- **Aufwand je Release (Schätzung):** Review-Protokoll und Checkliste 1 bis 2 PT, Pflege ASVS-Matrix 1 bis 2 PT, Bedrohungsmodell 0,5 bis 1 PT, DAST-Auswertung 0,5 bis 1 PT.

## 11 Open-Source-Governance (Kurzfassung von ADR-0021)

### 11.1 Repository-Regeln
- Jedes Repository enthält README, LICENSE, `LICENSES/`, `REUSE.toml`, CONTRIBUTING, CODE_OF_CONDUCT, SECURITY, CHANGELOG nach Keep a Changelog (US-E29-004 AK2, US-E29-005 AK1).
- Hauptzweig geschützt, signierte Tags (US-E29-004 AK1), mindestens zwei Maintainer je Repository.

### 11.2 Beiträge
- Developer Certificate of Origin 1.1 mit `Signed-off-by` in jedem Commit, geprüft in CI (US-E29-013 AK2). Keine Contributor License Agreement.
- Eingehende Lizenz gleich ausgehender Lizenz des Repositories.
- Erstes Review externer Merge Requests in höchstens 10 Werktagen (US-E29-013 AK1).
- Verhaltenskodex: Contributor Covenant 2.1 [A, Lizenz CC-BY-4.0].

### 11.3 Release-Kadenz und Upstream first
- Komponenten mit SemVer in `$plugin->release`; `$plugin->version` bleibt im Datumsformat des Kerns [F, public/theme/boost/version.php].
- Distribution `ltq-distribution` mit Kalenderversion `JJJJ.Q` je Quartal, Wartungsstände nach jedem Kern-Wartungsrelease innerhalb von 10 Werktagen, Sicherheitsstände außerhalb der Kadenz nach Abschnitt 7.5.
- Freigabe für eine neue Moodle-Hauptversion spätestens 6 Wochen nach deren Erscheinen, vorbereitet durch den main-Lauf (US-E29-012).
- Upstream first: Kernfehler über den Moodle-Tracker, Drittplugins über die Maintainer (ADR-0010), keine Kernpatches, keine Forks; öffentliche Liste der Upstream-Beiträge (US-E29-009). Empfehlung: 10 % der Entwicklungskapazität für Upstream reserviert.

### 11.4 Marke
- Der Code ist frei, die Marke [PRODUKTNAME] nicht. Wer veränderte Fassungen weitergibt, benennt sie um und entfernt das Logo; beschreibende Nennung („basiert auf [PRODUKTNAME]“, „kompatibel mit [PRODUKTNAME]“) ist frei. Vorbild ist das Vorgehen von Moodle [F, TRADEMARK.txt].
- Das Theme liefert ab Werk eine markenneutrale Gestaltung; die Produktmarke erscheint nur im SaaS-Branding und auf Wunsch als abschaltbarer Hinweis „Bereitgestellt mit [PRODUKTNAME]“ (R-FX-01, R-PROD-02).
- „Moodle“ erscheint nur in freigegebenen beschreibenden Formulierungen (US-E15-013, R-PROD-10). Repository-Namen enthalten „moodle“ nicht. Der Composer-Paketname `learnteq/moodle-<komponente>` aus ADR-0012 wird gegen TRADEMARK.txt geprüft (OP-5.SP-04).

## 12 Aufwände außerhalb des Phase-2-Backlogs

Abgrenzung: Nicht enthalten, weil bereits geschätzt: `local_securitylog` (6 PT, Phase 2, jetzt in `local_ltqaudit`), `wl_a11y_ci` (15 PT, Phase 2), `ltq-ci` und `ltq-devkit` mit `reuse lint` als Pipelineschritt (Gesamtarchitektur, Abschnitt 11), Plattform-Grundlage mit OpenBao, Kyverno und security.txt-Route, SBOM der Images, Sicherheitsbetrieb, TOM-Text in der Betriebsdokumentation, Namensprüfung im Portal und signierte Releases (SaaS und Betrieb, Abschnitt 15). Privacy Provider der einzelnen Komponenten sind Teil der jeweiligen Komponentenschätzung.

| Baustein | Inhalt | Stories | Rel. | PT (Spanne) |
|---|---|---|---|---|
| Repository- und Community-Grundlage | Organisationen, Vorlagen für README, CONTRIBUTING, SECURITY, CODE_OF_CONDUCT, CODEOWNERS, Zweigschutz, DCO-Prüfung, Codeberg-Spiegel, Governance-Text | US-E29-004, US-E29-013 | MVP | 6 (4 bis 9) |
| REUSE-Erstausstattung | Kopfvorlagen je Dateityp, `REUSE.toml`, `LICENSES/`, SPDX in `thirdpartylibs.xml`, Prüfung im Archiv, Spike Plugin-Validator | US-E29-001 | MVP | 5 (3 bis 8) |
| SBOM für Plugins und Distribution | CycloneDX für Composer und npm, Konverter `thirdpartylibs.xml` mit Zuordnungstabelle für den Kern, Zusammenführung, Validierung, Ablage in `ltq-distribution` | US-E29-002 | MVP | 8 (5 bis 11) |
| Lizenzrichtlinie | Allowlist als Code, Ausnahmeregister, ScanCode für vendierte Dateien und Assets, THIRD-PARTY-NOTICES, Distributionsprüfung für Drittplugins | US-E29-003 | MVP | 8 (6 bis 12) |
| Code- und Abhängigkeitsscans | Psalm-Taint und PHPStan-Regeln, ESLint-Regel gegen Inline-Skripte, gitleaks, OSV-Scanner und Grype mit Offline-Spiegel, Schwellen, Ticketautomatik | US-E19-002 AK1, US-E19-003, US-E19-005 AK1 | MVP | 9 (6 bis 13) |
| Dependency-Track | Betrieb, Anbindung an Versionsmatrix, Abgleich in 24 h | US-E29-002 AK3 | MVP | 4 (3 bis 6) |
| DAST | ZAP mit Moodle-Anmeldung, wöchentlicher Lauf, Auswertung | US-E19-005 AK3 | MVP | 5 (4 bis 8) |
| CSP und Kopfzeilen | Policy-Generator aus Instanzkonfiguration, Report-Only-Messung über 30 Referenzseiten, Ausnahmeliste, Report-Endpunkt, Selbsthosting-Beispiel, Upstream-Vorschlag Nonce | US-E19-002 AK2, AK3 | MVP | 8 (5 bis 12) |
| Disclosure-Prozess | Richtlinie, security.txt-Inhalte und Signatur, OpenPGP, CSAF-Vorlagen, Ablauf Meldepflichten | US-E19-004 | MVP | 4 (3 bis 6) |
| ASVS-L2-Matrix | Erstbewertung aller L2-Anforderungen je Schicht, PDF-Ausgabe für das Portal | US-E19-001 | MVP | 12 (8 bis 16) |
| Security-Review-Prozess | Checkliste, Protokollvorlage, Gate in der Release-Pipeline, Schulung der Reviewerinnen | US-E19-013 | MVP | 5 (4 bis 7) |
| Maßnahmen aus dem Bedrohungsmodell | N2 bis N10 (Builder-Import, Cache-Test, Vorschau-Token, Vier-Augen-Freigabe, signierte Presets, Sperrliste, SCSS-Regeln, Export-Prüfung) | US-E13-001, US-E14-007 | MVP | 14 (10 bis 20) |
| Privacy-Testrahmen | Datengenerator für alle Komponenten, Export- und Löschtest, Restdatensuche, Vorlage in `ltq-devkit` | US-E19-006 | MVP | 7 (5 bis 10) |
| Löschkonzept, AVV, Verzeichnis, DSFA-Paket | Löschkonzept mit Fristenregister, AVV-Vorlage mit Anlagen, Verzeichnis-Generator aus Privacy-Metadaten, DSFA-Unterstützungspaket (ohne externe Rechtsberatung) | US-E19-009, US-E20-008, US-E25-008 | MVP | 9 (6 bis 13) |
| **Summe MVP** | | | | **104 (72 bis 151)** |
| Quellpaket für Images | korrespondierender Quellcode je Release | US-E20-006 | R2 | 3 (2 bis 5) |
| VEX und CVE-Vergabe | VEX-Aussagen, Ablauf mit CVE-Vergabestelle | US-E29-002 | R2 | 3 (2 bis 4) |
| Vorbereitung Penetrationstest | Scope, Testkonten, Nachtest; Dienstleisterkosten separat | US-E19-011 | R2 | 3 (2 bis 4) |
| Reproduzierbare Plugin-Archive | feste Zeitstempel, Sortierung, Vergleichsbau | US-E29-011 AK2 | R2 | 4 (3 bis 6) |
| **Summe R2** | | | | **13 (9 bis 19)** |

Laufender Aufwand je Release: 3 bis 6 PT (Abschnitt 10.3), dazu Triage von Befunden etwa 2 PT im Monat. Externe Kosten (Rechtsprüfung, Penetrationstest, Markenanmeldung) sind nicht in PT enthalten.

## 13 Annahmen

| ID | Annahme | Prüfung bis |
|---|---|---|
| A-5.P01 | bestätigt (2026-11-19): OWASP ASVS 5.0.0 mit den Kapiteln V1 bis V17 wie in Abschnitt 7.1; die 4.0.3-Kapitel V2, V3, V4, V5 aus US-E19-001 gehen hauptsächlich in V6, V7, V8 sowie V1 und V2 auf ([OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 5) | erledigt |
| A-5.P02 | bestätigt (2026-11-19) an der Lizenzdatei je Repository; präzisiert: moodle-cs GPL-2.0-or-later, REUSE-Tool als Mischausdruck ([OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md), Abschnitt 1.2). ScanCode-Lauf je Version bleibt | Phase 7, ScanCode-Lauf |
| A-5.P03 | Einordnung der Lizenzklassen in Abschnitt 4.2 (u. a. Apache-2.0 und CC-BY-SA-4.0 einseitig GPLv3-kompatibel, PHP-3.01 und GPL-2.0-only inkompatibel) | vor dem ersten Release, Rechtsprüfung |
| A-5.P04 | Moodle-Plugin-Verzeichnis und `core_component` akzeptieren SPDX-Ausdrücke in `thirdpartylibs.xml` und zusätzliche Dateien `LICENSES/`, `REUSE.toml` im Archiv | Phase 7, Spike 1 PT mit `local_ltqexample` |
| A-5.P05 | Der Kern benötigt `'unsafe-eval'` nicht; Bedarf an `'unsafe-inline'` für Stile wie beschrieben | Phase 7, Report-Only-Messung |
| A-5.P06 | Vorschau des Builders funktioniert ohne `allow-same-origin` über Vorschau-Token | Phase 7, Builder-Spike (OP-5.T02) |
| A-5.P07 | Schlüssel von `\core\encryption` lassen sich nicht ohne Neuverschlüsselung rotieren | Phase 7 |
| A-5.P08 | Meldepflichten des Cyber Resilience Act gelten seit September 2026; Einordnung von Learnteq als Hersteller offen | Rechtsprüfung (OP-5.SP-01) |
| A-5.P09 | Farbmodus-Cookie für nicht Angemeldete ist nach TDDDG ohne Einwilligung zulässig | Rechtsprüfung (OP-5.SP-02) |
| A-5.P10 | Aufbewahrungsfristen für Rechnungen und Verträge wie in 9.5 | Rechtsprüfung (OP-5.SP-01, OP-5.SD-11) |
| A-5.P11 | Mustache-Escaping, Parametertypen und Capability-Deklaration externer Funktionen wirken im Kern wie in 7.1 angenommen | Phase 7, Security-Review des ersten Plugins |

## 14 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.SP-01 | Rechtsprüfung: Herstellerrolle nach Cyber Resilience Act, NIS2-Betroffenheit, Lizenzklassen (A-5.P03), Fristen im Löschkonzept | Recht | Compliance (OP-1.04) |
| OP-5.SP-02 | Farbmodus-Cookie ohne Einwilligung (TDDDG) | Recht | Datenschutz |
| OP-5.SP-03 | Upstream-Vorschlag an Moodle HQ: Nonce für Inline-Skripte und Hook für Kopfzeilen; Bezug OP-5.T05 | Community | Moodle-Architekt |
| OP-5.SP-04 | Composer-Paketname `learnteq/moodle-<komponente>` (ADR-0012) gegen TRADEMARK.txt prüfen; Alternative `learnteq/<komponente>` | Recht und Architektur | Moodle-Architekt, Compliance |
| OP-5.SP-05 | Neutrale Sicherheits-Kontaktdomain für Partnerinstanzen (security.txt ohne Learnteq-Bezug) | **geschäftsstrategisch** | Auftraggeber |
| OP-5.SP-06 | Markenanmeldung für [PRODUKTNAME] nach Namensentscheidung (OP-1.07) und Freigabe der Markenrichtlinie | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber |
| OP-5.SP-07 | Push-Benachrichtigungen der Moodle-App: Standardziel `messages.moodle.net` [F]; Optionen abschalten, eigener Push-Dienst oder Vertrag mit Moodle; Auswirkung auf Mobile-Stories | Datenschutz und Produkt | Produktleitung, Datenschutz |
| OP-5.SP-08 | Eigene CVE-Vergabestelle nach dem ersten Betriebsjahr | Organisation | Security-Lead |
| OP-5.SP-09 | Öffentlichkeit der SaaS-Schicht und deren Lizenz: entschieden 2026-11-14 (Portal intern, Operator und Helm-Chart öffentlich unter Apache-2.0, OP-5.SD-07). Offen: Option einer späteren Übertragung an eine gemeinnützige Trägerorganisation | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber |
| OP-5.SP-10 | erledigt: Text von US-E19-001 AK2 auf ASVS-5.0-Kapitel umgestellt (V1, V2, V6, V7, V8); 04-saas-und-betrieb Abschnitt 10 ebenfalls umgestellt | Backlog-Pflege | Produktleitung |
| OP-5.SP-11 | Sicherheitshistorie der gebündelten Drittplugins nachtragen (OP-2.05), Voraussetzung für G2 des ersten Releases | Security | Security-Lead |
| OP-5.SP-12 | erledigt: Präzisierungen in ADR-0013 (Sperrliste, signierte Presets) und ADR-0015 (Vorschau ohne `allow-same-origin`) übernommen | Architektur | Moodle-Architekt, Builder-Rolle |
| OP-5.SP-13 | Annahmen A-5.P01 bis A-5.P11 prüfen; A-5.P01 und A-5.P02 bestätigt (2026-11-19) | Prüfung | Security-Lead, Phase 7 |

## 15 Nächster Schritt

Freigabe von ADR-0021 und ADR-0022 mit dem Phasenergebnis 5, Entscheidungen des Auftraggebers zu OP-5.SP-05, OP-5.SP-06 und OP-5.SP-09. Danach legt Phase 7 die Organisationen und Vorlagen an, baut REUSE, SBOM und Scans in `ltq-ci` ein und erstellt die ASVS-Matrix parallel zum ersten Plugin `local_ltqconsole`.
