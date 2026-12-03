# Phase 5: Theme, Design-System-Tokens und Builder

Stand: 2026-11-14 · Rolle: UI- und Design-System-Architektur · Status: Entwurf zur Freigabe
Entscheidungen: [ADR-0014](../adr/0014-theme-und-token-architektur.md) (Theme- und Token-Architektur), [ADR-0015](../adr/0015-builder-architektur.md) (Builder-Architektur)
Grundlagen: [Anforderungen](../anforderungen-checkliste.md), [Phase 1](../phase-1/04-ergebnis-phase-1.md), [Phase 2 Backlog](../phase-2/03-eigenentwicklungs-backlog.md), [Phase 3](../phase-3/02-ergebnis-phase-3.md), [Phase 4](../phase-4/02-ergebnis-phase-4.md), [Versionsfakten](data/moodle-versionsfakten.md), [Referenzseiten](../qa/referenzseiten.md)

Kennzeichnung in diesem Dokument: **[F]** Fakt mit Beleg aus dem Moodle-Kern, **[A]** Annahme (zu prüfen), **[E]** Empfehlung bzw. Entscheidung.

## 1 Zusammenfassung

- **Theme `theme_ltq`** ist ein Boost-Child (`$THEME->parents = ['boost']`). Es überschreibt nur Layouts, eine begrenzte Liste von Kern-Templates (Abschnitt 3.4) und einen Renderer. Der Moodle-Kern bleibt unverändert (R-CC-01).
- **Token-Modell** in drei Ebenen (global, semantisch, Komponente) als CSS Custom Properties mit Präfix `--ltq-`. SCSS dient nur zur Build-Zeit. Eine Abbildungsschicht verbindet die Tokens mit Bootstrap (`--bs-*`) und, ab Moodle 5.3, mit dem Moodle Design System (`--mds-*`).
- **Mandanten-Branding** ist ein validierter Token-Layer aus reinen CSS-Werten. Eine Markenänderung braucht keine SCSS-Kompilierung. Damit kann ein Tippfehler die Oberfläche nicht lahmlegen (US-E12-015).
- **Farbmodi:** Ab 5.3 übernimmt das Theme den Farbmodus des Kerns. Für 5.0 bis 5.2 ergänzt eine Kompatibilitätsschicht ihn mit demselben Verhalten. Der Umschalter erfüllt US-E12-003 AK1 bis AK8, ohne Inline-Skript im Eigencode.
- **Builder `local_ltqbuilder`** hält Daten, Schema, Revisionen, Rechte, Prüfungen und die Blockbibliothek. Das Theme liefert Tokens und Slots. Seiten werden als JSON nach versioniertem Schema gespeichert und serverseitig über Mustache gerendert.
- **Editor-Basis:** Eigenbau auf Basis der Moodle-JavaScript-Infrastruktur. GrapesJS wird als Basis nicht verwendet (Datenmodell, Barrierefreiheit, CSP; siehe ADR-0015).
- **Blockbibliothek:** 24 Blocktypen, davon 16 im MVP, jeder mit festen Barrierefreiheitsregeln.
- **Starter-Sites:** 12 Starter-Sites, davon 5 im MVP (US-E12-007), 5 in R2 (US-E12-008) und 2 als Vorschlag.
- **Budgets:** Theme-CSS zusätzlich zu Boost höchstens 60 KB gzip, initiales Theme-JavaScript höchstens 40 KB gzip je Seite (US-E12-009). Abschnitt 8 nennt die vollständige Liste.
- **Aufwand außerhalb des Phase-2-Backlogs:** MVP 104 bis 156 PT, R2 52 bis 83 PT (Schätzung). Die 145 PT für den Builder aus Phase 2 sind nach Bottom-up-Schätzung (154 bis 215 PT) um 10 bis 70 PT zu knapp (Abschnitt 9).

## 2 Faktenbasis aus dem Moodle-Kern

Alle Fakten sind Dateien bzw. Inhalte in github.com/moodle/moodle, Abruf 2026-11-14. Zweige: MOODLE_500_STABLE bis MOODLE_503_STABLE und main (6.0dev).

| Thema | 5.0 | 5.1 | 5.2 | 5.3 | 6.0 (main) | Beleg |
|---|---|---|---|---|---|---|
| public-Verzeichnis | nein | ja | ja | ja | ja | [F] Zweig je Version, Pfad `public/` bzw. Wurzel; `composer.json` enthält ab 5.1 `"haspublicdir": true` |
| Composer | `composer.json` mit `"type": "moodle-core"`, `provide moodle/lms` | ebenso | ebenso | ebenso | ebenso | [F] Pfad `composer.json` je Zweig |
| Bootstrap | 5.3.3 im Theme | 5.3.3 im Theme | 5.3.3 im Theme | 5.3.8 als Bundle | 5.3.8 | [F] 5.0: Pfad `theme/boost/thirdpartylibs.xml`; 5.1 und 5.2: Pfad `public/theme/boost/thirdpartylibs.xml`; 5.3: Pfad `lib/thirdpartylibs.xml` (Eintrag `bundles/bootstrap`) |
| Bootstrap-4-Kompatibilitätsschicht | vorhanden | vorhanden | vorhanden | vorhanden | vorhanden, Entfernung angekündigt | [F] main, Pfad `public/theme/boost/scss/moodle/bs4-compat.scss` (Vermerk „Final deprecation in 6.0“, MDL-84465) |
| Moodle Design System (MDS) | nein | nein | nur SCSS-Variablen `$mds-*` | SCSS-Variablen und CSS Custom Properties `--mds-*`, Komponenten | wie 5.3 | [F] 5.2: Pfad `public/theme/boost/scss/design-system/tokens/scss/`; 5.3: Pfade `lib/bundles/design-system/scss/tokens/_index_css_vars.scss` und `lib/bundles/design-system/js/components/` |
| MDS-Paket | nein | nein | `@moodlehq/design-system` ^2.1 | ^5.3.0 | ^5.3.0 | [F] Pfad `package.json` je Zweig |
| React | nein | nein | in `package.json` (^19.1) mit Infrastruktur `react_autoinit` und `mustache_react_helper`; Nutzung in Kernoberflächen nicht geprüft [A] | React 19.2.4 als Bundle, `react_component_renderable`; `block_timeline` in React | wie 5.3 | [F] 5.2: Pfade `public/lib/js/esm/src/react_autoinit.ts`, `public/lib/classes/output/mustache_react_helper.php`; 5.3: zusätzlich `lib/bundles/react`, `public/lib/classes/output/react_component_renderable.php`, `public/blocks/timeline/js/esm/`; `block_timeline` hat kein `templates/`-Verzeichnis mehr |
| Farbmodus (Dark Mode) in Boost | nein | nein | nein | ja, experimentell, ab Werk aus | ja | [F] 5.3: Pfade `public/theme/boost/classes/colour_mode.php`, `public/theme/boost/scss/moodle/dark.scss`, `public/theme/boost/templates/colour_mode_menu.mustache`, `public/theme/boost/settings.php` (Einstellungen `enablecolourmodes`, `defaultcolourmode`) |
| Farbmodus für Child-Themes | n/a | n/a | n/a | aktiv, wenn `boost` in `$THEME->parents` | ebenso | [F] `colour_mode::is_boost_theme()` in `public/theme/boost/classes/colour_mode.php` |
| Farbmodus-Speicherung | n/a | n/a | n/a | Nutzerpräferenz `theme_boost_colourmode` (light, dark, auto); für nicht Angemeldete Cookie gleichen Namens, Max-Age ein Jahr, SameSite=Lax | ebenso | [F] `colour_mode::PREFERENCE`, `get_browser_mode()`, `get_cookie_attributes()` |
| Farbmodus-Umschalter | n/a | n/a | n/a | nur für angemeldete Nicht-Gäste, Menü mit 3 Optionen | ebenso | [F] `colour_mode::can_choose_mode()`, `render_menu()` |
| Auflösung „System folgen“ | n/a | n/a | n/a | **Inline-Skript** im Kopf über Hook `before_standard_head_html_generation` | ebenso | [F] Pfad `public/theme/boost/classes/hook_listener.php` (`html_writer::script($js)`) |
| Ausgabe-Hooks | `before_html_attributes`, `before_standard_head_html_generation`, `before_standard_top_of_body_html_generation`, `before_footer_html_generation`, `after_standard_main_region_html_generation`, `before_http_headers`, `extend_url`; Navigation `primary_extend`, `secondary_extend` | wie 5.0 | wie 5.0 | zusätzlich `before_requirejs_config`, `before_import_map_config` | zusätzlich `before_help_icon_rendered` | [F] Pfad `lib/classes/hook/` (5.0) bzw. `public/lib/classes/hook/` |
| Hook-Callbacks per Konfiguration abschaltbar | ja | ja | ja | ja | ja | [F] `$CFG->hooks_callback_overrides` in `public/lib/classes/hook/manager.php` (5.3) bzw. `lib/classes/hook/manager.php` (5.0) |
| Inline-Skripte im Kern | ja | ja | ja | ja | ja | [F] 5.3: Pfad `public/lib/classes/output/requirements/page_requirements_manager.php` (RequireJS-Konfiguration und AMD-Initialisierung über `html_writer::script(...)`) |
| Routing (`r.php`, `core\router`) | ja | ja | ja | ja | ja | [F] 5.0: Pfad `r.php`; 5.3: Pfad `public/lib/classes/router/` |
| Backup-Unterstützung für local- und Theme-Plugins | ja | ja | ja | ja | ja | [F] 5.3: Pfade `public/backup/moodle2/backup_local_plugin.class.php`, `backup_theme_plugin.class.php` |
| Schrift | Systemschriften | Systemschriften | Systemschriften | Noto Sans und Noto Sans JP lokal, SIL OFL 1.1 | ebenso | [F] 5.3: Pfad `public/theme/boost/thirdpartylibs.xml`, `public/theme/boost/fonts/` |
| Icons | Font Awesome Free 6.7.2 | 6.7.2 | 6.7.2 | 6.7.2 (Code MIT, Schriften SIL OFL 1.1) | 6.7.2 | [F] 5.0: Pfad `theme/boost/thirdpartylibs.xml`; 5.3: Pfad `lib/thirdpartylibs.xml` |
| Boost-Layouts | `drawers.php`, `columns1.php`, `columns2.php`, `login.php`, `embedded.php`, `maintenance.php`, `secure.php` | gleich | gleich | gleich | gleich | [F] Pfad `theme/boost/layout/` bzw. `public/theme/boost/layout/`, Zuordnung in `config.php` |

