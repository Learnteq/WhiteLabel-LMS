# OP-5.MA-07, OP-5.DA-11, OP-5.K04, A-OE-01 bis A-OE-03, A-OE-09, A-OE-10: Annahmen zum Moodle-Kern geprüft

Stand: 2026-11-23 · Status: Desk-Prüfung am Quellcode abgeschlossen, Laufzeittests und Spikes in Phase 7 bzw. vor R2 und R3 offen · Bezug: [Gesamtarchitektur](../phase-5/01-gesamtarchitektur.md) Abschnitt 12, [KI-Erweiterungspunkte](../phase-5/03-ki-erweiterungspunkte.md) Abschnitte 7 und 14, [Datenmodell und Schnittstellen](../phase-5/07-datenmodell-und-schnittstellen.md) Abschnitte 2 und 14, [App-Ökosystem](../vision/oekosystem.md) Abschnitt 10, ADR-0024, ADR-0026

## Methode und Quellenlage

- **Moodle-Kern:** github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main, Stand des Abrufs 2026-11-23. Geprüft wurde der Quellcode der genannten Dateien, nicht das Laufzeitverhalten. Ab 5.1 liegen die Webdateien unter `public/`; Pfadangaben gelten je Zweig mit bzw. ohne dieses Präfix.
- **Keycloak:** github.com/keycloak/keycloak, Standardzweig (Commit vom 2026-11-19), Verzeichnisse `server-spi`, `server-spi-private`, `services` und `crypto/default`. Produktdokumentation wurde nicht ausgewertet.
- **logstore_xapi:** github.com/xAPI-vle/moodle-logstore_xapi, Standardzweig (Commit vom 2026-10-29, `release` 5.4.0, `supported` 405 bis 503).
- **composer/installers:** github.com/composer/installers, Standardzweig, Datei `src/Composer/Installers/MoodleInstaller.php`.
- Rechtliche und datenschutzrechtliche Bewertungen sind nicht Gegenstand dieser Prüfung und bleiben bei den genannten Stellen (OP-1.04, OP-5.K04, US-E04-007).
- Ergebniswerte: **bestätigt** (Quellcode belegt die Annahme), **teilweise** (ein Teil belegt, ein Teil widerlegt oder offen), **widerlegt** (Quellcode widerspricht), **offen** (am Kern nicht prüfbar).

## Ergebnis in Kürze

