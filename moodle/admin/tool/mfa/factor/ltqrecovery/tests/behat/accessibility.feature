@tool @tool_mfa @factor_ltqrecovery @javascript @accessibility
Feature: Accessibility of the recovery codes
  In order to use recovery codes with assistive technology and the keyboard
  As a person with multi-factor authentication
  I need the sign-in with a code, the page of the codes and the one-time display to meet the accessibility standards

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | learner  | Lea       | Learner  | learner@example.com |
    And the following config values are set as admin:
      | enabled      | 1                | tool_mfa |
      | factor_order | totp,ltqrecovery | tool_mfa |
    And the following config values are set as admin:
      | enabled | 1 | factor_totp |
    And the following config values are set as admin:
      | enabled | 1 | factor_ltqrecovery |
    And the following config values are set as admin:
      | enabled | 0 | factor_email |
    And the following "tool_mfa > User factors" exist:
      | username | factor | label |
      | learner  | totp   | Phone |
    And the following "factor_ltqrecovery > codes" exist:
      | username | code           |
      | learner  | 7KQM-2WXR-H9TD |
      | learner  | C4NP-8ZGB-V3YE |

  Scenario: Sign-in with a code, page of the codes and display meet the standards
    Given I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    # The error message of the core form field is not checked with axe: its colour on the dark sign-in page of Moodle 5.3
    # is a finding of the core and the same for every factor.
    And the ".tool-mfa-verify-container" "css_element" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Recovery code" to "AAAA-BBBB-CCCC"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I should see "This recovery code is not valid or has already been used." in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    When I am on the "factor_ltqrecovery > Codes" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Your current password" to "learner"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    And I should see "These codes are shown only now." in the "factor-ltqrecovery-codes" "region"
    And "Copy codes" "button" in the "factor-ltqrecovery-codes" "region" should be visible
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I click on "Copy codes" "button" in the "factor-ltqrecovery-codes" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "factor_ltqrecovery > Codes" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Your current password" to "learner"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    And I should see "These codes are shown only now." in the "factor-ltqrecovery-codes" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: Sign-in and page of the codes meet the standards with theme_ltq in <mode> mode
    Given the ltq recovery site uses the ltq theme in "<mode>" mode for "learner"
    And I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And the ".tool-mfa-verify-container" "css_element" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    When I am on the "factor_ltqrecovery > Codes" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Your current password" to "learner"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    And I should see "These codes are shown only now." in the "factor-ltqrecovery-codes" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "factor_ltqrecovery > Codes" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