Folgerungen [E]:
1. Das Theme braucht für 5.0 bis 5.2 eine eigene Dark-Palette und eigene Umschaltlogik. Ab 5.3 übernimmt es die Kernlogik (US-E12-010 AK6).
2. MDS-Kompatibilität ist ab 5.2 auf SCSS-Ebene und ab 5.3 auf CSS-Ebene möglich. Die Token-Abbildung wird per Feature Detection gewählt (Abschnitt 4.2).
3. Oberflächen in React (ab 5.3 z. B. `block_timeline`) lassen sich nicht per Mustache-Override anpassen. Sie folgen dem Theme nur über CSS Custom Properties. Das ist ein Grund für das Token-Modell auf CSS-Ebene.
4. Der Kern erzeugt selbst Inline-Skripte. „CSP ohne Inline-Skripte“ ist daher für den Eigencode erfüllbar (US-E19-002), für die Gesamtseite nur mit Hash oder Nonce. Das Gesamtkonzept regelt [ADR-0022](../adr/0022-security-und-privacy-architektur.md), Entscheidung 2.

## 3 Theme-Aufbau

### 3.1 Komponenten und Abgrenzung

```mermaid
flowchart TB
  subgraph S1[Schicht 1: Moodle-Kern unverändert]
    boost[theme_boost]
    core[Output API, Mustache, Hooks, MUC, File API, Backup API]
    mds[Moodle Design System ab 5.2 bzw. 5.3]
  end
  subgraph S2[Schicht 2: Theme]
    ltq[theme_ltq: Layouts, Overrides, Tokens, Farbmodi, Slots]
  end
  subgraph S3[Schicht 3: Plugin-Suite]
    builder[local_ltqbuilder: Seiten, Blöcke, Revisionen, Prüfungen, Starter-Sites]
    console[local_ltqconsole: Feature-Flags, Einstellungsansicht]
    presets[tool_ltqpresets: Presets JSON und CLI]
    next[block_ltqnext und weitere Blöcke]
  end
  subgraph S4[Schicht 4: KI-Paket, optional]
    ai[local_ltqaicore und Erweiterungen]
  end
  ltq -->|parents boost| boost
  ltq --> core
  ltq -.->|Token-Abbildung per Feature Detection| mds
  builder -->|registriert sich am Slot-Hook des Themes| ltq
  builder --> core
  console -->|liest Einstellungen und Flags| ltq
  console --> builder
  presets -->|setzt Theme- und Builder-Konfiguration| ltq
  ai -.->|nur neutrale Registrierungspunkte, ADR-0004| builder
```

Regeln [E]:
- `theme_ltq` ist ohne `local_ltqbuilder` vollständig lauffähig. Ohne Builder zeigen die Slots die Standardausgabe des Kerns.
- `local_ltqbuilder` kennt keine Theme-Interna. Er nutzt ausschließlich semantische und Komponenten-Tokens, jeweils mit Fallback-Wert in `var()`.
- Weder Theme noch Builder enthalten KI-Code oder kennen das KI-Paket (ADR-0004, R-KI-03). Erweiterungspunkte des Builders sind neutral (ADR-0015).

### 3.2 Dateistruktur `theme_ltq`

Ab 5.1 liegt das Theme unter `public/theme/ltq`, in 5.0 unter `theme/ltq` [F]. Der Inhalt ist in allen Versionen identisch.

```text
theme/ltq/
  version.php                    Abhängigkeit theme_boost, Freigabe 5.0 bis 5.3
  config.php                     parents boost, Layouts, Callbacks, Renderer-Fabrik
  lib.php                        SCSS-Callbacks (pre, main, extra, precompiled), pluginfile
  settings.php                   Einstellungsseite mit Reitern (admin_settingspage_tabs)
  db/
    access.php                   keine eigenen Rechte außer theme/ltq:editexpertscss
    hooks.php                    Listener für Ausgabe-Hooks und Slot-Hook
    events.php                   Beobachter user_loggedin (Farbmodus-Übernahme, AK7)
    upgrade.php                  Migration Präferenzen und Token-Schema
  classes/
    hook/slot_content.php        eigener Hook: Inhalte für Layout-Slots (Builder registriert sich)
    hook_listener.php            before_html_attributes, before_standard_head_html_generation, primary_extend
    compat/
      features.php               Feature Detection (Kernfarbmodus, MDS-Ebene, public-Pfad, Router)
      colourmode.php             Farbmodus für 5.0 bis 5.2, Brücke zum Kern ab 5.3
      paths.php                  Pfadauflösung mit und ohne public
    tokens/
      schema.php                 Token-Schema, Version, Validierung
      resolver.php               Verweise auflösen, Zirkelprüfung
      contrast.php               WCAG-Kontrast, konforme Varianten erzeugen
      palette.php                Tonleitern aus Markenfarben (OKLCH)
      css_writer.php             Brand-Layer als reines CSS
    output/
      core_renderer.php          erweitert theme_boost\output\core_renderer
    privacy/provider.php         Nutzerpräferenzen (Farbmodus, Darstellung)
    form/                        Einstellungsformulare mit Live-Vorschau
  layout/
    drawers.php                  Standard, Kurs, Aktivität, Admin
    frontpage.php                Startseite mit Slot frontpage
    dashboard.php                Dashboard mit Slot dashboard (R2)
    course.php                   Kursseite mit Slot coursehome (R2)
    focus.php                    Fokusansicht
    login.php                    Login mit Slot login
    columns1.php, embedded.php, maintenance.php, secure.php
  templates/
    layout_*.mustache            eigene Layout-Templates
    components/*.mustache        Theme-Komponenten (Umschalter, Darstellungsmenü, Karten)
    theme_boost/*.mustache       Overrides von Boost-Templates
    core/*.mustache              Overrides von Kern-Templates
    core_courseformat/..., core_course/..., block_myoverview/...
  amd/src/
    colourmode.js                Umschalter, Präferenz, Cookie
    appearance.js                Darstellungsmenü
    lazy.js                      Lazy Loading per data-Attribut
  js/colourmode-boot.js          synchrones externes Startskript (unter 1 KB), kein Inline-Code
  scss/
    tokens/_global.scss          globale Tokens (Defaultwerte)
    tokens/_semantic.scss        semantische Tokens light und dark
    tokens/_component.scss       Komponenten-Tokens
    bridge/_bootstrap.scss       Abbildung auf --bs-*
    bridge/_mds.scss             Abbildung auf --mds-* (5.3), SCSS-Variablen (5.2)
    bridge/_boost-dark.scss      Dark-Palette für 5.0 bis 5.2
    base/, components/, layouts/, utilities/
    motion/_tokens.scss
  fonts/                         WOFF2, Lizenztexte (SIL OFL 1.1)
  pix/                           Logos der Starter-Sites, SVG-Icons mit Lizenznachweis
  lang/en/theme_ltq.php, lang/de/theme_ltq.php
  tests/ behat/, phpunit/, visual/
  thirdpartylibs.xml, REUSE.toml, LICENSES/
```

### 3.3 Layouts

US-E12-006 verlangt mindestens 6 dokumentierte Layouts. Das Theme liefert 8.

| Layout-Template | Moodle-Seitentypen (`$PAGE->pagelayout`) | Slot | Besonderheiten | Stories |
|---|---|---|---|---|
| `layout_frontpage` | frontpage | `frontpage` (Builder) | ohne Builder: Kern-Startseite | US-E13-001, US-E12-007 |
| `layout_dashboard` | mydashboard, mycourses | `dashboard` (R2) | Fristen und Kursübersicht oben | US-E02-002, US-E02-003, US-E13-004 |
| `layout_course` | course, coursecategory | `coursehome` (R2) | Kurs-Header mit „Weiter lernen“, Slot oberhalb der Abschnitte | US-E03-001, US-E13-005 |
| `layout_incourse` | incourse | keiner | Aktivitätsnavigation vor und zurück | US-E03-009 |
| `layout_focus` | incourse mit Fokusmodus | keiner | Navigation und Blöcke ausgeblendet, per Taste einblendbar | US-E12-006, US-E03-004 |
| `layout_login` | login | `login` | Pflichtblock Anmeldeformular und SSO | US-E01-001, US-E13-006, US-E15-004 |
| `layout_standard` | standard, admin, report, mypublic, base | keiner | Drawer-Layout von Boost | US-E12-006 |
| `layout_minimal` | popup, frametop, embedded, print, redirect, maintenance, secure | keiner | Boost-Layout unverändert genutzt | n/a |

Slot-Mechanik [E]: Das Layout löst den Theme-Hook `theme_ltq\hook\slot_content` mit Slot-Name und Kontext aus. Ist ein Callback registriert und liefert er Inhalt, wird dieser gerendert, sonst die Kernausgabe. Moodle-Hooks können von jedem Plugin definiert werden [F: Hook-Manager und Beschreibungsschnittstelle `described_hook` in `public/lib/classes/hook/`]. So kennt das Theme den Builder nicht, und der Builder kann ohne Theme-Änderung weitere Slots bedienen.

### 3.4 Template-Overrides und Renderer

Grundsatz [E]: Nur überschreiben, was für eine Must- oder Should-Story nötig ist. Jeder gefundene Barrierefreiheitsfehler in einem Kern-Template wird parallel upstream gemeldet (Phase 2, Upstream first). Jeder Override bekommt einen Vertragstest: Die CI vergleicht das Original-Template je Zweig mit einer gespeicherten Prüfsumme. Ändert der Kern das Template, schlägt der Test an, und der Override wird geprüft.

Alle Templates existieren in MOODLE_500_STABLE und MOODLE_503_STABLE [F], soweit nicht anders vermerkt (Pfade `lib/templates/`, `course/format/templates/`, `course/templates/`, `blocks/myoverview/templates/`, `theme/boost/templates/`, ab 5.1 mit Präfix `public/`).

