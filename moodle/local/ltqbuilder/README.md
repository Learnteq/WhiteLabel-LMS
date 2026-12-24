# local_ltqbuilder: Seitenbaukasten (Builder-Kern)

Seiten aus Blöcken für die Startseite und später Login-Seite, Landingpages, Dashboard und Kurs-Startseiten (ADR-0015). Seiten liegen als JSON nach einem versionierten Schema vor, werden serverseitig über Mustache gerendert, sind revisioniert und werden erst veröffentlicht, wenn elf Barrierefreiheitsregeln keine Fehler melden.

Stand: Version 0.2.1 (Inkrement 4: visueller Editor, Schriften in der Vorschau, alle 16 MVP-Blocktypen, Login-Slot, Starter-Sites, Export und Import), Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- Ordner nach `public/local/ltqbuilder` kopieren und `php admin/cli/upgrade.php` ausführen.
- Keine harten Abhängigkeiten. Mit `local_ltqconsole` wird das Feature-Flag `local_ltqbuilder` in der Steuerkonsole geschaltet, ohne Konsole über die Einstellung `local_ltqbuilder | enabled`. Mit `theme_ltq` erscheint die veröffentlichte Startseite im Slot `frontpage` des Themes und die Kontrastprüfung rechnet mit den Tokens des Themes einschließlich Markenfarbe; ohne Theme gelten Ersatzwerte der Design-Tokens.
- Standard: ausgeschaltet. Ausgeschaltet bleiben alle Seiten und Revisionen erhalten; Verwaltung, Webservices, Slot und die Migration der Dokumente tun nichts. Aufbewahrung der Revisionen, Löschen abgelaufener Sperren und der Privacy Provider laufen weiter, damit personenbezogene Daten nicht unbegrenzt liegen bleiben (ADR-0013).

## Aufbau

```text
local/ltqbuilder/
  index.php, view.php, edit.php, revisions.php   Verwaltung (Website-Administration, Darstellung, Seitenbaukasten)
  editor.php                                      visueller Editor (OP-7.B03)
  preview.php                                     Vorschau mit Token, ohne Sitzung (Anforderung N5)
  font.php                                        Schriften des Themes für die Vorschau (OP-7.B01)
  schema/ltq-page-1.0.0.schema.json               Seitenschema (JSON Schema 2020-12), GPL-3.0-or-later OR CC0-1.0
  classes/
    block/                    Basisklasse und Blocktypen (hero, heading, text, image, button, cardgrid, courselist)
    hook/block_registration.php  neutraler Registrierungshook für Blocktypen anderer Plugins
    local/schema/validator.php   Validator für die genutzte Teilmenge von JSON Schema 2020-12, ohne externe Bibliothek
    local/document/              Dokumente: Dekodieren, Validieren, Migrieren, Bereinigen
    local/checks/                Prüfregeln R01 bis R11 mit strukturiertem Ergebnis
    local/render/page_html.php   Rendering über Mustache mit MUC-Cache und dynamischen Platzhaltern
    local/page_manager.php       Seiten, Revisionen, Sperren, Veröffentlichen, Wiederherstellen, Vergleich, Aufbewahrung
    local/tokens.php             Token-Namen und Kontrastberechnung mit Ersatzwerten
    local/compat.php             einzige Stelle für Feature Detection (ADR-0012)
    local/feature.php            Feature-Flag mit und ohne Steuerkonsole
    local/preview_token.php      kurzlebige, signierte Vorschau-Token
    local/preview_document.php   ungespeicherte Dokumente des Editors für die Live-Vorschau, Ansicht als Rolle
    local/preview_fonts.php      Schriftschnitte und Schriftdateien des Themes für die Vorschau
    persistent/, event/, external/, privacy/, task/, form/, output/
  templates/                  page, section, block/*, admin/*
  amd/src/                    editor und local/editor/* (Editor), preview_host (Editor-Seite), preview_frame (in der
                              Vorschau, ohne Abhängigkeiten)
  styles.css                  Token-Klassen der Blöcke, nur Custom Properties mit Ersatzwerten, logische Eigenschaften
```

## Datenmodell

Tabellen nach Phase 5, Datenmodell, Abschnitt 4.4:

