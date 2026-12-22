@local @local_ltqconsole
Feature: Search settings from the control console
  In order to find a setting without walking through hundreds of pages
  As an administrator
  I need a search that knows everyday terms and leads me to the setting

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: An everyday term finds the setting and one click opens its page
    Given I log in as "admin"
    And I navigate to "Control console > Search settings" in site administration
    And I should see "Type at least two characters"
    When I set the field "What do you want to set?" to "Passwortregeln ändern"
    And I click on "Search" "button" in the "[data-region='ltq-settingsearch']" "css_element"
    Then I should see "Hits:" in the "[data-region='ltq-settingsearch-status']" "css_element"
    And I should see "Password policy" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "passwordpolicy" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "Setting" in the "#ltq-settingsearch-hits" "css_element"
    And I click on "Password policy" "link" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "Site security settings"
    And "#admin-passwordpolicy" "css_element" should exist

  Scenario: A query without hits says so
    Given I log in as "admin"
    And I navigate to "Control console > Search settings" in site administration
    When I set the field "What do you want to set?" to "qqzzxxqqzzxx"
    And I click on "Search" "button" in the "[data-region='ltq-settingsearch']" "css_element"
    Then I should see "No hits for"
    And "#ltq-settingsearch-hits" "css_element" should not exist

  Scenario: A feature flag that is switched off is marked and leads to its switch
    Given I log in as "admin"
    And I navigate to "Control console > Search settings" in site administration
    When I set the field "What do you want to set?" to "ltqfixture badges"
    And I click on "Search" "button" in the "[data-region='ltq-settingsearch']" "css_element"
    Then I should see "Module off" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "Feature flag" in the "#ltq-settingsearch-hits" "css_element"
    And I click on "local_ltqfixture:badges" "link" in the "#ltq-settingsearch-hits" "css_element"
    And "#ltq-feature-local-ltqfixture-badges" "css_element" should exist

  Scenario: A manager without the right to configure the site does not find site settings
    Given I log in as "manager1"
    And I navigate to "Control console > Search settings" in site administration
    When I set the field "What do you want to set?" to "Passwortregeln"
    And I click on "Search" "button" in the "[data-region='ltq-settingsearch']" "css_element"
    Then I should not see "Password policy"
    And I should not see "passwordpolicy"

  @javascript
  Scenario: Hits follow the typing and the setting found is focused
    Given I log in as "admin"
    And I navigate to "Control console > Search settings" in site administration
    When I set the field "What do you want to set?" to "Passwortregeln"
    Then I should see "Password policy" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "Hits:" in the "[data-region='ltq-settingsearch-status']" "css_element"
    And I click on "Password policy" "link" in the "#ltq-settingsearch-hits" "css_element"
    And I should see "Site security settings"
    And ".ltq-settingfound#admin-passwordpolicy" "css_element" should exist
    And the focused element is "Password policy" "field"
