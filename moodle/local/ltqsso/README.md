# local_ltqsso: Single-Sign-on-Assistent

Plugin der Suite für die Anbindung eines Identitätsanbieters per OpenID Connect (Kern) oder SAML 2.0 (Drittplugin `auth_saml2`) nach US-E16-001, US-E16-002, US-E16-006, US-E16-014 und US-E01-002. Der Assistent konfiguriert ausschließlich vorhandene Bausteine: die OAuth-2-Dienste des Kerns (`\core\oauth2\api`) mit `auth_oauth2`, die Einstellungen von `auth_saml2` und drei Einstellungen der Anmeldeseite des Kerns. Er implementiert keine eigene Authentifizierung, keine eigene Mehr-Faktor-Authentifizierung und keine eigenen Tabellen.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqsso`.
- **Weiche Abhängigkeit:** `auth_saml2` (Drittplugin, nicht Teil des Kerns). Ohne das Plugin zeigt der Assistent bei SAML-Vorlagen die Installationsschritte und bietet OpenID Connect an; es entsteht kein Fehler.
- Ordner nach `public/local/ltqsso` kopieren und `php admin/cli/upgrade.php` ausführen. Die Installation legt keine Tabelle an, nur die Einstellung `local_ltqsso/emergencyaccess` (Standard an).
- Der Kern von 5.1 bis 5.3 enthält kein `auth_oidc` (nachgesehen in `public/auth` aller drei Zweige); OpenID Connect läuft über `auth_oauth2` mit einem Aussteller des Dienstetyps „custom“.

## Rechte und Einstiege

| Einstieg | Erweiterungspunkt (in 5.1, 5.2 und 5.3 gleich) | Recht |
|---|---|---|
| Website-Administration > Plugins > Authentifizierung > Single-Sign-on-Assistent (`/local/ltqsso/index.php`) | `admin_externalpage` in `settings.php` | `moodle/site:config` |
| Website-Administration > Plugins > Lokale Plugins > Single-Sign-on-Assistent (Schalter Notfallzugang) | `admin_settingpage` | `moodle/site:config` |
| Notfallzugang `/local/ltqsso/emergency.php` | eigene Seite mit dem Anmeldeformular des Kerns (`core/loginform`) | keines (Anmeldeseite) |
| AJAX-Web-Service `local_ltqsso_test_connection` | `db/services.php` | `moodle/site:config` |

Das Plugin definiert kein eigenes Recht: Die OAuth-2-API des Kerns (`api::create_issuer()`, `update_issuer()`) und die Einstellungen der Authentifizierungs-Plugins verlangen `moodle/site:config`. Eine Managerin ohne dieses Recht erhält beim Aufruf „Zugriff verweigert“.

Feature-Schlüssel `local_ltqsso` in der Steuerkonsole: ab Werk an, nur auf Ebene der Instanz. Ist er aus, zeigt der Assistent nur einen Hinweis und die Schaltfläche „Vorherige Einstellungen wiederherstellen“, der Web Service antwortet mit `featuredisabled`. Bestehende Einstellungen des Single Sign-on bleiben aktiv, und der Notfallzugang bleibt erreichbar, damit das Ausschalten niemanden aussperrt.

## Ablauf des Assistenten

1. **Anbieter:** Vorlage wählen. Die Vorlage legt das Protokoll fest und füllt Adressen und Merkmalsnamen vor. Vorlagen: Microsoft Entra ID, Google Workspace, Keycloak, anderer OpenID-Connect-Anbieter (OpenID Connect); ADFS, Shibboleth oder DFN-AAI, anderer SAML-2.0-Identitätsanbieter (SAML 2.0). Namen erscheinen nur als Text, ohne Logos.
2. **Verbindung:** Formular des Protokolls mit „Verbindung testen“ und Zuordnung der Merkmale (siehe unten). Gespeichert wird nur, wenn der Test gelingt.
3. **Anmeldeseite:** „Single Sign-on und Anmeldeformular“ oder „Nur Single Sign-on“, Notfallzugang, optional ein Hinweis auf die Anmeldeschaltfläche (Einstellung `auth_instructions` des Kerns).
4. **Zusammenfassung:** Anbieter, Protokoll, Name der Schaltfläche, Sichtbarkeit auf der Anmeldeseite, Modus der Anmeldeseite, Adresse des Notfallzugangs, bei SAML die Metadaten-Adresse dieser Website, Status der Mehr-Faktor-Authentifizierung, Warnungen, „Abschließen“ und „Vorherige Einstellungen wiederherstellen“.

Der Stepper ist eine geordnete Liste mit `aria-current="step"` und dem Status als Text; erreichte Schritte sind Links. Der Assistent setzt beim ersten offenen Schritt fort.

### OpenID Connect (US-E16-002 AK1)

- Eingaben: Name der Schaltfläche, Aussteller- oder Discovery-Adresse (beides wird akzeptiert, `/.well-known/openid-configuration` wird abgeschnitten), Client-ID, geheimer Schlüssel, Scopes (Standard `openid profile email`), erlaubte E-Mail-Domains (Pflicht bei Google), Bestätigung neuer Konten und Verknüpfungen per E-Mail (Standard an; aus nur zusammen mit der Bestätigung „Der Anbieter sendet nur bestätigte E-Mail-Adressen unserer Organisation“, siehe Sicherheit), optionales Logo (nur Adressen dieser Website, damit die Anmeldeseite keine externen Ressourcen lädt). Die Rücksprungadresse `…/admin/oauth2callback.php` wird zum Kopieren angezeigt.
- Speichern: genau ein Aussteller (`servicetype` „custom“, `showonloginpage` „nur Anmeldeseite“). Die Endpunkte liest der Kern selbst aus dem Discovery-Dokument (`\core\oauth2\service\custom::discover_endpoints()`); die Standardzuordnung des Kerns wird durch die Zuordnung des Formulars ersetzt (`\core\oauth2\user_field_mapping`). Das Favicon, das der Kern sonst als Bild vom Anbieter einträgt, wird nicht übernommen. Danach wird `auth_oauth2` mit `\core\plugininfo\auth::enable_plugin()` aktiviert; der Button erscheint auf der Anmeldeseite des Kerns.
- Schlägt die Discovery beim Anlegen fehl, wird der gerade angelegte Aussteller wieder gelöscht. Schlägt sie beim Ändern eines gespeicherten Ausstellers fehl, erhält er seine bisherigen Felder, Endpunkte und Zuordnung zurück (der Kern löscht die Endpunkte vor dem Abruf), sodass die Anmeldung weiter funktioniert.
- Ändert sich die Adresse des Anbieters, verlangt das Formular den geheimen Schlüssel erneut; der gespeicherte Schlüssel gilt nur für die gespeicherte Adresse.
- Endpunkte müssen laut Kern https verwenden (`\core\oauth2\endpoint::validate_url()`).

### SAML 2.0 mit `auth_saml2` (US-E16-001 AK1, teilweise AK2)

- Erkennung per Feature Detection in `classes/local/compat.php` (`core_component::get_component_directory('auth_saml2')`, `auth.php`, installierte Version). Ohne Plugin: Hinweis mit drei Installationsschritten und dem Weg zu OpenID Connect.
- Mit Plugin: Ist `auth_saml2` schon ohne den Assistenten eingerichtet (`idpmetadata` gesetzt), verlangt das Formular die Bestätigung „Die bestehende Einrichtung von auth_saml2 ersetzen“. Metadaten des Identitätsanbieters als Adresse oder XML, Name der Schaltfläche, Entity-ID dieser Website (optional), Abgleichsfeld (Anmeldename, E-Mail oder ID-Nummer), Konten bei der ersten Anmeldung anlegen, nur signierte Assertions annehmen (Standard an).
- Geschrieben werden die Einstellungen `idpmetadata`, `idpdefaultname`, `spentityid`, `idpattr`, `mdlattr`, `autocreate`, `wantassertionssigned` sowie `field_map_<feld>` und `field_updatelocal_<feld>` (Konvention des Kerns für Authentifizierungs-Plugins). Jeder Wert läuft über die Admin-Einstellung von `auth_saml2`, wenn der Einstellungsbaum sie enthält, sodass das Plugin die Metadaten selbst verarbeitet; sonst über `set_config`. Lehnt `auth_saml2` einen Wert ab, zeigt der Assistent die Meldung und aktiviert das Plugin nicht. Vor dem ersten Schreiben sichert der Assistent die bisherigen Werte aller geschriebenen Einstellungen in `local_ltqsso/backup_saml2` (keine Schlüssel oder Zertifikate des Dienstanbieters, die der Assistent nicht schreibt); der Rückbau stellt sie wieder her.
- Die Namen der Einstellungen stammen aus `auth_saml2`, das im Repository nicht enthalten ist; sie sind beim ersten Einsatz mit der installierten Version zu prüfen (OP-7.S03).
- Die Metadaten dieser Website stellt `auth_saml2` unter `/auth/saml2/sp/metadata.php` bereit (US-E16-001 AK1, feste Adresse).

### Zuordnung der Merkmale (US-E16-014, soweit ohne eigene Tabellen möglich)

| Feld | OpenID Connect (Standard) | SAML Shibboleth/DFN-AAI | Ziel im Kern |
|---|---|---|---|
| Vorname | `given_name` | `urn:oid:2.5.4.42` | `firstname` |
| Nachname | `family_name` | `urn:oid:2.5.4.4` | `lastname` |
| E-Mail | `email` | `urn:oid:0.9.2342.19200300.100.1.3` | `email` |
| Anmeldename | `preferred_username` (Keycloak, allgemein), `sub` (Entra ID), `email` (Google) | `urn:oid:1.3.6.1.4.1.5923.1.1.1.6` | `username` (SAML: `idpattr` mit Abgleichsfeld) |
| Organisationseinheit | `department` (Keycloak) | `urn:oid:2.5.4.11` | `department` |
| Führungskraft | frei, Vorschlag `manager` | frei, Vorschlag `urn:oid:0.9.2342.19200300.100.1.10` | eigenes Profilfeld des Kerns (`profile_field_<kurzname>`) |

Die Führungskraft wird nur in ein vorhandenes eigenes Profilfeld geschrieben (Auswahl im Formular; ohne Profilfeld zeigt der Assistent einen Link zur Profilfeldverwaltung). `auth_oauth2` aktualisiert nicht gesperrte Felder bei jeder Anmeldung, `auth_saml2` mit `field_updatelocal_<feld>` = `onlogin`. Daraus leitet `local_ltqteamview` (ab 0.1.0) die Rolle „Line manager“ (`ltqlinemanager`) im Nutzerkontext der Person ab, nach jeder Anmeldung über eine Adhoc-Aufgabe und stündlich; dort liegen auch CSV-Import und Entzug bei Sperrung (siehe [README `local_ltqteamview`](../ltqteamview/README.md), Abschnitt „Eine Quelle der Wahrheit“). Voraussetzungen: Das Profilfeld ist in der Profilfeldverwaltung gesperrt („Ist dieses Feld gesperrt?“ = Ja, Personen können es nicht selbst ändern), in `local_ltqteamview` als Profilfeld der Führungskraft gewählt, und der Schlüssel `local_ltqteamview:relations` ist eingeschaltet. Der Wert des Merkmals muss zur Abgleichsspalte passen (Anmeldename, ID-Nummer oder E-Mail-Adresse der Führungskraft).

## Verbindungstest

- OpenID Connect: Abruf des Discovery-Dokuments; Prüfung von `authorization_endpoint`, `token_endpoint`, `userinfo_endpoint` (ohne ihn zeigt der Kern keinen Button); Abgleich von `issuer`; ob der Anbieter PKCE (S256) anbietet; welche zugeordneten Merkmale der Anbieter in `claims_supported` nennt. Mit Client-ID und Schlüssel fragt der Test den Token-Endpunkt mit `client_credentials` (URL-kodiert nach RFC 6749): `invalid_client` heißt „Client-ID unbekannt oder Schlüssel falsch“, andere Antworten „nicht ohne Anmeldung prüfbar“. Der Schlüssel geht nur an einen Token-Endpunkt mit https (sonst Ergebnis „nicht geprüft, Schlüssel nicht gesendet“) und ohne Weiterleitungen (`CURLOPT_FOLLOWLOCATION` aus). Bleibt das Feld leer, nutzt der Test den gespeicherten Schlüssel nur, wenn Adresse und Client-ID die des gespeicherten Ausstellers sind, und sendet ihn nur an den Token-Endpunkt, den der Kern für diesen Aussteller gespeichert hat; nennt das Discovery-Dokument einen anderen, meldet der Test „Token-Endpunkt geändert“ ohne Abruf.
- SAML: Abruf der Metadaten oder eingefügtes XML; Entity-ID, Single-Sign-on-Adressen, Signaturzertifikat, Ablauf (`validUntil`). Dokumente mit Dokumenttyp-Deklaration werden abgelehnt (Bytesuche und zusätzlich Prüfung des geparsten Dokuments, damit auch UTF-16 erfasst ist; keine Entity-Expansion), externe Ressourcen nie geladen (`LIBXML_NONET`), höchstens 5 MB.
- Ohne JavaScript schickt „Verbindung testen“ das Formular ab (No-Submit-Button), die Seite zeigt das Ergebnis über dem Formular in einer Live-Region. Mit JavaScript ruft `local_ltqsso/connection_test` den Web Service auf, kündigt „wird geprüft“ und das Ergebnis in der Live-Region an und zeigt es in einem Modal des Kerns, das beim Schließen entfernt wird und den Fokus an die Schaltfläche zurückgibt.

## Sicherheit

- **Geheimnisse:** Der geheime Schlüssel ist ein Passwortfeld, das nie befüllt wird, auch nicht nach einem Test oder einer fehlgeschlagenen Prüfung (`definition_after_data()`); bei gespeichertem Schlüssel steht im Feld „Gespeichert, leer lassen zum Beibehalten“. Der Kern speichert ihn im Aussteller (`oauth2_issuer.clientsecret`). Der Schlüssel erscheint in keinem Ergebnis, keiner Antwort des Web Service, keinem Ereignis, keinem Eintrag im Konfigurationsprotokoll und keiner Meldung; Fehlertexte des Anbieters werden auf den Fehlercode reduziert (`PARAM_ALPHANUMEXT`). Seite und Web Service nutzen den gespeicherten Schlüssel nur für die gespeicherte Adresse und Client-ID und senden ihn nur an den gespeicherten Token-Endpunkt (https, ohne Weiterleitung); siehe Verbindungstest.
- **SSRF:** Alle Abrufe laufen über die curl-Klasse des Kerns mit `curl_security_helper` (gesperrte Hosts und erlaubte Ports der Website, auch bei Weiterleitungen, höchstens 3), Verbindungs-Timeout 5 s, Gesamt-Timeout 15 s, höchstens 5 MB. Interne Adressen (etwa 127.0.0.1, 10.0.0.0/8) sind gesperrt, bis die Administration sie unter Website-Administration > Allgemein > Sicherheit > HTTP-Sicherheit freigibt. Gesperrte Adressen prüft der Assistent vor jedem Abruf und meldet sie verständlich.
- **Formulare:** Moodle-Forms mit `sesskey`; Rücknahme und Abschluss nur mit `sesskey` und Bestätigung.
- **Ausgaben:** Mustache mit Escaping; Werte des Anbieters (Issuer, Entity-ID) werden als Text ausgegeben.
- **Verknüpfung bestehender Konten (Kernverhalten):** `auth_oauth2` verknüpft in 5.1 bis 5.3 bei `requireconfirmation` = 0 die erste Anmeldung ohne Rückfrage mit einem bestehenden Konto gleicher E-Mail-Adresse (`auth/oauth2/classes/auth.php`: `\core_user::get_user_by_email()`, danach `api::link_login(..., true)`) und meldet als dieses Konto an, auch als manuelles Admin-Konto; `email_verified` wertet der Kern nicht aus. Wer beim Anbieter die E-Mail-Adresse wählen oder ändern kann (Entra ID: Claim `email` ist veränderlich; Keycloak: Selbständerung möglich), könnte so ein Admin-Konto übernehmen. Eine Domain-Einschränkung schützt Admin-Konten der eigenen Domain nicht. Deshalb ist die Bestätigung ab Werk an: Der Kern schickt dann vor der Verknüpfung eine E-Mail an die Adresse des bestehenden Kontos. Ausschalten lässt sie sich nur zusammen mit der Bestätigung, dass der Anbieter nur bestätigte E-Mail-Adressen der eigenen Organisation sendet; die Zusammenfassung warnt dann immer. `auth_saml2` verhält sich mit dem Abgleichsfeld „E-Mail“ (`mdlattr=email`) gleich; die Zusammenfassung warnt auch dort. Empfehlung: Admin-Konten mit E-Mail-Adressen außerhalb der Domains des Anbieters führen, als Anmeldename ein unveränderliches Merkmal nutzen (Entra ID: `sub`; dort zusätzlich verifizierte Domains bzw. den optionalen Claim `xms_edov` beim Anbieter prüfen, den `auth_oauth2` selbst nicht auswertet). Die verbleibende Abweichung von US-E01-002 AK3 (ein Klick) bei eingeschalteter Bestätigung ist OP-7.S09.
- **Ereignisse:** `configuration_updated` (`area` oidc, saml oder login; `protocol`) und `configuration_rolled_back` (`backuptime`), beide ohne Werte, Adressen oder Kennungen; `validate_data()` lehnt zusätzliche Schlüssel ab. Änderungen an Einstellungen des Kerns stehen zusätzlich im Konfigurationsprotokoll des Kerns.

## Notfallzugang und Rückbau (US-E01-002 AK2)

- „Nur Single Sign-on“ setzt die Einstellung `showloginform` des Kerns auf 0; das ist nur möglich, wenn ein Anbieter des Assistenten auf der Anmeldeseite aktiv ist.
- **Notfallzugang:** `https://<website>/local/ltqsso/emergency.php` zeigt das Anmeldeformular des Kerns (Template `core/loginform` mit eingeschaltetem Formular, Anmeldung über `/login/index.php`, also mit Anmeldetoken, Sperre nach Fehlversuchen, Protokoll und `tool_mfa` des Kerns). Die Seite ist nur aktiv, solange „Nur Single Sign-on“ gilt, und unabhängig vom Feature-Schlüssel. Sie ist für Admins mit manuellem Konto gedacht; Konten aus dem Single Sign-on haben kein lokales Passwort. Technisch nimmt die Seite (wie `/login/index.php`) jedes Konto mit lokalem Passwort an: `showloginform` steuert nur die Anzeige, Sperre nach Fehlversuchen und Passwortregeln gelten für alle manuellen Konten. Die Zusammenfassung zeigt deshalb bei „Nur Single Sign-on“ die Zahl der Nicht-Admin-Konten mit Authentifizierung „Manuelle Konten“ und empfiehlt, sie umzustellen oder zu sperren; sie warnt außerdem bei aktiver Selbstregistrierung (`registerauth`, „Neues Konto anlegen“ bleibt sichtbar) und bei der Schaltfläche für den Gastzugang (`guestloginbutton`). Eine Beschränkung der Passwortanmeldung auf Admins ist ohne Eingriff in die Anmeldung des Kerns nicht möglich (OP-7.S11). Nach einem Fehlversuch zeigt der Kern die Anmeldeseite mit Fehlermeldung, aber ohne Formular; dann die Adresse des Notfallzugangs erneut öffnen (Lesezeichen empfohlen; der Hinweis steht auch auf der Notfallseite).
- **Ohne Notfallzugang oder ohne Plugin:** `php admin/cli/cfg.php --name=showloginform --set=1` (Weg des Kerns) oder `$CFG->showloginform = 1;` in `config.php`.
- **Sicherung:** Vor der ersten Änderung speichert der Assistent `auth`, `showloginform` und `auth_instructions` in `local_ltqsso/backup`, vor dem ersten Schreiben von `auth_saml2` dessen betroffene Einstellungen in `local_ltqsso/backup_saml2`. „Vorherige Einstellungen wiederherstellen“ schreibt alle zurück (hinzugekommene Authentifizierungs-Plugins werden mit der API des Kerns deaktiviert, deren Sitzungen enden; Werte von `auth_saml2` laufen wieder über dessen Admin-Einstellungen, vorher nicht gesetzte werden entfernt), deaktiviert den Aussteller des Assistenten und löscht die Sicherungen. Konten bleiben erhalten.
- **Deinstallation:** Führt bei vorhandener Sicherung denselben Rückbau aus (vorige Authentifizierungsreihenfolge, Anmeldeformular, Hinweis, Einstellungen von `auth_saml2`; Aussteller über die Persistenzklasse des Kerns deaktiviert, aber nicht gelöscht, weil `api::disable_issuer()` eine angemeldete Admin verlangt und die Deinstallation auch über die Kommandozeile läuft), zeigt ohne Sicherung bei „Nur Single Sign-on“ wenigstens das Anmeldeformular wieder an (der Notfallzugang verschwindet mit dem Plugin) und entfernt die Flags der Steuerkonsole. Die Konfiguration des Plugins entfernt danach der Kern.
- **Feature-Schlüssel aus:** Das Ausschalten ändert die Anmeldung nicht (sonst könnte ein Schalter der Konsole Personen aussperren oder SSO-Konten abschneiden); die Seite bietet dann nur den Rückbau an.

