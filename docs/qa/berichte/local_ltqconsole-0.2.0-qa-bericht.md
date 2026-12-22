# QA-Bericht local_ltqconsole 0.2.0

- Release: `local_ltqconsole` 0.2.0 (Version 2026122307, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 30 (Must, MVP), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqconsole` (Einstellungssuche, US-E14-002), Phase 7, Register offener Punkte. Der CI-Workflow ist unverändert. Alle Plugins der Suite hängen von der Steuerkonsole ab.
- Testumgebung: keine Moodle-Installation und keine Datenbank auf dem Entwicklungsrechner; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar: PHP 8.4.28 auf der Kommandozeile, Node 22.23.2, der Quelltext von Moodle 5.1.10+ und 5.3 (flache Klone der Zweige MOODLE_501_STABLE und MOODLE_503_STABLE) mit den Build-Werkzeugen des Kerns (Grunt, ESLint, Stylelint).
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0. Diese Zahlen sagen wenig über die Qualität aus: **PHPUnit, Behat und axe sind nicht gelaufen**, auch die bestehenden Tests der Konsole und der abhängigen Plugins nicht erneut. Ebenfalls nicht gelaufen: phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, der Upgrade-Schritt, jede Messung der Geschwindigkeit im Browser.

Stand der Akzeptanzkriterien von US-E14-002:

| AK | Stand |
|---|---|
| AK1 (27 von 30 Referenzaufgaben unter den ersten 3 Treffern) | **nicht abgenommen.** Eine Liste von Referenzaufgaben gab es nicht; die 30 Aufgaben in `tests/fixtures/reference_tasks.json` sind ein Vorschlag der Entwicklung, ebenso die Alltagsbegriffe. Das Ergebnis der Simulation (unten) belegt nur, dass beide zueinander passen (OP-7.N30-02) |
| AK2 (1 Klick, hervorgehoben und fokussiert) | umgesetzt; Behat-Szenario mit JavaScript geschrieben, nicht gelaufen. Ohne JavaScript nur Markierung, kein Fokus |
| AK3 (Ergebnisse in höchstens 300 ms) | **nicht gemessen.** Gemessen ist nur die Rangfolge allein (unten). Der erste Aufruf je Person baut den Index und liegt mit Sicherheit darüber (OP-7.N30-03) |
| AK4 („Modul aus“ mit Link zum Feature-Flag) | umgesetzt; PHPUnit und Behat geschrieben, nicht gelaufen |

Tatsächlich ausgeführt:

- **Syntax:** `php -l` für alle PHP-Dateien des Plugins, ohne Fehler.
- **Sprachdateien:** Englisch und Deutsch mit denselben 109 Schlüsseln, sortiert; alle in Code und Vorlagen verwendeten neuen Schlüssel vorhanden.
- **JSON:** beide Begriffsdateien, die Referenzaufgaben und die Beispielkontexte der zwei Vorlagen lesbar.
- **JavaScript und CSS mit den Werkzeugen des Kerns (5.3):** `grunt amd` baut `settingsearch` und `focussetting`; ESLint ohne Befund. Derselbe Lauf erzeugt das bestehende `console.min.js` samt Quellkarte byte-gleich zum Repository, das Werkzeug arbeitet also wie das der CI. `grunt stylelint:css` für `styles.css` ohne Befund.
- **Simulation der Rangfolge:** Die Rangfolge ist eine reine Funktion und lief mit PHP auf der Kommandozeile über einen Näherungsindex, den ein Hilfsskript aus dem Quelltext des Kerns liest (Einstellungen und Seiten aus `admin/settings/*.php` und den `settings.php` der Kern-Plugins mit ihren englischen Texten; 1.609 Einträge für 5.1, 1.572 für 5.3). Der Näherungsindex ist nicht der echte Administrationsbaum: Einstellungen, deren Titel im Quelltext aus einer Variable kommt, fehlen (zum Beispiel `core_admin|logo`), Pfade bestehen nur aus dem Seitennamen.

| Lauf | 5.1 | 5.3 |
|---|---|---|
| Deutsch, mit Alltagsbegriffen | 30 von 30 | 30 von 30 |
| Englisch, mit Alltagsbegriffen | 30 von 30 | 30 von 30 |
| Englisch, ohne Alltagsbegriffe | 23 von 30 | 23 von 30 |
| Zeit je Anfrage, nur Rangfolge, ohne Moodle | 14,8 ms | 14,7 bis 16,0 ms |

Am Quelltext des Kerns gelesen (5.1 und 5.3), nicht ausgeführt:

- Die Klassen des Administrationsbaums heißen in 5.3 anders als in 5.1 (`core_admin\setting\tree\...`), haben aber dieselben öffentlichen Eigenschaften und Methoden; der Index erkennt Knoten deshalb an dem, was sie haben, nicht an Klassennamen.
- `admin/settings/*.php` baut den Baum abhängig von den Rechten der aktuellen Person.
- Die Zeile einer Einstellung trägt die Kennung `admin-<name>`, die Seite den Seitentyp `admin-setting-<section>`.
- `before_footer_html_generation` wird vor dem Einfügen des JavaScript-Endes ausgelöst.
- Der Behat-Schritt `the focused element is` und die Texte „Password policy“ und „Site security settings“ existieren in beiden Zweigen.

Annahmen, die weder gelesen noch ausgeführt sind:

- Zweig MOODLE_502_STABLE.
- Der Aufbau des vollständigen Baums in einer Web-Service-Anfrage (ohne Seitenausgabe) und nacheinander für mehrere Personen in einem PHPUnit-Lauf.
- Das Verhalten des Anwendungs-Caches mit Einträgen dieser Größe (mehrere tausend Einträge je Person).
- Dass Behat beim Setzen des Feldes mit JavaScript das Ereignis `input` auslöst.
- Kontrast der Marken und der Markierung in `theme_ltq` hell und dunkel.

Geänderte bestehende Dateien (Regressionsrisiko): `db/caches.php`, `db/services.php`, `db/upgrade.php`, `settings.php`, `version.php`, beide Sprachdateien. Neu und auf jeder Seite wirksam: `db/hooks.php` (Rückruf im Seitenfuß, kehrt außerhalb von Einstellungsseiten sofort zurück) und `styles.css`.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit neu: `settings_search_test` (14 Testmethoden); bestehende Tests des Plugins | nicht gelaufen | keine | keine Testumgebung, OP-7.N30-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB; Upgrade von 0.1.1; abhängige Plugins | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat neu: `settings_search.feature` (4 Szenarien ohne, 1 mit JavaScript), `settings_search_accessibility.feature` (1 Szenario mit axe); bestehende Szenarien | nicht gelaufen | keine | OP-7.N30-CI |
| Performance | nur die Rangfolge allein, siehe Abschnitt 1; keine Messung in Moodle oder im Browser | nicht gelaufen (AK3 offen) | 15 ms je Anfrage ohne Moodle | OP-7.N30-03 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N30-01 |
| Statisch | `php -l`; Sprachschlüssel; JSON; `grunt amd` mit ESLint; `grunt stylelint:css`; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien | grün | 0 Fehler | lokal |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Seite und Web Service verlangen `local/ltqconsole:view` im Systemkontext. Das Recht hat auch die Managerrolle, die die Website nicht konfigurieren darf.
- Der Index entsteht aus dem Baum, wie ihn die Person selbst sieht, und wird unter ihrer Kennung abgelegt; ein Index wird nie zwischen Personen geteilt. Bei jeder Suche werden die Rechte jeder Seite im Kontext der Seite erneut geprüft, damit ein entzogenes Recht nicht bis zum Ablauf des Caches Treffer liefert.
- Der Index enthält Titel und Beschreibungen, keine Werte. Die Zielseite prüft den Zugriff selbst noch einmal.
- Treffer werden in den Vorlagen maskiert ausgegeben; Adressen entstehen über `moodle_url`. Der Parameter `ltqfocus` wird nur als Wahrheitswert gelesen, die Kennung der Einstellung liest das Modul aus dem Anker der Adresse und verwendet sie nur für `getElementById`.
- Die Anfrage ist auf 100 Zeichen begrenzt; sie wird nicht gespeichert und nicht protokolliert.
- Offen für das Review: Größe des Caches je Person; ob Titel von Seiten, die eine Person nicht öffnen darf, über Pfadangaben anderer Treffer sichtbar werden können (Pfade bestehen aus Kategorien, deren Zugriff der Kern aus den Kindern ableitet).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Keine. PHPUnit und Behat sind nicht gelaufen, ein unabhängiges Review steht aus.

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf in Moodle. Ausgeführt und nicht ausgeführt: siehe Abschnitt 1.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 30, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf (OP-7.N30-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N30-01), abgenommene Referenzaufgaben (OP-7.N30-02).

### Nicht getestet

- alle neuen und alle bestehenden PHPUnit-Tests und Behat-Szenarien des Plugins und der abhängigen Plugins, auf allen Zweigen und Datenbanken
- der Upgrade-Schritt von 0.1.1
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- AK1 gegen den echten Administrationsbaum und gegen eine abgenommene Aufgabenliste
- AK3: Zeit bis zum Treffer im Browser, erster Aufruf und folgende
- Suche mit deutschem Sprachpaket des Kerns (Titel und Beschreibungen deutsch)
- die Seite und die Markierung mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; `forced-colors`; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Zweig 5.2

### Offene Punkte

- OP-7.N30-CI: CI-Lauf für `local_ltqconsole` 0.2.0.
- OP-7.N30-01: zwei unabhängige Reviews.
- OP-7.N30-02: Abnahme der Referenzaufgaben und fachliche Entscheidungen.
- OP-7.N30-03: Nachweise von Hand, insbesondere AK3.
