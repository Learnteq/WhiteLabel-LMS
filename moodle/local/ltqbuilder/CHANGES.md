# Änderungen local_ltqbuilder

## Unveröffentlicht

### Behoben

- Die Tabellen der Seiten und der Revisionen stehen in einem eigenen Scrollbereich (`table-responsive`). Auf schmalen Bildschirmen schob die Seitentabelle beim Laden die ganze Seite in die Breite, bis das Theme sie nachträglich einfasste; in Boost blieb es dabei. Nur Templates, keine Versionsänderung.
- Die Aktionslinks der Seitentabelle sind mindestens 24 Pixel hoch (WCAG 2.2, 2.5.8). Seit die Tabelle im Scrollbereich steht, waren sie 22 Pixel hoch und standen eng untereinander; der Barrierefreiheitstest der Seite schlug auf Moodle 5.3 fehl.

## 0.2.1 (2026-12-23, Alpha)

### Behoben

- Fehlende Ereignisse nach US-E28-002 AK1 (07, Abschnitt 7.2): `page_unpublished` beim Zurücknehmen der Veröffentlichung, `pages_imported` beim Import eines Seitenpakets, `starter_installed` bei der Installation einer Starter-Site.

## 0.2.0 (2026-12-02, Alpha)

Inkrement 4, Teil A: visueller Editor (OP-7.B03) und Schriften in der Vorschau (OP-7.B01). Teil B: restliche MVP-Blocktypen (OP-7.B02), Login-Slot, Starter-Sites, Export und Import.

### Behoben nach dem Review (QA-B0.2.0-001 bis -012)

- Sicherheit: Der Strukturbaum las Texte der Blöcke über `innerHTML` eines Elements im Editor-Dokument, Markup in einer Überschrift lief beim Öffnen des Editors (gespeichertes DOM-XSS). Klartext-Eigenschaften werden jetzt unverändert als Text gesetzt, Rich-Text nur in einem inerten Dokument (`DOMParser`, `util.htmlToText()`) zu Text reduziert (QA-B0.2.0-001).
- Starter-Sites: Installieren und Entfernen verlangen zusätzlich `moodle/site:config`, weil sie das Menü und die Markenfarbe der Site ändern; die Prüfung steht in `installer::CAPABILITIES` und `installer::require_capabilities()` und gilt auch in `install()` und `remove()` (QA-B0.2.0-002).
- Import: Gelesene Bytes werden gegen die angegebene Größe, das Restbudget des Pakets und das Kompressionsverhältnis begrenzt; eine falsche Größenangabe weist das Paket ab (Zeichenkette `importsize`, QA-B0.2.0-003).
- Import: Sperre und Entwurf werden vor dem Austausch der Medien geprüft, ersetzte Dateien liegen bis zum Speichern unter `/importbackup/`, bei einem Fehler kommen sie zurück und eine neu angelegte Seite wird wieder gelöscht (QA-B0.2.0-004).
- Lokale Sicherung im Browser: Schlüssel mit Person und Seite, höchstens 24 Stunden, Kopien anderer Personen und abgelaufene Kopien werden beim Start des Editors entfernt, die Login-Seite entfernt alle Kopien (Modul `local/editor/backup`, Hook `before_footer_html_generation`); Datenschutz-Metadaten nennen Cache und Browser-Kopie (QA-B0.2.0-006).
- Vorschau: Header `Content-Security-Policy: sandbox allow-scripts; frame-ancestors 'self'` auch beim direkten Aufruf (`preview_document::http_headers()`, QA-B0.2.0-007).
- Rückgängig und Wiederholen fokussieren das betroffene Element und sagen an, was zurückgenommen oder wiederholt wurde („Rückgängig: Entfernen von Abschnitt 2: Kurse.“); Abschnitte mit Blöcken werden erst nach Bestätigung entfernt (QA-B0.2.0-008).
- Cache `previewdocs`: ein Eintrag je Seite und Person mit den drei neuesten Fassungen statt eines Eintrags je Vorschau (QA-B0.2.0-009).
- Logoleiste: Der Link gehört zum Bild und entfällt mit ihm, kein leerer Link (QA-B0.2.0-010).
- Starter-Sites: Inhalte unter CC0 1.0 statt CC BY-SA 4.0, keine Pflicht zur Namensnennung auf der Kundensite (QA-B0.2.0-011).
- Starter-Sites: „Beispielinhalte entfernen“ stellt auch einen unveröffentlichten Entwurf der vorherigen Startseite wieder als Entwurf her, die Aufbewahrung behält die Revisionen des Manifests, Installieren und Entfernen laufen unter einer Sperre (QA-B0.2.0-012).

### Neu (Teil B)

