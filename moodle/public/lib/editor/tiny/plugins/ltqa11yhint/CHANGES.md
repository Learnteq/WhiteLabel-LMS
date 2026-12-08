# Änderungen tiny_ltqa11yhint

## 0.1.1 (unveröffentlicht)

Version 2026121001, MATURITY_ALPHA, Robustheit nach der CI-Runde von Inkrement 12 (PR 15).

- Ergebnisdialog: synchrone Sperre gegen doppeltes Öffnen. Ein zweiter Aufruf (zum Beispiel Menü und Schaltfläche oder Tastenkürzel kurz nacheinander), solange der erste Dialog noch vorbereitet wird, öffnet keinen zweiten Dialog mehr; die Sperre wird auch bei einem Fehler wieder gelöst. `amd/build` neu erzeugt.
- Keine Änderung an Datenbank, Strings, Rechten oder Einstellungen; alle Tests unverändert.

## 0.1.0 (unveröffentlicht)

- Barrierefreiheitsprüfung beim Schreiben als Unterplugin von `editor_tiny` (US-E05-006 AK2, AK3; US-E03-008 AK3): Befehl „Barrierefreiheit prüfen“ im Menü Werkzeuge, in der Werkzeugleiste (Bereich „content“) und mit Strg+Umschalt+F9 (macOS: Cmd+Umschalt+F9).
- Sechs Prüfregeln als reine Funktionen in `amd/src/rules.js`: Bilder ohne Alternativtext oder ohne Markierung „dekorativ“ (auch Dateiname als Alternativtext), übersprungene Überschriftenebenen, Textkontrast unter 4,5:1 bzw. 3:1 bei großem Text mit Inline-Farben, Video und Audio ohne Untertitelspur sowie Links auf Mediendateien, Links ohne erkennbaren Text, Tabellen ohne Kopfzellen.
- Ergebnisdialog als Modal des Kerns mit Regel, Details, Fundstelle, Behebungshinweis und „Zur Fundstelle“ (Element wird ausgewählt, in den Sichtbereich geholt und mit einem temporären Attribut markiert, das nie gespeichert wird); Anzahl über eine Live-Region.
- Automatischer Hinweis: Statuszeile unter dem Editor, Prüfung beim Ändern des Inhalts und beim Absenden des Formulars, Benachrichtigung des Kerns auf der nächsten Seite (Hook `\core\hook\after_config`); das Speichern wird nie blockiert.
- „Nicht mehr anzeigen“ als Nutzerpräferenz `tiny_ltqa11yhint_dismissed` (Web Service des Kerns, nur eigenes Konto), im Dialog wieder einschaltbar; Privacy Provider nach Muster P1.
- Feature-Schlüssel `tiny_ltqa11yhint` (Prüfung; aus: der Editor lädt nichts vom Plugin) und `tiny_ltqa11yhint:savehint` (automatischer Hinweis), je Instanz, Kategorie und Kurs, schaltbar über die Steuerkonsole und Presets; harte Abhängigkeit `local_ltqconsole`.
- Admin-Einstellung „Aktive Prüfregeln“ und Anzeige der Kernfunktionen (Alternativtext-Pflicht in `tiny_media`, `tiny_accessibilitychecker`).
- Recht `tiny/ltqa11yhint:use` (Archetyp Nutzer), Deinstallation entfernt Flags und Präferenzen.
- Tests: PHPUnit (27 Tests), Behat mit JavaScript für Prüfung, Fundstelle, Speichern, Hinweis, „Nicht mehr anzeigen“ und Flags, Barrierefreiheit mit axe in Boost und `theme_ltq` hell und dunkel; CI-Matrix mit sechs Einträgen.
- Reparatur nach den Reviews (Runde 2): Ergebnisdialog öffnet auch bei ungültiger Prozentkodierung in Bild-, Medien- oder Linkadressen (zum Beispiel `rabatt-50%.png`); Linktext-Regel überspringt Inhalte mit `aria-hidden="true"` und wertet `aria-label` von `svg` und `role="img"` sowie `title` von `svg`; „Zur Fundstelle“ mit eigenem zugänglichem Namen je Befund (`goto_label`); Kontrastprüfung merkt sich Stile und Hintergründe je Lauf (schneller bei verschachtelten Texten, Ergebnis unverändert).
- Doku: Benachrichtigung nach dem Speichern erscheint einmalig, danach Statuszeile im Editor (Auslegung von US-E05-006 AK3 als offener Punkt); Leistungsmessung mit Word-Einfügung, verschachteltem Inhalt und CPU-Drosselung.
- Behat: Tastenkürzel, Live-Region und Fokus nach „Zur Fundstelle“, Negativprüfungen auf den eigenen Hinweis eingeschränkt, Verhalten nach dem Neuladen.
