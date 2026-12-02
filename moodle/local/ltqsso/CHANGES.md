# Änderungen local_ltqsso

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121000, MATURITY_ALPHA), Inkrement 12 der Phase 7.

- Assistent unter Website-Administration > Plugins > Authentifizierung in vier Schritten: Anbieter, Verbindung, Anmeldeseite, Zusammenfassung; Vorlagen für Microsoft Entra ID, Google Workspace, Keycloak, ADFS, Shibboleth und DFN-AAI sowie allgemeine OpenID-Connect- und SAML-Anbieter.
- OpenID Connect über die OAuth-2-API des Kerns: ein Aussteller des Dienstetyps „custom“, Endpunkte aus der Discovery des Kerns, Zuordnung der Merkmale über `user_field_mapping`, Aktivierung von `auth_oauth2`.
- SAML 2.0 über das Drittplugin `auth_saml2` per Feature Detection; ohne das Plugin Hinweis mit Installationsschritten.
- Zuordnung von Vorname, Nachname, E-Mail, Anmeldename, Organisationseinheit und Führungskraft (in ein eigenes Profilfeld des Kerns).
- Verbindungstest mit der curl-Klasse des Kerns (Sicherheitsprüfungen, Timeouts, Größenbegrenzung), ohne JavaScript im Formular, mit JavaScript im Ergebnisdialog und in einer Live-Region; AJAX-Web-Service `local_ltqsso_test_connection`.
- Anmeldeseite „Nur Single Sign-on“ über `showloginform` mit Notfallzugang `/local/ltqsso/emergency.php`, optionaler Hinweis über `auth_instructions`.
- Sicherung und Wiederherstellung der Einstellungen `auth`, `showloginform` und `auth_instructions`; Deinstallation zeigt das Anmeldeformular wieder an.
- Status der Mehr-Faktor-Authentifizierung des Kerns in der Zusammenfassung.
- Geheimer Schlüssel nur schreibbar, nie angezeigt, nicht in Ergebnissen, Ereignissen oder Protokollen.
- Ereignisse `configuration_updated` und `configuration_rolled_back` ohne Werte; Feature-Schlüssel `local_ltqsso`; Privacy Provider `null_provider`.
- Reparatur nach den Reviews (Runde 2): Bestätigung neuer Konten und Verknüpfungen ab Werk an, ohne Bestätigung nur mit der Erklärung „nur bestätigte E-Mail-Adressen“ und mit dauerhafter Warnung (Kontoübernahme per E-Mail-Adresse im Kernverhalten von `auth_oauth2`); Warnung bei `auth_saml2` mit Abgleich über die E-Mail-Adresse; Entra-Vorlage mit `sub` als Anmeldename und Hinweis zur Pflicht-E-Mail.
- Gespeicherter Schlüssel nur für die gespeicherte Adresse und Client-ID und nur an den gespeicherten Token-Endpunkt; kein Schlüssel an Token-Endpunkte ohne https, keine Weiterleitung beim Token-Abruf; neue Adresse verlangt den Schlüssel erneut.
- MFA-Status prüft Admins und Rollen mit dem Archetyp Manager; „SSO als Faktor“ ist eine Warnung.
- Sicherung und Rückbau der Einstellungen von `auth_saml2`, Bestätigung vor dem Ersetzen einer fremden Einrichtung; Deinstallation führt den Rückbau aus.
- Discovery-Fehler beim Ändern stellt den Aussteller wieder her; Ablehnung von Dokumenttyp-Deklarationen auch in UTF-16; Meldungen von `auth_saml2` nur einmal maskiert.
- Zusammenfassung warnt bei „Nur Single Sign-on“ vor Selbstregistrierung, Gastzugang und Nicht-Admin-Konten mit lokalem Passwort; Texte zum Notfallzugang präzisiert; Empfehlung für OpenID Connect im Schritt „Anbieter“; Abgleich mit Screen 09 im README.
- Rückbau läuft auch ohne angemeldete Person (Deinstallation über die Kommandozeile): Der Aussteller wird über die Persistenzklasse des Kerns deaktiviert; beim Nachtest auf der Entwicklungs-Site gefunden.
