@local @local_ltqconsole
Feature: Settings ordered by task and level of detail
  In order to decide the essential first
  As an administrator
  I need the settings ordered by task, with rare options behind a level of detail

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The first level shows the essential with description and default
    Given I log in as "admin"
    When I navigate to "Control console > Settings by task" in site administration
    Then I should see "Login and accounts" in the "[data-region='ltq-settingsareas'] section[data-area='accounts']" "css_element"
    And I should see "Password length" in the "[data-group='passwordrules']" "css_element"
    And I should see "Default: 8" in the "[data-group='passwordrules']" "css_element"
    And I should not see "Account lockout threshold"
    And I should not see "Password rotation limit"
    And I should see "Timeout" in the "[data-group='sessions']" "css_element"

  Scenario: The level of detail is kept for the next visit
    Given I log in as "admin"
    And I navigate to "Control console > Settings by task" in site administration
    When I press "Advanced"
    Then I should see "Account lockout threshold" in the "[data-group='passwordrules']" "css_element"
    And I should not see "Password rotation limit"
    And I log out
    And I log in as "admin"
    And I navigate to "Control console > Settings by task" in site administration
    And I should see "Account lockout threshold" in the "[data-group='passwordrules']" "css_element"
    And I press "Expert"
    And I should see "Password rotation limit" in the "[data-group='passwordrules']" "css_element"
    And I should see "passwordreuselimit" in the "[data-group='passwordrules']" "css_element"

  Scenario: Changed settings are marked and counted when their level is hidden
    Given the following config values are set as admin:
      | minpasswordlength  | 12 |
      | passwordreuselimit | 5  |
    And I log in as "admin"
    When I navigate to "Control console > Settings by task" in site administration
    Then I should see "Changed" in the "[data-group='passwordrules'] .ltq-settingsareas-changed" "css_element"
    And I should see "hidden at this level of detail" in the "[data-group='passwordrules']" "css_element"
    And I press "Expert"
    And I should not see "hidden at this level of detail" in the "[data-group='passwordrules']" "css_element"
    And I should not see "12" in the "[data-group='passwordrules'] .ltq-settingsareas-changed" "css_element"

  Scenario: One click leads to the setting on its page of the classic administration
    Given I log in as "admin"
    And I navigate to "Control console > Settings by task" in site administration
    When I follow "Change: Password length"
    Then I should see "Site security settings"
    And "#admin-minpasswordlength" "css_element" should exist

  Scenario: Other areas and the classic administration stay one click away
    Given I log in as "admin"
    And I navigate to "Control console > Settings by task" in site administration
    When I click on "Language and region" "link" in the "[data-region='ltq-settingsareas']" "css_element"
    Then I should see "Default language" in the "[data-group='languages']" "css_element"
    And I should not see "Password length"
    And I follow "Classic administration"
    And I should see "Site administration"

  Scenario: A manager without the right to configure the site sees no settings of the site
    Given I log in as "manager1"
    When I navigate to "Control console > Settings by task" in site administration
    Then I should see "This area has no settings you may change."
    And I should not see "Password length"
