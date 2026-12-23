# local_ltqconsole: Steuerkonsole und Flag-Dienst

Basis-Plugin der Plugin-Suite. Es stellt den zentralen Flag-Dienst bereit, mit dem jede Funktion der Suite pro Instanz und, wo erlaubt, pro Kategorie und Kurs geschaltet wird, ohne dass Daten gelöscht werden (ADR-0013). Personenbezogene Auswertungen für Dritte bleiben aus, bis eine dokumentierte Freigabe vorliegt (ADR-0007).

Stand: Version 0.1.1 (2026122003, Inkrement 20 der Phase 7), Reifegrad Alpha.

## Zweck

- **Flag-Dienst** `\local_ltqconsole\api\features`: Auflösung Kurs, Kategorien von unten nach oben, Instanz, deklarierter Standardwert. Danach greifen Paketsperre, Freigabepflicht und Abhängigkeiten.
- **Deklaration über die Hooks API**: Plugins melden ihre Schlüssel über den Hook `\local_ltqconsole\hook\feature_registration` an. Deklarationen stehen nicht in der Datenbank. Ein deinstalliertes Plugin hinterlässt deshalb keine Deklaration.
- **Steuerkonsole** unter Website-Administration, Steuerkonsole, Funktionen schalten. Dieselbe Seite schaltet Kategorie- und Kursebene über den Parameter `contextid`. In Kursen und Kategorien erscheint der Eintrag „Funktionen schalten“ in der Verwaltung, wenn die Person das Recht dazu hat.
- **Freigaben** unter Website-Administration, Steuerkonsole, Freigaben.
- **Web Services** für AJAX und Integrationen.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- Den Ordner nach `public/local/ltqconsole` kopieren (Moodle 5.1 und neuer) und die Website-Administration aufrufen oder `php admin/cli/upgrade.php` ausführen.
- Keine Kern-Änderungen, keine Abhängigkeiten zu anderen Plugins.

Ohne deklarierte Schlüssel zeigt die Konsole „Es sind keine Funktionen deklariert.“ Die Fach-Plugins der Suite bringen ihre Schlüssel selbst mit.

## Nutzung für Plugin-Entwickler

### Schlüssel deklarieren

Schlüssel heißen `<komponente>` oder `<komponente>:<teilfunktion>`, zum Beispiel `local_ltqreports:aggregation`. Ein Plugin darf nur Schlüssel seiner eigenen Komponente deklarieren.

`db/hooks.php` des Fach-Plugins:

```php
$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqreports\local\hook_callbacks::class, 'declare_features'],
    ],
];
```

`classes/local/hook_callbacks.php` des Fach-Plugins:

```php
namespace local_ltqreports\local;

use local_ltqconsole\hook\feature_registration;

final class hook_callbacks {
    public static function declare_features(feature_registration $hook): void {
        $hook->add_feature(
            'local_ltqreports:aggregation',
            default: true,
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_COURSE],
            dependencies: ['local_ltqreports'],
            title: 'feature_aggregation',
            description: 'feature_aggregation_desc',
            datacounter: [self::class, 'count_aggregations'],
        );
        $hook->add_feature(
            'local_ltqreports:teamview',
            levels: [CONTEXT_SYSTEM, CONTEXT_COURSECAT],
            title: 'feature_teamview',
            requiresapproval: true,
        );
    }

    public static function count_aggregations(\context $context): int {
        global $DB;
        return $DB->count_records('local_ltqreports_aggregate');
    }
}
```

Parameter von `add_feature()`:

| Parameter | Bedeutung |
|---|---|
| `default` | Zustand, wenn keine Ebene einen Wert speichert |
| `levels` | Erlaubte Ebenen: `CONTEXT_SYSTEM` (Pflicht), `CONTEXT_COURSECAT`, `CONTEXT_COURSE` |
| `dependencies` | Schlüssel, die ebenfalls wirksam sein müssen |
| `title`, `description` | Sprachstring-Identifier in der deklarierenden Komponente; ohne String zeigt die Konsole den Schlüssel |
| `requiresapproval` | Personenbezogene Auswertung nach ADR-0007; Standardwert ist dann immer aus |
| `datacounter` | Rückruf `function(\context $context): int`, liefert die Zahl der gespeicherten Datensätze für den Bestätigungsdialog |

Ungültige Deklarationen werden mit einer Debug-Meldung übersprungen. Wirft ein Rückruf eine Ausnahme, bleiben die Deklarationen der anderen Plugins erhalten.

