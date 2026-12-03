# theme_ltq: Theme auf Basis des Design-Systems

Boost-Child-Theme der Plugin-Suite. Es bringt die Design-Tokens des Design-Systems als CSS Custom Properties in Moodle, verbindet sie mit Bootstrap und dem Moodle Design System, prüft die Markenfarbe auf Kontrast, liefert hellen und dunklen Modus nach US-E12-003 und ersetzt nur wenige, dokumentierte Kern-Templates (ADR-0014).

Stand: Version 0.2.0 (Inkrement 15, Theme-Overrides für Kursseite, Aktivitäten, Kursübersicht und Responsive), Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029), Abhängigkeit `theme_boost`.
- Ordner nach `public/theme/ltq` kopieren, Upgrade ausführen (`php admin/cli/upgrade.php`), danach unter Website-Administration, Darstellung, Themes „LTQ“ wählen.
- Die Installation ändert keine Einstellungen anderer Komponenten. Den experimentellen Kern-Farbmodus ab 5.3 (`theme_boost | enablecolourmodes`) schaltet das Deployment-Preset (ADR-0014 Nr. 5) oder eine Admin-Person ein; solange er aus ist, nutzt das Theme seine eigene Farbmodus-Schicht (siehe Farbmodus).
- Keine Kern-Änderungen. Genutzt werden nur offizielle Erweiterungspunkte: Theme-Callbacks für SCSS, Hooks (`before_html_attributes`, `before_standard_head_html_generation`, `extend_user_menu`, `after_login_completed`), Navigation-Callback für die Einstellungen, Renderer und Template-Overrides.

## Aufbau

```text
theme/ltq/
  config.php, lib.php, settings.php, version.php, colourmode.php
  classes/
    local/compat.php                  einzige Stelle für Versionsunterschiede (Feature Detection, ADR-0012)
    local/colour_mode.php             Farbmodus: Präferenz, Cookie, Übernahme nach Login, Migration
    local/hook_callbacks.php          Hooks des Themes
    local/scss.php                    Zusammensetzung der SCSS-Callbacks (pre, main, extra, precompiled)
    local/scss_validator.php          Validierung des zusätzlichen SCSS mit Staging-Kompilierung
    local/svg_sanitiser.php           Bereinigung von SVG-Logos
    local/template_contract.php       Vertragsdaten der Template-Overrides
    local/course_header.php           Fortschritt und „Weiter lernen“ im Kurs-Header aus block_ltqnext (weich)
    local/course_sections.php         Erstzustand der Abschnitte für Lernende (Kern-Präferenz)
    local/primary_actions.php         Liste der primären Aktionen (44 px), die Stylesheet und Tests lesen
    local/tokens/                     Token-Modell, Farbfunktionen, Generator, Markenschicht
    admin/                            Einstellungen mit Prüfung (Markenfarbe, Logo-Alternativtext, SCSS)
    form/colourmode_form.php          Seite „Darstellung“ in den Einstellungen der Person
    output/core_renderer.php          der eine Renderer des Themes: Slots, Kurs-Header, Aktivitätsnavigation, Kursbild-Farbe
    hook/slot_content.php             Hook für Slots (frontpage und login)
    api/palette.php                   öffentlicher Lesezugriff auf die Farb-Tokens inklusive Markenfarbe
    privacy/provider.php              Nutzerpräferenz Farbmodus
  cli/build_tokens.php                übernimmt die Design-Tokens und erzeugt scss/ltq/_tokens.scss und _bridge-mds.scss
  cli/record_template_contracts.php   hält die Kontextvariablen der Kern-Templates je Zweig fest
  tokens/ltq.tokens.json              Kopie der Design-Tokens (DTCG), Quelle der Generierung
  scss/ltq/                           Tokens (generiert), Brücken, Basis, Boost-Bindung, Komponenten, Bewegung
  js/colourmode-boot.js               externes Startskript für „Systemeinstellung folgen“
  amd/src/colourmode.js               Umschalter in der Kopfleiste
  amd/src/navigation.js               Sprunglink auf die Hauptüberschrift, Escape schließt das Mobilmenü
  amd/src/table_region.js             breite Tabellen in beschriftetem, fokussierbarem Bereich
  amd/src/course_header.js            Fortschritt im Kurs-Header nach manuellem Abschluss ohne Neuladen
  templates/                          Komponente colourmode_toggle und Overrides (siehe unten)
  fonts/                              Inter Variable, Atkinson Hyperlegible, Lizenztexte
  tests/                              PHPUnit, Behat, Fixture der Template-Verträge
```

## Einstellungen

Website-Administration, Darstellung, Themes, LTQ. Die Einstellungen sind in Stufen gegliedert (progressive Disclosure) und über die Admin-Suche auffindbar.