| Tabelle | Inhalt |
|---|---|
| `local_ltqbuilder_page` | Seite mit `uuid`, `contextid`, `kind`, `slug`, `lang`, `visibility`, Zeiger auf neueste und veröffentlichte Revision; eindeutig `(contextid, kind, slug, lang)` |
| `local_ltqbuilder_revision` | unveränderliche Revisionen: Dokument, Schemaversion, SHA-256, Prüfergebnis, Status (`draft`, `published`, `archived`, `scheduled`), Autor, `restoredfrom` |
| `local_ltqbuilder_lock` | Bearbeitungssperre je Seite mit Ablauf (30 Minuten, Verlängerung bei Aktivität) |
| `local_ltqbuilder_starter` | installierte Starter-Sites (Installer folgt) |

Abweichung von der Skizze: Revisionen und Sperren haben zusätzlich `usermodified` und `timemodified`, weil sie als `\core\persistent` geführt werden (ADR-0024). Der Status einer Revision ändert sich im Lebenszyklus, das Dokument nie; die Persistent-Klasse verhindert Änderungen an Dokument und Prüfsumme.

Medien liegen in der File API (Komponente `local_ltqbuilder`, `itemid` = Seiten-ID) in zwei Bereichen. `media` ist der Arbeitsbereich der Bearbeitung; aus ihm wird nichts angezeigt. Beim Speichern einer Revision erhält jeder Bildverweis im Dokument die Inhalts-Prüfsumme (SHA-1, Eigenschaft `contenthash`), und eine unveränderliche Kopie entsteht in `revisionmedia` unter `/<prüfsumme>/<dateiname>`. Revisionen, Vorschau und veröffentlichte Seite zeigen nur diese Kopien; Austausch oder Löschen im Arbeitsbereich ändert keine gespeicherte Revision (Phase 5, Abschnitt 5.2). Kopien, auf die keine Revision mehr verweist, entfernt die Aufbewahrung. Bildverweise ohne Prüfsumme (Revisionen vor diesem Stand) zeigen kein Bild; R11 meldet die Datei als fehlend, ein erneutes Speichern behebt das.

## Seitendokument

Schema `ltq-page` 1.0.0 (`schema/ltq-page-1.0.0.schema.json`). Abschnitte haben Layout, Hintergrund und Abstand als Token-Namen und 1 bis 4 Spalten mit Breite 1 bis 12 (B05 Spalten und Container). Blöcke haben `id`, `type`, `version` (Ganzzahl je Blocktyp), `props`, optional `lang` und `visibility` (Zielgruppe, Rollen, Sprachen).

- Gestaltungswerte sind nur Token-Namen aus Aufzählungen, keine Farben oder CSS-Werte.
- Rich-Text (Textblock) wird beim Speichern mit `clean_text()` bereinigt, danach werden `style`- und Ereignis-Attribute sowie eingebettete Medien entfernt; beim Rendern läuft `format_text()` mit `noclean = false`.
- Lesen migriert im Speicher: gleiche Hauptversion direkt, ältere über die Migrationskette, neuere wird abgewiesen; Blockversionen werden schrittweise über `migrate()` des Blocktyps angehoben. Die Aufgabe „Migrierte Builder-Dokumente als Systemrevisionen schreiben“ schreibt das Ergebnis als neue Revision mit Autor 0 zurück; bestehende Revisionen bleiben unverändert.
- Unbekannte Blocktypen (zum Beispiel nach Deinstallation eines Plugins) bleiben im Dokument, werden beim Rendern ausgelassen und in der Prüfung als „nicht verfügbar“ gemeldet.

## Blocktypen

