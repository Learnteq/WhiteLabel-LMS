# Phase 6: Ergebnis Design

Stand: 2026-11-30 · Status: abgeschlossen, manuelle Screenreader-Prüfung und Nutzertests offen

## Ergebnis
- **Design-System:** [01-design-system.md](01-design-system.md)
  - Gestaltungsprinzipien, abgeleitet aus den Pain Points
  - Token-Modell im DTCG-Format, global, semantisch und je Komponente (`design/tokens/ltq.tokens.json`)
  - Farbsystem mit Kontrastmatrix
  - Typografie, Raster, Elevation, Iconografie
  - Motion-Richtlinien, Dark Mode, Hochkontrast, RTL
  - White-Label-Regeln
  - Katalog mit 40 Komponenten, je mit Moodle-Gegenstück
- **Prototypen** unter `design/screens/`, als HTML aus den echten Tokens gebaut:
  - `00` Komponentengalerie
  - `01` Login
  - `02` Dashboard Lernende
  - `03` Kursseite
  - `04` Aufgabe mit Abgabestatus
  - `05` Kurseditor
  - `06` Bewertung
  - `07` Builder mit Vorschau
  - `08` Steuerkonsole
  - `09` Setup-Assistent
  - `10` Mobile Dashboard und Kursseite
- **KI-Varianten getrennt:** `k05` (Kurseditor mit KI-Paket) und `k08` (KI-Governance). Die Basis-Screens enthalten keine KI.
- **Annotationen:** je Screen eine Datei in [screens/](screens/), mit Stories, Pain Points, Barrierefreiheits-Annotationen (Landmarks, Fokusreihenfolge, Ansagen, Reflow) und Umsetzung in Moodle.
- **Screenshots:** `design/screenshots/`, Light und Dark je Screen.
- **Design-QA:** [qa-bericht-design.md](qa-bericht-design.md)

## Kennzahlen

| Prüfung | Ergebnis |
|---|---|
| Kontrast (automatisch im Token-Build) | 276 Paare je Modus und Mandant bestanden; knappste: Light 4,92:1, Dark 4,83:1, Hochkontrast 8,12:1 |
| axe WCAG 2.2 AA, 96 Läufe (Light, Dark, Hochkontrast, 1280 und 360 px, RTL) | 0 Verstöße |
| Reflow 320 px, Fokus sichtbar (5.343 Tab-Stopps), Konsole, externe Anfragen, CSP | 0 Befunde |
| Budget Theme-CSS | 19,8 KB gzip (Grenze 60) |
| Budget Theme-JS | 6,4 KB gzip (Grenze 40), Startskript 0,5 KB (Grenze 1) |
| Markenschicht je Mandant | 1,1 KB (Grenze 4) |

Die Design-QA hat 11 Befunde gefunden, alle sind behoben. Darunter waren zwei Befunde „hoch“:
- Die mobile Navigation verdeckte fokussierte Elemente (WCAG 2.4.11).
- Die Markenfarbe zweier Beispielmandanten erreichte im Dark Mode nur 2,76:1. Ursache war ein Fehler im Token-Build, er ist dort behoben.

## Entscheidungen
- **Schrift:** Inter ist Standard, Noto Sans Rückfall und wählbare Markenschrift. Atkinson Hyperlegible steht für die leseerleichternde Darstellung bereit. Alle unter OFL 1.1 und lokal ausgeliefert. ADR-0014 Nr. 9 ist angepasst (OP-6.01).
- **Tokens:** Sie liegen schon im MVP im DTCG-Format vor, der in Phase 5 für R2 geplante Exportschritt entfällt.
- **Icons:** Font Awesome Free 6.7.2 wie im Moodle-Kern. Damit gibt es kein zweites Icon-System.

## Offene Punkte

| ID | Punkt | Wann |
|---|---|---|
| OP-6.02 bis OP-6.06 | Kern-Templates je Zweig prüfen, MDS-Brücke generieren, Speicherung des Farbmodus, dunkler Hochkontrast, Icon-Sprite | Phase 7, `theme_ltq` |
| OP-6.07 | Manuelle Prüfung mit NVDA und VoiceOver sowie SUS-Test mit Personas (Research-Kit) | vor dem MVP-Release-Kandidaten |

## Nächster Schritt
Phase 7, Inkrement 2: `theme_ltq` als Boost-Child auf Basis dieser Tokens und Komponenten. Danach folgt der Builder (`local_ltqbuilder`).
