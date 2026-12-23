# QA-Bericht local_ltqaudit 0.4.0 (Entwurf, Runde 1)

Inkrement 34 der Phase 7: Datenschutznachweise (US-E25-004). Basis ist `local_ltqaudit` 0.2.0 (PR 34, nicht gemergt). Stand: nicht freigegeben.

## Gelaufene Prüfungen

| Prüfung | Ergebnis |
|---|---|
| `php -l` (PHP 8.4) über die neuen und geänderten PHP-Dateien | ohne Syntaxfehler |
| Beispiel-JSON des Templates `dataprotection.mustache` | gültiges JSON |
| Sprachschlüssel de und en | gleiche Schlüssel, neue Schlüssel sortiert |
| Verwendete Kern-Schnittstellen | an den Quellen von Moodle 5.1 und 5.3 gelesen, nicht ausgeführt |

## Nicht getestet

- PHPUnit (auch `tests/local/dataprotection_test.php`), Behat, CI: keine lokale Moodle-Umgebung.
- Integrations-, End-to-End-, Performance- und Sicherheitstests.
- Seite im Browser, Rechte der Prüferrolle auf der neuen Seite, Protokolleintrag der Ansicht, verweigerter Zugriff nach Ablauf.
- Barrierefreiheit, Darstellung in `theme_ltq`, Upgrade von 0.2.0, Verhalten ohne `tool_dataprivacy` oder `tool_policy`.
- Moodle 5.2 (Quellen nicht gelesen).

## Befunde

Noch keine Reviews.

## Offen

- AK2 nur teilweise erfüllt: kein Gültigkeitszeitraum je Richtlinienversion (OP-7.N34-02).
- OP-7.N34-01: CI, Reviews, fehlende Testarten.