| Annahme | Ergebnis | Beleg | Folge |
|---|---|---|---|
| A-OE-01 Übernahme der Moodle-Passwort-Hashes in Keycloak ohne Reset | teilweise: Hash-Format belegt, Übernahme nur mit eigener Erweiterung möglich (Annahme), Spike offen | Abschnitt 1.1 | Spike R2 bleibt; Rückfallweg Einladung bleibt |
| A-OE-02 Token-Fluss über `tool_mobile` für `ltq_apps` ohne Kernänderung | bestätigt mit Bedingung | Abschnitt 1.2 | Capability `moodle/webservice:createtoken` für Personen nötig; Sicherheitsprüfung im Spike |
| A-OE-03 Kern ohne ausgehende Webhooks | bestätigt | Abschnitt 1.3 | Webhooks in `local_ltqapps` bleiben nötig |
| A-OE-09 `communication_matrix` in 5.0 bis 5.3 produktionsreif | widerlegt | Abschnitt 1.4 | Rückfallweg für A07 vor R3 entscheiden |
| A-OE-10 Push nur über Plattformdienste, ohne Inhalt vereinbar | teilweise: Zustellweg belegt, Kern sendet ohne Einstellung Inhalte | Abschnitt 1.5 | Verschlüsselung der Benachrichtigungen einschalten oder eigener Ausgabekanal; Datenschutzprüfung bleibt |
| A-5.01 Composer-Installation nur über externes Installer-Paket | bestätigt | Abschnitt 2.1 | Installationspfade ab 5.1 auf `public/` abbilden |
| A-5.02 leere Blöcke außerhalb des Bearbeitungsmodus unsichtbar | bestätigt | Abschnitt 2.2 | keine |
| A-5.03 Bootstrap 5.1 und 5.2, Design-Tokens 5.2 und 5.3 | bestätigt, präzisiert | Abschnitt 2.3 | Bootstrap 5.3.3 in 5.0 bis 5.2 |
| A-5.04 `pluginfile`, `get_fontawesome_icon_map` ohne Hook-Ersatz | bestätigt (5.0 bis 5.3 und main) | Abschnitt 2.4 | keine |
| A-5.05 6.0 übernimmt Hooks aus main unverändert | offen | Abschnitt 2.5 | Prüfung mit Release 6.0 |
| A-5.06 Ausblenden in der Aktivitätsauswahl über `addinstance` | bestätigt (Code), Laufzeittest offen | Abschnitt 2.6 | Spike prüft nur noch das Laufzeitverhalten |
| A-5.D01 IMS-CC-Export nicht in der Backup-Oberfläche | widerlegt | Abschnitt 3.1 | Kern bietet IMS CC 1.1 im Kurs-Backup; Umfang auf neun Aktivitätstypen begrenzt |
| A-5.D02 `logstore_xapi` puffert in eigenen Tabellen, kein Registrierungsweg für Transformer | bestätigt | Abschnitt 3.2 | OP-5.DA-05 bleibt (Upstream-Vorschlag, Entwurf Nr. 8 in [Upstream-Vorschläge](op-5-upstream-vorschlaege.md); einen Fork schließt ADR-0010 aus) |
| A-5.D03 Kern-Router ohne Token-Authentifizierung in 5.0 bis 5.3 | teilweise widerlegt | Abschnitt 3.3 | 5.0 bis 5.2 nur Cookie; 5.3 mit persönlichen Zugriffstoken und OAuth2 |
| A-5.D04 Wiederherstellungscodes nach Muster der Kern-Faktoren | teilweise: Speicherung und Privacy belegt, Kern hasht nicht | Abschnitt 3.4 | Hash ist Aufgabe von `factor_ltqrecovery` |
| A-5.D05 Report-Builder-Web-Service liefert Abfragezeilen, kein Download-Hook | bestätigt | Abschnitt 3.5 | eigener Download-Einstieg bleibt |
| A-5.D06 Capability-Ereignisse ohne alten Wert | teilweise widerlegt | Abschnitt 3.6 | `capability_assigned` enthält den alten Wert; `role_capabilities_updated` ist veraltet |
| A-5.D07 anonyme AJAX-Funktionen, Ratenbegrenzung ohne externe Dienste | teilweise: AJAX belegt, Ratenbegrenzung muss selbst gebaut werden | Abschnitt 3.7 | Security-Review bleibt |
| A-5.D08 Lizenz je Plugin aus der SBOM | offen; Kern liefert kein Lizenzfeld je Plugin | Abschnitt 3.8 | Ermittlung über ScanCode (05, Abschnitt 6) |
| A-5.D09 Mengengerüst | offen; am Kern nicht prüfbar | Abschnitt 3.9 | Lasttest Phase 7 |
| OP-5.K04 Zeilen in `ai_action_register` nach Deinstallation | technisch bestätigt: Zeilen bleiben; rechtliche Bewertung offen | Abschnitt 4 | Spalte `provider` trägt den Komponentennamen des Pakets |

## 1 Annahmen des App-Ökosystems

### 1.1 A-OE-01: Passwort-Hashes

**Moodle.** `hash_internal_user_password()` erzeugt in 5.0 bis 5.2 Hashes mit `crypt()` im Format SHA-512-crypt (`$6$rounds=10000$<salt>$...`, mit `$fasthash` 5000 Runden); 5.3 verlagert die Logik in `\core\authentication\password::hash()` mit demselben Format. Vor dem Hashen hängt der Kern den neuesten Pepper aus `$CFG->passwordpeppers` an das Passwort an, sofern konfiguriert. Ältere bcrypt-Hashes (`$2y$`) erkennt der Kern als „legacy“, prüft sie mit `password_verify()` und schreibt sie bei der nächsten Anmeldung neu.
Beleg: github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad lib/moodlelib.php (`hash_internal_user_password`, `validate_internal_user_password`); Zweig MOODLE_503_STABLE, Pfad public/lib/classes/authentication/password.php (`hash`, `is_legacy_hash`, `get_peppers`).

**Keycloak.** Die mitgelieferten Hash-Provider sind `pbkdf2`, `pbkdf2-sha256`, `pbkdf2-sha512` und `argon2`; ein Provider für SHA-512-crypt oder bcrypt ist nicht enthalten. Das SPI `password-hashing` ist im Quellcode als intern gekennzeichnet (`isInternal()` liefert `true`).
Beleg: github.com/keycloak/keycloak, Standardzweig, Pfade services/src/main/resources/META-INF/services/org.keycloak.credential.hash.PasswordHashProviderFactory, crypto/default/src/main/resources/META-INF/services/org.keycloak.credential.hash.PasswordHashProviderFactory, server-spi-private/src/main/java/org/keycloak/credential/hash/PasswordHashSpi.java.

