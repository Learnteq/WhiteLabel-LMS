# tiny_ltqa11yhint: Barrierefreiheitshinweise im Editor

Unterplugin des Editors TinyMCE (`editor_tiny`) für Moodle 5.1 bis 5.3. Es prüft den Text im Editor auf häufige Barrieren, listet sie mit Fundstelle und Behebungshinweis und erinnert beim Schreiben und nach dem Speichern daran, ohne das Speichern zu blockieren (US-E05-006, US-E03-008 AK3; Gesamtarchitektur Zeile `tiny_ltqa11yhint`, Herkunft Phase 2 `neu:tiny_wl_a11yhint`).

Version 0.1.1 (2026121001), Reife ALPHA, Lizenz GPL-3.0-or-later.

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503], ADR-0029).
- `editor_tiny` und `local_ltqconsole` (Feature-Schlüssel, harte Abhängigkeit laut 01).
- Ablage im Repository unter `moodle/lib/editor/tiny/plugins/ltqa11yhint`, in Moodle unter `public/lib/editor/tiny/plugins/ltqa11yhint`. Installation über die Plugin-Verwaltung oder `php admin/cli/upgrade.php`.
- Das Plugin legt keine Tabellen an (07, Abschnitt 4.1). Gespeichert werden nur die Einstellung `tiny_ltqa11yhint/rules` in `config_plugins` und die Nutzerpräferenz `tiny_ltqa11yhint_dismissed`.

## Kernfunktionen, die konfiguriert statt nachgebaut werden

| Anforderung | Umsetzung | Nachweis |
| --- | --- | --- |
| US-E05-006 AK1: Bilddialog verlangt Alternativtext oder „dekorativ“ | Kern: Bilddialog von `tiny_media` (Meldung `presentationoraltrequired`, Kontrollkästchen „Decorative image“, Ausgabe `role="presentation"`) | in 5.1, 5.2, 5.3 vorhanden; die Einstellungsseite zeigt, ob `tiny_media` aktiv ist (`compat::media_requires_alt()`) |
| Weitere Prüfregeln des Kerns | `tiny_accessibilitychecker` im Menü Werkzeuge bleibt verfügbar; der Ergebnisdialog verweist darauf, wenn es aktiv ist | in 5.1, 5.2, 5.3 vorhanden, abschaltbar in der Plugin-Verwaltung des Editors |
| US-E05-006 AK2: Prüfung mit Fundstelle und Behebungshinweis | dieses Plugin (der Kernprüfer zeigt keinen Behebungshinweis je Regel und keine Kontrastprüfung gegen große Schrift) | Behat `check.feature`, Playwright |
| US-E05-006 AK3: nicht blockierender, sichtbar bleibender Hinweis | dieses Plugin; der Kern leistet das nicht (Phase 2, Entscheidungsmatrix). Auslegung „bleibt sichtbar“: Statuszeile während des Schreibens und bei jedem erneuten Öffnen des Editors, nach dem Speichern einmalig als Benachrichtigung auf der nächsten Seite (Risikoakzeptanz OP-7.H05) | Behat `check.feature`, Playwright |
| US-E03-008 AK3: Hinweis auf fehlende Untertitel beim Einbetten | dieses Plugin (Regel `mediacaptions`, Statuszeile) | Behat, Playwright |

Upstream first (Phase 2, Backlog): Der dauerhafte Hinweis nach dem Speichern wird als Verbesserung für `tiny_accessibilitychecker` im Moodle-Tracker vorgeschlagen; das Plugin bleibt bis zu einer Übernahme bestehen.

## Rechte

| Recht | Kontext | Archetyp | Wirkung |
| --- | --- | --- | --- |
| `tiny/ltqa11yhint:use` | Modul | Nutzer: erlauben | Der Editor lädt die Prüfung nur mit diesem Recht (Standardprüfung von `editor_tiny\plugin::is_enabled()`). |

## Einstiege (nur offizielle Erweiterungspunkte)