- Blocktypen B04 `imagetext`, B07 `categorytiles`, B09 `faq`, B10 `testimonial`, B11 `stats` (Modul `block_stats`), B12 `video`, B13 `events`, B14 `logos`, B15 `contact`, B16 `loginform` mit Schema, Template, Fakten für die Prüfregeln und Tests; `base::get_files()` für Datei-Verweise ohne Bild (Video, Untertitel), die beim Speichern gestempelt werden; Annotation `contentMediaType` im Validator.
- Editor: Dateiauswahl nach Medientyp, Beschriftungen je Blocktyp (`prop:<typ>/<name>`), Login-Block auf der Login-Seite nicht entfernbar (`_get_block_types` liefert `provides`); Medien der Seite auch als MP4, WebM und WebVTT.
- Login-Seite: „Login-Seite anlegen“, Slot `login` mit Kern-Formular an der Stelle des Login-Blocks (`theme_ltq` 0.1.2).
- Starter-Sites SS01 bis SS05 als Pakete nach Schema `ltq-starter` (zweisprachig, eigene Grafiken und Inhalte CC0 1.0); Verwaltungsseite mit Vorschau ohne Datenänderung (Startseite und Kursseite, Hell und Dunkel), Installation in 2 Klicks, „Beispielinhalte entfernen“ nur für die im Manifest gelisteten Objekte.
- Export und Import von Seiten als ZIP (`ltq-page-package`, Schema `ltq-export`) mit Schutz gegen Zip-Slip und Zip-Bomben; unbekannte Blocktypen bleiben erhalten.
- `page_manager::withdraw()`, `page_manager::delete_page()`, Ereignis `page_deleted`.
- Tests: PHPUnit für alle neuen Blöcke, Starter-Sites (Prüfregeln R01 bis R11 für alle Pakete in beiden Sprachen, auch mit den Tokens von `theme_ltq`; Vorschau ohne neue Datensätze; Installation, Entfernen, Rückbau bei Fehlern), Export und Import, Login-Slot; Behat ohne JavaScript für Installation und Entfernen, Vorschau und Login-Seite; `@javascript @accessibility` je Starter-Site (Hell, drei auch Dunkel) und Vorschau-Dialog; `@javascript` für neue Blöcke im Editor.

### Neu

- Visueller Editor `editor.php` aus AMD-Modulen auf `core/reactive`, `core/sortable_list`, `core/modal`, `core_form/modalform` und TinyMCE: Strukturbaum nach WAI-ARIA mit Tastatur, Menü-Alternative und Drag and Drop, Blockbibliothek mit Suche und Kategorien, Eigenschaften aus dem Blockschema mit Fehlern am Feld, Prüfleiste mit Sprung zum Feld, Vorschau-Leiste (360, 768, 1280 px, Hell, Dunkel, RTL, Ansicht als Rolle), Speichern mit Sperre, Übernahme mit `managepages`, automatische Sicherung, Rückgängig und Wiederholen, Revisionsvergleich auf Blockebene mit Wiederherstellen. Ansagen jeder Änderung in einer Live-Region.
- Live-Vorschau ungespeicherter Dokumente: `_check_page` und `_get_preview_url` nehmen ein Dokument an; die Vorschau rendert es aus dem Cache `previewdocs`, ohne Revision. „Ansicht als“ steht im Vorschau-Token.
- Webservices `_get_revisions`, `_compare_revisions`, `_get_media`; `_acquire_lock` mit `takeover`; `_get_page` mit Name und Zeit der Sperre und Betrachtern; `_get_block_types` mit Namen der Eigenschaften und Werte sowie Rich-Text-Feldern (`base::get_richtext_fields()`).
- Modales Formular `media_form` für die Medien der Seite (File API, nur mit Sperre).
- Schriften-Endpunkt `font.php` für die sandboxed Vorschau mit `Access-Control-Allow-Origin: null`, nur deklarierte Schriftdateien des Themes und nur mit gültigem Vorschau-Token; Cache `fontfaces`.
- Übersicht mit „Editor öffnen“; die JSON-Bearbeitung bleibt Expertenansicht für `managepages`.
- Tests: PHPUnit für die neuen und geänderten Webservices, das Medienformular und den Schriften-Endpunkt (Token, Herkunft, nur Schriftdateien, Pfad-Traversal, symbolische Links); Behat `@javascript` für Einfügen per Tastatur, Eigenschaft ändern, Verschieben per Menü und Tastatur, Speichern, Prüfung sperrt Veröffentlichen, Veröffentlichen nach Korrektur, Revisionsvergleich und Wiederherstellen, Sperre durch zweite Person; `@javascript @accessibility` für den Editor in Hell und Dunkel; Behat ohne JavaScript für den Hinweis ohne JavaScript.

### Geändert

- `preview_frame` und `preview_host`: Schreibrichtung und Auswahl per `postMessage`, Klick auf einen Block meldet ihn dem Editor, Links navigieren in der Vorschau nicht; `preview_host::connect()` für den Editor.
- `page_html::render()` mit Betrachter für die Vorschau, neu `render_document()`.
- US-E17-011 AK4 (OP-7.D07): Die Web Services melden bei ausgeschaltetem Modul `featuredisabled`, bevor sie Seite oder Kontext laden (vorher bei unbekannter ID `invalidpage` bzw. ein Fehler des Kerns).

## 0.1.0 (2026-12-01, Alpha)

Inkrement 3: Builder-Kern serverseitig, noch ohne visuellen Editor.

### Neu

