# Screen 10: Mobiles Dashboard

Stand: 2026-11-30 · Datei: `design/screens/10-mobile-dashboard.html` · Mandant im Beispiel: Corvana Academy (`data-ltq-brand="corvana"`), Lernende Sara Klein, Vertriebsinnendienst · Bezug KS-02, KS-19, KS-30
Kennzeichnung: **[F]** Fakt, **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Das Dashboard für die Hosentasche: zwischen zwei Kundenterminen in 10 Sekunden sehen, welche Pflichtschulung fällig ist, und mit dem Daumen weiterlernen. Entworfen für 360 px Breite. Auf großen Bildschirmen zeigt der Prototyp denselben App-Rahmen zentriert in Gerätebreite (`body.ltq-m`), damit Entwurf und Prüfung bei jeder Fenstergröße gleich aussehen.

## 2 Personas

- **P01 Lernende** im Unternehmenskontext (Sara Klein, Corvana Academy): nutzt fast nur das Smartphone, Pflichtschulungen mit Fristen.
- **P05 Jens, Führungskraft** (mittelbar): sieht später den Teamstatus; hier nur die eigene Sicht der Lernenden.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E04-001 | Vollständig responsive Oberfläche | MVP | 360 px Entwurf, geprüft bei 320 px ohne horizontales Scrollen |
| US-E04-002 | Ausreichend große Bedienelemente | MVP | AK3 „Weiter lernen“ 48 px, Icon-Buttons der Kopfleiste 44 px, Listenzeilen 56 px, Bottom-Navigation 56 px |
| US-E02-001 | „Als Nächstes“ auf dem Dashboard | MVP | Karte mit Lektion, Schulung, Dauer, Frist und Hauptaktion in voller Breite |
| US-E02-002 | Fristen der nächsten 7 Tage | MVP | AK3 Fristen direkt unter „Als Nächstes“, vor den Kursen |
| US-E02-003 | Kursübersicht mit Fortschritt | MVP | kompakte Kurszeilen mit Muster, Titel, Fortschritt als Text und Balken |
| US-E02-004 | Flache Primärnavigation | MVP | Bottom-Navigation mit 5 Zielen |
| US-E11-002 | Fristen je Zuweisung | R1.5 | Pflichtschulungen mit Fälligkeit in der Fristenliste |
| US-E11-003 | Wiederholungszyklen und Rezertifizierung | R1.5 | Hinweis „Nächste Auffrischung: Brandschutz im März 2027“ |
| US-E04-006 | Offline bearbeiten ohne Datenverlust | R2 | Zustand „Offline“ mit Stand und Übertragungshinweis |
| US-E12-003 | Light- und Dark-Modus | MVP | Umschalter in der Kopfleiste |
| US-E08-005 | Persönlicher Fortschritt statt Vergleich | R1.5 | nur eigener Stand |

## 4 Adressierte Pain Points

- **PP-06** Mobile App unzuverlässig, Funktionslücken: dieselbe Weboberfläche mobil vollständig, ohne App-Zwang.
- **PP-10** Zu viele Klicks: „Weiter lernen“ im ersten Bildschirm, Daumenzone.
- **PP-12** Benachrichtigungen: Zähler an Glocke und „Fristen“, ohne Flut.
- **PP-24** Schwache Verbindung: keine Bilder, Muster aus CSS, Offline-Zustand mit klarer Aussage.

## 5 Aufbau

1. **Kopfleiste** (sticky, 64 px): Marke „CA“ (Name visuell verborgen unter 480 px, im Linknamen vorhanden), Suche, Farbmodus, Mitteilungen mit Zähler, alle 44 px.
2. **Begrüßung**: Datum, H1 „Hallo Sara“, ein Satz Zusammenfassung.
3. **Als Nächstes**: H2, Schulung, Lektion als H3, Dauer und Frist, „Weiter lernen“ volle Breite, darunter Ring 40 % mit „Modul 2 von 5, noch etwa 27 Minuten“.
4. **Fristen**: H2 mit „Alle“, Liste mit drei Einträgen, Status-Chip je Eintrag („in 3 Tagen“, „offen“, „40 %“).
5. **Pflichtschulungen 2026**: „3 von 5 abgeschlossen“, Balken, nächste Auffrischung.
6. **Meine Kurse**: kompakte Kurszeilen, ganze Zeile klickbar.
7. **Fußzeile**, **Bottom-Navigation** (Start aktuell, Kurse, Fristen 3, Nachrichten, Profil), Prototyp-Steuerung.

## 6 Zustände

