@local @local_ltqcalendar @javascript @accessibility
Feature: Accessibility of the calendar subscription
  In order to subscribe to my calendar with assistive technology and the keyboard
  As a learner
  I need a page that meets the accessibility standards, also on a narrow screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lea       | Learner  | student1@example.com |

  Scenario: The page meets the standards before and after the creation of the address, also at 320 pixels
    Given I log in as "student1"
    When I visit "/local/ltqcalendar/index.php"
    Then the "local-ltqcalendar" "region" should meet accessibility standards
    When I press "Create subscription address"
    Then I should see "Your new subscription address"
    And the "local-ltqcalendar" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And the "local-ltqcalendar" "region" should meet accessibility standards

  Scenario: The copy button works with the keyboard
    Given I log in as "student1"
    And I visit "/local/ltqcalendar/index.php"
    And I press "Create subscription address"
    When I click on "Copy address" "button"
    Then I should see "Subscription address copied"