**Bewertung.** Der Klammerzusatz der Annahme ist bestätigt: Ohne Erweiterung kann Keycloak Moodle-Hashes nicht prüfen. Eine Übernahme ohne Reset setzt einen eigenen `PasswordHashProvider` für SHA-512-crypt (und für Altbestände bcrypt) voraus, der den Pepper der Instanz kennt [Annahme: technisch möglich; als internes SPI ohne zugesicherte Stabilität über Keycloak-Versionen]. Ein solcher Provider wäre eigener Code im Identitätsdienst und muss gepflegt werden. Ob das gegenüber dem Rückfallweg (Einladung zum Setzen eines Passworts) lohnt, entscheidet der Spike in R2.

### 1.2 A-OE-02: Token-Fluss über `tool_mobile`

**Befund.** `admin/tool/mobile/launch.php` nimmt den Kurznamen eines beliebigen aktivierten Dienstes aus `external_services` entgegen (Parameter `service`), führt bei Bedarf über `auth_oauth2` zur Anmeldung beim OIDC-Anbieter (`oauthsso`) und gibt das Token über das URL-Schema der App zurück (`<urlscheme>://token=...`). Das Token entsteht in `\core_external\util::generate_token_for_current_user()`. Für den offiziellen Dienst `moodle_mobile_app` reicht die Capability `moodle/webservice:createmobiletoken` (Archetyp `user`). Für jeden anderen Dienst verlangt der Kern `moodle/webservice:createtoken` im Systemkontext und erzeugt für Site-Admins kein Token; die Capability ist standardmäßig nur dem Archetyp `manager` erlaubt und trägt die Risiken `RISK_CONFIG`, `RISK_DATALOSS`, `RISK_SPAM`, `RISK_PERSONAL`, `RISK_XSS`. Dienste mit `restrictedusers` geben Token nur an eingetragene Personen aus. `launch.php` setzt außerdem voraus, dass `tool_mobile/typeoflogin` auf Browser bzw. eingebetteten Browser steht oder `auth_oauth2` aktiv ist. Die Token sind permanent mit Ablauf nach `$CFG->tokenduration`.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade admin/tool/mobile/launch.php bzw. public/admin/tool/mobile/launch.php, lib/external/classes/util.php bzw. public/lib/external/classes/util.php (`generate_token_for_current_user`), public/lib/db/access.php (Zweig MOODLE_503_STABLE).

**Bewertung.** Bestätigt mit Bedingung: Der Fluss funktioniert ohne Kernänderung, wenn alle App-Nutzenden `moodle/webservice:createtoken` im Systemkontext erhalten. Weil dieselbe Capability Token für jeden aktivierten Dienst ohne `restrictedusers` erlaubt, müssen `ltq_integration` und alle übrigen Dienste außer `ltq_apps` auf `restrictedusers` stehen [Folgerung aus dem Code]. Site-Admins erhalten über diesen Weg kein Token für `ltq_apps`. Die Rechtevergabe gehört in das Bedrohungsmodell des Spikes (RS-06).

### 1.3 A-OE-03: Ausgehende Webhooks

**Befund.** Kein Kern-Plugin und keine Kern-Bibliothek von Moodle enthält eine Webhook-Zustellung. Dateinamen mit „webhook“ gibt es in MOODLE_500_STABLE nicht; in MOODLE_503_STABLE und main nur in mitgelieferten Fremdbibliotheken (Google-API-Client unter public/lib/google2-service/, `SlackWebhookHandler` in public/lib/monolog/). Log-Speicher im Kern sind nur `logstore_standard` und `logstore_database`.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Dateiliste des Repositorys; Pfad public/admin/tool/log/store/ (Zweig MOODLE_503_STABLE).

**Bewertung.** Bestätigt. Die Webhooks in `local_ltqapps` (R2) sind nötig.

### 1.4 A-OE-09: Reifegrad von `communication_matrix`

