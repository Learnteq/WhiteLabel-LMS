@tool @tool_mfa @factor_ltqrecovery
Feature: Generate recovery codes
  In order to have a way back into my account
  As a person with multi-factor authentication
  I need to generate recovery codes after confirming my password, see them once and replace them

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

  Scenario: New codes need the password, appear once and replace the old codes
    Given I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I follow "Preferences" in the user menu
    And I click on "Multi-factor authentication preferences" "link" in the "region-main" "region"
    And I should see "1 of 2 recovery codes left." in the "#factor-card-ltqrecovery" "css_element"
    And I click on "Manage factor" "button" in the "#factor-card-ltqrecovery" "css_element"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    And I should see "1 of 2" in the ".factor-ltqrecovery-status" "css_element"
    And I should see "New codes replace all earlier codes." in the "region-main" "region"
    When I set the field "Your current password" to "wrong"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    Then I should see "The password is not correct." in the "region-main" "region"
    And I set the field "Your current password" to "learner"
    And I click on "Generate new recovery codes" "button" in the "region-main" "region"
    And I should see "These codes are shown only now." in the "factor-ltqrecovery-codes" "region"
    And I should see "Your 10 new recovery codes" in the "factor-ltqrecovery-codes" "region"
    And the ltq recovery code list should contain "10" codes
    And I remember the ltq recovery code number "4"
    And I click on "Done" "link" in the "factor-ltqrecovery-codes" "region"
    And I should see "10 of 10 recovery codes left." in the "#factor-card-ltqrecovery" "css_element"
    And I log out
    And I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "C4NP-8ZGB-V3YE"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I should see "This recovery code is not valid or has already been used." in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to the remembered ltq recovery code
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I am on the "factor_ltqrecovery > Codes" page
    And I should see "9 of 10" in the ".factor-ltqrecovery-status" "css_element"

  Scenario: Without another factor no codes can be generated
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher  | Tom       | Teacher  | teacher@example.com  |
    # The factor "No other factors" of the core lets people without a factor sign in.
    And the following config values are set as admin:
      | enabled | 1 | factor_nosetup |
    And I log in as "teacher"
    When I am on the "factor_ltqrecovery > Codes" page
    Then I should see "Set up an authenticator app or a security key first." in the "region-main" "region"
    And "Your current password" "field" should not exist in the "region-main" "region"

  Scenario: The page of the codes shows a notice when the feature key is off
    Given I log in as "learner"
    And I click on "Use a recovery code" "button" in the ".tool-mfa-verify-container" "css_element"
    And I set the field "Recovery code" to "7KQM-2WXR-H9TD"
    And I click on "Verify code" "button" in the ".tool-mfa-verify-container" "css_element"
    And the ltq recovery feature is switched off
    When I am on the "factor_ltqrecovery > Codes" page
    Then I should see "Recovery codes are not available on this site." in the "region-main" "region"