| Nr. | Überschriebenes Template | Grund | Stories | Risiko bei Kernänderungen |
|---|---|---|---|---|
| T01 | `theme_boost/navbar` | flache Primärnavigation, Farbmodus-Umschalter, Darstellungsmenü | US-E02-004, US-E12-003, US-E01-008 | mittel |
| T02 | `theme_boost/primary-drawer-mobile` | mobile Navigation, Zielgrößen | US-E04-001, US-E04-002 | mittel |
| T03 | `theme_boost/footer` | Links Barrierefreiheitserklärung und Barriere-Meldung, Herstellerhinweis abschaltbar | US-E18-005, US-E18-006, US-E15-004 | niedrig |
| T04 | `theme_boost/login` | Login-Layout mit Slot, Branding | US-E01-001, US-E13-006, US-E15-004 | mittel |
| T05 | `core/loginform` | SSO als Hauptweg, Reihenfolge, Fehlermeldungen | US-E01-002, US-E01-003 | hoch (sicherheitsrelevant) |
| T06 | `theme_boost/colour_mode_menu` (nur 5.3 und 6.0) | Umschalter mit 1 Klick statt Menü | US-E12-003 AK5, US-E12-010 AK6 | mittel, Funktion ist experimentell |
| T07 | `core/skip_links` | zusätzliche Sprunglinks | US-E02-009 | niedrig |
| T08 | `core/navbar` (Brotkrumen) | konsistente Orientierung | US-E02-009 | niedrig |
| T09 | `core/moremenu` (5.0 bis 5.2); ab 5.3 bindet `theme_boost/navbar` stattdessen `core/primarymoremenu` ein, die Primär- und Sekundärnavigation rendert die React-Komponente `core/nav/Nav` bzw. `core/nav/PrimaryNav`, ein Mustache-Override wirkt dort nur auf den Fallback ohne JavaScript (`core/moremenu_children`) [F] | flache Navigation ohne versteckte Hauptpunkte | US-E02-004 | hoch ab 5.3; ab 5.3 Anpassung über Tokens und `primary_extend` statt Override |
| T10 | `core/user_menu` | Einstieg Darstellungsmenü | US-E01-008, US-E12-003 AK6 | mittel |
| T11 | `core/full_header` | Kurs-Header mit „Weiter lernen“ | US-E03-001 | mittel |
| T12 | `core/activity_header` | Abschluss und Voraussetzungen verständlich | US-E03-003, US-E03-007 | mittel |
| T13 | `core_courseformat/local/content/section` | einklappbare Abschnitte mit gemerktem Zustand | US-E03-002 | hoch (reaktiver Kurseditor) |
| T14 | `core_courseformat/local/content/cm` | Aktivitätskarte | US-E03-003 | hoch |
| T15 | `core_courseformat/local/content/cm/completion` | Abschlussanzeige | US-E03-003 | hoch |
| T16 | `core_courseformat/local/content/cm/availability` | verständliche Voraussetzungen | US-E03-007 | mittel |
| T17 | `core_course/activity_navigation` | vor und zurück | US-E03-009 | niedrig |
| T18 | `core_course/coursecard` | Kurskarten mit Fortschritt | US-E02-003 | niedrig |
| T19 | `block_myoverview/view-cards` | Kursübersicht mit Fortschritt | US-E02-003 | mittel |
| T20 | `core/progress_bar` | barrierefreier Fortschritt | US-E08-005 | niedrig |
| T21 | `core/help_icon` | kontextuelle Hilfe | US-E14-015 | niedrig; ab 6.0 Hook `before_help_icon_rendered` [F] bevorzugen |
| T22 | `core/signup_form_layout` | Einwilligungen bei Selbstregistrierung | US-E01-004 | mittel |
| T23 | `mod_assign/grading_actions` (Ergänzung Inkrement 16) | Tab-Folge der Bewertungsansicht: „Speichern und nächste“ zuerst | US-E06-001 AK3 | mittel (5.3 abweichend, Prüfsumme je Zweig) |
| T24 | `core_courseformat/local/activitychooser/item` (Ergänzung Inkrement 16) | eine Zeile Beschreibung je Kachel der Aktivitätsauswahl | US-E05-003 AK2 | mittel (drei Varianten: 5.1 Klasse `pb-1` am Link, 5.2 nur Reihenfolge der Attribute, 5.3 `disabled`/`disabledreason`; Prüfsumme je Zweig) |
| T25 | `core/form_autocomplete_input` (Ergänzung Inkrement 16, CI-Runde 2) | Eingabefeld der Autovervollständigung ohne `list` auf die Vorschlagsliste (`ul`), dazu `aria-controls`: gültige Rolle `combobox` (Kernbefund axe `aria-allowed-role`, QA-TH0.3.0-029) | US-E18-001, US-E06-001 | niedrig (Kern-Template auf allen Zweigen gleich, Prüfsumme je Zweig) |

Ergänzung zu T17 ab 5.3 [E] (Inkrement 15, QA-TH0.2.0-003): MOODLE_503_STABLE bringt bei aktivierter linearer Navigation eine klebende Fußleiste mit „Previous“, „Next“ und dem Abschlussknopf (`core_courseformat/local/linearnavigation/footer_content`, Hook-Listener `add_course_navigation_sticky_footer`). Steht T17 auf der Seite, überschreibt `theme_ltq` dieses Template und lässt dort „Previous“ und „Next“ weg; Abschlussknopf und „Back to course“ bleiben. Die Daten kommen über die Methode `render_local__linearnavigation__footer_content()` des vorhandenen Renderers (Feature Detection: die Klasse existiert erst ab 5.3), der Vertragstest beobachtet das Template nur, wo es existiert.

Nicht überschreibbar [F]: `block_timeline` ab 5.3 (React, keine Mustache-Templates mehr) sowie die Primär- und Sekundärnavigation ab 5.3 bei aktivem JavaScript (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/theme/boost/templates/navbar.mustache, public/lib/templates/primarymoremenu.mustache, public/lib/js/esm/src/nav/Nav.tsx, public/lib/js/esm/src/nav/PrimaryNav.tsx; UPGRADING.md 5.3). Anpassung nur über Tokens. Die Lernenden-Fristen (US-E02-002) zeigt deshalb das Dashboard-Layout mit eigenem Template; `block_timeline` bleibt optional.

Ergänzung Paket 2 [E] (Inkrement 16, `theme_ltq` 0.3.0, Entscheidung zu OP-7.T12): Abgabestatus (US-E06-017) und Bewertungszusammenfassung der Aufgabe sind in 5.1 bis 5.3 `html_table` in `mod_assign\output\renderer` ohne Template. Es gibt keinen Renderer-Override für `mod_assign` und keine Ausnahme von der Renderer-Regel: Die vorhandene Methode `main_content()` von `theme_ltq\output\core_renderer` stellt auf der Hauptseite der Aufgabe eigene Bereiche (Templates `theme_ltq/assign_submission_status` und `theme_ltq/assign_grading_progress`, Daten über die API von `mod_assign`) vor die Ausgabe des Kerns, die unverändert darunter bleibt. Der Einreichungsweg des Kerns (`mod_assign/user_submission_actionmenu`) wird im Vertrag beobachtet. T10 `core/user_menu`, T09 `core/moremenu` und T02 `theme_boost/primary-drawer-mobile` werden für US-E01-008 und US-E02-004 nicht überschrieben: Eintrag „Darstellung“ über den Hook `core_user\hook\extend_user_menu`, flache Navigation über `core\hook\navigation\primary_extend` (beide in 5.1 bis 5.3); die drei Templates werden im Vertrag beobachtet. T23 und T24 haben zusätzlich zur Prüfung der Kontextvariablen eine Prüfsumme je Zweig.

Weitere Overrides aus dem Phase-2-Backlog sind dort bereits geschätzt und werden hier nur referenziert: Bewertungsansicht (`neu:theme_bewertungsansicht`), Kommunikation (`neu:theme_kommunikation_overrides`), Kurseditor (`neu:theme_kurseditor`), Lernpfad (`neu:theme_lernpfad`), Diagramme (`neu:theme_diagramme_a11y`), Abgabestatus (`neu:theme_abgabestatus`). Für diese Pakete gilt dieselbe Regel mit Vertragstest.

Renderer [E]: genau eine Klasse `theme_ltq\output\core_renderer` (erbt von `theme_boost\output\core_renderer` [F: Pfad `public/theme/boost/classes/output/core_renderer.php`]). Sie liefert Kontextdaten für T01, T10 und T11, stellt `colour_mode_menu()` für 5.0 bis 5.2 bereit und löst die Slots aus. Weitere Renderer-Overrides (Kurs, Fragen) sind ausgeschlossen, solange ein Template-Override genügt.

Hooks [E]: `before_html_attributes` (Attribute `data-bs-theme`, `data-colourmode`, `dir`, Kategorie-Branding), `before_standard_head_html_generation` (externes Farbmodus-Startskript, Preload der Schriften), `primary_extend` (Navigationspunkte aus der Steuerkonsole). Alle Hooks existieren ab 5.0 [F].

### 3.5 Kompatibilitätsschicht

US-E12-010 verbietet Versionsvergleiche außerhalb einer Schicht. Alle Prüfungen liegen in `theme_ltq\compat\features`.

| Merkmal | Erkennung (Feature Detection) | Verhalten | Fallback |
|---|---|---|---|
| Kernfarbmodus | `class_exists('\theme_boost\colour_mode')` | Kernpräferenz und Kernumschalter nutzen (T06) | eigene Logik in `compat\colourmode` |
| MDS-Ebene | Datei `lib/bundles/design-system/scss/tokens/_index_css_vars.scss` bzw. SCSS `variable-exists(mds-color-blue-500)` | Brücke `bridge/_mds.scss` aktivieren | nur Bootstrap-Brücke |
| public-Pfad | `$CFG->dirroot` und `$CFG->root` statt fester Pfade | Pfade über `compat\paths` | n/a |
| Router | `class_exists('\core\router')` | Landingpages unter `/p/{slug}` [A: Routendefinition für Plugins im Spike prüfen] | `/local/ltqbuilder/view.php?slug=` |
| Hook `before_help_icon_rendered` | `class_exists` | Hilfe ohne Template-Override | T21 |
| BS4-Kompatibilität | statische Analyse | keine Nutzung von `data-toggle`, `ml-*`, `float-left` (US-E12-010 AK5) | n/a |

### 3.6 Einstellungen mit progressive Disclosure

Die Theme-Einstellungen sind in vier Stufen gegliedert. Die Steuerkonsole zeigt Stufe 1 und 2 durchsuchbar an (US-E14-002, US-E14-003). Stufe 3 erscheint nach „Erweiterte Optionen anzeigen“, Stufe 4 nur mit der Capability `theme/ltq:editexpertscss`. Jede Einstellung hat Standardwert, Hilfetext und Live-Vorschau (R-UX-02).

| Stufe | Reiter | Einstellungen | Standard | Stories |
|---|---|---|---|---|
| 1 Marke | Marke | Logo (SVG oder PNG, Pflicht-Alternativtext), Favicon, Primärfarbe, Akzentfarbe, Schrift aus kuratierter Liste mit Lizenzangabe | Logo Platzhalter, Farben aus Starter-Site | US-E15-001, US-E15-002 |
| 1 Marke | Login | Hintergrundbild, Begrüßungstext, Hinweis, Anbieterhinweis an oder aus | ohne Bild, kein Anbieterhinweis | US-E15-004 |
| 2 Darstellung | Farbmodi | Farbmodi aktiv, Standardmodus (System folgen), Umschalter in Kopfleiste an oder aus (AK8) | aktiv, System, Umschalter an | US-E12-003 |
| 2 Darstellung | Navigation und Layout | Primärnavigation, Inhaltsbreite, Kursabschnitte eingeklappt, Fokusansicht verfügbar | laut Starter-Site | US-E02-004, US-E12-006 |
| 2 Darstellung | Darstellungsmenü | angebotene Optionen (Schriftgröße, leseerleichternde Schrift, reduzierte Bewegung) | alle an | US-E01-008, US-E18-008 |
| 3 Erweitert | Tokens | Editor für semantische Tokens mit Kontrastprüfung, Radius- und Abstandsskala | aus Starter-Site | US-E12-001 |
| 3 Erweitert | Kategorien | Unterbranding je Kategorie (R2) | aus | US-E15-011 |
| 3 Erweitert | App | Stil für die offizielle App | aus Tokens abgeleitet | US-E04-003 |
| 4 Experte | Eigenes SCSS | SCSS mit Validierung, Staging-Kompilierung, Rückfall | leer | US-E12-015 |
| 4 Experte | Austausch | Token-JSON exportieren und importieren, ab R2 DTCG | n/a | US-E14-007, US-E20-004, US-E12-002 |
| 4 Experte | Diagnose | aktive Kompatibilitätspfade, Budgetmessung, letzter Kompilierungslauf | n/a | US-E12-010 |