- Tabellen `local_ltqbuilder_page`, `_revision`, `_lock`, `_starter` mit Persistent-Klassen; eindeutiger Schlüssel `(contextid, kind, slug, lang)`.
- Seitenschema `ltq-page` 1.0.0 (JSON Schema 2020-12) im Plugin; Validator für die genutzte Teilmenge ohne externe Bibliothek; Migration beim Lesen mit Rückschreiben als Systemrevision.
- Blockregister mit neutralem Hook `\local_ltqbuilder\hook\block_registration`; Blocktypen Kopfbereich, Überschrift, Text, Bild, Schaltfläche oder Link (Version 2 mit Migration), Kachelraster, Kurskarten (dynamisch mit Rechteprüfung je Anfrage); Spalten und Container als Abschnitte mit bis zu 4 Spalten.
- Rendering über Mustache je Blocktyp mit MUC-Cache je Seite, Revision, Sprache, Sichtbarkeitsvariante, Theme-Revision und Blockregister; dynamische Blöcke außerhalb des Caches; keine `style`-Attribute.
- Elf Barrierefreiheitsregeln R01 bis R11 mit strukturiertem Ergebnis; Veröffentlichen bei offenen Fehlern gesperrt.
- Revisionen unveränderlich, Wiederherstellen als neue Revision, Vergleich auf Blockebene, Bearbeitungssperre mit Ablauf, Aufbewahrung 50 Revisionen bzw. 90 Tage.
- Ereignisse `page_created`, `revision_created`, `page_published`, `revision_restored`.
- Rechte `local/ltqbuilder:edit`, `:publish`, `:managetemplates`, `:managepages`.
- Verwaltung unter Website-Administration, Darstellung, Seitenbaukasten: Seitenliste, Startseite aus Vorlage, Prüfung, Veröffentlichen, Revisionen, JSON-Bearbeitung mit Medien.
- Webservices für Laden, Sperre, Speichern, Prüfen, Veröffentlichen, Wiederherstellen, Blocktypen und Vorschau-Adresse.
- Vorschau mit kurzlebigem Token ohne Sitzung für ein `iframe` ohne `allow-same-origin`; AMD-Module `preview_host` und `preview_frame`.
- Feature-Flag `local_ltqbuilder` (Standard aus) über `local_ltqconsole`, ohne Konsole über eine eigene Einstellung.
- Slot `frontpage` von `theme_ltq`: die veröffentlichte Startseite erscheint vor der Kernausgabe.
- Privacy Provider mit Export und Löschung; geplante Aufgaben für Aufbewahrung, Sperren und Migration.
- Sprachpakete Englisch und Deutsch; PHPUnit- und Behat-Tests.

### Behoben im QA-Zyklus (Runde 2)

- QA-B0.1.0-007: Seitentitel aus dem Dokument werden in Überschriften, Seitentitel, Brotkrumen und Meldungen der Verwaltung escapt (`admin::page_title_html()`).
- QA-B0.1.0-008: `pattern` und `format: uuid` prüfen ohne Zeilenumbruch am Ende (PCRE mit `D`), Muster mit Steuerzeichen als Begrenzer; nicht kompilierbare Muster gelten als Fehler.
- QA-B0.1.0-009: Veröffentlichen nennt die geprüfte Revision (`revisionid`); ein danach gespeicherter Entwurf führt zu „Konflikt“.
- QA-B0.1.0-010: Sperre, Speichern, Veröffentlichen und Wiederherstellen je Seite in einem kritischen Abschnitt der Lock-API; bedingter Entwurfszeiger; `baserevisionid` im Webservice Pflicht.
- QA-B0.1.0-011: Unveränderliche Medienkopien je Inhalts-Prüfsumme im Bereich `revisionmedia`; der Arbeitsbereich `media` ändert erst nach erfolgreichem Speichern etwas und nie eine gespeicherte Revision.
- QA-B0.1.0-012: Eigenschaften werden auch beim Rendern bereinigt; Blöcke, deren Typ beim Veröffentlichen unbekannt war, bleiben ausgeblendet.
- QA-B0.1.0-013: R03 meldet `headingStart` 1 auf Startseite und Anmeldeseite als Fehler (das Layout stellt die H1).
- QA-B0.1.0-014: Prüfmeldungen speichern Rohwerte und werden erst bei der Ausgabe escapt.
- QA-B0.1.0-015: Prüfen ändert keine Revision; das Ergebnis wird beim Speichern und Veröffentlichen gespeichert.
- QA-B0.1.0-016: Privacy Provider mit `usermodified` der Sperren, Urhebern der Medien und Kennzeichen „entfernte Person“ für Revisionen.
- QA-B0.1.0-017: Aufbewahrung und abgelaufene Sperren auch bei ausgeschaltetem Feature-Flag.
- QA-B0.1.0-018: Vorschau-Token prüft die Person bei jedem Aufruf; Mediendateien nur aus der Revision des Tokens.
- QA-B0.1.0-019: Cache-Schlüssel enthält den Namen des Themes.
- QA-B0.1.0-020: Überschriften ohne sichtbaren Text sind R03-Fehler.
