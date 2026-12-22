# QA-Bericht tool_ltqpresets 0.1.1

- Release: `tool_ltqpresets` 0.1.1 (Version 2026122300), Preset `self-registration-consent` 1.1.0 · Art: Inkrement 33, kein Release · Datum: 2026-12-22
- Umfang: ein neuer Preset-Wert (`deleteunconfirmed` = 24), Eintrag in der Erlaubnisliste mit Warnung, zwei Sprachtexte, ein PHPUnit-Test (US-E16-004 AK1, US-E16-012), Doku.
- Testumgebung: keine Moodle-Installation und keine Datenbank; die CI bricht mit `startup_failure` ab.
- Verantwortlich: Entwicklung (Runde 1). Review und CI-Matrix stehen aus.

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

Noch keine aus einem Review.

## 5 Nicht getestet

Alle PHPUnit-Tests und Behat-Szenarien des Plugins, der Cron-Lauf, der Weg einer minderjährigen Person im Browser, Zweig 5.2.

## 6 Risikoakzeptanzen und Freigabe

Keine. Keine Freigabe: der Branch ist nicht gemergt.