| Typ | Block | Version | Regeln | Hinweise |
|---|---|---|---|---|
| `hero` | B01 Kopfbereich | 1 | R01, R02, R03, R04, R06 | Überschrift auf `meta.headingStart`; Bild dekorativ oder mit Alternativtext; Text auf Bild nur mit Abdunklung oder Fläche; bis zu 2 Aktionen |
| `heading` | Überschrift | 1 | R03 | Ebene 1 bis 6 |
| `text` | B02 Text | 1 | R03, R04 | Überschriften und Links im Text zählen für die Regeln |
| `image` | B03 Bild | 1 | R01, R11 | `figure` mit `figcaption`, Seitenverhältnis als Token |
| `button` | B08 Schaltfläche oder Link | 2 | R02, R04 | Version 1 (`text`, `href`, `target`) wird migriert; neues Fenster wird angesagt |
| `cardgrid` | Kachelraster | 1 | R01, R03, R04 | Liste `ul`, ein Link je Karte mit dem Titel als Namen |
| `courselist` | B06 Kurskarten | 1 | R03, R04, R11 | dynamisch: je Anfrage gerendert, nur sichtbare Kurse (`moodle/course:viewhiddencourses`, `core_course_category::can_view_course_info()`) |
| `imagetext` | B04 Bild mit Text | 1 | R01, R03, R04, R11 | Text steht im DOM vor dem Bild, die Bildseite (`start`, `end`) ist nur Layout |
| `categorytiles` | B07 Kategorie-Kacheln | 1 | R03, R04, R11 | dynamisch: Auswahl oder Unterbereiche, Sichtbarkeit je Anfrage über `core_course_category::get()`, Anzahl der Kurse als Text |
| `faq` | B09 FAQ | 1 | R03 | `details` und `summary`, ohne JavaScript bedienbar, Antworten als Klartext mit Absätzen |
| `testimonial` | B10 Testimonial | 1 | R01, R11 | `blockquote` mit `cite`-Attribut, Name als `cite`, optionales Porträt |
| `stats` | B11 Kennzahlen | 1 | R03, R07, R11 | 1 bis 6 Werte; Endwert im DOM, Zählanimation (`block_stats`, 1,2 s) nur ohne reduzierte Bewegung |
| `video` | B12 Video | 1 | R01, R04, R05, R07 | nur Dateien der Seite (MP4, WebM), WebVTT-Untertitel als `track`, nie Autoplay, Link zum Transkript |
| `events` | B13 Termine | 1 | R03, R04, R11 | dynamisch: Kalender des Kerns (Website, Kurs, Kursbereich), keine persönlichen Termine, `time` mit ISO-Wert, Zeitzone genannt |
| `logos` | B14 Logoleiste | 1 | R01, R03, R04, R11 | Liste ohne Laufband, Logo nie dekorativ, Link trägt den Alternativtext als Namen |
| `contact` | B15 Kontakt | 1 | R03, R04 | `address`, Telefon und E-Mail als Links mit sichtbaren Bezeichnungen, kein Formular, mindestens ein Kontaktweg |
| `loginform` | B16 Login-Formular | 1 | R10 | Kategorie `system`, nur auf der Login-Seite, im Editor nicht entfernbar; markiert die Stelle des Kern-Formulars, die Vorschau zeigt einen Platzhalter |

Eigenschaften für den Editor: Beschriftungen kommen aus `prop:<typ>/<name>` vor `prop:<name>`, Dateifelder ohne Bild tragen `contentMediaType` (Annotation in JSON Schema 2020-12) und werden als Auswahl der passenden Medien der Seite angezeigt. Medien der Seite: Bilder, MP4, WebM und WebVTT.

### Login-Seite

„Login-Seite anlegen“ erzeugt eine Seite der Art `login` mit Begrüßungstext und dem Pflichtblock. `theme_ltq` (ab 0.1.2) gibt den Slot `login` aus: Die veröffentlichte Seite steht im Hauptbereich, an der Stelle des Login-Blocks erscheint die unveränderte Kernausgabe (Formular, Identitätsanbieter, Meldungen). Ohne veröffentlichte Login-Seite, ohne Builder oder ohne Theme bleibt die Kern-Login-Seite unverändert. Das Template T05 wird nicht überschrieben.

## Starter-Sites

Pakete unter `starter/<schlüssel>/`: `manifest.json` nach `schema/ltq-starter-1.0.0.schema.json`, Seiten-JSON je Sprache (`pages/<seite>.en.json`, `.de.json`), Medien (eigene PNG-Grafiken, CC0) und `LICENSE.md` (Inhalte CC0 1.0, ohne Pflicht zur Namensnennung). Verweise auf Objekte des Pakets stehen in den Seiten als `@category:<schlüssel>` bzw. `@course:<schlüssel>`.

| Nr. | Schlüssel | Startseite | Kursbereiche, Beispielkurse |
|---|---|---|---|
| SS01 | `ss01_university` | Hero mit Semesterhinweis, Fakultäten als Kacheln, Termine, FAQ Studienstart, Bild mit Text, Kontakt | 7 Bereiche, 2 Kurse, 3 Termine |
| SS02 | `ss02_school` | Hero, Klassenstufen als Kacheln, Hinweise für Eltern, Ankündigungen und Termine, Sekretariat | 6 Bereiche, 2 Kurse, 2 Termine |
| SS03 | `ss03_corporate` | Hero in Markenfarbe, Lernkatalog-Teaser, Pflichtschulungen, Kennzahlen, Testimonial | 3 Bereiche, 2 Kurse |
| SS04 | `ss04_provider` | Kampagne, Kurse nach Themen, Termine, Testimonial, Siegel, Call to Action; Landingpage `sommerakademie` | 4 Bereiche, 2 Kurse, 3 Termine |
| SS05 | `ss05_compliance` | Hero Pflichtschulungen, Status-Hinweise, Bereiche, FAQ Fristen, Kontakt Compliance | 3 Bereiche, 2 Kurse |