- TinyMCE-Plugin-API von `editor_tiny`: `classes/plugininfo.php` erweitert `editor_tiny\plugin` und implementiert `plugin_with_buttons`, `plugin_with_configuration`, `plugin_with_menuitems`; AMD-Module nach dem Muster der Kern-Unterplugins (`editor_tiny/loader`, `editor_tiny/utils`, `editor_tiny/options`).
- Hooks API: `\local_ltqconsole\hook\feature_registration` (Feature-Schlüssel) und `\core\hook\after_config` (Hinweis nach dem Speichern).
- Callback `tiny_ltqa11yhint_user_preferences()` in `lib.php` (Präferenz über den Web Service `core_user_set_user_preferences`).
- Admin-Einstellungen (`settings.php`), Privacy API, Output API (Mustache, Benachrichtigungen des Kerns).
- Keine Kerndatei wird geändert, keine eigene Seite und kein eigener Web Service.

## Bedienung

- „Barrierefreiheit prüfen“ im Menü Werkzeuge, als Schaltfläche in der Werkzeugleiste und mit Strg+Umschalt+F9 (macOS: Cmd+Umschalt+F9). Die Kombination ist weder im Kern noch in TinyMCE belegt und kollidiert nicht mit Alt Gr; Strg+Umschalt+Buchstabe wurde wegen Browser- und Layoutbelegungen verworfen.
- Der Ergebnisdialog ist ein Modal des Kerns (Fokus im Dialog, Rückgabe beim Schließen). Die Anzahl wird nach dem Öffnen in eine Live-Region geschrieben. Jeder Befund zeigt Regel, Details (zum Beispiel „Kontrast 2,84:1, mindestens 4,5:1 ist nötig“), Fundstelle als Textauszug und Behebungshinweis. „Zur Fundstelle“ schließt den Dialog, setzt den Fokus in den Editor, wählt das Element aus, holt es in den Sichtbereich und umrandet es. Die Umrandung ist ein temporäres Attribut (`editor.serializer.addTempAttr`) und erscheint nie im gespeicherten Text; sie verschwindet mit der nächsten Eingabe.

## Prüfregeln

Die Regeln liegen als reine Funktionen in `amd/src/rules.js` (keine Abhängigkeit von Editor oder Server, Ergebnis `{rule, node, data}`) und laufen im Browser, weil sie berechnete Farben und den aktuellen Inhalt brauchen.

| Regel | WCAG 2.2 | Prüft | Behebungshinweis |
| --- | --- | --- | --- |
| `imagealt` | 1.1.1 | `img` ohne `alt`; leeres `alt` ohne `role="presentation"`/`none` oder `aria-hidden`; Dateiname als Alternativtext | Bilddialog öffnen, beschreiben oder als dekorativ markieren |
| `headings` | 1.3.1, 2.4.6 | Ebenensprung gegenüber der vorigen Überschrift (zum Beispiel h4 nach h2); die erste Überschrift des Textes wird nicht bewertet, weil die Seite darüber Überschriften hat | nächste Ebene wählen |
| `contrast` | 1.4.3 | Texte in Elementen mit Inline-Farbe (`style` mit Farbe oder Hintergrund, `font color`, `bgcolor`): mindestens 4,5:1, großer Text (24 px, fett 18,66 px) 3:1; Verhältnis auf zwei Stellen abgerundet | Farbe ändern oder entfernen |
| `mediacaptions` | 1.2.2, 1.2.1 | `video`/`audio` ohne `track` mit `kind` captions oder subtitles (ohne `kind` gilt subtitles) und mit `src`; Links auf Mediendateien (mp4, webm, mp3 usw.), die die Medienfilter als Player ohne Untertitel zeigen | Untertiteldatei (WebVTT) im Mediendialog von `tiny_media` ergänzen oder Transkript daneben |
| `linktext` | 2.4.4, 4.1.2 | `a[href]` ohne zugänglichen Namen (aria-label, aria-labelledby, Text ohne Teile mit `aria-hidden="true"`, Alternativtexte enthaltener Bilder, `aria-label` von `svg` und `role="img"`, `title` von `svg`, title des Links) | Linktext oder Alternativtext ergänzen |
| `tableheaders` | 1.3.1 | Tabellen ohne `th` und ohne Rollen columnheader/rowheader; Layouttabellen mit `role="presentation"` werden übersprungen | Kopfzeile oder Kopfspalte festlegen |

