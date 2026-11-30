# Screen 05: Kurseditor

Stand: 2026-11-30 · Datei: `design/screens/05-kurseditor.html` · Mandant im Beispiel: Hochschule Lindenau (`data-ltq-brand="lindenau"`) · Kernseite KS-18 [R]
Kennzeichnung: **[F]** Fakt (im Prototyp gemessen bzw. im Repository belegt), **[A]** Annahme, im Theme-Spike zu prüfen, **[E]** Empfehlung bzw. Entscheidung dieses Dokuments.

## 1 Zweck

Kursseite im Bearbeitungsmodus, die nicht überfordert. Eine Kursautorin soll Struktur, Reihenfolge, Titel und Sichtbarkeit direkt auf der Seite ändern, ohne für jede Kleinigkeit ein Formular zu öffnen. Seltene Funktionen liegen in Menüs, häufige sind sichtbar. Neue Inhalte kommen über eine durchsuchbare Auswahl mit Empfehlungen oder als ganzer Abschnitt aus einer Vorlage. Drag and Drop hat immer eine gleichwertige Tastatur- und Dialogalternative.

## 2 Personas

- **P03 Mira, Kursautorin** (Hauptpersona): baut Kurse und Abschnitte aus Vorlagen, strukturiert um, prüft die Lernendensicht.
- **P02 Tobias, Lehrender**: ändert Titel und Sichtbarkeit zwischendurch, räumt zum Semesterwechsel mit der Mehrfachauswahl auf.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E05-001 | Kurs aus Vorlage erstellen | MVP | Zustand „Leer“: Vorlagen der Fakultät als Auswahlkarten, „Mit Vorlage beginnen“; Zustand „Erfolg“: Bestätigung mit Umfang der eingefügten Inhalte |
| US-E05-002 | Vorlagenbibliothek pflegen | MVP | Dialog „Abschnitt aus Vorlage“ zeigt freigegebene Vorlagen mit Herkunft („freigegeben vom Zentrum für Lehre“); Pflege selbst nicht Teil dieses Screens |
| US-E05-003 | Aktivitäten schnell hinzufügen | MVP | AK1 Dialog mit Tabs Empfohlen, Favoriten, Alle und Suche, die nach jedem Tastendruck filtert; AK2 Empfehlungen zuerst mit einzeiliger didaktischer Beschreibung; AK3 natives `dialog` mit Fokusfalle, Escape schließt |
| US-E05-004 | Direkt auf der Kursseite bearbeiten | MVP | AK1 Stift neben dem Titel, Enter speichert (2 Klicks); AK2 Auge schaltet Sichtbarkeit ohne Neuladen, Badge „Verborgen“ als Text; AK3 Zustand „Fehler“: Eingabe bleibt im Feld, Fehlermeldung am Feld und als Ansage |
| US-E05-005 | Umsortieren per Maus und Tastatur | MVP | AK1 Ziehen am Griff mit Ablagelinie, Speichern ohne Neuladen, Ansage der neuen Position; bei Fehler Rücksprung an die alte Position mit Meldung; AK2 Griff per Tastatur aufnehmen und mit Pfeiltasten bewegen, zusätzlich Dialog „Verschieben nach“; AK3 Dialog als Alternative zum Ziehen auf Touch-Geräten (WCAG 2.5.7) |
| US-E05-008 | Kurs aus Sicht der Lernenden prüfen | R1.5 | „Als Lernende ansehen“ im Seitenkopf (1 Klick), deutlicher Balken mit „Zurück zur Bearbeitung“ (1 Klick); verborgene Inhalte und Bearbeitungselemente ausgeblendet |
| US-E05-009 | Mehrere Aktivitäten auf einmal bearbeiten | R1.5 | Schalter „Mehrfachauswahl“, Kontrollkästchen je Aktivität, Aktionsleiste mit Verbergen, Verschieben, Löschen; AK2 Bestätigungsdialog nennt Anzahl und Namen, Papierkorb mit „Wiederherstellen“ |
| US-E12-003 | Light- und Dark-Modus | MVP | Umschalter in der Kopfleiste, Auswahl im Benutzermenü |
| US-E18-002, US-E18-003, US-E18-004 | Tastatur, Screenreader, Zoom 400 % | MVP | siehe Abschnitt 7 |
| US-E19-002 | CSP ohne Inline-Skripte im Eigencode | MVP | Verhalten nur in `js/screens-lehren.mjs`, keine `style`-Attribute [F] |

