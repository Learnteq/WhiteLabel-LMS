# Änderungen theme_ltq

## 0.6.0 (unveröffentlicht)

Version 2026122500: Das Theme meldet seine bekannte Einschränkung (Links in Hinweisen im dunklen Modus) selbst an die Erklärung zur Barrierefreiheit (OP-7.Y06).

Version 2026122400 (US-E01-002). `requires` und `supported` unverändert, keine Datenbankänderung, keine neuen Einstellungen. 0.5.0 (Hintergrundbild der Login-Seite) liegt in einem eigenen Zweig.

### Geändert

- Die Schaltflächen der Identitätsanbieter stehen auf der Login-Seite über dem lokalen Anmeldeformular, auch in der Reihenfolge von Vorlesen und Fokus (AK1). Die Renderer-Methode `render_login()` lässt den Kern das Formular ohne Anbieter rendern und setzt die Schaltflächen davor; ein Template des Kerns wird nicht kopiert. Bei „Nur Single Sign-on“ bleibt die Ausgabe des Kerns.
- Kann die Plattform nach der Rückkehr vom OAuth-2-Anbieter kein Token abrufen, zeigt die Fehlerseite statt der technischen Meldung den Namen des Anbieters und die Support-Adresse der Website als Live-Region, ohne Stacktrace (Teil von AK4). Die Adresse erscheint nur, wenn der Support für alle sichtbar ist (`supportavailability`), sonst „Ihre Ansprechstelle“.

### Behoben

Feinschliff der Oberfläche nach Durchsicht der Testinstanz, ohne Versionsänderung (nur SCSS):

- Inhaltsbereich und Sekundärnavigation liegen im hellen Modus auf der Seitenfläche; bisher stand dort ein grauer Kasten ohne Abschluss (ADR-0030, eine Arbeitsfläche).
- Die Bilder der leeren Zustände des Kerns (zum Beispiel „keine Kurse“ auf dem Dashboard) behalten ihre feste Höhe; die Regel für fließende Bilder hatte sie auf die ganze Spaltenbreite vergrößert.
- Login-Seite: Das Logo erscheint nur noch in der Kopfzeile, wenn es dort steht, nicht zusätzlich über der Überschrift. „Kennwort vergessen?“ und die Links zur Barrierefreiheit sind auch im hellen Modus unterstrichen. Der Schalter zum Anzeigen des Kennworts hat Rahmen und Füllung des Eingabefelds.
- Breite Tabellen im Scrollbereich des Themes (`.ltq-table-region`): Verborgene Beschriftungen für Screenreader ragten aus dem Bereich und machten auf schmalen Bildschirmen die ganze Seite breiter (Page Builder bei 375 px: 565 px). Der Bereich ist jetzt ihr Bezugsrahmen (`position: relative`).
- Dunkelmodus, Plugin-Übersicht der Administration: Der Link „Deinstallieren“ trug das feste Rot des Kerns (3,5:1) und nutzt jetzt das Token für Fehlertext.
- Dunkelmodus mit dem Farbmodus des Kerns (5.3): Der Link „Build with TinyMCE“ in der Statuszeile des Editors ist lesbar. Der Editor lädt dort sein dunkles Design; die Regel für das helle Design erzwang dunkle Schrift (1,67:1) und gilt jetzt nur noch für 5.1 und 5.2.
- Einstellungsseiten der Administration: Ein Auswahlfeld mit langem Eintrag (Schrift des Themes) machte die Seite bei 375 px 536 px breit; die Hülle des Feldes ist jetzt auf die Spaltenbreite begrenzt.

### Grenzen

- Erreicht schon der Browser den Anbieter nicht, kommt er nicht zur Plattform zurück; dann gibt es keine Meldung. Fehler beim Abruf der Nutzerdaten und SAML 2.0 (`auth_saml2`) zeigen weiter die Meldung des Kerns beziehungsweise des Plugins.

## 0.5.0 (unveröffentlicht)

Version 2026122400: Ankündigungen im Kurs-Header (US-E09-005, OP-7.V09 teilweise). `requires` und `supported` unverändert, keine Datenbankänderung, keine neuen Einstellungen, kein Template-Override.

### Neu

- Schaltfläche „Ankündigung“ im Kurs-Header für Personen mit `mod/forum:addnews`, die nach der Prüfung des Kerns (einschließlich Gruppenmodus) tatsächlich schreiben dürfen. Sie öffnet das Formular im Ankündigungsforum des Kerns.
- Hinweis auf die zuletzt veröffentlichte, gerade sichtbare Ankündigung bis zum Schließen. Zeitgesteuerte Beiträge zählen ab ihrem Anzeigebeginn. Wird die neueste gelöscht oder läuft sie ab, kann eine früher geschlossene ältere wieder erscheinen. Der Stand liegt je Kurs in der Nutzerpräferenz `theme_ltq_announcement_<Kurs>` und ist im Datenschutz-Provider beschrieben.
- Feature-Schlüssel `theme_ltq:announcements` (Standard an; Instanz, Kategorie, Kurs).

### Nicht enthalten

- Versand und Versandzeit bleiben Kernfunktion: Auswahl zum sofortigen Senden im Forumsformular (nur mit `moodle/course:manageactivities`) und Cron mindestens alle 5 Minuten.
- Die übrigen Anteile von OP-7.V09.

### Tests

- PHPUnit: `tests/local/announcement_test.php`, Ergänzung in `tests/privacy/provider_test.php`.

Version 2026122302: Ausgaberegion auf der Kursseite (US-E28-001, EP-01). `requires` und `supported` unverändert, keine Datenbankänderung, keine neuen Einstellungen, kein Template-Override.

### Neu

- Hook `theme_ltq\hook\region_extend` mit der Region `course_after_sections` unter der Abschnittsliste der Kursseite, ausgegeben über `core_renderer::main_content()`. Jeder Beitrag wird einzeln erzeugt und gerendert; ohne Ausgabe bleibt die Seite unverändert.

### Nicht enthalten

- Die übrigen Regionen aus EP-01, die Punkte auf Dashboard, Aktivitätsseite und in der Editor-Werkzeugleiste, das Beispiel-Plugin und die Signaturdatei mit Vertragstest.
- Die Pflicht zur Angabe von Recht und Feature-Schlüssel je Registrierung (ADR-0016 Entscheidung 5) erzwingt der Hook nicht; der Rückruf prüft beides selbst.

### Tests

- PHPUnit: `tests/hook/region_extend_test.php`.