Website-Administration, Darstellung, Starter-Sites (`local/ltqbuilder:managetemplates`): Karten mit Inhalt, Token-Set, benötigten Funktionen (nur Hinweis, nichts wird eingeschaltet) und Lizenz; „Vorschau“ öffnet einen Dialog mit Startseite und Kursseite in Hell und Dunkel, ohne Daten anzulegen; „Installieren“ und „Jetzt installieren“ (2 Klicks, zusätzlich `moodle/category:manage`, `moodle/course:create`, `moodle/course:delete`, `moodle/calendar:manageentries`, `moodle/site:config`, `:managepages` und `:publish`, weil Menü und Markenfarbe Einstellungen der Website sind) legen Kursbereiche, leere Kurshüllen mit Beschreibung, Termine im Kalender der Website, die Seiten (geprüft und veröffentlicht), Menüeinträge und die Markenfarbe von `theme_ltq` an. Das Manifest in `local_ltqbuilder_starter` listet jedes Objekt. „Beispielinhalte entfernen“ löscht nur diese Objekte; Kurse mit Aktivitäten oder Einschreibungen, Bereiche mit fremden Kursen und nach der Installation geänderte Seiten bleiben und werden gemeldet; eine vorher vorhandene Startseite erhält ihre frühere veröffentlichte Revision und ihren früheren Entwurf zurück; die Aufbewahrung behält diese Revisionen, solange die Starter-Site installiert ist. Es ist immer nur eine Starter-Site installiert; Installieren und Entfernen laufen unter einer Sperre. Die Inhalte der Pakete stehen unter CC0 1.0 und dürfen ohne Namensnennung angepasst werden.

## Export und Import

„Exportieren“ in der Seitenliste liefert ein ZIP mit `page.json`, `manifest.json` (Format `ltq-page-package` nach `schema/ltq-export-1.0.0.schema.json`: Schemaversion, Blockversionen, Herkunft, Medien mit SHA-1) und `media/`. „Seite importieren“ (`managepages`) legt die Seite aus dem Manifest an oder speichert eine neue Entwurfsrevision einer vorhandenen Seite. Prüfungen: nur die Pfade `page.json`, `manifest.json`, `media/<name>` (Zip-Slip), höchstens 60 Einträge, Größengrenzen je Eintrag und gesamt (100 MB), Kompressionsverhältnis höchstens 100 ab 1 MB, Lesen mit Byte-Grenze ohne Vertrauen auf die Größenangaben: die tatsächlich gelesenen Bytes dürfen weder die Angabe im Archiv noch das Restbudget des Pakets noch das Verhältnis überschreiten (Zip-Bombe), Manifest gegen Schema, Medien mit passender Prüfsumme, erlaubtem Typ und passendem Inhalt, Dokument gegen Seiten- und Blockschemas. Blöcke nicht installierter Typen bleiben unverändert erhalten. Beim Import in eine vorhandene Seite prüft der Import Sperre und Entwurf, bevor er Medien ersetzt; ersetzte Dateien bleiben bis zum Speichern unter `/importbackup/` und kommen bei einem Fehler zurück.

### Eigene Blocktypen registrieren

Andere Plugins registrieren Blocktypen über den Hook `\local_ltqbuilder\hook\block_registration`. Der Typname beginnt mit dem Komponentennamen, die Klasse liegt im Namensraum der Komponente und erbt von `\local_ltqbuilder\block\base`. Jeder Rückruf läuft in einer eigenen Fehlergrenze; ungültige Registrierungen werden mit Debug-Meldung abgewiesen. Der Builder kennt keine optionalen Pakete (ADR-0004); der Hook ist auch der einzige Weg für Beiträge des KI-Pakets.

`db/hooks.php`:

```php
$callbacks = [
    [
        'hook' => \local_ltqbuilder\hook\block_registration::class,
        'callback' => [\local_example\local\hook_callbacks::class, 'register_blocks'],
    ],
];
```

```php
public static function register_blocks(\local_ltqbuilder\hook\block_registration $hook): void {
    $hook->add_block_type(new \local_example\builder\quote());
}
```

Ein Blocktyp liefert Name, Version, Kategorie, Schema-Fragment der Eigenschaften, Template-Kontext und optional Migrationen, ein AMD-Modul (nur bei Nutzung geladen) und Fakten für die Prüfregeln (`get_images()`, `get_links()`, `get_headings()`, `get_media()`, `get_motion()`, `get_text_on_image()`, `get_colour_pairs()`, `provides()`). Der Test-Plugin-Nachweis (US-E28-008, US-E28-009) liegt in `tests/fixtures` (Komponente `local_ltqfixture`, ohne Bezug zum KI-Paket).