## 4 Adressierte Pain Points

- **PP-07** Kurserstellung ist aufwendig und entwicklerlastig: Inline-Bearbeitung statt Formularwechsel, Aktivitätsauswahl mit Empfehlungen, Abschnitte aus Vorlagen mit zunächst verborgenen Inhalten.
- **PP-15** Uneinheitliche Kursräume: Vorlagen der Fakultät bzw. des Zentrums für Lehre als Startpunkt für Kurs und Abschnitt; einheitliche Aktivitätszeilen mit Typ, Fristen und Abschlussregel.
- **PP-16** Steile Lernkurve: nur Griff, Titel, Auge und ein Menü je Zeile; alles Weitere im Menü.
- **PP-31** Lange Kursseiten: einklappbare Abschnitte, Kursgliederung mit Sprungzielen.
- **PP-32** Autorenwerkzeuge nicht barrierefrei: vollständige Tastaturbedienung inklusive Verschieben, Ansagen über Live-Bereiche.

## 5 Aufbau

1. Kopfleiste (T01) mit Hauptnavigation, Suche, Farbmodus, Mitteilungen und Benutzermenü.
2. Seitenkopf (T11): Brotkrumen, Eyebrow mit Kurskürzel und Semester, H1 Kurstitel, Kennzahlen (Abschnitte, Aktivitäten, Teilnehmende, Sichtbarkeit), Aktionen „Als Lernende ansehen“ und „Kurseinstellungen“, Kursbereiche als Reiter ohne „Mehr“-Menü (PP-30).
3. Bearbeitungsleiste (sticky): Schalter „Bearbeitungsmodus“, Speicherstatus als Live-Bereich, Schalter „Mehrfachauswahl“, „Abschnitt aus Vorlage“, Tastenkürzel.
4. Ab 992 px zweispaltig: links Kursgliederung (288 px, sticky) mit Hinweis „Verschieben ohne Maus“, rechts die Abschnitte.
5. Abschnitt: Griff, Überschrift als Disclosure-Schaltfläche, Anzahl und Sichtbarkeit, Zusammenfassung, geordnete Liste der Aktivitäten, gestrichelte Fläche „Aktivität oder Material hinzufügen“.
6. Aktivitätszeile: Griff, Kontrollkästchen (nur in Mehrfachauswahl), Typ-Icon, Titel mit Stift, Metazeile (Typ, Dauer, Frist, Abschlussregel, Status), Auge, Menü (Einstellungen, Verschieben nach, Duplizieren, Papierkorb).
7. Ende: „Abschnitt hinzufügen oder aus Vorlage einfügen“.
8. Dialoge: Aktivitätsauswahl, Verschieben nach, Papierkorb, Abschnitt aus Vorlage, Tastenkürzel. Leiste für Mehrfachauswahl am unteren Rand (sticky).
9. Zustandsleiste des Prototyps im Fuß.

Inhalt: Kurs „Einführung in das wissenschaftliche Arbeiten“ (WA-101, Wintersemester 2026/27) mit 6 Abschnitten, 18 Aktivitäten; ein verborgener Abschnitt, eine verborgene H5P-Übung, ein eingeklappter Abschnitt.

## 6 Zustände

| Zustand | Auslöser im Prototyp | Darstellung |
|---|---|---|
| Standard | Zustandsleiste bzw. ohne Parameter | Kurs mit Inhalten, alles gespeichert |
| Leer | `?zustand=leer` | Leerzustand mit Illustration, Vorlagenwahl (3 Kursvorlagen) und „Leeren Abschnitt anlegen“ |
| Laden | `?zustand=laden` | Skeletons für drei Abschnitte, `aria-busy="true"`, Text „Kursinhalte werden geladen“ für Screenreader |
| Fehler | `?zustand=fehler` | Hinweis „Verbindung unterbrochen“; Verschieben springt nach 0,7 s zurück und meldet das; Umbenennen zeigt Fehler am Feld und behält die Eingabe |
| Erfolg | `?zustand=erfolg` | Bestätigung „Kurs aus Vorlage angelegt“ |
| Interaktiv | Aktionen | Inline-Bearbeitung, aufgenommener Griff, Ablagelinie, Mehrfachauswahl, Lernendenansicht, Bearbeitungsmodus aus, Suche ohne Treffer in der Aktivitätsauswahl |

## 7 Barrierefreiheit

### 7.1 Landmarken und Überschriften

