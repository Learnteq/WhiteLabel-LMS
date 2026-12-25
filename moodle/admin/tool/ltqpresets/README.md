# tool_ltqpresets: Konfigurations-Presets

Presets bündeln Kern-Einstellungen, Plugin-Schalter, Feature-Flags der Steuerkonsole und Einstellungen von `theme_ltq` in einer JSON-Datei. Vor dem Anwenden zeigt ein Trockenlauf jede Änderung, jeder Lauf wird protokolliert, und der letzte Lauf lässt sich rückgängig machen (ADR-0013, US-E14-007, US-E14-008).

Stand: Version 0.1.0 (Inkrement 5) nach Review und Nachtest, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- Ordner nach `public/admin/tool/ltqpresets` kopieren und `php admin/cli/upgrade.php --non-interactive` ausführen.
- Keine harte Abhängigkeit. Mit `local_ltqconsole` werden Feature-Flags geschaltet; ohne sie werden Flag-Einträge mit der Meldung „Die Steuerkonsole (local_ltqconsole) ist nicht installiert“ übersprungen. Ohne `theme_ltq` werden Theme-Einträge übersprungen.

## Verwaltungsseite

Website-Administration, Konfigurations-Presets (`/admin/tool/ltqpresets/index.php`). Presets ändern die Konfiguration der ganzen Website: Die Seite gibt es nur für Personen mit `moodle/site:config`, und sie verlangt zusätzlich die Capability `tool/ltqpresets:manage` (Risiken `RISK_CONFIG` und `RISK_XSS`, kein Archetyp, bei der Installation von `moodle/site:config` geklont; Website-Admins haben sie immer). Engine und Import prüfen beide Capabilities selbst, Manager ohne `moodle/site:config` können also auch über andere Wege nichts anwenden.

- Liste der mitgelieferten und importierten Presets mit Vorschau, Download und Löschen (nur importierte).
- Vorschau als Trockenlauf: Eintrag, Bereich, aktueller Wert, neuer Wert, Ergebnis (Änderung, unverändert, übersprungen mit Grund, abgelehnt) und Begründung aus dem Preset.
- Anwenden nach Bestätigung, danach Protokollseite des Laufs. Die Bestätigung ist an die Prüfsumme des Presets und die Zahl der Änderungen gebunden; hat sich eines davon seit der Vorschau geändert, führt die Seite zurück zur Vorschau. Einträge, deren Folgen Rückgängig nicht zurücknimmt (kürzere Log-Aufbewahrung, früheres Löschen unbestätigter Konten, Ausschalten einer Authentifizierungsmethode), stehen als Warnung in Vorschau und Bestätigung; die Bestätigung verspricht dann kein vollständiges Rückgängig.
- Rückgängig des letzten Laufs mit Vorschau der wiederhergestellten Werte. Das Protokoll zeigt Bezeichnung und Klartext der Werte, darunter den gespeicherten Wert, und bietet die Preset-Datei des Laufs 90 Tage lang zum Download an.
- Alle Texte aus Preset-Dateien (Name, Beschreibung, Begründungen) werden als Text ausgegeben; Presets mit HTML in diesen Texten werden abgewiesen.
- Import als Datei (Dateiauswahl) oder als eingefügter Text, Export der aktuellen Konfiguration, Vergleich zweier Presets, Protokoll.
- Barrierefreiheit: Tabellen mit Beschriftung, Spalten- und Zeilenköpfen in fokussierbaren Scrollbereichen, Statusmeldungen über die Kern-Benachrichtigungen (`role="alert"`), Fokus nach Import, Anwenden, Rückgängig und Vergleich auf der Ergebnisüberschrift (AMD-Modul `tool_ltqpresets/focus`). Alle Seiten funktionieren ohne JavaScript.

Die Steuerkonsole bietet in 0.1.0 noch keinen Erweiterungspunkt für Kacheln oder Links; ihre Admin-Kategorie wird nach den Admin-Werkzeugen geladen. Die Seite steht deshalb direkt unter Website-Administration.

## Format `ltq-preset` 1.0.0

