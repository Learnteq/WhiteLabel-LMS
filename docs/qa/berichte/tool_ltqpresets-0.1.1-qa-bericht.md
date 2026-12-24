# QA-Bericht tool_ltqpresets 0.1.1

- Release: `tool_ltqpresets` 0.1.1 (Version 2026122300), Preset `self-registration-consent` 1.1.0 · Art: Inkrement 33, kein Release · Datum: 2026-12-22
- Umfang: ein neuer Preset-Wert (`deleteunconfirmed` = 24), Eintrag in der Erlaubnisliste mit Warnung, zwei Sprachtexte, ein PHPUnit-Test (US-E16-004 AK1, US-E16-012), Doku.
- Testumgebung: keine Moodle-Installation und keine Datenbank; die CI bricht mit `startup_failure` ab.
- Verantwortlich: Entwicklung (Runde 1 und 2) und ein unabhängiges Review (Runde 2). CI-Matrix steht aus.

## 1 Zusammenfassung

Freigabe: nein. **PHPUnit und Behat sind nicht gelaufen.**

**Wirkung beim Anwenden:** Der nächste Cron-Lauf löscht unbestätigte Konten, die älter als 24 Stunden sind, auch schon wartende. Rückgängig holt sie nicht zurück. Das Preset warnt davor.

## 2 Ergebnisse je Testart

| Testart | Ergebnis |
|---|---|
| Unit | `test_age_of_digital_consent_for_schools` geschrieben, nicht gelaufen |
| Integration, End-to-End, Performance | nicht gelaufen |
| Sicherheit | nur Durchsicht durch die Entwicklung |
| Statisch | `php -l`, JSON lesbar, Sprachschlüssel in Deutsch und Englisch gleich und sortiert |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft.

## 4 Befunde

Quelle: unabhängiges Review am Quelltext, ohne Ausführung.

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-P0.1.1-001 | mittel | Die Bestätigung auf der Kommandozeile zeigte die Löschwarnung nicht | Warnungen stehen vor der Frage | `test_confirmation_shows_warnings`; nicht gelaufen | behoben, Nachtest offen |
| QA-P0.1.1-002 | niedrig | Rückgängig konnte eine kürzere Frist ohne Warnung wiederherstellen | Warnung in Vorschau und Frage | `test_undo_that_shortens_a_period_is_warned`; nicht gelaufen | behoben, Nachtest offen |
| QA-P0.1.1-003 | niedrig | Der Export nannte für ausgelassene Werte einen unpassenden Grund | Text neutral | keiner | behoben |
| QA-P0.1.1-004 | niedrig | README nannte die neue unumkehrbare Folge nicht | ergänzt | keiner (Doku) | behoben |
| QA-P0.1.1-005 | niedrig | „Link gilt 24 Stunden“ trifft nur mit laufendem Cron zu; `minEngineVersion` war zu niedrig | Text berichtigt, `minEngineVersion` 0.1.1 | keiner | behoben; AK1 nur näherungsweise erfüllt |

## 5 Nicht getestet

Alle PHPUnit-Tests und Behat-Szenarien des Plugins, der Cron-Lauf, der Weg einer minderjährigen Person im Browser, Zweig 5.2.

## 6 Risikoakzeptanzen und Freigabe

Keine. Keine Freigabe: der Branch ist nicht gemergt.

## Nachtrag 2026-12-22: Sicherheitsdurchsicht

Durchgesehen wurde der Code-Diff (Erlaubnisliste, Engine, Kommandozeile, Preset, englische Texte), nicht die Tests und nicht die deutschen Texte; nichts wurde ausgeführt. Kein Sicherheitsbefund. Kosmetisch: Der Warntext nennt fest 24 Stunden, auch wenn Rückgängig eine kürzere Frist zurücksetzt.

## Nachtrag 2026-12-24: Einführungstour (0.2.0, US-E01-005)

Quelle: Commit 326738f. Ein Review mit Befunden zur Einführungstour ist weder in Commits noch in einem QA-Bericht festgehalten; das ist keine Aussage, dass es keine Fehler gibt. PHPUnit, Behat und eine Prüfung im Browser sind nicht gelaufen. Der neue Test `tests/local/onboarding_tour_test.php` ist damit unbestätigt.