| Reiter | Einstellung | Wirkung |
|---|---|---|
| Grundlagen | Logo (SVG oder PNG) | Kopfleiste und Login; SVG wird per Erlaubnisliste bereinigt: nur Zeichenelemente, keine Skripte, Animationen, Links, Ereignis-Attribute, externen Verweise oder Stylesheets mit `@import` (US-E15-001 AK3) |
| Grundlagen | Alternativtext des Logos | Pflicht, sobald ein Logo gesetzt ist (US-E15-001 AK4); ohne Logo gilt der Name der Website |
| Grundlagen | Markenfarbe | Tonleiter und Markenschicht, Kontrastprüfung beim Speichern (siehe unten) |
| Grundlagen | Schrift | Inter (Standard), Atkinson Hyperlegible, Noto Sans (von Moodle ab 5.3 bereitgestellt, auf 5.1 und 5.2 Systemschrift), Systemschrift |
| Farbmodus | Farbmodus-Umschalter in der Kopfleiste | ein oder aus (US-E12-003 AK8); Benutzermenü und Profil bleiben |
| Farbmodus | Standard-Farbmodus | eigene Schicht (5.1, 5.2 und 5.3 mit ausgeschaltetem Kern-Farbmodus, dann mit Hinweis); bei eingeschaltetem Kern-Farbmodus gelten die Kern-Einstellungen von Boost (Hinweis mit Link) |
| Erweitert | Zusätzliches SCSS | nur mit dem Recht `theme/ltq:editexpertscss`; Validierung vor dem Speichern |

### Markenfarbe mit Kontrastprüfung

Derselbe Algorithmus wie im Token-Build des Design-Systems (`design/tools/build-tokens.mjs`):

1. Nur `#rgb` oder `#rrggbb` wird angenommen. Andere Eingaben (z. B. `#12345G`, Farbnamen) werden abgelehnt, die bisherige Farbe bleibt aktiv.
2. Aus der Farbe entsteht eine Tonleiter 50 bis 950 in OKLCH; die Eingabe ersetzt die Stufe mit der nächsten Helligkeit.
3. Alle 92 Kontrastpaare der Tokens werden in Hell und Dunkel geprüft (4,5:1 Text, 3:1 große Schrift und Bedienelemente).
4. Fällt ein Paar durch, wird die Markenstufe samt Hover und Aktiv auf die nächste konforme Stufe verschoben. Die Einstellung zeigt Eingabe und konforme Variante (US-E15-001 AK2), z. B. `#f06418` mit `#bf4a00` für Schaltflächen im hellen Modus.
5. Gibt es keine konforme Stufe, wird die Farbe abgelehnt.

Die Markenschicht enthält nur Custom Properties (etwa 0,5 KB gzip) und wird über den Extra-Callback angehängt. Sie kann die SCSS-Kompilierung nicht brechen.

### Zusätzliches SCSS mit sicherem Rückfall (US-E12-015)

- Schritt 1: Syntaxprüfung des Codes für sich, Fehler mit Zeilennummer.
- Schritt 2: Staging-Kompilierung des ganzen Themes mit dem Code; unbekannte Variablen, Mixins oder Funktionen werden mit der Zeile im eingegebenen Code gemeldet.
- Ungültiger Code wird nie gespeichert. Das Formular zeigt die Meldung am Feld, der eingegebene Code bleibt als Entwurf im Feld, das zuletzt gültige CSS bleibt live.
- Schritt 3: Code, dessen CSS Farb-Tokens (`--ltq-*` vom Typ Farbe) oder die Farb-Brücken des Themes (`--bs-*`, `--mds-*`, außer Radius, Schrift, Breite, Schatten) setzt, wird abgelehnt, weil er die Kontrastprüfung der Markenfarbe umgehen würde. Direkte Farbangaben an Elementen bleiben in der Verantwortung der Person mit dem Recht `theme/ltq:editexpertscss`.
- Laufzeit: Bei jeder Kompilierung des Themes wird das gespeicherte SCSS erneut geprüft (Ergebnis je Code, Markenfarbe, Schrift und Code-Stand zwischengespeichert in `theme_ltq | customscssstate`). Code mit Fehler, etwa nach einem Upgrade oder per `config.php` gesetzt, wird weggelassen; Theme, Tokens und Markenschicht kompilieren trotzdem. Die Ursache steht mit Zeitpunkt im Status-Check „Zusätzliches SCSS von theme_ltq“ (Berichte, Systemstatus) und auf der Einstellungsseite Erweitert.
- Scheitert die Kompilierung trotzdem, liefert Moodle das vorkompilierte CSS: Boost plus die Partials des Themes (reines CSS) und die Markenschicht, ohne das zusätzliche SCSS (`theme_ltq_get_precompiled_css`). Die Partials verwenden deshalb nur `/* */`-Kommentare am Zeilenende.
- Fehlermeldungen von Markenfarbe und zusätzlichem SCSS stehen in einem Element mit `role="alert"`, auf das das Feld per `aria-describedby` verweist; das Feld trägt `aria-invalid="true"` (US-E12-015 AK2).

## Tokens