## Rendering und Cache

- Jeder Block rendert über sein Template `local_ltqbuilder/block/<typ>`; das Theme kann jedes Template überschreiben.
- Der statische Teil einer Seite liegt im Anwendungscache `rendered` je Seite, Revision, Sprache, Sichtbarkeitsvariante (Gast oder angemeldet, Rollen aus dem Dokument), Theme-Revision und Signatur des Blockregisters. Dynamische Blöcke stehen im Cache als Platzhalter und werden je Anfrage mit Rechteprüfung gerendert. Veröffentlichen leert den Cache.
- Die Ausgabe enthält keine `style`-Attribute und keine Ereignis-Attribute; eine Schutzfunktion entfernt sie, falls ein Template-Override oder Filter sie einbringt.
- Abschnitte mit Name sind Landmarken (`section` mit `aria-label`). Die Startseite beginnt bei Überschriftenebene 2, weil das Layout die H1 stellt.

## Barrierefreiheitsprüfung

Elf Regeln laufen serverseitig beim Speichern, beim Prüfen und vor dem Veröffentlichen. Fehler sperren das Veröffentlichen, Warnungen nicht. Jeder Befund nennt Regel, Abschnitt, Blockposition, Blocktyp und das Feld als JSON-Pointer.

| Regel | Prüfung | Stufe |
|---|---|---|
| R01 | Alternativtext vorhanden oder dekorativ; nicht der Dateiname; nichtssagende Texte | Fehler, Warnung |
| R02 | Kontrast der Token-Paare von Abschnitten und Blöcken in Hell und Dunkel (Text 4,5:1, Bedienelemente 3:1) mit Vorschlag | Fehler |
| R03 | höchstens eine H1 bzw. keine, wenn das Layout sie stellt (Startseite und Anmeldeseite: `headingStart` 1 ist ein Fehler mit Vorschlag 2); keine übersprungenen Ebenen, mit vorgeschlagener Ebene; keine Überschrift ohne sichtbaren Text | Fehler |
| R04 | leere Links, Linktexte ohne Kontext; neue Fenster ohne Ansage, gleiche Texte zu verschiedenen Zielen | Fehler, Warnung |
| R05 | Video mit Untertiteln oder „ohne Sprache“, Audio mit Transkript | Fehler |
| R06 | Text auf Bild mit Abdunklung (rechnerisch mindestens 4,5:1 über weißem und schwarzem Bildpunkt) oder Fläche | Fehler |
| R07 | Autoplay nur bei respektierter reduzierter Bewegung, Pause ab 5 Sekunden | Fehler |
| R08 | Seitensprache gesetzt, installiert und passend zur Zuordnung; Blocksprachen weichen ab | Warnung |
| R09 | Landmarken mit eindeutigem Namen | Fehler |
| R10 | Login-Pflichtblock genau einmal auf der Login-Seite und nur dort | Fehler |
| R11 | Bildgrößen (Kopfbild 150 KB, sonst 100 KB), fehlende Dateien, höchstens 3 schwere Blöcke, höchstens 40 Blöcke | Warnung |

R05, R07 und R10 sind generisch umgesetzt und mit Testblöcken belegt; die zugehörigen Blocktypen (Video, Kennzahlen, Login-Formular) folgen in Inkrement 4.

## Rechte und Workflow

| Capability | Kontext | Archetypen | Zweck |
|---|---|---|---|
| `local/ltqbuilder:edit` | System, Kategorie, Kurs | Manager, Kursersteller | Entwürfe speichern, prüfen, Vorschau |
| `local/ltqbuilder:publish` | System, Kategorie, Kurs | Manager | veröffentlichen, wiederherstellen |
| `local/ltqbuilder:managetemplates` | System, Kategorie | Manager | Blockvorlagen und Starter-Sites (folgen) |
| `local/ltqbuilder:managepages` | System, Kategorie | Manager | Seiten anlegen, Dokument direkt bearbeiten |

