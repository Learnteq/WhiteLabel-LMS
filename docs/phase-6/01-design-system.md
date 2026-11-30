# Phase 6: Design-System [PRODUKTNAME]

Stand: 2026-11-30 · Rolle: UI- und Design-System-Lead · Status: Entwurf zur Freigabe · Version 1.0
Grundlagen: [Zusammenfassung](../00-zusammenfassung.md), [ADR-0014 Theme und Tokens](../adr/0014-theme-und-token-architektur.md), [ADR-0015 Builder](../adr/0015-builder-architektur.md), [Phase 5 Theme und Builder](../phase-5/02-theme-und-builder.md), [Personas](../phase-1/01-personas.md), [Top 30 Pain Points](../phase-3/01-pain-points-top30.md), [Referenzseiten](../qa/referenzseiten.md), [ADR-0004](../adr/0004-ki-beitraege-ueber-registrierung.md), [ADR-0016](../adr/0016-neutrale-erweiterungspunkte.md)
Artefakte: `design/tokens/ltq.tokens.json`, `design/css/`, `design/js/`, `design/screens/00-komponenten.html`, [vollständige Kontrastmatrix](data/kontrastmatrix.md)

Kennzeichnung: **[F]** Fakt (gemessen oder im Repository belegt), **[A]** Annahme, im Theme-Spike zu prüfen, **[E]** Empfehlung bzw. Entscheidung dieses Dokuments.

## 1 Zusammenfassung

- **Fundament für alle Screens:** Tokens im DTCG-Format, daraus generiertes CSS mit Brücke auf Bootstrap, Basis-CSS, 40 Komponenten mit allen Zuständen, Farbmodus-Umschalter und APG-konforme Interaktionsmuster. Alle Screens der Phase 6 bauen ausschließlich darauf auf.
- **Palette:** markenneutrales Ultramarin als Primärfarbe (`primary-600` `#4164ed`), kühles Neutralgrau mit minimaler Blautönung, Petrol als Akzent, getrennte Statusfarben. Jede Skala ist in OKLCH berechnet, damit Stufen gleicher Nummer über alle Farben gleich hell wirken.
- **Kontrast als Build-Regel [F]:** 92 Paare aus Text, Fläche und Bedienelement werden je Modus geprüft (276 Prüfungen), dazu jeder Mandant. Ein Verstoß bricht den Build mit Liste ab. Stand heute: alle Paare bestehen, auch im Hochkontrastmodus mit 7:1 für Text und 4,5:1 für UI.
- **Drei Modi ohne Aufblitzen:** Hell, Dunkel und Hochkontrast. „System folgen“ löst reines CSS über `prefers-color-scheme` und `prefers-contrast` auf, ohne Skript. Eine explizite Wahl setzt ein synchrones Startskript unter 1 KB.
- **Budgets eingehalten [F]:** Theme-CSS 19,8 KB gzip (Budget 60 KB), Theme-JavaScript initial 6,4 KB gzip (Budget 40 KB), Startskript 0,5 KB (Budget 1 KB), Mandanten-Layer je 1,1 KB (Budget 4 KB).
- **Barrierefreiheit geprüft [F]:** Die Komponentengalerie läuft in 10 Kombinationen aus Modus, Richtung und Viewport mit axe-core (WCAG 2.0 bis 2.2, A und AA), strenger CSP ohne Inline-Skript und Inline-Style, ohne fremde Anfragen und ohne horizontales Scrollen bei 360 px: 0 Befunde.

## 2 Gestaltungsprinzipien

Jedes Prinzip antwortet auf belegte Pain Points aus Phase 3. Bei Zielkonflikten gilt die Reihenfolge.

| Nr. | Prinzip | Was es konkret heißt | Begründung (Pain Points) |
|---|---|---|---|
| G1 | **Barrierefrei ab Werk** | Kontrast ist eine Build-Regel, kein Review-Punkt. Fokus immer sichtbar (2 px plus 2 px Abstand), Zielgröße mindestens 24 px, Bedienung komplett per Tastatur, Status nie nur über Farbe, RTL und Hochkontrast in jedem Bauteil. | PP-25 Barrieren für Screenreader- und Tastaturnutzende; PP-32 Autorenwerkzeuge nicht barrierefrei |
| G2 | **Das Nächste zuerst** | Jede Seite beantwortet „Was muss ich als Nächstes tun?“ mit einer Hauptaktion („Weiter lernen“), Fristen stehen oben, Kursindex zeigt Erledigt und Offen. Nächster Schritt in 1 Klick (Erfolgsmaß P01). | PP-10 Inhalte schwer auffindbar, zu viele Klicks; PP-31 Lange Kursseiten erzwingen Scrollen |
| G3 | **Status ist eindeutig** | Jeder Zustand hat Text, Icon und Farbe; Eingang wird bestätigt, Entwurf und Eingereicht sind sichtbar verschieden, Fortschritt steht als Zahl neben dem Balken. | PP-19 Lernende verstehen Abgabe- und Notenstatus nicht; PP-08 Bewertungsbuch verwirrend; PP-12 Benachrichtigungen zu spät oder zu viel |
| G4 | **Ruhig, präzise, zeitgemäß** | Neutrale Flächen, eine Akzentfarbe je Bereich, klare typografische Hierarchie mit Inter, großzügige Abstände im 4er-Raster, weiche Elevation statt Rahmenflut. Gestaltung wie die besten aktuellen Produktoberflächen, ohne modische Effekte, die altern. | PP-04 Veraltete, unattraktive Oberfläche; PP-05 Institutionen wechseln, weil Moodle als nicht zeitgemäß gilt |
| G5 | **Weniger zeigen, mehr finden** | Flache Hauptnavigation ohne versteckte „Mehr“-Menüs, seltene Aktionen im Menü, Einstellungen in Stufen, Leerzustände mit nächstem Schritt. | PP-16 Steile Lernkurve und Funktionsfülle; PP-23 Administration unübersichtlich; PP-30 Sekundärnavigation versteckt Funktionen |
| G6 | **Leicht und schnell** | Keine externen Ressourcen, eine variable Schrift statt vieler Schnitte, Farbmodi ohne Skript, Komponenten ohne Framework, JavaScript nur für Verhalten. Messbare Budgets in der CI. | PP-24 Träge Oberfläche bei schwacher Verbindung; PP-26 Performance hängt von Experten-Tuning ab |
| G7 | **Marke ohne Bruch** | Mandanten ändern Marke, nicht Bedeutung: Primär- und Akzentfarbe, Logo und Schrift sind frei, Statusfarben, Abstände und Kontrastregeln nicht. Kursräume sehen dadurch über Fachbereiche hinweg einheitlich aus. | PP-15 Uneinheitliche Kursräume; PP-04; PP-29 (herabgestuft) Branding sieht immer nach Moodle aus |