## Mehr-Faktor-Authentifizierung (US-E16-006)

Der Assistent konfiguriert keine Faktoren und keine eigene MFA. Die Zusammenfassung zeigt den Status von `tool_mfa` aus den Einstellungen des Kerns: MFA eingeschaltet; Authenticator-App (`factor_totp`) oder Sicherheitsschlüssel (`factor_webauthn`) aktiv; Faktor „Rolle“ mit `admin` und allen Rollen mit dem Archetyp `manager` (`get_archetype_roles('manager')`; der Faktor gibt seine Punkte nur Personen ohne diese Rollen, sie brauchen also einen zweiten Faktor, AK1 mit dem Sicherheits-Preset von `tool_ltqpresets`). Der Faktor „Authentifizierungsart“ mit `oauth2` oder `saml2` ist eine **Warnung**: Er gibt jedem Konto des Anbieters die Punkte eines zweiten Faktors, auch ohne MFA-Nachweis des Anbieters, und den Nachweis über `acr`/AuthnContext kann der Kern nicht prüfen (US-E16-006 AK3, OP-7.S04). Zulässig ist er nur, wenn der Identitätsanbieter für jedes Konto MFA erzwingt; sonst melden sich Admins und Manager mit SSO-Konto ohne zweiten Faktor an. Der Link führt zu den MFA-Einstellungen des Kerns.

