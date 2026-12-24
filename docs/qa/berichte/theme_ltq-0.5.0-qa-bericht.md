# QA-Bericht theme_ltq 0.5.0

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