## 3 Token-Modell und Namensschema

### 3.1 Ebenen

| Ebene | Zweck | JSON-Pfad | CSS-Name | Beispiel | Wer ändert |
|---|---|---|---|---|---|
| Global | Rohwerte ohne Bedeutung: Farbskalen, Typo-Skala, Abstände, Radien, Schatten, Z-Ebenen, Breakpoints, Dauern, Easing | `global.<kategorie>.<name>.<stufe>` | `--ltq-g-<kategorie>-<name>-<stufe>` | `--ltq-g-color-primary-600`, `--ltq-g-space-4` | System; Primär- und Akzentskala aus Markenfarben berechnet |
| Semantisch | Bedeutung, je Farbmodus eigener Wert | `semantic.<rolle>.<eigenschaft>[.<zustand>]` | `--ltq-<rolle>-<eigenschaft>[-<zustand>]` | `--ltq-color-text-muted`, `--ltq-color-action-primary-bg-hover`, `--ltq-motion-duration-short` | Theme; Admin in Stufe 3 (Phase 5, 3.6) |
| Komponente | Bindung einer Komponente an semantische Tokens | `component.<komponente>.<eigenschaft>[-<variante>]` | `--ltq-<komponente>-<eigenschaft>` | `--ltq-button-radius`, `--ltq-card-shadow`, `--ltq-nav-indicator` | Theme-Entwicklung, Builder-Blöcke |

Regeln, vom Build erzwungen [F]:
- Komponenten verweisen nur auf semantische Tokens, semantische nur auf globale, globale auf nichts außerhalb der globalen Ebene. Literale in Komponenten-Tokens, Verweise ins Leere, Zirkelbezüge und Namenskollisionen brechen den Build ab.
- Farbmodi ändern nur die semantische Ebene. Globale Skalen sind modusunabhängig.
- Im CSS bleiben Verweise als `var()` erhalten. Ein Mandanten-Layer, der nur globale Markenstufen überschreibt, wirkt damit sofort auf alle semantischen und Komponenten-Tokens.

Ausnahme [E]: Platzhalterbilder der Kurskarten (dekorative Flächen anstelle von Fotos) lesen globale Skalen, weil Bilder ihre Farbe beim Moduswechsel ebenfalls nicht ändern.

### 3.2 Format

- **DTCG Format Module 2025.10 [F]:** Farben als Objekt (`colorSpace`, `components`, `alpha`, `hex`), Dimensionen und Dauern als `{ value, unit }`, `cubicBezier`, `fontFamily`, `fontWeight`, `shadow` mit mehreren Ebenen, Verweise als `{global.color.primary.600}`.
- **Farbmodi** stehen als Erweiterung `org.learnteq.modes` am semantischen Token (`$value` ist Hell, dazu `dark` und `high-contrast`). DTCG kennt noch keine Modi; diese Form lesen gängige Werkzeuge als Erweiterung, ohne den Standardwert zu verlieren.
- **Fluide Schriftgrößen** stehen als Erweiterung `org.learnteq.fluid` (Maximum und Viewport-Spanne 360 bis 1280 px). Der Build erzeugt daraus `clamp()`.
- **Kontrastpaare** stehen in der Datei selbst (`$extensions.org.learnteq.contrast`), damit Theme, Builder und Mandanten-Prüfung dieselbe Liste nutzen.
- Abweichung von Phase 5 [E]: Phase 5 sah im MVP ein eigenes JSON und DTCG erst ab R2 (US-E12-002) vor. Die Quelle ist jetzt bereits DTCG. Das Theme liest dieselbe Datei; der Export für Designwerkzeuge in R2 entfällt damit als eigener Schritt.

### 3.3 Build

`node tools/build-tokens.mjs` (Details in `design/README.md`):
1. Schema prüfen (Ebenenregeln, Verweise, Zirkel, Namen).
2. Alle Kontrastpaare in Hell, Dunkel und Hochkontrast prüfen; bei Verstoß Abbruch mit Liste.
3. `css/tokens.css` schreiben: `:root` mit allen drei Ebenen und der Bootstrap-Brücke, Modusblöcke für `[data-theme="dark"]`, `[data-theme="high-contrast"]` und die Medienabfragen für „System folgen“.
4. Je Mandant unter `tokens/brands/` die Skalen berechnen, konforme Stufen wählen, erneut prüfen und `css/brand-<id>.css` schreiben.
5. Kontrastmatrix nach `docs/phase-6/data/kontrastmatrix.md` und Kernwerte in dieses Dokument schreiben.

Bootstrap-Brücke nach ADR-0014 [F]: `--bs-body-bg`, `--bs-body-color`, `--bs-emphasis-color`, `--bs-secondary-color`, `--bs-tertiary-bg`, `--bs-link-color`, `--bs-link-hover-color`, `--bs-border-color`, `--bs-border-radius*`, `--bs-primary`, `--bs-success`, `--bs-warning`, `--bs-danger`, `--bs-info` samt `*-text-emphasis` und `*-bg-subtle`, `--bs-focus-ring-color`, `--bs-body-font-family`, `--bs-box-shadow*` sowie die Kanalwerte `--bs-*-rgb` je Modus. Die MDS-Brücke (`--mds-*` ab 5.3) entsteht im Theme gegen die Token-Liste des jeweiligen Kerns, nicht im Prototyp [A].

## 4 Farbsystem

### 4.1 Palette

- **Primär:** Ultramarin, OKLCH-Farbton 268, Chroma 0,21. Hauptaktion `primary-600` `#4164ed` (4,92:1 mit Weiß), Links `primary-700`. Hochwertig, ruhig, nicht an eine bekannte Marke gebunden und für alle Zielgruppen (Hochschule, Corporate Academy, Weiterbildung) tragfähig.
- **Neutral:** kühles Grau mit minimaler Blautönung (Farbton 262, Chroma 0,002 bis 0,018), 16 Stufen von `neutral-0` (Weiß) bis `neutral-1000` (Schwarz). Seitenhintergrund `neutral-50` `#f8f9fb`, Flächen Weiß, Text `neutral-900`.
- **Akzent:** Petrol (Farbton 192) für Hervorhebungen wie „Empfohlen“; nie für Status.
- **Status:** Grün (Erfolg), Bernstein (Warnung), Rot (Fehler), Blau (Hinweis), jeweils mit Text-, Flächen-, Rahmen-, Voll- und Icon-Rolle.

Skalen der Standardpalette (aus dem Build):