## Datenschutz

Privacy Provider `null_provider` (Muster P0; 05, Abschnitt 9.3; 07, Abschnitt 4.1). Das Plugin speichert nur Konfiguration in `config_plugins`: Vorlage, Protokoll, Kennung des Ausstellers, Sicherung dreier Einstellungen des Kerns und der geänderten Einstellungen von `auth_saml2`, Bestätigung „nur bestätigte E-Mail-Adressen“, Notfallzugang, Fortschritt. Konten, Profilfelder und verknüpfte Anmeldungen aus dem Single Sign-on gehören dem Kern (`auth_oauth2`, `core_user`) bzw. `auth_saml2`, deren Privacy Provider sie beschreiben.

## Versionsunterschiede (ADR-0012)

`classes/local/compat.php` erkennt Feature-Schlüssel, `auth_saml2`, `tool_mfa`, die Admin-Einstellungen von `auth_saml2` und die Profilfelder. Die genutzten Kern-APIs sind in 5.1, 5.2 und 5.3 gleich: `\core\oauth2\api` (`update_issuer`, `delete_issuer`), `\core\oauth2\issuer` (Felder einschließlich `loginpagename`, `requireconfirmation`, `servicetype`, `is_available_for_login()`), `\core\oauth2\service\custom::discover_endpoints()` (Dateien `openidconnect.php` und `base_definition.php` in allen drei Zweigen identisch), `\core\oauth2\endpoint`, `\core\oauth2\user_field_mapping` (identisch), `\core\plugininfo\auth::enable_plugin()` und `get_enabled_plugins()`, `get_archetype_roles()`, `\core\files\curl_security_helper`, `curl::mock_response()`, `\core_auth\output\login` mit `core/loginform` und `showloginform`, Einstellungen `showloginform`, `auth_instructions`, `alternateloginurl` (in 5.2 auf die neue Seite `admin/settings/login.php` umgezogen, Namen unverändert), `\core\output\named_templatable`, `\core\output\single_button`, die Einstellungen von `tool_mfa` (`tool_mfa/enabled`, `factor_role/roles`, `factor_auth/goodauth`) und die AMD-Module `core/ajax`, `core/modal`, `core/templates`, `core/str`, `core/notification`, `core/pending`. Die Ausgabe der Anmeldeseite unterscheidet sich: In 5.1 ergänzt der Renderer Logo, Website-Name und Fehlertext, ab 5.2 liefert sie der Export; `output\emergency_login` ergänzt sie nur, wenn sie fehlen.

