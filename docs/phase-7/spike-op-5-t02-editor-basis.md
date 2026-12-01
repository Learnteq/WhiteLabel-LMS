# Spike OP-5.T02: Editor-Basis des Builders (GrapesJS gegen Eigenbau)

Stand: 2026-12-01 · Bezug: [ADR-0015](../adr/0015-builder-architektur.md) Entscheidung 7 und 8, [Phase 5, Theme und Builder](../phase-5/02-theme-und-builder.md) Abschnitte 5 und 11 (OP-5.T02, Annahme A5), [Open Source, Sicherheit und Datenschutz](../phase-5/05-open-source-security-privacy.md) Anforderung N5 und Annahme A-5.P06 · Umfang: kompakt, Teil von Inkrement 3 (`local_ltqbuilder` 0.1.0)
Kennzeichnung: **[F]** Fakt mit Quelle, **[A]** Annahme, **[E]** Empfehlung.

## 1 Ergebnis

ADR-0015 Entscheidung 7 (Eigenbau auf der JavaScript-Infrastruktur des Kerns, GrapesJS nicht als Basis) ist **bestätigt**. Alle vier Prüfpunkte sprechen gegen GrapesJS: Das Canvas braucht Zugriff auf das Dokument des `iframe` und damit dieselbe Herkunft, es setzt Styles per Skript und schreibt ein eigenes `<style>`-Element, das Datenmodell ist HTML und CSS statt schema-validierter Blöcke, und die Tastaturbedienung deckt weder Einfügen noch Verschieben ab. Die Bausteine für den Eigenbau sind in allen Zweigen 5.1 bis 5.3 vorhanden. Die Vorschau im `iframe` mit `sandbox="allow-scripts"` ohne `allow-same-origin` und Vorschau-Token funktioniert (A-5.P06 bestätigt), mit zwei Auflagen für Inkrement 4 (Abschnitt 5).

ADR-0015 wechselt deshalb auf den Status „angenommen“. Neue offene Punkte: OP-7.B01 (Schriften und ES-Module in der Vorschau) und OP-7.B04 (Router und SCSS-Staging, nicht Teil dieses kompakten Spikes).

## 2 GrapesJS: Fakten aus dem npm-Paket

Quelle: npm-Registry, Paket `grapesjs`, Version 0.23.9 (aktuelle Version am 2026-12-01), Abfrage `npm view grapesjs license version dist.unpackedSize` und Auswertung des Paketinhalts (`dist/grapes.mjs`, `dist/grapes.min.js`, `package.json`).

| Prüfpunkt | Befund | Bewertung |
|---|---|---|
| Lizenz | `BSD-3-Clause` [F] | GPL-verträglich, kein Hindernis |
| Paketgröße | entpackt 12.462.502 Byte; `dist/grapes.min.js` 1.152.498 Byte, gzip 294.673 Byte; CSS gzip 12.517 Byte [F] | Allein der Kern überschreitet das Editor-Budget von 80 KB initial und 160 KB gesamt (Phase 5, Abschnitt 8) um mehr als das Dreifache |
| Abhängigkeiten | `backbone` 1.4.1, `underscore` 1.13.8, `codemirror` 5.63.0, `codemirror-formatting` 1.0.0 (`package.json`) [F] | zweite Laufzeitwelt neben AMD und dem reaktiven Modul des Kerns |
| Canvas und `iframe` | Das Canvas greift an 12 Stellen auf `contentDocument` zu; das Wort `sandbox` kommt im Paket nicht vor (`dist/grapes.mjs`) [F] | Das Canvas braucht dieselbe Herkunft wie der Editor. Ein `iframe` ohne `allow-same-origin` (N5) ist damit nicht möglich |
| Inline-Styles | Das Canvas schreibt beim Laden ein `<style>`-Element mit `protectedCss` (Standard `* { box-sizing: border-box; } body {margin: 0;}`) und `canvasCss` in den Rumpf des Canvas (`dist/grapes.mjs`, Modul Canvas-Frame); 178 Zuweisungen über `.style.` für Werkzeugleiste, Abstände und Größenänderung [F] | braucht `style-src 'unsafe-inline'` im Canvas; widerspricht ADR-0015 Entscheidung 8 und ADR-0022 |
| Styles der Komponenten | Standard `avoidInlineStyle: true`: Komponentenstile landen als Regeln mit ID-Selektoren (`#id { … }`) statt als `style`-Attribut [F] | vermeidet Attribute, nicht aber freie CSS-Werte; Token-Pflicht (US-E13-002 AK3, US-E18-007) wäre Eigenbau |
| Externe Hosts | Standard `cssIcons: 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css'` [F] | externer Host, muss abgeschaltet werden (R-DS-02) |
| Datenmodell | Komponenten-Baum mit `toHTML()`, Ausgabe über `getHtml()`, `getCss()`, `getProjectData()` [F] | HTML- und CSS-orientiert; schema-validierte Blöcke, Migration je Blockversion und Mustache-Rendering (ADR-0015 Entscheidungen 2 und 3) müssten daneben gebaut werden |
| Tastatur | Standard-Tastenkürzel (Modul `keymaps/config`): Rückgängig, Wiederholen, Kopieren, Einfügen, Auswahl Eltern-, Nachbar- und Kindelement, Löschen [F]; kein Kürzel und keine Menü-Alternative zum Einfügen aus der Bibliothek oder zum Verschieben (Drag and Drop ist der Weg) | US-E13-011 AK1 und AK2 (WCAG 2.5.7) wären Eigenbau |
| Screenreader | `aria-`-Attribute nur im gebündelten CodeMirror (6 Vorkommen), `role=` 0 Vorkommen [F] | Annahme A5 bestätigt: kein Screenreader-Konzept für Bibliothek, Canvas und Eigenschaften |