Version 2026122301: Hintergrundbild der Login-Seite (US-E01-001 AK1, US-E15-004 AK1 und AK2). `requires` und `supported` unverändert, keine Datenbankänderung, keine Template-Änderung an der Auszeichnung.

### Neu

- Einstellung „Hintergrundbild der Login-Seite“ (Grundlagen). Das Bild wird beim Speichern mit der Bildbearbeitung des Kerns (GD) als WebP in 768, 1280 und 1920 Pixel Breite erzeugt und ab 992, 1200 und 1400 Pixel Fensterbreite in der Markenfläche gezeigt (`classes/local/login_background.php`). Der Panel-Text steht dann auf einer deckenden Fläche (`primary-950`, Weiß), sein Kontrast hängt nicht vom Bild ab. Ohne Bild bleibt die Login-Seite unverändert.
- JPEG-Fotos mit EXIF-Drehung werden vor dem Umwandeln aufgerichtet. Nach einer fehlgeschlagenen Umwandlung versucht erneutes Speichern derselben Datei es wieder.

### Nicht erfüllt oder nicht geprüft

- Unter 992 Pixel gibt es keine Markenfläche und damit kein Bild.
- Lighthouse Performance (US-E15-004 AK1) und axe-core (AK2) wurden nicht gemessen. Die Zielgröße von 150 KB bis 1280 Pixel wird durch Senken der Qualität bis 50 angestrebt, nicht erzwungen.
- Die EXIF-Drehung von JPEG-Fotos wird nur mit der PHP-Erweiterung `exif` angewendet (Kern-Methode `stored_file::rotate_image()`: 90, 180 und 270 Grad, keine Spiegelungen, nur mit EXIF-Bildmaßen).

### Tests

- PHPUnit: `tests/local/login_background_test.php`.

Version 2026122300: Lernpfad im Kurs (US-E07-003, `neu:theme_lernpfad`, OP-7.V10). `requires` und `supported` unverändert, keine Datenbankänderung, kein neuer Template-Override.

### Neu

- Feature-Schlüssel `theme_ltq:learningpath` („Lernpfad-Layout“) in der Steuerkonsole, Standard aus, schaltbar je Instanz, Kategorie und Kurs (ADR-0013). Ohne `local_ltqconsole` erscheint kein Lernpfad.
- Kursseite für Lernende: geordnete Liste der Stationen über den Kursinhalten mit „Schritt n von m“, Status als Text und Symbol, aktuelle Station hervorgehoben (`aria-current="step"`), senkrecht ohne waagerechtes Scrollen. Klasse `local/learning_path.php`, Template `theme_ltq/learning_path`, Ausgabe über `core_renderer::main_content()`, Regeln in `scss/ltq/_course.scss`.

### Tests

- PHPUnit: `tests/local/learning_path_test.php`.

## 0.4.0 (unveröffentlicht)

Version 2026122100, Inkrement 21 der Phase 7: Überarbeitung der Oberfläche nach [ADR-0030](../../../docs/adr/0030-visuelle-richtung-theme.md) (Richtung „Premium-SaaS-Standard“). `requires` und `supported` unverändert, keine Datenbankänderung, keine neuen Einstellungen, keine Template-Änderung.

### Geändert

- Neues Partial `scss/ltq/_surfaces.scss` nach `course` und vor `assign`, `responsive` und `motion` (`classes/local/scss.php`). Es ändert nur das Aussehen; Navigation, Bedienelemente und Auszeichnung bleiben die von Moodle (Clean Core):
  - eine ruhige Arbeitsfläche statt Grau auf Grau, Haarlinie mit weicher Tiefe statt Rahmen, ein Radius für alle Flächen, je Inhaltsgruppe eine Fläche (keine Box in der Box);
  - ruhigere Schriftskala (h1 bis h4 je eine Stufe kleiner, engere Laufweite für Überschriften), tabellarische Ziffern, Auswahlfarbe und Textcursor aus den Tokens;
  - Kopfleiste mit Navigation als ruhige Pillen, Kursindex als Seitenleiste, aktueller Eintrag auf der Auswahlfläche mit Überschriftenfarbe;
  - Kurskarten mit leichtem Anheben beim Hover; die vom Kern erzeugten Muster (SVG als Daten-URI) werden durch ein Feld in der Markenfarbe des Mandanten ersetzt, in drei Varianten; hochgeladene Kursbilder bleiben;
  - Fortschrittsbalken, Schaltflächen, Formularfelder mit Fokusring, Aufklappmenüs, Reiter der Sekundärnavigation, Abschnitte und Aktivitätszeilen der Kursseite, Tabellen (ruhiges Zebra, Kopfzeile in Sekundärtext);
  - Login mit Verlauf aus der Markenfarbe im Panel, hell und dunkel;
  - im Modus erzwungener Farben (Windows-Kontrastdesign) kehren die Rahmen zurück, wo sonst nur der Schatten die Kante trägt.
- Farben ausschließlich aus Tokens, keine festen Werte; Mandantenfarbe, Atkinson Hyperlegible, Schriftgröße 125 und 150 %, Bewegung reduzieren, heller und dunkler Modus bleiben unverändert wirksam.

### Korrekturen

- Dunkler Modus: Der Link „Build with TinyMCE“ in der Statusleiste des Editors hatte auf der hell bleibenden Haut des Editors einen Kontrast von 1,69:1 (axe `color-contrast`, auch vor 0.4.0). Er nutzt jetzt den dunklen Text der Haut (neutral 700).
- Dunkler Modus: Der aktuelle Eintrag im Kursindex behielt über die Regel mit `#course-index` aus `_boost-dark.scss` die Textfarbe der früheren Primärfläche; auf der neuen Auswahlfläche gilt die Überschriftenfarbe (gefunden in Runde 1 mit Bildschirmfotos).

### Tests

- PHPUnit: `tests/local/surfaces_styles_test.php` (6 Tests: Position des Partials mit und ohne Farbmodus des Kerns, Farben nur aus Tokens, `!important` nur gegen Inline-Stil und Utility-Klassen von Boost, Ersatz nur der erzeugten Muster, Kontrastkorrekturen im kompilierten CSS, Modus erzwungener Farben).
- US-E12-001 AK1: `tests/local/token_colours_test.php` schlägt fehl, sobald ein Theme-SCSS außerhalb von `_tokens.scss` einen Hex-Farbwert enthält (PHPUnit-Prüfung anstelle einer Stylelint-Regel).
- US-E12-010 AK1, AK5: `tests/local/static_analysis_test.php` prüft Versionsvergleiche außerhalb der Kompatibilitätsschicht und Klassen oder Attribute der Bootstrap-4-Schicht. Einziger Fund war der Selektor `.sr-only-focusable` in `_base.scss`; er ist entfernt, die Sprunglinks verwenden seit 5.1 `.visually-hidden-focusable`.
- US-E12-009 AK1: `tests/local/size_budget_test.php` schlägt fehl, wenn das kompilierte CSS von `theme_ltq` mit gzip mehr als 60 KB größer als das von Boost ist oder das JavaScript des Themes 40 KB überschreitet.

