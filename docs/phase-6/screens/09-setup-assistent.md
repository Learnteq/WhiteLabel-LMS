# Screen 09: Setup-Assistent

Stand: 2026-11-30 · Datei: `design/screens/09-setup-assistent.html` · Beispiel: Ersteinrichtung der Corvana Academy auf einer frisch bereitgestellten Instanz (noch ohne Marke, daher Standardpalette) · Kernseite KS-24 [T] (Schritt „Marke“)
Kennzeichnung: **[F]** Fakt (gemessen oder im Repository belegt), **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

## 1 Zweck

Der Assistent führt eine Instanz-Admin ohne Moodle-Fachwissen in sechs Schritten zu einer nutzbaren Plattform: Organisation, Marke, Anmeldung, Sprache, Starter-Site, Zusammenfassung. Jeder Schritt erklärt die Wirkung, schlägt passende Werte vor und prüft sofort (Kontrast, Verbindung zum Identitätsanbieter). Unterbrechen ist jederzeit möglich; der Assistent setzt beim letzten offenen Schritt fort.

## 2 Personas

- **P06 Sandra, Instanz-Admin** (Hauptpersona); Erfolgsmaß „Ersteinrichtung in unter 1 h“.
- **P07 Marco, Partner-Admin** (mittelbar): richtet Instanzen für Kunden ein und braucht denselben Weg.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E14-001 | Setup-Assistent für die Ersteinrichtung | MVP | AK1 6 Schritte (Organisationstyp, Marke, Anmeldung, Sprache, Starter-Site, Zusammenfassung; „Module“ ist in Schritt 5 enthalten); AK3 Hinweis „Willkommen zurück … es geht hier weiter“, gespeicherte Werte bleiben; AK4 Fortschritt, aktueller Schritt und Fehler per Live-Region und Fokus |
| US-E21-006 | Übergabe an den Setup-Assistenten | MVP | Zustand „Leer“: Willkommensmeldung mit Bereitstellungsdatum und Adresse |
| US-E15-001 | Logo, Favicon und Markenfarben | MVP | AK1 Logo, Favicon aus Logo, Primär- und Akzentfarbe; AK2 Eingabe und konforme Variante werden beide angezeigt; AK3 Hinweis „Geprüft: keine Skripte, keine externen Verweise“; AK4 Alternativtext Pflicht |
| US-E15-002 | Schriften lokal einbinden | MVP | Schriftwahl mit Lizenzangabe, Hinweis auf lokale Auslieferung |
| US-E15-004 | Login-Seite branden | MVP | Live-Vorschau der Anmeldeseite |
| US-E16-002 | Single Sign-on über OpenID Connect | MVP | Verbindungsdaten, Rücksprungadresse, Verbindungstest, Zuordnung der Merkmale |
| US-E16-001 | Single Sign-on über SAML2 | MVP | Auswahl „SAML 2.0“ |
| US-E01-002 | Single Sign-on als Hauptweg | MVP | OpenID Connect als Empfehlung, Notfallzugang nur für Admins |
| US-E15-006 | Terminologie und Texte anpassen | R1.5 | Begriffssatz „Unternehmen“ passend zur Organisationsart, Anrede |
| US-E12-007 | Starter-Sites für fünf Kernzielgruppen | MVP | Auswahl Corporate Academy, Compliance-Akademie, Kursanbieter, leer; Beispielinhalte entfernbar |
| US-E12-008 | Weitere Starter-Sites | R2 | AK2 Hinweis auf benötigtes Modul vor dem Einschalten |
| US-E12-003 | Light- und Dark-Modus | MVP | Vorschau der Marke in Hell und Dunkel |
| US-E14-015 | Kontextuelle Hilfe | R1.5 | Hilfepanel je Schritt |

## 4 Adressierte Pain Points

