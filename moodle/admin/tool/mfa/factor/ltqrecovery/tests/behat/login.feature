@tool @tool_mfa @factor_ltqrecovery
Feature: Sign in with a recovery code
  In order to sign in when my authenticator app is lost
  As a person with multi-factor authentication
  I need recovery codes that work exactly once

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | learner  | Lea       | Learner  | learner@example.com |
    And the following config values are set as admin:
      | enabled      | 1                | tool_mfa |
      | lockout      | 10               | tool_mfa |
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
      | learner  | R6WK-M2QH-9JTX |

  Scenario: A recovery code signs in once and warns about few remaining codes
    When I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7kqm 2wxr h9td"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    Then I should see "Only 2 recovery codes are left. Generate new codes." in the "#user-notifications" "css_element"
    And I log out
    And I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I should see "This recovery code is not valid or has already been used." in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "C4NP-8ZGB-V3YE"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I should see "Only 1 recovery code is left. Generate new codes." in the "#user-notifications" "css_element"

  Scenario: The last recovery code still signs in and asks for new codes
    Given the following config values are set as admin:
      | warnthreshold | 0 | factor_ltqrecovery |
    When I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I log out
    And I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "C4NP-8ZGB-V3YE"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I log out
    And I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "R6WK-M2QH-9JTX"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    Then I should see "You have used your last recovery code. Generate new codes." in the "#user-notifications" "css_element"
    And "Verify code" "button" should not exist in the "body" "css_element"
    And I am on site homepage
    And "Verify code" "button" should not exist in the "body" "css_element"
    And "Use a recovery code" "button" should not exist in the "body" "css_element"

  Scenario: The sign-in page offers recovery codes only with the feature key on
    Given the ltq recovery feature is switched off
    When I log in as "learner"
    Then I should not see "Use a recovery code" in the ".tool-mfa-verify-container" "css_element"
    And I should see "authenticator app" in the ".tool-mfa-verify-container" "css_element"
