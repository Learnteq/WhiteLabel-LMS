@local @local_ltqcalendar
Feature: Subscribe to the calendar
  In order to see my deadlines in the calendar I already use
  As a learner
  I need a subscription address that I can replace at any time

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lea       | Learner  | student1@example.com |
    And the following "courses" exist:
      | fullname   | shortname |
      | Accounting | ACC       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | ACC    | student |

  Scenario: A learner gets a subscription address in two clicks from the calendar
    Given I log in as "student1"
    And I visit "/calendar/view.php?view=month"
    When I follow "Subscribe in your calendar app"
    Then I should see "Subscribe to calendar" in the "h1" "css_element"
    And I should see "You have no subscription address yet."
    And I should see "Apple Calendar"
    And I should see "Google Calendar"
    And I should see "Outlook"
    And I should see "Thunderbird"
    And "#local-ltqcalendar-url" "css_element" should not exist
    When I press "Create subscription address"
    Then I should see "Your new subscription address"
    And I should see "it is shown only once"
    And "#local-ltqcalendar-url" "css_element" should exist
    And "Copy address" "button" should exist
    And I should see "You created a subscription address on"
    And I should see "No calendar has retrieved it yet."

  Scenario: The address is shown only once and can be replaced
    Given I log in as "student1"
    And I visit "/local/ltqcalendar/index.php"
    And I press "Create subscription address"
    And "#local-ltqcalendar-url" "css_element" should exist
    When I reload the page
    Then "#local-ltqcalendar-url" "css_element" should not exist
    And I should see "You created a subscription address on"
    When I visit "/local/ltqcalendar/index.php"
    Then "#local-ltqcalendar-url" "css_element" should not exist
    And I should see "You created a subscription address on"
    And I should see "The old address stops working at once"
    When I press "Replace subscription address"
    Then I should see "Your new subscription address"
    And "#local-ltqcalendar-url" "css_element" should exist

  Scenario: With the feature switched off the calendar has no link
    Given the ltq calendar feature is switched off
    And I log in as "student1"
    When I visit "/calendar/view.php?view=month"
    Then I should not see "Subscribe in your calendar app"

  Scenario: Guests get no link
    Given I log in as "guest"
    When I visit "/calendar/view.php?view=month"
    Then I should not see "Subscribe in your calendar app"
