# QA-Bericht [PRODUKTNAME] Phase 6: Design-System und High-Fidelity-Screens

- Stand: Design-Prototypen Phase 6 · Art: Prototyp-Prüfung (kein Release) · Datum: 2026-11-30
- Umfang: `design/screens/` mit 15 Screens (13 Basis-Screens inklusive Komponentengalerie, 2 KI-Varianten `k05`, `k08`), `design/css/*.css`, `design/js/*.mjs`, `design/tokens/`, `design/assets/`
- Testumgebung: Chromium 153.0.8010.12 headless über Playwright 1.63.0, Node.js 22, axe-core 4.14.1; Seiten direkt über `file://`, ohne Webserver
- Werkzeuge: `design/tools/qa.mjs` (Barrierefreiheit, Reflow, Tastatur, Konsole, Netzwerk, CSP, Icons), `design/tools/build-tokens.mjs` (Kontrast), `design/tools/budget.mjs` (Budgets)
- Ergebnisdatei: `design/screenshots/qa-ergebnis.json`, Screenshots `design/screenshots/<screen>-<modus>-<viewport>.png`
- Verantwortlich: QA-Engineer und Accessibility-Experte; Abnahme durch Produktleitung und UX-Lead

## 1 Zusammenfassung

Abnahme der Prototypen: **ja**, mit den Grenzen aus Abschnitt 7 · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 · Beobachtungen ohne Befundstatus: 3 (Abschnitt 6)

Nach drei Runden sind alle automatisierten Prüfungen grün: 0 axe-Verstöße, 0 Reflow-Verstöße bei 320 px, 0 Fokusbefunde, 0 Konsolenfehler, 0 Anfragen außerhalb von `file://`, keine Inline-Skripte und keine `style`-Attribute, Kontrast-Build grün, alle Budgets eingehalten, KI nur in den k-Screens.

Der wichtigste Befund der Runde 1 war grundsätzlich: Über `file://` lief in keinem Screen JavaScript, weil der Browser ES-Module und vorab geladene Schriften aus `file://` blockiert. Farbmodus, Menüs, Dialoge und Zustände fehlten damit vollständig. Die Ursache wurde in den Moduldateien und Screens behoben, nicht im Prüfwerkzeug.

## 2 Ergebnisse je Testart

Matrix je Screen: Farbmodus Hell, Dunkel, Hochkontrast; Viewport 1280 x 800 und 360 x 800 (die beiden Mobile-Screens nur 360 x 800); zusätzlich RTL für 02 und 03. Das ergibt 96 Läufe.