- Quelle ist `design/tokens/ltq.tokens.json` (DTCG, drei Ebenen). Das Theme führt eine Kopie unter `tokens/`.
- Generierung: `php public/theme/ltq/cli/build_tokens.php --source=<Pfad zu design/tokens/ltq.tokens.json> --target=<Theme-Ordner im Repository>`. Prüfung ohne Schreiben: `--check`. Die Ergebnisdateien `scss/ltq/_tokens.scss` und `scss/ltq/_bridge-mds.scss` sind eingecheckt; ein PHPUnit-Test bricht ab, wenn sie veraltet sind.
- `_tokens.scss` enthält alle 379 Tokens als `--ltq-*` (hell auf `:root`, dunkel auf `[data-bs-theme="dark"]`), die Brücke auf Bootstrap (`--bs-*`, Grauskala, Kanalwerte `--bs-*-rgb`) und ist reines CSS.
- `_bridge-mds.scss` bildet 83 semantische Tokens des Moodle Design Systems (`--mds-*`) auf unsere Tokens ab. Sie wird nur eingebunden, wenn der Kern mit React und Design System rendert (Feature Detection, ab 5.3). Ein Test prüft, dass jede abgebildete Variable im Kern existiert.
- `_status.scss` bindet Status-, Feedback- und Ergebnisfarben des Kerns, die Boost und die Plugin-Stylesheets als feste Werte kompilieren, im Dunkelmodus an die Feedback- und Flächen-Tokens (alle Zweige, OP-7.T03): Bedingungen des automatischen Abschlusses, Abschlussstatus im Kursindex, Abgabe- und Bewertungsstatus sowie Bewertungstabelle von `mod_assign`, bewerteter Versuch und Bericht von `mod_quiz`, bestanden und nicht bestanden sowie Nutzerbericht der Bewertungen, Textlinks in Hinweisen; Schaltflächen in Hinweisen behalten in beiden Modi ihre eigenen Farben. Badges und `.text-bg-*` der Theme-Farben, Umriss-Schaltflächen für Erfolg, Warnung und Info sowie die aktuelle Seite im Kursindex folgen in beiden Modi den Tokens, die Subtle-Schaltflächen (darunter die Abschlussknöpfe „Erledigt“ und „Als erledigt markieren“) im Dunkelmodus beim Hover und Fokus (`_boost.scss`). Boost 5.1 und 5.2 haben zusätzlich feste helle Flächen im Aktivitätskopf (5.1 `.activity-header`, 5.2 `.activity-details`), bei verborgenen Aktivitäten auf der Kursseite, in den Fragen und in der Testauswertung; sie stehen in `_boost-dark.scss`.
- Regeln im eigenen SCSS: Farben nur aus Tokens, nur logische Eigenschaften (RTL), Bewegung nur mit Motion-Tokens; bei `prefers-reduced-motion: reduce` dauern Übergänge und Animationen höchstens 0,01 s.

## Farbmodus (US-E12-003)

| AK | Umsetzung |
|---|---|
| AK1 kein Aufblitzen | Server rendert `data-bs-theme` und `data-colourmode`; „Systemeinstellung folgen“ löst das externe, synchrone Startskript `js/colourmode-boot.js` (0,9 KB gzip) vor dem ersten Rendern auf. Kein Inline-Skript im Eigencode. |
| AK2 geräteübergreifend | Nutzerpräferenz: `theme_boost_colourmode` (Kern), wenn der Kern-Farbmodus vorhanden und eingeschaltet ist (5.3), sonst `theme_ltq_colourmode` |
| AK4 Tastatur, Name, Zustand | `button` „Dunkelmodus“ mit `aria-pressed`, sichtbarer Fokus aus Tokens |
| AK5 1 Klick ohne Neuladen | Umschalter in der Kopfleiste, Speicherung per Web Service `core_user_set_user_preferences` |
| AK6 drei Wahlorte, ein Zustand | Kopfleiste, Benutzermenü („Farbmodus: Hell / Dunkel / Systemeinstellung folgen“) und Einstellungen, Seite „Darstellung“; alle lesen dieselbe Präferenz. Ab 5.3 ersetzt der Umschalter das Kern-Menü, es gibt keinen zweiten Modus. |
| AK7 nicht angemeldet | Umschalter auch auf der Login-Seite; Cookie mit dem Namen der Präferenz, 1 Jahr, SameSite=Lax, technisch notwendig. Nach dem Login wird der Wert nur übernommen, wenn noch keine Präferenz existiert. |
| AK8 ausblendbar | Einstellung „Farbmodus-Umschalter in der Kopfleiste“ |

Schichten: Ist der Kern-Farbmodus vorhanden und eingeschaltet (5.3, `theme_boost | enablecolourmodes`), nutzt das Theme ihn. Ist er vorhanden, aber aus (etwa direkt nach einem Upgrade von 5.2 auf 5.3), läuft die eigene Schicht weiter; der Kern rendert dann keinen Modus, es gibt also keinen Konflikt. Die Einstellungsseite und der Status-Check „Farbmodus von theme_ltq“ weisen darauf hin und verlinken die Kern-Einstellung. Sobald der Kern-Farbmodus eingeschaltet ist, wird eine vorhandene `theme_ltq_colourmode` je Person einmalig nach `theme_boost_colourmode` übernommen und gelöscht (beim Login und beim ersten Lesen).

Das Modul `theme_ltq/colourmode` wird auf jeder Seite initialisiert, auch wenn der Kopfleisten-Umschalter ausgeblendet ist, damit die Präferenz angemeldeter Personen ins Cookie gespiegelt wird und die Login-Seite nach dem Abmelden den gewählten Modus zeigt.

Startskript und CSP ab 5.3: Nutzt das Theme den Kern-Farbmodus, setzt der Kern für „System“ ein Inline-Skript in den Kopf, und das Theme fügt kein eigenes hinzu. Ohne Inline-Skript (CSP, ADR-0014 Nr. 6) wird der Kern-Callback `theme_boost\hook_listener::before_standard_head_html_generation_listener` über `$CFG->hooks_callback_overrides` abgeschaltet; das Theme erkennt das (Feature Detection in `compat::core_start_script_active()`) und bindet dann sein statisches Startskript ein. CSP-Konformität ab 5.3 setzt diese Konfiguration voraus.