<!-- farbskalen:start -->
| Skala | 50 | 100 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 900 | 950 |
|---|---|---|---|---|---|---|---|---|---|---|---|
| primary | `#f3f7ff` | `#e7eeff` | `#d0deff` | `#b0c6ff` | `#84a5ff` | `#5d83ff` | `#4164ed` | `#3351cc` | `#2740a7` | `#1e3287` | `#122061` |
| accent | `#eafbfa` | `#d7f5f3` | `#b5eae7` | `#81d9d6` | `#35c0bc` | `#00a29f` | `#008683` | `#006f6d` | `#005957` | `#004745` | `#00302f` |
| success | `#ecfbef` | `#dcf6e1` | `#beecc8` | `#92dba5` | `#5ac27c` | `#20a85a` | `#008c46` | `#007439` | `#005d2d` | `#004b22` | `#003315` |
| warning | `#fff5ea` | `#ffead3` | `#fdd6ab` | `#f6ba73` | `#e49623` | `#c37c00` | `#a16500` | `#865400` | `#6c4300` | `#573400` | `#3c2200` |
| danger | `#fff4f3` | `#ffe8e5` | `#ffd1cd` | `#ffb0a8` | `#ff7b74` | `#f34647` | `#d4212d` | `#b50c1f` | `#930416` | `#770410` | `#540007` |
| info | `#eff8ff` | `#def1ff` | `#bee4ff` | `#8fd0fe` | `#57b3ef` | `#1d97d9` | `#007cb7` | `#006799` | `#00537c` | `#004264` | `#002c45` |

| neutral | 0 | 25 | 50 | 100 | 150 | 200 | 300 | 400 | 500 | 600 | 700 | 800 | 850 | 900 | 950 | 1000 |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Wert | `#ffffff` | `#fbfcfd` | `#f8f9fb` | `#f1f3f6` | `#e9ebf0` | `#dee1e7` | `#c8ccd4` | `#a0a5ae` | `#7b808a` | `#616670` | `#4a505a` | `#323740` | `#262a33` | `#1a1e26` | `#10141a` | `#000000` |

<!-- farbskalen:end -->

### 4.2 Semantische Rollen

| Gruppe | Tokens | Hell | Dunkel | Hochkontrast |
|---|---|---|---|---|
| Flächen | `surface-page`, `-default`, `-raised`, `-sunken`, `-overlay`, `-hover`, `-active`, `-selected`, `-inverse` | Seite `neutral-50`, Flächen Weiß | Seite `neutral-950`, Flächen `neutral-900` bzw. `-850` | Weiß, Text Schwarz |
| Text | `text-default`, `-heading`, `-muted`, `-placeholder`, `-disabled`, `-inverse`, `-link`, `-link-hover`, `-accent` | `neutral-900`, sekundär `neutral-600` | `neutral-100`, sekundär `neutral-400` | Schwarz, sekundär `neutral-800` |
| Rahmen | `border-subtle` (dekorativ), `-default`, `-control` (Bedienelemente, mindestens 3:1), `-strong`, `-selected` | `neutral-150` bis `-600` | `neutral-800` bis `-400` | `neutral-700` bis Schwarz |
| Aktion | `action-primary-*`, `-secondary-*`, `-ghost-*`, `-danger-*` mit `bg`, `bg-hover`, `bg-active`, `fg` | `primary-600/700/800`, Weiß | `primary-400/300/200`, Text `neutral-950` | `primary-900`, Weiß |
| Rückmeldung | `feedback-{success,warning,danger,info}-{text,bg,border,solid,on-solid,icon}` | Text Stufe 800 auf 50 | Text Stufe 200 auf 950 | Text 900, Rahmen 900 |
| Fokus | `focus-ring`, `focus-halo` | `primary-600` | `primary-300` | Schwarz |
| Sonstige | `field-bg`, `field-invalid`, `progress-track`, `progress-fill`, `skeleton-*`, `mark-*`, `backdrop` | | | |

### 4.3 Kontrastmatrix

Schwellen: Text 4,5:1, große Schrift und UI-Komponenten 3:1 (WCAG 2.2 AA, 1.4.3 und 1.4.11); Hochkontrast 7:1 bzw. 4,5:1 (US-E12-013 AK1). Deaktivierte Elemente sind nach WCAG 1.4.3 ausgenommen und nicht in der Liste. Die vollständige Matrix mit allen 92 Paaren je Modus steht in [data/kontrastmatrix.md](data/kontrastmatrix.md).

Übersicht (aus dem Build):

<!-- kontrast-uebersicht:start -->
| Modus | Schwelle Text / UI | Paare | bestanden | kleinster Wert (Paar) |
|---|---|---|---|---|
| Hell | 4,50 / 3,00 | 92 | 92 | 4,92:1 (`action.primary.fg` auf `action.primary.bg`, Text) |
| Dunkel | 4,50 / 3,00 | 92 | 92 | 4,83:1 (`text.muted` auf `surface.hover`, Text) |
| Hochkontrast | 7,00 / 4,50 | 92 | 92 | 8,12:1 (`text.placeholder` auf `field.bg`, Text) |

<!-- kontrast-uebersicht:end -->

Kernpaare (aus dem Build):

<!-- kontrast-kernpaare:start -->
| Vordergrund | Hintergrund | Art | Hell | Dunkel | Hochkontrast |
|---|---|---|---|---|---|
| `text.default` | `surface.page` | Text | 15,85 | 16,61 | 21,00 |
| `text.muted` | `surface.default` | Text | 5,76 | 6,75 | 11,96 |
| `text.link` | `surface.default` | Text | 6,58 | 9,83 | 11,28 |
| `text.placeholder` | `field.bg` | Text | 5,76 | 7,47 | 8,12 |
| `action.primary.fg` | `action.primary.bg` | Text | 4,92 | 7,75 | 11,28 |
| `action.danger.fg` | `action.danger.bg` | Text | 5,18 | 7,33 | 11,61 |
| `action.primary.fg` | `action.primary.bg-hover` | Text | 6,58 | 10,88 | 14,95 |
| `feedback.success.text` | `feedback.success.bg` | Text | 7,53 | 10,79 | 9,66 |
| `feedback.warning.text` | `feedback.warning.bg` | Text | 7,99 | 10,83 | 10,28 |
| `feedback.warning.on-solid` | `feedback.warning.solid` | Text | 6,11 | 7,64 | 11,07 |
| `feedback.danger.text` | `feedback.danger.bg` | Text | 8,59 | 11,05 | 10,77 |
| `feedback.info.text` | `feedback.info.bg` | Text | 7,73 | 10,88 | 9,95 |
| `focus.ring` | `surface.page` | UI | 4,67 | 10,88 | 21,00 |
| `border.control` | `surface.default` | UI | 3,96 | 4,21 | 21,00 |
| `progress.fill` | `progress.track` | UI | 4,12 | 5,02 | 8,61 |

<!-- kontrast-kernpaare:end -->

## 5 Typografie

