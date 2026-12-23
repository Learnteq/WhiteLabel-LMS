# QA-Bericht local_ltqconsole 0.2.0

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
