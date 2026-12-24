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

## Einstellungssuche (US-E14-002, ab 0.2.0)

Seite „Einstellungen suchen“ unter Website-Administration > Steuerkonsole (`search.php`), Recht `local/ltqconsole:view`.

- **Was gefunden wird:** einzelne Einstellungen und Seiten der Website-Administration (Kern und alle Plugins) sowie die Feature-Schlüssel der Steuerkonsole. Treffer zeigen Titel, Art, Pfad, Kurznamen und Beschreibung.
- **Alltagsbegriffe:** `settingsterms/de.json` und `settingsterms/en.json` ordnen Einstellungen Begriffe zu, die im Titel nicht vorkommen („Passwortregeln“ findet `passwordpolicy`). Schlüssel: `plugin|name` für eine Einstellung (`core` für die Hauptkonfiguration), `page|name` für eine Seite, `feature|schlüssel` für einen Feature-Schlüssel. Beide Dateien gelten immer zusammen, ein deutscher Begriff findet also auch auf einer englisch angezeigten Website. Die Listen pflegt Learnteq zentral; je Mandant erweiterbar sind sie nicht.
- **Rangfolge:** Alltagsbegriff vor Kurzname und Titel, dann Pfad und Beschreibung. Ein Treffer muss zu jedem Wort der Anfrage passen; nur wenn das auf keinen Eintrag zutrifft, zählen Einträge, die zu einem Teil passen. Wörter wie „ändern“ oder „einstellen“ zählen nicht mit. Höchstens zehn Treffer.
- **Ein Klick zur Einstellung (AK2):** Der Treffer führt auf die Einstellungsseite des Kerns mit dem Anker der Einstellung. Dort markiert das Plugin die Einstellung mit Rahmen und Fläche, öffnet auf Seiten mit Reitern den Reiter der Einstellung und setzt den Fokus auf ihr Feld, bei Einstellungen ohne einfaches Feld auf die Zeile (Modul `local_ltqconsole/focussetting`, geladen über den Hook `before_footer_html_generation` nur bei Aufruf aus einem Treffer). Ohne JavaScript bleibt die Markierung über `:target`, der Fokus wird dann nicht gesetzt. Am Kern wird nichts geändert.
- **„Modul aus“ (AK4):** Gehört ein Treffer zu einem Plugin, dessen Feature-Schlüssel für die Website ausgeschaltet ist, trägt er die Marke „Modul aus“ und einen Link zum Schalter. Maßgeblich ist der Schlüssel, der wie die Komponente heißt; hat eine Komponente keinen solchen, gilt sie als aus, wenn alle ihre Schlüssel aus sind; der Link führt dann zum ersten Schlüssel, der weder einen anderen Schlüssel noch eine Freigabe voraussetzt. Seiten, die ein ausgeschaltetes Modul versteckt, erscheinen genau so lange als Treffer, wie das Modul aus ist.
- **Rechte:** Der Kern baut den Administrationsbaum für die Person, die ihn ansieht. Der Index wird deshalb je Person und Sprache gebaut und enthält nur, was diese Person öffnen darf. Bei jeder Suche werden die Rechte der Treffer erneut geprüft, weil der Index bis zu einer Stunde im Cache liegt. Eine Managerin ohne `moodle/site:config` findet keine Einstellungen der Website.
- **Keine Werte:** Der Index enthält Namen, Titel und Beschreibungen, wie der Kern sie auf der Einstellungsseite zeigt, nie den gespeicherten Wert einer Einstellung. Einzelne Beschreibungen des Kerns nennen ein Verzeichnis des Servers; sie sieht nur, wer die Seite öffnen darf.
- **Geschwindigkeit (AK3):** Der erste Aufruf einer Person baut den Index aus dem vollständigen Administrationsbaum und dauert spürbar länger. Danach liest jede Suche den Index aus dem Cache `settingsindex` (Anwendungs-Cache, eine Stunde gültig, wird mit „Caches leeren“ und bei jedem Schalten eines Feature-Schlüssels verworfen). Neue Seiten oder geänderte Rechte erscheinen spätestens nach einer Stunde.
- **Ohne JavaScript** ist die Suche ein Formular; mit JavaScript folgen die Treffer dem Tippen (150 ms nach der letzten Taste, Web Service `local_ltqconsole_search_settings`).
- **Abweichungen vom Screen 08 der Phase 6:** eigene Seite statt Suchfeld im Kopf der Konsole; Trefferliste unter dem Feld statt Combobox als Overlay; kein Tastenkürzel `/` oder Strg+K; keine Marke „Geändert“; die Suche springt in die klassische Administration, weil die Konsole die Einstellungen noch nicht selbst abbildet.

## Einstellungen nach Aufgaben (US-E14-003, ab 0.3.0)

Seite „Einstellungen nach Aufgaben“ unter Website-Administration > Steuerkonsole (`areas.php`), Recht `local/ltqconsole:view`.