Alle Werte sind über Presets (`tool_ltqpresets`) exportier- und per CLI ausrollbar (US-E14-007, US-E14-008).

## 4 Token-Modell

### 4.1 Ebenen

| Ebene | Zweck | Benennung | Beispiele | Wer ändert |
|---|---|---|---|---|
| Global (Primitiv) | Rohwerte ohne Bedeutung: Tonleitern, Skalen | `--ltq-g-<kategorie>-<name>-<stufe>` | `--ltq-g-color-brand-500`, `--ltq-g-color-neutral-0`, `--ltq-g-space-4`, `--ltq-g-radius-2`, `--ltq-g-font-size-3`, `--ltq-g-duration-2` | System (aus Markenfarben berechnet) |
| Semantisch | Bedeutung, je Farbmodus eigener Wert | `--ltq-<rolle>-<eigenschaft>[-<zustand>]` | `--ltq-color-surface-page`, `--ltq-color-text-default`, `--ltq-color-text-muted`, `--ltq-color-action-primary-bg`, `--ltq-color-action-primary-bg-hover`, `--ltq-color-focus-ring`, `--ltq-color-feedback-danger-text`, `--ltq-font-family-body`, `--ltq-motion-duration-short` | Admin über Stufe 3, Starter-Sites |
| Komponente | Bindung einer Komponente an semantische Tokens | `--ltq-<komponente>-<eigenschaft>[-<variante>]` | `--ltq-button-radius`, `--ltq-card-bg`, `--ltq-hero-overlay`, `--ltq-navbar-bg`, `--ltq-block-gap` | Theme-Entwicklung; Builder-Blöcke |

Regeln [E]:
- Komponenten verweisen nur auf semantische Tokens, semantische nur auf globale (keine Sprünge, keine Literale). Die Stylelint-Regel aus US-E12-001 AK1 erzwingt 0 Hex-Literale außerhalb `scss/tokens/`.
- Farbmodi ändern nur die semantische Ebene. Globale Tonleitern sind modusunabhängig.
- Builder-Blöcke nutzen nur Komponenten- und semantische Tokens, immer mit Fallback, z. B. `var(--ltq-card-bg, var(--bs-body-bg))`.
- Token-Schema (JSON) mit Version `tokens/1.x`. Das Austauschformat im MVP ist dieses JSON (US-E14-007, US-E20-004), DTCG folgt in R2 (US-E12-002).

### 4.2 Abbildung auf Bootstrap und Moodle Design System

```mermaid
flowchart LR
  B[Markeneingaben: Primär, Akzent, Schrift, Radius] --> G[Globale Tokens --ltq-g-*]
  G --> S[Semantische Tokens --ltq-* light und dark]
  S --> K[Komponenten-Tokens --ltq-komponente-*]
  S --> BS[Bootstrap-Brücke: --bs-primary, --bs-body-bg, --bs-link-color, --bs-btn-* je Variante]
  S --> MDS[MDS-Brücke ab 5.3: --mds-bg-surface-*, --mds-bg-interactive-*, --mds-text-link-*, --mds-border-interactive-*]
  BS --> BoostUI[Boost- und Kernoberflächen in Mustache]
  MDS --> ReactUI[Kernoberflächen in React, MDS-Komponenten]
  K --> Own[Theme-Komponenten und Builder-Blöcke]
```

Fakten: Das MDS in 5.3 hat Primitive (z. B. `--mds-color-blue-*`, `--mds-color-gray-*`), semantische Gruppen (z. B. `--mds-bg-feedback-*`, `--mds-bg-interactive-*`, `--mds-bg-surface-*`, `--mds-text-link-*`) und Komponenten-Tokens (z. B. `--mds-activity-icon-*`, `--mds-bg-switch-*`) [F: Pfad `lib/bundles/design-system/scss/tokens/_index_css_vars.scss`, 359 Zeilen]. Boost leitet ab 5.2 Bootstrap-Grauwerte aus MDS-Variablen ab [F: Pfad `public/theme/boost/scss/preset/default.scss`].

Entscheidung [E]: Unser Modell folgt derselben Dreiteilung. Die Brücke setzt `--mds-*` und `--bs-*` aus unseren semantischen Tokens, nicht umgekehrt. So bleibt das Modell auf 5.0 und 5.1 ohne MDS gleich (US-E12-001 AK2, AK3; US-E12-010 AK7). Die Brücke ist eine generierte Zuordnungstabelle (`bridge/_mds.scss`), die bei jedem MDS-Update gegen die Token-Liste des Kerns geprüft wird. Neue, nicht zugeordnete MDS-Tokens meldet die CI als Warnung.

Grenze [A]: Bootstrap-Variablen, die zur Build-Zeit mit SCSS-Funktionen berechnet werden (z. B. Button-Varianten), werden in der Brücke über komponentenbezogene Custom Properties (`--bs-btn-bg`, `--bs-btn-hover-bg` usw.) je Variante überschrieben. Die vollständige Liste entsteht im Theme-Gerüst; Restlücken zeigt der visuelle Regressionstest.

### 4.3 Farbmodi und Umschalter

Modi im MVP: Hell, Dunkel, System folgen. Ab R2 zusätzlich Hochkontrast (US-E12-013). Nutzerindividuelle Paletten sind ausgeschlossen (US-E12-014).

Umsetzung je Akzeptanzkriterium von US-E12-003:

| AK | Umsetzung | Version 5.0 bis 5.2 | Version 5.3 und 6.0 |
|---|---|---|---|
| AK1 kein Aufblitzen | Server rendert bei expliziter Wahl das passende `data-bs-theme`. Für „System folgen“ setzt ein **externes, synchrones** Startskript (`js/colourmode-boot.js`, unter 1 KB) das Attribut vor dem ersten Rendern. | eigenes Startskript | Kern-Callback mit Inline-Skript im SaaS über `$CFG->hooks_callback_overrides` abgeschaltet [F: Mechanismus], eigenes Startskript übernimmt. Self-Hosting: Kern-Skript bleibt, CSP-Hash dokumentiert |
| AK2 geräteübergreifend | Nutzerpräferenz | `theme_ltq_colourmode` | `theme_boost_colourmode` [F]; Upgrade-Schritt übernimmt bestehende Werte einmalig |
| AK3 Kontrast | Semantische Tokens beider Modi werden beim Build und bei jeder Markenänderung auf 4.5:1 bzw. 3:1 geprüft. axe-core läuft auf allen 20 Referenzseiten in beiden Modi | eigene Dark-Palette `bridge/_boost-dark.scss` | Kern-Palette `dark.scss` [F] plus unsere Token-Werte |
| AK4 Tastatur, Name, Zustand | `button` mit `aria-pressed` und zugänglichem Namen „Dunkelmodus“, sichtbarer Fokus über `--ltq-color-focus-ring` | Komponente `components/colourmode_toggle` | Override T06 |
| AK5 1 Klick ohne Neuladen | Umschalter wechselt Hell und Dunkel, speichert per Webservice `core_user_set_user_preferences` [A: Freigabe der Präferenz für den Webservice im Spike prüfen] | ja | ja |
| AK6 drei Wahlorte, ein Zustand | Kopfleiste, Benutzermenü (T10), Profilseite „Darstellung“ lesen dieselbe Präferenz; „System folgen“ nur in Menü und Profil | ja | ja, Kern-Menü wird ersetzt, nicht verdoppelt (US-E12-010 AK6) |
| AK7 nicht angemeldet | Umschalter auch für Gäste; Cookie mit Max-Age 365 Tage, SameSite=Lax, technisch notwendig; Beobachter auf `\core\event\user_loggedin` übernimmt den Cookie-Wert nur ohne vorhandene Präferenz | Cookie `theme_ltq_colourmode` | Cookie `theme_boost_colourmode`, den der Kern für nicht Angemeldete bereits liest [F]; der Kern zeigt Gästen keinen Umschalter [F], unser Override schon |
| AK8 Umschalter ausblendbar | Einstellung `theme_ltq/headertoggle`, in der Steuerkonsole sichtbar; Menü und Profil bleiben | ja | ja |

```mermaid
sequenceDiagram
  participant B as Browser
  participant S as Server (theme_ltq)
  participant P as Präferenz bzw. Cookie
  B->>S: Seitenaufruf
  S->>P: Modus lesen (Präferenz, sonst Cookie, sonst Standard)
  S-->>B: HTML mit data-colourmode und data-bs-theme
  Note over B: colourmode-boot.js (extern, synchron) löst "System" vor dem ersten Rendern auf
  B->>B: Klick auf Umschalter (AK5)
  B->>B: data-bs-theme sofort setzen
  alt angemeldet
    B->>S: Präferenz speichern (Webservice)
  else nicht angemeldet
    B->>P: Cookie setzen (365 Tage, AK7)
  end
```

Voraussetzung im Preset [E]: In 5.3 stellt das Standard-Preset `theme_boost/enablecolourmodes` auf an und `theme_boost/defaultcolourmode` auf „System“ (AK1). Der Kern kennzeichnet die Funktion als experimentell und warnt, dass ungeprüfte Plugins im Dunkelmodus hell bleiben können [F: Sprachstring `enablecolourmodes_desc`]. Deshalb wird die Dunkelmodus-Prüfung Teil der Aufnahmekriterien der Plugin-Suite (Ergänzung zu ADR-0010, siehe offene Punkte).

### 4.4 Mandanten-Branding

Ein Mandant entspricht einer Instanz (Phase 4, „Mandanten innerhalb einer Instanz“ bewusst nicht). Branding ist deshalb Instanzkonfiguration.

| Eingabe | Abgeleitete Tokens | Prüfung | Story |
|---|---|---|---|
| Primärfarbe | Tonleiter `brand-50` bis `brand-900` (OKLCH), Aktions-, Link- und Fokus-Tokens in Hell und Dunkel | konforme Variante für Text und UI bei unter 4.5:1 bzw. 3:1, beide Werte angezeigt | US-E15-001 AK1, AK2 |
| Akzentfarbe | Tonleiter `accent-*`, Hervorhebungen | wie oben | US-E15-001 |
| Logo, Favicon | keine Tokens; SVG wird bereinigt | Skripte und externe Referenzen entfernt, Pflicht-Alternativtext | US-E15-001 AK3, AK4 |
| Schrift | `--ltq-font-family-body`, `--ltq-font-family-heading` | Lizenz, Format WOFF2, Budget 2 Familien und 4 Schnitte | US-E15-002, US-E12-009 AK4 |
| Radius, Dichte | Radius- und Abstandsskala | Mindestzielgröße 24 px (WCAG 2.5.8) bleibt erhalten | US-E04-002 |
| Kategorie-Unterbranding (R2) | nur Logo und Akzent, als Custom Properties unter `[data-ltq-category="<id>"]` | wie Akzentfarbe | US-E15-011 |