```json
{
  "schemaVersion": "1.0.0",
  "preset": {"id": "sovereign", "name": "Sovereign", "description": "...", "version": "1.0.0",
    "minEngineVersion": "0.1.0", "i18n": {"de": {"name": "Souverän", "description": "..."}}},
  "source": {"moodleRelease": "5.3.1", "engineRelease": "0.1.0", "exportedAt": "2026-12-03T10:00:00Z"},
  "dependencies": [{"component": "local_ltqconsole", "optional": true}],
  "settings": [{"component": "core", "name": "enablegravatar", "value": "0", "reason": {"en": "...", "de": "..."}}],
  "plugins": [{"component": "media_youtube", "enabled": false}],
  "features": [{"key": "local_ltqbuilder", "state": "on"},
               {"key": "local_x:y", "state": "off", "level": "category", "idnumber": "school-a"}],
  "theme": [{"name": "brandcolour", "value": "#0f6cbf"}]
}
```

- Werte sind die gespeicherte Form einer Einstellung (Listen kommagetrennt). Geprüft wird über die Admin-Settings-API der jeweiligen Einstellung (Auswahl, Ja/Nein, Text-Validierung), geschrieben mit `write_setting()`, danach Update-Callback und Kontrolle des gespeicherten Werts. Kern-Einstellungen landen dabei im Konfigurationsprotokoll.
- Gelesen werden alle Dateien der Hauptversion 1; unbekannte Angaben werden ignoriert und gemeldet, andere Hauptversionen abgewiesen.
- Erlaubnisliste in `classes/local/allowlist.php`. Einträge außerhalb der Liste werden gemeldet und übersprungen; Einstellungen, die es in der laufenden Moodle-Version nicht gibt oder die in `config.php` erzwungen sind, ebenfalls (US-E14-007 AK3).
- Schutz-Einstellungen nehmen nur den schützenden Wert an (z. B. `forcelogin` nur 1, `opentowebcrawlers`, `autologinguests`, `guestloginbutton` und `messagingallusers` nur 0). `hiddenuserfields` darf nur wachsen: Ein Preset, das verborgene Felder wieder sichtbar machen würde, ist ein Konflikt. `sessiontimeout`, `maxbytes` und `showuseridentity` stehen nicht auf der Liste. Der Export lässt Werte aus, die ein Preset nicht setzen dürfte, und meldet sie.
- Listenwerte, die eine Moodle-Version nicht anbietet (z. B. `moodlenetprofile` in `hiddenuserfields` ab 5.2), werden mit Hinweis ausgelassen (Feature Detection statt Versionsvergleich).
- Abgelehnt werden Dateien mit Geheimnissen (Passwortfelder, Namensmuster wie `pass`, `secret`, `token`, `key`, Kernliste `adminpresets/sensiblesettings`, Werte mit Schlüssel- oder Token-Muster) und mit sicherheitskritischen Einstellungen (`preventexecpath`, Programmpfade, `curlsecurityblockedhosts`, `allowframembedding`, `filter_mathjaxloader/httpsurl`, `theme_ltq/customscss` und weitere in `classes/local/secrets.php`).
- KI-Funktionen werden nie eingeschaltet: Plugins der Typen `aiplacement` und `aiprovider` sowie `tiny_aiplacement` sind nur ausschaltbar. Andere Pakete melden eigene Komponenten oder Schlüssel über den Hook `\tool_ltqpresets\hook\offonly_registration` (`$hook->add_offonly('local_example')`). Schlägt eine Registrierung fehl, schaltet die Engine nichts ein.
- Die R1.5-Presets für Offline-Download (US-E04-005), H5P im Inhaltsspeicher (US-E05-010) und Badges (US-E08-001) brauchen nur Einstellungen und Plugin-Schalter; sie kommen ohne Formatänderung hinzu, sobald ihre Einstellungen auf der Erlaubnisliste stehen.

## Ablauf eines Laufs