**Befund.** `communication_matrix` hat in allen vier Zweigen `$plugin->maturity = MATURITY_ALPHA` (Versionen 2025041400, 2025100600, 2026042000, 2026100500). Das Kommunikations-Subsystem wird über die Einstellung `enablecommunicationsubsystem` (Standard 0) auf der Seite der experimentellen Einstellungen eingeschaltet. Für Nutzeranlage, Nutzerabfrage, Raumabfrage und Einladung nutzt der Provider die Admin-API von Synapse (`_synapse/admin/v2/users/:userid` und weitere Funktionen im Namensraum `features\synapse`); im Code begründet mit „We use the Synapse API here because it can invite users to a room without requiring them to accept the invite“.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad communication/provider/matrix/version.php bzw. public/communication/provider/matrix/version.php; Zweig MOODLE_503_STABLE, Pfade public/admin/settings/development.php, public/communication/provider/matrix/classes/local/spec/v1p1.php und public/communication/provider/matrix/classes/local/spec/features/synapse/create_user_v2.php.

**Bewertung.** Widerlegt: Die Schnittstelle ist in 5.0 bis 5.3 als Alpha gekennzeichnet und hinter einem experimentellen Schalter; sie setzt Synapse als Homeserver voraus. Damit greift der in A-OE-09 genannte Rückfallweg (A07 als eigenständiger Dienst ohne automatische Kursräume), sofern der Auftraggeber vor R3 nicht bewusst eine Alpha-Komponente zulässt.

### 1.5 A-OE-10: Daten in Push-Benachrichtigungen

**Befund.** `message_airnotifier` sendet je Gerät eine Anfrage an `$CFG->airnotifierurl` (Standard `https://messages.moodle.net`, Konstante `AIRNOTIFIER_PUBLICURL`) mit Plattform, Push-Kennung des Geräts (`pushid`) und dem Objekt `extra`. `extra` ist eine Kopie der Nachricht ohne `fullmessage`, `fullmessagehtml` und `userto`, aber mit u. a. `smallmessage` (Klartext der Nachricht), `subject`, `userfromid`, `userfromfullname`, `usertoid`, `sitefullname`, `siteshortname`, `wwwroot`, `contexturl` und einem Site-Hash. Ist `message_airnotifier/encryptnotifications` gesetzt (Standard aus), verschlüsselt der Kern `userfromfullname`, `userfromid`, `sitefullname`, `smallmessage`, `subject` und `contexturl` mit dem öffentlichen Schlüssel des Geräts (libsodium, `sodium_crypto_box_seal`) und entfernt u. a. `usertoid`, `siteshortname` und `customdata`; Geräte ohne Schlüssel erhalten dann standardmäßig keine Nachricht. Der Code-Kommentar nennt Firebase als Zustellweg für alle Gerätetypen. Gerätekennungen liegen in der Instanz (Tabelle `user_devices` über `\core\user`).
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad message/output/airnotifier/message_output_airnotifier.php bzw. public/message/output/airnotifier/message_output_airnotifier.php (`send_message`, `encrypt_payload`); Zweig MOODLE_503_STABLE, Pfade public/message/output/airnotifier/settings.php und public/message/output/airnotifier/classes/manager.php.

**Bewertung.** Teilweise: Der Zustellweg über einen Weiterleitungsdienst und die Push-Dienste der Plattformbetreiber ist belegt (für die Moodle-App über Firebase laut Code-Kommentar; für eine eigene App Annahme). Die Aussage „ohne Inhalt“ gilt im Kern nicht ab Werk: Ohne `encryptnotifications` gehen Nachrichtentext, Betreff und Absendername im Klartext an den Weiterleitungsdienst und weiter an den Push-Dienst. Für das Konzept heißt das: `encryptnotifications` einschalten und Geräte ohne Schlüssel nicht beliefern, oder einen eigenen Ausgabekanal bauen, der nur Kennungen sendet. Mit Verschlüsselung bleiben Metadaten unverschlüsselt (u. a. `wwwroot`, Site-Hash, Komponente und Ereignisname der Nachricht) [Annahme: aus der Liste der verschlüsselten bzw. entfernten Felder abgeleitet, Laufzeitprüfung offen]. Die rechtliche Bewertung (R-DS-03, US-E04-007) bleibt offen.

## 2 Annahmen der Gesamtarchitektur (A-5.01 bis A-5.06)

### 2.1 A-5.01: Composer