## Tests

- PHPUnit (`local_ltqsso_testsuite`): Verbindungstest mit dem curl-Mock des Kerns (Discovery, Client akzeptiert, `invalid_client`, nicht prüfbar, fehlende Endpunkte, kein JSON, abweichender Issuer, gesperrte Adressen ohne Abruf, SAML-Metadaten, Dokumenttyp-Deklaration, kein Identitätsanbieter), Anlage und Änderung des Ausstellers über die Kern-API mit Zuordnung und Profilfeld, Schlüssel bleibt bei leerem Feld, fehlgeschlagene Discovery ohne Rest, Recht (Managerin abgewiesen), Schlüssel nie in Ergebnis, Ereignis, Standard-Log, Konfigurationsprotokoll oder `config_plugins`, SAML ohne und mit simuliertem `auth_saml2` (über `set_config` und über Admin-Einstellungen, abgelehnter Wert), Anmeldeseite, Sicherung, Rückbau, Notfallzugang, Web Service (Rechte, `validate_context`, Flag aus, ungültige Eingaben, gespeicherter Schlüssel nur für die gespeicherte Client-ID), Privacy, Feature-Schlüssel, Schritte, Vorlagen, MFA-Status, Ereignisprüfung, Deinstallation. Seit der Reparatur nach Runde 2 zusätzlich: Bestätigung ab Werk an und nur mit Erklärung abschaltbar, Warnung bei Verknüpfung per E-Mail (OIDC und SAML), Entra-Vorlage mit `sub`, gespeicherter Schlüssel nur für gespeicherte Adresse und Token-Endpunkt, kein Schlüssel an http-Token-Endpunkte (unbenutzte Mock-Antwort belegt, dass kein Abruf erfolgt), Formular verlangt den Schlüssel bei neuer Adresse, Discovery-Fehler beim Ändern stellt Aussteller, Endpunkte und Zuordnung wieder her, Dokumenttyp in UTF-16, MFA-Status mit Managerrollen und Warnung für SSO als Faktor, Warnungen zu Selbstregistrierung, Gastzugang und manuellen Konten, Sicherung und Rückbau von `auth_saml2` mit Bestätigung bei fremder Einrichtung, Meldungen von `auth_saml2` nur einmal maskiert, Deinstallation mit vollständigem Rückbau.
- Behat ohne JavaScript (`wizard.feature`): gesperrte Adresse und nichts gespeichert, Validierung, „Nur Single Sign-on“ mit Anmeldeseite, Warnungen zu Selbstregistrierung und manuellen Konten, Notfallzugang und Rückbau, kein „Nur Single Sign-on“ ohne Anbieter, SAML ohne `auth_saml2`, Flag aus und Managerin ohne Zugriff, Notfallzugang nur im Modus „Nur Single Sign-on“. Schritte zu Links, Texten und Schaltflächen sind auf den eigenen Bereich eingeschränkt. Der konfigurierte Anbieter wird ohne Netzwerk angelegt (Behat-Schritt), Netzabrufe prüfen die Szenarien nur als gesperrte Adresse.
- Behat mit JavaScript (`accessibility.feature`, nur in der CI): alle Schritte, Ergebnisdialog, 320 Pixel, Notfallzugang; `theme_ltq` hell und dunkel (übersprungen ohne `theme_ltq`).
- Lokal: Playwright gegen die Entwicklungs-Site mit einem lokal gestarteten OpenID-Connect-Anbieter (https, eigenes Zertifikat, Freigabe in den Sicherheitseinstellungen nur während des Tests), axe mit den Tags von `behat_accessibility`.

