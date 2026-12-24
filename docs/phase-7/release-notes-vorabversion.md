# Release-Notizen Vorabversion (Entwurf)

Stand: 24.12.2026. Noch keine Version getaggt und nicht freigegeben, siehe [QA-Bericht](../qa/berichte/vorabversion-phase-7-qa-bericht.md).

## Voraussetzungen

Moodle 5.1, 5.2 oder 5.3, unveränderter Kern. Getestet mit PostgreSQL 17 und MariaDB 11.4.

## Installation und Aktualisierung

1. Datenbank, Programmordner und `moodledata` sichern.
2. Wartungsmodus einschalten: `php admin/cli/maintenance.php --enable`
3. Plugins nach `public/` kopieren, dann `php admin/cli/upgrade.php --non-interactive` und `php admin/cli/purge_caches.php`.
4. Wartungsmodus ausschalten: `php admin/cli/maintenance.php --disable`

## Zurück auf den früheren Stand

Moodle kann Plugins nicht auf eine ältere Version zurücksetzen. Zurück geht es nur über die Sicherung aus Schritt 1: Datenbank, Programmordner und `moodledata` wiederherstellen.

## Bekannte Einschränkungen

Offene Abweichungen stehen in der [Entscheidungsvorlage](entscheidungen-vorabversion.md), alle offenen Punkte im [Register](../offene-punkte/README.md). Änderungen je Komponente stehen in deren `CHANGES.md`.

## Komponenten (28)

| Komponente | Version | Ziel in Moodle |
|---|---|---|
| `block_ltqgrading` | 0.1.0 | `public/blocks/ltqgrading` |
| `block_ltqnext` | 0.1.0 | `public/blocks/ltqnext` |
| `factor_ltqrecovery` | 0.1.0 | `public/admin/tool/mfa/factor/ltqrecovery` |
| `local_ltqa11y` | 0.1.0 | `public/local/ltqa11y` |
| `local_ltqassessment` | 0.1.0 | `public/local/ltqassessment` |
| `local_ltqaudit` | 0.4.0 | `public/local/ltqaudit` |
| `local_ltqbuilder` | 0.2.1 | `public/local/ltqbuilder` |
| `local_ltqcalendar` | 0.1.0 | `public/local/ltqcalendar` |
| `local_ltqcompliance` | 0.1.1 | `public/local/ltqcompliance` |
| `local_ltqconsole` | 0.4.0 | `public/local/ltqconsole` |
| `local_ltqcontent` | 0.1.0 | `public/local/ltqcontent` |
| `local_ltqenrol` | 0.1.0 | `public/local/ltqenrol` |
| `local_ltqexam` | 0.1.0 | `public/local/ltqexam` |
| `local_ltqfeedback` | 0.1.0 | `public/local/ltqfeedback` |
| `local_ltqpaths` | 0.1.0 | `public/local/ltqpaths` |
| `local_ltqplatform` | 0.1.0 | `public/local/ltqplatform` |
| `local_ltqreports` | 0.1.0 | `public/local/ltqreports` |
| `local_ltqsso` | 0.1.0 | `public/local/ltqsso` |
| `local_ltqteamview` | 0.1.1 | `public/local/ltqteamview` |
| `local_ltqtemplates` | 0.1.0 | `public/local/ltqtemplates` |
| `local_ltqterms` | 0.1.0 | `public/local/ltqterms` |
| `report_ltqprogress` | 0.1.0 | `public/report/ltqprogress` |
| `theme_ltq` | 0.6.0 | `public/theme/ltq` |
| `tiny_ltqa11yhint` | 0.1.1 | `public/lib/editor/tiny/plugins/ltqa11yhint` |
| `tool_ltqapidocs` | 0.1.0 | `public/admin/tool/ltqapidocs` |
| `tool_ltqexport` | 0.1.0 | `public/admin/tool/ltqexport` |
| `tool_ltqmetrics` | 0.2.0 | `public/admin/tool/ltqmetrics` |
| `tool_ltqpresets` | 0.2.0 | `public/admin/tool/ltqpresets` |