- **Aufbau:** sechs Aufgabenbereiche (Marke und Darstellung, Anmeldung und Konten, Schulungen und Lernen, Kommunikation, Datenschutz und Sicherheit, Sprache und Region) mit Gruppen. Welche Einstellung in welcher Gruppe und ab welcher Stufe erscheint, steht in `settingsareas/areas.json` (Schlüssel `plugin|name`, `core` für die Hauptkonfiguration; Stufen `basic`, `advanced`, `expert`). Titel, Beschreibung und Standardwert kommen aus der Einstellung des Kerns. Die Liste pflegt Learnteq zentral.
- **Stufen (AK1, AK2):** Basis zeigt je Gruppe höchstens zehn Einstellungen, jede mit Beschreibung und Standardwert. Erweitert und Experte zeigen mehr; der technische Name erscheint nur in der Stufe Experte. Die gewählte Stufe wird als Nutzerpräferenz `local_ltqconsole_settingstier` gespeichert und gilt bis zur nächsten Wahl.
- **Geändert (AK3):** Eine Einstellung, deren Wert vom Standard abweicht, trägt die Marke „Geändert“ und einen Balken. Liegt sie in einer ausgeblendeten Stufe, steht unter der Gruppe „n geänderte Einstellungen sind in dieser Detailstufe ausgeblendet“. Bereiche zeigen die Zahl aller ihrer geänderten Einstellungen, Gruppen die Zahl der geänderten unter den angezeigten. Bei der Standardsprache ist der Vergleichswert immer `en`, denn der Kern nennt dort die Sprache der betrachtenden Person. Verglichen wird mit dem Standard des Kerns (`get_defaultsetting()`); Einstellungen ohne Standard werden nie markiert.
- **Keine Werte:** Die Seite zeigt den Standardwert und die Marke, nie den gespeicherten Wert.
- **Ändern:** Die Seite liest nur. „Ändern“ führt mit einem Klick auf die Seite der klassischen Administration, die Einstellung ist dort markiert und fokussiert (wie bei der Einstellungssuche). Die klassische Administration bleibt unverändert und ist verlinkt (AK4).
- **Rechte:** Gezeigt wird nur, was im Administrationsbaum der Person liegt. Wer die Website nicht konfigurieren darf, sieht den Hinweis, dass der Bereich keine Einstellungen für ihn enthält.
- **Nicht jede Website hat jede Einstellung:** Einstellungen, die es auf einer Website nicht gibt (zum Beispiel die von `theme_ltq`, wenn das Theme fehlt), werden ausgelassen; eine Gruppe ohne Einstellungen erscheint nicht.
- **Abweichungen vom Screen 08 der Phase 6:** keine Eingabefelder und keine Speichern-Leiste in der Konsole; kein „Gruppe zurücksetzen“ und kein Filter „Nur geänderte zeigen“ (US-E14-013, R2); Gruppen nicht einklappbar; eigene Seite statt Reiter; Bereiche als Reiterleiste über dem Inhalt; die Zuordnung der Einstellungen des Prototyps zu Einstellungen des Kerns ist ein Vorschlag der Entwicklung; „Begriffe der Oberfläche“, „Führungskräfte dürfen ihr Team erinnern“ und die Auswahl der Faktoren der mehrstufigen Anmeldung haben keine einzelne Einstellung im Kern und fehlen; „Vom Betrieb festgelegt“ für in `config.php` erzwungene Werte wird nicht angezeigt.

## Web Services

| Funktion | Typ | Recht |
|---|---|---|
| `local_ltqconsole_get_features` | lesen | `local/ltqconsole:view` |
| `local_ltqconsole_search_settings` | lesen | `local/ltqconsole:view` im Systemkontext; Treffer nur für Seiten, die die Person öffnen darf |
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

Nutzerpräferenz `local_ltqconsole_settingstier` (gewählte Detailstufe der Einstellungen nach Aufgaben): im Provider deklariert und im Export enthalten; beim Löschen der Person entfernt sie der Kern, bei der Deinstallation `db/uninstall.php`.

Die Einstellungssuche speichert keine personenbezogenen Daten: Der Index im Cache `settingsindex` liegt je Person vor (Nutzerkennung im Schlüssel), enthält aber nur Namen, Titel und Beschreibungen von Einstellungen. Suchanfragen werden nicht gespeichert und nicht protokolliert.

## Deinstallation

Der Kern entfernt Tabellen, Rechte, Einstellungen, Web-Service-Beschreibungen und Cache-Definitionen. `db/uninstall.php` entfernt zusätzlich Nutzerpräferenzen mit dem Präfix `local_ltqconsole_`. Der Kern blockiert die Deinstallation, solange ein Plugin der Suite davon abhängt.

## Tests

Einstellungen nach Aufgaben: PHPUnit `tests/local/settings_areas_test.php`, Behat `settings_areas.feature` und `settings_areas_accessibility.feature`.

Einstellungssuche: PHPUnit `tests/local/settings_search_test.php` (unter anderem die 30 Referenzaufgaben aus `tests/fixtures/reference_tasks.json` gegen den echten Administrationsbaum, Rechte, „Modul aus“), Behat `settings_search.feature` und `settings_search_accessibility.feature`.

- PHPUnit: `vendor/bin/phpunit --testsuite local_ltqconsole_testsuite`. Die Tests nutzen die Deklarationen aus `tests/fixtures/feature_fixture.php` statt echter Fach-Plugins.
- Behat: `tests/behat/*.feature`, Tag `@local_ltqconsole`. Auf einer Behat-Website werden die Deklarationen des Test-Fixtures automatisch registriert.

## Lizenz

GNU GPL v3 oder später (GPL-3.0-or-later).

Copyright 2026 Learnteq UG (haftungsbeschränkt)
