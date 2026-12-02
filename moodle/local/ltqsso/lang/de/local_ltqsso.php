<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * German language strings of local_ltqsso.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alloweddomains'] = 'Erlaubte E-Mail-Domains';
$string['alloweddomains_help'] = 'Nur Konten mit einer E-Mail-Adresse dieser Domains können sich anmelden, durch Kommas getrennt, zum Beispiel example.org. Pflicht bei Anbietern, die Konten aus aller Welt bedienen, etwa Google.';
$string['autocreate'] = 'Neue Konten';
$string['autocreate_label'] = 'Konto bei der ersten Anmeldung anlegen';
$string['buttonname'] = 'Name der Anmeldeschaltfläche';
$string['buttonname_help'] = 'Text der Schaltfläche auf der Anmeldeseite, zum Beispiel „Firmenkonto“. Verwenden Sie den Namen, den Ihre Nutzenden kennen, keinen technischen Namen.';
$string['clientid'] = 'Client-ID';
$string['clientid_help'] = 'Kennung dieser Website beim Anbieter. In Microsoft Entra ID heißt sie „Anwendungs-ID (Client)“.';
$string['clientsecret'] = 'Geheimer Schlüssel';
$string['clientsecret_help'] = 'Geheimer Schlüssel des Clients vom Anbieter. Die OAuth-2-Dienste des Kerns speichern ihn; er wird nur an den Anbieter gesendet und nie wieder angezeigt. Lassen Sie das Feld leer, um den gespeicherten Schlüssel zu behalten.';
$string['clientsecret_unchanged'] = 'Gespeichert, leer lassen zum Beibehalten';
$string['connection'] = 'Verbindung zum Identitätsanbieter';
$string['emailverified'] = 'Bestätigte E-Mail-Adressen';
$string['emailverified_help'] = 'Ohne Bestätigung verknüpft der Kern die erste Anmeldung per Single Sign-on ohne Rückfrage mit einem bestehenden Konto dieser Website mit gleicher E-Mail-Adresse, auch mit Admin-Konten. Schalten Sie die Bestätigung nur aus, wenn niemand die E-Mail-Adresse beim Anbieter wählen oder ändern kann und der Anbieter nur Konten Ihrer Organisation bedient.';
$string['emailverified_label'] = 'Der Anbieter sendet nur bestätigte E-Mail-Adressen unserer Organisation';
$string['emergencyaccess'] = 'Notfallzugang';
$string['emergencyaccess_help'] = 'Zeigt die Anmeldeseite nur Single Sign-on, zeigt die Seite /local/ltqsso/emergency.php das Anmeldeformular des Kerns. Sie ist für Admins gedacht. „Nur Single Sign-on“ blendet das Formular nur aus: Jedes Konto mit einem Passwort dieser Website kann sich weiter auf dieser Seite und unter /login/index.php anmelden, und Sperre nach Fehlversuchen und Passwortregeln des Kerns gelten für alle. Die Seite funktioniert auch bei ausgeschaltetem Feature. Nach einem Fehlversuch öffnen Sie die Adresse erneut. Ohne die Seite holt der Befehl php admin/cli/cfg.php --name=showloginform --set=1 das Anmeldeformular zurück.';
$string['emergencyaccess_label'] = 'Anmeldeformular mit Passwort auf einer eigenen Seite behalten (für Admins)';
$string['emergencydisabled'] = 'Der Notfallzugang ist ausgeschaltet. Bitten Sie den Betrieb der Website, das Anmeldeformular wieder anzuzeigen.';
$string['emergencyinfo'] = 'Notfallzugang: Melden Sie sich mit dem Passwort Ihres Kontos dieser Website an, zum Beispiel als Admin. Alle anderen nutzen die Schaltfläche der Organisation auf der Anmeldeseite. Nach einem Fehlversuch öffnen Sie diese Adresse erneut.';
$string['emergencytitle'] = 'Notfallzugang';
$string['emergencyurl'] = 'Adresse des Notfallzugangs';
$string['error_claim'] = 'Verwenden Sie einfachen Text ohne HTML, höchstens 255 Zeichen.';
$string['error_discoveryfailed'] = 'Der Anbieter wurde nicht gespeichert: Der Kern konnte die Endpunkte nicht aus dem Discovery-Dokument lesen. Die bisherigen Einstellungen des Anbieters bleiben erhalten. Führen Sie den Verbindungstest aus und prüfen Sie die Adresse.';
$string['error_domainrequired'] = 'Dieser Anbieter bedient Konten aller Organisationen. Geben Sie mindestens eine erlaubte Domain an.';
$string['error_emailverified'] = 'Bestätigen Sie, dass der Anbieter nur bestätigte E-Mail-Adressen Ihrer Organisation sendet, oder schalten Sie die Bestätigung ein.';
$string['error_logourl'] = 'Verwenden Sie eine Adresse dieser Website (Logo im Theme oder in den Dateien der Website), damit die Anmeldeseite keine externen Ressourcen lädt.';
$string['error_managerfield'] = 'Wählen Sie das Profilfeld, das das Merkmal der Führungskraft erhält.';
$string['error_metadata'] = 'Geben Sie die Adresse der Metadaten (https) ein oder fügen Sie das Metadaten-XML ein.';
$string['error_nosso'] = '„Nur Single Sign-on“ ist erst möglich, wenn ein Anbieter auf der Anmeldeseite aktiv ist. Sonst könnte sich niemand anmelden.';
$string['error_notsaved'] = 'Es wurde nichts gespeichert, weil der Verbindungstest fehlgeschlagen ist. Korrigieren Sie die Angaben und versuchen Sie es erneut.';
$string['error_overwritesaml'] = 'auth_saml2 ist bereits eingerichtet. Bestätigen Sie, dass der Assistent diese Einrichtung ersetzt.';
$string['error_saml2missing'] = 'Das Plugin auth_saml2 ist nicht installiert.';
$string['error_samlsetting'] = 'auth_saml2 hat die Einstellung {$a->name} nicht übernommen: {$a->message}';
$string['error_secretforurl'] = 'Die Adresse des Anbieters hat sich geändert. Geben Sie den geheimen Schlüssel erneut ein; der gespeicherte Schlüssel gilt nur für die gespeicherte Adresse.';
$string['error_url'] = 'Geben Sie eine vollständige Adresse ein, die mit https:// beginnt.';
$string['eventconfigurationrolledback'] = 'Einstellungen vor dem Single Sign-on wiederhergestellt';
$string['eventconfigurationupdated'] = 'Konfiguration des Single Sign-on geändert';
$string['feature_sso'] = 'Single-Sign-on-Assistent';
$string['feature_sso_desc'] = 'Assistent für Single Sign-on mit OpenID Connect (Kern) und SAML 2.0 (Plugin auth_saml2): Verbindungstest, Zuordnung der Merkmale, Anmeldeseite mit Notfallzugang und Status der Mehr-Faktor-Authentifizierung.';
$string['featuredisabled'] = 'Der Single-Sign-on-Assistent ist ausgeschaltet';
$string['featuredisabled_desc'] = 'Das Feature „Single-Sign-on-Assistent“ ist in der Steuerkonsole ausgeschaltet. Bestehende Einstellungen des Single Sign-on bleiben aktiv. Die vorherigen Einstellungen lassen sich weiterhin wiederherstellen.';
$string['finish'] = 'Abschließen';
$string['finished'] = 'Der Assistent ist abgeschlossen. Sie können die Einstellungen hier jederzeit ändern.';
$string['idpmetadata'] = 'Metadaten des Identitätsanbieters';
$string['idpmetadata_help'] = 'Adresse der Metadaten Ihres Identitätsanbieters (https) oder die Metadaten als XML. Verwenden Sie bei Föderationen wie DFN-AAI die Metadaten Ihres eigenen Identitätsanbieters, nicht die der ganzen Föderation.';
$string['instructions_text'] = 'Melden Sie sich mit dem Konto Ihrer Organisation an: Wählen Sie „{$a}“.';
$string['issuerurl'] = 'Aussteller- oder Discovery-Adresse';
$string['issuerurl_help'] = 'Adresse des Ausstellers (Issuer), zum Beispiel https://sso.example.org/realms/mitarbeitende. Die Adresse des Discovery-Dokuments mit /.well-known/openid-configuration am Ende funktioniert auch. Der Kern liest daraus alle Endpunkte.';
$string['loginmode'] = 'Anmeldeseite';
$string['loginmode_both'] = 'Single Sign-on und Anmeldeformular';
$string['loginmode_help'] = 'Bei „Nur Single Sign-on“ blendet der Kern das Anmeldeformular aus (Einstellung „Manuelles Anmeldeformular anzeigen“). Die Schaltfläche des Anbieters bleibt. Das ändert nur die Anzeige: Konten mit einem Passwort dieser Website können sich weiter über den Notfallzugang anmelden. Selbstregistrierung und Gastzugang sind eigene Einstellungen des Kerns; die Zusammenfassung weist darauf hin.';
$string['loginmode_ssoonly'] = 'Nur Single Sign-on, Anmeldeformular auf der Notfallseite';
$string['logourl'] = 'Logo der Schaltfläche';
$string['logourl_help'] = 'Optionale Adresse eines kleinen Bildes auf dieser Website. Bilder anderer Websites sind nicht erlaubt, weil die Anmeldeseite keine externen Ressourcen lädt.';
$string['mapping'] = 'Zuordnung der Merkmale';
$string['mapping_department'] = 'Organisationseinheit (Abteilung)';
$string['mapping_department_help'] = 'Merkmal für das Feld „Abteilung“ im Profil, zum Beispiel department oder ou. Leer: keine Zuordnung.';
$string['mapping_email'] = 'E-Mail-Adresse';
$string['mapping_email_help'] = 'Merkmal mit der E-Mail-Adresse, zum Beispiel email oder mail.';
$string['mapping_entra_note'] = 'Microsoft Entra ID: Der Kern liest die Merkmale vom Endpunkt für Benutzerinformationen des Anbieters, der nur sub, name, given_name, family_name und email sendet. Jedes Konto braucht eine E-Mail-Adresse (Attribut mail); Konten ohne sie können sich nicht anmelden. Der Anmeldename nutzt sub, die feste Kennung der Person für diese App, weil sich die E-Mail-Adresse ändern kann.';
$string['mapping_firstname'] = 'Vorname';
$string['mapping_firstname_help'] = 'Merkmal mit dem Vornamen, zum Beispiel given_name oder givenName.';
$string['mapping_intro'] = 'Nennen Sie die Merkmale, die Ihr Anbieter sendet. Sie werden bei jeder Anmeldung aktualisiert.';
$string['mapping_lastname'] = 'Nachname';
$string['mapping_lastname_help'] = 'Merkmal mit dem Nachnamen, zum Beispiel family_name oder sn.';
$string['mapping_manager'] = 'Führungskraft';
$string['mapping_manager_help'] = 'Merkmal mit der Führungskraft der Person, zum Beispiel manager. Es wird im gewählten Profilfeld gespeichert. Rollen von Führungskräften werden daraus nicht abgeleitet (Team-Sicht mit eigener Freigabe).';
$string['mapping_managerfield'] = 'Profilfeld für die Führungskraft';
$string['mapping_managerfield_help'] = 'Eigenes Profilfeld des Kerns, das das Merkmal der Führungskraft erhält.';
$string['mapping_nomanagerfield'] = 'Keine Zuordnung';
$string['mapping_noprofilefields'] = 'Es gibt noch kein eigenes Profilfeld. Legen Sie unter <a href="{$a}">Profilfelder</a> ein Textfeld „Vorgesetzte(r)“ an, um die Führungskraft zuzuordnen.';
$string['mapping_username'] = 'Anmeldename';
$string['mapping_username_help'] = 'Merkmal, das die Person eindeutig kennzeichnet und zum Anmeldenamen wird, zum Beispiel preferred_username, sub oder eduPersonPrincipalName. Wählen Sie möglichst ein Merkmal, das die Person nicht selbst ändern kann.';
$string['mdlattr'] = 'Abgleichsfeld dieser Website';
$string['mdlattr_help'] = 'Feld der Konten dieser Website, das mit dem Merkmal für den Anmeldenamen verglichen wird, damit bestehende Konten gefunden werden.';
$string['overwritesaml'] = 'Bestehende SAML-Einrichtung';
$string['overwritesaml_label'] = 'Die bestehende Einrichtung von auth_saml2 ersetzen. Die bisherigen Werte werden gesichert und lassen sich wiederherstellen.';
$string['pluginname'] = 'Single-Sign-on-Assistent';
$string['privacy:metadata'] = 'Der Single-Sign-on-Assistent speichert nur Konfiguration. Konten und Profildaten aus dem Single Sign-on speichern der Kern und die Authentifizierungs-Plugins.';
$string['protocol_oidc'] = 'OpenID Connect';
$string['protocol_saml'] = 'SAML 2.0';
$string['redirecturl'] = 'Rücksprungadresse für den Anbieter';
$string['redirecturl_help'] = 'Tragen Sie diese Adresse in der App-Registrierung des Anbieters als Rücksprungadresse (Redirect-URI) ein.';
$string['requireconfirmation'] = 'Bestätigung neuer Konten';
$string['requireconfirmation_help'] = 'Mit Bestätigung sendet der Kern eine E-Mail, bevor ein neues Konto genutzt werden kann und bevor eine Anmeldung mit einem bestehenden Konto gleicher E-Mail-Adresse verknüpft wird. Ohne Bestätigung verknüpft der Kern die erste Anmeldung sofort mit einem bestehenden Konto gleicher E-Mail-Adresse, auch mit Admin-Konten. Behalten Sie die Bestätigung, außer der Anbieter sendet nur bestätigte E-Mail-Adressen Ihrer Organisation.';
$string['requireconfirmation_label'] = 'Neue Konten und Verknüpfungen mit bestehenden Konten per E-Mail bestätigen';
$string['rollback'] = 'Vorherige Einstellungen wiederherstellen';
$string['rollback_confirm'] = 'Die Einstellungen der Authentifizierung vom {$a} wiederherstellen? Aktivierte Anmeldeverfahren, Anmeldeformular, Anmeldehinweis und die vom Assistenten geänderten Einstellungen von auth_saml2 erhalten ihre vorherigen Werte, und der Anbieter des Assistenten wird deaktiviert. Konten bleiben erhalten.';
$string['rollback_done'] = 'Die vorherigen Einstellungen der Authentifizierung sind wiederhergestellt.';
$string['saml2missing_back'] = 'Anderen Anbieter wählen';
$string['saml2missing_intro'] = 'SAML 2.0 braucht das Plugin auth_saml2. Es gehört nicht zum Kern und ist auf dieser Website nicht installiert.';
$string['saml2missing_oidc'] = 'Viele Anbieter (Microsoft Entra ID, Keycloak, ADFS) bieten auch OpenID Connect an, das allein mit dem Kern funktioniert.';
$string['saml2missing_short'] = 'SAML 2.0 braucht das Plugin auth_saml2, das nicht installiert ist. Der Assistent zeigt dann die Schritte zur Installation.';
$string['saml2missing_step1'] = 'Bitten Sie den Betrieb der Website, das Plugin auth_saml2 aus dem Plugin-Verzeichnis zu installieren (Version für dieses Moodle-Release).';
$string['saml2missing_step2'] = 'Schließen Sie die Installation unter Website-Administration > Mitteilungen ab.';
$string['saml2missing_step3'] = 'Öffnen Sie diesen Assistenten erneut und wählen Sie die SAML-Vorlage Ihres Anbieters.';
$string['saml2missing_title'] = 'SAML 2.0 ist noch nicht verfügbar';
$string['savecontinue'] = 'Speichern und weiter';
$string['saved_login'] = 'Die Anmeldeseite ist gespeichert.';
$string['saved_oidc'] = 'Der Anbieter ist gespeichert und auth_oauth2 ist aktiviert.';
$string['saved_saml'] = 'Die SAML-Einstellungen sind gespeichert und auth_saml2 ist aktiviert.';
$string['scopes'] = 'Scopes';
$string['scopes_help'] = 'Bei der Anmeldung angefragte Scopes, durch Leerzeichen getrennt. Standard: openid profile email.';
$string['setinstructions'] = 'Hinweis auf der Anmeldeseite';
$string['setinstructions_help'] = 'Setzt die Einstellung „Anleitung“ der Anmeldeseite des Kerns auf einen Satz, der die Anmeldeschaltfläche nennt.';
$string['setinstructions_label'] = 'Auf die Anmeldeschaltfläche der Organisation hinweisen';
$string['settings_intro'] = 'Öffnen Sie den <a href="{$a}">Single-Sign-on-Assistenten</a>, um einen Identitätsanbieter anzubinden.';
$string['spentityid'] = 'Entity-ID dieser Website';
$string['spentityid_help'] = 'Optional. Leer: auth_saml2 verwendet die Adresse seiner Metadaten als Entity-ID.';
$string['spmetadata'] = 'Metadaten dieser Website';
$string['spmetadata_help'] = 'Geben Sie diese Adresse an den Betrieb des Identitätsanbieters weiter. auth_saml2 stellt dort die Metadaten dieser Website bereit.';
$string['status_mfa_enabled_missing'] = 'Die Mehr-Faktor-Authentifizierung des Kerns ist ausgeschaltet.';
$string['status_mfa_enabled_ok'] = 'Die Mehr-Faktor-Authentifizierung des Kerns ist eingeschaltet.';
$string['status_mfa_privileged_missing'] = 'Im Faktor „Rolle“ sind nicht alle privilegierten Rollen ausgewählt (Admins und jede Rolle mit dem Archetyp Manager). Personen mit diesen Rollen können sich ohne zweiten Faktor anmelden.';
$string['status_mfa_privileged_ok'] = 'Admins und jede Rolle mit dem Archetyp Manager brauchen einen zweiten Faktor (Faktor „Rolle“).';
$string['status_mfa_ssonotfactor_missing'] = 'Anmeldungen per Single Sign-on zählen als Faktor (Faktor „Authentifizierungsart“). Erlauben Sie das nur, wenn der Identitätsanbieter für jedes Konto eine Mehr-Faktor-Authentifizierung erzwingt. Sonst melden sich Admins und Manager mit einem Konto für Single Sign-on ohne zweiten Faktor an, weil der Kern keinen Nachweis des Anbieters prüfen kann.';
$string['status_mfa_ssonotfactor_ok'] = 'Anmeldungen per Single Sign-on ersetzen keinen zweiten Faktor (Faktor „Authentifizierungsart“ ohne oauth2 und saml2).';
$string['status_mfa_strong_missing'] = 'Weder eine Authenticator-App (TOTP) noch ein Sicherheitsschlüssel (WebAuthn) ist aktiviert.';
$string['status_mfa_strong_ok'] = 'Eine Authenticator-App (TOTP) oder ein Sicherheitsschlüssel (WebAuthn) ist aktiviert.';
$string['status_ok'] = 'Erledigt';
$string['status_open'] = 'Offen';
$string['status_warning'] = 'Warnung';
$string['step_connection'] = 'Verbindung';
$string['step_connection_heading_oidc'] = 'OpenID-Connect-Anbieter anbinden';
$string['step_connection_heading_saml'] = 'SAML-2.0-Identitätsanbieter anbinden';
$string['step_connection_intro_oidc'] = 'Registrieren Sie diese Website bei Ihrem Anbieter, tragen Sie die Daten der Registrierung ein und testen Sie die Verbindung. Gespeichert wird erst, wenn der Test gelingt.';
$string['step_connection_intro_saml'] = 'Tragen Sie die Metadaten Ihres Identitätsanbieters ein und testen Sie sie. Geben Sie danach die Metadaten dieser Website an Ihren Identitätsanbieter weiter.';
$string['step_login'] = 'Anmeldeseite';
$string['step_login_heading'] = 'Single Sign-on als Hauptweg der Anmeldung';
$string['step_login_intro'] = 'Wählen Sie, ob die Anmeldeseite zusätzlich das Anmeldeformular zeigt. Die Schaltfläche Ihres Anbieters wird immer angezeigt.';
$string['step_provider'] = 'Anbieter';
$string['step_provider_heading'] = 'Welchen Identitätsanbieter nutzt Ihre Organisation?';
$string['step_provider_intro'] = 'Vorlagen füllen die üblichen Adressen und Namen der Merkmale vor. Im nächsten Schritt können Sie jeden Wert ändern. Empfohlen ist OpenID Connect, weil es allein mit dem Kern funktioniert; wählen Sie SAML 2.0, wenn Ihr Anbieter oder Ihre Föderation es verlangt.';
$string['step_summary'] = 'Zusammenfassung';
$string['step_summary_heading'] = 'Zusammenfassung';
$string['stepperlabel'] = 'Schritte des Assistenten';
$string['stepprogress'] = 'Schritt {$a->current} von {$a->total}: {$a->name}';
$string['stepstate_current'] = 'aktueller Schritt';
$string['stepstate_done'] = 'erledigt';
$string['stepstate_open'] = 'offen';
$string['summary_active'] = 'Schaltfläche auf der Anmeldeseite';
$string['summary_active_no'] = 'noch nicht sichtbar';
$string['summary_active_yes'] = 'sichtbar';
$string['summary_button'] = 'Name der Schaltfläche';
$string['summary_emergency'] = 'Notfallzugang';
$string['summary_emergency_cli'] = 'Nur mit dem Befehl php admin/cli/cfg.php --name=showloginform --set=1';
$string['summary_loginmode'] = 'Anmeldeseite';
$string['summary_mfa'] = 'Mehr-Faktor-Authentifizierung für privilegierte Rollen';
$string['summary_mfa_link'] = 'Einstellungen der Mehr-Faktor-Authentifizierung öffnen';
$string['summary_mfa_missing'] = 'Die Mehr-Faktor-Authentifizierung des Kerns (tool_mfa) ist nicht installiert.';
$string['summary_mfa_note'] = 'Der Assistent prüft nur die Einstellungen des Kerns. Richten Sie die Faktoren in der Mehr-Faktor-Authentifizierung des Kerns ein.';
$string['summary_protocol'] = 'Protokoll';
$string['summary_provider'] = 'Anbieter';
$string['summary_settings'] = 'Einstellungen';
$string['summary_warn_alternateloginurl'] = 'Die Einstellung „Alternative Anmeldeseite“ des Kerns ist gesetzt. Die Anmeldeseite des Kerns mit der Schaltfläche wird dann nicht angezeigt.';
$string['summary_warn_emaillink'] = 'Der Anbieter verknüpft Anmeldungen ohne Bestätigung über die E-Mail-Adresse: Die erste Anmeldung per Single Sign-on wird sofort mit einem bestehenden Konto gleicher E-Mail-Adresse verknüpft, auch mit Admin-Konten. Führen Sie Admin-Konten mit E-Mail-Adressen außerhalb der Domains des Anbieters, oder schalten Sie die Bestätigung ein.';
$string['summary_warn_guestlogin'] = 'Die Anmeldeseite zeigt weiter die Schaltfläche für den Gastzugang. Schalten Sie sie unter Authentifizierung verwalten aus, wenn keine Gäste gewünscht sind.';
$string['summary_warn_manualaccounts'] = '{$a} Konten außer Admins haben noch ein Passwort dieser Website (Authentifizierung „Manuelle Konten“). „Nur Single Sign-on“ blendet das Formular nur aus, sie können sich also weiter mit dem Passwort anmelden. Stellen Sie sie auf die Authentifizierung des Anbieters um oder sperren Sie sie.';
$string['summary_warn_nodomains'] = 'Neue Konten brauchen keine Bestätigung, und keine Domain ist eingeschränkt. Stellen Sie sicher, dass der Anbieter nur Konten Ihrer Organisation bedient.';
$string['summary_warn_noemergency'] = 'Nur Single Sign-on ohne Notfallzugang: Admins können das Anmeldeformular nur über die Kommandozeile wieder anzeigen.';
$string['summary_warn_samlemail'] = 'auth_saml2 findet bestehende Konten über die E-Mail-Adresse (Vergleichsfeld). Wer beim Identitätsanbieter eine E-Mail-Adresse setzen kann, meldet sich mit dem Konto dieser Adresse an, auch mit Admin-Konten. Wählen Sie besser den Anmeldenamen oder die ID-Nummer als Vergleichsfeld.';
$string['summary_warn_selfregistration'] = 'Die Selbstregistrierung ist aktiv. Die Anmeldeseite bietet weiter an, ein neues Konto anzulegen, und solche Konten können sich nur über den Notfallzugang anmelden. Schalten Sie die Selbstregistrierung unter Authentifizierung verwalten aus.';
$string['summary_warnings'] = 'Bitte prüfen';
$string['template'] = 'Vorlage';
$string['template_adfs'] = 'Active Directory Federation Services (ADFS)';
$string['template_entra'] = 'Microsoft Entra ID';
$string['template_google'] = 'Google Workspace';
$string['template_help'] = 'Die Vorlage legt das Protokoll fest und füllt die üblichen Adressen und Namen der Merkmale des Anbieters vor.';
$string['template_keycloak'] = 'Keycloak';
$string['template_oidc'] = 'Anderer OpenID-Connect-Anbieter';
$string['template_saml'] = 'Anderer SAML-2.0-Identitätsanbieter';
$string['template_shibboleth'] = 'Shibboleth oder DFN-AAI';
$string['test_blocked'] = 'Die Adresse ist durch die Sicherheitseinstellungen dieser Website gesperrt (gesperrte Hosts oder erlaubte Ports für cURL). Interne Adressen sind erst erreichbar, wenn der Betrieb der Website sie freigibt.';
$string['test_claims_count'] = '{$a->found} von {$a->total}: {$a->names}';
$string['test_clientok'] = 'Der Anbieter hat geantwortet und Client-ID und Schlüssel akzeptiert.';
$string['test_clientunverified'] = 'Der Anbieter hat geantwortet. Client-ID und Schlüssel ließen sich ohne Anmeldung nicht prüfen, weil der Anbieter diese Prüfung nicht anbietet. Testen Sie nach dem Speichern mit einer Anmeldung.';
$string['test_detail_certificate'] = 'Signaturzertifikat';
$string['test_detail_claims'] = 'Zugeordnete Merkmale, die der Anbieter nennt';
$string['test_detail_endpoints'] = 'Endpunkte';
$string['test_detail_entityid'] = 'Entity-ID';
$string['test_detail_issuer'] = 'Aussteller';
$string['test_detail_pkce'] = 'PKCE vom Anbieter angeboten';
$string['test_detail_sso'] = 'Single-Sign-on-Adressen';
$string['test_endpointchanged'] = 'Der Anbieter hat geantwortet. Der gespeicherte Schlüssel wurde nicht gesendet, weil der Token-Endpunkt von dem für diesen Anbieter gespeicherten abweicht. Geben Sie den Schlüssel erneut ein, um den Client zu testen.';
$string['test_endpoints_count'] = '{$a} gefunden';
$string['test_endpoints_ok'] = 'Autorisierung, Token und Benutzerinformationen gefunden';
$string['test_httperror'] = 'Der Anbieter hat mit einem Fehler geantwortet. Prüfen Sie die Adresse.';
$string['test_insecureendpoint'] = 'Der Anbieter hat geantwortet. Client-ID und Schlüssel wurden nicht geprüft und der Schlüssel nicht gesendet, weil der Token-Endpunkt kein https nutzt. Nutzen Sie außerhalb eines Tests für jeden Anbieter https.';
$string['test_invalidclient'] = 'Der Anbieter kennt diese Client-ID nicht, oder der Schlüssel ist falsch. Kopieren Sie beide erneut aus der App-Registrierung.';
$string['test_invalidjson'] = 'Die Adresse lieferte kein Discovery-Dokument. Prüfen Sie, ob es die Adresse des Ausstellers ist.';
$string['test_invalidurl'] = 'Die Adresse ist ungültig. Geben Sie eine vollständige Adresse ein, die mit https:// beginnt.';
$string['test_invalidxml'] = 'Die Metadaten sind kein gültiges XML oder enthalten eine Dokumenttyp-Deklaration, die aus Sicherheitsgründen nicht angenommen wird.';
$string['test_missingendpoint'] = 'Im Discovery-Dokument fehlt {$a->endpoint}. Der Kern braucht ihn für die Anmeldung.';
$string['test_noidp'] = 'Die Metadaten enthalten keinen Identitätsanbieter mit einer Single-Sign-on-Adresse.';
$string['test_oidcok'] = 'Der Anbieter hat geantwortet und bietet alle Endpunkte für die Anmeldung.';
$string['test_samlok'] = 'Die Metadaten des Identitätsanbieters sind gültig.';
$string['test_title_failed'] = 'Verbindung fehlgeschlagen';
$string['test_title_ok'] = 'Verbindung erfolgreich';
$string['test_unreachable'] = 'Der Anbieter war nicht rechtzeitig erreichbar. Prüfen Sie die Adresse und die Netzwerkverbindung der Website.';
$string['test_warn_certificate'] = 'Die Metadaten enthalten kein Signaturzertifikat. Ohne es kann auth_saml2 keine Signaturen prüfen.';
$string['test_warn_claims'] = 'Der Anbieter nennt diese Merkmale nicht: {$a}. Prüfen Sie die Namen oder ergänzen Sie sie beim Anbieter.';
$string['test_warn_expired'] = 'Die Metadaten sind abgelaufen (validUntil). Fordern Sie aktuelle Metadaten an.';
$string['test_warn_http'] = 'Die Adresse verwendet kein https. Nutzen Sie außerhalb von Tests für jeden Anbieter https.';
$string['test_warn_issuer'] = 'Der Aussteller im Discovery-Dokument weicht von der eingegebenen Adresse ab. Verwenden Sie die Adresse des Ausstellers.';
$string['testconnection'] = 'Verbindung testen';
$string['testing'] = 'Die Verbindung zum Anbieter wird geprüft';
$string['testresult'] = 'Ergebnis des Verbindungstests';
$string['wantassertionssigned'] = 'Signierte Assertions';
$string['wantassertionssigned_help'] = 'auth_saml2 lehnt dann Assertions ohne gültige Signatur des Identitätsanbieters ab.';
$string['wantassertionssigned_label'] = 'Nur signierte Assertions annehmen';
$string['wizard'] = 'Single-Sign-on-Assistent';