Kontrast und Farbmodus: Gemessen wird wie im Editor dargestellt. Hat ein Text eine eigene Farbe, aber keinen eigenen Hintergrund, wird zusätzlich gegen Weiß gemessen und das niedrigere Verhältnis gewertet. So ist das Ergebnis für den hellen Modus unabhängig vom Farbmodus der Autorin (in `theme_ltq` hell und dunkel nachgewiesen); Probleme, die nur im dunklen Modus bestehen (dunkle Schrift ohne eigenen Hintergrund), meldet die Prüfung nur, wenn im dunklen Modus geschrieben wird.

## Hinweis beim Schreiben und nach dem Speichern (US-E05-006 AK3)

- Statuszeile direkt unter dem Editor: „Barrierefreiheit: mögliche Probleme in diesem Text: n“ mit „Probleme anzeigen“ und „Nicht mehr anzeigen“. Prüfung beim Laden, eine Sekunde nach der letzten Änderung und beim Absenden. Ohne Befund nimmt die Zeile keinen Platz ein. Der Text ändert sich nur, wenn sich die Zahl ändert, damit Screenreader beim Tippen nicht wiederholen.
- Beim Absenden fügt der Editor die Zahl je Editor und den Kontext als versteckte Felder an (`tiny_ltqa11yhint_issues[<editor>]`, `tiny_ltqa11yhint_context`) und lässt das Absenden immer weiterlaufen. Der Hook `\core\hook\after_config` liest die Felder in derselben Anfrage (nur POST mit gültigem `sesskey`, nicht bei „Abbrechen“, nicht bei AJAX-Anfragen) und legt eine Warnung über `\core\notification::add()` in die Sitzung. Der Kern zeigt sie einmal auf der nächsten Seite, nach der Weiterleitung eines gespeicherten Formulars oder mit dem Formular nach einer fehlgeschlagenen Validierung; nach einem Neuladen oder dem nächsten Seitenwechsel ist sie verschwunden (Verhalten der Benachrichtigungen des Kerns, die nur einmal aus der Sitzung ausgegeben werden). Beim erneuten Öffnen des Editors steht der Hinweis wieder in der Statuszeile, solange der Text Befunde hat.
- Auslegung von AK3 („ein Hinweis bleibt sichtbar“): Sichtbar bleibt der Hinweis dort, wo der Text bearbeitet wird (Statuszeile beim Laden des Editors, ohne Personenbezug aus dem Inhalt berechnet). Auf der Zielseite nach dem Speichern erscheint er einmalig. Eine dauerhafte Anzeige auf Zielseiten bräuchte gespeicherte Befunde je Inhalt oder Person, die 07 und ADR-0007 ausschließen. Die Auslegung ist als OP-7.H05 zur Risikoakzeptanz geführt.
- Begründung: Die Statuszeile hält den Hinweis während des Schreibens sichtbar; die Benachrichtigung des Kerns ist der einzige offizielle Weg, nach der Weiterleitung auf eine beliebige Zielseite sichtbar zu bleiben, ohne Inhalte, Befunde oder Personenbezug zu speichern. Übertragen wird nur die Zahl.
- „Nicht mehr anzeigen“ schaltet Statuszeile und Benachrichtigung für die Person ab (Präferenz `tiny_ltqa11yhint_dismissed`, Speichern über `core_user/repository`); die Prüfung über Menü, Schaltfläche und Tastenkürzel bleibt. Wieder einschalten: Kontrollkästchen im Ergebnisdialog.

## Einstellungen, Feature-Schlüssel und Presets