- **PP-17** Ersteinrichtung erfordert Spezialwissen: geführte Schritte mit Vorschlägen, Tests und Zusammenfassung.
- **PP-23** Administration unübersichtlich: nur die Entscheidungen des ersten Tages, Rest später in der Steuerkonsole.
- **PP-04 / PP-05** veraltete Oberfläche: Marke mit Live-Vorschau, ab dem ersten Login zeitgemäß.
- **PP-25** Barrieren: Kontrast als Teil der Markenwahl, nicht als spätere Prüfung.
- **PP-16** Funktionsfülle: Starter-Site schaltet nur benötigte Module ein.

## 5 Aufbau

1. **Kopfleiste** reduziert: Produktmarke „[PRODUKTNAME]“, Badge „Ersteinrichtung“, Farbmodus, Hilfe, „Später fortsetzen“ (unter 576 px nur Symbol mit Namen).
2. **Linke Spalte** (ab 992 px sticky): Eyebrow, H1 „Plattform einrichten“, Dauer, Fortschritt „Schritt 2 von 6 · noch etwa 35 Minuten“ mit Balken, vertikaler Stepper (erledigt mit Häkchen, aktuell mit Halo, Fehler rot mit Text), Hinweis auf automatisches Speichern. Unter 992 px wird der Stepper horizontal, nur der aktuelle Schritt zeigt seinen Namen sichtbar.
3. **Fehlerliste** oben im Inhalt (bei Bedarf) mit Links zu den Feldern.
4. **Schritt 1 Organisation:** Name (Pflicht), Adresse (nur lesen), Organisationsart als Auswahlkarten, Ansprechperson, E-Mail, Zeitzone.
5. **Schritt 2 Marke** (Standardansicht): links Logo mit Prüfhinweis und Alternativtext, Farben (Farbwähler plus Hex-Feld), Kontrastwarnung und Liste mit drei Werten (Eingabe, Stufe für Hell, Stufe für Dunkel, je mit Verhältnis und Status als Text), Schrift und Ecken; rechts sticky die Live-Vorschau (Anmeldung oder Dashboard, Hell oder Dunkel) im Browserrahmen.
6. **Schritt 3 Anmeldung:** Verfahren als Auswahlkarten, Verbindungsdaten, „Verbindung testen“ mit Ergebnis, Zuordnungstabelle, Notfallzugang.
7. **Schritt 4 Sprache:** Standardsprache, weitere Sprachen (Arabisch mit Hinweis auf Schreibrichtung), Anrede, Begriffssatz.
8. **Schritt 5 Starter-Site:** Auswahlkarten mit Miniatur aus Flächen, Empfehlung passend zur Organisationsart, Hinweis auf benötigtes Modul, Beispielinhalte.
9. **Schritt 6 Zusammenfassung:** Liste je Schritt mit „Ändern“, Abschluss mit Fortschritt je Aufgabe.
10. **Abschluss:** Erfolgsseite mit drei nächsten Schritten (Schulung anlegen, Startseite gestalten, Steuerkonsole) und „Zur Startseite“.
11. **Fußleiste des Schritts:** „Zurück“, Speicherstatus, „Weiter: <nächster Schritt>“ (48 px).

## 6 Zustände

| Zustand | Wert (`?zustand=`) | Darstellung |
|---|---|---|
| Leer | `leer` | Schritt 1 ohne Eingaben, Willkommensmeldung; „Weiter“ ohne Namen zeigt Fehlerliste und Feldfehler |
| Standard | `standard` | Schritt 2 Marke mit „Willkommen zurück“ (US-E14-001 AK3), Primärfarbe `#f06418` mit Kontrastwarnung |
| Fehler | `fehler` | Schritt 3: Verbindungstest fehlgeschlagen („invalid_client“), Client-ID `aria-invalid` mit Lösungshinweis, Fehlerliste oben, Stepper-Schritt „Fehler: Verbindung prüfen“; erneuter Test ohne Änderung schlägt wieder fehl, nach Änderung der Client-ID gelingt er |
| Laden | `laden` | Schritt 6: Anwendung läuft, 3 von 5 Aufgaben erledigt, Spinner bei der laufenden Aufgabe; der Prototyp schließt die übrigen Aufgaben ab und wechselt zu Erfolg |
| Erfolg | `erfolg` | Abschlussseite |
| Kontrast erfüllt | interaktiv | eine Primärfarbe mit mindestens 4,5:1 (z. B. `#0b5cad`) blendet die Warnung aus, zeigt „Kontrast erfüllt“ und übernimmt die Farbe unverändert |
| Ungültige Farbe | interaktiv | Hex-Feld mit Fehlertext „Format #rrggbb“ |