Bewertung: Die Annahme A5 aus Phase 5 ist bestätigt. Was GrapesJS liefert (Canvas, Drag and Drop, Stil-Manager), widerspricht den Pflichtzielen CSP, Token-only und Tastatur. Was die Pflichtziele verlangen (Schema, Prüfregeln, Mustache, Revisionen), liefert GrapesJS nicht.

## 3 Bausteine des Kerns für den Eigenbau

Quelle: Git-Klon von github.com/moodle/moodle, Stand der Zweige am 2026-11-12 (MOODLE_501_STABLE `939b25ee6be`, MOODLE_502_STABLE `5ce15767f3a`, MOODLE_503_STABLE `cfe123f26fc`). Zeilenzahlen je Zweig in der Reihenfolge 5.1, 5.2, 5.3 [F].

| Baustein | Pfad | 5.1 | 5.2 | 5.3 | Verwendung im Editor |
|---|---|---|---|---|---|
| Reaktive Bibliothek | `public/lib/amd/src/reactive.js`, `public/lib/amd/src/local/reactive/reactive.js` | 37, 406 | 37, 406 | 37, 406 | Zustand des Dokuments, Ansichten für Struktur, Eigenschaften, Prüfliste |
| Sortierbare Listen | `public/lib/amd/src/sortable_list.js` | 799 | 799 | 799 | Strukturbaum; enthält die Tastatur-Alternative mit Zielauswahl (`keyboardDragClass`, Enter auf dem Griff öffnet die Liste der Zielpositionen) |
| Modale Formulare | `public/lib/form/amd/src/modalform.js` | 438 | 428 | 428 | Eigenschaftsformulare mit Server-Validierung |
| TinyMCE | `public/lib/editor/tiny/amd/src/editor.js` (`setupForElementId`, `setupForTarget`) | 695 | 694 | 738 | Rich-Text der Textblöcke, Bereinigung bleibt serverseitig |
| Fokusfalle | `public/lib/amd/src/local/aria/focuslock.js` | 378 | 378 | 378 | Dialoge Veröffentlichen und Revisionen |
| Hooks API | `public/lib/classes/hook/manager.php` | 790 | 770 | 770 | Blockregister über `local_ltqbuilder\hook\block_registration` |
| Kern-Router | `public/lib/classes/router/route_loader_interface.php` | 52 | 52 | 55 | Landingpages `/p/{slug}`, nicht Teil dieses Spikes (OP-7.B04) |

Ergebnis: Der Editor ist auf allen drei Zweigen ohne gebündelte Fremdbibliothek baubar. Die Webservices dafür liefert Inkrement 3 bereits (`local_ltqbuilder_get_block_types`, `get_page`, `acquire_lock`, `release_lock`, `save_draft`, `check_page`, `publish_page`, `restore_revision`, `get_preview_url`).

## 4 Vorschau im sandboxed `iframe` mit Vorschau-Token

Aufbau (in `local_ltqbuilder` 0.1.0 umgesetzt): `preview.php?token=…` läuft ohne Sitzung (`NO_MOODLE_COOKIES`), prüft ein HMAC-SHA256-Token (enthält Seite, Revision und Person, gültig 10 Minuten, kein Speicher; bei jedem Aufruf wird die Person erneut geprüft: nicht gelöscht, nicht gesperrt, `local/ltqbuilder:edit` im Kontext der Seite; Mediendateien nur, wenn die Revision des Tokens auf sie verweist, nachgezogen mit QA-B0.1.0-018), rendert die Revision mit demselben Renderer wie die Live-Seite im Layout `embedded` und sendet `Content-Security-Policy: frame-ancestors 'self'`, `X-Robots-Tag: noindex` und `Referrer-Policy: no-referrer`. Die Übersichtsseite der Seite bettet die Vorschau mit `sandbox="allow-scripts"` ohne `allow-same-origin` ein.

Versuch: Chromium über Playwright gegen die Entwicklungs-Site (Moodle 5.3.1, `theme_ltq` 0.1.1), angemeldete Person im selben Browser, Host-Seite auf derselben Herkunft, `iframe` wie oben. Ergebnisse [F]:

| Prüfung | Ergebnis |
|---|---|
| Vorschau lädt und rendert | ja, Überschrift des Kopfbereichs sichtbar |
| Herkunft des Vorschau-Dokuments | `null` (opak) |
| Zugriff auf Cookies, `localStorage`, Dokument der Elternseite | jeweils `SecurityError` |
| Anfrage aus der Vorschau an `lib/ajax/service.php` | scheitert (keine Herkunft, keine Sitzung) |
| `postMessage` Vorschau an Editor | kommt an mit `event.origin === "null"`; Prüfung über `event.source === iframe.contentWindow` und Token |
| `postMessage` Editor an Vorschau | Ziel-Herkunft muss `"*"` sein; die Vorschau prüft `event.source === window.parent`, die Herkunft der Website und das Token |
| abgelaufenes, verändertes oder fehlendes Token | keine Inhalte (Fehlerseite, HTTP 404) |
| Einbettung durch fremde Herkunft | durch `frame-ancestors 'self'` und `X-Frame-Options: sameorigin` (Kern) ausgeschlossen |
| Klassische Skripte (AMD über RequireJS) | laden (kein CORS-Modus) |
| ES-Module des Kerns ab 5.3 (`r.php/core/esm/…`, unter anderem React, Bootstrap und das Design System) | alle Ladeversuche durch CORS blockiert, weil Modul-Skripte im CORS-Modus laden und die Antwort kein `Access-Control-Allow-Origin` für `null` trägt |
| AMD-Module des Kerns, die ab 5.3 ES-Module nachladen (zum Beispiel `core/config`) | bleiben hängen; das Vorschaumodul `local_ltqbuilder/preview_frame` ist deshalb abhängigkeitsfrei |
| Webfonts des Themes (`theme/font.php`) | durch CORS blockiert, die Vorschau nutzt Ersatzschriften |
| Bilder aus den Medien der Seite | laden (Bildanfragen ohne CORS-Modus) über `pluginfile.php` mit dem Token im Parameter `ltqtoken`; der Parametername `preview` ist im Kern für Vorschaubilder belegt und führte zum Fehler „Invalid preview mode requested“ |
| Dynamische Blöcke (Kurskarten) | rendern ohne Sitzung wie für Gäste; „Ansicht als Rolle“ (US-E13-010 AK3) braucht eine Rolle im Token, nicht die Sitzung |

Bewertung: A-5.P06 ist bestätigt. Die Sandbox schützt wie geplant (kein Cookie, kein Speicher, kein DOM-Zugriff, keine Webservices). Die Herkunftsprüfung in ADR-0015 Entscheidung 8 muss präzisiert werden: Der Editor prüft Quelle und Token, weil die Herkunft der Vorschau `null` ist.

## 5 Empfehlung und Auflagen für Inkrement 4

1. **[E] Eigenbau bestätigen** (ADR-0015 Entscheidung 7), GrapesJS nicht verwenden. Kein Wechsel der Lizenz- oder Abhängigkeitslage nötig.
2. **[E] Vorschau-Skripte ohne Kernmodule:** Skripte in der Vorschau dürfen keine Kernmodule laden, die ab 5.3 ES-Module nachladen. Das Vorschaumodul bleibt abhängigkeitsfrei (umgesetzt).
3. **[E] Schriften in der Vorschau (OP-7.B01):** Für AK2 von US-E13-010 (Abweichung höchstens 0,5 %) müssen die Schriften in der Vorschau laden. Optionen: (a) eigene Vorschau-Herkunft (Subdomain) mit CORS-Kopfzeilen im Ingress, (b) Schriften der Vorschau über einen Endpunkt des Plugins mit `Access-Control-Allow-Origin: null` (Schriften sind öffentlich), (c) Ersatzschrift mit Hinweis. Empfehlung: (b) für Selbsthosting und SaaS gleich, Entscheidung im Editor-Entwurf.
4. **[E] Herkunftsprüfung präzisieren:** ADR-0015 Entscheidung 8 und N5 so lesen, dass der Editor Nachrichten nur von `iframe.contentWindow` mit gültigem Token annimmt (Herkunft `null`) und die Vorschau nur Nachrichten der Elternseite mit Herkunft der Website und Token (umgesetzt in `local_ltqbuilder/preview_host` und `local_ltqbuilder/preview_frame`).
5. **[E] Drag and Drop in die Vorschau** (Designfrage 2 aus Screen 07): Ablageposition per `postMessage` aus der Vorschau melden, Datenübergabe nie über `dataTransfer` zwischen Herkünften. Grundlage ist die Tastatur- und Menüvariante aus `core/sortable_list`.
6. **Nicht geprüft** (OP-7.B04): Routen für `/p/{slug}` über den Kern-Router (Annahme A1) und SCSS-Staging (A2) waren im ADR-Spike vorgesehen, gehören aber nicht zu diesem kompakten Spike. Landingpages sind erst ab R1.5 nötig (US-E13-003).

## 6 Aufwand

Kompakter Spike innerhalb von Inkrement 3, deutlich unter 10 Prozent des Inkrements: Paketanalyse, Kernvergleich über drei Zweige, ein Browserversuch. Das Vorschau-Token und die beiden Vorschaumodule sind Teil des Lieferumfangs von Inkrement 3, nicht Wegwerfcode.