## Slots für andere Plugins (ADR-0015 Entscheidung 1)

Das Theme stellt Slots über den eigenen Hook `\theme_ltq\hook\slot_content` bereit. Ein Plugin registriert einen Rückruf in `db/hooks.php`, prüft selbst Rechte und Feature-Flag und fügt fertig gerendertes, maskiertes HTML mit `add_content($html, $component, $priority)` hinzu. Das Theme kennt die Plugins nicht.

| Slot | Ort | Stand |
|---|---|---|
| `frontpage` | Hauptbereich der Startseite (`pagelayout` `frontpage`), vor der Kernausgabe, im Element mit `role="main"` | wirksam ab 0.1.1, genutzt von `local_ltqbuilder` |
| `login` | Login-Seite (nur Seitentyp `login-index`; Registrierung, Passwort vergessen, MFA und andere Seiten mit dem Layout `login` bleiben unverändert) | ab 0.1.2: Inhalt um die Kernausgabe herum, das Kern-Formular erscheint unverändert an `slot_content::CORE_MARKER`, ohne Marke vor der Kernausgabe |

Ohne Rückruf oder ohne Inhalt bleibt die Kernausgabe unverändert. Ein fehlerhafter Rückruf leert nur den Slot und erzeugt eine Debug-Meldung. Die Ausgabe erfolgt im Renderer (`core_renderer::main_content()`), kein Kern-Template wird dafür überschrieben; der Vertragstest prüft, dass der Kern den Hauptbereich weiter als `<div role="main">` liefert.

`\theme_ltq\api\palette::colour($token, $mode)` liefert den Hex-Wert eines Farb-Tokens in Hell oder Dunkel einschließlich der Markenfarbe, zum Beispiel für die Kontrastprüfung des Builders.

## Kompatibilitätsschicht

`\theme_ltq\local\compat` ist die einzige Stelle mit Versionsweichen. Geprüft wird nur mit `class_exists`, `interface_exists` und `method_exists`, nie mit Versionsnummern.

| Merkmal | Erkennung | Verhalten | Rückfall |
|---|---|---|---|
| Kern-Farbmodus (5.3) | `class_exists('\theme_boost\colour_mode')`, Dunkel-Regeln von Boost | keine eigene Dunkel-Palette | Dunkel-Palette `scss/ltq/_boost-dark.scss` |
| Kern-Farbmodus in Gebrauch | vorhanden und `\theme_boost\colour_mode::is_enabled()` | Kern-Präferenz, Kern-Cookie, Kern-Einstellungen | eigene Schicht mit `theme_ltq_colourmode` |
| Startskript des Kerns | Kern-Farbmodus in Gebrauch und Listener von Boost nicht abgeschaltet (`hook\manager::get_callbacks_for_hook()`) | kein eigenes Startskript | `js/colourmode-boot.js` |
| React und Design System (5.3) | `interface_exists('\core\output\react_component_renderable')` | MDS-Brücke, Navbar bindet `core/primarymoremenu` ein | nur Bootstrap-Brücke, `core/moremenu` |
| Benutzermenü-Einträge (5.3) | `method_exists('\core_user\hook\extend_user_menu', 'add_menu_item')` | Menüobjekte `user_action_menu\link` | `add_navitem()` mit Objekt |

## Template-Overrides

Jeder Override trägt im Template-Kopf einen Upstream-Vermerk (Kern-Datei, Zweige, Grund); der Vertragstest prüft das.

| Nr. | Template | Kern-Datei (Zweige) | Änderung |
|---|---|---|---|
| T01 | `theme_boost/navbar` | `public/theme/boost/templates/navbar.mustache` (je Zweig verschieden) | Logo mit Alternativtext, Farbmodus-Umschalter statt Kern-Menü, Navigation je Zweig |
| T03 | `theme_boost/footer` | `public/theme/boost/templates/footer.mustache` (je Zweig verschieden) | Farben aus Tokens, Kommunikationsraum als Link statt Inline-Klick-Handler |
| T04 | `theme_boost/login` | `public/theme/boost/templates/login.mustache` (5.1; 5.2 = 5.3) | Markenleiste mit Umschalter ohne Anmeldung, Markenfläche aus Tokens statt Hintergrundbild |
| T11 | `core/full_header` | `public/lib/templates/full_header.mustache` (5.1 ohne `headerextras`; 5.2 = 5.3) | Seitenkopf des Design-Systems, eigene Zeile für den Kurs-Header unter dem Titel (US-E03-001) |
| | `theme_boost/admin_setting_tabs` | `public/theme/boost/templates/admin_setting_tabs.mustache` (gleich) | Tab-Semantik für assistive Technik |
| T15 | `core_courseformat/local/content/cm/completion` | `public/course/format/templates/local/content/cm/completion.mustache` (gleich) | Abschlussbedingungen für Lernende als sichtbare Liste mit Status „Done:“, „To do:“, „Failed:“ statt Dropdown (US-E03-003); Lehrende behalten das Dropdown, manueller Abschlussknopf bleibt Kern |
| T16 | `core_courseformat/local/content/cm/availability` | `public/course/format/templates/local/content/cm/availability.mustache` (gleich) | Kennzeichnung „Locked“/„Gesperrt“ vor den Voraussetzungen für Lernende (US-E03-007); Text, Links und Daten der Voraussetzungen bleiben Kern |
| T17 | `core_course/activity_navigation` | `public/course/templates/activity_navigation.mustache` (gleich) | „Previous:“/„Zurück:“ und „Next:“/„Weiter:“ als Text, Ziele 44 px, gesperrte nächste Aktivität mit Grund (US-E03-009); ohne Kontext `ltq` Kernausgabe |
| T07 | `core/skip_links` | `public/lib/templates/skip_links.mustache` (gleich) | Fokusstil aus Tokens, Sprung auf die Hauptüberschrift per Modul (US-E02-009) |
| T19 | `block_myoverview/view-cards` | `public/blocks/myoverview/templates/view-cards.mustache` (gleich; ersetztes Partial `block_myoverview/progress-bar` im Vertrag beobachtet) | Fortschritt als Zahl und Balken (US-E02-003) |
| zu T17 | `core_courseformat/local/linearnavigation/footer_content` | `public/course/format/templates/local/linearnavigation/footer_content.mustache` (nur 5.3; in 5.1 und 5.2 nicht vorhanden, Vertrag per Feature Detection) | Ab 5.3 zeigt der Kern bei aktivierter linearer Navigation eine klebende Fußleiste mit „Previous“ und „Next“ ohne Namen. Steht die Aktivitätsnavigation des Themes (T17) auf der Seite, entfallen dort „Previous“ und „Next“; Abschlussknopf des Kerns und „Back to course“ bleiben. So gibt es genau eine Navigation mit Namen und Sperrgrund (QA-TH0.2.0-003) |