1. Validierung (Schema, Regeln). Fehler: Exit-Code 1, nichts geschrieben.
2. Plan: Abhängigkeiten, Plugin-Schalter, Einstellungen, Theme, Flags. Abgelehnte Werte oder fehlende Pflicht-Abhängigkeiten: Exit-Code 2, nichts geschrieben.
3. Anwenden in einer Datenbank-Transaktion, Plugins zuerst (sie ändern Auswahlen anderer Einstellungen, z. B. die Selbstregistrierung). Bei einem Fehler wird alles zurückgenommen, auch die Werte im Speicher; der Lauf wird als fehlgeschlagen protokolliert (Exit-Code 3, Ereignis `preset_failed`).
4. Protokoll in `tool_ltqpresets_run` und `tool_ltqpresets_change` (Zeit, Person oder Kommandozeile mit Host und Prozess, Preset-ID, Version, Prüfsumme, alte und neue Werte; geschützte Werte als sprachneutrale Markierung `[protected]`, angezeigt als „[geschützt]“ bzw. „[protected]“). Die Preset-Datei eines Laufs liegt im Dateibereich `tool_ltqpresets/run` (`itemid` = Lauf). Ändert der Kern als Folge eines Plugin-Schalters eine Einstellung (Ausschalten der Authentifizierungsmethode der Selbstregistrierung setzt `registerauth` zurück), wird diese Änderung mitprotokolliert und beim Rückgängig wiederhergestellt. Ein zweiter Lauf meldet 0 Änderungen.
5. Caches: Konfiguration über `set_config()`, Flags über den Flag-Dienst, Theme über `theme_reset_all_caches()`, Plugins über den Plugin-Manager. Kein vollständiges Leeren aller Caches.

Anwenden und Rückgängig laufen unter einer Sperre (`\core\lock`); ein gleichzeitiger zweiter Lauf aus Oberfläche oder Kommandozeile wartet bis zu 10 Sekunden und endet sonst mit Exit-Code 2.

Rückgängig nimmt nur den letzten Lauf mit Änderungen zurück und nur, wenn alle Werte seitdem unverändert sind (sonst Exit-Code 2). Filter erhalten ihren genauen Zustand zurück (an, aus aber verfügbar, deaktiviert, Anwendung auf Zeichenketten). Funktionen, die Presets nur ausschalten dürfen (KI-Placements, registrierte Schlüssel), schaltet Rückgängig nicht wieder ein; Flags werden nur mit gültiger Freigabe (ADR-0007) und im gebuchten Paket wieder eingeschaltet. Solche Einträge erscheinen in der Vorschau als übersprungen mit Grund.

Grenzen der Rückabwicklung: Das Ausschalten einer Authentifizierungsmethode beendet die Sitzungen dieser Methode, eine kürzere Log-Aufbewahrung löscht beim nächsten Cron-Lauf ältere Logeinträge, und eine kürzere Frist für unbestätigte Konten löscht wartende Konten. Nichts davon lässt sich weder durch die Transaktion noch durch Rückgängig zurückholen; Vorschau und Bestätigung warnen davor.

## Kommandozeile

Alle Skripte in `admin/tool/ltqpresets/cli/`, Hilfe mit `--help`. Mit `--json` schreibt jedes Skript genau ein JSON-Objekt `ltq-cli-result` 1.0.0: `schemaVersion`, `command`, `status`, `exitCode`, `runUuid`, `changes`, `skipped`, `unchanged`, `messages`, bei Bedarf `issues`, `entries`, `presets`, `comparison`, `preset`.

| Skript | Zweck |
|---|---|
| `list.php` | mitgelieferte und importierte Presets |
| `show.php --preset=ID \| --file=PFAD [--signature=PFAD]` | Metadaten und Einträge; Geheimnisse maskiert, ungültige Dateien mit Exit-Code 1 |
| `validate.php --preset=ID \| --file=PFAD [--signature=PFAD]` | Schema, Erlaubnisliste, Sperrliste, Signatur |
| `diff.php --preset=ID \| --file=PFAD [--signature=PFAD] [--against=ID \| --against-file=PFAD]` | Trockenlauf gegen die Instanz oder Vergleich zweier Presets (Geheimnisse maskiert) |
| `apply.php --preset=ID \| --file=PFAD [--signature=PFAD] [--dry-run] [--yes]` | Anwenden; ohne `--yes` Rückfrage, mit `--json` ohne `--yes` Abbruch |
| `export.php [--output=PFAD] [--id] [--name] [--version] [--description]` | aktuelle Konfiguration als Preset |
| `undo.php [--dry-run] [--yes]` | letzten Lauf rückgängig machen; ohne rückgängig zu machenden Lauf 0 Änderungen mit Exit-Code 0 |

