# ADR-0014: Theme- und Token-Architektur

- Status: vorgeschlagen · Datum: 2026-11-14 · Stories: US-E12-001, US-E12-003, US-E12-004, US-E12-005, US-E12-006, US-E12-009, US-E12-010, US-E12-015, US-E15-001, US-E15-002, US-E18-001, US-E19-002 · Anforderungen: R-CC-01, R-VK-02, R-VK-03, R-DES-01, R-DES-02, R-FX-01, R-FX-02, R-PERF-03, R-DS-02, R-SEC-02, R-A11Y-01 · Grundlage: [Phase 5, Theme und Builder](../phase-5/02-theme-und-builder.md)
- Kontext:
  - Das Theme muss auf Moodle 5.0 bis 5.3 identisch funktionieren und auf 6.0 vorbereitet sein, ohne Core-Änderung.
  - Fakten aus github.com/moodle/moodle (Abruf 2026-11-14):
    - Das Moodle Design System erscheint in 5.2 als SCSS-Variablen (Zweig MOODLE_502_STABLE, Pfad `public/theme/boost/scss/design-system/`) und in 5.3 zusätzlich als CSS Custom Properties `--mds-*` mit Komponenten (Zweig MOODLE_503_STABLE, Pfad `lib/bundles/design-system/`).
    - React ist ab 5.3 im Einsatz, `block_timeline` hat dort keine Mustache-Templates mehr (Pfad `public/blocks/timeline/js/esm/`).
    - Boost hat ab 5.3 einen experimentellen, ab Werk abgeschalteten Farbmodus mit Präferenz `theme_boost_colourmode`, der auch für Child-Themes greift (Pfad `public/theme/boost/classes/colour_mode.php`). Die Auflösung „System“ geschieht über ein Inline-Skript (Pfad `public/theme/boost/classes/hook_listener.php`).
    - Bootstrap ist 5.3.x in allen Zweigen; die Bootstrap-4-Kompatibilitätsschicht soll in 6.0 entfallen (Zweig main, Pfad `public/theme/boost/scss/moodle/bs4-compat.scss`).
    - Boost liefert ab 5.3 Noto Sans lokal (SIL OFL 1.1); Icons sind in allen Zweigen Font Awesome Free 6.7.2.
  - Phase 3 nennt fragile SCSS-Kompilierung als Risiko; ein Tippfehler im Branding darf die Instanz nicht lahmlegen (US-E12-015).