- Website-Administration, Plugins, Texteditoren, TinyMCE, „Barrierefreiheitshinweise“ (`tiny_ltqa11yhint_settings`): „Aktive Prüfregeln“ (Standard: alle) und der Stand der Kernfunktionen.
- Steuerkonsole (ADR-0013): `tiny_ltqa11yhint` (Prüfung; aus: der Editor lädt nichts vom Plugin, `plugininfo::is_enabled()`) und `tiny_ltqa11yhint:savehint` (automatischer Hinweis, hängt von der Prüfung ab). Beide standardmäßig an, schaltbar je Instanz, Kategorie und Kurs. Der Editor fragt den Schlüssel im Kontext des Editors ab, also auch in Aktivitäten und Blöcken eines ausgeschalteten Kurses.
- Presets von `tool_ltqpresets`: Die Feature-Schlüssel lassen sich ohne Änderung an `tool_ltqpresets` über den Abschnitt `features` schalten, zum Beispiel:

```json
"features": [
  {"key": "tiny_ltqa11yhint", "state": "on", "reason": {"en": "Accessibility check in the editor.", "de": "Barrierefreiheitsprüfung im Editor."}},
  {"key": "tiny_ltqa11yhint:savehint", "state": "on", "reason": {"en": "Hint after saving.", "de": "Hinweis nach dem Speichern."}}
]
```

  Die Auswahl der Prüfregeln (`tiny_ltqa11yhint/rules`) kann ein Preset noch nicht setzen, weil die Positivliste der Einstellungen in `tool_ltqpresets` (`classes/local/allowlist.php`) fest im Code steht (offener Punkt OP-A11YHINT-01).

## Datenschutz

- Muster P1 (05, Zeile `tiny_ltqa11yhint`; 07, Abschnitt 4.1): nur die Präferenz „Nicht mehr anzeigen“, Aufbewahrung bis zur Kontolöschung. Export und Löschung über den Privacy Provider, auch bei ausgeschaltetem Feature-Schlüssel.
- Ergebnisse gelten dem Inhalt: Befunde werden nicht gespeichert, nicht protokolliert und nicht je Person ausgewertet (ADR-0007). Es gibt keine Ereignisse. Die Benachrichtigung nach dem Speichern liegt nur in der Sitzung der Person.

## Leistung

Gemessen in Chromium mit `checkContent()` aus `rules.js` über alle sechs Regeln, sieben Läufe je Fall, ohne und mit 4-facher CPU-Drosselung (CDP `Emulation.setCPUThrottlingRate`, Näherung für schwache Endgeräte). Seit der Reparatur nach Runde 2 merkt sich die Kontrastprüfung je Lauf die berechneten Stile und den Hintergrund jedes Vorfahren, statt für jeden Text bis zur Wurzel des Dokuments zu gehen; die Ergebnisse sind gegenüber 0.1.0 vor der Reparatur gleich (Vergleich mit hellem und dunklem Seitenhintergrund).

| Inhalt | Befunde | Median / Maximum ohne Drosselung | Median / Maximum bei 4-facher Drosselung |
| --- | --- | --- | --- |
| 500 Absätze mit Links, 100 Bilder ohne Alternativtext | 100 | 2,0 / 6,0 ms | 6,7 / 23,6 ms |
| 500 Absätze mit Inline-Farbe #999 | 500 | 5,9 / 11,4 ms | 18,0 / 68,8 ms |
| Word-Einfügung: 5000 Spans mit `color` und `background` | 0 | 32,9 / 54,5 ms | 147,8 / 240,8 ms |
| verschachtelt: 2000 Absätze in drei `div` unter einem `div` mit Inline-Farbe (10 000 Elemente) | 0 | 34,2 / 65,8 ms | 191,7 / 310,7 ms (vor der Reparatur 269,5 / 439,2 ms) |

