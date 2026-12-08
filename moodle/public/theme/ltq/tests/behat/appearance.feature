@theme @theme_ltq
Feature: Personal appearance in the LTQ theme
  In order to read the site comfortably
  As a user
  I need to choose text size, colour mode, font and motion once for all my devices

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |

  Scenario: The page Appearance stores text size, font and motion as preferences that apply in a new session
    Given I log in as "student1"
    And the "data-ltq-fontscale" attribute of "html" "css_element" should contain "100"
    When I follow "Appearance" in the user menu
    And I set the field "125 %" to "1"
    And I set the field "Atkinson Hyperlegible (easier to read)" to "1"
    And I set the field "Reduce motion" to "1"
    And I click on "Save changes" "button" in the "region-main" "region"
    Then I should see "Your appearance settings have been saved." in the "region-main" "region"
    And the "data-ltq-fontscale" attribute of "html" "css_element" should contain "125"
    And the "data-ltq-font" attribute of "html" "css_element" should contain "readable"
    And the "data-ltq-motion" attribute of "html" "css_element" should contain "reduce"
    And I log out
    And I log in as "student1"
    And the "data-ltq-fontscale" attribute of "html" "css_element" should contain "125"
    And the "data-ltq-font" attribute of "html" "css_element" should contain "readable"
    And I follow "Appearance" in the user menu
    And the field "125 %" matches value "1"
    And the field "Reduce motion" matches value "1"

  Scenario: Without a choice the site follows the device
    When I log in as "student1"
    Then the "data-ltq-motion" attribute of "html" "css_element" should contain "system"
    And the "data-ltq-font" attribute of "html" "css_element" should contain "theme"

  Scenario: Guests see no entry Appearance
    When I log in as "guest"
    And I am on site homepage
    Then "Appearance" "link" should not exist in the ".usermenu" "css_element"
