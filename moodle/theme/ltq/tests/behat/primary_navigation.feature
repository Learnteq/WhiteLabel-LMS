@theme @theme_ltq
Feature: Flat primary navigation of the LTQ theme
  In order to find the main areas quickly
  As a learner
  I need at most Start, My courses, Calendar, Messages and Help in the primary navigation

  Background:
    Given the following config values are set as admin:
      | theme           | ltq |
      | messaging       | 1   |
      | enablemycourses | 1   |
    And the following config values are set as admin:
      | helpurl | https://help.example.com/ | theme_ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |

  Scenario: Learners see the flat navigation
    When I log in as "student1"
    Then "Start" "link" should exist in the ".primary-navigation" "css_element"
    And "Calendar" "link" should exist in the ".primary-navigation" "css_element"
    And "Messages" "link" should exist in the ".primary-navigation" "css_element"
    And "Help" "link" should exist in the ".primary-navigation" "css_element"
    And "My courses" "link" should exist in the ".primary-navigation" "css_element"
    And "Site administration" "link" should not exist in the ".primary-navigation" "css_element"
    And "(//div[contains(concat(' ', @class, ' '), ' primary-navigation ')]//ul[contains(concat(' ', @class, ' '), ' more-nav ')]/li[@data-forceintomoremenu])[6]" "xpath_element" should not exist
    And "//div[contains(concat(' ', @class, ' '), ' primary-navigation ')]//li[@data-region='morebutton'][not(contains(concat(' ', @class, ' '), ' d-none '))]" "xpath_element" should not exist
    And I click on "My courses" "link" in the ".primary-navigation" "css_element"
    And the "aria-current" attribute of "//div[contains(concat(' ', @class, ' '), ' primary-navigation ')]//a[contains(., 'My courses')]" "xpath_element" should contain "true"
    And I click on "Messages" "link" in the ".primary-navigation" "css_element"
    And the "aria-current" attribute of "//div[contains(concat(' ', @class, ' '), ' primary-navigation ')]//a[contains(., 'Messages')]" "xpath_element" should contain "true"
    And I click on "Calendar" "link" in the ".primary-navigation" "css_element"
    And "Calendar" "link" should exist in the ".primary-navigation" "css_element"
    And the "aria-current" attribute of "//div[contains(concat(' ', @class, ' '), ' primary-navigation ')]//a[contains(., 'Calendar')]" "xpath_element" should contain "true"

  Scenario: Administrators keep the site administration
    When I log in as "admin"
    Then "Site administration" "link" should exist in the ".primary-navigation" "css_element"
    And "Calendar" "link" should exist in the ".primary-navigation" "css_element"

  Scenario: Switched off, the navigation is the one of Boost
    Given the following config values are set as admin:
      | flatprimarynav | 0 | theme_ltq |
    When I log in as "student1"
    Then "Calendar" "link" should not exist in the ".primary-navigation" "css_element"
    And "Help" "link" should not exist in the ".primary-navigation" "css_element"