- **Schrift [E]:** Inter Variable (SIL OFL 1.1), lokal als WOFF2, Achse Gewicht 100 bis 900, Teilmengen latin (47,1 KB) und latin-ext (83,1 KB, lädt nur bei Bedarf über `unicode-range`). Eine variable Datei ersetzt vier statische Schnitte und bleibt im Budget von 120 KB gesamt. Rückfallkette: `system-ui`, Segoe UI, Roboto, Noto Sans, Arial.
- **Abweichung von ADR-0014 [E]:** ADR-0014 nennt Noto Sans als Standard, weil der Kern sie ab 5.3 mitbringt. Das Design-System setzt Inter als Standard, weil sie bei kleinen Größen in Oberflächen ruhiger und dichter läuft und tabellarische Ziffern bietet. Noto Sans bleibt in der Rückfallkette und als Markenschrift wählbar. Die Entscheidung ist als offener Punkt OP-6.01 zur Bestätigung vorgelegt.
- **Leseerleichternde Schrift:** Atkinson Hyperlegible 400 und 700 (SIL OFL 1.1) über `data-ltq-font="readable"` (US-E18-008); dabei steigt die Zeilenhöhe auf 1,65 und die negative Laufweite entfällt.
- **Schriftgröße:** Darstellungsmenü mit 100, 112,5 und 125 Prozent (`data-ltq-text`), alles in `rem`, daher skalieren Abstände mit.

| Token | Größe (fluid zwischen 360 und 1280 px) | Zeilenhöhe | Einsatz |
|---|---|---|---|
| `font-size-display` | 40 bis 56 px | 1,15, Laufweite -0,025 em | Startseiten, Galerie |
| `font-size-h1` | 34 bis 44 px | 1,15 | Seitentitel |
| `font-size-h2` | 28 bis 36 px | 1,3, Laufweite -0,012 em | Abschnitte, Kurstitel im Seitenkopf |
| `font-size-h3` | 24 bis 28 px | 1,3 | Unterabschnitte |
| `font-size-h4` | 20 bis 22 px | 1,3 | Dialogtitel |
| `font-size-h5` / `lead` | 18 px | 1,3 bzw. 1,65 | Karten- und Kurstitel, Einleitung |
| `font-size-body` | 16 px | 1,5 | Fließtext, Eingaben |
| `font-size-small` | 14 px | 1,5 | Buttons, Metadaten, Tabellen |
| `font-size-caption` | 12 px | 1,3 | Badges, Hinweise, Tabellenköpfe in Versalien |

Regeln: Lesebreite höchstens 720 px (`size-reading-max`); Überschriften mit `text-wrap: balance`, Absätze mit `text-wrap: pretty`; Zahlen in Tabellen, Fortschritt und Kennzahlen tabellarisch; Gewichte 400, 500, 600 und 700, Überschriften 600.

## 6 Raster, Abstände, Layout

- **4er-Raster [F]:** globale Stufen 0, 2, 4, 6, 8, 12, 16, 20, 24, 32, 40, 44, 48, 64, 80, 96 px, im CSS als `rem`.
- **Semantische Abstände:** `space-3xs` 2 px, `2xs` 4, `xs` 8, `sm` 12, `md` 16, `lg` 24, `xl` 32, `2xl` 48, `3xl` 64, `4xl` 96.
- **Größen:** Bedienelemente 32, 40 und 48 px; Mindestziel 24 px (WCAG 2.5.8); Touch-Ziel 44 px für Listen und Bottom-Navigation; Kopfleiste 64 px; Inhalt höchstens 1200 px; Seitenleiste 288 px.
- **Breakpoints wie Bootstrap 5.3 [F]:** 576, 768, 992, 1200, 1400 px. Unter 992 px weicht die Hauptnavigation dem Menü-Button, unter 768 px erscheint die Bottom-Navigation.
- **Layout-Primitives** in `base.css`: `ltq-container`, `ltq-stack` (vertikal mit Abstand), `ltq-cluster` (umbrechende Reihe), `ltq-grid` (automatische Spalten ab 16 rem), `ltq-split` (Seitenleiste und Inhalt, bricht ohne Media Query um), `ltq-flow`, `ltq-prose`. Alle mit logischen Eigenschaften.

## 7 Elevation, Radien, Ebenen

| Token | Hell | Dunkel | Einsatz |
|---|---|---|---|
| `elevation-raised` | 0 1 2, 8 % | 0 1 2, 48 % | Karten, Buttons |
| `elevation-hover` | zwei Ebenen, 8 % | zwei Ebenen, 48 % | Hover auf Karten, aktive Segmente |
| `elevation-floating` | 0 8 20 -4, 12 % | 0 12 28 -4, 64 % | Menüs, interaktive Karten bei Hover |
| `elevation-overlay` | 0 20 40 -8, 16 % | 0 24 48 -8, 72 % | Dialoge, Toasts |

Im Dunkelmodus tragen Flächenstufen (900, 850, 800) die Tiefe, Schatten sind kräftiger, weil dunkle Schatten auf dunklem Grund sonst verschwinden. Im Hochkontrast ersetzen 2 px Rahmen die Schatten.

Radien: `radius-small` 4 px (Badges innen, Code, Tooltip), `radius-control` 8 px (Buttons, Felder), `radius-container` 12 px (Karten, Tabellen), `radius-overlay` 16 px (Dialoge), `radius-pill` für Badges und Schalter.

Z-Ebenen: sticky 100, Kopfleiste 200, Drawer 300, Menü 1000, Overlay 1100, Dialog 1200, Toast 1300, Tooltip 1400, Sprunglink 1500.

## 8 Iconografie

- **Satz [F]:** Font Awesome Free 6.7.2, derselbe Satz und dieselbe Version wie im Moodle-Kern 5.0 bis 5.3. Lizenz der Icons CC BY 4.0, Code MIT, Schrift SIL OFL 1.1; der Namensnachweis steht im Sprite und im README.
- **Im Theme [E]:** Kern-Icons laufen über das Icon-System des Kerns (Font-Awesome-Zuordnung), es lädt keine zweite Icon-Schrift. Eigene Icons für Builder-Blöcke folgen der Lizenzprüfung aus ADR-0014.
- **Im Prototyp:** SVG-Sprite mit 71 Symbolen (`tools/build-icons.mjs`), `fill="currentColor"`, je Screen nur die genutzten Symbole eingebettet.
- **Stil:** „solid“ für Aktionen und Navigation, „regular“ für ruhige Status- und Metadaten (Kalender, Uhr, Mitteilungen).
- **Größen:** 1 em im Text, 16 px in Buttons und Menüs, 20 px in Navigation und Alerts.
- **Barrierefreiheit:** dekorative Icons mit `aria-hidden="true"`; Icon-Buttons mit zugänglichem Namen; bedeutungstragende Statusicons mit `role="img"` und Namen. Icons mit Richtungsbedeutung (Pfeile, Chevrons) tragen `ltq-icon--dir` und spiegeln in RTL.

## 9 Bewegung