## Abgrenzungen und offene Punkte

| Kriterium | Umsetzung |
|---|---|
| US-E01-002 AK1 | Button mit Name und Logo über `auth_oauth2` bzw. `auth_saml2`; die Reihenfolge „oberhalb des lokalen Logins“ legt das Theme fest: mit `theme_ltq` ab 0.6.0 oberhalb, in Boost unterhalb (OP-7.S06) |
| US-E01-002 AK2 | umgesetzt (Nur Single Sign-on, Notfallzugang); „Notfallpfad nur für Admins“ nur als Anzeige: technisch bleibt die Passwortanmeldung für alle manuellen Konten offen, die Zusammenfassung warnt mit Anzahl sowie bei Selbstregistrierung und Gastzugang (OP-7.S11) |
| US-E01-002 AK3 | Kern (`wantsurl` in `auth_oauth2`); ein Klick nur ohne Bestätigungs-E-Mail. Ab Werk ist die Bestätigung an (Schutz vor Kontoübernahme per E-Mail-Adresse, siehe Sicherheit), dann braucht die erste Anmeldung einmalig die Bestätigung per E-Mail (OP-7.S09, Risikoakzeptanz) |
| US-E01-002 AK4 | Mit `theme_ltq` ab 0.6.0 Meldung als Live-Region, wenn der Token-Abruf beim OpenID-Connect-Anbieter fehlschlägt; sonst Fehlermeldung des Kerns bzw. von `auth_saml2` (OP-7.S06) |
| US-E16-001 AK1 | Assistent, Metadaten-Test, SP-Metadaten über `auth_saml2`; Einrichtungszeit unter 5 Minuten im Nutzertest zu prüfen (OP-7.S07) |
| US-E16-001 AK2 | Merkmale ja; Gruppe zu Kohorte nicht (zuerst als Beitrag an `auth_saml2`, OP-7.S03) |
| US-E16-001 AK3 | Prüfung der Assertions durch `auth_saml2`; der Assistent schaltet „nur signierte Assertions“ ein |
| US-E16-002 AK1 | umgesetzt |
| US-E16-002 AK2, AK3 | `auth_oauth2` des Kerns nutzt in 5.1 bis 5.3 weder PKCE noch `nonce` noch eine Prüfung der ID-Token-Signatur (es liest den Benutzerinformations-Endpunkt mit dem Zugriffstoken; die Rückkehr ist über den `sesskey` in der Rücksprungadresse geschützt) und kein RP-initiated Logout; Upstream-Vorschlag (OP-7.S02) |
| US-E16-006 AK1 | `tool_mfa` des Kerns mit Preset; der Assistent zeigt nur den Status für Admins und Rollen mit dem Archetyp Manager |
| US-E16-006 AK2 | `factor_ltqrecovery` (eigenes Plugin) |
| US-E16-006 AK3 | nicht erfüllbar: Auswertung von `acr`/AuthnContext nicht möglich, weil `auth_oauth2` und `auth_saml2` sie `tool_mfa` nicht bereitstellen (OP-7.S04); der Faktor „Authentifizierungsart“ wird deshalb nur als Warnung angezeigt, nicht empfohlen |
| US-E16-014 AK1 | Merkmal in Profilfeld; Rolle der Führungskraft leitet `local_ltqteamview` 0.1.0 daraus ab (OP-7.S05, umgesetzt in Inkrement 19) |
| US-E16-014 AK2, AK3 | CSV-Import und Entzug bei Sperrung in `local_ltqteamview` 0.1.0 (OP-7.S05, umgesetzt in Inkrement 19) |
| US-E16-014 AK4 | Zuordnung der Merkmale in diesem Plugin nur mit `moodle/site:config`; Import der Führungskräfte in `local_ltqteamview` nur mit `local/ltqteamview:managerelations` und `moodle/user:update`, manuelle Rollenzuweisung mit `moodle/role:assign` |
| Usability | Verständlichkeit des Assistenten und Einrichtungszeit für den Nutzertest vorgesehen (OP-7.S07) |
| Kern | Der Schlüssel liegt im Kern unverschlüsselt in `oauth2_issuer`, und die Ausstellerverwaltung des Kerns (`tool_oauth2`) zeigt ihn im Bearbeitungsformular an (OP-7.S08) |
| Screen 09 | siehe Abgleich unten (OP-7.S10) |