### Schlüssel prüfen

```php
use local_ltqconsole\api\features;

if (!features::enabled('local_ltqreports:aggregation', $context)) {
    // Keine Ausgabe, kein Navigationseintrag, Task endet ohne Wirkung.
    return;
}
```

Ohne Kontext gilt die Instanzebene. Unbekannte Schlüssel liefern `false` und eine Debug-Meldung. Web-Service-Funktionen eines Fach-Plugins werfen bei ausgeschalteter Funktion `new moodle_exception('featuredisabled', 'local_ltqconsole')`. Der Privacy Provider eines Fach-Plugins prüft den Flag-Dienst nicht, Export und Löschung funktionieren immer.

### Weitere Funktionen

| Methode | Zweck |
|---|---|
| `features::set_state($key, $context, true\|false\|null, $reason)` | Zustand speichern, `null` entfernt den Eintrag (erben). Rechte und `sesskey` prüft der Aufrufer. |
| `features::get_declarations()` | Alle Deklarationen, sortiert nach Schlüssel |
| `features::record_approval(...)`, `features::revoke_approval($id)` | Freigaben erfassen und widerrufen |
| `\local_ltqconsole\api\lifecycle::purge('<komponente>')` | Flags einer Komponente entfernen und ihre Freigaben als Nachweis behalten (gültige werden zum Zeitpunkt des Aufrufs widerrufen und mit Ereignis `approval_revoked` protokolliert, ab 0.1.1, OP-7.Z18), Aufruf aus `db/uninstall.php` des Fach-Plugins |
| `\local_ltqconsole\api\lifecycle::pseudonymise_revoked($now)` | Freigaben, deren Widerruf drei Jahre zurückliegt, pseudonymisieren (`usermodified` = 0, ab 0.1.1, P5); Aufruf durch die geplante Aufgabe `pseudonymise_approvals` |

### Zwischenspeicher

Die Ausnahmen je Schlüssel liegen im Anwendungscache `local_ltqconsole/flags`, die Ergebnisse je Anfrage im Request-Cache `local_ltqconsole/resolved`. Beim Schreiben wird nur der Eintrag des geschriebenen Schlüssels invalidiert.

### Paketsperre

Die erzwungene Einstellung `$CFG->forced_plugin_settings['local_ltqconsole']['packagefeatures']` ist eine JSON-Liste der erlaubten Schlüssel oder Komponenten, zum Beispiel `["local_ltqreports", "local_ltqbuilder:pages"]` (07, Abschnitt 8.2). Leer oder `[]` heißt: alle Schlüssel erlaubt. Ein Wert, der keine JSON-Liste von Zeichenketten ist, gilt als Konfigurationsfehler: Alle Schlüssel sind dann gesperrt, und es erscheint eine Debug-Meldung. Gesperrte Schlüssel sind aus und nicht schaltbar.

## Web Services

| Funktion | Typ | Recht |
|---|---|---|
| `local_ltqconsole_get_features` | lesen | `local/ltqconsole:view` |
| `local_ltqconsole_set_feature_state` | schreiben | `local/ltqconsole:manageflags` |
| `local_ltqconsole_record_approval` | schreiben | `local/ltqconsole:approve` im Systemkontext, zusätzlich im Zielkontext |
| `local_ltqconsole_revoke_approval` | schreiben | `local/ltqconsole:approve` im Kontext der Freigabe, bei gelöschtem Kontext im Systemkontext |

Kontexte: `contextid` 0 oder Systemkontext, Kategorie oder Kurs. Andere Kontextebenen führen zu `invalid_parameter_exception`. Fehlercodes: `unknownfeature`, `levelnotallowed`, `packagerestricted`, `approvalrequired`, `approvalnotrequired`, `approvalrevoked`.

## Ereignisse

| Ereignis | Daten in `other` |
|---|---|
| `\local_ltqconsole\event\feature_state_updated` | `feature`, `oldstate`, `newstate` (0, 1 oder `null` für erben), `level` |
| `\local_ltqconsole\event\approval_recorded` | `feature`, `legalbasis` |
| `\local_ltqconsole\event\approval_revoked` | `feature` |

Alle Ereignisse implementieren `\local_ltqconsole\event\documented` mit JSON Schema für `other` (ADR-0024).

## Rechte

| Capability | Kontext | Standardrolle |
|---|---|---|
| `local/ltqconsole:view` | System | Manager |
| `local/ltqconsole:manageflags` | System, Kategorie, Kurs | Manager |
| `local/ltqconsole:approve` | System | keine, wird ausdrücklich vergeben |