Ablauf [E]:
1. Eingaben werden gegen das Token-Schema validiert (Typ, Bereich, Verweise, Zirkel).
2. PHP berechnet die globalen und semantischen Werte und prüft alle festgelegten Text-Hintergrund-Paare beider Modi.
3. `css_writer` erzeugt den Brand-Layer als reines CSS (nur Custom Properties, unter 4 KB gzip). Er wird über den `extrascsscallback` [F: Mechanismus in Boost, Pfad `public/theme/boost/config.php`] an das kompilierte Theme angehängt. Da er keine SCSS-Logik enthält, kann er nicht an der Kompilierung scheitern.
4. Umschaltung atomar über die Theme-Revision; das vorherige gültige CSS bleibt bis dahin aktiv (US-E12-015 AK3).
5. Eigenes SCSS (Stufe 4) wird getrennt validiert und in einem Staging-Lauf kompiliert [A: Kompilierung über die Theme-API außerhalb der Auslieferung im Spike bestätigen]. Bei Fehlern greift das zuletzt gültige CSS bzw. das Standard-CSS (US-E12-015 AK4).
6. Jede Änderung wird im Konfigurationsprotokoll vermerkt (US-E14-011, R2; im MVP Moodle-Konfigurationslog).

Partner-Branding (US-E15-007, R2) nutzt dasselbe Paket, eingespielt durch die SaaS-Schicht. Die SaaS-Schicht schreibt Theme-Einstellungen ausschließlich über Presets, nie direkt in die Datenbank.

### 4.5 Build-Pipeline und Prüfungen

```mermaid
flowchart LR
  src[SCSS, Tokens, Templates, ES-Module] --> lint[Stylelint: keine Hex-Literale, logische Eigenschaften, Motion-Tokens]
  lint --> build[Grunt bzw. Moodle-Build: AMD-Module, SCSS-Test-Kompilierung je Zweig]
  build --> budget[Budgetprüfung gzip: CSS, JS, Fonts]
  budget --> vr[Visuelle Regression: 20 Referenzseiten x Light, Dark, RTL x 5.0 bis 5.3]
  vr --> a11y[axe-core und Lighthouse]
  a11y --> contract[Vertragstests der Overrides gegen Kern-Templates]
  contract --> rel[Release mit SBOM und REUSE]
```

### 4.6 Typografie, Icons, Bewegung, RTL

- **Schriften [E]:** Standard ist Noto Sans (SIL OFL 1.1). Der Kern liefert sie ab 5.3 lokal mit [F]. Für 5.0 bis 5.2 bringt das Theme ein Latin-Subset mit. Leseerleichternde Schriften im Darstellungsmenü sind Atkinson Hyperlegible und Lexend (SIL OFL 1.1, Phase 2). Die kuratierte Liste für Marken umfasst nur OFL- oder Apache-2.0-Schriften mit Lizenztext im Paket. Es gibt keine externen Schrift-Hosts (US-E15-002 AK1, R-DS-02).
- **Icons [E]:** Kern-Icons über das Font-Awesome-Icon-System des Kerns (Font Awesome Free 6.7.2 [F]), damit keine zweite Icon-Schrift lädt. Eigene Icons für Builder-Blöcke und Starter-Sites als SVG-Sprite aus einer frei lizenzierten Sammlung (Kandidaten: Lucide, ISC; Tabler Icons, MIT) [A: Lizenzen vor Aufnahme prüfen]. Dekorative Icons bekommen `aria-hidden="true"`, bedeutungstragende einen Text.
- **Bewegung:** Motion-Tokens für Dauer und Easing. Bei `prefers-reduced-motion: reduce` gelten 0,01 s, Karussells starten nicht automatisch (US-E12-004).
- **RTL:** nur logische CSS-Eigenschaften (US-E12-005 AK1). Icons mit Richtungsbedeutung werden per Klasse gespiegelt. [A] Ob der Kern für RTL-Sprachen eine gespiegelte CSS-Variante erzeugt, prüft der Theme-Spike. Logische Eigenschaften bleiben in beiden Fällen korrekt.

## 5 Builder-Datenmodell

### 5.1 Architektur

```mermaid
flowchart TB
  subgraph Editor[Editor im Browser, nur Bearbeitungsmodus]
    tree[Struktur: Abschnitte und Blöcke, Tastatur und Menü statt nur Ziehen]
    props[Eigenschaften: Formulare aus Blockschema]
    prev[Vorschau: serverseitig gerendert, sandboxed iframe, Breakpoints, Light, Dark, RTL, Ansicht als Rolle]
    check[Prüfliste: Barrierefreiheit, Pflichtfelder]
  end
  subgraph Server[local_ltqbuilder]
    ws[Webservices mit Capability und sesskey]
    reg[Blockregister: Typ, Version, Schema, Template, Prüfregeln, Datenquelle]
    val[Schema-Validierung und Bereinigung]
    rules[Prüfregeln vor Veröffentlichung]
    rev[Revisionen und Sperren]
    render[Renderer: Mustache, MUC-Cache]
    starter[Starter-Site-Installer]
  end
  db[(Tabellen local_ltqbuilder_*)]
  files[(File API: Medien)]
  slot[Slot-Hook theme_ltq]
  tree --> ws
  props --> ws
  prev --> ws
  check --> ws
  ws --> val --> rev --> db
  ws --> rules
  rules --> reg
  render --> reg
  render --> db
  render --> files
  slot --> render
  starter --> rev
```

### 5.2 Tabellen

| Tabelle | Wichtige Felder | Zweck |
|---|---|---|
| `local_ltqbuilder_page` | id, uuid, contextid, kind (frontpage, landing, login, dashboard, coursehome), slug, lang, visibility (public, loggedin, role), publishedrevid, draftrevid, provenance, timecreated, timemodified | Seite und Zuordnung |
| `local_ltqbuilder_revision` | id, pageid, schemaversion, document (JSON, Text), status (draft, published, archived, scheduled), checkresult (JSON), checksum, userid, timecreated, publishfrom, publishuntil, restoredfrom | unveränderliche Revisionen |
| `local_ltqbuilder_lock` | pageid, userid, timeacquired, timeexpires | Bearbeitungssperre (US-E13-008 AK3) |
| `local_ltqbuilder_template` | id, contextid, name, document, sharing (private, category, system), userid | eigene Blockvorlagen (R2, US-E13-012) |
| `local_ltqbuilder_starter` | id, starterkey, version, installedat, manifest (JSON) | installierte Starter-Sites und deren Objekte (US-E12-007 AK3) |

Medien liegen in der File API (Komponente `local_ltqbuilder`, Bereich `media`, `itemid` = Seiten-ID). Das Dokument referenziert Dateien über Dateiname und Inhalts-Prüfsumme, nicht über URLs.

### 5.3 JSON-Schema-Skizze

Schema-Dialekt JSON Schema 2020-12. Das Schema wird mit dem Plugin veröffentlicht (R-OS-08) und von Export, Import und Starter-Sites genutzt.

Seitendokument (gekürzt):

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:ltq:builder:page:1",
  "title": "Builder-Seite",
  "type": "object",
  "required": ["schemaVersion", "meta", "sections"],
  "additionalProperties": false,
  "properties": {
    "schemaVersion": { "type": "string", "pattern": "^1\\.[0-9]+\\.[0-9]+$" },
    "meta": {
      "type": "object",
      "required": ["title", "lang"],
      "properties": {
        "title": { "type": "string", "minLength": 1, "maxLength": 120 },
        "description": { "type": "string", "maxLength": 300 },
        "lang": { "type": "string", "pattern": "^[a-z]{2,3}(_[a-z]+)?$" },
        "headingStart": { "enum": [1, 2] },
        "provenance": { "type": "string" }
      }
    },
    "sections": {
      "type": "array",
      "maxItems": 40,
      "items": { "$ref": "#/$defs/section" }
    }
  },
  "$defs": {
    "section": {
      "type": "object",
      "required": ["id", "layout", "columns"],
      "properties": {
        "id": { "type": "string", "format": "uuid" },
        "label": { "type": "string", "description": "zugänglicher Name, Pflicht bei landmark=true" },
        "landmark": { "type": "boolean" },
        "layout": { "enum": ["full", "contained", "narrow"] },
        "background": { "enum": ["surface", "surface-alt", "brand", "brand-subtle", "image"] },
        "spacing": { "enum": ["none", "s", "m", "l"] },
        "columns": {
          "type": "array", "minItems": 1, "maxItems": 4,
          "items": {
            "type": "object",
            "required": ["span", "blocks"],
            "properties": {
              "span": { "type": "integer", "minimum": 1, "maximum": 12 },
              "blocks": { "type": "array", "items": { "$ref": "#/$defs/block" } }
            }
          }
        }
      }
    },
    "block": {
      "type": "object",
      "required": ["id", "type", "version", "props"],
      "properties": {
        "id": { "type": "string", "format": "uuid" },
        "type": { "type": "string", "pattern": "^[a-z][a-z0-9_]*$" },
        "version": { "type": "integer", "minimum": 1 },
        "props": { "type": "object", "description": "validiert gegen das Schema des Blocktyps in genau dieser Version" },
        "visibility": {
          "type": "object",
          "properties": {
            "audience": { "enum": ["all", "guests", "loggedin"] },
            "roles": { "type": "array", "items": { "type": "string" } },
            "langs": { "type": "array", "items": { "type": "string" } }
          }
        }
      }
    }
  }
}
```

Blocktyp-Definition (Register, Beispiel Bild):

```json
{
  "type": "image",
  "version": 2,
  "category": "media",
  "template": "local_ltqbuilder/block/image",
  "amdModule": null,
  "propsSchema": {
    "type": "object",
    "required": ["file", "alt", "decorative"],
    "properties": {
      "file": { "type": "string", "description": "Dateiname im Bereich media" },
      "alt": { "type": "string", "maxLength": 250 },
      "decorative": { "type": "boolean" },
      "caption": { "type": "string", "maxLength": 300 },
      "ratio": { "enum": ["auto", "16:9", "4:3", "1:1"] }
    }
  },
  "rules": ["alt_or_decorative", "alt_not_filename", "image_budget_150kb"],
  "migrations": { "1": "local_ltqbuilder\\block\\image::migrate_from_1" }
}
```

Rich-Text in Textfeldern wird beim Speichern mit der Moodle-Bereinigung gefiltert (`<script>` und Eventhandler entfernt, US-E13-014 AK2). Sonst enthält das Dokument kein HTML (US-E13-001 AK2).

### 5.4 Versionierung und Migration

- **Schemaversion** des Dokuments nach SemVer. Kleine Versionen sind abwärtskompatibel, große bringen Migrationsschritte mit.
- **Blockversion** je Blocktyp als Ganzzahl. Jede Erhöhung braucht eine Migrationsfunktion. Migration erfolgt beim Lesen, ein geplanter Task schreibt migrierte Dokumente als neue Systemrevision zurück. Bestehende Revisionen bleiben unverändert.
- **Unbekannte Blocktypen** (z. B. nach Deinstallation eines Plugins mit registrierten Blöcken) werden nicht gelöscht, sondern beim Rendern ausgelassen und im Editor als „nicht verfügbar“ markiert (R-CC-02, ohne Datenverlust).
- **Export und Import** als ZIP mit `page.json`, `manifest.json` (Schemaversion, Blockversionen, Herkunft) und Medien. Teil des Branding-Pakets nach US-E20-004.

### 5.5 Rendering und Cache

- Serverseitig über Mustache-Templates `local_ltqbuilder/block/<typ>`. Das Theme kann jedes Block-Template überschreiben.
- Statische Blöcke werden je Seite, veröffentlichter Revision, Sprache, Sichtbarkeitsvariante und Theme-Revision im MUC zwischengespeichert. Dynamische Blöcke (Kurskarten, Termine, Kennzahlen) rendern pro Anfrage mit Rechteprüfung (US-E13-002 AK4) und kurzlebigem Datencache.
- Zielwert: 20 Blöcke mit warmem Cache in höchstens 150 ms Serverzeit (US-E13-001 AK3).
- Blöcke mit JavaScript deklarieren ein ES-Modul. Es wird nur geladen, wenn der Block auf der Seite vorkommt (US-E12-009 AK3).
- Landingpages unter `/p/{slug}` über den Kern-Router, falls Plugin-Routen nutzbar sind [A]. Sonst über ein Skript des Plugins und eine Rewrite-Regel im Ingress (SaaS).

### 5.6 Rechte, Revisionen, Ablauf

Capabilities [E] (Namen nach US-E13-008 AK1, Präfix des Plugins):

| Capability | Kontext | Standardrollen | Zweck |
|---|---|---|---|
| `local/ltqbuilder:edit` | System, Kategorie, Kurs | Manager, Kursersteller (Kategorie), Lehrende (Kurs-Startseite, R2) | Entwürfe speichern |
| `local/ltqbuilder:publish` | System, Kategorie, Kurs | Manager | veröffentlichen, zurückziehen, wiederherstellen |
| `local/ltqbuilder:managetemplates` | System, Kategorie | Manager | Blockvorlagen und Starter-Sites |
| `local/ltqbuilder:managepages` | System, Kategorie | Manager | Landingpages anlegen, Pfade vergeben, löschen (Vorschlag) |

```mermaid
stateDiagram-v2
  state "Geprüft" as Geprueft
  state "Veröffentlicht" as Veroeffentlicht
  [*] --> Entwurf
  Entwurf --> Entwurf: speichern (neue Revision)
  Entwurf --> Geprueft: Prüfungen bestanden
  Geprueft --> Entwurf: Änderung
  Geprueft --> Veroeffentlicht: publish
  Geprueft --> Geplant: publish mit Zeitpunkt (R2)
  Geplant --> Veroeffentlicht: geplanter Task
  Veroeffentlicht --> Archiviert: neue Veröffentlichung oder Ablauf
  Archiviert --> Entwurf: wiederherstellen (neue Revision)