Die Nummern folgen der Liste in `docs/phase-5/02-theme-und-builder.md` (Abschnitt 3.4): T07, T15, T16, T17 und T19 sind die Overrides dieses Inkrements, dazu die Fußleiste der linearen Navigation als Ergänzung zu T17. T12 (`core/activity_header`), T13 (`section`) und T14 (Aktivitätskarte als Typ-Kachel) sind zurückgestellt.

Renderer-Methoden im vorhandenen `theme_ltq\output\core_renderer` (kein weiterer Renderer, 02 Abschnitt 3.4):

| Methode | Zweck |
|---|---|
| `course_header()` | hängt `ltq_course_header()` an die Ausgabe des Kerns an; das Ergebnis erreicht `core/full_header` als Kern-Variable `courseheader` |
| `ltq_course_header()` | Fortschritt und „Weiter lernen“/„Kurs starten“ aus `\block_ltqnext\local\store::course()`; nur Kursseite, nur Lernende (aktiv eingeschrieben mit `moodle/course:isincompletionreports`, ohne Admin-Sonderrecht), nur mit installiertem, aktiviertem `block_ltqnext` und eingeschaltetem Feature `block_ltqnext`; sonst leer (Boost-Verhalten) |
| `header()` | setzt vor dem Rendern der Abschnitte den Erstzustand der Abschnitte (`local/course_sections.php`) |
| `activity_navigation()` | Auswahl des Kerns (sichtbar, nicht verborgen, mit URL), zusätzlich die gesperrte nächste Aktivität mit Grund; anders als Boost auch mit Kursindex, weil dieser mobil und bei geschlossener Leiste nicht sichtbar ist |
| `render_local__linearnavigation__footer_content()` | nur ab 5.3 aufgerufen (der Kern rendert die Fußleiste der linearen Navigation über diese Methode, wenn sie existiert): Steht die Aktivitätsnavigation des Themes auf der Seite, setzt sie `ltqactivitynavigation` und `ltqcourseurl`, damit die Fußleiste ohne „Previous“ und „Next“ erscheint (QA-TH0.2.0-003); `ltq_has_activity_navigation()` meldet das |
| `get_generated_color_for_id()` | Muster für Kurse ohne Bild in der Primärfarbe des Themes einschließlich Markenfarbe (`api\palette`) |
| `standard_head_html()` | lädt zusätzlich `theme_ltq/navigation` und `theme_ltq/table_region` einmal je Seite; `table_region` prüft die Tabellen beim Laden, nach Größenänderungen, nach dem Kern-Ereignis `tableContentRefreshed` und nach jeder Änderung des Hauptbereichs mit neuen Tabellen erneut (QA-TH0.2.0-002) |

Abschnitte (US-E03-002): Beim ersten Aufruf eines Kurses durch eine Lernende ohne gespeicherte Präferenz setzt das Theme die Kern-Präferenz `coursesectionspreferences_<Kurs-ID>` (Eintrag `contentcollapsed`, `\core_courseformat\base::set_sections_preference()`, in 5.1, 5.2 und 5.3 vorhanden): offen bleibt der aktuelle Abschnitt (Markierung bzw. aktuelle Woche), sonst der erste mit offener Aktivität, sonst der erste. Eine vorhandene Präferenz wird nie überschrieben, Bearbeitende und der Bearbeitungsmodus bleiben unberührt. Die Präferenz gehört dem Kern; das Theme speichert nichts Eigenes. Kein Template-Override, weil `section.mustache` in 5.3 abweicht und der reaktive Kurseditor es rendert.

Feature-Flags: `theme_ltq` nutzt kein Flag von `local_ltqconsole`. Die Overrides sind immer aktiv, Rückfall ist das Verhalten von Boost. Der Kurs-Header folgt dem Feature `block_ltqnext`, das der Block selbst prüft.