`composer.json` des Kerns hat in allen Zweigen den Typ `moodle-core`, ab 5.1 `extra.haspublicdir: true`, und definiert weder einen Installer noch Installationspfade für Plugins; UPGRADING.md in 5.1 bis 5.3 enthält keinen Eintrag zu Composer-Installationen von Plugins. Das externe Paket composer/installers kennt Moodle-Plugintypen (`MoodleInstaller`), aber Pfade ohne `public/` und ohne die Typen `aiprovider` und `aiplacement`.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfade composer.json und UPGRADING.md; github.com/composer/installers, Standardzweig, Pfad src/Composer/Installers/MoodleInstaller.php.
Ergebnis: bestätigt. Folge: Für 5.1 bis 5.3 müssen die Installationspfade im Projekt (z. B. über `installer-paths`) auf `public/` zeigen, und die KI-Plugintypen brauchen eigene Pfadregeln [Annahme: mit `installer-paths` lösbar; Prüfung beim CI-Aufbau].

### 2.2 A-5.02: Leere Blöcke

`block_base::get_content_for_output()` gibt außerhalb des Bearbeitungsmodus `null` zurück, wenn `is_empty()` wahr ist (Text und Fußzeile leer bzw. bei Listenblöcken `items` und Fußzeile leer, oder fehlende Capability `moodle/block:view`); `block_manager::create_block_contents()` überspringt solche Blöcke. Im Bearbeitungsmodus mit Bearbeitungsrecht erscheinen sie mit Steuerelementen.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfade blocks/moodleblock.class.php und lib/blocklib.php (ab 5.1 mit Präfix public/).
Ergebnis: bestätigt.

### 2.3 A-5.03: Bootstrap und Design-Tokens

Bootstrap ist in 5.0, 5.1 und 5.2 Version 5.3.3 (Eintrag `scss/bootstrap` in theme/boost/thirdpartylibs.xml bzw. public/theme/boost/thirdpartylibs.xml), in 5.3 Version 5.3.8 (Eintrag `bundles/bootstrap` in lib/thirdpartylibs.xml). In 5.2 importiert public/theme/boost/scss/design-system.scss nur `design-system/tokens/scss/_index.legacy`; die Tokens sind SCSS-Variablen `$mds-*`. In 5.3 kommen die CSS-Variablen `--mds-*` aus lib/bundles/design-system/scss/tokens/_index_css_vars.scss. 5.0 und 5.1 haben kein Design-System im Theme.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, genannte Pfade.
Ergebnis: bestätigt und präzisiert (5.3.3 statt „zwischen 5.3.3 und 5.3.8“). Die Angaben in 01 Abschnitt 9 und 02 Abschnitt 2 stimmen damit bereits überein.

### 2.4 A-5.04: `pluginfile` und `get_fontawesome_icon_map`

`file_pluginfile()` ruft `<komponente>_pluginfile` über lib.php auf; `icon_system_fontawesome` sammelt die Callbacks `get_fontawesome_icon_map`. Im Namensraum `core\hook` gibt es in 5.3 und main keinen Hook, der einen dieser Callbacks ersetzt oder als veraltet markiert.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfade lib/filelib.php und lib/classes/output/icon_system_fontawesome.php (ab 5.1 mit Präfix public/), public/lib/classes/hook/.
Ergebnis: bestätigt, auch für main.

### 2.5 A-5.05: Hooks in 6.0

Ein Zweig für 6.0 ist nicht verfügbar. Ergebnis: offen bis zum Release 6.0.

### 2.6 A-5.06: Aktivitätsauswahl

`content_item_service::get_content_items_for_user_in_course()` filtert die Einträge der Aktivitätsauswahl über `course_allowed_module()`. Diese Funktion prüft, ob das Modul global aktiviert ist, und dann `has_capability('mod/<modul>:addinstance', context_course)`. Eine Rollen-Überschreibung im Kurskontext entfernt das Modul damit aus der Auswahl. Ausnahmen: Module ohne `addinstance`-Capability sind immer erlaubt; Site-Admins umgehen Capability-Prüfungen.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade course/classes/local/service/content_item_service.php und course/lib.php (`course_allowed_module`, ab 5.1 mit Präfix public/).
Ergebnis: bestätigt am Code; Laufzeittest (Behat) offen.

## 3 Annahmen des Datenmodells (A-5.D01 bis A-5.D09)

### 3.1 A-5.D01: IMS-CC-Export