Exit-Codes (ADR-0013 Punkt 9 mit Änderung vom 2026-12-01): 0 erfolgreich, 1 ungültiges Preset (JSON, Schema, Geheimnis, gesperrte Einstellung, fehlende oder ungültige Signatur), 2 Konflikt (Pflicht-Abhängigkeit fehlt, Wert abgelehnt, Werte seit dem Lauf geändert, anderer Lauf aktiv), 3 Fehler beim Anwenden mit Rückabwicklung, 4 ungültiger Aufruf (unbekannte Option, Preset oder Datei fehlt, nicht bestätigt). „Nichts rückgängig zu machen“ ist kein Fehler (Exit-Code 0, `changes` 0), damit wiederholte Aufrufe idempotent bleiben.

Unerwartete Fehler (keine Moodle-Ausnahme) schreiben Klasse, Meldung und Ort ohne Werte in das Server-Log; die Klasse steht zusätzlich im Feld `errorClass` der Laufzusammenfassung.

### Signierte Presets (N7)

Paket-Presets der SaaS-Schicht werden mit Ed25519 signiert (abgetrennte Signatur, Base64, Datei `PFAD.sig` neben dem Preset oder `--signature=PFAD`). Der Betrieb trägt die öffentlichen Schlüssel und die Pflicht in `config.php` ein:

```php
$CFG->forced_plugin_settings['tool_ltqpresets'] = [
    'trustedkeys' => '<öffentlicher Schlüssel, Base64>[,<weiterer Schlüssel>]',
    'requiresignature' => 1,
];
```

Mit `requiresignature` nehmen `apply`, `diff`, `show` und `validate` Dateien nur mit gültiger Signatur eines vertrauenswürdigen Schlüssels an (sonst Exit-Code 1), und der Import auf der Verwaltungsseite verlangt die Signatur im Feld „Signatur“. Ohne Pflicht wird eine angegebene Signatur trotzdem geprüft. Mitgelieferte Presets sind Teil des Codes und brauchen keine Signatur. Signieren in der SaaS-Schicht, z. B. mit PHP: `base64_encode(sodium_crypto_sign_detached(file_get_contents($datei), $geheimerschluessel))`.

Beispiel für die SaaS-Schicht: `php admin/tool/ltqpresets/cli/apply.php --preset=package-professional --yes --json`.

## Mitgelieferte Presets

