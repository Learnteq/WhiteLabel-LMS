@local @local_ltqsso @javascript @accessibility
Feature: Accessibility of the single sign-on assistant
  In order to set up single sign-on with assistive technology and the keyboard
  As an admin
  I need pages and the result dialogue of the assistant that meet the accessibility standards

  Scenario: Every step and the result dialogue meet the standards
    Given the following config values are set as admin:
      | curlsecurityblockedhosts | 127.0.0.0/8 |
      | curlsecurityallowedport  | 443         |
    And I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Keycloak (OpenID Connect)" to "1"
    And I click on "Continue" "button" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the following fields to these values:
      | Issuer or discovery address | http://127.0.0.1:8099/realms/staff |
      | Client ID                   | lms                               |
    When I click on "Test connection" "button" in the "region-main" "region"
    Then I should see "Connection failed" in the "Result of the connection test" "dialogue"
    And the "Result of the connection test" "dialogue" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I click on "Close" "button" in the "Result of the connection test" "dialogue"
    And I wait until ".modal-backdrop.show" "css_element" does not exist
    And I should see "Connection failed" in the "#local-ltqsso-result" "css_element"
    And I change the viewport size to "320x800"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario: Login step, summary and emergency access meet the standards
    Given the ltq sso provider "Staff account" is configured
    And I log in as "admin"
    And I am on the "login" "local_ltqsso > Step" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Single sign-on only, login form on the emergency page" to "1"
    And I click on "Save and continue" "button" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    When I am on the "local_ltqsso > Emergency access" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: The steps meet the standards with theme_ltq in <mode> mode
    Given the following config values are set as admin:
      | curlsecurityblockedhosts | 127.0.0.0/8 |
      | curlsecurityallowedport  | 443         |
    And the ltq sso provider "Staff account" is configured
    And the ltq sso site uses the ltq theme in "<mode>" mode for "admin"
    And I log in as "admin"
    When I am on the "connection" "local_ltqsso > Step" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I click on "Test connection" "button" in the "region-main" "region"
    And I should see "Connection failed" in the "Result of the connection test" "dialogue"
    And the "Result of the connection test" "dialogue" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I click on "Close" "button" in the "Result of the connection test" "dialogue"
    And I am on the "summary" "local_ltqsso > Step" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