Primäre Aktionen (US-E04-002 AK3): `classes/local/primary_actions.php` listet die Selektoren (eigene Markierung `ltq-primary-action`, Anmelden `#loginbtn`, Abgeben in `mod_assign`, „Nächste Seite“ und „Abgabe beenden“ in `mod_quiz`); `scss/ltq/_responsive.scss` gibt genau diesen Selektoren 44 x 44 px (`--ltq-size-target-touch`), der Test prüft die Übereinstimmung.

Vertragstests (`tests/template_contract_test.php`): Das Kern-Template muss auf dem laufenden Zweig existieren und genau einem der festgehaltenen Sätze aus Kontextvariablen, Partials, Eltern-Templates und Blöcken entsprechen (`tests/fixtures/template_contracts.json`, Zweige 501, 502, 503). Jede Variable des Overrides muss vom Kern-Template eines Zweigs kommen oder als Ergänzung des Themes dokumentiert sein; Ergänzungen sind Methoden des Renderers, Variablen des Layout-Kontexts, Schlüssel desselben Kern-Kontexts, die das Kern-Template selbst nicht nutzt (etwa `completiondetails` aus `core_course\output\activity_completion`), und der Kontext `ltq` der Aktivitätsnavigation. Beobachtet werden auch die Partials `core/login_layout` und `core/login_panel` von Boost (ab 5.2), die der Login-Override ersetzt, sowie die Kern-Templates um die neuen Overrides: `core_course/completion_manual`, `core_courseformat/local/content/availability` (5.1 anders als 5.2 und 5.3), `core_courseformat/local/content/cm/restricted` (ab 5.2, bindet den Availability-Override mit Blöcken ein), `core_course/coursecards` und `block_myoverview/progress-bar` (vom Override `view-cards` als Kopie ersetzt). Overrides von Kern-Templates, die erst ab einem späteren Zweig existieren (`BRANCH_OVERRIDES`, derzeit `core_courseformat/local/linearnavigation/footer_content` ab 5.3), dürfen auf älteren Zweigen fehlen. `tests/local/override_context_test.php` prüft, dass die Exporter des Kerns die Zusatzschlüssel der Overrides (`completiondetails` mit Status und Beschreibung, `accessibledescription`, `isfullinfo`, `progress`) auf dem laufenden Zweig liefern. Alle beobachteten Templates müssen zum selben festgehaltenen Zweig passen; der Zweig wird aus den Templates selbst bestimmt, nicht aus Versionsnummern (ADR-0012). Ändert der Kern ein Template, schlägt der Test an. Nach der Prüfung des Overrides wird der neue Stand festgehalten:

```text
php public/theme/ltq/cli/record_template_contracts.php --label=503 --root=<public-Verzeichnis des Zweigs> --fixture=<tests/fixtures/template_contracts.json>
```

React-Navigation ab 5.3 (OP-5.FP01): Primär- und Sekundärnavigation rendert der Kern ab 5.3 mit React (`core/nav/PrimaryNav`). Sie werden nicht per Override geändert, sondern folgen dem Theme nur über die Tokens und die MDS-Brücke. Der Navbar-Override bindet die Kern-Partials unverändert ein.

## Schriften