| Token | Dauer | Einsatz |
|---|---|---|
| `motion-duration-instant` | 100 ms | Farbwechsel, Hover |
| `motion-duration-short` | 150 ms | Häkchen, Schalter, Chevrons |
| `motion-duration-medium` | 200 ms | Menüs, Tooltips |
| `motion-duration-long` | 280 ms | Dialoge, Toasts, Seitenleisten |
| `motion-duration-slow` | 400 ms | Fortschritt, große Flächen |
| `motion-duration-loop` | 1400 ms | Spinner und Skeleton, endet bei reduzierter Bewegung |

Easing: `standard` cubic-bezier(0.2, 0, 0, 1) für Zustandswechsel, `enter` (0, 0, 0, 1) für Erscheinen, `exit` (0.3, 0, 1, 1) für Verschwinden, `linear` nur für Schleifen.

Regeln:
- Bewegung erklärt Herkunft und Ziel (Menü öffnet aus dem Auslöser, Toast steigt aus dem Rand). Keine dekorativen Animationen, kein Parallax, kein Autoplay.
- Nur Transform und Opacity animieren, nie Layout; Bewegung nie länger als 400 ms außer Schleifen.
- **Reduzierte Bewegung (US-E12-004):** Bei `prefers-reduced-motion: reduce` oder Profilwahl (`data-ltq-motion="reduced"`) dauern alle Übergänge und Animationen 0,01 s, Skeletons schimmern nicht, Scrollen springt. `data-ltq-motion="full"` überstimmt die Systemeinstellung, wenn die Person das im Profil wählt.
- Bewegung über 5 s bekommt eine Pause-Steuerung (US-E12-004 AK3).
- Der Moduswechsel schaltet Übergänge für 2 Frames ab, damit Farben nicht sichtbar überblenden.
- Jede Animation nutzt ein Motion-Token; die Stylelint-Regel aus US-E12-004 AK2 prüft das im Theme.

## 10 Dunkelmodus und Hochkontrast

Mechanik [F]:
- `tokens.css` definiert Hell auf `:root`. `[data-theme="dark"]` und `[data-theme="high-contrast"]` überschreiben nur semantische Tokens und die Bootstrap-Kanalwerte.
- Ohne Wahl (`data-theme="system"` oder kein Attribut) entscheiden `@media (prefers-color-scheme: dark)` und `@media (prefers-contrast: more)` im CSS. Dafür läuft kein Skript, also blitzt nichts auf (US-E12-003 AK1).
- `js/theme-init.mjs` (0,5 KB gzip, externes synchrones Skript im head vor den Stylesheets, wie `colourmode-boot.js` in Phase 5) setzt eine gespeicherte explizite Wahl vor dem ersten Rendern und spiegelt sie auf `data-bs-theme` für Bootstrap. Im Theme rendert der Server die Wahl bereits ins HTML (ADR-0014); das Skript deckt dort nur den Gast mit Cookie ab.
- `color-scheme` ist je Modus gesetzt, damit Formularelemente und Scrollleisten folgen.

Umschalter `js/theme-toggle.mjs` nach US-E12-003:

| AK | Umsetzung im Design-System |
|---|---|
| AK1 kein Aufblitzen | System über CSS, explizite Wahl über Startskript bzw. Server |
| AK4 Tastatur, Name, Zustand | `button` „Dunkelmodus“ mit `aria-pressed`; Menüeinträge `menuitemradio` mit `aria-checked`; Fokusring aus Tokens |
| AK5 1 Klick ohne Neuladen | Kopfleisten-Button wechselt Hell und Dunkel, keine Übergangsanimation |
| AK6 drei Wahlorte, ein Zustand | alle Bedienelemente mit `data-ltq-theme-toggle` bzw. `data-ltq-theme-option` werden gemeinsam synchronisiert; „System folgen“ nur in Menü und Profil |
| AK7 nicht angemeldet | Prototyp speichert lokal; das Theme schreibt dasselbe als Cookie (365 Tage) bzw. Nutzerpräferenz |
| AK8 ausblendbar | der Kopfleisten-Button ist eine eigene Komponente und kann entfallen, Menü und Profil bleiben |

Weitere Tabs desselben Browsers übernehmen die Wahl über das `storage`-Ereignis.

Hochkontrast (US-E12-013, R2, im Design-System bereits vollständig):
- Text mindestens 7:1, UI mindestens 4,5:1 (vom Build geprüft).
- Schwarz auf Weiß, Bedienelemente mit schwarzem Rahmen, Aktionen in `primary-900`, Statusflächen hell mit Rahmen in Stufe 900, Schatten ersetzt durch 2 px Rahmen, Navigation unterstrichen.
- `forced-colors: active` (Windows-Kontrastdesign): Fokus in `Highlight`, Icons in `CanvasText`, Rahmen um Buttons, Badges, Karten, Menüs und Dialoge, ausgewählte Zustände in `Highlight` (US-E12-013 AK2).
- Annahme [A]: Ein dunkler Hochkontrastmodus ist nicht geplant; „System“ mit `prefers-contrast: more` führt immer zum hellen Hochkontrast.

## 11 RTL

- Ausschließlich logische Eigenschaften (`margin-inline`, `padding-block`, `inset-inline-start`, `border-inline-start`, `text-align: start`); keine physischen Richtungen im Eigencode (US-E12-005 AK1).
- Richtungsabhängige Transformationen sind ausdrücklich gespiegelt: Schalterknopf, Pfeil-Icons, eingeklappter Chevron, Fortschrittsring, Tooltip-Zentrierung.
- Tabs: Pfeil rechts bedeutet in RTL „vorheriger Reiter“, Pfeil links „nächster“ (APG).
- Der QA-Lauf prüft jede Seite zusätzlich in RTL (axe und Screenshot), die Galerie schaltet LTR und RTL live.

## 12 White-Label-Regeln

### 12.1 Was Mandanten ändern dürfen

| Eingabe | Wirkung | Grenzen | Story |
|---|---|---|---|
| Primärfarbe | Skala `primary-50` bis `-950` in OKLCH; die Eingabe selbst trägt im Hellmodus die Hauptaktion | konforme Stufe wird automatisch gewählt, beide Werte werden angezeigt | US-E15-001 AK1, AK2 |
| Akzentfarbe | Skala `accent-*` für Hervorhebungen | wie Primärfarbe; nie für Status | US-E15-001 |
| Logo, Favicon | Kopfleiste, Login, E-Mails | SVG bereinigt, Alternativtext Pflicht, Budget 20 KB | US-E15-001 AK3, AK4 |
| Markenschrift | `font-family-body`, `-heading` | kuratierte Liste mit OFL- oder Apache-2.0-Lizenz, WOFF2, höchstens 2 Familien und 4 Schnitte | US-E15-002 |
| Radius | `radius-control`, `-container` | Stufen der globalen Skala | Phase 5, 4.4 |
| Login-Gestaltung | Hintergrund, Begrüßung | Text auf Bild nach Regel R06 des Builders | US-E15-004 |
| Kategorie-Unterbranding (R2) | nur Logo und Akzent unter `[data-ltq-category]`; semantische Tokens werden im Layer mitgeschrieben | wie Akzentfarbe | US-E15-011 |