### Abgleich mit Screen 09 (Setup-Assistent, Schritt 3 Anmeldung)

| Screen 09 | `local_ltqsso` 0.1.0 | Begründung |
|---|---|---|
| Schritt 3 von 6 im Setup-Assistenten von `local_ltqconsole` | eigene Seite unter Website-Administration > Plugins > Authentifizierung mit vier eigenen Schritten | Der Setup-Assistent der Konsole bietet noch keinen Erweiterungspunkt für Schritte anderer Plugins; Einbindung als OP-7.S10 |
| Verfahren als Auswahlkarten | Optionsliste der Moodle-Forms (eine Option je Vorlage, Protokoll im Text) | Formular ohne JavaScript bedienbar und barrierefrei; Karten mit `theme_ltq` bzw. bei der Einbindung in die Konsole |
| „OpenID Connect als Empfehlung“ (US-E01-002) | Empfehlung im Einleitungstext des Schritts „Anbieter“ | erfüllt als Text; keine eigene Kennzeichnung je Option, damit die Beschriftungen kurz bleiben |
| Notfallzugang nur für Admins | Notfallseite für alle Konten mit lokalem Passwort, Warnung mit Anzahl | Kern kennt keine Beschränkung der Passwortanmeldung auf Admins (OP-7.S11) |
| Live-Region „erfolgreich, 4 Merkmale empfangen“ | Live-Region mit Titel und Meldung des Ergebnisses sowie „x von y“ der zugeordneten Merkmale in den Details | Der Test empfängt keine Merkmale einer Person (keine Anmeldung), er liest `claims_supported`; die Zahl steht in den Details |
| Offene Frage 3: Testanmeldung im neuen Fenster | nicht umgesetzt | Eine Testanmeldung meldet die Admin-Sitzung ab bzw. legt ein Konto an; Empfehlung im README (Notfallzugang testen, privates Fenster) |
| Zuordnungstabelle | Formularfelder je Merkmal mit Hilfe | gleiche Inhalte; Tabelle mit `theme_ltq` |