Jede Speicherung erzeugt eine Revision, Wiederherstellen ebenfalls. Sperre, Speichern, Veröffentlichen und Wiederherstellen laufen je Seite in einem kritischen Abschnitt über die Lock-API des Kerns (`\core\lock\lock_config`); der Entwurfszeiger wird nur gesetzt, wenn er sich seit dem Lesen nicht geändert hat. Speichern nennt immer die Ausgangsrevision (`baserevisionid`), Veröffentlichen die geprüfte Revision (`revisionid`); weicht der aktuelle Entwurf ab, scheitert der Vorgang mit „Konflikt“. Das Prüfergebnis wird beim Speichern und Veröffentlichen gespeichert, nicht beim Anzeigen. Speichern verlangt die Sperre; hält eine andere Person sie, nennt die Meldung deren Namen und die Seite öffnet nur lesend. Ereignisse: `page_created`, `revision_created` (Ändern), `page_published`, `page_unpublished`, `revision_restored`, `page_deleted`, `pages_imported`, `starter_installed`. Die Aufgabe „Alte Builder-Revisionen und abgelaufene Sperren entfernen“ behält je Seite die neuesten 50 Revisionen, die veröffentlichte und die neueste sowie alle in den letzten 90 Tagen veröffentlichten.

## Verwaltung

Website-Administration, Darstellung, Seitenbaukasten: Liste der Seiten, „Startseite aus Vorlage anlegen“, „Login-Seite anlegen“, „Exportieren“, „Seite importieren“, Übersicht je Seite mit Prüfergebnis, Veröffentlichen, Vorschau und „Editor öffnen“, Revisionen mit Änderungen auf Blockebene und Wiederherstellen, JSON-Bearbeitung mit Medien als Expertenansicht (nur `managepages`). Fehler im Dokument erscheinen als Liste mit JSON-Pointern in einem Bereich mit `role="alert"`. „Veröffentlichen“ bleibt bei offenen Fehlern fokussierbar (`aria-disabled`) und nennt beim Auslösen den ersten Fehler.

Hinweis zur Startseite: Der Slot steht im Hauptbereich vor der Kernausgabe der Startseite. Welche Kerninhalte darunter folgen, steuern die Startseiten-Einstellungen des Kerns.

## Webservices (nur AJAX)

`local_ltqbuilder_get_block_types` (mit Namen der Eigenschaften und Werte, Rich-Text-Feldern), `_get_page` (mit Name und Zeit der Sperre, Betrachtern für die Vorschau), `_acquire_lock` (optional `takeover` mit `managepages`), `_release_lock`, `_save_draft` (mit Sperre, Pflichtparameter `baserevisionid` für die Konflikterkennung), `_check_page` (nur lesend; optional ein ungespeichertes Dokument, Schemafehler als `documenterrors`), `_publish_page` (`publish`, Pflichtparameter `revisionid` der geprüften Revision), `_restore_revision` (`publish`), `_get_preview_url` (optional ein ungespeichertes Dokument und `viewas`), neu `_get_revisions`, `_compare_revisions` (Blockebene mit alten und neuen Texten), `_get_media` (Arbeitsbereich der Medien). Jede Funktion prüft Kontext (`validate_context`), Capability und Feature-Flag (`featuredisabled`). Das Hochladen von Medien im Editor läuft über das modale Formular `local_ltqbuilder\form\media_form` (File API, nur mit Sperre).

## Editor

`editor.php?id=…` (Website-Administration, Seitenbaukasten, „Editor öffnen“) ist der visuelle Editor nach Screen 07. Er besteht aus AMD-Modulen auf Bausteinen des Kerns: `core/reactive` für den Zustand (Dokument, Auswahl, Verlauf, Prüfergebnis), `core/sortable_list` für Drag and Drop im Strukturbaum, `core/modal` (mit Fokusfalle) für Bibliothek, Verschieben, Revisionen und Veröffentlichen, `core_form/modalform` für die Medien und TinyMCE über `editor_tiny/editor` für Rich-Text, wenn TinyMCE der Editor der Website ist (Feature Detection in `compat::richtext_options()`). Der Editor spricht nur mit den Webservices des Plugins; der Server prüft, bereinigt, rendert und speichert jedes Dokument.