`backup_root_task::define_settings()` bietet bei Kurs-Backups im allgemeinen Modus für jeden Export-Konverter eine Checkbox an; `imscc11` liefert `imscc11_export_converter` mit dem Ziel `backup::FORMAT_IMSCC11` (Sprachstring „IMS Common Cartridge 1.1“). `backup_final_task` führt dann die Schritte `imscc11_backup_convert`, `imscc11_zip_contents` und `imscc11_store_backup_file` aus; die Umwandlung nutzt `cc_convert_moodle2`. Umgewandelt werden nur Aktivitätstypen mit eigener Klasse `cc_converter_<typ>` (basiclti, folder, forum, label, lti, page, quiz, resource, url); andere Aktivitäten werden ohne Meldung übergangen. Nutzerdaten, Filter und Blöcke sind bei diesem Export ausgeschaltet.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade backup/moodle2/backup_root_task.class.php, backup/moodle2/backup_final_task.class.php, backup/converter/imscc11/backuplib.php, backup/cc/cc_lib/cc_convert_moodle2.php (ab 5.1 mit Präfix public/), public/lang/en/backup.php.
Ergebnis: widerlegt. Folge: US-E20-002 kann den Kern-Export nutzen; die Grenzen (Aktivitätstypen, nur IMS CC 1.1) gehören in die Story-Hinweise. Qualität des Pakets ist im Spike zu prüfen.

### 3.2 A-5.D02: `logstore_xapi`

Fehlgeschlagene Statements liegen in `logstore_xapi_failed_log` (Warteschlange `logstore_xapi_log`, gesendete in `logstore_xapi_sent_log`); eine Einstellung `failedloglifetime` löscht alte Fehlerzeilen. Die Zuordnung von Ereignissen zu Transformern ist ein festes Array in `src/transformer/get_event_function_map.php`, gefiltert nur nach Existenz der Ereignisklasse; ein Callback- oder Hook-Aufruf für andere Plugins kommt im Plugin nicht vor.
Beleg: github.com/xAPI-vle/moodle-logstore_xapi, Standardzweig, Pfade db/install.xml, src/transformer/get_event_function_map.php, classes/task/cleanup_task.php.
Ergebnis: bestätigt. Folge: OP-5.DA-05 bleibt; zusätzlich muss `failedloglifetime` zur Pufferzusage aus US-E28-007 AK3 passen.

### 3.3 A-5.D03: Kern-Router

In 5.0, 5.1 und 5.2 unterstützt `moodle_api_authentication_middleware` nur die Anmeldung über das Sitzungs-Cookie (Kommentar „Currently only Cookie authentication is supported“). In 5.3 kommen persönliche Zugriffstoken (`Authorization: Bearer` mit Präfix aus `\core\api\token_manager`, Scopes, Capability `moodle/api:createtoken`, Verwaltung unter `/user/personalaccesstokens.php`) und eine OAuth2-Prüfung über `league/oauth2-server` (^9.4) mit Systemanmeldung für Clients hinzu; UPGRADING.md führt beides unter 5.3.1.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad lib/classes/router/middleware/moodle_api_authentication_middleware.php (ab 5.1 mit Präfix public/); Zweig MOODLE_503_STABLE, Pfade composer.json, UPGRADING.md, public/lib/classes/api/token_manager.php.
Ergebnis: teilweise widerlegt. Für 5.0 bis 5.2 stimmt die Annahme, für 5.3 nicht. Ob die Token-Arten des Routers `core_external` gleichwertig ersetzen (Dienstnutzer, Feldprofil, IP-Bindung), bleibt Gegenstand des Spikes in R2. Weil der MVP 5.0 unterstützt, bleibt die Entscheidung „Router im MVP nicht genutzt“ unberührt.

### 3.4 A-5.D04: Wiederherstellungscodes

`tool_mfa` speichert Faktoren je Person in `tool_mfa` (`userid`, `factor`, `secret`, `label`, …); Kern-Faktoren legen mehrere Zeilen je Person und Faktor an (z. B. `factor_webauthn` je Gerät). Der Privacy Provider von `tool_mfa` exportiert die Zeilen in `tool_mfa` und löscht die Zeilen in `tool_mfa`, `tool_mfa_secrets` und `tool_mfa_auth` je `userid`, unabhängig vom Faktor. Der `secret_manager` des Kerns speichert Geheimnisse in `tool_mfa_secrets` im Klartext; ein Kern-Faktor mit Hash-Speicherung existiert nicht.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade admin/tool/mfa/db/install.xml, admin/tool/mfa/classes/privacy/provider.php, admin/tool/mfa/classes/local/secret_manager.php (ab 5.1 mit Präfix public/).
Ergebnis: teilweise. Je Code eine Zeile und die Abdeckung durch den Privacy Provider sind belegt; „`secret` als Hash nach dem Muster der Kern-Faktoren“ ist widerlegt. Folge: `factor_ltqrecovery` hasht selbst (Feld `secret`, höchstens 1333 Zeichen).