## Anbieter Schritt für Schritt

Für alle OpenID-Connect-Anbieter: Rücksprungadresse aus dem Assistenten (`https://<website>/admin/oauth2callback.php`) beim Anbieter eintragen, Client-ID und Schlüssel kopieren, im Assistenten „Verbindung testen“, dann „Speichern und weiter“.

### Microsoft Entra ID

1. Entra Admin Center > App-Registrierungen > Neue Registrierung; Kontotyp „Nur Konten in diesem Organisationsverzeichnis“; Umleitungs-URI (Web) wie oben.
2. „Zertifikate und Geheimnisse“ > Neuer geheimer Clientschlüssel; den Wert sofort kopieren.
3. Im Assistenten Vorlage „Microsoft Entra ID“; Ausstelleradresse `https://login.microsoftonline.com/<Mandanten-ID>/v2.0`; Client-ID = „Anwendungs-ID (Client)“.
4. Der Kern liest die Merkmale nur vom Benutzerinformations-Endpunkt von Entra ID; er liefert `sub`, `name`, `given_name`, `family_name` und `email`, aber weder `oid` noch `preferred_username`. Die Vorlage nutzt deshalb `sub` (fest je Person und App) als Anmeldenamen, nicht die veränderliche E-Mail-Adresse.
5. Jedes Konto braucht eine E-Mail-Adresse (Attribut `mail` bzw. optionaler Claim `email` in der App-Registrierung). Fehlt sie, scheitert die erste Anmeldung mit der Meldung des Kerns, dass Anmeldename oder E-Mail fehlen (Ereignis „Anmeldung fehlgeschlagen“).
6. Nur Konten des eigenen Mandanten zulassen (Kontotyp oben) und verifizierte Domains nutzen; die Bestätigung neuer Konten im Assistenten anlassen, solange nicht sicher ist, dass niemand die E-Mail-Adresse selbst ändert (siehe Sicherheit; `xms_edov` wertet `auth_oauth2` nicht aus).
7. Abteilung und Vorgesetzte liefert der Benutzerinformations-Endpunkt von Entra ID nicht; diese Felder leer lassen oder über LDAP bzw. CSV pflegen.