| Testart | Umfang | Ergebnis | Kennzahlen Runde 3 | Protokoll |
|---|---|---|---|---|
| Barrierefreiheit automatisch | axe-core mit Tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa`, `wcag22aa` in allen 96 Läufen | grün | 0 Verstöße | `qa-ergebnis.json`, `findings.axe` |
| Reflow | horizontales Scrollen bei 320 px Breite (WCAG 1.4.10) in allen Läufen mit 360-px-Viewport | grün | 0 Verstöße in 48 Läufen | `findings.reflow` |
| Tastatur | Tab durch die ganze Seite inklusive iframe der Builder-Vorschau: Fokusindikator (outline oder box-shadow) am Element, an seinem Pseudo-Element, am zugehörigen Label oder als Fokusänderung an einem Vorfahren; Element sichtbar; nicht vollständig von fixierten oder klebenden Ebenen verdeckt (WCAG 2.4.7, 2.4.11) | grün | 0 Fokusbefunde bei rund 5.300 Tab-Stopps | `findings.focus`, `runs[].tabStops` |
| Kontrast | `build-tokens.mjs`: 276 Paare (92 je Modus), Hell und Dunkel 4,5:1 bzw. 3:1, Hochkontrast 7:1; beide Mandanten | grün | kleinster Abstand Hell 4,92:1, Dunkel 4,83:1, Hochkontrast 8,12:1 (Schwelle 7:1) | `docs/phase-6/data/kontrastmatrix.md` |
| Budgets | `budget.mjs`: Einzeldateien `css/*.css` und `js/*.mjs` roh und gzip, Seitensummen je Screen, Vergleich mit Phase 5, Abschnitt 8 | grün | Theme-CSS 19,8 KB gzip (≤ 60 KB), Theme-JavaScript 6,4 KB gzip (≤ 40 KB), Startskript 0,5 KB (≤ 1 KB), Mandanten-Layer je 1,1 KB (≤ 4 KB) | Abschnitt 4, `docs/phase-6/01-design-system.md` (Marker budgets) |
| CSP-Regeln | statisch: kein `script` ohne `src`, keine `on*`-Attribute, keine `javascript:`-Adressen, keine `style`-Attribute oder `style`-Elemente, strenge CSP als `meta`; zur Laufzeit: CSP-Verletzungen als Konsolenfehler | grün | 0 statische Befunde, 0 Verletzungen | `findings.csp`, `findings.console` |
| Konsole und Netzwerk | Konsolenfehler, Skriptfehler, Anfragen außerhalb von `file://` | grün | 0 und 0 | `findings.console`, `findings.network` |
| Icons | jeder `<use href="#i-...">` zeigt auf ein Symbol im eingebetteten Sprite | grün | 0 | `findings.icons` |
| KI-Trennung | Suche nach KI-, AI- und Sparkle-Begriffen in Basis-Screens, CSS, JS und Tokens | grün | 0 Treffer nach Runde 2 | Abschnitt 5 |

## 3 Prüfregeln dieser Phase

| Regel | Prüfung | Ergebnis |
|---|---|---|
| Keine externen Ressourcen, keine CDNs | Netzwerkprotokoll je Lauf | eingehalten |
| Keine Inline-Skripte, JavaScript nur als Moduldatei | statische Prüfung und CSP als `meta` | eingehalten |
| Schriften und Icons frei lizenziert und lokal | `assets/fonts` (OFL-1.1), `assets/icons` (CC BY 4.0) mit Lizenzdateien | eingehalten |
| Nur referenzierte Icons ausgeliefert | `assets/icons` enthält 108 SVG (79 solid, 29 regular), Sprite, Favicon, Lizenz; vorher 1.565 SVG | eingehalten |
| Keine Gedankenstriche | statische Prüfung aller eigenen Dateien | eingehalten |
| Farbmodus wird wie im Produkt gesetzt | `data-theme` nach dem Laden entspricht dem gespeicherten Modus | eingehalten |

## 4 Budgets im Detail

| Asset | gemessen gzip | Budget Phase 5 | Ergebnis |
|---|---|---|---|
| Theme-CSS: `tokens.css`, `base.css`, `components.css` | 19,8 KB | ≤ 60 KB | eingehalten |
| Mandanten-Layer `brand-corvana.css`, `brand-lindenau.css` | je 1,1 KB | ≤ 4 KB | eingehalten |
| Theme-JavaScript initial: `theme-init`, `theme-toggle`, `ui` | 6,4 KB | ≤ 40 KB | eingehalten |
| Farbmodus-Startskript `theme-init.mjs` | 0,5 KB | ≤ 1 KB | eingehalten |
| Seitensumme CSS, größter Screen (`k05`, alle Stylesheets) | 39,4 KB | ≤ 60 KB (Vergleichswert) | eingehalten |
| Seitensumme JavaScript, größter Screen (`k05`, alle Skripte) | 39,6 KB | ≤ 40 KB (Vergleichswert) | eingehalten, knapp |

Einzeldateien (1 KB = 1.024 Byte):

| Datei | roh | gzip |
|---|---|---|
| `css/tokens.css` | 44,0 KB | 5,6 KB |
| `css/base.css` | 13,1 KB | 3,4 KB |
| `css/components.css` | 71,3 KB | 10,8 KB |
| `css/brand-corvana.css` | 4,7 KB | 1,1 KB |
| `css/brand-lindenau.css` | 4,8 KB | 1,1 KB |
| `css/screens-lernen.css` | 53,5 KB | 8,8 KB |
| `css/screens-lehren.css` | 65,6 KB | 10,2 KB |
| `css/screens-verwalten.css` | 53,0 KB | 8,4 KB |
| `css/docs.css` (nur Galerie) | 10,5 KB | 2,4 KB |
| `js/theme-init.mjs` | 0,8 KB | 0,5 KB |
| `js/theme-toggle.mjs` | 4,2 KB | 1,7 KB |
| `js/ui.mjs` | 15,1 KB | 4,3 KB |
| `js/screens-lernen.mjs` | 15,7 KB | 4,5 KB |
| `js/screens-lehren.mjs` | 63,8 KB | 16,5 KB |
| `js/screens-verwalten.mjs` | 60,4 KB | 16,7 KB |
| `js/gallery.mjs` (nur Galerie) | 5,9 KB | 2,1 KB |

Die Seitenskripte `screens-*.mjs` und `screens-*.css` sind Prototyp-Logik und Seitenlayout. Im Produkt übernehmen Kern-Webservices, der reaktive Kurseditor und `local_ltqbuilder` diese Aufgaben; ihre Budgets gelten dort (Builder-Editor ≤ 80 KB initial). Die Seitensummen dienen nur als Vergleichswert.

## 5 KI-Trennung

Suche (ohne Groß- und Kleinschreibung) nach `KI`, `AI`, `Sparkle`, `magic`, `wand-magic`, `künstlich`, `Intelligenz`, `LLM`, `GPT`, `Copilot`, `Chatbot`, `generier`, `Prompt`, `Sprachmodell`, `Provider`, `robot` in Basis-Screens (`00` bis `10`), `css/*.css`, `js/*.mjs` und `tokens/`.

| Treffer | Bewertung | Maßnahme |
|---|---|---|
| Variable `ai` in `js/screens-verwalten.mjs` (Index der Akzentstufe in der Markenvorschau) | kein KI-Bezug, aber Treffer der Suchregel | umbenannt in `accentStep` (QA-P6-009) |
| „Lernpfad-Assistent“, „Single-Sign-on-Assistent“ in `08-steuerkonsole.html` | deterministische Assistenten (Voraussetzungen in einem Schritt, SSO-Einrichtung), kein KI-Bezug | keine |
| `WAI-ARIA` in Kommentaren | Norm, kein KI-Bezug | keine |
| Klassen `ltq-draft`, `ltq-provenance`, `ltq-quota` in `css/screens-verwalten.css` | nur in `k05` genutzt, neutral benannt und kommentiert („neutral für jede Erweiterung“, ADR-0016) | keine |

Keine Sparkle-Icons im Sprite oder in `tools/lib/icons.mjs`. KI-Inhalte stehen ausschließlich in `k05-kurseditor-ki.html` und `k08-steuerkonsole-ki.html`.

## 6 Befunde

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Ursache | Status | behoben in Runde | Datei |
|---|---|---|---|---|---|---|---|---|
| QA-P6-001 | Konsole, CSP-Regeln | hoch | alle Screens, US-E12-003, US-E19-002 | Über `file://` blockiert der Browser alle ES-Module (`type="module"`): kein Farbmodus, keine Menüs, Dialoge, Toasts, Zustände; 414 Skriptfehler und 1.002 Ladefehler in Runde 1 | Module verlangen CORS, das `file://` nicht bietet | behoben: Moduldateien in sich geschlossen (IIFE, Austausch über Namensraum `ltq`), Laden als klassische Skripte mit `defer` in fester Reihenfolge | 2 | `design/js/*.mjs`, `design/screens/*.html` |
| QA-P6-002 | Konsole, Farbmodus | hoch | US-E12-003 AK1 | Farbmodus wurde in 96 von 96 Läufen nicht gesetzt; Startmodul lief `async` und damit ohne Garantie vor dem ersten Rendern, abweichend von Phase 5 (synchrones externes Startskript) | `type="module" async` | behoben: `theme-init.mjs` als synchrones externes Skript vor den Stylesheets | 2 | `design/js/theme-init.mjs`, `design/screens/*.html` |
| QA-P6-003 | Konsole | mittel | Schriften, US-E12-009 AK4 | `<link rel="preload" ... crossorigin>` für Inter löst über `file://` einen CORS-Fehler aus (102 Fehler) | Vorabladen mit CORS-Modus | behoben: Preload aus den Prototypen entfernt; die Schrift lädt über `@font-face`. Im Theme setzt der Server das Preload über HTTP | 2 | `design/screens/*.html` |
| QA-P6-004 | Konsole, Builder | mittel | ADR-0015 Entscheidung 7 | `postMessage(msg, location.origin)` wirft bei `file://`, weil die Herkunft `"null"` ist; Builder und Vorschau sprachen nicht miteinander | undurchsichtige Herkunft bei `file://` | behoben: Zielherkunft nur bei `"null"` auf `*`, Empfänger prüfen weiter `event.source` und Herkunft | 2 | `design/js/screens-lehren.mjs` |
| QA-P6-005 | CSP-Regeln | mittel | US-E19-002 | Ohne Webserver galt keine CSP; Verstöße gegen „keine Inline-Skripte, keine Inline-Styles“ wären unbemerkt geblieben | CSP nur als HTTP-Kopf des früheren Prüfservers | behoben: strenge CSP als `meta` in jedem Screen (`script-src 'self'`, `style-src 'self'`, `object-src 'none'`, `base-uri 'none'`), Prüfung im Werkzeug | 2 | `design/screens/*.html`, `design/tools/qa.mjs` |
| QA-P6-006 | Tastatur | hoch | WCAG 2.4.11, US-E02-009 | Mobile (360 px): Fokus auf Elementen am Seitenende vollständig von der Bottom-Navigation verdeckt, z. B. „Hilfe und Kontakt“, „Barrierefreiheit“, „Kurs starten“ in 00, 02, 03, 04 (60 Fundstellen) | kein `scroll-padding` für die fixierte Leiste | behoben: `scroll-padding-block-end` für Seiten mit Bottom-Navigation | 2 | `design/css/components.css` |
| QA-P6-007 | Tastatur | mittel | Komponentengalerie | Mobile: die mehrzeilige Galerie-Leiste blieb trotz Regel `position: static` klebend und verdeckte ein Drittel der Höhe, u. a. Tabellenköpfe und Checkboxen (24 Fundstellen) | Reihenfolge in der Kaskade: die spätere Grundregel überschrieb die Media Query | behoben: Leiste nur ab 768 px klebend, dazu `scroll-padding-block-start` für Kopfzeile plus Leiste | 2 | `design/css/docs.css` |
| QA-P6-008 | Icons | niedrig | Sprite | Icons, die Skripte zur Laufzeit einsetzen (Toast, neue Blöcke, Suchtreffer), fehlten in 7 eingebetteten Sprites, z. B. `xmark` in 01, `circle-info` in 05 und 09 | Sprite-Bau las nur statische `href="#i-..."` | behoben: `build-icons.mjs` übernimmt zusätzlich Icon-Namen aus den geladenen Skripten und `data-*-icon`; Laufzeitprüfung im Werkzeug | 3 | `design/tools/build-icons.mjs`, `design/screens/*.html` |
| QA-P6-009 | KI-Trennung | niedrig | ADR-0004, ADR-0016 | Variablenname `ai` als Treffer der Suchregel in einem Basis-Skript | Namenswahl | behoben: `accentStep` | 3 | `design/js/screens-verwalten.mjs` |
| QA-P6-010 | Budgets, Lizenzen | niedrig | US-E12-009 | `assets/icons` enthielt den gesamten Font-Awesome-Satz (1.565 SVG) statt der genutzten Icons | Kopierskript übernahm ganze Verzeichnisse | behoben: Icon-Liste als gemeinsame Quelle `tools/lib/icons.mjs` (108 Symbole); 13 ungenutzte Einträge entfernt; `copy-assets.mjs` kopiert nur diese | 3 | `design/assets/icons/`, `design/tools/lib/icons.mjs`, `design/tools/copy-assets.mjs`, `design/tools/build-icons.mjs` |
| QA-P6-011 | Werkzeug | niedrig | QA-Prozess | Prüfwerkzeug selbst: axe lud Stylesheets per XHR nach (486 Konsolenfehler, nicht von den Screens), Fokusmessung vor Ende der Übergänge (Sprunglinks als „außerhalb“ gemeldet, 119), Fokusindikator an Karten über `:has(:focus-visible)` nicht erkannt (204), ein Gedankenstrich im Werkzeug; in ganzseitigen Screenshots stand die fixierte Bottom-Navigation mitten im Bild | Messmethode | behoben: axe mit `preload: false` plus statische Ersatzprüfung für `css-orientation-lock`; Messung nach Ende der Übergänge; Vorfahren zählen nur, wenn sich ihr Indikator mit dem Fokus ändert; Zeichen ersetzt; Screenshots mit Viewport in voller Seitenhöhe (Runde 3) | 2 und 3 | `design/tools/qa.mjs` |

Beobachtungen ohne Befundstatus (keine Verletzung eines Budgets oder einer Regel, zur Entscheidung in Phase 7):

- **B1 Seitenskripte `k05`:** Die KI-Variante lädt `screens-lehren.mjs` und `screens-verwalten.mjs` vollständig, Seitensumme 39,6 KB gzip und damit knapp unter dem Vergleichswert 40 KB. Empfehlung: Entwurfsdialog und Freigabetore als eigene neutrale Moduldatei, sobald der Erweiterungspunkt im Plugin entsteht.
- **B2 Schrift latin-ext:** Inter Variable latin-ext (83,1 KB) lädt nur über `unicode-range`. Enthält eine Seite solche Zeichen, liegt die Summe mit latin (47,1 KB) bei 130 KB über dem Gesamtbudget 120 KB. Empfehlung: Subset prüfen (OP-5.T01).
- **B3 Vorschau-iframe:** Der Prototyp lädt das iframe ohne `sandbox`; im Produkt gilt `sandbox="allow-scripts"` ohne `allow-same-origin` (siehe `screens/07-builder.md`).

## 7 Runden

| Runde | Datum | Anlass | axe | Reflow | Fokus | Konsole | extern | CSP statisch | Farbmodus | Sonstige |
|---|---|---|---|---|---|---|---|---|---|---|
| 1 | 2026-11-30 | Erstlauf mit neuem Werkzeug `qa.mjs` über `file://` | 0 (ohne JavaScript nur eingeschränkt aussagekräftig) | 0 | 419 | 2.004 | 0 | 15 | 96 | Zeichen 1 |
| 2 | 2026-11-30 | Nachtest nach QA-P6-001 bis 007 und 011, alle Testarten | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| 3 | 2026-11-30 | Nachtest nach QA-P6-008 bis 010 (Sprites neu erzeugt, Icons bereinigt), Regression aller Testarten, Kontrast-Build, Budgets | 0 | 0 | 0 | 0 | 0 | 0 | 0 | Icons 0 |

Jeder behobene Befund hat eine Regressionsprüfung im Werkzeug: Konsolen- und CSP-Prüfung (001 bis 005), Farbmodus-Abgleich (002), Verdeckungsprüfung beim Tab-Durchlauf (006, 007), Prüfung der Icon-Verweise (008), Suchregel KI-Trennung (009), Budgetlauf und Icon-Liste (010).

## 8 Grenzen

- **Screenreader:** Manuelle Tests mit NVDA (Windows, Firefox und Chrome) und VoiceOver (macOS Safari, iOS) stehen aus. axe prüft Namen, Rollen und Beziehungen, nicht die tatsächliche Ansage, die Reihenfolge von Live-Meldungen oder die Bedienung von Dialogen, Menüs, Combobox und Baumansicht im Builder.
- **SUS:** Der Usability-Test mit System Usability Scale steht aus; die Screens sind dafür klickbar vorbereitet.
- **Tastatur:** Geprüft wird der Tab-Durchlauf im Ausgangszustand. Pfeiltasten in Menüs, Tabs, Baum und Listbox sowie geöffnete Dialoge und Zustände wie Fehler, Leer und Laden sind nur so weit abgedeckt, wie sie im Ausgangszustand sichtbar sind. Manuelle Prüfung je Muster gehört zum Screenreader-Test.
- **Automatisierte Abdeckung:** axe findet erfahrungsgemäß nur einen Teil der WCAG-Verstöße. Nicht automatisiert: verständliche Fehlermeldungen, sinnvolle Alternativtexte, Zielgrößen über 24 px hinaus, Bewegung bei voller Animation (Prüfung läuft mit reduzierter Bewegung), Zoom auf 200 % in echten Browsern, Windows-Kontrastdesign (`forced-colors`).
- **Browser:** nur Chromium. Firefox und Safari (WebKit), insbesondere Darstellung von `:has()`, `color-mix()` und Variable Fonts, folgen in Phase 7 mit der Matrix aus Phase 5.
- **Prototyp statt Theme:** Die Ergebnisse gelten für die HTML-Prototypen. Im Theme kommen Boost, Kern-Templates und die 22 Overrides T01 bis T22 dazu; dort prüft die Release-QA über die Referenzseiten (`docs/qa/referenzseiten.md`).

## 9 Abnahme

Die Prototypen der Phase 6 erfüllen die automatisierten Kriterien. Offen bleiben die manuellen Prüfungen aus Abschnitt 8 als Eingang für Phase 7. Abnahme durch Produktleitung und UX-Lead mit Verweis auf diesen Bericht und `design/screenshots/qa-ergebnis.json`.
