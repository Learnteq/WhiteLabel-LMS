# QA-Bericht local_ltqconsole 0.3.0

- Release: `local_ltqconsole` 0.3.0 (Version 2026122308, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 31 (Must, MVP), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqconsole` (Einstellungen nach Aufgaben, US-E14-003), Phase 7, Register offener Punkte. Der CI-Workflow ist unverändert. Das Inkrement baut auf 0.2.0 (Inkrement 30, nicht gemergt) auf.
- Testumgebung: keine Moodle-Installation und keine Datenbank auf dem Entwicklungsrechner; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar: PHP 8.4.28 auf der Kommandozeile und der Quelltext von Moodle 5.1 und 5.3 (flache Klone).
- Verantwortlich: Entwicklung (Runde 1 und 2) und ein unabhängiges Review (Runde 2). Zweites Review, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0. Diese Zahlen sagen wenig über die Qualität aus: **PHPUnit, Behat und axe sind nicht gelaufen**, auch die bestehenden Tests der Konsole und der abhängigen Plugins nicht erneut. Ebenfalls nicht gelaufen: phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, der Upgrade-Schritt. Die Seite wurde nie in einem Browser gesehen.

Stand der Akzeptanzkriterien von US-E14-003:

| AK | Stand |
|---|---|
| AK1 (Basis: höchstens 10 Einstellungen je Gruppe, jede mit Klartextbeschreibung und Standardwert) | umgesetzt; die Grenze prüft ein Test an der Definition, Beschreibung und Standard prüft ein Test gegen den echten Administrationsbaum (nicht gelaufen). Die Beschreibungen stammen aus dem Kern und sind nicht durchgehend Klartext für Laien; Einstellungen ohne Standard zeigen „keiner“ (OP-7.N31-02) |
| AK2 (Stufe bleibt als Nutzerpräferenz erhalten) | umgesetzt; PHPUnit und Behat geschrieben, nicht gelaufen |
| AK3 (Hinweis „n geänderte Einstellungen ausgeblendet“) | umgesetzt; der Vergleich lief lokal als reine Funktion, der Hinweis selbst nur in nicht gelaufenen Tests |
| AK4 (klassische Administration unverändert erreichbar) | umgesetzt: am Kern wird nichts geändert, die Seite verlinkt die klassische Administration |

Die Zuordnung der Einstellungen zu Bereichen, Gruppen und Stufen ist ein Vorschlag der Entwicklung nach dem Prototyp (Screen 08) und nicht abgenommen. Die Seite liest nur; die Eingabefelder und die Speichern-Leiste des Screens fehlen (OP-7.N31-02).

Tatsächlich ausgeführt:

- **Syntax:** `php -l` für alle PHP-Dateien des Plugins, ohne Fehler.
- **Sprachdateien:** Englisch und Deutsch mit denselben 155 Schlüsseln, sortiert; alle im Code und in der Definition verwendeten neuen Schlüssel vorhanden.
- **CSS:** `grunt stylelint:css` mit den Werkzeugen des Kerns 5.3 über `styles.css`, ohne Befund.
- **JSON:** `settingsareas/areas.json` und der Beispielkontext der Vorlage lesbar.
- **Vergleich von Wert und Standard:** `settings_areas::is_changed()` mit PHP auf der Kommandozeile über 18 Fälle (Zahl als Text, Kontrollkästchen, Dauer in anderen Einheiten, Listen, Mehrfachauswahl, nie gespeichert, ohne Standard). Dabei fiel ein Fehler auf (leere Auswahl gegen einen Standard ohne angekreuzte Kästchen galt als geändert); er ist behoben, der Fall steht als „nothing ticked“ im Datenlieferanten des Tests.
- **Definition:** höchstens 7 Basis-Einstellungen je Gruppe (Grenze 10), 71 Einstellungen, jede nur einmal.
- **Namen im Kern:** Alle 67 Einstellungen außerhalb von `theme_ltq` kommen mit ihrem Namen im Quelltext von 5.1 und 5.3 vor (Suche nach dem Namen in den Einstellungsdateien). Das belegt nicht, dass sie auf jeder Website im Baum stehen: einige hängen von Bedingungen ab.

Am Quelltext des Kerns gelesen (5.1 und 5.3), nicht ausgeführt: die Standardwerte und Beschreibungen der Basis-Einstellungen; dass `admin_setting_configduration` Standard und Wert als Paar aus Zahl und Einheit liefert; dass die Support-Adresse keinen Standard hat; der Test-Writer des Datenschutz-Subsystems.

Annahmen, die weder gelesen noch ausgeführt sind: Zweig 5.2; Ladezeit der Seite (sie baut bei jedem Aufruf den vollständigen Administrationsbaum und liest rund 70 Werte); `get_setting()` aller 71 Einstellungen ohne Nebenwirkung und ohne Meldung; Darstellung der Standardwerte von Spezialtypen (Zeitzone, Land, Startseite, gespeicherte Dateien); Kontrast der Marken in `theme_ltq`.

Geänderte bestehende Dateien (Regressionsrisiko): `settings.php`, `version.php`, `db/upgrade.php`, `styles.css`, beide Sprachdateien, `classes/privacy/provider.php` (zusätzliche Schnittstelle) und `tests/privacy/provider_test.php` (drei statt zwei Metadaten-Einträge).

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit neu: `settings_areas_test` (10 Testmethoden, davon eine mit 17 Datensätzen); geändert: `provider_test` | nicht gelaufen | keine | keine Testumgebung, OP-7.N31-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB; Upgrade von 0.2.0 | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat neu: `settings_areas.feature` (6 Szenarien ohne JavaScript), `settings_areas_accessibility.feature` (1 Szenario mit axe) | nicht gelaufen | keine | OP-7.N31-CI |
| Performance | keine Messung | nicht gelaufen | keine | OP-7.N31-03 |
| Sicherheit | Durchsicht durch die Entwicklung (Abschnitt 2.1) und ein unabhängiges Review ohne Ausführung | nur Durchsicht | keine | OP-7.N31-01 |
| Statisch | `php -l`; Sprachschlüssel; JSON; Stylelint; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien | grün | 0 Fehler | lokal |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Die Seite verlangt `local/ltqconsole:view` im Systemkontext. Gezeigt werden nur Einstellungen aus dem Administrationsbaum, den der Kern für die Person baut; jede Seite wird mit `check_access()` geprüft. Die Zielseite prüft den Zugriff selbst noch einmal.
- Die Seite gibt nie einen gespeicherten Wert aus, nur Standardwert und Marke. Die Marke verrät, dass ein Wert vom Standard abweicht; das sieht nur, wer die Einstellung auch öffnen darf.
- Der Wechsel der Stufe ist ein POST mit `sesskey`; unbekannte Stufen und Bereiche werden verworfen.
- Die Stufe ist eine Nutzerpräferenz: im Provider deklariert, im Export enthalten, bei Deinstallation entfernt.
- Texte des Kerns werden als reiner Text übernommen und in der Vorlage maskiert ausgegeben.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-CO0.3.0-001 | niedrig | Leere Mehrfachauswahl galt gegenüber einem Standard ohne angekreuzte Kästchen als geändert (gefunden beim lokalen Lauf des Vergleichs) | leere Auswahl und Standard ohne angekreuzte Kästchen sind gleich | Datensatz „nothing ticked“ in `test_is_changed`; lokal mit PHP vor der Reparatur falsch, danach richtig; in PHPUnit nicht gelaufen | behoben, Nachtest in der CI offen |
| QA-CO0.3.0-002 | hoch | `test_basic_settings_exist_with_description_and_default` wäre sicher fehlgeschlagen: PHPUnit schaltet alle Protokollspeicher ab, die Seite des Standardprotokolls ist dann verborgen und `logstore_standard|loglifetime` fehlt (Review, am Quelltext von 5.1 und 5.3 bestätigt) | Test schaltet den Speicher vor der Prüfung ein | der Test selbst; nicht gelaufen | behoben, Nachtest in der CI offen |
| QA-CO0.3.0-003 | niedrig | Die Standardsprache galt je nach Sprache der betrachtenden Person als geändert, weil der Kern diese Sprache als Standard nennt | fester Vergleichswert `en` | `test_default_text`; nicht gelaufen | behoben, Nachtest in der CI offen |
| QA-CO0.3.0-004 | niedrig | README: die Zahl an der Gruppe zählt nur angezeigte geänderte Einstellungen, nicht alle | Text berichtigt | keiner (nur Doku) | behoben |

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf in Moodle. Ausgeführt und nicht ausgeführt: siehe Abschnitt 1.
- Runde 2 (2026-12-22): unabhängiges Review durch Lesen von Code und Kern-Quelltext, ohne Ausführung; keine Sicherheits- oder Datenschutzbefunde, drei Befunde (QA-CO0.3.0-002 bis 004), alle behoben. Danach nur `php -l`; kein Testlauf.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 31, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: Inkrement 30 gemergt, grüner CI-Lauf (OP-7.N31-CI), ein zweites unabhängiges Review mit Reparatur und Nachtest (OP-7.N31-01), fachliche Abnahme der Zuordnung (OP-7.N31-02).

### Nicht getestet

- alle neuen und alle bestehenden PHPUnit-Tests und Behat-Szenarien des Plugins und der abhängigen Plugins, auf allen Zweigen und Datenbanken
- der Upgrade-Schritt von 0.2.0
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- die Seite in einem Browser, mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- die Seite mit deutschem Sprachpaket des Kerns
- der Bereich „Marke und Darstellung“ mit installiertem `theme_ltq`
- Ladezeit der Seite
- Screenreader und Tastatur von Hand
- Zweig 5.2

### Offene Punkte

- OP-7.N31-CI: CI-Lauf für `local_ltqconsole` 0.3.0.
- OP-7.N31-01: zweites unabhängiges Review.
- OP-7.N31-02: fachliche Entscheidungen, insbesondere die Zuordnung der Einstellungen und das Fehlen der Eingabefelder.
- OP-7.N31-03: Nachweise von Hand.