- `header` (Kopfleiste) mit `nav` „Hauptnavigation“, `form role="search"`; Region „Ansicht als Lernende“ (nur sichtbar in der Vorschau); `main`; `nav` „Brotkrumen“, `nav` „Kursbereiche“, Region „Bearbeitung“, `nav` „Kursgliederung“, Region „Aktionen für ausgewählte Aktivitäten“; `footer`.
- H1 Kurstitel; H2 je Abschnitt (die Disclosure-Schaltfläche liegt in der Überschrift, APG-Akkordeon), H2 „Kursgliederung“ (als Eyebrow gestaltet); H3 im Hinweis „Verschieben ohne Maus“; in Dialogen H2 als Dialogtitel, H3 für Kategorien der Aktivitätsauswahl.

### 7.2 Fokusreihenfolge

1. Sprunglink „Zum Inhalt springen“
2. Logo, Hauptnavigation, Suche, Farbmodus, Nachrichten, Mitteilungen, Benutzermenü
3. Brotkrumen, „Als Lernende ansehen“, „Kurseinstellungen“, Kursbereiche
4. Bearbeitungsmodus, Mehrfachauswahl, „Abschnitt aus Vorlage“, Tastenkürzel
5. Kursgliederung (Links auf Abschnitte)
6. Je Abschnitt: Griff, Überschrift (aufklappen), Stift, Auge, Menü; dann je Aktivität: Griff, (Kontrollkästchen), Stift, Auge, Menü; dann „Aktivität oder Material hinzufügen“
7. „Abschnitt hinzufügen oder aus Vorlage einfügen“
8. Aktionsleiste der Mehrfachauswahl (wenn aktiv)
9. Zustandsleiste im Fuß

### 7.3 Tastaturbedienung

- Griff: Leertaste oder Enter nimmt auf (`aria-pressed="true"`), Pfeil hoch und runter verschieben, auch über Abschnittsgrenzen; Leertaste oder Enter legt ab; Escape bricht ab und stellt die alte Position her. Verlässt der Fokus den Griff, wird abgelegt.
- Titel: Enter speichert, Escape bricht ab; der Fokus kehrt auf den Stift zurück.
- Menüs nach APG (Pfeiltasten, Pos1, Ende, Tippsuche, Escape). Dialoge: Fokusfalle durch `showModal`, Escape schließt, Rückkehr zum Auslöser bzw. zum Menü-Button der Zeile.
- Aktivitätsauswahl: Suche hat beim Öffnen den Fokus; Reiter nach APG mit automatischer Aktivierung, Pfeiltasten in RTL gespiegelt.

### 7.4 Screenreader-Ansagen und Live-Bereiche

- `#lt-live` (`role="status"`): „Was ist eine gute Forschungsfrage? aufgenommen. Position 1 von 4 in Woche 1 … Mit Pfeil nach oben und unten verschieben, Leertaste legt ab, Escape bricht ab.“, danach je Schritt „Position 2 von 4 in Woche 1“; Speichern, Sichtbarkeit („… ist jetzt für Lernende verborgen“), Modusschalter.
- `#lt-alert` (`role="alert"`): „Verschieben nicht gespeichert. … ist wieder an der alten Position.“ und Fehler beim Umbenennen.
- Speicherstatus in der Bearbeitungsleiste als Text; Anzahl der Treffer der Aktivitätssuche (`role="status"`); Zähler der Mehrfachauswahl (`role="status"`).
- Griffe haben `aria-describedby` auf den sichtbaren Hinweis „Verschieben ohne Maus“; Namen enthalten den Titel („Suchprotokoll verschieben“, „Weitere Aktionen für Suchprotokoll“).

### 7.5 Kontraste, Zielgrößen, Zoom, Bewegung

- Nur Tokens; Kontrast in Hell, Dunkel, Hochkontrast vom Build geprüft [F]. „Verborgen“ immer als Text mit Icon, nie nur durch gedämpfte Farbe.
- Griff 24 × 40 px, Icon-Buttons 32 px, Zeilen mindestens 44 px, „Hinzufügen“ 48 px [F]. Schnellaktionen (Stift, Auge) erscheinen am Desktop erst bei Hover oder Fokus, bleiben aber im Tab-Fluss; auf Touch-Geräten und unter 768 px sind sie immer sichtbar.
- Reflow: kein horizontales Scrollen bei 360 px [F]; unter 480 px entfällt das Typ-Icon, die Zeile bricht um; die Kursgliederung entfällt unter 992 px (Kern: Drawer).
- Bewegung: Einblenden neuer Zeilen 280 ms, Ablagelinie ohne Animation; bei reduzierter Bewegung 0,01 s.