Nicht änderbar [E]: Statusfarben und ihre Bedeutung, Fokusring-Logik, Kontrastschwellen, Abstandsraster, Mindestzielgrößen, Motion-Tokens und reduzierte Bewegung, Komponentenaufbau. Nutzerindividuelle Paletten gibt es nicht (US-E12-014). Hinweise auf Lizenzen und Urheber bleiben (US-E15-012).

### 12.2 Automatische Kontrastprüfung

1. Aus der Markenfarbe entsteht die Skala; die Eingabe ersetzt die Stufe mit der nächsten Helligkeit.
2. Alle Kontrastpaare werden in allen drei Modi geprüft.
3. Fällt ein Paar durch, verschiebt der Build die betroffene Markenstufe schrittweise vom Gegenüber weg (gegen helle Flächen dunkler, gegen dunkle heller), samt Hover- und Aktiv-Stufe, bis alle Paare bestehen.
4. Findet er keine konforme Stufe, bricht er ab; das Theme behält dann das letzte gültige CSS (US-E12-015 AK3).
5. Der Layer enthält nur Custom Properties (unter 4 KB) und keine SCSS-Logik.

Beispiel-Mandanten (aus dem Build):

<!-- mandanten:start -->
**Corvana Academy** (Primär `#f06418`, Akzent `#2a7d6f`): 276 von 276 Paaren bestanden, Hell `action.primary.bg` primary-500 nach primary-600; Hell `action.primary.bg-hover` primary-600 nach primary-700; Hell `action.primary.bg-active` primary-700 nach primary-800.

**Hochschule Lindenau** (Primär `#0b5cad`, Akzent `#b3721b`): 276 von 276 Paaren bestanden, keine Anpassung nötig.
<!-- mandanten:end -->

Im Prototyp gilt ein Layer unter `:root[data-ltq-brand="<id>"]`, damit die Galerie umschalten kann; im Theme steht derselbe Inhalt unter `:root` im Brand-Layer (ADR-0014, Entscheidung 4).

## 13 Komponentenkatalog

Alle Klassen tragen das Präfix `ltq-`. Kern-Templates mit Override-Nummer (T01 bis T22) stammen aus Phase 5, Abschnitt 3.4 [F]; die übrigen Zuordnungen zu Kern-Templates sind im Theme-Spike je Zweig zu bestätigen [A].

