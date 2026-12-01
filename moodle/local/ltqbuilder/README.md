# local_ltqbuilder: Seitenbaukasten (Builder-Kern)

Seiten aus Blöcken für die Startseite und später Login-Seite, Landingpages, Dashboard und Kurs-Startseiten (ADR-0015). Seiten liegen als JSON nach einem versionierten Schema vor, werden serverseitig über Mustache gerendert, sind revisioniert und werden erst veröffentlicht, wenn elf Barrierefreiheitsregeln keine Fehler melden.

Stand: Version 0.1.0 (Inkrement 3, Builder-Kern serverseitig, noch ohne visuellen Editor), Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- Ordner nach `public/local/ltqbuilder` kopieren und `php admin/cli/upgrade.php` ausführen.
- Keine harten Abhängigkeiten. Mit `local_ltqconsole` wird das Feature-Flag `local_ltqbuilder` in der Steuerkonsole geschaltet, ohne Konsole über die Einstellung `local_ltqbuilder | enabled`. Mit `theme_ltq` erscheint die veröffentlichte Startseite im Slot `frontpage` des Themes und die Kontrastprüfung rechnet mit den Tokens des Themes einschließlich Markenfarbe; ohne Theme gelten Ersatzwerte der Design-Tokens.
- Standard: ausgeschaltet. Ausgeschaltet bleiben alle Seiten und Revisionen erhalten; Verwaltung, Webservices, Slot und die Migration der Dokumente tun nichts. Aufbewahrung der Revisionen, Löschen abgelaufener Sperren und der Privacy Provider laufen weiter, damit personenbezogene Daten nicht unbegrenzt liegen bleiben (ADR-0013).

## Aufbau

```text
local/ltqbuilder/
  index.php, view.php, edit.php, revisions.php   Verwaltung (Website-Administration, Darstellung, Seitenbaukasten)
  preview.php                                     Vorschau mit Token, ohne Sitzung (Anforderung N5)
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
    persistent/, event/, external/, privacy/, task/, form/, output/
  templates/                  page, section, block/*, admin/*
  amd/src/                    preview_host (Editor-Seite), preview_frame (in der Vorschau, ohne Abhängigkeiten)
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

Die übrigen MVP-Blocktypen folgen in Inkrement 4 (offener Punkt OP-7.B02).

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

Jede Speicherung erzeugt eine Revision, Wiederherstellen ebenfalls. Sperre, Speichern, Veröffentlichen und Wiederherstellen laufen je Seite in einem kritischen Abschnitt über die Lock-API des Kerns (`\core\lock\lock_config`); der Entwurfszeiger wird nur gesetzt, wenn er sich seit dem Lesen nicht geändert hat. Speichern nennt immer die Ausgangsrevision (`baserevisionid`), Veröffentlichen die geprüfte Revision (`revisionid`); weicht der aktuelle Entwurf ab, scheitert der Vorgang mit „Konflikt“. Das Prüfergebnis wird beim Speichern und Veröffentlichen gespeichert, nicht beim Anzeigen. Speichern verlangt die Sperre; hält eine andere Person sie, nennt die Meldung deren Namen und die Seite öffnet nur lesend. Ereignisse: `page_created`, `revision_created` (Ändern), `page_published`, `revision_restored`. Die Aufgabe „Alte Builder-Revisionen und abgelaufene Sperren entfernen“ behält je Seite die neuesten 50 Revisionen, die veröffentlichte und die neueste sowie alle in den letzten 90 Tagen veröffentlichten.

## Verwaltung

Website-Administration, Darstellung, Seitenbaukasten: Liste der Seiten, „Startseite aus Vorlage anlegen“, Übersicht je Seite mit Prüfergebnis, Veröffentlichen und Vorschau, Revisionen mit Änderungen auf Blockebene und Wiederherstellen, JSON-Bearbeitung mit Medien (nur `managepages`, Übergang bis zum Editor). Fehler im Dokument erscheinen als Liste mit JSON-Pointern in einem Bereich mit `role="alert"`. „Veröffentlichen“ bleibt bei offenen Fehlern fokussierbar (`aria-disabled`) und nennt beim Auslösen den ersten Fehler.

Hinweis zur Startseite: Der Slot steht im Hauptbereich vor der Kernausgabe der Startseite. Welche Kerninhalte darunter folgen, steuern die Startseiten-Einstellungen des Kerns.

## Webservices (nur AJAX)

`local_ltqbuilder_get_block_types`, `_get_page`, `_acquire_lock`, `_release_lock`, `_save_draft` (mit Sperre, Pflichtparameter `baserevisionid` für die Konflikterkennung), `_check_page` (nur lesend), `_publish_page` (`publish`, Pflichtparameter `revisionid` der geprüften Revision), `_restore_revision` (`publish`), `_get_preview_url`. Jede Funktion prüft Kontext (`validate_context`), Capability und Feature-Flag (`featuredisabled`).

## Vorschau

`preview.php?token=…` rendert eine Revision ohne Sitzung im Layout `embedded` für ein `iframe` mit `sandbox="allow-scripts"` ohne `allow-same-origin`. Das Token ist mit HMAC-SHA256 signiert, an Seite, Revision und Person gebunden und 10 Minuten gültig. Bei jedem Aufruf von Vorschau und Mediendatei wird die Person erneut geprüft (nicht gelöscht, nicht gesperrt, `local/ltqbuilder:edit` im Kontext der Seite); Mediendateien liefert das Token nur, wenn die Revision des Tokens auf sie verweist. Nachrichten zwischen Seite und Vorschau prüfen Quelle und Token (Spike OP-5.T02). Bekannte Grenze: Webfonts und ES-Module des Kerns laden in der Sandbox nicht (OP-7.B01).

## Privacy

Personenbezug: `usermodified` der Seiten und Starter-Sites, `userid` und `usermodified` der Revisionen, `userid` und `usermodified` der Sperren, Urheber (`userid`, `author`) der Dateien im Bereich `media`. Die Kopien in `revisionmedia` tragen keinen Urheber. Export je Kontext mit Seiten, eigenen Revisionen, Sperren, Starter-Sites und den selbst hochgeladenen Medien. Löschung setzt den Autor einer Revision auf das Kennzeichen „entfernte Person“ (-1, im Verlauf nicht mit einer Systemrevision verwechselbar), die übrigen Verweise auf 0, leert Urheber und Autor der Dateien (die Dateien bleiben, sie gehören der Organisation; juristische Bestätigung OP-5.T09 offen) und löscht Sperren.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqbuilder_testsuite` (Validator, Dokumente und Migration, Blockregister mit Test-Plugin, jede Prüfregel positiv und negativ, Rendering und Cache, Revisionen, Sperren und Aufbewahrung, Rechte, Webservices, Privacy, Feature-Flag, Theme-Slot).
- Behat ohne JavaScript: `--tags="@local_ltqbuilder&&~@javascript"`; mit JavaScript und axe in Hell und Dunkel: `accessibility.feature` (braucht `theme_ltq`, sonst übersprungen).