Ergebnis QA [F]: `node tools/qa.mjs 05-kurseditor.html` mit 10 Läufen (Hell, Dunkel, Hochkontrast; LTR, RTL; 1280 und 360 px): 0 axe-Verstöße, keine CSP-Verstöße, kein horizontales Scrollen.

## 8 Dark Mode und RTL

- Dunkel: Abschnitte auf `surface-default`, verborgene Abschnitte auf `surface-sunken`; Aktionsleiste der Mehrfachauswahl invertiert (`surface-inverse`), im Hochkontrast mit 2 px Rahmen.
- RTL: nur logische Eigenschaften; Chevron eingeklappter Abschnitte dreht in RTL in die andere Richtung, Pfeil-Icons tragen `ltq-icon--dir`. „Nach oben“ und „nach unten“ beim Verschieben sind richtungsunabhängig.

## 9 Umsetzung in Moodle

| Bereich | Kern | Umsetzung |
|---|---|---|
| Seite | `/course/view.php?id=…` mit Bearbeitungsmodus, reaktiver Kurseditor `core_courseformat` | Layout `layout_course` |
| Abschnitt | T13 `core_courseformat/local/content/section` | Überschrift als Disclosure, Griff, Sichtbarkeitsbadge; Zustand des Aufklappens bleibt gemerkt (US-E03-002) |
| Aktivitätszeile | T14 `core_courseformat/local/content/cm`, T15 `…/cm/completion`, T16 `…/cm/availability` | Zeilenaufbau, Metazeile, Schnellaktionen; Inline-Titel über `core/inplace_editable` [A: Template-Name je Zweig prüfen] |
| Verschieben | Drag and Drop und Dialog „Verschieben“ des reaktiven Kurseditors | Theme liefert sichtbare Ablagelinie, Griff als Button mit Tastaturmodus und Ansagen; Speichern über Kern-Webservice `core_courseformat_update_course` [A] |
| Aktivitätsauswahl | `core_course/activitychooser` mit Favoriten und Empfehlungen (Admin) | Override der Darstellung (Teil von `neu:theme_kurseditor`), Texte über Sprachstrings; Kategorien als Gruppen im Reiter „Alle“ |
| Mehrfachauswahl | Massenbearbeitung des Kerns ab 4.4, Papierkorb `tool_recyclebin` | Aktionsleiste im Token-Design |
| Vorlagen | `local_ltqtemplates` (Kurs aus Vorlage) über Backup und Restore ohne Nutzerdaten | Abschnittsvorlagen als Erweiterung desselben Plugins [E] |
| Lernendenansicht | „Rolle wechseln“ des Kerns | Button im Kurs-Header (T11), Balken über den Renderer `theme_ltq\output\core_renderer` |
| Kopfleiste, Brotkrumen, Header | T01, T08, T10, T11 | ab 5.3 rendert der Kern Primär- und Sekundärnavigation in React; Gestaltung dort nur über Tokens und `primary_extend` bzw. `secondary_extend` (OP-5.FP01) |

Hooks: `before_html_attributes` (Farbmodus, `dir`), `before_standard_head_html_generation` (Startmodul). JavaScript als AMD- bzw. ES-Modul je Funktion, ohne Inline-Skript.

Prototyp-Hinweis: Die HTML-Datei ist mit 134 KB größer als das HTML-Budget (60 KB), weil jedes Aktionsmenü vollständig im Markup steht. Im Theme erzeugt `core/action_menu` die Menüs beim Öffnen [A].

## 10 Offene Designfragen

1. Sollen Schnellaktionen (Stift, Auge) am Desktop dauerhaft sichtbar sein? Ruhiger ist Hover und Fokus, entdeckbarer ist dauerhaft. Vorschlag: Nutzertest mit P02.
2. Abschnittsvorlagen: gehören sie in `local_ltqtemplates` (US-E05-002) oder in eine eigene Story? Klärung mit der Produktleitung.
3. Speichern beim Verschieben: Kern speichert sofort; ist ein Rückgängig-Toast (wie beim Papierkorb) für Verschieben gewünscht?
4. Qualitätscheckliste vor Freigabe (US-E05-013, R2) als eigener Bereich in der Bearbeitungsleiste oder im Kurs-Header?
5. Kursgliederung unter 992 px: Drawer des Kerns oder kompakte Sprungliste oberhalb der Abschnitte?