```

- Jede Speicherung erzeugt eine neue Revision. Wiederherstellen erzeugt eine neue Revision und protokolliert ein Ereignis (US-E13-007 AK3).
- Vergleich auf Blockebene mit Text- und Symbolkennzeichnung (hinzugefügt, entfernt, geändert), nicht nur farblich (US-E13-007 AK2).
- Aufbewahrung: Standard 50 Revisionen je Seite, veröffentlichte Revisionen der letzten 90 Tage bleiben (US-E13-007 AK4).
- Sperre mit Ablauf (Standard 30 Minuten, Verlängerung bei Aktivität), Hinweis mit Name der sperrenden Person (US-E13-008 AK3).
- Ereignisse für Speichern, Veröffentlichen, Wiederherstellen, Löschen. Sie fließen in die Audit-Zentrale.
- Privacy Provider: `userid` in Revisionen, Sperren und Vorlagen wird exportiert; bei Löschung wird die Urheberschaft pseudonymisiert, der Seiteninhalt gehört der Organisation (R-DS-01) [A: juristische Bestätigung].

### 5.7 Barrierefreiheitsprüfungen vor Veröffentlichung

Die Prüfregeln laufen serverseitig und sind verbindlich. Die Schaltfläche „Veröffentlichen“ bleibt deaktiviert, solange ein Fehler offen ist. Der Fokus springt auf das erste betroffene Feld (US-E13-009 AK1).

| Regel | Prüfung | Stufe | Story |
|---|---|---|---|
| R01 Alternativtext | Bild hat Alternativtext oder ist als dekorativ markiert; Alternativtext ist nicht der Dateiname | Fehler | US-E13-009 AK1 |
| R02 Kontrast | Text- und Hintergrund-Token-Kombination mindestens 4.5:1, große Schrift und UI 3:1, in Hell und Dunkel; Warnung höchstens 500 ms nach Auswahl mit konformem Vorschlag | Fehler | US-E13-009 AK2, US-E18-007 |
| R03 Überschriften | genau eine H1 je Seite (oder keine, wenn das Layout sie stellt), keine übersprungene Ebene; Ebenen werden aus der Struktur vorgeschlagen | Fehler | US-E13-009 AK3 |
| R04 Linktext | keine leeren Links, keine „hier klicken“-Texte ohne Kontext, Ziel bei neuem Fenster angekündigt | Fehler bzw. Warnung | US-E18-003 |
| R05 Medien | Video mit Untertiteldatei oder Kennzeichnung „ohne Sprache“, Audio mit Transkript | Fehler | US-E13-009, US-E03-008 |
| R06 Text auf Bild | automatische Abdunklung oder Fläche, rechnerischer Kontrast mindestens 4.5:1 | Fehler | US-E15-004 AK2 |
| R07 Bewegung | Autoplay nur ohne reduzierte Bewegung, Pausensteuerung bei mehr als 5 s | Fehler | US-E12-004 |
| R08 Sprache | Seitensprache gesetzt; abweichende Sprache in Blöcken markiert | Warnung | US-E15-008 |
| R09 Landmarken | Abschnitte mit `landmark=true` haben eindeutigen Namen | Fehler | US-E18-003 |
| R10 Login-Pflichtblock | Anmeldeformular und SSO vorhanden und nicht entfernbar | Fehler | US-E13-006 AK1 |
| R11 Budget | Bildgröße und Anzahl schwerer Blöcke innerhalb der Budgets aus Abschnitt 8 | Warnung | US-E12-009 |

Zusätzlich prüft die CI jede veröffentlichte Builder-Seite der Starter-Sites mit axe-core (0 Verstöße serious und critical, US-E13-009 AK4). Eine Prüfung mit axe-core direkt im Editor ist für R2 vorgesehen und wird nur bei Bedarf nachgeladen [A: Lizenzverträglichkeit MPL-2.0 mit GPLv3 bei Auslieferung bestätigen].

### 5.8 Sicherheit und CSP

- Kein Inline-Skript und kein Inline-Eventhandler im Eigencode. JavaScript nur als AMD- bzw. ES-Module, Initialisierung über `data-`Attribute (US-E19-002).
- Keine `style`-Attribute in gerendertem Block-HTML. Gestaltungswerte sind Token-Namen aus Aufzählungen, keine freien CSS-Werte. Damit kommt die CSP ohne `style-src 'unsafe-inline'` für Builder-Ausgaben aus [A: Kernausgaben prüft das Security-ADR].
- Die Vorschau läuft in einem `iframe` mit `sandbox`-Attribut ohne `allow-same-origin` auf derselben Domain und wird über ein kurzlebiges Vorschau-Token aufgerufen (Anforderung N5, [Open Source, Sicherheit und Datenschutz](05-open-source-security-privacy.md), Abschnitt 8.9). Kommunikation nur über `postMessage` mit Prüfung von Token und Absender.
- Einbettungen nur über geprüfte Blöcke (Video aus eigener Instanz oder freigegebenen EU-Quellen, H5P, LTI). Ein freier HTML- und Skriptblock ist ausgeschlossen (US-E13-014).
- Jeder Webservice prüft Capability, Kontext und sesskey (US-E19-003). Uploads über die File API mit Typprüfung; SVG wird bereinigt.

## 6 Blockbibliothek

24 Blocktypen. Gemeinsame Regeln für alle Blöcke: nur Tokens aus E12 (US-E13-002 AK3), sichtbarer Fokus, Zielgröße mindestens 24 x 24 px, keine Information nur über Farbe, Reflow bei 320 px, korrekte Darstellung in Light, Dark und RTL, 0 axe-Verstöße mit Beispielinhalt.

| Nr. | Block | Kategorie | Release | Pflichtfelder | Barrierefreiheitsregeln | JS |
|---|---|---|---|---|---|---|
| B01 | Hero | Kopf | MVP | Überschrift | Überschrift ist H1 der Seite bzw. nächste Ebene; Hintergrundbild dekorativ oder mit Alternativtext; Text auf Bild nach R06; kein Autoplay-Video | nein |
| B02 | Text | Inhalt | MVP | Text | Überschriften im Text folgen R03; Listen als echte Listen; Linktexte nach R04 | nein |
| B03 | Bild | Medien | MVP | Datei, Alternativtext oder dekorativ | R01; Bildunterschrift als `figcaption` | nein |
| B04 | Bild mit Text | Inhalt | MVP | Text, Bild nach B03 | Lesereihenfolge im DOM unabhängig von der Bildseite; R01 | nein |
| B05 | Spalten | Struktur | MVP | 2 bis 4 Spalten | Reihenfolge bleibt beim Umbruch logisch; keine Layout-Tabellen | nein |
| B06 | Kurskarten | Daten | MVP | Quelle (Kategorie, Tags, Auswahl) | Liste mit `ul`; Kartenlink mit Kurstitel als Namen, ein Link je Karte; Fortschritt als Text; nur berechtigte Kurse (US-E13-002 AK4) | optional Filter, lazy |
| B07 | Kategorie-Kacheln | Daten | MVP | Kategorien | wie B06; Anzahl Kurse als Text | nein |
| B08 | Call to Action | Aktion | MVP | Text, Ziel | Schaltfläche bzw. Link mit eindeutigem Namen; Kontrast R02 | nein |
| B09 | FAQ (Akkordeon) | Inhalt | MVP | mindestens 1 Frage mit Antwort | `button` mit `aria-expanded` und `aria-controls`; Tastatur Enter und Leertaste; Inhalt ohne JS sichtbar (`details` als Basis) | klein, lazy |
| B10 | Testimonial | Inhalt | MVP | Zitat, Quelle | `blockquote` mit `cite`; Porträt nach R01 | nein |
| B11 | Kennzahlen | Daten | MVP | 1 bis 6 Werte mit Beschriftung | Wert und Beschriftung als zusammenhängender Text; Zählanimation nur ohne reduzierte Bewegung, Endwert sofort im DOM | optional, lazy |
| B12 | Video | Medien | MVP | Quelle, Untertitel oder „ohne Sprache“ | R05; Steuerelemente per Tastatur; kein Autoplay mit Ton; Transkript-Link | Player des Kerns |
| B13 | Termine | Daten | MVP | Quelle (Kalender, Kurs, Kategorie) | Datum maschinenlesbar (`time`); Zeitzone genannt; Liste statt Tabelle | nein |
| B14 | Logoleiste | Inhalt | MVP | mindestens 1 Logo | jedes Logo mit Alternativtext (Organisationsname); bei Links Name des Ziels; kein Laufband | nein |
| B15 | Kontakt | Inhalt | MVP | mindestens ein Kontaktweg | Adresse in `address`; Telefon und E-Mail als Links; kein Kontaktformular mit Fremddiensten | nein |
| B16 | Login-Formular (Pflichtblock) | System | MVP | keine | nur im Login-Slot, nicht entfernbar (R10); Formular über Kern-Template T05; höchstens 4 Tabulatorschritte (US-E13-006 AK2) | Kern |
| B17 | Hinweis bzw. Ankündigung | Inhalt | R2 | Text, Art (Info, Warnung) | Art auch als Text bzw. Icon mit Namen; keine `role="alert"` bei statischem Inhalt | nein |
| B18 | Abschnittsnavigation (Inhaltsverzeichnis) | Struktur | R2 | automatisch | `nav` mit Namen; Links auf Abschnitts-IDs; aktueller Abschnitt mit `aria-current` | klein, lazy |
| B19 | Galerie | Medien | R2 | 2 bis 12 Bilder | R01 je Bild; Vergrößerung als Dialog mit Fokusfalle und Rückkehr; kein Karussell mit Autoplay | lazy |
| B20 | Tabs | Struktur | R2 | 2 bis 6 Reiter | Tab-Muster nach WAI-ARIA (Pfeiltasten, `aria-selected`); ohne JS alle Inhalte untereinander | lazy |
| B21 | H5P-Einbettung | Medien | R2 | H5P-Inhalt aus der Inhaltsablage | Titel des `iframe`; Barrierefreiheit des H5P-Typs laut Kern-Preset (US-E03-005) | Kern |
| B22 | Lernpfad bzw. Programm | Daten | R2 | Programm oder Kursfolge | geordnete Liste; Status als Text; ersetzt keine Kern-Voraussetzungen | nein |
| B23 | Badges und Zertifikate | Daten | R2 | Quelle | Bild mit Alternativtext aus Badge-Namen; Aussteller als Text | nein |
| B24 | Neuigkeiten | Daten | R2 | Quelle (Website-Ankündigungen) | Artikel mit Überschriftenebene nach R03; Datum mit `time` | nein |

Registrierung neuer Blocktypen [E]: Andere Plugins der Suite registrieren Blöcke über einen Hook des Builders (`local_ltqbuilder\hook\block_registration`). Dashboard-Blöcke aus E02 und E10 kommen so in den Builder (US-E13-004). Der Hook ist neutral. Das KI-Paket kann darüber eigene Beiträge registrieren, der Builder kennt es nicht (ADR-0004, Testpflicht mit Test-Plugin ohne KI nach US-E28-008).

## 7 Starter-Sites

Eine Starter-Site ist ein versioniertes Paket aus Builder-Seiten (JSON), Token-Set, Preset (Feature-Flags, Einstellungen), Menü, Kategoriestruktur und Beispielkursen. Das Manifest listet jedes angelegte Objekt, damit „Beispielinhalte entfernen“ nur diese Objekte löscht (US-E12-007 AK3). Inhalte stehen unter CC BY-SA 4.0 oder CC0, Bilder nur mit Lizenznachweis (Phase 2). Die Installation läuft im Setup-Assistenten in höchstens 3 Klicks und unter 60 s (US-E12-007 AK1).

| Nr. | Starter-Site | Release | Zielgruppe (Personas) | Startseite und Landingpages | Kategorien und Beispielkurse | benötigte Module bzw. Flags | Token-Charakter |
|---|---|---|---|---|---|---|---|
| SS01 | Hochschule | MVP | Studierende (P01), Lehrende (P02), Admin (P06) | Hero mit Semesterhinweis, Kategorie-Kacheln nach Fakultäten, Termine, FAQ Studienstart, Kontakt Servicestelle | Fakultäten, Zentrale Einrichtungen; Beispiel: „Einführung wissenschaftliches Arbeiten“, „Vorlesung mit Übungsbetrieb“ | SSO-Assistent (SAML2), Bewertungs-Presets, BigBlueButton, Kursvorlagen | sachlich, hohe Informationsdichte |
| SS02 | Schule | MVP | Schülerinnen und Schüler (P01), Lehrkräfte (P02), Schul-Admin (P06) | Hero „Unsere Lernplattform“, Klassenstufen als Kacheln, Hinweise für Eltern, Ankündigungen | Jahrgänge und Fächer; Beispiel: „Mathe Klasse 7“, „Medienkompetenz“ | Jugendschutz-Preset (US-E16-012), keine personenbezogenen Ranglisten, BigBlueButton | freundlich, große Schrift, klare Farben |
| SS03 | Corporate Academy | MVP | Mitarbeitende (P01), Führungskräfte (P05), Bildungsmanagement (P04) | Hero mit Lernangebot, Lernkatalog-Teaser, Pflichtschulungen-Hinweis, Kennzahlen, Testimonial | Onboarding, Fachtrainings, Führung; Beispiel: „Onboarding Woche 1“, „Feedbackgespräche führen“ | Pflichtschulungen, Team-Sicht nur nach Freigabe (ADR-0007), Zertifikate | Markenfarbe dominant, ruhige Flächen |
| SS04 | Kursanbieter (Weiterbildung) | MVP | Teilnehmende (P01), Bildungsmanagement (P04) | Hero mit Kampagne, Kurskarten nach Themen, Termine, Testimonials, Call to Action Anmeldung, Landingpage „Sommerakademie“ | Themenbereiche; Beispiel: „Projektmanagement Grundlagen“, „Excel kompakt“ | Einschreibe-Assistent, Zertifikate, später Shop (R2) | werblich, Akzentfarbe für Aktionen |
| SS05 | Compliance-Akademie | MVP | Mitarbeitende (P01), Führungskräfte (P05), Auditorin (P09) | Hero „Pflichtschulungen“, Status-Hinweise, FAQ Fristen, Kontakt Compliance | Datenschutz, Arbeitsschutz, Informationssicherheit; Beispiel: „Datenschutz-Grundschulung“, „Unterweisung Arbeitssicherheit“ | Pflichtschulungen (E11), Zertifikate mit Gültigkeit, Audit-Zentrale | nüchtern, hoher Kontrast |
| SS06 | Verband | R2 | Mitglieder (P01), Bildungsmanagement (P04) | Hero, Fortbildungspunkte-Hinweis, Termine Präsenzveranstaltungen, Logoleiste Partner | Fachgruppen; Beispiel: „Jahrestagung Nachbereitung“, „Fachfortbildung mit Punkten“ | Fortbildungspunkte (US-E11-012), Termine, Zertifikate | Verbandsfarbe, seriös |
| SS07 | Partner-Akademie | R2 | Partner-Admins (P07), Mitarbeitende von Partnern (P01) | Hero, Zertifizierungspfade, Kurskarten je Partnerstufe, Kontakt Partnermanagement | Produktwissen, Vertrieb, Technik; Beispiel: „Partner-Onboarding“, „Zertifizierung Stufe 1“ | Partner-Modul (E24), Zertifikate, Programme | Herstellermarke plus Partnerakzent |
| SS08 | Volkshochschule | R2 | Teilnehmende (P01), Kursleitende (P02) | Hero Semesterprogramm, Kurskarten nach Programmbereichen, Termine, Barrierefreiheitshinweis | Programmbereiche Sprachen, Beruf, Gesundheit; Beispiel: „Deutsch A1 online“, „Smartphone-Grundkurs“ | Einschreibe-Assistent, BigBlueButton, Leichte Sprache (R3) | warm, gut lesbar |
| SS09 | Gesundheitsakademie | R2 | Pflegekräfte und Fachpersonal (P01), Praxisanleitung (P02), Bildungsmanagement (P04) | Hero, Pflichtfortbildungen, Termine Praxistage, Fortbildungspunkte | Pflichtfortbildungen, Fachweiterbildung; Beispiel: „Hygieneunterweisung“, „Reanimation Auffrischung“ | Pflichtschulungen, Fortbildungspunkte, Zertifikate | ruhig, klinisch klar |
| SS10 | Öffentliche Verwaltung | R2 | Beschäftigte (P01), Personalentwicklung (P04), Personalrat bzw. Auditorin (P09) | Hero, Fortbildungsprogramm, Pflichtschulungen, Hinweise zu Barrierefreiheit und Datenschutz | Verwaltungsrecht, Digitalisierung, Führung; Beispiel: „E-Akte Einführung“, „Barrierefreie Dokumente“ | Pflichtschulungen, Mitbestimmungs-Paket (ADR-0007), Barrierefreiheitserklärung | behördlich, hoher Kontrast, BITV-Nachweis |
| SS11 | Kundenakademie (Vorschlag) | R3 | Endkundinnen und Endkunden (P01), Bildungsmanagement (P04) | Hero, Produktschulungen, Selbstbuchung, FAQ Support | Produktlinien; Beispiel: „Produkt X Erste Schritte“ | Lernkatalog (US-E02-013), Selbstregistrierung | Produktmarke |
| SS12 | Lehrkräftefortbildung (Vorschlag) | R3 | Lehrkräfte (P01, P02), Landesinstitut (P04) | Hero, Fortbildungskatalog, Termine, Nachweise | Fächer, Schulformen; Beispiel: „Digitale Unterrichtsplanung“ | Lernkatalog, Zertifikate, Fortbildungspunkte | sachlich, Landesfarben |

Hinweise:
- SS01 bis SS05 sind die fünf Kernzielgruppen aus US-E12-007, SS06 bis SS10 die fünf aus US-E12-008. Damit sind ab R2 10 Starter-Sites verfügbar (R-PROD-06).
- Der Testdatensatz TD-04 der Referenzseiten nennt die Starter-Site „Weiterbildung“. Sie entspricht SS04. Die Benennung wird bei der nächsten Version der Referenzseiten angeglichen (offener Punkt).
- Benötigt eine Starter-Site ein deaktiviertes Modul, zeigt der Installer das Flag vorab und aktiviert es erst nach Bestätigung (US-E12-008 AK2). Fehlt ein Modul im gebuchten Paket, ist die Starter-Site sichtbar, aber nicht installierbar, mit Begründung.
- Vorschau ohne Datenänderung über gerenderte Builder-Seiten aus dem Paket, in Light und Dark (US-E12-011).
- Jede Starter-Site besteht die Qualitätsprüfung aus US-E12-007 AK2 in der CI.

## 8 Performance-Budgets

Größen komprimiert (gzip) bei Text-Assets, Dateigröße bei Binärdateien. Messung in der CI je Build und auf den Referenzseiten. Werte mit Story-Bezug sind verbindlich, die übrigen sind Startwerte [E], die nach der Baseline-Messung (offener Punkt) bestätigt werden.

| Asset | Budget | Messpunkt | Bezug |
|---|---|---|---|
| Theme-CSS zusätzlich zu Boost | ≤ 60 KB | kompiliertes Theme-CSS minus Boost-Baseline je Zweig | US-E12-009 AK1 |
| davon Brand-Layer (Mandanten-Tokens) | ≤ 4 KB | generierter Layer | Abschnitt 4.4 |
| CSS aller Suite-Plugins (`styles.css`, gebündelt ins Theme-CSS) | ≤ 25 KB | Summe der Plugin-Stylesheets | [E] |
| davon Builder-Blöcke | ≤ 15 KB | `local_ltqbuilder` Stylesheet | [E] |
| Theme-JavaScript initial je Seite | ≤ 40 KB | Netzwerkprotokoll Referenzseiten | US-E12-009 AK1 |
| davon Farbmodus-Startskript (synchron) | ≤ 1 KB | Datei `colourmode-boot.js` | US-E12-003 AK1 |
| JavaScript je Builder-Block | ≤ 8 KB, nur bei Nutzung | Netzwerkprotokoll | US-E12-009 AK3 |
| Builder-Editor (nur Bearbeitungsmodus) | ≤ 80 KB initial, ≤ 160 KB gesamt | Editor-Seite | [E] |
| Webfonts | ≤ 2 Familien, ≤ 4 Schnitte, je Schnitt ≤ 30 KB (Latin-Subset), gesamt ≤ 120 KB | Netzwerkprotokoll | US-E12-009 AK4 |
| Eigene Icons (SVG-Sprite) | ≤ 10 KB | Datei | [E] |
| Logo | ≤ 20 KB (SVG) bzw. ≤ 40 KB (PNG) | Upload-Prüfung | [E] |
| Favicon | ≤ 10 KB | Upload-Prüfung | [E] |
| Hero- bzw. LCP-Bild | ≤ 150 KB bei 1280 px, AVIF oder WebP, 3 Größenstufen | Upload-Prüfung und Lighthouse | US-E15-004 AK1 |
| sonstige Bilder je Block | ≤ 100 KB, lazy außerhalb des ersten Viewports | Upload-Prüfung | [E] |
| HTML-Dokument | ≤ 60 KB | Referenzseiten | [E] |
| Seitengewicht kalter Cache: Login | ≤ 500 KB | KS-01 | [E], [A] Kern-Anteil zu messen |
| Seitengewicht kalter Cache: Startseite mit Builder | ≤ 900 KB | Startseite TD-04 | [E], [A] |
| Seitengewicht kalter Cache: Dashboard | ≤ 1.000 KB | KS-02 | [E], [A] |
| Core Web Vitals | LCP ≤ 2,5 s, CLS ≤ 0,1, INP ≤ 200 ms | Referenzseiten, mobil gedrosselt | US-E12-009 AK2, R-PERF-01 |
| Lighthouse | ≥ 95 Performance, Accessibility, Best Practices | jedes Layout mobil | US-E12-006 AK4, R-PERF-02 |
| Serverzeit Builder-Seite | ≤ 150 ms bei warmem Cache, 20 Blöcke | Lasttest | US-E13-001 AK3 |

## 9 Aufwände außerhalb des Phase-2-Backlogs

Schätzung in Personentagen (PT) ohne QA-Aufschlag (ca. 30 %) und ohne Design (Phase 6), analog zu Phase 2. Bausteine, die im Phase-2-Backlog bereits geschätzt sind, sind hier nicht enthalten (Theme-Overrides, Darstellungsmenü, App-Stil, A11y-CI, Dashboard-Vorlagen, Kursvorlagen).

| Baustein | Release | PT (Spanne) | Stories |
|---|---|---|---|
| Theme-Grundgerüst `theme_ltq`: Struktur, 8 Layouts, Slot-Hook, Renderer, Einstellungsseite mit 4 Stufen, Kompatibilitätsschicht, Pfade mit und ohne public | MVP | 20 bis 30 | US-E12-006, US-E12-010 |
| Token-System: Schema, Resolver, Kontrastprüfung, Palettenberechnung, Brand-Layer, Bootstrap- und MDS-Brücke | MVP | 18 bis 26 | US-E12-001, US-E12-015, US-E15-001 |
| Farbmodi: Dark-Palette 5.0 bis 5.2, Brücke zum Kernfarbmodus 5.3, Umschalter AK1 bis AK8, Startskript, Login-Übernahme, Präferenzmigration | MVP | 14 bis 20 | US-E12-003, US-E12-010 |
| RTL mit logischen Eigenschaften und Lint-Regel | MVP | 4 bis 6 | US-E12-005 |
| Motion-Tokens und reduzierte Bewegung | MVP | 2 bis 4 | US-E12-004 |
| Build und CI: Stylelint-Regeln, Budgetprüfung, visuelle Baselines über die Matrix, Vertragstests der Overrides | MVP | 10 bis 14 | US-E12-009, US-E12-010 |
| Schriften und Icons: Subsetting, Lizenznachweise, SVG-Sprite | MVP | 4 bis 6 | US-E15-002, R-DES-02 |
| Starter-Site-Rahmen: Paketformat, Installer, Manifest, Entfernen, Vorschau | MVP | 12 bis 18 | US-E12-007, US-E12-011 |
| Starter-Site-Inhalte SS01 bis SS05 (Texte, lizenzfreie Bilder, Beispielkurse, Qualitätsprüfung) | MVP | 15 bis 25 | US-E12-007 |
| Spike Editor-Basis (GrapesJS gegen Eigenbau), Router und SCSS-Staging | MVP | 5 bis 7 | ADR-0015 |
| Mehraufwand Builder gegenüber Phase-2-Schätzung (Bottom-up 154 bis 215 PT statt 145 PT) | MVP | 10 bis 70 | E13 |
| **Summe MVP** | | **114 bis 226** | |
| Starter-Site-Inhalte SS06 bis SS10 | R2 | 15 bis 25 | US-E12-008 |
| Blöcke B17 bis B24 | R2 | 16 bis 24 | US-E13-002 |
| Hochkontrastmodus | R2 | 5 bis 8 | US-E12-013 |
| DTCG-Import und -Export | R2 | 5 bis 8 | US-E12-002 |
| Komponenten-Referenz | R2 | 6 bis 10 | US-E12-012 |
| Kategorie-Unterbranding | R2 | 5 bis 8 | US-E15-011 |
| **Summe R2** | | **52 bis 83** | |

Bottom-up-Schätzung Builder zum Vergleich mit 145 PT aus Phase 2: Datenmodell und Webservices 15 bis 20, Schema und Migration 8 bis 12, Editor mit Struktur, Eigenschaften und Tastaturbedienung 35 bis 50, Vorschau 10 bis 15, Rendering und Cache 10 bis 14, Revisionen und Vergleich 10 bis 14, Rechte und Sperre 6 bis 8, Prüfregeln 12 bis 18, Landingpages und Routing 6 bis 10, Login-Slot 4 bis 6, 16 MVP-Blöcke 32 bis 40, Backup und Privacy 6 bis 8. Summe 154 bis 215 PT. In der Tabelle ist die Differenz als Mehraufwand ausgewiesen (gerundet 10 bis 70 PT).

Ohne den Builder-Mehraufwand liegen die neuen MVP-Bausteine bei 104 bis 156 PT. Das schließt die in OP-2.01 genannte Lücke „Theme-Grundgerüst“.

## 10 Annahmen (Übersicht)

| Nr. | Annahme | Prüfung |
|---|---|---|
| A1 | Plugins können Routen im Kern-Router definieren (Landingpages `/p/{slug}`) | Spike, Phase 7 |
| A2 | SCSS lässt sich außerhalb der Auslieferung über die Theme-API in einen Staging-Cache kompilieren | Spike |
| A3 | Die Präferenz `theme_boost_colourmode` bzw. `theme_ltq_colourmode` lässt sich per Kern-Webservice ohne Neuladen setzen | Spike |
| A4 | Die Bootstrap-Brücke über komponentenbezogene Custom Properties deckt alle Varianten ab | visuelle Regression |
| A5 | GrapesJS erfüllt US-E13-011 (Tastatur, Screenreader) nicht ohne erhebliche Eigenentwicklung und erzeugt ein HTML-orientiertes Datenmodell | Spike ADR-0015 |
| A6 | Lizenzen Lucide (ISC), Tabler Icons (MIT), axe-core (MPL-2.0) sind für die Auslieferung GPL-verträglich | Lizenzprüfung |
| A7 | Kern-Anteil der Seitengewichte (Boost-CSS, RequireJS, Kernmodule) lässt die Gesamtbudgets in Abschnitt 8 zu | Baseline-Messung |
| A8 | Moodle erzeugt für RTL-Sprachen ggf. eine gespiegelte CSS-Variante; logische Eigenschaften bleiben davon unberührt | Spike |

## 11 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.T01 | Baseline-Messung Standard-Moodle 5.0 bis 5.3 (CSS, JS, Seitengewicht, CWV) auf den Referenzseiten, danach Budgets aus Abschnitt 8 bestätigen | Messung | Frontend, Phase 7 |
| OP-5.T02 | Spike Editor-Basis (GrapesJS gegen Eigenbau) mit Prüfprotokoll Tastatur, NVDA, VoiceOver, CSP, Datenmodell; Ergebnis bestätigt oder revidiert ADR-0015 | Spike | UI-Architektur, A11y |
| OP-5.T03 | Dunkelmodus-Prüfung als zusätzliches Kriterium für gebündelte Drittplugins (Ergänzung zu ADR-0010), da der Kern ungeprüfte Plugins im Dunkelmodus hell darstellen kann | Entscheidung | Moodle-Architektur |
| OP-5.T04 | erledigt durch ADR-0022, Entscheidung 2: `'unsafe-inline'` als dokumentierte Kern-Ausnahme bis zur Nonce-Unterstützung im Kern, strenge Richtlinie parallel im Report-Only-Modus; Abschalten des Farbmodus-Inline-Skripts über `$CFG->hooks_callback_overrides` im SaaS nach ADR-0014 | Security-ADR | Security |
| OP-5.T05 | Upstream-Vorschlag an Moodle HQ: Farbmodus-Auflösung „System“ als externes Skript statt Inline, Umschalter auch für nicht Angemeldete | Community | Produktleitung |
| OP-5.T06 | Benennung „Weiterbildung“ (TD-04) und „Kursanbieter“ (US-E12-007) angleichen | Doku | QA |
| OP-5.T07 | Builder-Budget: 145 PT aus Phase 2 gegen Bottom-up 154 bis 215 PT; fließt in die MVP-Entscheidung OP-2.01 bzw. OP-1.02 ein | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber |
| OP-5.T08 | Bildrechte und Texte der Starter-Sites: Quelle lizenzfreier Bilder (CC0 bzw. eigene Produktion) | Beschaffung | Produktleitung |
| OP-5.T09 | Juristische Bestätigung: Pseudonymisierung der Urheberschaft von Builder-Revisionen bei Löschanfragen | Recht | Compliance |
| OP-5.T10 | Starter-Sites SS11 und SS12 aufnehmen oder verwerfen (zusätzliche Stories nötig) | Produkt | Produktleitung |