### Google Workspace

1. Google Cloud Console > APIs und Dienste > Anmeldedaten > OAuth-Client-ID (Webanwendung); autorisierte Weiterleitungs-URI wie oben.
2. Im Assistenten Vorlage „Google Workspace“; Adresse `https://accounts.google.com`; erlaubte Domain der Organisation eintragen (Pflicht, sonst könnte sich jedes Google-Konto anmelden).
3. Der Verbindungstest meldet bei Google „nicht ohne Anmeldung prüfbar“, weil Google `client_credentials` nicht anbietet; nach dem Speichern mit einer Testanmeldung prüfen.

### Keycloak

1. Realm > Clients > Client anlegen (OpenID Connect, Client-Authentifizierung an); gültige Redirect-URI wie oben; für die Prüfung im Assistenten „Service accounts roles“ einschalten oder den Hinweis „nicht prüfbar“ akzeptieren.
2. Adresse `https://<host>/realms/<realm>`; Schlüssel unter „Credentials“.
3. Für Abteilung und Führungskraft Benutzerattribute `department` und `manager` mit Mappern „User Attribute“ in den Token und den Benutzerinformations-Endpunkt aufnehmen.

### ADFS

- Per SAML 2.0 (Vorlage „ADFS“, setzt `auth_saml2` voraus): Metadaten `https://<host>/FederationMetadata/2007-06/FederationMetadata.xml`; Vertrauensstellung der vertrauenden Seite mit der Metadaten-Adresse dieser Website anlegen; Anspruchsregeln für E-Mail, Vorname, Nachname und UPN.
- Alternativ per OpenID Connect (ab AD FS 2016, Vorlage „Anderer OpenID-Connect-Anbieter“): Anwendungsgruppe „Serveranwendung“, Adresse `https://<host>/adfs`.

### Shibboleth und DFN-AAI

1. `auth_saml2` installieren lassen (siehe Hinweis im Assistenten).
2. Vorlage „Shibboleth oder DFN-AAI“; Metadaten des eigenen Identitätsanbieters (nicht die ganze Föderation), etwa `https://<idp>/idp/shibboleth`.
3. Die Metadaten dieser Website (`/auth/saml2/sp/metadata.php`) beim Identitätsanbieter bzw. in der DFN-AAI-Metadatenverwaltung registrieren; Attributfreigabe für `givenName`, `sn`, `mail`, `eduPersonPrincipalName`, `ou` (OID-Namen sind vorbelegt).

### Notfallzugang testen

Nach dem Speichern von „Nur Single Sign-on“ und vor dem Abmelden in einem privaten Fenster `/local/ltqsso/emergency.php` öffnen und sich als Admin anmelden. Gelingt das nicht, im ersten Fenster „Vorherige Einstellungen wiederherstellen“ wählen.