| Komponente | Klassen | Varianten und Zustände | Bootstrap im Kern | Kern-Template bzw. Override | Barrierefreiheit |
|---|---|---|---|---|---|
| Button | `ltq-btn` | primary, secondary, ghost, danger, link; sm, md, lg, block; hover, focus-visible, active, disabled, lädt (`aria-busy`) | `.btn`, `.btn-primary`, `.btn-secondary`, `.btn-outline-*` | `core/single_button` [A] | Name aus Text, mindestens 32 px hoch |
| Icon-Button | `ltq-icon-btn` | ghost, outline, primary; sm, md, lg; gedrückt (`aria-pressed`), offen (`aria-expanded`), disabled | `.btn-icon` | `core/action_menu_trigger` [A] | `aria-label` Pflicht |
| Segmentierte Auswahl | `ltq-segmented` | gewählt über `aria-pressed` | `.btn-group` | n/a | Gruppe mit Namen |
| Link | `a`, `ltq-link` | im Text unterstrichen, eigenständig mit Pfeil, ruhig, extern, gesperrt | `--bs-link-color` | Kern-Ausgabe | externe Links mit Hinweis |
| Eingabefeld | `ltq-input`, `ltq-textarea` | Platzhalter, hover, focus, disabled, readonly, invalid, Zeichenzähler | `.form-control` | `core_form/element-text` [A] | sichtbares Label, Fehler per `aria-describedby` |
| Select | `ltq-select` | wie Eingabefeld, Chevron als Icon | `.form-select`, `.custom-select` | `core_form/element-select` [A] | natives `select` |
| Checkbox | `ltq-check` | an, aus, teilweise, disabled, invalid, mit Beschreibung | `.form-check-input` | `core_form/element-advcheckbox` [A] | natives `input`, Ziel mit Label über 24 px |
| Radio | `ltq-radio` | an, aus, disabled, mit Beschreibung | `.form-check-input` | `core_form/element-radio` [A] | `fieldset` mit `legend` |
| Schalter | `ltq-switch` | an, aus, disabled | `.form-switch` | `core/toggle` [A] | `role="switch"` |
| Formulargruppe | `ltq-field`, `ltq-fieldset` | Pflicht, optional, Hilfetext, Fehler mit Icon | `.mb-3`, `.form-label`, `.invalid-feedback` | `core_form/element-template` [A] | Fehler nennt Ursache und Lösung |
| Suche | `ltq-input-group` | mit Icon, Tastaturhinweis | `.input-group` | `core/search_input` [A] | `role="search"`, Label |
| Karte | `ltq-card` | Kopf, Inhalt, Fuß; flach, vertieft, interaktiv (ganze Fläche klickbar) | `.card` | Kern-Ausgabe | genau ein Link je Karte |
| Kurskarte | `ltq-course-card` | Platzhalterbild 6 Muster, Kategorie, Lehrende, Frist, Fortschritt, Status | `.card`, `.course-card` | T18 `core_course/coursecard`, T19 `block_myoverview/view-cards` | Fortschritt als Text, Titel ist Linkname (B06) |
| Kennzahl | `ltq-stat` | Wert, Bezeichnung, Trend | n/a | Dashboard-Blöcke | Wert und Bezeichnung als zusammenhängender Text (B11) |
| Liste | `ltq-list` | geteilt, interaktiv, mit Icon, Avatar und Meta | `.list-group` | Kern-Ausgabe | ganze Zeile klickbar, Fokusrahmen um die Zeile |
| Tabelle | `ltq-table`, `ltq-table-wrap` | Kopf sticky, sortierbar, Zeile ausgewählt, kompakt, Zahlen rechtsbündig | `.table`, `.table-responsive` | `core_table\flexible_table`, `html_table` [A] | `caption`, `scope`, `aria-sort`, fokussierbarer Scrollbereich, Sortierung per Live-Bereich angesagt |
| Badge, Status-Chip | `ltq-badge` | neutral, primary, accent, success, warning, danger, info; dezent, kräftig, mit Icon oder Punkt | `.badge`, `.text-bg-*` | Kern-Ausgabe | Status immer als Text |
| Zähler | `ltq-count` | an Icon-Buttons und Navigation | `.badge.rounded-pill` | n/a | Zahl im Namen des Auslösers |
| Fortschrittsbalken | `ltq-progress` | sm, md, lg, Erfolg, unbestimmt | `.progress` | T20 `core/progress_bar` | natives `progress` mit Label |
| Fortschrittsring | `ltq-ring` | md, lg, Erfolg | n/a | Ergänzung zu T19 | `role="img"` mit Wert im Namen |
| Avatar | `ltq-avatar` | xs bis xl, 6 Farben, Status, Gruppe | `.userpicture` | `core_renderer::user_picture` [A] | neben Namen dekorativ |
| Alert | `ltq-alert` | info, success, warning, danger; Titel, Aktionen, schließbar | `.alert` | `core/notification_info`, `_success`, `_warning`, `_error` [A] | `role="alert"` nur bei neuen Fehlern |
| Banner | `ltq-banner` | Systemhinweis, schließbar | `.alert` | `core/notification` (Website-Hinweis) [A] | Region mit Namen |
| Toast | `ltq-toast`, `ltq-toast-region` | Erfolg, Hinweis, Fehler, mit Aktion | `.toast` | `core/local/toast/message` [A] | Live-Bereich, kein Fokuswechsel, 8 s mit Pause, mit Aktion ohne Zeitlimit |
| Dialog | `dialog.ltq-dialog` | Bestätigung, Formular, lg | `.modal` | `core/modal` [A] | natives `dialog`, Fokusfalle, Rückkehr zum Auslöser, Esc |
| Menü | `ltq-menu`, `ltq-menu-wrap` | Eintrag, Radio, Checkbox, Gruppe, Trenner, Gefahr, disabled, Kurzbefehl | `.dropdown-menu` | `core/action_menu` [A] | APG Menü-Button: Pfeile, Pos1, Ende, Tippsuche, Esc, Tab |
| Tabs | `ltq-tabs` | mit Badge; als Navigation mit Links | `.nav-tabs` | `core/tabtree` [A] | APG Tabs mit automatischer Aktivierung, RTL-Pfeile |
| Brotkrumen | `ltq-breadcrumb` | Links, aktuelle Seite | `.breadcrumb` | T08 `core/navbar` | `nav` mit Namen, `aria-current` |
| Stepper | `ltq-stepper` | erledigt, aktuell, offen, Fehler | n/a | n/a (Einrichtung, Prüfungsanmeldung) | geordnete Liste, `aria-current="step"`, Status als Text |
| Pagination | `ltq-pagination` | zurück, weiter, aktuell, Lücke | `.pagination` | `core/paging_bar` [A] | sichtbarer Text im Namen |
| Tooltip | `ltq-tooltip` | oben zentriert, Endkante | `.tooltip` | T21 `core/help_icon` | `aria-describedby`, Esc blendet aus (WCAG 1.4.13) |
| Leerzustand | `ltq-empty` | Illustration aus Tokens, Text, Aktion | n/a | `core/no_data` [A] | Überschrift und nächster Schritt |
| Skeleton | `ltq-skeleton` | Text, Titel, Kreis, Medien | `.placeholder` | `core/loading` [A] | `aria-busy` am Container, Text „wird geladen“ |
| Spinner | `ltq-spinner` | n/a | `.spinner-border` | `core/loading` [A] | Statustext daneben |
| Seitenkopf | `ltq-page-header` | Brotkrumen, Eyebrow, Titel, Meta, Aktionen, Bereichsnavigation | `.page-header-headings` | T11 `core/full_header` | eine H1 je Seite |
| Kopfleiste | `ltq-topbar`, `ltq-brand`, `ltq-topnav`, `ltq-user-btn`, `ltq-theme-toggle` | Logo, Hauptnavigation, Suche, Mitteilungen, Farbmodus, Benutzermenü | `.navbar` | T01 `theme_boost/navbar`, T10 `core/user_menu`, T06 `theme_boost/colour_mode_menu` | Sprunglink davor, Zähler im Namen |
| Seitennavigation, Kursindex | `ltq-sidenav` | Abschnitte einklappbar, aktuell, erledigt, gesperrt; Variante für Verwaltung | `.list-group`, Drawer | `core_courseformat/local/courseindex/courseindex` [A], T13 | `aria-expanded`, `aria-current`, Sperrgrund als Beschreibung |
| Mobile Bottom-Navigation | `ltq-bottom-nav` | 5 Ziele, aktuell, Zähler | n/a | Ergänzung zu T02 | Ziel 56 px, Sicherheitsabstand unten |
| Sprunglink | `ltq-skip-link` | sichtbar bei Fokus | `.sr-only-focusable` | T07 `core/skip_links` | erstes fokussierbares Element |

## 14 Budgets (gemessen)

Messung mit `node tools/budget.mjs` (gzip Stufe 9 und Brotli) gegen Phase 5, Abschnitt 8:

<!-- budgets:start -->
| Asset | roh | gzip | Brotli | Budget | Ergebnis |
|---|---|---|---|---|---|
| Theme-CSS: tokens.css, base.css, components.css | 128,4 KB | 19,8 KB | 16,5 KB | ≤ 60,0 KB gzip (US-E12-009 AK1) | eingehalten |
| davon tokens.css | 44,0 KB | 5,6 KB | 4,2 KB | n/a | gemessen |
| davon components.css | 71,3 KB | 10,8 KB | 9,3 KB | n/a | gemessen |
| Mandanten-Layer brand-corvana.css | 4,7 KB | 1,1 KB | 0,9 KB | ≤ 4,0 KB gzip (Phase 5, 4.4) | eingehalten |
| Mandanten-Layer brand-lindenau.css | 4,8 KB | 1,1 KB | 0,9 KB | ≤ 4,0 KB gzip (Phase 5, 4.4) | eingehalten |
| Theme-JavaScript initial: theme-init, theme-toggle, ui | 20,1 KB | 6,4 KB | 5,8 KB | ≤ 40,0 KB gzip (US-E12-009 AK1) | eingehalten |
| Farbmodus-Startskript theme-init.mjs | 0,8 KB | 0,5 KB | 0,4 KB | ≤ 1,0 KB gzip (US-E12-003 AK1) | eingehalten |
| Inter Variable latin (alle Stärken, ersetzt 4 Schnitte) | 47,1 KB | n/a | n/a | ≤ 120,0 KB Datei (US-E12-009 AK4 (gesamt)) | eingehalten |
| Inter Variable latin-ext (lädt nur bei Bedarf über unicode-range) | 83,1 KB | n/a | n/a | n/a | gemessen |
| Atkinson Hyperlegible 400 und 700 (nur bei Leseschrift) | 33,9 KB | n/a | n/a | ≤ 60,0 KB Datei (je Schnitt ≤ 30 KB) | eingehalten |
| Icon-Sprite Prototyp (108 Symbole) | 56,4 KB | 16,3 KB | 14,0 KB | n/a | gemessen |
| Galerie-CSS docs.css (nicht im Theme) | 10,5 KB | 2,4 KB | 2,1 KB | n/a | gemessen |
| Galerie-JavaScript gallery.mjs (nicht im Theme) | 5,9 KB | 2,1 KB | 1,9 KB | n/a | gemessen |