- Entscheidung:
  1. **Boost-Child:** `theme_ltq` mit `$THEME->parents = ['boost']`, 8 eigenen Layouts, Slots über einen eigenen Hook, genau einem Renderer (`theme_ltq\output\core_renderer`) und einer begrenzten, dokumentierten Liste von Template-Overrides (22 Stück im MVP). Jeder Override hat einen Vertragstest gegen das Kern-Template je Zweig.
  2. **Token-Modell in drei Ebenen** (global, semantisch, Komponente) als CSS Custom Properties `--ltq-*`. SCSS nur zur Build-Zeit. Farbmodi ändern nur die semantische Ebene.
  3. **Kompatibilität zum Moodle Design System:** Eine generierte Brücke setzt `--bs-*` immer und `--mds-*` ab 5.3 (bzw. `$mds-*` ab 5.2) aus unseren semantischen Tokens. Erkennung per Feature Detection in einer Kompatibilitätsschicht, nie über Versionsnummern. So folgen auch React- und MDS-Oberflächen des Kerns den Tokens (US-E12-010 AK7).
  4. **Mandanten-Branding** als validierter Brand-Layer aus reinen CSS-Werten, berechnet in PHP (Tonleitern, Kontrastvarianten), angehängt über den `extrascsscallback`. Markenänderungen brauchen keine SCSS-Logik. Eigenes SCSS ist eine Expertenfunktion mit Validierung, Staging-Kompilierung und Rückfall auf das letzte gültige CSS.
  5. **Light und Dark:** Ab 5.3 nutzt das Theme den Kernfarbmodus mit dessen Präferenz und Cookie. Das Standard-Preset schaltet ihn ein und setzt „System folgen“. Für 5.0 bis 5.2 liefert die Kompatibilitätsschicht Dark-Palette, Präferenz `theme_ltq_colourmode` und Cookie; beim Upgrade auf 5.3 werden Werte einmalig übernommen. Der Umschalter erfüllt US-E12-003 AK1 bis AK8: 1 Klick in der Kopfleiste (Override von `theme_boost/colour_mode_menu`), „System folgen“ in Benutzermenü und Profil, Umschalter auch für nicht Angemeldete (Cookie 365 Tage, Übernahme nach Login nur ohne vorhandene Präferenz), Kopfleisten-Umschalter abschaltbar.
  6. **CSP:** Kein Inline-Skript im Eigencode. Die Auflösung „System“ übernimmt ein externes, synchrones Startskript unter 1 KB. Im SaaS wird der Inline-Callback des Kerns über `$CFG->hooks_callback_overrides` (Konfiguration, kein Core-Hack) abgeschaltet; bei Self-Hosting bleibt er Standard, und die Doku nennt den CSP-Hash.
  7. **RTL** ausschließlich über logische CSS-Eigenschaften, erzwungen per Lint-Regel.
  8. **Budgets** in der CI: Theme-CSS zusätzlich zu Boost höchstens 60 KB gzip, Theme-JavaScript initial höchstens 40 KB gzip je Seite, Block-JavaScript nur bei Nutzung, höchstens 2 Schriftfamilien mit 4 Schnitten. Weitere Werte im Grundlagendokument, Abschnitt 8.
  9. **Fonts und Icons lokal mit freier Lizenz:** Inter als Standard (geändert 2026-11-30 nach Phase 6, OP-6.01; bessere Lesbarkeit bei kleinen Größen), Noto Sans als Rückfall und wählbare Markenschrift (ab 5.3 im Kern enthalten), Atkinson Hyperlegible und Lexend für das Darstellungsmenü (alle SIL OFL 1.1). Kern-Icons über das Font-Awesome-Icon-System des Kerns, eigene Icons als SVG-Sprite aus einer MIT- oder ISC-lizenzierten Sammlung nach Lizenzprüfung. Keine externen Hosts.
- Alternativen:
  - (a) Boost-Union-Child: größerer Funktionsumfang, aber zusätzliche Abhängigkeit und Einstellungsflut. Der Auftrag gibt Boost-Child vor; Boost Union bleibt Referenz (OP-2.07).
  - (b) Branding per SCSS-Variablen mit Neukompilierung je Änderung: einfach, aber fragil (Pain Point aus Phase 3), langsam und für React-Oberflächen ab 5.3 wirkungslos.
  - (c) Direkte Nutzung der `--mds-*`-Tokens als eigenes Modell: auf 5.0 und 5.1 nicht verfügbar, Benennung kann sich mit MDS-Versionen ändern.
  - (d) Eigener Farbmodus parallel zum Kern in 5.3: verletzt US-E12-010 AK6 (zwei konkurrierende Modi).
  - (e) Inline-Skript gegen Aufblitzen wie im Kern: widerspricht US-E19-002.
- Konsequenzen:
  - Für 5.0 bis 5.2 entsteht eigener Pflegeaufwand (Dark-Palette, Umschaltlogik), der mit dem Ende der Unterstützung dieser Versionen entfällt.
  - Die MDS-Brücke muss bei jedem Kern-Update gegen die Token-Liste geprüft werden (CI-Warnung bei neuen, nicht zugeordneten Tokens).
  - Der Kernfarbmodus ist experimentell. Gebündelte Drittplugins brauchen eine Dunkelmodus-Prüfung (Vorschlag zur Ergänzung von ADR-0010).
  - Template-Overrides erzeugen Pflegeaufwand bei Kernänderungen; Vertragstests machen ihn sichtbar. Barrierefreiheitsfehler in Kern-Templates werden zusätzlich upstream gemeldet.
  - Aufwand außerhalb des Phase-2-Backlogs: MVP 72 bis 106 PT für Gerüst, Tokens, Farbmodi, RTL, Motion, Build und CI, Schriften und Icons (Schätzung, Details im Grundlagendokument, Abschnitt 9).
  - Annahmen mit Spike-Bedarf: Staging-Kompilierung über die Theme-API, Setzen der Präferenz per Webservice, Vollständigkeit der Bootstrap-Brücke.