- **Struktur:** Baum nach WAI-ARIA (`tree`, `treeitem`, `group`): Pfeiltasten, Pos1, Ende, rechts und links öffnen und schließen Abschnitte, Eingabe wählt und springt in die Eigenschaften, Leertaste wählt, Alt mit Pfeil hoch oder runter verschiebt Block oder Abschnitt, Entf entfernt (einen Abschnitt mit Blöcken erst nach Bestätigung in einem Dialog). Gleichwertig ohne Ziehen (WCAG 2.5.7): „Nach oben“, „Nach unten“, „In Abschnitt verschieben“ (Dialog) und „Entfernen“. Ziehen am Griff ist eine Abkürzung. Jede Änderung wird in einer Live-Region angesagt („Überschrift nach unten verschoben, jetzt Position 3 von 9 in Abschnitt 2.“).
- **Bibliothek:** Dialog mit Suche (Name, Beschreibung, Kategorie; Trefferzahl als Status) und Kategorien; Eingabe oder Klick fügt nach dem gewählten Block ein, der Fokus geht auf den neuen Block im Baum. Blöcke der Kategorie `system` nur auf der Anmeldeseite.
- **Eigenschaften:** Formular aus dem Schema des Blocktyps: Pflichtfelder markiert, Aufzählungen und kleine Zahlenbereiche als Auswahl mit Token-Namen, Bilder aus dem Arbeitsbereich der Medien mit Alternativtext und „dekorativ“, Listen (Aktionen, Karten) mit Hinzufügen und Entfernen, Sichtbarkeit je Block (Zielgruppe, Rollen). Fehler der Prüfung und des Schemas stehen am Feld (`aria-invalid`, Fehlertext vor dem Hilfetext über `aria-describedby`); Abschnitte (Name, Landmarke, Breite, Hintergrund, Abstand, Spalten) und Seiteneinstellungen haben eigene Formulare.
- **Prüfung:** Reiter „Prüfung“ mit Zusammenfassung (`role="status"`), Fehlern, Warnungen und bestandenen Regeln; „Beheben“ wählt den Block und fokussiert das Feld. Ungespeicherte Dokumente werden 250 ms nach der letzten Änderung geprüft. „Veröffentlichen“ bleibt fokussierbar (`aria-disabled`); bei offenen Fehlern sagt es den ersten Fehler an und setzt den Fokus auf das Feld, sonst speichert es, fragt nach und veröffentlicht die geprüfte Revision.
- **Vorschau:** `iframe` mit `sandbox="allow-scripts"` ohne `allow-same-origin`; ungespeicherte Dokumente liegen dafür kurz im Anwendungscache (`previewdocs`, ein Eintrag je Seite und Person mit den drei neuesten Fassungen, höchstens 15 Minuten) und werden über ein Vorschau-Token gerendert, ohne Revision. Breakpoints 360, 768 und 1280 px, Hell und Dunkel, Schreibrichtung und „Ansicht als“ (Gäste, Angemeldete, im Dokument genannte Rollen); Farbmodus, Richtung und Auswahl gehen per `postMessage` mit Quelle- und Tokenprüfung an die Vorschau, ein Klick auf einen Block in der Vorschau wählt ihn im Editor.
- **Speichern und Sperre:** Öffnen holt die Bearbeitungssperre und verlängert sie alle 5 Minuten; hält sie eine andere Person, zeigt der Editor Name, Beginn und Ablauf und öffnet nur lesend, mit `managepages` kann die Bearbeitung übernommen werden. „Entwurf speichern“ (Strg+S) legt eine Revision an, nach 60 Sekunden ohne Änderung speichert der Editor selbst. Jede Änderung liegt zusätzlich im Browser (`localStorage`, Schlüssel `local_ltqbuilder_backup_<person>_<seite>`, höchstens 24 Stunden) und wird beim nächsten Öffnen nur derselben Person angeboten, wenn sie nicht gespeichert wurde; Kopien anderer Personen und abgelaufene Kopien entfernt der Editor beim Start, die Login-Seite entfernt alle Kopien. Rückgängig und Wiederholen (Strg+Z, Strg+Umschalt+Z) mit bis zu 100 Schritten; danach steht der Fokus auf dem betroffenen Element, die Ansage nennt die Aktion („Rückgängig: Entfernen von Abschnitt 2: Kurse.“).
- **Revisionen:** Dialog mit Liste (Zeitpunkt, Person, Status), Vergleich zweier Revisionen auf Blockebene mit Symbol und Text („Hinzugefügt“, „Entfernt“, „Geändert“) sowie `del` und `ins` für geänderte Texte, Wiederherstellen als neue Revision (`publish`).
- **Budget:** Editor-JavaScript (11 AMD-Module einschließlich `preview_host` und `local/editor/backup`) 30.606 Byte gzip, mit `preview_frame` 31.834 Byte, Budget 80 KB; TinyMCE lädt der Kern nur bei Rich-Text-Feldern.

Bekannte Grenzen (OP-7.B07): Symbolschriften und ES-Module des Kerns laden in der Vorschau nicht; RTL in der Vorschau setzt nur `dir`, nicht das RTL-Stylesheet des Kerns; „Ansicht als“ wirkt auf statische Blöcke, dynamische Blöcke (Kurskarten) rendern wie für Gäste; neue Bilder erscheinen in der Vorschau nach dem Speichern, das der Editor nach der Auswahl selbst auslöst; unter 992 px stehen die Bereiche untereinander statt mit Bereichsauswahl.

