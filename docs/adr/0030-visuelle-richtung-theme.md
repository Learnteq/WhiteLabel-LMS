# ADR-0030: Visuelle Richtung des Themes „Premium-SaaS-Standard“

- Status: angenommen (Entscheidungen Auftraggeber 2026-12-09) · Datum: 2026-12-09 · Ergänzt: ADR-0014 (Theme-Strategie) · Umsetzung: `theme_ltq` 0.4.0, Partial `scss/ltq/_surfaces.scss`
- Kontext:
  - Der Auftraggeber bewertet die Oberfläche von `theme_ltq` 0.3 als nicht hochwertig genug für Vorführungen und den täglichen Einsatz. Gefordert ist ein hochwertiges Design für das gesamte Theme.
  - Moodle bleibt unverändert (Clean Core, ADR-0014). Das Theme darf nur über SCSS, Tokens und die bereits dokumentierten Template-Overrides wirken.
  - Bisherige Oberfläche: graue Seitenfläche mit weißen Karten, Rahmen an allen Flächen, verschachtelte Boxen (Block in Karte in Bereich), generierte geometrische Kursmuster des Kerns, große Überschriften.
- Entscheidung (Antworten des Auftraggebers am 2026-12-09):
  1. **Zielgruppe:** Kaufentscheider in Vorführungen und Lernende im Alltag gleich gewichtet.
  2. **Umfang:** das gesamte Theme (Kopfleiste, Kursindex, Dashboard, Kursseite, Aktivitäten, Formulare, Tabellen, Login, Verwaltung).
  3. **Unverändert:** Mandantenfarbe als Grundlage aller Akzente, Atkinson Hyperlegible als Option, heller und dunkler Modus, Struktur und Bedienung von Moodle.
  4. **Richtung „Premium-SaaS-Standard“:** neutral und präzise, eine ruhige Arbeitsfläche, Haarlinien mit feiner Tiefe statt Rahmen, eine Fläche je Inhaltsgruppe, ruhige Schriftskala, zurückhaltende Bewegung. Farbe trägt Bedeutung (Marke, Status, Fokus), nicht Dekoration.
  5. **Regeln für die Umsetzung:** Farben nur aus Tokens; `!important` nur gegen Inline-Stile des Kerns und Utility-Klassen von Boost; keine Änderung an Auszeichnung oder Navigation; Kursmuster des Kerns werden durch Felder aus der Markenfarbe ersetzt, hochgeladene Bilder bleiben; Rahmen kehren im Modus erzwungener Farben zurück.
- Alternativen:
  - „Warm und einladend“ (weiche Flächen, große Radien, Illustrationen): verworfen, weil es für Verwaltung und Bewertung zu verspielt wirkt und Illustrationen je Mandant gepflegt werden müssten.
  - „Editorial“ (große Typografie, viel Weißraum): verworfen, weil dichte Seiten wie Bewertung, Teilnehmende und Verwaltung darunter leiden.
  - Eigene Templates für Dashboard und Kursseite: verworfen wegen Clean Core und Upgrade-Aufwand (ADR-0014, ADR-0012).
- Konsequenzen:
  - Neues Partial `_surfaces.scss`, Version `theme_ltq` 0.4.0, Test `tests/local/surfaces_styles_test.php`.
  - CSS zusätzlich zu Boost steigt auf Moodle 5.2 um 2,4 KB gzip auf 22,6 KB (Budget 60 KB, README `theme_ltq`).
  - Screenshots älterer Berichte zeigen den Stand vor 0.4.0.
  - Barrierefreiheit wird je Release mit axe in hell und dunkel bei 1280 und 320 Pixel geprüft (QA-Bericht `theme_ltq` 0.4.0).
- Quellen:
  - W3C: Web Content Accessibility Guidelines (WCAG) 2.2, Erfolgskriterien 1.4.3, 1.4.11, 2.4.7, 2.4.11, https://www.w3.org/TR/WCAG22/
  - Moodle Developer Resources: Theme development, https://moodledev.io/docs/apis/plugintypes/theme
  - MDN: `forced-colors`, https://developer.mozilla.org/docs/Web/CSS/@media/forced-colors
  - MDN: `color-mix()`, https://developer.mozilla.org/docs/Web/CSS/color_value/color-mix