## 0.3.1 (unveröffentlicht)

Version 2026122002, Inkrement 20 der Phase 7 (OP-7.Z17). `requires` und `supported` unverändert, keine Datenbankänderung.

### Korrekturen

- Dateiauswahl in Formularen: Der Name der gewählten Datei (`.filepicker-container > a` aus `core_renderer::render_file_picker()`, `.filepicker-filename > a` aus `lib/form/filepicker.js`) ist in hellem und dunklem Modus unterstrichen (`scss/ltq/_base.scss`, axe 4.10.3 `link-in-text-block`, WCAG 2.2 Erfolgskriterium 1.4.1). Ersetzt die Umgehung in `local_ltqteamview/styles.css`, die mit `local_ltqteamview` 0.1.1 entfällt.
- README: Stand auf 0.3.1 gesetzt (stand noch auf 0.2.0), Abschnitt „Dateiauswahl in Formularen“ mit Quellen.

### Tests

- PHPUnit: `tests/local/filepicker_styles_test.php` (2 Tests: Regel im Partial `base` für alle Zweige, kompiliertes CSS des laufenden Zweigs).

## 0.3.0 (2026-12-03, Alpha)

Inkrement 16: Theme-Overrides der Phase 2, Paket 2 (08 Schritt 3b): `neu:theme_bewertungsansicht` (2a), `neu:theme_abgabestatus` (2b, Entscheidung zu OP-7.T12), `neu:theme_kurseditor` (2c), `neu:theme_wl_darstellungsmenue` (2d), Rest `neu:theme_overrides_kurs_dashboard` (2e) und Theme-Anteil von Rest `neu:theme_responsive` (2f), zusammen 35 PT.

### Neu

- Bewertungsfortschritt (US-E06-009 AK1, Paket 2a): Personen mit `mod/assign:grade` sehen auf der Hauptseite der Aufgabe über der Zusammenfassung des Kerns „x von y bewertet, z verspätet, n ohne Abgabe“ als Text und Balken, mit Links auf die Bewertungstabelle mit den Kernfiltern (`status=requiregrading`, `graded`, `notsubmitted`). Zählung nach den Filtern des Kerns, „verspätet“ nach der Frist der Person (Override und Verlängerung). Klasse `local/assign_progress.php`, Template `theme_ltq/assign_grading_progress`.
- Bewertungsansicht (US-E06-001 AK2, AK3): Override T23 `mod_assign/grading_actions` mit „Speichern und nächste“ als erster Primäraktion nach dem Formular, „Benachrichtigen“ nach den Knöpfen; ab 1200 x 700 px Dokument und Bewertung nebeneinander, getrennt scrollend; feste Farben des Kerns (Filter-Popover, Umschalter, Linien, Ziehleiste) an Tokens gebunden; Links im Kopf unterstrichen (axe 4.10.3 `link-in-text-block`).
- Abgabestatus (US-E06-017 AK1 bis AK4, Paket 2b): Region „<Aktivität>: <Status>“ über der Statustabelle des Kerns für Lernende mit Entwurf, Abgabe, Frist abgelaufen, Wiederöffnung und Bewertung, Datum und Uhrzeit der Abgabe in Sprache und Zeitzone der Person, Dateinamen, nächster Schritt und „Jetzt einreichen“ (48 px, GET auf die Bestätigung des Kerns). Kein Renderer-Override von `mod_assign`: Ausgabe über `core_renderer::main_content()` (Entscheidung zu OP-7.T12, Ergänzung in 02 Abschnitt 3.4). Klasse `local/assign_status.php`, Template `theme_ltq/assign_submission_status`.
- Kurseditor (US-E05-003 AK2, US-E05-004 AK3, US-E05-005 AK1, Paket 2c): Override T24 `core_courseformat/local/activitychooser/item` mit einer Zeile Beschreibung je Kachel; Modul `theme_ltq/course_editor`: Titel bleibt nach einem Fehler beim Speichern mit der Eingabe offen, Fehler am Feld und in einer höflichen Live-Region; Ansage der neuen Position nach Ziehen oder „Verschieben nach“ und des Fehlschlags; Aktivitätslisten im Dialog „Verschieben nach“ mit Rolle `group`. Partial `_editor.scss` (Zielgrößen 24 px, Hover und Auswahl der Kacheln, Badge „Verborgen“).
- Darstellung (US-E01-008 AK1 bis AK3, US-E18-008 AK1, US-E12-004 AK1, Paket 2d): Eintrag „Darstellung“ im Benutzermenü statt der drei Farbmodus-Einträge; mit JavaScript nicht modaler Dialog (Template `theme_ltq/appearance_menu`, Modul `theme_ltq/appearance`) mit Schriftgröße 100/125/150 %, Farbmodus, Schrift (Atkinson Hyperlegible) und Bewegung, je 1 Klick ohne Neuladen; Seite „Darstellung“ mit denselben Feldern. Neue Nutzerpräferenzen `theme_ltq_fontscale`, `theme_ltq_readablefont`, `theme_ltq_motion` (Privacy Provider), Attribute am `html`-Element, Tokens in `_base.scss` und `_motion.scss`, Dialog in `_appearance.scss`.
- Primärnavigation (US-E02-004 AK1, AK3, Paket 2e): Hook `primary_extend` mit „Start“, „Meine Kurse“, „Kalender“, „Mitteilungen“, „Hilfe“, Website-Administration nur für Berechtigte; Einstellungen `flatprimarynav` (Standard an) und `helpurl`; `aria-current="page"` für den aktiven Eintrag der Seite (Modul `navigation`).
- Responsive (OP-7.V03, Paket 2f): Teilnehmende mit Initialen ohne Überlappung (24 px) und Auswahl unter der Tabelle auf Bildschirmbreite, versteckter Tooltip der Benachrichtigungseinstellungen ohne Breitenbeitrag; Dashboard-Blöcke (Zeitleiste, Kursübersicht) brechen bei 150 % und 320 px um.