| Zustand | Wert | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben |
| Laden | `laden` | Skeletons mit `aria-busy`, Text „Fristen werden geladen“ |
| Offline | `offline` | Hinweis `role="status"` „Sie sind offline. Angezeigt wird der Stand von 8:14 Uhr …“, Inhalte bleiben sichtbar |
| Keine Fristen (leer) | `leer` | „Keine offenen Fristen“ mit Erklärung, „Noch keine Kurse“ mit Katalog |

## 7 Barrierefreiheit

**Landmarks:** `header` (banner), `main#inhalt`, `aside` Prototyp, `footer` (contentinfo), `nav` „Hauptnavigation“ (Bottom-Navigation; auf diesem Screen die einzige Hauptnavigation).

**Überschriften:** H1 „Hallo Sara“; H2 „Als Nächstes“, „Fristen“, „Pflichtschulungen 2026“, „Meine Kurse“; H3 Lektion bzw. Leerzustände.

**Fokusreihenfolge:**
1. Sprunglink
2. Marke
3. Suchen
4. Farbmodus
5. Mitteilungen
6. „Weiter lernen“
7. „Alle Fristen“, dann drei Fristen
8. „Alle Kurse“, dann vier Kurszeilen
9. Prototyp-Steuerung, Fußzeile
10. Bottom-Navigation (fest am unteren Rand, im DOM am Ende)

**Tastatur und Schalter:** alle Ziele mit externer Tastatur oder Schaltersteuerung erreichbar; `scroll-padding-block-end` hält fokussierte Elemente über der festen Bottom-Navigation (WCAG 2.4.11).

**Screenreader und Live-Regionen:** „Weiter lernen“ mit vollständigem Namen (Lektion, Schulung, Frist); „Alle“ mit verborgenem Zusatz („Alle Fristen“, „Alle Kurse“); Zähler im Namen („Mitteilungen, 2 neu“, „Fristen, 3 offen“); Offline-Hinweis als `role="status"`. Kurszeilen: der Balken ist `aria-hidden`, weil der Prozentwert im Text steht.

**Kontraste [F]:** Corvana-Primärfarbe `#f06418` ist auf Weiß nicht konform; der Build nutzt für die Hauptaktion automatisch `primary-600` (US-E15-001 AK2). axe-core 0 Verstöße in allen Zuständen in Hell, Dunkel und Hochkontrast.

**Zielgrößen:** mindestens 44 px für alle Bedienelemente, Hauptaktion 48 px, Bottom-Navigation 56 px mit Sicherheitsabstand `env(safe-area-inset-bottom)`.

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen; bei 200 % Textgröße brechen Kurszeilen und Chips um.

**Reduzierte Bewegung:** keine Bewegung außer Skeleton-Schimmer, der bei reduzierter Bewegung entfällt.

## 8 Dunkelmodus und RTL

- Dunkel: Corvana-Orange wird in Dunkel zur hellen Stufe 400 mit dunkler Schrift; Kopf- und Bottom-Navigation mit 90 % deckender Fläche und Unschärfe. Hochkontrast: Rahmen statt Schatten.
- RTL: Kurszeilen-Chevrons gespiegelt, Bottom-Navigation von rechts, Zähler an der logischen Startkante des Icons gespiegelt.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/my/` | dasselbe `layout_dashboard` wie Screen 02, Unterschiede nur per CSS unter 768 px; der App-Rahmen ist eine Prototyp-Hilfe |
| Bottom-Navigation | T02 `theme_boost/primary-drawer-mobile` | Ergänzung zu T02 im Layout; Ziele aus der Steuerkonsole über `primary_extend`; ab 5.3 rendert React die Primärnavigation, daher bleibt die Bottom-Navigation eine eigene Theme-Komponente außerhalb der React-Navigation (OP-5.FP01) [A: Doppelung mit dem React-Drawer im Spike prüfen] |
| Als Nächstes | `block_ltqnext` | wie Screen 02 |
| Pflichtschulungen | Plugin aus E11 (R1.5) | Kennzahl aus Zuweisungen |
| Offline | installierbare Web-App (US-E04-008) | Service Worker und Offline-Seite KS-30; Zustand im Dashboard [A] |

## 10 Offene Designfragen

1. Fünf Ziele in der Bottom-Navigation: „Nachrichten“ oder „Suche“? Suche liegt bereits in der Kopfleiste.
2. Benutzermenü fehlt mobil in der Kopfleiste; „Profil“ in der Bottom-Navigation übernimmt Darstellung und Abmelden. Bestätigen.
3. Kurszeilen oder Kurskarten mobil? Zeilen sparen 70 % Höhe; Karten sind wiedererkennbarer.
4. Pflichtschulungen und Kurse zusammenlegen, wenn eine Person nur Pflichtschulungen hat?