### 3.5 A-5.D05: Report Builder

`core_reportbuilder_retrieve_report` erzeugt die Zeilen über `custom_report_data_exporter`, der `custom_report_table_view::query_db()` und `format_row()` aufruft, also dieselbe Abfrage wie die Tabellenansicht. Für den Download gibt es kein Ereignis (F-D09) und in public/reportbuilder/download.php keinen Hook.
Beleg: github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/reportbuilder/classes/external/reports/retrieve.php, public/reportbuilder/classes/external/custom_report_data_exporter.php, public/reportbuilder/download.php.
Ergebnis: bestätigt am Code; Laufzeitprüfung der Unterdrückung im Spike.

### 3.6 A-5.D06: Capability-Ereignisse

`assign_capability()` löst `capability_assigned` mit `other.capability`, `other.oldpermission` (vorheriger Wert oder `CAP_INHERIT`) und `other.permission` aus. `unassign_capability()` löst `capability_unassigned` nur mit `other.capability` aus. `role_capabilities_updated` ist in 5.0 bis 5.3 veraltet (`is_deprecated()` liefert `true`, Hinweis „Please use core\event\capability_assigned instead“) und wird in der Rollenverwaltung und in accesslib.php nicht ausgelöst.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfade lib/accesslib.php, lib/classes/event/capability_assigned.php, lib/classes/event/capability_unassigned.php, lib/classes/event/role_capabilities_updated.php (ab 5.1 mit Präfix public/); Zweig MOODLE_503_STABLE, Pfad public/admin/roles/.
Ergebnis: teilweise widerlegt. Der alte Wert liegt bei Zuweisungen im Ereignis; nur beim Entfernen fehlt er. Folge: Der Abzug für den alten Wert ist nur für `capability_unassigned` nötig; ein Beobachter auf `role_capabilities_updated` entfällt.

### 3.7 A-5.D07: Anonyme AJAX-Funktionen

lib/ajax/service-nologin.php setzt `NO_MOODLE_COOKIES` und bindet service.php ein; `external_api` verlangt eine Anmeldung nur, wenn `loginrequired` wahr ist. Eine allgemeine Ratenbegrenzung gibt es im Kern nicht (keine Klasse dafür unter lib/classes).
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade lib/ajax/service-nologin.php und lib/external/classes/external_api.php (ab 5.1 mit Präfix public/).
Ergebnis: teilweise. Die anonyme Nutzung ist belegt; die Ratenbegrenzung je IP muss `local_ltqa11y` selbst bauen (z. B. über MUC oder eine Tabelle) [Annahme: ohne externe Dienste machbar; korrekte IP hinter dem Ingress hängt an der Proxy-Konfiguration der Instanz].

### 3.8 A-5.D08: Lizenz je Plugin

Der Kern kennt kein Lizenzfeld in version.php; Lizenzen stehen als `@license` in den Dateiköpfen und für Fremdbibliotheken in thirdpartylibs.xml (`<license>`, `<licenseversion>`, nicht als SPDX-Ausdruck, z. B. „BSD/LGPL“).
Beleg: github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/mod/forum/version.php und public/lib/thirdpartylibs.xml.
Ergebnis: offen. Die SBOM muss die Lizenz über einen Scanner ermitteln (05, Abschnitt 6); ein maschinenlesbares Feld aus Moodle selbst gibt es nicht.

### 3.9 A-5.D09: Mengengerüst

Am Kern nicht prüfbar. Ergebnis: offen bis zu den Lasttest-Daten in Phase 7.

## 4 OP-5.K04: KI-Zeilen nach Deinstallation