### Geändert

- Vertrag: `OVERRIDES` mit T23 und T24, `USED_PARTIALS` mit Bewertungsansicht (`grading_app`, `grading_panel`, `grading_navigation`, `review_panel`), Einreichungsweg (`user_submission_actionmenu`), Aktivitätsauswahl (`activitychooser`, `modchoosercontainer`, `tabcontent`, `search`, `favourites`, `help`), Dialogen „Verschieben nach“ (`movecm`, `movesection`), `cm/visibility`, `core/inplace_editable`, `core/user_menu`, `core/moremenu` und `theme_boost/primary-drawer-mobile`; neu `CHECKSUM_OVERRIDES` mit Prüfsumme je Zweig für T23 und T24. Verträge 501, 502 und 503 neu aufgezeichnet, bisherige Sätze unverändert.
- `_boost-dark.scss` (5.1, 5.2): Tabs der Aktivitätsauswahl (statische Textfarbe des Kerns), verborgene und verwaiste Abschnitte, Ziel „Hierher verschieben“ und Abschlusslink im Bearbeitungsmodus an Tokens gebunden.
- Benutzermenü: ein Eintrag „Darstellung“ statt „Farbmodus: Hell / Dunkel / Systemeinstellung folgen“; Behat `colour_mode.feature` entsprechend umgestellt. Strings `usermenuitem` und `usermenuitemselected` entfernt.
- Version 2026121400, Release 0.3.0; `requires` und `supported` unverändert.

### Korrekturen aus der CI (QA-Bericht 0.3.0, CI-Runde 1)

- Bewertungstabelle der Aufgabe: Im scrollenden Bereich des Themes (`.ltq-table-region`) verschob die klebende Kopfzeile des Kerns (`top: $navbar-height`) sich um 60 px über die erste Abgabe und verdeckte deren Aktionsmenü; dort klebt sie nicht mehr (5.1 bis 5.3, QA-TH0.3.0-022).
- Farbmodus: `compat` ruft `\theme_boost\colour_mode` nur auf, wenn die Klasse existiert, auch bei Überschreibung der Erkennung in Tests (5.1, 5.2, QA-TH0.3.0-023).
- Dunkelmodus 5.1 und 5.2: Aktivitätsdaten, „Block hinzufügen“ (`.btn-add-content`) mit Hover und Fokus, Hinweis zur Höchstzahl der Abschnitte, Abschlussdialog, Aktionsmenü und Titel verborgener Blöcke sowie kleine Texte der zuletzt besuchten Elemente an Tokens gebunden (QA-TH0.3.0-024, -025, -028).
- Aktivitätsauswahl: Link einer Kachel mindestens 24 px hoch, auch in 5.1 (QA-TH0.3.0-026).
- Behat: „Appearance“ auf der Einstellungsseite im Hauptbereich angeklickt; Bearbeitungsmodus über den Kernschritt mit `editmode.php` und Prüfung des Schalters (QA-TH0.3.0-021, -027).

### Korrekturen aus der CI (QA-Bericht 0.3.0, CI-Runde 2)

- Autovervollständigung: Override T25 `core/form_autocomplete_input` ohne das Attribut `list` am Feld mit Vorschlägen (zeigt im Kern auf eine `ul`, keine `datalist`, und macht `role="combobox"` ungültig, axe `aria-allowed-role` in der Personenwahl der Bewertungsansicht, alle Zweige) und mit `aria-controls` auf die Vorschlagsliste (ARIA 1.2, bei geöffneter Liste axe `aria-required-attr`). Verhalten unverändert, `core/form-autocomplete` liest `list` nicht. Vertrag mit `OVERRIDES` und `CHECKSUM_OVERRIDES` um T25 ergänzt, Kern-Template 501, 502 und 503 gleich (QA-TH0.3.0-029).

### Korrekturen aus den Reviews (QA-Bericht 0.3.0, Runde 2)

- Bewertungsfortschritt: „bewertet“ folgt der Bedingung des Kernfilters `graded` (Bewertung neuer als die letzte Abgabe, unabhängig vom Status), ein bewerteter Entwurf und eine Bewertung ohne Abgabe zählen mit; Zahl am Link und Zeilen der gefilterten Tabelle stimmen überein (QA-TH0.3.0-001).
- Bewertungsfortschritt: Fristen aller Personen mit fester Zahl von Abfragen (Overrides der Aufgabe, Gruppenmitgliedschaften und relative Kursdaten je einmal), keine Abfragen mehr je Person (QA-TH0.3.0-002).
- Aktivitätsauswahl: Das Symbol einer Kachel schrumpft nicht mehr und überdeckt den Namen nicht (QA-TH0.3.0-003).
- Kurseditor: Nur Titel von Abschnitten und Aktivitäten werden nach einem Fehler wieder geöffnet; öffnet sich das Feld nicht innerhalb von 2 s, erscheint die Meldung des Kerns (QA-TH0.3.0-005). Die Beobachtung der Dialoge läuft höchstens einmal je Bildaufbau und nur in Dialogen des Kerns (QA-TH0.3.0-006).
- Abgabestatus: Aktivitätsname nur einmal escaped (QA-TH0.3.0-007); Datum mit führender Null (TT.MM.JJJJ, QA-TH0.3.0-012); Überschrift h2 unter dem h1 der Aktivität, Entwurf im Ton Warnung (QA-TH0.3.0-013).
- Renderer: Fehler der Statusbereiche (`\Throwable`, auch `TypeError` aus einer anderen API von `mod_assign`) werden als Debugging-Meldung berichtet, die Seite des Kerns bleibt (QA-TH0.3.0-008).
- Behat: Schritte zu Schaltflächen auf den eigenen Bereich eingeschränkt (QA-TH0.3.0-009); Primärnavigation mit „Meine Kurse“, höchstens fünf Einträgen und ohne „Mehr“-Menü (QA-TH0.3.0-015).
- CI: Die MariaDB-Einträge von `theme/ltq` laufen mit `local/ltqconsole` wie im Auftrag; `version.php` bleibt ohne harte Abhängigkeit (QA-TH0.3.0-010, OP-7.V13).
- Darstellung: Option „Systemeinstellung folgen“ für Bewegung (QA-TH0.3.0-011); der Dialog steht im DOM direkt nach dem Benutzermenü, Escape schließt ihn auch nach dem Verlassen (QA-TH0.3.0-014).
- Hilfe: Eintrag nur mit `helpurl` oder einer bewusst gesetzten Dokumentation der Website, nicht mehr mit `https://docs.moodle.org` (QA-TH0.3.0-016).
- Upstream-Vermerke: T24 mit den richtigen Unterschieden je Zweig (QA-TH0.3.0-017), T01 mit dem Bezug zu US-E02-004 (QA-TH0.3.0-019).
- PHPUnit für die Eingangsbestätigung des Kerns nach dem Einreichen (QA-TH0.3.0-020).