Inter Variable (latin 47 KB, latin-ext 83 KB nur bei Bedarf über `unicode-range`) und Atkinson Hyperlegible 400 und 700, alle SIL OFL 1.1, lokal unter `fonts/` mit Lizenztexten und `thirdpartylibs.xml`. Es gibt keine externen Schrift-Hosts. Eingebunden werden sie über `[[font:theme|datei]]`, also über `theme/font.php`.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite theme_ltq_testsuite` (Farbfunktionen, Markenfarbe und Korrektur, Token-Generierung vollständig und deterministisch, SCSS-Validierung mit Rückfall, Farbmodus-Präferenz und Cookie, Kompatibilitätsschicht, Hooks, Renderer, Einstellungen, Privacy Provider, SVG-Bereinigung, Vertragstests, Kontrast der Status-Token-Paare aus `_tokens.scss` und Bindung der Kern-Selektoren in `tests/local/status_contrast_test.php`, Kaskade der Bindungen gegen das kompilierte CSS von Boost und den Plugin-Stylesheets des laufenden Zweigs in `tests/local/status_cascade_test.php`).
- Behat ohne JavaScript: Theme-Auswahl, Einstellungen über die Admin-Suche, Markenfarbe abgelehnt und korrigiert, Fehlermeldung mit `role="alert"` und `aria-describedby`, ungültiges SCSS und SCSS mit Farb-Tokens nicht gespeichert, Farbmodus über Benutzermenü und Einstellungen, Umschalter ohne Anmeldung, Umschalter ausgeblendet.
- Behat ohne JavaScript `course_page.feature` (0.2.0): Abschlussbedingungen als Text, Lehrende mit Kern-Dropdown, gesperrte Aktivität mit Kennzeichnung im eigenen Bereich (`data-region="ltq-locked"`) und Datum in zwei Zeitzonen, keine Links „Previous“ und „Next“ in der Fußleiste der linearen Navigation, Aktivitätsnavigation mit gesperrter nächster Aktivität, Erstzustand der Abschnitte für Lernende und Lehrende, Sprunglink, Kurs-Header mit „Kurs starten“, ohne Abschluss und für Lehrende (Szenarien mit Kurs-Header werden ohne `block_ltqnext` übersprungen).
- PHPUnit (0.2.0): `tests/local/course_header_test.php` (mit und ohne `block_ltqnext`, Feature aus, Lehrende, Admin, Gast, Kurs ohne Abschluss, nur mitgezählte Aktivitäten in `cmids`), `tests/local/override_context_test.php` (Zusatzschlüssel der Overrides aus den Exportern des Kerns), `tests/local/course_styles_test.php` (Schalter behalten ihre Form), Renderer mit `block_ltqnext` (`course_header()` mit Kern-Ausgabe zuerst, Modul angefordert, Lehrende und Feature aus wie Boost) und Fußleiste der linearen Navigation ab 5.3, `tests/local/course_sections_test.php` (Erstaufruf, aktueller Abschnitt, vorhandene Präferenz, Lehrende, Admin), `tests/local/primary_actions_test.php`, Renderer (Aktivitätsnavigation normal, gesperrt, Ende, leer; Kursbild-Farbe und Kontrast Titel zu Karte hell und dunkel; Module einmal je Seite), Vertrag (Upstream-Vermerk, Lizenz vor Beispielkontext, Pfade je Komponente).
- Behat mit JavaScript (`@javascript`, nur in der CI): `course_page_accessibility.feature` (0.2.0) mit axe auf Kursseite, Aktivitätsseite und „Meine Kurse“ als Lernende in Hell und Dunkel und bei 320 px, Fortschritt im Kurs-Header nach manuellem Abschluss ohne Neuladen, Sprunglink per Tastatur auf die h1, Abschnitt umschalten und nach Abmelden und neuer Anmeldung erhalten, Zielgrößen der Aktivitätsnavigation mindestens 44 x 44 px bei 320 und 360 px (eigener Schritt), Kurskarten mit Fortschritt, Filter und Suche des Kerns mit 13 Kursen, beschrifteter Tabellenbereich auf der Teilnehmerseite nach dem Sortieren der dynamischen Tabelle bei 320 px, Mobilmenü mit Escape; Umschalter per Tastatur, gleicher Zustand in Kopfleiste und Profil, Login-Seite ohne Anmeldung mit Übernahme nach dem Login, Wahl im Benutzermenü bei ausgeblendetem Umschalter bleibt nach dem Abmelden, axe auf Dashboard, Kursseite und Login in Hell und Dunkel sowie auf der Einstellungsseite mit Fehlermeldung; Abschlussbedingungen, manueller Abschlussknopf im Hover und Abgabestatus einer Lernenden mit erledigtem Abschluss und eingereichter Aufgabe in Hell und Dunkel (`status_colours.feature`).

## Budgets (Stand 0.2.0, Moodle 5.3)

Messmethode: CSS als Differenz der mit gzip -9 gepackten, vom Theme kompilierten Stylesheets von `theme_ltq` und Boost (`theme_config::get_css_content_from_scss()`, nicht minimiert, Kompilierzeit beider etwa 3,4 s); JavaScript als gzip -9 der Dateien in `amd/build` und `js/`.

| Asset | gemessen | Budget |
|---|---|---|
| Theme-CSS zusätzlich zu Boost | 13,8 KB gzip (0.1.0: 7,2 KB) | 60 KB |
| Markenschicht | 0,5 KB gzip | 4 KB |
| Theme-JavaScript initial (Startskript, Umschalter, Navigation, Tabellenbereiche) | 5,9 KB gzip (0.1.0: 2,2 KB) | 40 KB |
| Modul `course_header` (nur Kursseite mit Kurs-Header) | 1,2 KB gzip | in den 40 KB |
| Startskript `colourmode-boot.js` | 0,9 KB gzip | 1 KB |
| Webfonts | 1 Familie, 1 variable Datei (47 KB) im Normalfall | 2 Familien, 4 Schnitte |

## Bekannte Einschränkungen

- Kurs-Header (US-E03-001): nur mit `block_ltqnext`. Nach „Als erledigt markieren“ aktualisiert das Modul `course_header` Zahl, Text und Balken aus dem Kern-Ereignis `manualCompletionToggled`, aber nur für Aktivitäten, die `block_ltqnext` für den Fortschritt zählt (`data-cmids`, Regeln von `finder::counts_for_progress()`); der Text ist eine höfliche Live-Region und wird angesagt. „Weiter lernen“ ist 48 px hoch (Screen 03). Automatische Abschlüsse auf anderen Seiten erscheinen mit dem nächsten Seitenaufruf. Das Ziel von „Weiter lernen“ ändert sich erst nach dem Neuladen.
- US-E03-007 AK1: Den Wortlaut „Verfügbar, sobald du X abgeschlossen hast“ liefert das Theme nicht; die Voraussetzungen sind Kern-Strings von `core_availability` („Not available unless: The activity X is marked complete“ bzw. deutsch nach Sprachpaket). Anpassung nur über Sprachanpassung oder Preset (AK-Abweichung niedrig).
- Abschnitte: Der Erstzustand gilt für Kursformate mit reaktiven Komponenten (Themen, Wochen); einzelne Abschnittsseiten und Formate ohne `supports_components()` bleiben beim Kern.
- Aktivitätsnavigation: erscheint anders als in Boost auch neben dem Kursindex; die Auswahl „Zu Aktivität springen“ bleibt das Kern-Formular. Ab 5.3 mit aktivierter linearer Navigation des Kerns zeigt die klebende Fußleiste des Kerns dann nur Abschlussknopf und „Back to course“, damit es genau eine Navigation mit Namen gibt. Unter 576 px hält die Navigation Abstand zum festen Kursindex-Umschalter und zur Fußleiste; ihre Ziele scrollen beim Fokus frei (`scroll-margin`).
- Schalter (`form-switch`, etwa Abo-Schalter im Forum und Benachrichtigungseinstellungen) behalten ihre Form: 48 x 24 px statt der quadratischen 24 px der Kontrollkästchen (QA-TH0.2.0-001).
- Breite Tabellen ohne Überschrift im Tabellenkopf heißen nach der nächsten Überschrift vor der Tabelle (h2 bis h4), sonst nach der Hauptüberschrift; gleiche Namen erhalten eine laufende Nummer.
- Außerhalb der Referenzseiten, in Boost gleich: Teilnehmende (`/user/index.php`) mit Initialen-Links unter 24 px (axe `target-size`) und 12 bis 18 px waagerechtem Scrollen bei 320 px, Benachrichtigungseinstellungen mit 44 bis 46 px durch den versteckten Hinweis-Tooltip des Kerns; siehe OP-7.V03.
- Bewertungsübersicht (Grader Report): Im Kern scrollt die ganze Seite waagerecht mit klebender Kopfzeile. Im Theme scrollt nur der Container `.gradeparent` (beschriftet, per Tastatur erreichbar); die erste Spalte bleibt darin klebend, die Kopfzeile klebt nicht mehr an der Seite.
- Der erste Tab auf einer Seite führt zum Sprunglink, auch wo Kern-Skripte den Startpunkt des Tastaturfokus beim Laden verschieben (Aktivitätsseiten mit Kursindex, in Boost gleich). Ausnahmen wie in Boost: Ein Klick oder Tippen in die Seite oder ein Fragment in der Adresse (`#anker`) setzt den Startpunkt des Browsers, dann folgt Tab der normalen Reihenfolge ab dort (QA-TH0.2.0-009).
- Das Mobilmenü wird nicht per Template überschrieben: Zielgröße 44 px kommt aus `_responsive.scss`, Escape und Fokusrückgabe aus `theme_ltq/navigation` über die Drawer-API von Boost (`getDrawerInstanceForNode()`, `closeDrawer()`, in 5.1 bis 5.3 vorhanden).
- LCP unter 2,5 s bei 4G (US-E04-001 AK3) ist lokal nicht messbar und folgt mit der A11y- und Performance-CI.
- Kernbefunde, die das Theme nicht beheben kann (Boost gleich, OP-7.T14): Nachrichten-Seite mit `aria-hidden` auf der sichtbaren App (axe `aria-hidden-focus`), Autocomplete des Kerns in der Bewertungsansicht der Aufgabe (`aria-allowed-role`, minor).
- Auf Referenzseiten zusätzlich gebunden bzw. angepasst: Kopf von Kalender-Terminen und Bewertungsbereich der Aufgabe im Dunkelmodus, Menüleiste von TinyMCE unter 480 px (Umbruch statt nicht erreichbarem Scrollbereich), Zeilen der tertiären Navigation, Hilfesymbole und Kontrollkästchen der Bewertungsansicht mit 24 px.