**Befund.** `plugininfo\aiprovider::uninstall_cleanup()` löscht nur die Zeilen des Providers in `ai_providers`. `plugininfo\aiplacement` hat keine eigene Bereinigung. Die Deinstallation löscht keine Zeilen in `ai_action_register` oder in den Action-Tabellen (`ai_action_generate_text`, `ai_action_generate_image`, `ai_action_summarise_text`, `ai_action_explain_text`); unter ai/classes/task gibt es in 5.0 keine und in 5.3 nur die Aufgabe `backfill_action_courseid`. Der Privacy Provider von `core_ai` löscht in den Action-Tabellen keine Zeilen, sondern leert `prompt`, `responseid`, `fingerprint`, `generatedcontent` (Text) bzw. `prompt`, `sourceurl`, `revisedprompt` (Bild); die Zeilen in `ai_action_register` bleiben. Die Auswahl erfolgt nach Person bzw. Kontext, nicht nach Provider. `ai_action_register.provider` enthält den Komponentennamen des Providers (`\core\component::get_component_from_classname()`), für das KI-Paket also `aiprovider_ltqaigateway`; ein Placement wird in der Zeile nicht gespeichert.
Beleg: github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade lib/classes/plugininfo/aiprovider.php, lib/classes/plugininfo/aiplacement.php, ai/classes/privacy/provider.php, ai/classes/manager.php, ai/classes/provider.php, lib/db/install.xml (ab 5.1 mit Präfix public/).

**Bewertung.** Technisch bestätigt: Die Zeilen bleiben bei Deinstallation von Provider und Placement bestehen. Präzisierung zu 03 Abschnitt 7: Die verbleibenden Metadatenzeilen tragen das Paketpräfix im Wert der Spalte `provider`. Schritt D (Inhalte leeren) kann nicht allein über die Privacy-API des Kerns laufen, weil diese nach Person oder Kontext auswählt; das Paket braucht eine eigene Bereinigung, die nach `provider = 'aiprovider_ltqaigateway'` auswählt und dieselben Felder leert. Rechtlich offen bleibt, ob Metadatenzeilen mit Nutzer-ID, Zeitpunkt, Modell und Tokenzahlen nach der Deinstallation bleiben dürfen (DSB-Beratung).

## 5 Änderungen in den Dokumenten

| Dokument | Stelle | Grund |
|---|---|---|
| [Gesamtarchitektur](../phase-5/01-gesamtarchitektur.md) | Abschnitt 6.4 (Zeile `pluginfile`), Abschnitt 12, OP-5.MA-07 | A-5.04 bestätigt; Ergebnisse A-5.01 bis A-5.06 |
| [KI-Erweiterungspunkte](../phase-5/03-ki-erweiterungspunkte.md) | Abschnitt 7 (Ablauf und Text), OP-5.K04 | Spalte `provider` mit Paketpräfix, Privacy-API wählt nicht nach Provider; technischer Teil von OP-5.K04 geprüft |
| [Datenmodell und Schnittstellen](../phase-5/07-datenmodell-und-schnittstellen.md) | F-D20, Abschnitte 4.6 und 7.3, Abschnitt 13, OP-5.DA-11 | `role_capabilities_updated` veraltet; Ergebnisse A-5.D01 bis A-5.D09 |
| [App-Ökosystem](../vision/oekosystem.md) | A01 Daten und Datenschutz, A07 Kopplung, 5.2, 5.3, 5.4, Tabelle 5.8, Abschnitt 10 und 11, Fortschreibung | Ergebnisse A-OE-01 bis A-OE-03, A-OE-09, A-OE-10 |
| [Theme und Builder](../phase-5/02-theme-und-builder.md) | keine | Angaben zu Bootstrap und MDS stimmen mit A-5.03 überein |

## 6 Offene Fragen

1. A-OE-01: Lohnt ein eigener Keycloak-Hash-Provider für SHA-512-crypt mit Pepper gegenüber der Einladung zum Setzen eines Passworts? Spike R2.
2. A-OE-02: Ist `moodle/webservice:createtoken` für alle App-Nutzenden mit dem Sicherheitskonzept vereinbar (RS-06, ASVS L2)? Alternative ohne diese Capability gibt es im Kern nur über den offiziellen Dienst `moodle_mobile_app`.
3. A-OE-09: Lässt der Auftraggeber für A07 eine Alpha-Komponente mit Bindung an Synapse zu, oder gilt der Rückfallweg? Entscheidung vor R3.
4. A-OE-10: Reichen verschlüsselte Benachrichtigungen mit unverschlüsselten Metadaten für R-DS-03? Datenschutzprüfung mit US-E04-007.
5. A-5.D03: Ersetzen persönliche Zugriffstoken und OAuth2 des Routers ab 5.3 `core_external` für Drittsysteme gleichwertig? Spike R2.
6. OP-5.K04: Dürfen die Metadatenzeilen in `ai_action_register` nach der Deinstallation bleiben? DSB-Beratung.
7. A-5.05, A-5.D08, A-5.D09: am Kern nicht prüfbar, Termine wie in den Fachdokumenten.
