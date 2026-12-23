@tool @tool_mfa @factor @factor_ltqrecovery @javascript
Feature: Sign in with a recovery code with the keyboard only
  In order to sign in without a mouse when my authenticator app is lost
  As a person with multi-factor authentication
  I need to enter a recovery code with the keyboard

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
      | learner  | R6WK-M2QH-9JTX |

  Scenario: Sign in with a recovery code with the keyboard (US-E18-010 AK2)
    Given I log in as "learner"
    When I set the focus on the "Use a recovery code" "button"
    And I press the enter key
    And I set the focus on the "Recovery code" "field"
    And I type "7KQM-2WXR-H9TD"
    And I set the focus on the "Verify code" "button"
    And I press the enter key
    Then I should see "Only 2 recovery codes are left. Generate new codes." in the "#user-notifications" "css_element"