Jede schreibende Aktion prüft Capability und `sesskey`, Web Services zusätzlich den Kontext.

## Einrichtungsassistent

`setup.php` führt in sieben Schritten durch die Ersteinrichtung (US-E14-001) und verlangt `moodle/site:config`. Er speichert nichts Eigenes außer Organisationstyp und Bearbeitungsstand (Plugin-Einstellungen `orgtype`, `setupstep`, `setupcompleted`); alle übrigen Werte sind Kerneinstellungen, Feature-Flags oder die Starter-Site. Die Markierung `setuppending` setzt nur eine Installation, die Teil der Installation von Moodle selbst ist (`during_initial_install()`). Sie bewirkt, dass Administrator-Anmeldungen in den Assistenten führen, bis er einmal geöffnet wurde. Auf bestehenden Websites ist er nur über die Website-Administration erreichbar. Durch `config.php` erzwungene Einstellungen zeigt der Assistent gesperrt an.

## Datenschutz

| Tabelle | Personenbezug | Bei Löschantrag |
|---|---|---|
| `local_ltqconsole_flag` | `usermodified` | `usermodified` wird 0, der Flag bleibt |
| `local_ltqconsole_approval` | `usermodified`, `responsible` | `usermodified` wird 0; `responsible` ist eine Funktionsbezeichnung und bleibt als Nachweis |

Der Export enthält die eigenen Schaltvorgänge und erfassten Freigaben je Kontext. Das Formular für Freigaben weist darauf hin, keine Namen von Personen einzutragen. Beim Löschen eines Kurses oder einer Kategorie werden deren Flag-Einträge entfernt, Freigaben bleiben als Nachweis und lassen sich weiter widerrufen. Bei der Deinstallation eines Fach-Plugins gilt ab 0.1.1 dasselbe: `lifecycle::purge()` entfernt nur die Flags, die Freigaben bleiben mit Rechtsgrundlage, Dokumentverweis, Datum und Umfang erhalten, noch gültige erhalten als Widerrufsdatum den Zeitpunkt der Deinstallation; eine erneute Installation braucht eine neue Freigabe. Jeder solche Widerruf wird protokolliert: `usermodified` ist die Person, die deinstalliert (0 ohne Sitzung), und das Ereignis `approval_revoked` trägt `reason` = `uninstall` (QA-C0.1.1-001, ASVS V7, Art. 5 Abs. 2 DSGVO). Grundlage ist das Muster P5 (Aufbewahrungspflicht) in `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9.1: Freigaben sind Nachweise der Betriebsvereinbarung bzw. Rechtsgrundlage; ein Löschantrag pseudonymisiert `usermodified`, statt den Nachweis zu löschen. Die Freigabeseite zeigt Freigaben deinstallierter Plugins mit ihrem Schlüssel statt des Titels. Aufbewahrung nach `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9.3 (Zuordnung `local_ltqconsole`): Freigaben bis Widerruf plus drei Jahre, danach Pseudonym. Die geplante Aufgabe `pseudonymise_approvals` (täglich, 2 Uhr) setzt dann `usermodified` auf 0; der Nachweis selbst bleibt (QA-C0.1.1-002). Die Zuordnung in 05 ist als vorläufig gekennzeichnet; die Bestätigung von Frist und Rechtsgrundlage durch den Datenschutz steht aus (OP-7.N20-01). Jede Freigabe hält die sichtbaren Felder (`scope`, JSON-Liste von Feldkennungen, US-E19-015 AK2).

## Deinstallation

Der Kern entfernt Tabellen, Rechte, Einstellungen, Web-Service-Beschreibungen und Cache-Definitionen. `db/uninstall.php` entfernt zusätzlich Nutzerpräferenzen mit dem Präfix `local_ltqconsole_`. Der Kern blockiert die Deinstallation, solange ein Plugin der Suite davon abhängt.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqconsole_testsuite`. Die Tests nutzen die Deklarationen aus `tests/fixtures/feature_fixture.php` statt echter Fach-Plugins.
- Behat: `tests/behat/*.feature`, Tag `@local_ltqconsole`. Auf einer Behat-Website werden die Deklarationen des Test-Fixtures automatisch registriert.

## Lizenz

GNU GPL v3 oder später (GPL-3.0-or-later).

Copyright 2026 Learnteq UG (haftungsbeschränkt)