| Datei | roh | gzip |
|---|---|---|
| `css/base.css` | 13,1 KB | 3,4 KB |
| `css/brand-corvana.css` | 4,7 KB | 1,1 KB |
| `css/brand-lindenau.css` | 4,8 KB | 1,1 KB |
| `css/components.css` | 71,3 KB | 10,8 KB |
| `css/docs.css` | 10,5 KB | 2,4 KB |
| `css/screens-lehren.css` | 65,6 KB | 10,2 KB |
| `css/screens-lernen.css` | 53,5 KB | 8,8 KB |
| `css/screens-verwalten.css` | 53,0 KB | 8,4 KB |
| `css/tokens.css` | 44,0 KB | 5,6 KB |
| `js/gallery.mjs` | 5,9 KB | 2,1 KB |
| `js/screens-lehren.mjs` | 63,8 KB | 16,5 KB |
| `js/screens-lernen.mjs` | 15,7 KB | 4,5 KB |
| `js/screens-verwalten.mjs` | 60,4 KB | 16,7 KB |
| `js/theme-init.mjs` | 0,8 KB | 0,5 KB |
| `js/theme-toggle.mjs` | 4,2 KB | 1,7 KB |
| `js/ui.mjs` | 15,1 KB | 4,3 KB |

| Screen | CSS gzip (alle Stylesheets) | JavaScript gzip (alle Skripte) | davon Theme-JavaScript |
|---|---|---|---|
| 00-komponenten.html | 24,3 KB | 8,6 KB | 6,4 KB |
| 01-login.html | 29,7 KB | 10,9 KB | 6,4 KB |
| 02-dashboard-lernende.html | 29,7 KB | 10,9 KB | 6,4 KB |
| 03-kursseite.html | 29,7 KB | 10,9 KB | 6,4 KB |
| 04-aktivitaet-aufgabe.html | 29,7 KB | 10,9 KB | 6,4 KB |
| 05-kurseditor.html | 31,1 KB | 22,9 KB | 6,4 KB |
| 06-bewertung.html | 31,1 KB | 22,9 KB | 6,4 KB |
| 07-builder-vorschau.html | 31,0 KB | 22,9 KB | 6,4 KB |
| 07-builder.html | 31,0 KB | 22,9 KB | 6,4 KB |
| 08-steuerkonsole.html | 29,3 KB | 23,2 KB | 6,4 KB |
| 09-setup-assistent.html | 28,2 KB | 23,2 KB | 6,4 KB |
| 10-mobile-dashboard.html | 29,7 KB | 10,9 KB | 6,4 KB |
| 10-mobile-kursseite.html | 29,7 KB | 10,9 KB | 6,4 KB |
| k05-kurseditor-ki.html | 39,4 KB | 39,6 KB | 6,4 KB |
| k08-steuerkonsole-ki.html | 29,3 KB | 23,2 KB | 6,4 KB |

<!-- budgets:end -->

Einordnung [E]: Das Theme-CSS nutzt ein Drittel des Budgets; Platz bleibt für Kern-Overrides und die MDS-Brücke. Die Schriftgröße je Schnitt (Budget 30 KB) ist bei einer variablen Schrift nicht direkt vergleichbar: Eine Datei mit 47,1 KB ersetzt vier statische Schnitte mit zusammen etwa 90 KB.

## 15 Dateien, Befehle, Prüfung

| Datei | Inhalt |
|---|---|
| `design/tokens/ltq.tokens.json` | Tokens (DTCG), Modi, Kontrastpaare |
| `design/tokens/brands/*.json` | Beispiel-Mandanten Hochschule Lindenau, Corvana Academy |
| `design/tools/build-tokens.mjs` | Schema- und Kontrastprüfung, `css/tokens.css`, `css/brand-*.css`, Kontrastmatrix |
| `design/tools/build-icons.mjs` | Icon-Sprite, Einbettung in Screens |
| `design/tools/budget.mjs` | Budgetmessung |
| `design/tools/qa.mjs` | axe-core, CSP, fremde Anfragen, Reflow, Screenshots |
| `design/css/base.css` | Schriften, Reset, Typografie, Fokus, Sprunglink, reduzierte Bewegung, Layout-Primitives |
| `design/css/components.css` | alle Komponenten |
| `design/js/theme-init.mjs`, `theme-toggle.mjs`, `ui.mjs` | Startskript, Farbmodus, Menü, Tabs, Dialog, Toast, Tooltip, Disclosure, Sortierung |
| `design/screens/00-komponenten.html` | Komponentengalerie mit Umschaltern für Modus, Richtung, Mandant und Schrift |

Ergebnis der Prüfung [F]: `node tools/qa.mjs` meldet für die Galerie 10 Läufe (Hell, Dunkel, Hochkontrast; LTR und RTL; 1280 und 360 px), 0 axe-Verstöße, keine fremden Anfragen, keine CSP-Verstöße, kein horizontales Scrollen.

## 16 Annahmen und offene Punkte

| Nr. | Punkt | Art | Vorschlag |
|---|---|---|---|
| OP-6.01 | Inter statt Noto Sans als Standardschrift (Abweichung von ADR-0014, Entscheidung 9) | Entscheidung Produktleitung | Inter als Standard, Noto Sans als Rückfall und wählbare Markenschrift; ADR-0014 ergänzen |
| OP-6.02 | Kern-Templates ohne Override-Nummer im Katalog | [A] | im Theme-Spike je Zweig 5.0 bis 5.3 prüfen und die Tabelle als Fakt kennzeichnen |
| OP-6.03 | MDS-Brücke `--mds-*` | [A] | aus der Token-Liste von 5.3 generieren, CI-Warnung bei neuen Tokens (ADR-0014) |
| OP-6.04 | Prototyp speichert den Farbmodus lokal, das Theme als Präferenz bzw. Cookie | [E] | Verhalten und Schlüssel im Theme-Gerüst übernehmen, Migration von `theme_boost_colourmode` beachten |
| OP-6.05 | Dunkler Hochkontrastmodus | [A] | erst nach Nutzertests mit Persona P01 (Sehbeeinträchtigung) entscheiden |
| OP-6.06 | Icon-Sprite nur für Prototypen | [E] | im Theme Kern-Icon-System; eigene Builder-Icons nach Lizenzprüfung als Sprite unter 10 KB |
