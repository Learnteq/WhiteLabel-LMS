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
 * English language strings of local_ltqsso.
 *
 * @package    local_ltqsso
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['alloweddomains'] = 'Allowed e-mail domains';
$string['alloweddomains_help'] = 'Only accounts with an e-mail address of these domains can log in, separated by commas, for example example.org. Required for providers that serve every account in the world, such as Google.';
$string['autocreate'] = 'New accounts';
$string['autocreate_label'] = 'Create an account at the first login';
$string['buttonname'] = 'Name of the login button';
$string['buttonname_help'] = 'Text of the button on the login page, for example "Staff account". Use the name your users know, not a technical name.';
$string['clientid'] = 'Client ID';
$string['clientid_help'] = 'Identifier of this site in the provider. In Microsoft Entra ID it is called "Application (client) ID".';
$string['clientsecret'] = 'Client secret';
$string['clientsecret_help'] = 'Secret of the client from the provider. It is stored by the OAuth 2 services of the core, sent only to the provider and never shown again. Leave the field empty to keep the stored secret.';
$string['clientsecret_unchanged'] = 'Stored, leave empty to keep it';
$string['connection'] = 'Connection to the identity provider';
$string['emailverified'] = 'Verified e-mail addresses';
$string['emailverified_help'] = 'Without confirmation the core links the first login through single sign-on to an existing account of this site with the same e-mail address, without asking, also to admin accounts. Switch the confirmation off only if nobody can choose or change the e-mail address in the provider and the provider only serves accounts of your organisation.';
$string['emailverified_label'] = 'The provider only sends verified e-mail addresses of our organisation';
$string['emergencyaccess'] = 'Emergency access';
$string['emergencyaccess_help'] = 'If the login page shows single sign-on only, the page /local/ltqsso/emergency.php shows the login form of the core. It is meant for admins. "Single sign-on only" only hides the form: every account with a password of this site can still log in on this page and on /login/index.php, and lockout and password rules of the core apply to all of them. The page also works when the feature is switched off. After a failed attempt open the address again. Without the page the login form comes back with the command php admin/cli/cfg.php --name=showloginform --set=1.';
$string['emergencyaccess_label'] = 'Keep the login form with password on a separate page (for admins)';
$string['emergencydisabled'] = 'The emergency access is switched off. Ask the operation of the site to show the login form again.';
$string['emergencyinfo'] = 'Emergency access: log in with the password of your account on this site, for example as admin. Everybody else uses the button of the organisation on the login page. After a failed attempt, open this address again.';
$string['emergencytitle'] = 'Emergency access';
$string['emergencyurl'] = 'Address of the emergency access';
$string['error_claim'] = 'Use plain text without HTML, at most 255 characters.';
$string['error_discoveryfailed'] = 'The provider could not be saved: the core could not read the endpoints from the discovery document. The previous settings of the provider are kept. Run the connection test and check the address.';
$string['error_domainrequired'] = 'This provider serves accounts of every organisation. Enter at least one allowed domain.';
$string['error_emailverified'] = 'Confirm that the provider only sends verified e-mail addresses of your organisation, or switch the confirmation on.';
$string['error_logourl'] = 'Use an address of this site (logo in the theme or in the files of the site), so that the login page loads no external resources.';
$string['error_managerfield'] = 'Choose the profile field that receives the manager attribute.';
$string['error_metadata'] = 'Enter the address of the metadata (https) or paste the metadata XML.';
$string['error_nosso'] = 'Single sign-on only is possible after a provider is active on the login page. Otherwise nobody could log in.';
$string['error_notsaved'] = 'Nothing was saved, because the connection test failed. Correct the entries and try again.';
$string['error_overwritesaml'] = 'auth_saml2 is already configured. Confirm that the assistant replaces this configuration.';
$string['error_saml2missing'] = 'The plugin auth_saml2 is not installed.';
$string['error_samlsetting'] = 'auth_saml2 did not accept the setting {$a->name}: {$a->message}';
$string['error_secretforurl'] = 'The address of the provider changed. Enter the client secret again; the stored secret is only used for the saved address.';
$string['error_url'] = 'Enter a complete address starting with https://.';
$string['eventconfigurationrolledback'] = 'Single sign-on settings restored';
$string['eventconfigurationupdated'] = 'Single sign-on configuration changed';
$string['feature_sso'] = 'Single sign-on assistant';
$string['feature_sso_desc'] = 'Assistant for single sign-on with OpenID Connect (core) and SAML 2.0 (plugin auth_saml2): connection test, attribute mapping, login page with emergency access and status of the multi-factor authentication.';
$string['featuredisabled'] = 'The single sign-on assistant is switched off';
$string['featuredisabled_desc'] = 'The feature "Single sign-on assistant" is switched off in the control console. Existing single sign-on settings stay active. The previous settings can still be restored.';
$string['finish'] = 'Finish';
$string['finished'] = 'The assistant is finished. You can change the settings at any time here.';
$string['idpmetadata'] = 'Metadata of the identity provider';
$string['idpmetadata_help'] = 'Address of the metadata of your identity provider (https) or the metadata as XML. For federations such as DFN-AAI use the metadata of your own identity provider, not of the whole federation.';
$string['instructions_text'] = 'Log in with the account of your organisation: choose "{$a}".';
$string['issuerurl'] = 'Issuer or discovery address';
$string['issuerurl_help'] = 'Address of the issuer, for example https://sso.example.org/realms/staff. The address of the discovery document ending with /.well-known/openid-configuration also works. The core reads all endpoints from it.';
$string['loginmode'] = 'Login page';
$string['loginmode_both'] = 'Single sign-on and login form';
$string['loginmode_help'] = 'With "Single sign-on only" the core hides the login form (setting "Display manual login form"). The button of the provider stays. This only changes the display: accounts with a password of this site can still log in through the emergency access. Self-registration and guest access are separate settings of the core; the summary warns about them.';
$string['loginmode_ssoonly'] = 'Single sign-on only, login form on the emergency page';
$string['logourl'] = 'Logo of the button';
$string['logourl_help'] = 'Optional address of a small image on this site. Images of other sites are not allowed, because the login page loads no external resources.';
$string['mapping'] = 'Attribute mapping';
$string['mapping_department'] = 'Organisational unit (department)';
$string['mapping_department_help'] = 'Attribute for the field "Department" of the profile, for example department or ou. Empty: not mapped.';
$string['mapping_email'] = 'E-mail address';
$string['mapping_email_help'] = 'Attribute with the e-mail address, for example email or mail.';
$string['mapping_entra_note'] = 'Microsoft Entra ID: the core reads the attributes from the user information endpoint of the provider, which sends only sub, name, given_name, family_name and email. Every account needs an e-mail address (attribute mail); accounts without it cannot log in. The username uses sub, the stable identifier of the person for this app, because the e-mail address can change.';
$string['mapping_firstname'] = 'First name';
$string['mapping_firstname_help'] = 'Attribute with the first name, for example given_name or givenName.';
$string['mapping_intro'] = 'Name the attributes that your provider sends. They are updated at every login.';
$string['mapping_lastname'] = 'Last name';
$string['mapping_lastname_help'] = 'Attribute with the last name, for example family_name or sn.';
$string['mapping_manager'] = 'Manager';
$string['mapping_manager_help'] = 'Attribute with the manager of the person, for example manager. It is stored in the chosen profile field. Roles of managers are not derived from it (team view with its own approval).';
$string['mapping_managerfield'] = 'Profile field for the manager';
$string['mapping_managerfield_help'] = 'Custom profile field of the core that receives the manager attribute.';
$string['mapping_nomanagerfield'] = 'Not mapped';
$string['mapping_noprofilefields'] = 'There is no custom profile field yet. Create a text field "Manager" in <a href="{$a}">User profile fields</a> to map the manager.';
$string['mapping_username'] = 'Username';
$string['mapping_username_help'] = 'Attribute that identifies the person and becomes the username, for example preferred_username, sub or eduPersonPrincipalName. Prefer an attribute that cannot be changed by the person.';
$string['mdlattr'] = 'Matching field of this site';
$string['mdlattr_help'] = 'Field of the accounts of this site that is compared with the username attribute, so that existing accounts are found.';
$string['overwritesaml'] = 'Existing SAML configuration';
$string['overwritesaml_label'] = 'Replace the existing configuration of auth_saml2. The previous values are backed up and can be restored.';
$string['pluginname'] = 'Single sign-on assistant';
$string['privacy:metadata'] = 'The single sign-on assistant stores only configuration. Accounts and profile data from single sign-on are stored by the core and by the authentication plugins.';
$string['protocol_oidc'] = 'OpenID Connect';
$string['protocol_saml'] = 'SAML 2.0';
$string['redirecturl'] = 'Redirect address for the provider';
$string['redirecturl_help'] = 'Enter this address in the app registration of the provider as redirect address.';
$string['requireconfirmation'] = 'Confirmation of new accounts';
$string['requireconfirmation_help'] = 'With confirmation the core sends an e-mail before a new account can be used and before a login is linked to an existing account with the same e-mail address. Without confirmation the core links the first login at once to an existing account with the same e-mail address, also to admin accounts. Keep the confirmation unless the provider only sends verified e-mail addresses of your organisation.';
$string['requireconfirmation_label'] = 'Confirm new accounts and links to existing accounts by e-mail';
$string['rollback'] = 'Restore previous settings';
$string['rollback_confirm'] = 'Restore the authentication settings from {$a}? Enabled authentication methods, login form, login instructions and the settings of auth_saml2 changed by the assistant return to their previous values, and the provider of the assistant is disabled. Accounts stay.';
$string['rollback_done'] = 'The previous authentication settings are restored.';
$string['saml2missing_back'] = 'Choose another provider';
$string['saml2missing_intro'] = 'SAML 2.0 needs the plugin auth_saml2, which is not part of the core and is not installed on this site.';
$string['saml2missing_oidc'] = 'Many providers (Microsoft Entra ID, Keycloak, ADFS) also offer OpenID Connect, which works with the core alone.';
$string['saml2missing_short'] = 'SAML 2.0 needs the plugin auth_saml2, which is not installed. The assistant then shows the installation steps.';
$string['saml2missing_step1'] = 'Ask the operation of the site to install the plugin auth_saml2 from the plugin directory (version for this Moodle release).';
$string['saml2missing_step2'] = 'Complete the installation under Site administration > Notifications.';
$string['saml2missing_step3'] = 'Open this assistant again and choose the SAML template of your provider.';
$string['saml2missing_title'] = 'SAML 2.0 is not available yet';
$string['savecontinue'] = 'Save and continue';
$string['saved_login'] = 'The login page is saved.';
$string['saved_oidc'] = 'The provider is saved and auth_oauth2 is enabled.';
$string['saved_saml'] = 'The SAML settings are saved and auth_saml2 is enabled.';
$string['scopes'] = 'Scopes';
$string['scopes_help'] = 'Scopes requested at login, separated by spaces. Default: openid profile email.';
$string['setinstructions'] = 'Instructions on the login page';
$string['setinstructions_help'] = 'Sets the setting "Instructions" of the login page of the core to a sentence that names the login button.';
$string['setinstructions_label'] = 'Point to the login button of the organisation';
$string['settings_intro'] = 'Open the <a href="{$a}">single sign-on assistant</a> to connect an identity provider.';
$string['spentityid'] = 'Entity ID of this site';
$string['spentityid_help'] = 'Optional. Empty: auth_saml2 uses the address of its metadata as entity ID.';
$string['spmetadata'] = 'Metadata of this site';
$string['spmetadata_help'] = 'Give this address to the operation of the identity provider. auth_saml2 serves the metadata of this site there.';
$string['status_mfa_enabled_missing'] = 'Multi-factor authentication of the core is switched off.';
$string['status_mfa_enabled_ok'] = 'Multi-factor authentication of the core is switched on.';
$string['status_mfa_privileged_missing'] = 'Not all privileged roles are selected in the factor "Role" (admins and every role with the archetype manager). Persons with these roles can log in without a second factor.';
$string['status_mfa_privileged_ok'] = 'Admins and every role with the archetype manager need a second factor (factor "Role").';
$string['status_mfa_ssonotfactor_missing'] = 'Logins through single sign-on count as a factor (factor "Authentication type"). Allow this only if the identity provider enforces multi-factor authentication for every account. Otherwise admins and managers with a single sign-on account log in without a second factor, because the core cannot check a proof of the provider.';
$string['status_mfa_ssonotfactor_ok'] = 'Logins through single sign-on do not replace a second factor (factor "Authentication type" without oauth2 and saml2).';
$string['status_mfa_strong_missing'] = 'Neither an authenticator app (TOTP) nor a security key (WebAuthn) is enabled.';
$string['status_mfa_strong_ok'] = 'An authenticator app (TOTP) or a security key (WebAuthn) is enabled.';
$string['status_ok'] = 'Done';
$string['status_open'] = 'Open';
$string['status_warning'] = 'Warning';
$string['step_connection'] = 'Connection';
$string['step_connection_heading_oidc'] = 'Connect the OpenID Connect provider';
$string['step_connection_heading_saml'] = 'Connect the SAML 2.0 identity provider';
$string['step_connection_intro_oidc'] = 'Register this site in your provider, enter the data of the registration and test the connection. Nothing is saved before the test succeeds.';
$string['step_connection_intro_saml'] = 'Enter the metadata of your identity provider and test them. Then give the metadata of this site to your identity provider.';
$string['step_login'] = 'Login page';
$string['step_login_heading'] = 'Single sign-on as the main way to log in';
$string['step_login_intro'] = 'Choose whether the login page also shows the login form. The button of your provider is always shown.';
$string['step_provider'] = 'Provider';
$string['step_provider_heading'] = 'Which identity provider does your organisation use?';
$string['step_provider_intro'] = 'Templates prefill the usual addresses and attribute names. You can change every value in the next step. OpenID Connect is recommended, because it works with the core alone; choose SAML 2.0 if your provider or federation needs it.';
$string['step_summary'] = 'Summary';
$string['step_summary_heading'] = 'Summary';
$string['stepperlabel'] = 'Steps of the assistant';
$string['stepprogress'] = 'Step {$a->current} of {$a->total}: {$a->name}';
$string['stepstate_current'] = 'current step';
$string['stepstate_done'] = 'done';
$string['stepstate_open'] = 'open';
$string['summary_active'] = 'Button on the login page';
$string['summary_active_no'] = 'not shown yet';
$string['summary_active_yes'] = 'shown';
$string['summary_button'] = 'Name of the button';
$string['summary_emergency'] = 'Emergency access';
$string['summary_emergency_cli'] = 'Only with the command php admin/cli/cfg.php --name=showloginform --set=1';
$string['summary_loginmode'] = 'Login page';
$string['summary_mfa'] = 'Multi-factor authentication for privileged roles';
$string['summary_mfa_link'] = 'Open the settings of the multi-factor authentication';
$string['summary_mfa_missing'] = 'The multi-factor authentication of the core (tool_mfa) is not installed.';
$string['summary_mfa_note'] = 'The assistant only checks the settings of the core. Configure the factors in the multi-factor authentication of the core.';
$string['summary_protocol'] = 'Protocol';
$string['summary_provider'] = 'Provider';
$string['summary_settings'] = 'Settings';
$string['summary_warn_alternateloginurl'] = 'The setting "Alternate login URL" of the core is set. The login page of the core with the button is then not shown.';
$string['summary_warn_emaillink'] = 'The provider links logins by e-mail address without confirmation: the first login through single sign-on is linked at once to an existing account with the same e-mail address, also to admin accounts. Keep admin accounts on e-mail addresses outside of the domains of the provider, or switch the confirmation on.';
$string['summary_warn_guestlogin'] = 'The login page still shows the button for guest access. Switch it off under Manage authentication if guests are not wanted.';
$string['summary_warn_manualaccounts'] = '{$a} accounts other than admins still have a password of this site (authentication "Manual accounts"). "Single sign-on only" only hides the form, so they can still log in with the password. Change them to the authentication of the provider or suspend them.';
$string['summary_warn_nodomains'] = 'New accounts need no confirmation and no domain is restricted. Make sure that the provider only serves accounts of your organisation.';
$string['summary_warn_noemergency'] = 'Single sign-on only without emergency access: admins can only show the login form again with the command line.';
$string['summary_warn_samlemail'] = 'auth_saml2 finds existing accounts by the e-mail address (matching field). Whoever can set an e-mail address in the identity provider logs in to the account with this address, also to admin accounts. Prefer the username or the ID number as matching field.';
$string['summary_warn_selfregistration'] = 'Self-registration is enabled. The login page still offers to create a new account, and such accounts can only log in through the emergency access. Switch self-registration off under Manage authentication.';
$string['summary_warnings'] = 'Please check';
$string['template'] = 'Template';
$string['template_adfs'] = 'Active Directory Federation Services (ADFS)';
$string['template_entra'] = 'Microsoft Entra ID';
$string['template_google'] = 'Google Workspace';
$string['template_help'] = 'The template decides the protocol and prefills the usual addresses and attribute names of the provider.';
$string['template_keycloak'] = 'Keycloak';
$string['template_oidc'] = 'Other OpenID Connect provider';
$string['template_saml'] = 'Other SAML 2.0 identity provider';
$string['template_shibboleth'] = 'Shibboleth or DFN-AAI';
$string['test_blocked'] = 'The address is blocked by the security settings of this site (blocked hosts or allowed ports for cURL). Internal addresses are only reachable after the operation of the site allows them.';
$string['test_claims_count'] = '{$a->found} of {$a->total}: {$a->names}';
$string['test_clientok'] = 'The provider answered and accepted the client ID and the secret.';
$string['test_clientunverified'] = 'The provider answered. Client ID and secret could not be checked without a login, because the provider does not offer this check. Test with a login after saving.';
$string['test_detail_certificate'] = 'Signing certificate';
$string['test_detail_claims'] = 'Mapped attributes named by the provider';
$string['test_detail_endpoints'] = 'Endpoints';
$string['test_detail_entityid'] = 'Entity ID';
$string['test_detail_issuer'] = 'Issuer';
$string['test_detail_pkce'] = 'PKCE offered by the provider';
$string['test_detail_sso'] = 'Single sign-on addresses';
$string['test_endpointchanged'] = 'The provider answered. The stored secret was not sent, because the token endpoint differs from the one saved for this provider. Enter the secret again to test the client.';
$string['test_endpoints_count'] = '{$a} found';
$string['test_endpoints_ok'] = 'authorisation, token and user information found';
$string['test_httperror'] = 'The provider answered with an error. Check the address.';
$string['test_insecureendpoint'] = 'The provider answered. Client ID and secret were not checked and the secret was not sent, because the token endpoint does not use https. Use https for every provider outside of a test.';
$string['test_invalidclient'] = 'The provider does not know this client ID or the secret is wrong. Copy both again from the app registration.';
$string['test_invalidjson'] = 'The address did not return a discovery document. Check that it is the address of the issuer.';
$string['test_invalidurl'] = 'The address is not valid. Enter a complete address starting with https://.';
$string['test_invalidxml'] = 'The metadata are not valid XML, or they contain a document type declaration, which is not accepted for security reasons.';
$string['test_missingendpoint'] = 'The discovery document has no {$a->endpoint}. The core needs it for the login.';
$string['test_noidp'] = 'The metadata contain no identity provider with a single sign-on address.';
$string['test_oidcok'] = 'The provider answered and offers all endpoints for the login.';
$string['test_samlok'] = 'The metadata of the identity provider are valid.';
$string['test_title_failed'] = 'Connection failed';
$string['test_title_ok'] = 'Connection successful';
$string['test_unreachable'] = 'The provider could not be reached in time. Check the address and the network connection of the site.';
$string['test_warn_certificate'] = 'The metadata contain no signing certificate. auth_saml2 cannot check signatures without it.';
$string['test_warn_claims'] = 'The provider does not name these attributes: {$a}. Check the names or add them in the provider.';
$string['test_warn_expired'] = 'The metadata are expired (validUntil). Ask for current metadata.';
$string['test_warn_http'] = 'The address does not use https. Use https for every provider outside of a test.';
$string['test_warn_issuer'] = 'The issuer in the discovery document differs from the address entered. Use the address of the issuer.';
$string['testconnection'] = 'Test connection';
$string['testing'] = 'Testing the connection to the provider';
$string['testresult'] = 'Result of the connection test';
$string['wantassertionssigned'] = 'Signed assertions';
$string['wantassertionssigned_help'] = 'auth_saml2 then rejects assertions without a valid signature of the identity provider.';
$string['wantassertionssigned_label'] = 'Accept only signed assertions';
$string['wizard'] = 'Single sign-on assistant';
