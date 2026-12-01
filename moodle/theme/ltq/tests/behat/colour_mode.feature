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

  Scenario: The choice in the user menu is stored as preference and shown on every page
    Given the ltq colour mode of "student1" is "light"
    And I log in as "student1"
    And the page should be shown in the ltq colour mode "light"
    When I follow "Colour mode: Dark"
    Then the page should be shown in the ltq colour mode "dark"
    And the ltq colour mode of "student1" should be "dark"
    And I should see "Colour mode: Dark (selected)"
    And I am on site homepage
    And the page should be shown in the ltq colour mode "dark"

  Scenario: The preferences page offers light, dark and the system setting
    Given the ltq colour mode of "student1" is "dark"
    And I log in as "student1"
    And I follow "Preferences" in the user menu
    When I follow "Appearance"
    Then the field "Dark" matches value "1"
    And I set the field "Follow system setting" to "1"
    And I press "Save changes"
    And I should see "Your colour mode has been saved."
    And the ltq colour mode of "student1" should be "auto"
    And the "data-colourmode" attribute of "html" "css_element" should contain "auto"
    And I should see "Colour mode: Follow system setting (selected)"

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
    And I should see "Colour mode: Dark"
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
    And I follow "Appearance"
    When I set the field "Dark" to "1"
    And I press "Save changes"
    Then the "aria-pressed" attribute of "Dark mode" "button" should contain "true"
    And the page should be shown in the ltq colour mode "dark"
    And I click on "Dark mode" "button"
    And I follow "Appearance"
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
    When I follow "Colour mode: Dark" in the user menu
    Then the page should be shown in the ltq colour mode "dark"
    And I log out
    And I visit "/login/index.php"
    And the page should be shown in the ltq colour mode "dark"
