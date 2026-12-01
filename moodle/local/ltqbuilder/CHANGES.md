# Änderungen local_ltqbuilder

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
