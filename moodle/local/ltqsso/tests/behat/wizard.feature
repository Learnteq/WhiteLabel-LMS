@local @local_ltqsso
Feature: Single sign-on assistant
  In order to let people log in with the account of their organisation
  As an admin
  I need an assistant that tests the connection, sets single sign-on as the main way and can restore the previous settings

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: A blocked address is reported and nothing is saved
    Given the following config values are set as admin:
      | curlsecurityblockedhosts | 127.0.0.0/8 |
      | curlsecurityallowedport  | 443         |
    And I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    And I should see "Which identity provider does your organisation use?" in the "region-main" "region"
    And I set the field "Keycloak (OpenID Connect)" to "1"
    And I click on "Continue" "button" in the "region-main" "region"
    And I should see "Connect the OpenID Connect provider" in the "region-main" "region"
    And the field "Name of the login button" matches value "Keycloak"
    And the field "Username" matches value "preferred_username"
    And I set the following fields to these values:
      | Name of the login button     | Staff account                     |
      | Issuer or discovery address  | http://127.0.0.1:8099/realms/staff |
      | Client ID                    | lms                               |
      | Client secret                | not-a-real-secret                 |
    When I click on "Test connection" "button" in the "region-main" "region"
    Then I should see "Connection failed" in the "#local-ltqsso-result" "css_element"
    And I should see "blocked by the security settings of this site" in the "#local-ltqsso-result" "css_element"
    And I should not see "not-a-real-secret" in the "region-main" "region"
    And I set the field "Client secret" to "not-a-real-secret"
    And I click on "Save and continue" "button" in the "region-main" "region"
    And I should see "Nothing was saved" in the "region-main" "region"
    And I am on the "local_ltqsso > Assistant" page
    And I should see "Connect the OpenID Connect provider" in the "region-main" "region"

  Scenario: Invalid entries are rejected by the form
    Given I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    And I set the field "Google Workspace (OpenID Connect)" to "1"
    And I click on "Continue" "button" in the "region-main" "region"
    And I set the following fields to these values:
      | Issuer or discovery address | accounts.google.com |
      | Client ID                   | lms                 |
      | Client secret               | value               |
      | Logo of the button          | https://cdn.example.org/logo.png |
    When I click on "Save and continue" "button" in the "region-main" "region"
    Then I should see "Enter a complete address starting with https://." in the "region-main" "region"
    And I should see "Enter at least one allowed domain." in the "region-main" "region"
    And I should see "Use an address of this site" in the "region-main" "region"

  Scenario: Single sign-on only hides the login form, admins use the emergency access, and the previous settings return
    Given the ltq sso provider "Staff account" is configured
    And the following config values are set as admin:
      | registerauth | email |
    And I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    And I should see "Single sign-on as the main way to log in" in the "region-main" "region"
    And I set the field "Single sign-on only, login form on the emergency page" to "1"
    And I set the field "Instructions on the login page" to "1"
    When I click on "Save and continue" "button" in the "region-main" "region"
    Then I should see "The login page is saved." in the "page-content" "region"
    And I should see "shown" in the "region-main" "region"
    And I should see "/local/ltqsso/emergency.php" in the "region-main" "region"
    And I should see "Self-registration is enabled." in the ".local-ltqsso-summary .alert-warning" "css_element"
    And I should see "accounts other than admins still have a password of this site" in the ".local-ltqsso-summary .alert-warning" "css_element"
    And I should not see "linked at once to an existing account" in the ".local-ltqsso-summary" "css_element"
    And the ltq sso login form of the core should be hidden
    And I log out
    And I am on site homepage
    And I visit "/login/index.php"
    And I should see "Staff account" in the ".login-identityproviders" "css_element"
    And I should see "choose \"Staff account\"" in the "page" "region"
    And "#login" "css_element" should not exist
    And I am on the "local_ltqsso > Emergency access" page
    And I should see "Emergency access: log in with the password" in the "page" "region"
    And I set the following fields to these values:
      | Username | admin |
      | Password | admin |
    And I click on "Log in" "button" in the "#login" "css_element"
    And I am on the "summary" "local_ltqsso > Step" page
    And I click on "Restore previous settings" "link" in the "region-main" "region"
    And I click on "Continue" "button" in the "region-main" "region"
    And I should see "The previous authentication settings are restored." in the "page-content" "region"
    And the ltq sso login form of the core should be shown
    And I log out
    And I visit "/login/index.php"
    And "#login" "css_element" should exist
    And I should not see "Staff account" in the "page" "region"

  Scenario: Single sign-on only is refused without an active provider
    Given I log in as "admin"
    And I am on the "login" "local_ltqsso > Step" page
    Then I should see "Which identity provider does your organisation use?" in the "region-main" "region"
    And the ltq sso login form of the core should be shown

  Scenario: SAML 2.0 without auth_saml2 shows the installation steps
    Given I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    And I set the field "Shibboleth or DFN-AAI (SAML 2.0)" to "1"
    When I click on "Continue" "button" in the "region-main" "region"
    Then I should see "SAML 2.0 is not available yet" in the "region-main" "region"
    And I should see "auth_saml2" in the "region-main" "region"
    And I click on "Choose another provider" "link" in the "region-main" "region"
    And I should see "Which identity provider does your organisation use?" in the "region-main" "region"

  Scenario: The assistant is switched off with the feature and closed to managers
    Given the ltq sso feature is switched off
    And I log in as "admin"
    When I am on the "local_ltqsso > Assistant" page
    Then I should see "The single sign-on assistant is switched off" in the "region-main" "region"
    And I log out
    And I log in as "manager1"
    And opening the ltq sso assistant should be denied

  Scenario: The emergency access is only offered while the login page shows single sign-on only
    When I am on the "local_ltqsso > Emergency access" page
    Then "#login" "css_element" should exist
    And I should not see "Emergency access: log in with the password" in the "page" "region"
