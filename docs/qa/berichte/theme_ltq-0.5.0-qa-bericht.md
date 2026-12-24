# QA-Bericht theme_ltq 0.5.0

- Release: `theme_ltq` 0.5.0 (Version 2026122300, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement, kein Release · Datum: 2026-12-23
- Umfang: sichtbarer Lernpfad auf der Kursseite (US-E07-003). Dieser Kurzbericht hält nur den Review-Befund fest.
- Testumgebung: keine; in diesem Nachtrag wurde nichts ausgeführt.
- Verantwortlich: Entwicklung

## 1 Zusammenfassung

Freigabe: nein. Der Nachtest zum Review-Befund ist nicht gelaufen.

## 2 Ergebnisse je Testart

| Testart | Ergebnis |
|---|---|
| Unit, Integration, End-to-End, Performance, Sicherheit | in diesem Bericht nicht erfasst, nicht ausgeführt |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft.

## 4 Befunde

Quelle: Commit 6b700fb (Review-Befund). Die Schwere ist nachträglich aus der Änderung eingestuft, nicht aus dem Review überliefert.

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-TH0.5.0-001 | niedrig | Der Test zum Bearbeitungsmodus prüfte nur eine Lehrperson ohne Lernrolle und damit nicht, dass der Bearbeitungsmodus den Lernpfad ausblendet | Die Person wird zusätzlich als Lernende eingeschrieben; ohne Bearbeitungsmodus muss der Pfad erscheinen, mit ihm nicht | `learning_path_test`; nicht gelaufen | behoben, Nachtest offen |

## 5 Nicht getestet

Für diesen Kurzbericht wurde nichts ausgeführt, auch nicht der geänderte Test. Ergebnisse früherer Läufe zu 0.5.0 sind hier nicht erfasst.

## 6 Risikoakzeptanzen und Freigabe

Keine. Keine Freigabe.
- Release: `theme_ltq` 0.5.0 (Version 2026122400, noch unveröffentlicht) · Art: Inkrement, kein Release · Datum: 2026-12-24
- Umfang: Befunde aus dem Review der Ankündigungen im Kurs-Header (US-E09-005) auf dem Zweig `feature/kurs-ankuendigung`
- Testumgebung: lokal nur `php -l` mit PHP 8.4; kein Moodle vorhanden

## 1 Zusammenfassung

Freigabe: nein. Die Befunde sind repariert, die Tests dazu sind noch nicht gelaufen. Bis zu einem grünen CI-Lauf gelten die Befunde als nicht nachgetestet.

## 2 Befunde

| ID | Schwere | Beschreibung | Reparatur | Regressionstest (`tests/local/announcement_test.php`) |
|---|---|---|---|---|
| R-6 | niedrig | Die Schaltfläche erschien, obwohl das Schreiben nicht erlaubt war. | Zusätzlich Prüfung des Kerns `can_create_discussions` mit der aktiven Gruppe. | `test_button_needs_group` |
| R-7 | niedrig bis mittel | „Neuer als die geschlossene Kennung“ verbarg zeitgesteuerte Ankündigungen und solche anderer Gruppen dauerhaft; Personen mit `viewhiddentimedposts` sahen künftige und abgelaufene Beiträge als neu. | Gezeigt wird die zuletzt veröffentlichte Ankündigung innerhalb ihres Anzeigezeitraums; verborgen ist nur die geschlossene selbst. | `test_timed_announcement_after_closed_one`, `test_hidden_timed_announcements`, `test_older_announcement_of_new_group` |

Bekannte Grenze: Gespeichert wird weiterhin nur eine Kennung je Kurs. Wird die neueste Ankündigung gelöscht oder läuft sie ab, kann eine früher geschlossene ältere wieder erscheinen. Das JavaScript ist unverändert.

## 3 Nicht ausgeführt

- PHPUnit, auch der Nachweis, dass die neuen Tests ohne die Reparatur fehlschlagen
- Integrationstests, Behat, Performance-Tests, Sicherheitsprüfungen
- phpcs, PHPDoc und die übrigen CI-Schritte
- Manuelle Prüfung im Browser