Median und Maximum aus drei Messreihen auf dem Entwicklungsrechner. Ziel unter 200 ms. Ohne Drosselung liegen alle Fälle deutlich darunter; mit 4-facher Drosselung erreichen die beiden extremen Fälle (5000 eingefärbte Spans, 10 000 verschachtelte Elemente, also sehr lange Texte) im Median knapp das Ziel und im Maximum nicht. Die automatische Prüfung läuft frühestens eine Sekunde nach der letzten Änderung und beim Absenden; sie blockiert dann kurz die Eingabe, aber nie das Speichern. Messung auf einem echten schwachen Gerät und gegebenenfalls Aufteilen der Prüfung in Abschnitte: OP-7.H06.

## Abgrenzungen und offene Punkte

- OP-A11YHINT-01: Prüfregeln je Mandant per Preset setzen braucht einen Eintrag `tiny_ltqa11yhint/rules` in der Positivliste von `tool_ltqpresets` (Änderung dort, nicht hier). Bis dahin: Admin-Einstellung je Instanz und Feature-Schlüssel im Preset.
- OP-A11YHINT-02: ADR-0013, Punkt 6, sieht vor, dass der Flag-Dienst für `tiny`-Plugins auf Instanzebene zusätzlich den Kernschalter setzt. `local_ltqconsole` 0.1.0 tut das noch nicht. Wirkung heute: Ist der Schlüssel aus, lädt der Editor das Plugin nicht (geprüft je Kontext); in der Plugin-Verwaltung des Editors erscheint es aber weiter als aktiv.
- OP-7.H05 (Risikoakzeptanz): Auslegung von US-E05-006 AK3 „Hinweis bleibt sichtbar“ (siehe Abschnitt Hinweis beim Schreiben und nach dem Speichern).
- OP-7.H06: Leistung bei sehr großen, verschachtelten Texten auf schwachen Geräten (siehe Leistung).
- OP-A11YHINT-03 (Nutzertest): Verständlichkeit der Befund- und Behebungstexte, Auffindbarkeit von Statuszeile, Tastenkürzel und Wiedereinschalten, Störwirkung der Statuszeile beim Schreiben, Platz der Benachrichtigung nach dem Speichern. Die Usability-Kriterien sind technisch umgesetzt, aber nicht mit Lehrenden getestet.
- Kursweiter Bericht über alle Inhalte: nicht Teil dieses Plugins (E18, `local_ltqa11y`).
- Die Mobile App wertet das Plugin nicht aus (kein `plugin_with_configuration_for_external`).

## Grenzen

- Leere Links ohne Inhalt entfernt TinyMCE selbst; die Regel `linktext` greift bei Links mit Bildern ohne Alternativtext, mit Leerzeichen oder mit leeren Elementen.
- Eingebettete Videos von YouTube, Vimeo und anderen Anbietern (Links, iframes) lassen sich nicht auf Untertitel prüfen; ebenso wenig ein Transkript neben einer Audiodatei (möglicher Fehlalarm, der Hinweis nennt das Transkript als Lösung).
- Kontrast: nur Inline-Farben; Hintergrundbilder und Farbangaben außerhalb von rgb()/Hex in berechneten Stilen (zum Beispiel oklch) werden übersprungen; Probleme nur im dunklen Modus siehe oben.
- Der Hinweis nach dem Speichern erscheint nur bei normal abgeschickten Formularen. Formulare, die per AJAX gesendet werden (Modalformulare), zeigen nur die Statuszeile. Die versteckten Felder kann eine Person manipulieren; das betrifft nur ihre eigene Benachrichtigung (Werte begrenzt, nur Zahlen).
- Die Prüfung ersetzt keine Durchsicht von Hand (Lesereihenfolge, Aussagekraft von Alternativtexten, Sprache); der Dialog sagt das.
- Das Kontrollkästchen im Dialog ist das Formularelement des Kerns (16 Pixel) mit Beschriftung als Klickfläche; axe 4.10.3 (Moodle 5.1 und 5.2) und 4.13.0 (Moodle 5.3) melden keinen Verstoß gegen target-size.

## Kern- und TinyMCE-APIs in 5.1, 5.2 und 5.3