### Tests

- PHPUnit: `assign_progress_test`, `assign_status_test`, `appearance_test`, `primary_navigation_test`, `package2_styles_test`, Erweiterungen in `hook_callbacks_test`, `core_renderer_test`, `provider_test` und `template_contract_test` (Prüfsummen, Pfade für `mod_assign`; CI-Runde 2: `test_autocomplete_input_without_list` für T25).
- Behat ohne JavaScript: `assign.feature`, `appearance.feature`, `primary_navigation.feature`; mit JavaScript und axe (CI): `package2_accessibility.feature`.

### Zurückgestellt (je eigenes Inkrement)

- US-E06-017 AK1 auf Kursseite und Fristenübersicht (mit `block_ltqnext`, OP-7.V04), Filter „verspätet“ (Kern, OP-7.V15), Wortlaut der Kern-Statustabelle (Preset, OP-7.V16), US-E06-010 (R2).
- US-E02-002 AK1 bis AK3 (Fristen und Dashboard, `block_timeline` ab 5.3 React, Dashboard-Layout R2), T12 `core/activity_header`, T13 `section`, T14 Aktivitätskarte.
- US-E04-001 AK3 LCP (`neu:wl_a11y_ci`), US-E12-004 AK2 und AK3.
- R1.5: `neu:theme_kommunikation_overrides` (OP-7.V09), `neu:theme_fortschritt` (OP-7.V05), `neu:theme_lernpfad` (OP-7.V10), `neu:theme_appstil` (OP-7.V11), `neu:theme_diagramme_a11y` (OP-7.V12).

## 0.2.0 (2026-12-03, Alpha)

Inkrement 15: Theme-Overrides der Phase 2, Paket 1 (08 Schritt 3b): Teile von `neu:theme_overrides_kurs_dashboard` und `neu:theme_responsive`, zusammen 33 PT.

### Neu

- Kurs-Header (US-E03-001 AK1 bis AK3, OP-7.N02): Fortschritt in Prozent, Anzahl und Balken sowie „Weiter lernen“ bzw. „Kurs starten“ unter dem Titel der Kursseite, mit denselben Daten wie `block_ltqnext` (`\block_ltqnext\local\store::course()`). Nur für Lernende; ohne Abschlussverfolgung ohne Fortschritt und ohne leeres Element; ohne `block_ltqnext` oder mit ausgeschaltetem Feature ist der Kopf der von Boost. Der Fortschritt folgt dem manuellen Abschluss ohne Neuladen (Modul `course_header`).
- Abschlussbedingungen als Text (US-E03-003): Override T15 `core_courseformat/local/content/cm/completion`; Lernende sehen jede automatische Bedingung mit Status „Done:“, „To do:“ oder „Failed:“ als Liste statt im Dropdown. Der manuelle Abschlussknopf bleibt Kern (zugänglicher Name mit Aktivitätsname und Status).
- Gesperrte Aktivitäten (US-E03-007): Override T16 `core_courseformat/local/content/cm/availability` mit der Kennzeichnung „Gesperrt“ vor den Voraussetzungen des Kerns (Links und Daten in Sprache und Zeitzone der Person).
- Aktivitätsnavigation (US-E03-009): Override T17 `core_course/activity_navigation` und Methode `activity_navigation()` des vorhandenen Renderers: „Zurück: Name“ und „Weiter: Name“, Ziele 44 x 44 px, die gesperrte nächste Aktivität mit Grund, Link auf die nächste verfügbare; auch neben dem Kursindex.
- Abschnitte (US-E03-002): Erstzustand für Lernende über die Kern-Präferenz (`contentcollapsed`), nur der aktuelle bzw. erste offene Abschnitt aufgeklappt; Abschnittsköpfe mit Zielgröße und sichtbarem Fokus.
- Sprunglinks (US-E02-009): Override T07 `core/skip_links`, Fokusstil aus Tokens, der Link führt den Fokus auf die Hauptüberschrift; der erste Tab erreicht immer den Sprunglink (Modul `navigation`).
- Kursübersicht (US-E02-003): Override T19 `block_myoverview/view-cards` mit Fortschritt als Zahl und Balken; Kurse ohne Bild erhalten das Muster in der Primärfarbe des Themes (`get_generated_color_for_id()`).
- Responsive (US-E04-001 AK1, AK2, AK4; US-E04-002 AK1 bis AK3): Partial `_responsive.scss` (Reflow bei 320 px und 200 % Schrift, Datumsangaben im Aktivitätskopf, tertiäre Navigation, Bilder, Tabellen), Zielgrößen 24 px für Kontrollkästchen, Symbolschaltflächen, Kursindex und Abschlussknöpfe, 44 px für primäre Aktionen nach der Liste `classes/local/primary_actions.php`, Mobilmenü mit 44 px hohen Einträgen und Escape; Modul `table_region` für breite Tabellen in einem beschrifteten, per Tastatur fokussierbaren Bereich (Bewertungsübersicht im Container `.gradeparent`).
- Referenzseiten (docs/qa/referenzseiten.md, Lernende und Lehrende): Kopf von Kalender-Terminen und Bewertungsbereich der Aufgabe im Dunkelmodus an Tokens gebunden, abgeblendete Aktivitäten im Kursindex (5.1, 5.2 mit festen Farben) an `--ltq-color-text-muted`, Menüleiste von TinyMCE unter 480 px mit Umbruch, Zeilen der tertiären Navigation ohne negativen Rand, Hilfesymbole und Kontrollkästchen der Bewertungsansicht mit 24 px.
- Partial `_course.scss` für Kurs-Header, Abschlussliste, Kennzeichnung „Gesperrt“, Aktivitätsnavigation, Abschnittsköpfe, Kurskarten und Sprunglinks, nur Tokens und logische Eigenschaften.
- Upstream-Vermerk (Kern-Datei, Zweige, Grund) in allen Overrides, auch in T01, T03, T04, T11 und `admin_setting_tabs` (dort fehlten `@copyright` und `@license`, ergänzt).