## Vorschau

`preview.php?token=…` rendert eine Revision ohne Sitzung im Layout `embedded` für ein `iframe` mit `sandbox="allow-scripts"` ohne `allow-same-origin`. Der Header `Content-Security-Policy: sandbox allow-scripts; frame-ancestors 'self'` gibt dem Dokument die Herkunft `null` auch dann, wenn die Adresse direkt geöffnet wird. Das Token ist mit HMAC-SHA256 signiert, an Seite, Revision und Person gebunden und 10 Minuten gültig. Bei jedem Aufruf von Vorschau und Mediendatei wird die Person erneut geprüft (nicht gelöscht, nicht gesperrt, `local/ltqbuilder:edit` im Kontext der Seite); Mediendateien liefert das Token nur, wenn die Revision des Tokens auf sie verweist. Nachrichten zwischen Seite und Vorschau prüfen Quelle und Token (Spike OP-5.T02).

Schriften (OP-7.B01): `preview.php` bindet nach den Stylesheets des Themes `font.php?token=…&css=1` ein. Das Stylesheet wiederholt die `@font-face`-Regeln des Themes und seiner Eltern (aus `scss` und `style`, nur Schriften mit `[[font:theme|…]]`) mit Adressen auf `font.php?token=…&font=…`. Der Endpunkt liefert nur deklarierte Schriftdateien (`woff2`, `woff`, `ttf`, `otf`, Name wie im Kern geprüft, Pfad bleibt im Ordner `fonts`), nur mit gültigem Token und berechtigter Person, nur für die Herkunft `null`, die Website oder ohne Herkunft, mit `Access-Control-Allow-Origin: null`. Die Vorschau zeigt damit dieselbe Schrift wie die Live-Seite. ES-Module des Kerns laden in der Sandbox weiterhin nicht; das Vorschaumodul braucht sie nicht.

## Privacy

Personenbezug: `usermodified` der Seiten und Starter-Sites, `userid` und `usermodified` der Revisionen, `userid` und `usermodified` der Sperren, Urheber (`userid`, `author`) der Dateien im Bereich `media`. Die Kopien in `revisionmedia` tragen keinen Urheber. Export je Kontext mit Seiten, eigenen Revisionen, Sperren, Starter-Sites und den selbst hochgeladenen Medien. Löschung setzt den Autor einer Revision auf das Kennzeichen „entfernte Person“ (-1, im Verlauf nicht mit einer Systemrevision verwechselbar), die übrigen Verweise auf 0, leert Urheber und Autor der Dateien (die Dateien bleiben, sie gehören der Organisation; juristische Bestätigung OP-5.T09 offen) und löscht Sperren.

Außerhalb der Datenbank: Der Anwendungscache `previewdocs` hält ungespeicherte Dokumente der Live-Vorschau mit der ID der bearbeitenden Person höchstens 15 Minuten (ein Eintrag je Seite und Person); der Browser der bearbeitenden Person hält eine Kopie ungespeicherter Änderungen im `localStorage`, an die Person gebunden, höchstens 24 Stunden, und die Login-Seite entfernt sie. Beides steht in den Datenschutz-Metadaten (`privacy:metadata:core_cache`); exportiert wird es nicht, weil es nur kurzlebige Arbeitskopien sind.

## Deinstallation

Tabellen, Einstellungen, Dateien, Rechte, Aufgaben und Caches entfernt der Kern, `db/uninstall.php` die Flags der Steuerkonsole. Was eine Starter-Site über den Kern angelegt hat (Kursbereiche, Kurse, Termine, Menüeinträge, Markenfarbe von `theme_ltq`), bleibt. Mit dem Plugin verschwindet auch das Manifest: Wer die Beispielinhalte nicht behalten will, entfernt sie vor der Deinstallation mit „Beispielinhalte entfernen“.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqbuilder_testsuite` (Validator, Dokumente und Migration, Blockregister mit Test-Plugin, jede Prüfregel positiv und negativ, Rendering und Cache, Revisionen, Sperren und Aufbewahrung, Rechte, Webservices, Privacy, Feature-Flag, Theme-Slot).
- Behat ohne JavaScript: `--tags="@local_ltqbuilder&&~@javascript"`; mit JavaScript und axe in Hell und Dunkel: `accessibility.feature` (braucht `theme_ltq`, sonst übersprungen).
