@theme @theme_ltq
Feature: Light and dark colour mode
  In order to read comfortably in any light
  As a user
  I need to choose light, dark or the system setting in the header, the user menu and my preferences

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | 1        | student1@example.com |

  Scenario: The choice on the page Appearance of the user menu is stored as preference and shown on every page
    Given the ltq colour mode of "student1" is "light"
    And I log in as "student1"
    And the page should be shown in the ltq colour mode "light"
    When I follow "Appearance" in the user menu
    And I set the field "Dark" to "1"
    And I click on "Save changes" "button" in the "region-main" "region"
    Then the page should be shown in the ltq colour mode "dark"
    And the ltq colour mode of "student1" should be "dark"
    And the field "Dark" matches value "1"
    And I am on site homepage
    And the page should be shown in the ltq colour mode "dark"

  Scenario: The preferences page offers light, dark and the system setting
    Given the ltq colour mode of "student1" is "dark"
    And I log in as "student1"
    And I follow "Preferences" in the user menu
    When I click on "Appearance" "link" in the "region-main" "region"
    Then the field "Dark" matches value "1"
    And I set the field "Follow system setting" in the "#fgroup_id_colourmodegroup" "css_element" to "1"
    And I click on "Save changes" "button" in the "region-main" "region"
    And I should see "Your appearance settings have been saved." in the "region-main" "region"
    And the ltq colour mode of "student1" should be "auto"
    And the "data-colourmode" attribute of "html" "css_element" should contain "auto"
    And the field "Follow system setting" in the "#fgroup_id_colourmodegroup" "css_element" matches value "1"

  Scenario: The header toggle is shown to people who are not logged in, also on the login page
    When I am on site homepage
    Then "Dark mode" "button" should exist
    And I visit "/login/index.php"
    And "Dark mode" "button" should exist
    And the "aria-pressed" attribute of "Dark mode" "button" should contain "false"

  Scenario: The administrator hides the header toggle, user menu and preferences stay available
    Given the following config values are set as admin:
      | headertoggle | 0 | theme_ltq |
    When I log in as "student1"
    Then "Dark mode" "button" should not exist
    And "Appearance" "link" should exist in the ".usermenu" "css_element"
    And I follow "Preferences" in the user menu
    And I should see "Appearance"

  @javascript
  Scenario: The header toggle switches with one key press, without reload, and keeps the choice
    Given the ltq colour mode of "student1" is "light"
    And I log in as "student1"
    And the "aria-pressed" attribute of "Dark mode" "button" should contain "false"
    When I set the focus on the "Dark mode" "button"
    And I press the enter key
    Then the page should be shown in the ltq colour mode "dark"
    And the "aria-pressed" attribute of "Dark mode" "button" should contain "true"
    And the ltq colour mode of "student1" should be "dark"
    And I press the space key
    And the page should be shown in the ltq colour mode "light"
    And I reload the page
    And the page should be shown in the ltq colour mode "light"
    And the ltq colour mode of "student1" should be "light"

  @javascript
  Scenario: The choice in the profile and in the header show the same state
    Given the ltq colour mode of "student1" is "light"
    And I log in as "student1"
    And I follow "Preferences" in the user menu
    And I click on "Appearance" "link" in the "region-main" "region"
    When I set the field "Dark" to "1"
    And I click on "Save changes" "button" in the "region-main" "region"
    Then the "aria-pressed" attribute of "Dark mode" "button" should contain "true"
    And the page should be shown in the ltq colour mode "dark"
    And I click on "Dark mode" "button"
    And I reload the page
    And the field "Light" matches value "1"

  @javascript
  Scenario: Without login the toggle switches the login page and the choice is taken over after login
    Given I visit "/login/index.php"
    And the page should be shown in the ltq colour mode "light"
    When I click on "Dark mode" "button"
    Then the page should be shown in the ltq colour mode "dark"
    And I reload the page
    And the page should be shown in the ltq colour mode "dark"
    And I set the field "Username" to "student1"
    And I set the field "Password" to "student1"
    And I press "Log in"
    And the page should be shown in the ltq colour mode "dark"
    And the ltq colour mode of "student1" should be "dark"

  @javascript
  Scenario: With the header toggle hidden, a choice in the user menu stays on the login page after logout
    Given the following config values are set as admin:
      | headertoggle | 0 | theme_ltq |
    And the ltq colour mode of "student1" is "light"
    And I log in as "student1"
    And "Dark mode" "button" should not exist
    When I follow "Appearance" in the user menu
    And I click on "Dark" "radio" in the "[data-region='ltq-appearance']" "css_element"
    Then the page should be shown in the ltq colour mode "dark"
    And I log out
    And I visit "/login/index.php"
    And the page should be shown in the ltq colour mode "dark"