### Geändert

- `core/full_header` (T11): Kurs-Header (`courseheader`) in eigener Zeile unter dem Titel statt neben den Brotkrumen; ohne Inhalt entfällt der Container.
- Vertragsdaten: `template_contract` erkennt Eltern-Templates (`<`) und Blöcke (`$`), ordnet Kern-Subsysteme (`core_course`, `core_courseformat`) und Plugin-Typen (`block`) ihren Verzeichnissen zu und beobachtet zusätzlich die Kern-Templates um die Overrides (`USED_PARTIALS`); die Verträge der Zweige 501, 502 und 503 sind neu aufgezeichnet, die bisherigen Sätze unverändert.
- Version 2026121300, Release 0.2.0; `requires` und `supported` unverändert.

### Korrekturen aus den Reviews (QA-Bericht 0.2.0, Runde 2)

- Schalter (`form-switch`) behalten ihre Form: 48 x 24 px statt quadratischer 24 px (QA-TH0.2.0-001).
- `table_region` prüft Tabellen nach dem Sortieren, Filtern und Blättern dynamischer Kern-Tabellen erneut (Ereignis `tableContentRefreshed`, Beobachtung des Hauptbereichs); Name aus der nächsten Überschrift vor der Tabelle, laufende Nummer bei gleichen Namen (QA-TH0.2.0-002, -016).
- Ab 5.3: Override `core_courseformat/local/linearnavigation/footer_content` und Renderer-Methode `render_local__linearnavigation__footer_content()`; neben der Aktivitätsnavigation des Themes zeigt die Fußleiste des Kerns nur Abschlussknopf und „Back to course“ (QA-TH0.2.0-003).
- Abschlussliste fällt auf das Dropdown des Kerns zurück, wenn der Kern keine Bedingungen liefert (QA-TH0.2.0-006).
- Kurs-Header: Live-Aktualisierung nur für Aktivitäten, die `block_ltqnext` zählt (`data-cmids`), Fortschritt als höfliche Live-Region, „Weiter lernen“ 48 px, englischer String „{$a}%“ (QA-TH0.2.0-008, -017).
- Erster Tab: Klick oder Fragment in der Adresse setzt den Startpunkt wie in Boost (QA-TH0.2.0-009).
- Aktivitätsnavigation unter 576 px mit Abstand zum Kursindex-Umschalter und zur Fußleiste (QA-TH0.2.0-018).
- Override-Nummern nach 02 (T07, T15, T16, T17, T19); Vertrag beobachtet `block_myoverview/progress-bar` (QA-TH0.2.0-005, -011).

### Tests

- PHPUnit: Kurs-Header mit und ohne `block_ltqnext` (übersprungen ohne Block), Erstzustand der Abschnitte, primäre Aktionen, Aktivitätsnavigation (normal, gesperrt, Ende, leer), Kursbild-Farbe und Kontrast, Module je Seite, Upstream-Vermerk und Pfade im Vertragstest.
- PHPUnit nach den Reviews: Schalter-Regel, Zusatzschlüssel der Overrides aus den Exportern des Kerns (`override_context_test`), Renderer mit `block_ltqnext`, Fußleiste der linearen Navigation (5.3), mitgezählte Aktivitäten des Kurs-Headers.
- Behat ohne JavaScript `course_page.feature`, mit JavaScript und axe `course_page_accessibility.feature` (Hell, Dunkel, 320 px, Tastatur, Mobilmenü, Zielgrößen 320 und 360 px, Kurskarten mit Suche, Tabellenbereich nach dem Sortieren, Abschnittszustand nach neuer Anmeldung).

### Zurückgestellt (je eigenes Inkrement, 77 PT)

Im Register als nächste Pakete OP-7.V02 bis OP-7.V12.

- Rest `neu:theme_overrides_kurs_dashboard` (4 PT): US-E02-004 flache Primärnavigation (ab 5.3 React, nur über `primary_extend` und Tokens, mit T01, T09, T10), US-E02-002 AK3 Dashboard mobil (braucht `layout_dashboard`), T14 Aktivitätskarte (US-E03-011, R2).
- Rest `neu:theme_responsive` (3 PT): US-E04-001 AK3 LCP mit Lighthouse in der CI (`neu:wl_a11y_ci`).
- `neu:theme_abgabestatus` (6 PT): Statusanzeige der Aufgabe ist `html_table` ohne Template; braucht eine Architekturentscheidung (Ausnahme für den Renderer von `mod_assign` oder Sprachanpassung per Preset).
- `neu:theme_fortschritt` (8 PT, R1.5), `neu:theme_bewertungsansicht` (8 PT), `neu:theme_kurseditor` (8 PT), `neu:theme_wl_darstellungsmenue` (8 PT), `neu:theme_kommunikation_overrides` (16 PT, R1.5), `neu:theme_lernpfad` (7 PT, R1.5), `neu:theme_appstil` (5 PT, R1.5), `neu:theme_diagramme_a11y` (4 PT, R1.5).

## 0.1.3 (2026-12-02, Alpha)

Behebung OP-7.T03: Kontrast der Status-, Badge- und Feedbackfarben des Kerns im Dunkelmodus.

### Behoben