- Hochkontrast (US-E12-013) ist in den Tokens vorhanden, im Theme aber noch nicht wählbar (R2).
- Die Dunkel-Palette für 5.1 und 5.2 (`_boost-dark.scss`) ist lokal nur auf 5.3 als Site gebaut worden; die Prüfung auf 5.1 und 5.2 läuft in der CI. Für 0.1.3 wurden Boost 5.1 und 5.2 lokal mit den Partials des Themes kompiliert und die Status-, Badge- und Feedbackfarben an einer Prüfseite mit dem Markup der Zweig-Templates mit axe geprüft, auch im Hover und Fokus; das ersetzt keine echte Installation. Der Kaskadentest `status_cascade_test` vergleicht nur mit den Kern-Selektoren, die er ausdrücklich nennt (bzw. dem gleichen Selektor ohne Modus-Präfix); neue Kernregeln mit anderem Selektor fallen erst im axe-Lauf auf.
- `.text-secondary` und `.text-warning` erreichen im hellen Modus wie in Boost nicht 4,5:1 (Kernfarben `$secondary` und `$warning` als Textfarbe); der Kern setzt sie für Text kaum ein, das Theme ändert sie nicht.
- Weitere Overrides aus der Liste T01 bis T22 (u. a. T05 Loginformular, T06, T10 Benutzermenü, T14 Aktivitätskarte) und die eigenen Layouts mit Slots folgen in späteren Inkrementen; zurückgestellte Pakete siehe CHANGES.md 0.2.0.
- Die Staging-Kompilierung hat keine eigene Zeitgrenze von 30 s (US-E12-015 AK3); sie nutzt die Zeitgrenze von Moodle. Ein Konfigurationsprotokoll für gescheiterte Kompilierungen folgt mit US-E14-011.
- Die Logo-Bereinigung entfernt aktive Inhalte, prüft aber keine Größenbudgets.
