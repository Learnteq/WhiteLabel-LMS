# QA-Bericht local_ltqconsole 0.2.0

- Release: `local_ltqconsole` 0.2.0 (Version 2026122307, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 30 (Must, MVP), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqconsole` (Einstellungssuche, US-E14-002), Phase 7, Register offener Punkte. Der CI-Workflow ist unverändert. Alle Plugins der Suite hängen von der Steuerkonsole ab.
- Testumgebung: keine Moodle-Installation und keine Datenbank auf dem Entwicklungsrechner; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar: PHP 8.4.28 auf der Kommandozeile, Node 22.23.2, der Quelltext von Moodle 5.1.10+ und 5.3 (flache Klone der Zweige MOODLE_501_STABLE und MOODLE_503_STABLE) mit den Build-Werkzeugen des Kerns (Grunt, ESLint, Stylelint).
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Stand nach Runde 2: 11 Befunde, davon 9 behoben (Nachtest in der CI offen) und 2 offen (mittel: AK3 nicht gemessen; niedrig: QA-CO0.2.0-011). Diese Zahlen sagen wenig über die Qualität aus: **PHPUnit, Behat und axe sind nicht gelaufen**, auch die bestehenden Tests der Konsole und der abhängigen Plugins nicht erneut. Ebenfalls nicht gelaufen: phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, der Upgrade-Schritt, jede Messung der Geschwindigkeit im Browser.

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
| Unit | PHPUnit neu: `settings_search_test` (18 Testmethoden); bestehende Tests des Plugins | nicht gelaufen | keine | keine Testumgebung, OP-7.N30-CI |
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

Quelle: zweite Durchsicht der Entwicklung (E) und ein unabhängiges Review am Code und am Quelltext des Kerns 5.1 und 5.3, ohne Ausführung in Moodle (R). „Lokal“ heißt: mit PHP auf der Kommandozeile über die reine Rangfolge ausgeführt. Kein Nachtest lief in PHPUnit oder Behat.

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-CO0.2.0-001 | hoch (R) | `test_focus_only_after_a_hit` übergab dem Hook den Platzhalter-Renderer von PHPUnit; der Konstruktor verlangt einen echten Renderer, der Test wäre mit einem Typfehler abgebrochen | Test nutzt `$PAGE->get_renderer('core')` | der Test selbst | behoben, nicht gelaufen |
| QA-CO0.2.0-002 | hoch (R) | Bei einem Modul ohne Schlüssel mit dem Namen der Komponente führte „Zum Feature-Flag“ zum alphabetisch ersten Schlüssel, im Fixture zu einem, der einen anderen Schlüssel voraussetzt: ein Schalter brachte das Modul nicht zurück (AK4), und der Test erwartete einen anderen Schlüssel | Link führt zum ersten Schlüssel ohne Abhängigkeit und ohne Freigabe | `test_page_of_a_module_that_is_off` erwartet diesen Schlüssel | behoben, nicht gelaufen |
| QA-CO0.2.0-003 | mittel (E, R) | Texte des Kerns, die ein Element in spitzen Klammern nennen (zum Beispiel die Beschreibung von `media_videojs/audiocssclass`), ließen den Web Service mit `invalid_response_exception` enden: beim Tippen erschien ein Fehlerdialog statt der Treffer | spitze Klammern werden im Index zu einfachen Anführungszeichen (‹ ›) | `test_text_with_angle_brackets` | behoben, nicht gelaufen |
| QA-CO0.2.0-004 | niedrig (R) | Eine Anfrage mit `<` wurde vom Web Service abgewiesen, beim Tippen erschien ein Fehlerdialog | Anfrage und Statuszeile als Rohtext; die Ausgabe maskiert die Vorlage | `test_query_with_angle_bracket` | behoben, nicht gelaufen |
| QA-CO0.2.0-005 | mittel (R) | Der Zuschlag für einen ganzen Alltagsbegriff oder Titel griff nie, wenn dieser ein Füllwort oder ein einzelnes Zeichen enthielt („Sprache der Website“, „E-Mail Server“): ein fremder Titel konnte gewinnen | Begriffe und Titel werden für den Vergleich wie die Anfrage ohne Füllwörter abgelegt | `test_phrase_with_filler_words`; lokal vor der Reparatur falsch, danach richtig; Referenzaufgaben lokal weiter 30 von 30 | behoben, in PHPUnit nicht gelaufen |
| QA-CO0.2.0-006 | mittel (E) | Nach dem Schalten eines Feature-Schlüssels zeigte der Index bis zu einer Stunde den alten Stand: Seiten eines wieder eingeschalteten Moduls fehlten oder blieben als „Modul aus“ stehen | der Index wird beim Ereignis `feature_state_updated` verworfen | `test_index_starts_anew_when_a_key_is_switched` | behoben, nicht gelaufen |
| QA-CO0.2.0-007 | niedrig (R) | Auf Einstellungsseiten mit Reitern (Boost, Classic) lag eine gefundene Einstellung im nicht gezeigten Reiter; Einstellungen ohne einfaches Feld wurden markiert, aber nicht fokussiert (AK2) | Modul öffnet den Reiter; ohne Feld erhält die Zeile den Fokus | kein automatischer Test; Build und ESLint auf 5.1 und 5.3 grün | behoben, ungetestet (OP-7.N30-03) |
| QA-CO0.2.0-008 | niedrig (R) | Doku und Kommentare sagten, der Index enthalte „nie Werte“; einzelne Beschreibungen des Kerns nennen ein Verzeichnis des Servers | Aussage auf gespeicherte Werte begrenzt | Doku | behoben |
| QA-CO0.2.0-009 | niedrig (E) | Rechte wurden bei der Suche im Systemkontext nachgeprüft, auch wenn eine Seite einen eigenen Kontext hat | der Kontext der Seite steht im Index und wird geprüft | `test_only_what_the_user_may_open` prüft im Kontext des Eintrags | behoben, nicht gelaufen |
| QA-CO0.2.0-010 | mittel (R) | AK3 ist gefährdet und ungemessen: bei leerem Cache baut der erste Aufruf den ganzen Administrationsbaum; eine synthetische Messung des Reviews mit 6.000 Einträgen und vier Wörtern ergab 216 ms allein für die Rangfolge | keine; erst messen, dann die Rangfolge beschleunigen (Titelwörter beim Indexbau zerlegen) | Messung nach OP-7.N30-03 | **offen**; lokal gemessen nur die Rangfolge: 6.288 Einträge (Näherungsindex vierfach, PHP 8.4 CLI), 57 bis 59 ms je Anfrage im Mittel, 120 bis 124 ms bei vier Wörtern. Lesen aus dem Cache, Web Service und Aufbau des Baums sind nicht gemessen |
| QA-CO0.2.0-011 | niedrig (R, am Kern 5.3 bestätigt) | Seiten mit eigener Zugriffsfunktion (`accesscallback`, im Kern die Berichtsseiten in `reportbuilder.php`) haben keine Berechtigungen im Index; nach entzogenem Zugriff können sie bis zu einer Stunde als Treffer mit Titel erscheinen. Die Seite selbst verweigert den Zugriff | keine: Verwerfen des Index bei jeder Rollenänderung träfe jede Einschreibung, ein Weglassen der Seiten nähme Funktion | keiner | **offen**, begründet |

Hinweise des Reviews ohne Befund, im Register unter OP-7.N30-01 weiterzuführen: Seiten mit eigener Zugriffsprüfung statt Rechten (`accesscallback`) können nach entzogenem Zugriff bis zu einer Stunde als Treffer mit Titel erscheinen; die axe-Szenarien prüfen nur Treffer vom Typ Feature-Schlüssel; die Adresse `/admin/settings.php` ist fest und passt nicht zu einem umbenannten Administrationsverzeichnis.
## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf in Moodle. Ausgeführt und nicht ausgeführt: siehe Abschnitt 1.
- Runde 2 (2026-12-22): zweite Durchsicht und ein unabhängiges Review ohne Ausführung in Moodle; 10 Befunde, 9 repariert. Lokal erneut ausgeführt: `php -l`, Rangfolge über beide Näherungsindizes (30 von 30 in Deutsch und Englisch), der Phrasen-Fall vor und nach der Reparatur, Build der JavaScript-Module mit den Werkzeugen von 5.1 und 5.3 (beide Ergebnisse byte-gleich, ESLint ohne Befund). Das Review sagte zwei sicher fehlschlagende Tests voraus (Befunde 001 und 002) und hält zwei weitere für nicht entscheidbar (`test_reference_tasks`, `test_terms_belong_to_existing_entries`). Ein zweites unabhängiges Review steht aus.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 30, kein Release. Ein mittlerer Befund ist offen (QA-CO0.2.0-010). Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf (OP-7.N30-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N30-01), abgenommene Referenzaufgaben (OP-7.N30-02).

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

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Mittel, behoben:** Ein Suchtreffer fokussierte Passwort- und gesperrte Einstellungen nicht (US-E14-002 AK2). Die Build-Datei ist von Hand angepasst, `grunt` ist nicht gelaufen. Nicht nachgetestet.

## Nachtrag 2026-12-23: Gegenprüfung der Reparaturen

Statisch, ohne Ausführung.

- **Mittel, behoben:** `amd/build/focussetting.min.js.map` enthielt noch den alten Quelltext, weil der Build von Hand angepasst wurde. Am 2026-12-24 mit `grunt amd` des Kerns neu erzeugt (5.1 und 5.3 liefern dieselbe Datei). Alle übrigen Build-Dateien des Plugins sind dabei unverändert, die Quellkarte entspricht damit wieder dem Quelltext. Behat ist nicht gelaufen.
- Release: `local_ltqconsole` 0.2.0 (Version 2026122400, MATURITY_ALPHA, `supported` [501, 503]) · Art: Inkrement, kein Release · Datum: 2026-12-24
- Umfang: Befunde aus dem Review des Einrichtungsassistenten (US-E14-001) auf dem Zweig `feature/setup-assistent`
- Testumgebung: lokal nur `php -l` mit PHP 8.4; kein Moodle vorhanden

## 1 Zusammenfassung

Freigabe: nein. Die Befunde sind repariert, die Tests dazu sind noch nicht gelaufen. Bis zu einem grünen CI-Lauf gelten die Befunde als nicht nachgetestet.

## 2 Befunde

| ID | Schwere | Beschreibung | Reparatur | Regressionstest (`tests/setup_test.php`) |
|---|---|---|---|---|
| R-1 | hoch | „Design verwenden“ war vorab angehakt, „Speichern und weiter“ stellte eine bestehende Website auf `theme_ltq` um. | Die Vorbelegung entspricht dem aktiven Design. | `test_theme_default_mirrors_current_theme` |
| R-2 | mittel | Die Installation auf einer bestehenden Website löste die Umleitung aus und überschrieb das Anmeldeziel. | Markierung nur, wenn das Plugin mit Moodle selbst installiert wird (`during_initial_install()`, also noch keine aktiven Rollen). | `test_install_marks_new_site_only` |
| R-3 | mittel | Eine Starter-Site war vorausgewählt, veränderte Website und Menü und überschrieb die gewählte Markenfarbe. | Vorbelegung „Keine Starter-Site installieren“, gewählte Farbe wird nach der Installation wiederhergestellt, Zusammenfassung zeigt Farbe und Starter-Site. | `test_resume`, `test_starter_keeps_chosen_colour` |
| R-4 | niedrig | Bei Anmeldung über OAuth 2 ging die Umleitung verloren, die Markierung war schon gelöscht. | Die Markierung wird erst beim Öffnen des Assistenten gelöscht. OAuth 2 mit eigenem Ziel leitet weiterhin dorthin, die nächste Anmeldung ohne eigenes Ziel führt in den Assistenten. | `test_redirect_after_login` |
| R-5 | niedrig | Durch `config.php` erzwungene Einstellungen ließen den Schritt dauerhaft scheitern. | Erzwungene Einstellungen sind im Formular gesperrt und werden beim Speichern übergangen. | `test_forced_settings`, `test_forced_branding` |

Damit die Tests zu Design und Starter-Site nicht übersprungen werden, installiert die CI in den drei PostgreSQL-Läufen von `local_ltqconsole` zusätzlich `theme_ltq` und `local_ltqbuilder`. In den MariaDB-Läufen werden sie übersprungen.

## 3 Nicht ausgeführt

- PHPUnit, auch der Nachweis, dass die neuen Tests ohne die Reparatur fehlschlagen
- Integrationstests, Behat, Performance-Tests, Sicherheitsprüfungen
- phpcs, PHPDoc und die übrigen CI-Schritte
- Manuelle Prüfung des Assistenten im Browser
- Usability-Test (US-E14-001 AK2)