Die Kontrastberechnung im Prototyp ist dieselbe wie im Token-Build (OKLCH-Tonleiter, Eingabe ersetzt die nächste Stufe, Verschiebung bis zur konformen Stufe): `#f06418` ergibt `#bf4a00` mit 5,01:1 für Hell und `#fd814a` mit 7,40:1 für Dunkel [F], identisch mit `css/brand-corvana.css`.

## 7 Barrierefreiheit

**Landmarks:** banner; `main#inhalt`; `nav` „Schritte der Einrichtung“; contentinfo mit Prototyp-Leiste; Hilfe als `dialog`.

**Überschriften:** H1 „Plattform einrichten“; je Schritt H2 (nur der aktuelle ist sichtbar); H3 je Panel bzw. Vorschau, Zusammenfassungseinträge, nächste Schritte.

**Fokusreihenfolge:**
1. Sprunglink
2. Marke, Farbmodus, Hilfe, „Später fortsetzen“
3. Stepper (erledigte und der nächste Schritt sind Buttons, spätere sind deaktiviert)
4. Fehlerliste (bei Fehlern erhält sie den Fokus)
5. Felder des Schritts in Lesereihenfolge; in Schritt 2: Logo wählen, Alternativtext, Favicon, Primärfarbe (Wähler, Hex), Akzentfarbe (Wähler, Hex), Schrift, Ecken, dann Vorschau-Umschalter
6. „Zurück“, „Weiter“
7. Prototyp-Leiste

**Tastatur:** alle Bedienelemente nativ (Radio-Gruppen mit Pfeiltasten, Buttons, Selects). Nach „Weiter“ oder „Zurück“ springt der Fokus auf die H2 des neuen Schritts, die Seite scrollt nach oben. Fehlerlinks setzen den Fokus ins Feld. Hilfepanel mit Escape, Fokus kehrt zurück.

**Screenreader und Live-Regionen:** Schrittwechsel „Schritt 3 von 6: Anmeldung“ über `#lv-live`; Fehler über `#lv-alert` („1 Angabe prüfen“); Verbindungstest „wird geprüft“, „erfolgreich, 4 Merkmale empfangen“ bzw. „fehlgeschlagen: Client-ID unbekannt“; Kontrastergebnis verzögert (700 ms nach der letzten Eingabe) als ein Satz mit Verhältnis und verwendeter Farbe; Fortschritt der Anwendung „4 von 5 erledigt“. Stepper als geordnete Liste mit `aria-current="step"` und Status als Text. Pflichtfelder mit sichtbarem Stern und verstecktem „(Pflichtfeld)“, Fehler per `aria-describedby`. Die Vorschau ist `role="img"` mit Beschreibung, ihr Inhalt ist für Screenreader ausgeblendet; die gleichen Informationen stehen als Text in der Kontrastliste.

**Kontraste [F]:** axe-core 0 Verstöße in Hell, Dunkel, Hochkontrast, LTR und RTL bei 1280 und 360 px sowie in allen fünf Zuständen bei 1280 und 320 px (Hell, Dunkel). Die Vorschau nutzt ausschließlich berechnete, konforme Stufen; die ungeprüfte Eingabe erscheint nur als Farbfeld ohne Text.