| ID | Inhalt |
|---|---|
| `sovereign` (1.1.0) | Souverän (US-E19-007, N17): kein Gravatar, keine Update-Abfragen, keine externen Backpacks, Video.js ohne YouTube, YouTube- und Vimeo-Player aus, MathJax-Filter aus (der Kern lädt MathJax aus einem CDN; der Betrieb setzt eine lokale Kopie in `config.php`), Premium-Plugins des Editors aus (`tiny_premium` lädt Skripte von cdn.tiny.cloud), Push über `message_airnotifier` aus, Prognosemodelle aus, KI-Placements des Kerns aus. Die Log-Aufbewahrung ändert das Preset nicht mehr (sie löscht Logs unumkehrbar und gehört zum Löschkonzept des Betriebs) |
| `youth-protection` (1.1.0) | Jugendschutz (US-E19-016): Nachrichten nur in gemeinsamen Kursen, Profile nur nach Anmeldung und nur für Kursmitglieder, von den Standard-Profilfeldern nur der Name sichtbar (alle Felder von `hiddenuserfields`, die die Version anbietet; eigene Profilfelder und Profilbild sind nicht erfasst), E-Mail verborgen, kein Gastzugang, keine Suchmaschinen, private Blogs, keine externen Backpacks, Prüfung des digitalen Einwilligungsalters, keine Selbstregistrierung; Begründung je Einstellung |
| `self-registration-consent` | Selbstregistrierung mit Einwilligungen (US-E01-004): `auth_email` an, Registrierung per E-Mail, Richtlinienwerkzeug `tool_policy`, kein reCAPTCHA, Passwortrichtlinie, E-Mail-Regeln, Löschen unbestätigter Konten nach 24 Stunden (US-E16-004 AK1, mit Warnung: Der Cron löscht auch bereits wartende ältere Konten; der Link wird erst durch die stündliche Löschaufgabe ungültig, ohne Cron gar nicht); legt keine Richtlinientexte an |
| `package-starter`, `package-professional`, `package-enterprise` (1.1.0) | Paket-Presets (04, Abschnitt 9; ADR-0020): nur Feature-Flags, keine Preise, Zuschnitt als Platzhalter bis zur Entscheidung des Paketkatalogs. Jedes Paket-Preset führt den ganzen Katalog: enthaltene Flags an, alle anderen aus, damit ein Downgrade nichts eingeschaltet zurücklässt. Hat der Betrieb das Paket über `packagefeatures` schon eingeschränkt, werden Flags außerhalb übersprungen; der Flag-Dienst wertet sie dann ohnehin als aus |

### Lokale MathJax-Quelle (US-E19-007 AK3, OP-7.P05)

„Souverän“ schaltet den MathJax-Filter aus, weil der Kern MathJax ab Werk von cdn.jsdelivr.net lädt. Wer Formeln braucht, legt eine eigene Kopie ab. Das Preset kann die Adresse nicht setzen, sie ist sicherheitskritisch und gehört in `config.php`:

1. MathJax in der Version herunterladen, die der Standardwert der Einstellung „MathJax-URL“ nennt (Website-Administration > Plugins > Filter > MathJax, `filter_mathjaxloader | httpsurl`), und auf einem eigenen Webserver über HTTPS bereitstellen.
2. In `config.php` vor dem Laden von `lib/setup.php` die eigene Adresse erzwingen, mit demselben Pfad hinter dem Hostnamen wie im Standardwert:

   ```php
   $CFG->forced_plugin_settings['filter_mathjaxloader']['httpsurl'] = 'https://lms.example.org/…';
   ```

3. Den Filter „MathJax“ unter „Filter verwalten“ wieder einschalten.
4. Prüfen: eine Seite mit Formel öffnen; in den Netzwerkanfragen des Browsers darf keine Anfrage an cdn.jsdelivr.net stehen.

Der Ablauf ist auf keiner Instanz geprüft.

### Altersgrenze bei der Selbstregistrierung (US-E16-012)

Es ist reine Konfiguration des Kerns. `youth-protection` schaltet die Selbstregistrierung aus und die Prüfung der digitalen Volljährigkeit ein; wird danach `self-registration-consent` angewendet, bleibt die Prüfung eingeschaltet. Die Grenzen stehen in `agedigitalconsentmap` des Kerns (Voreinstellung: 16 Jahre, also auch für Deutschland, Österreich 14 Jahre) und sind unter Website-Administration je Land änderbar. Gespeichert wird in der Sitzung nur, ob die Person minderjährig ist, kein Geburtsdatum. Den Hinweis für Minderjährige zeigt der Kern mit dem Support-Kontakt der Plattform. Eine Starter-Site Schule gibt es noch nicht; bis dahin wendet der Betrieb `youth-protection` an.

## Einführungstour (US-E01-005)

Die Tour „Onboarding: Dashboard“ (`tours/onboarding.json`) ist eine Tour des Kerns (`tool_usertours`) mit vier Schritten: Willkommen, Meine Kurse, Fristen, Hilfe. Texte kommen aus den Sprachdateien (de, en).