Nachgesehen in `MOODLE_501_STABLE`, `MOODLE_502_STABLE`, `MOODLE_503_STABLE` (TinyMCE 7.7.1, 8.2.2, 8.9.0):

- PHP: `editor_tiny\plugin::is_enabled()` (gleiche Signatur), `plugin_with_buttons`, `plugin_with_menuitems`, `plugin_with_configuration`, `editor_tiny\manager::get_plugin_configuration()`, `editor_tiny\plugininfo\tiny::get_enabled_plugins()` und `enable_plugin()`, `\core\hook\after_config`, `\core\notification::add()` mit `WARNING`, Callback `<komponente>_user_preferences` über `get_plugins_with_function()` in `core_user::get_preference_definition()`, `core_user::is_current_user()`, Privacy `user_preference_provider`, `admin_setting_configmulticheckbox`, `admin_setting_heading`.
- AMD: `editor_tiny/loader` (`getTinyMCE`), `editor_tiny/utils` (`getPluginMetadata`, `getButtonImage`, `addMenubarItem`, `addToolbarButton`), `editor_tiny/options` (`getPluginOptionName`), `core/modal` (`Modal.create`, `destroy`), `core/modal_events`, `core/templates` (`renderForPromise`), `core/str`, `core/pending` (in 5.3 als ESM-Modul mit AMD-Brücke), `core/notification`, `core/toast` (`add`), `core_user/repository` (`setUserPreference`).
- TinyMCE: `editor.ui.registry.addIcon`, `addButton`, `addMenuItem` (mit `shortcut`), `editor.addCommand`, `editor.addShortcut` (F-Tasten über die Tastentabelle), `editor.options.register`, `editor.serializer.addTempAttr`, `editor.dom.addStyle`, `editor.selection.select` und `scrollIntoView`, `editor.formElement`, Ereignisse `PreInit`, `init`, `input`, `change`, `SetContent`, `Undo`, `Redo`, `ExecCommand`, `remove`.
- Kernplugins: `tiny_media` (Meldung `presentationoraltrequired`, Vorlage `tiny_media/image/image` mit `role="presentation"`, Untertitelspuren in `embed_media_video`), `tiny_accessibilitychecker`.

## Tests

- PHPUnit (`tiny_ltqa11yhint_testsuite`): Plugininfo und Konfiguration an den Editor, Flag aus lädt nichts (Instanz, Kurs, Aktivität im Kurs), Hinweis-Flag je Kategorie, Recht, Prüfregeln und Admin-Einstellung, Erkennung der Kernfunktionen, Hinweis nach dem Speichern (Summen, Grenzen, sesskey, Abbrechen, Gast, manipulierte Werte, Flag, Präferenz, Hook), Präferenz und Web-Service-Definition, Privacy Provider, Installation und Deinstallation.
- Behat mit JavaScript (`check.feature`): Überschriftensprung und Kontrast mit Fundstelle und Hinweis, Tastenkürzel mit Live-Region und Fokus im Editor nach „Zur Fundstelle“ (eigene Schritte, weil der Kernschritt für benannte Tasten keine Funktionstasten kennt), Bild mit ungültiger Prozentkodierung im Dateinamen, Video, Link (auch nur mit `aria-hidden`-Inhalt), Tabelle, Kontrast 3:1 bei großem Text, Video mit Untertitelspur, Speichern ohne Blockieren mit Hinweis (einmalig, nach Neuladen nur noch in der Statuszeile), „Nicht mehr anzeigen“ und Wiedereinschalten, beide Flags aus. `accessibility.feature`: axe für Statuszeile, Dialog (auch 320 Pixel) und Einstellungsseite in Boost und `theme_ltq` hell und dunkel. `settings.feature`: Prüfregeln speichern, Eintrag in der Plugin-Verwaltung.
- Alle Behat-Szenarien tragen `@tiny_ltqa11yhint` und laufen deshalb mit JavaScript: Der Kern erzwingt für jedes Szenario mit einem Tag `tiny_*` JavaScript (`behat_editor_tiny::set_default_editor_flag()`).