**Zielgrößen:** „Weiter“ 48 px, Auswahlkarten ganzflächig klickbar, Farbwähler 40 px, Stepper-Einträge mindestens 32 px.

**Zoom 400 % und Reflow [F]:** 320 px ohne horizontales Scrollen; Vorschau unter dem Formular (unter 1200 px), Stepper horizontal, Zeilen einspaltig, Zuordnungstabelle scrollt im eigenen Bereich.

**Reduzierte Bewegung:** Fortschrittsbalken, Spinner und Hilfepanel nutzen Motion-Tokens; bei reduzierter Bewegung kein Schleifen und kein Einschieben. Scrollen nach oben springt.

## 8 Dunkelmodus und RTL

- Dunkel: Seite in der Dunkelpalette; die Vorschau zeigt unabhängig davon den gewählten Vorschaumodus, damit beide Modi der Marke prüfbar sind. Hochkontrast: 2 px Rahmen um Auswahlkarten und Zusammenfassung, gewählte Karte in `forced-colors` mit `Highlight`-Kontur.
- RTL: Stepper-Linie an der rechten Seite der Markierungen (logische Eigenschaften), Pfeile in „Weiter“ und „Zurück“ gespiegelt, Vorschau folgt der Leserichtung.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | eigene Seite von `local_ltqconsole`, Layout `layout_minimal`-nah bzw. `admin` | Start nach erster Anmeldung über Weiterleitung, solange der Assistent nicht abgeschlossen ist; Fortschritt als Konfiguration je Schritt |
| Kopfleiste | T01 `theme_boost/navbar` | reduzierte Variante über Layout-Option, ohne Hauptnavigation |
| Marke | Theme-Einstellungen `theme_ltq` (Stufe 1 Marke, Phase 5 Abschnitt 3.6) | Farbstufen mit derselben Bibliothek wie der Token-Build serverseitig, Ergebnis als Mandanten-Layer (Phase 5, 4.4); SVG-Bereinigung beim Upload |
| Schrift | Theme-Einstellung, Dateien im File API | kuratierte Liste mit Lizenz (US-E15-002) |
| Anmeldung | Kern `auth_oidc` bzw. `auth_saml2` (Drittplugin) | `local_ltqsso` für Assistent, Test und Zuordnung |
| Sprache | `tool_langimport`, `tool_customlang` | `local_ltqterms` für Begriffssätze |
| Starter-Site | `local_ltqbuilder`, `tool_ltqpresets` | Manifest der Starter-Site, Flag-Aktivierung erst nach Bestätigung |
| Abschluss | geplante Aufgaben (Ad-hoc-Tasks) | Fortschritt je Aufgabe über Polling, E-Mail bei Abschluss |
| Hilfe | T21 bzw. Hook `before_help_icon_rendered` ab 6.0 | lokale Hilfetexte |
| Fortschritt, Stepper | eigene Templates | keine Kern-Overrides; ab 5.3 keine Abhängigkeit von der React-Navigation, weil die Seite ohne Primärnavigation auskommt (OP-5.FP01 nicht betroffen) |

## 10 Offene Designfragen

1. „Module“ als eigener Schritt (US-E14-001 AK1 nennt sieben Schritte) oder wie hier in der Starter-Site? Vorschlag: sechs Schritte, Modulwahl implizit, Story-Text angleichen.
2. Darf die Admin die automatisch angepasste Farbe überschreiben (z. B. andere konforme Stufe wählen)? Vorschlag: Auswahl unter den konformen Stufen.
3. Verbindungstest: Testanmeldung mit eigenem Konto in neuem Fenster zusätzlich anbieten?
4. Reicht die Vorschau mit zwei Ansichten, oder braucht es E-Mail und mobile Ansicht?
5. Unterbrechung: Wiedereinstieg per E-Mail-Link für Partner-Admins (P07), die viele Instanzen parallel einrichten?