- Anlegen: Installation und Upgrade stellen eine Ad-hoc-Aufgabe ein, die Tour entsteht beim nächsten Cron-Lauf. Sie steht vor allen anderen Touren, weil je Seite nur eine Tour läuft. Danach gehört sie der Website: Anpassen oder Abschalten in der Verwaltung der Benutzertouren; beim Deinstallieren wird sie entfernt. Auf Test-Websites (PHPUnit, Behat) wird sie nicht angelegt.
- Anzeige: einmal je Person auf dem Dashboard, auch für bestehende Konten beim ersten Besuch nach der Einführung. „Tour überspringen“ und die Schaltfläche zum erneuten Starten in der Fußzeile kommen vom Kern, ebenso die Bedienung mit Tastatur und Screenreader.
- Schalter: Feature-Schlüssel `tool_ltqpresets:onboardingtour` (Instanz, Standard an). Er wirkt nur auf diese Tour, nicht auf Touren des Kerns oder eigene. Ohne `local_ltqconsole` wird die Tour immer angezeigt.

## Datenschutz

| Tabelle | Personenbezug | Bei Löschantrag |
|---|---|---|
| `tool_ltqpresets_run` | `userid` der auslösenden Person (0 für die Kommandozeile) | Bezug wird auf 0 gesetzt, der Lauf bleibt als Nachweis |
| `tool_ltqpresets_change` | keiner | bleibt |
| `tool_ltqpresets_preset` | `userid` der importierenden Person | Bezug wird auf 0 gesetzt |
| Dateibereich `run` | keiner (Preset-Datei, geprüft ohne Geheimnisse) | bleibt bis zum Ablauf |

Aufbewahrung (Aufgabe `\tool_ltqpresets\task\cleanup_runs`, täglich): Preset-Dateien der Läufe werden nach 90 Tagen gelöscht; nach 1095 Tagen (07, Abschnitt 7) wird die Person aus Läufen und Importen entfernt (`userid` 0), die Läufe bleiben als Nachweis. Die Frist lässt sich mit `$CFG->forced_plugin_settings['tool_ltqpresets']['userretentiondays']` ändern.

Ereignisse: `preset_applied` (mit `processid` und `schemaversion`), `preset_undone`, `preset_failed`, `preset_imported`, `preset_deleted`, `preset_exported` (Export der Konfiguration, Download eines Presets oder der Datei eines Laufs). Der Trockenlauf löst kein Ereignis aus, weil er nichts schreibt.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite tool_ltqpresets_testsuite`.
- Behat ohne JavaScript: `vendor/bin/behat --tags="@tool_ltqpresets&&~@javascript"`; `@javascript @accessibility` läuft in der CI (mit `theme_ltq` in Hell und Dunkel, sonst Boost in Hell).

## Bekannte Grenzen in 0.1.0

- Keine Web Services (weder Konsole noch Setup-Assistent brauchen sie bisher).
- Keine Rollen- und Capability-Einträge, keine Builder-Seiten und keine Design-Tokens im Format; Theme-Einstellungen ohne Logo-Datei und ohne eigenes SCSS (OP-7.P04, US-E14-007 AK1 teilweise).
- US-E19-007 AK3 (lokale MathJax-Quelle konfiguriert) ist nur über das Abschalten des Filters erfüllt; die lokale Quelle ist sicherheitskritisch (`filter_mathjaxloader/httpsurl`) und gehört in `config.php` des Betriebs (OP-7.P05), siehe „Lokale MathJax-Quelle“.
- US-E19-016 AK1 (Nachrichten nur an Lehrende und Gruppenmitglieder): `messagingallusers` = 0 begrenzt auf Kursteilnehmende; die feinere Begrenzung braucht Rollen- und Capability-Einträge im Format (OP-7.P04). AK6 (Rückgängig) wirkt nur, solange der Jugendschutz-Lauf der letzte Lauf ist und seine Werte unverändert sind.
- Das Preset „Souverän“ erzwingt noch keine MFA für Admins (N1), weil das ohne eingerichteten Faktor bestehende Admin-Konten aussperren kann.