- Ursache: Boost und die Plugin-Stylesheets des Kerns schreiben Status- und Ergebnisfarben als feste Werte zur Build-Zeit (`$success` #357a32 und `$danger` #ca3120 in `theme/boost/scss/moodle/modules.scss`, `color: black` und helle Flächen in `mod/assign/styles.css`, `mod/quiz/styles.css` und `grade/report/user/styles.css`, weißer Text von `.badge` und `.text-bg-*`, weiße Hover-Schrift der Subtle-Schaltflächen). Sie folgen weder `data-bs-theme` noch der Token-Brücke; im Dunkelmodus des Themes lagen „Erledigt“ bei 3,5:1 und „Nicht bewertet“ bei 1,1:1.
- Neues Partial `scss/ltq/_status.scss` (alle Zweige, Dunkelmodus): Bedingungen des automatischen Abschlusses (5.2, 5.3) und Abschlussstatus im Kursindex, Abgabe- und Bewertungsstatus sowie Bewertungstabelle von `mod_assign`, bewerteter Versuch in `mod_quiz`, bestanden und nicht bestanden, Nutzerbericht der Bewertungen und Textlinks in Hinweisen (5.3) an Feedback- und Flächen-Tokens gebunden. In beiden Modi: die Hervorhebung im Testbericht (`#page-mod-quiz-report .highlight`, auch hell nur 3,8:1, wie in Boost) und Schaltflächen in Hinweisen.
- Schaltflächen in Hinweisen (QA-TH0.1.3-003): Die Linkregel des Kerns (`.alert-<farbe> a`) übersteuert die Schriftfarbe von `.btn`. Die Linkregel des Themes gilt nur noch für Textlinks (`a:not(.btn)`), Schaltflächen in Hinweisen nutzen wieder ihre eigenen Variablen (dunkel vorher 1,4:1, beim Hover 1,0:1; hell vorher 3,4:1 bzw. 1,6:1 für eine Primärschaltfläche in einem Info- bzw. Warnhinweis, jetzt 4,9:1).
- `_boost.scss`: Badges und `.text-bg-*` in Primär, Erfolg, Gefahr, Warnung und Info mit Solid- und On-Solid-Token (auch die Abschluss-Badges von 5.1; vorher 2,2:1 bis 2,5:1 im Dunkelmodus, Warnung ohne Textklasse 2,4:1 auch hell), Umriss-Schaltflächen Erfolg, Warnung und Info aus Feedback-Tokens, aktuelle Seite im Kursindex aus den Primär-Tokens (verborgene geöffnete Aktivität vorher 1,2:1 hell und 2,0:1 dunkel).
- Abschlussknöpfe im Hover und Fokus (QA-TH0.1.3-001): Die Subtle-Schaltflächen des Kerns („Erledigt“ ist `.btn-subtle-success`, „Als erledigt markieren“ und „Zu erledigen“ sind `.btn-subtle-body`) folgen im Dunkelmodus beim Hover und bei `:focus-visible` den Solid- und On-Solid-Tokens bzw. den neutralen Aktions-Tokens, ebenso Primär, Sekundär, Gefahr, Warnung und Info. Vorher „Erledigt“ 2,2:1 (alle Zweige) und „Als erledigt markieren“ 2,5:1 (5.1, 5.2), jetzt 8,3:1 und 11,4:1.
- `_boost-dark.scss` (5.1, 5.2): Aktivitätskopf mit Abschluss, Daten und Beschreibung, in 5.1 `.activity-header` selbst und in 5.2 `.activity-details` (QA-TH0.1.3-002, 5.1 vorher 1,05:1), verborgene Aktivität auf der Kursseite (feste helle Fläche, Symbol und Badges mit `mix-blend-mode: multiply`, auch beim Hover im Bearbeitungsmodus), Fragenkästen, Testauswertung und feste Spalten in `mod_quiz` aus Tokens; Abschluss-Badges von 5.1 ohne `mix-blend-mode: multiply`, das Text und Fläche auf dunkler Seite fast schwarz machte.
- Die Werte der Tokens bleiben unverändert: Die Paare erreichen 4,5:1 (Text) bzw. 3:1 (Symbole), es fehlte die Bindung der Kern-Selektoren.

### Abwägungen im hellen Modus

- Warnung (QA-TH0.1.3-008): `.text-bg-warning` und `.badge.bg-warning.text-dark` behalten hell die dunklere Schrift des Kerns (8,7:1 und 6,7:1); nur `.badge.bg-warning` ohne Textklasse nimmt hell die On-Solid-Farbe (vorher 2,4:1, jetzt 6,1:1). Im Dunkelmodus gilt für alle drei die On-Solid-Farbe (7,6:1).
- Schaltflächen in Hinweisen zeigen hell wieder ihre eigenen Farben statt der Linkfarbe des Hinweises. Dadurch sinkt der Kontrast einer Umriss-Schaltfläche Gefahr in einem Info-Hinweis von 15,7:1 auf 8,6:1 und einer Sekundärschaltfläche von 16,8:1 auf 16,7:1; beide bleiben über 7:1. Bewusste Abwägung: Die Linkfarbe des Hinweises machte Primärschaltflächen unlesbar (3,4:1 und 1,6:1).

### Tests

- PHPUnit `tests/local/status_contrast_test.php`: Kontrast aller verwendeten Token-Paare im Dunkelmodus (und in beiden Modi für Badges, Umriss-Schaltflächen, Schaltflächen in Hinweisen und Kursindex) aus `_tokens.scss`, darunter Hover der Subtle-Schaltflächen, Aktivitätskopf 5.1 und verborgene Aktivität; Bindung der Kern-Selektoren an diese Tokens; Partial in allen Zweigen; Rücksetzen der Feature Detection in `tearDown()`.
- PHPUnit `tests/local/status_cascade_test.php` (neu, QA-TH0.1.3-004): kompiliert das Theme mit Boost des laufenden Zweigs und den Stylesheets von `mod_assign`, `mod_quiz` und Nutzerbericht und prüft, dass jede Bindung die Kaskade (Wichtigkeit, Spezifität, Reihenfolge) gegen die Regeln des Kerns für dieselbe Eigenschaft gewinnt; die CI-Matrix führt das auf 5.1, 5.2 und 5.3 aus.
- Behat `@javascript @accessibility` `tests/behat/status_colours.feature`: Lernende mit erledigtem Abschluss und eingereichter Aufgabe, axe auf Abschlussbedingungen und Abgabestatus sowie auf den manuellen Abschlussknopf „Erledigt“ im Hover, in Hell und Dunkel.
- `local_ltqtemplates`: Die Szenarien der Startvorlagen-Kurse in `tests/behat/accessibility.feature` laufen zusätzlich in `theme_ltq` hell und dunkel (vorher nur Boost, Vermerk im QA-Bericht `local_ltqtemplates` 0.1.0).

## 0.1.2 (2026-12-02, Alpha)

Inkrement 4: Login-Slot für den Builder.

### Neu

- Slot `login` wird auf der Login-Seite ausgegeben: Inhalt des Slots um die Kernausgabe herum, die Kernausgabe (Formular, Identitätsanbieter, Meldungen) erscheint unverändert an der Marke `slot_content::CORE_MARKER`; ohne Marke steht der Slot vor der Kernausgabe, ohne Inhalt bleibt die Login-Seite unverändert. Kein weiteres Template-Override.
- Tests für den Login-Slot mit und ohne Marke.

### Behoben

- `.btn-outline-danger` und `blockquote` aus Tokens: Boost 5.1 und 5.2 kompilieren beide Farben statisch, im Dunkelmodus lag der Kontrast unter 4,5:1 (CI von Inkrement 4).

### Behoben nach dem Review

- Der Slot `login` erscheint nur auf der Login-Seite (Seitentyp `login-index`); Registrierung, Passwort vergessen, MFA, Altersprüfung und OAuth 2 mit dem Layout `login` bleiben unverändert (QA-B0.2.0-005).

## 0.1.1 (2026-12-01, Alpha)

Inkrement 3: Slot für den Builder.

### Neu

- Hook `\theme_ltq\hook\slot_content` mit den Slots `frontpage` (wirksam) und `login` (vorbereitet); der Renderer gibt den Slot `frontpage` im Hauptbereich der Startseite vor der Kernausgabe aus, ohne Inhalt bleibt die Kernausgabe unverändert, ein fehlerhafter Rückruf leert nur den Slot.
- Öffentliche Klasse `\theme_ltq\api\palette` für den Lesezugriff auf Farb-Tokens in Hell und Dunkel einschließlich Markenfarbe; `brand::compute()` liefert zusätzlich den Token-Satz.
- Tests für Slot mit und ohne Rückruf, Reihenfolge, Fehlergrenze und Palette.

## 0.1.0 (2026-11-30, Alpha)

Inkrement 2: Grundgerüst des Themes.

### Neu

- Boost-Child `theme_ltq` mit SCSS-Callbacks (pre, main, extra, precompiled), einem Renderer und Einstellungen in Stufen (Grundlagen, Farbmodus, Erweitert), über die Admin-Suche auffindbar.
- Design-Tokens als CSS Custom Properties `--ltq-*` (global, semantisch hell und dunkel, Komponente), generiert mit `cli/build_tokens.php` aus der DTCG-Datei des Design-Systems; Brücke auf Bootstrap (`--bs-*`, Grauskala, Kanalwerte) und ab 5.3 auf das Moodle Design System (`--mds-*`) per Feature Detection.
- Markenfarbe mit Kontrastprüfung beim Speichern: ungültige Werte werden abgelehnt, nicht konforme Farben auf die nächste konforme Stufe korrigiert, Eingabe und Variante werden angezeigt (US-E15-001 AK2).
- Zusätzliches SCSS mit Syntaxprüfung und Staging-Kompilierung; ungültiger Code wird nie live geschaltet, vorkompiliertes CSS als Rückfall (US-E12-015).
- Farbmodus nach US-E12-003: Kern-Farbmodus ab 5.3, eigene Schicht für 5.1 und 5.2; externes Startskript ohne Aufblitzen; Umschalter in Kopfleiste (1 Klick, auch auf der Login-Seite ohne Anmeldung), Benutzermenü und Einstellungsseite „Darstellung“; Kopfleisten-Umschalter abschaltbar; Übernahme der Wahl nach dem Login nur ohne vorhandene Präferenz; einmalige Migration der eigenen Präferenz nach einem Upgrade auf 5.3.
- Kompatibilitätsschicht `\theme_ltq\local\compat` (Kern-Farbmodus, React und Design System, Benutzermenü-Einträge).
- Template-Overrides T01 `theme_boost/navbar`, T03 `theme_boost/footer`, T04 `theme_boost/login`, T11 `core/full_header` und `theme_boost/admin_setting_tabs` (Reiter mit `role="presentation"`, `aria-controls`, `aria-labelledby`) mit Vertragstests gegen die Kern-Templates der Zweige 5.1 bis 5.3.
- Dunkelmodus auf 5.1 und 5.2 deckt alle Flächen ab, die Boost dort fest weiß kompiliert, einschließlich der Login-Seite; Button-Tokens gelten in beiden Modi.
- Schriften Inter Variable und Atkinson Hyperlegible lokal (SIL OFL 1.1) mit Lizenztexten und `thirdpartylibs.xml`.
- RTL ausschließlich über logische Eigenschaften, reduzierte Bewegung, unterstrichene Links im Fließtext.
- SVG-Logos werden von Skripten und externen Verweisen bereinigt; Alternativtext ist Pflicht, sobald ein Logo gesetzt ist.
- Privacy Provider für die Präferenz `theme_ltq_colourmode`.
- Recht `theme/ltq:editexpertscss` für das zusätzliche SCSS.
- PHPUnit- und Behat-Tests, CI-Einträge für Moodle 5.1, 5.2 und 5.3 mit PostgreSQL und MariaDB.

### Korrekturen aus dem QA-Review (Runde 2)

- Zusätzliches SCSS darf keine Farb-Tokens und Farb-Brücken (`--ltq-*`, `--bs-*`, `--mds-*`) setzen (QA-T0.1.0-001).
- Gespeichertes zusätzliches SCSS wird bei jeder Kompilierung erneut geprüft und bei einem Fehler weggelassen; Hinweis über Status-Check und Einstellungsseite (QA-T0.1.0-002).
- Kommentare am Zeilenende in den Partials als `/* */`, damit das vorkompilierte Ersatz-CSS gültig ist (QA-T0.1.0-003).
- Ab 5.3 wird der Kern-Farbmodus nur genutzt, wenn er eingeschaltet ist; sonst läuft die eigene Schicht weiter, mit Hinweis und Status-Check (QA-T0.1.0-004).
- Die Installation ändert die Konfiguration von `theme_boost` nicht mehr; `db/install.php` entfällt (QA-T0.1.0-005).
- Keine YUI-Reset- und Basis-Stylesheets mehr (`$THEME->yuicssmodules = []`, QA-T0.1.0-006).
- Fehlermeldungen der Einstellungen mit `role="alert"`, `aria-describedby` und `aria-invalid` (QA-T0.1.0-007), nur noch einfach maskiert (QA-T0.1.0-012).
- SVG-Bereinigung per Erlaubnisliste (QA-T0.1.0-008).
- Farbmodus-Modul auf jeder Seite, auch bei ausgeblendetem Umschalter (QA-T0.1.0-009).
- Vertragstests: ersetzte Partials beobachtet, alle Templates müssen zum selben Zweig passen (QA-T0.1.0-010).
- Alternativtext des Logos über `format_string()` (QA-T0.1.0-013).
- Kontrastprüfung der Markenfarbe auch im Hochkontrast-Modus wie im Token-Build (QA-T0.1.0-015).
- Kein zweites Startskript, wenn der Kern-Farbmodus sein eigenes einfügt (QA-T0.1.0-016).
- Schriftversionen in `thirdpartylibs.xml`, Kommentar im Footer-Override, Bezeichnung der Option Noto Sans (QA-T0.1.0-017).
