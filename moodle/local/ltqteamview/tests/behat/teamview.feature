@local @local_ltqteamview
Feature: Team view for line managers
  In order to support my employees with their duty trainings
  As a line manager
  I need to see the state of the duty trainings of my team and nothing about other persons

  Background:
    Given the following "courses" exist:
      | fullname    | shortname | enablecompletion |
      | Fire safety | FIRE      | 1                |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mia       | Manager  | manager1@example.com |
      | member1  | Member1   | Team     | member1@example.com  |
      | member2  | Member2   | Team     | member2@example.com  |
      | member3  | Member3   | Team     | member3@example.com  |
      | member4  | Member4   | Team     | member4@example.com  |
      | member5  | Member5   | Team     | member5@example.com  |
      | member6  | Member6   | Team     | member6@example.com  |
      | outsider | Otto      | Outside  | outsider@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | member1  | FIRE   | student |
      | member2  | FIRE   | student |
      | member3  | FIRE   | student |
      | member4  | FIRE   | student |
      | member5  | FIRE   | student |
      | member6  | FIRE   | student |
      | outsider | FIRE   | student |
    And the ltq teamview line manager of "member1" is "manager1"
    And the ltq teamview line manager of "member2" is "manager1"
    And the ltq teamview line manager of "member3" is "manager1"
    And the ltq teamview line manager of "member4" is "manager1"
    And the ltq teamview line manager of "member5" is "manager1"
    And the ltq teamview line manager of "member6" is "manager1"
    And "member1" has completed the ltq teamview course "FIRE"

  Scenario: The line manager sees the six members with state and deadline
    Given the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    When I log in as "manager1"
    Then "My team" "link" should exist in the ".primary-navigation" "css_element"
    And I am on the "local_ltqteamview > Team" page
    And I should see "Duty trainings of your team (6 persons)" in the "region-main" "region"
    And I should see "Member1 Team" in the "region-main" "region"
    And I should see "Member6 Team" in the "region-main" "region"
    And I should not see "Otto Outside" in the "region-main" "region"
    And I should see "Completed: 1" in the "region-main" "region"
    And I should see "Open: 5" in the "region-main" "region"
    And I should see "Deadline" in the "region-main" "region"
    And I should not see "Remind the team of mandatory trainings" in the "region-main" "region"
    And I set the field "Show state" to "Completed"
    And I click on "Show" "button" in the "region-main" "region"
    And I should see "Member1 Team" in the "region-main" "region"
    And I should not see "Member2 Team" in the "region-main" "region"

  Scenario: Without the field duedate in the approval the deadline is not shown
    Given the ltq teamview feature "team view" is switched on with fields "completionstate"
    When I log in as "manager1"
    And I am on the "local_ltqteamview > Team" page
    Then I should see "Fire safety" in the "region-main" "region"
    And I should not see "Deadline" in the "region-main" "region"

  Scenario: A person outside the team is not shown
    Given the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    When I log in as "manager1"
    And I am on the "member2" "local_ltqteamview > Team member" page
    Then I should see "Member2 Team" in the "region-main" "region"
    And I should not see "Member3 Team" in the "region-main" "region"
    And I am on the "outsider" "local_ltqteamview > Team member" page
    And I should see "This person is not a member of your team. No data are shown." in the "region-main" "region"
    And I should not see "Otto Outside" in the "region-main" "region"

  Scenario: Without a team there is no entry in the navigation
    Given the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    When I log in as "outsider"
    Then "My team" "link" should not exist in the ".primary-navigation" "css_element"
    And I am on the "local_ltqteamview > Team" page
    And I should see "You have no team." in the "region-main" "region"

  Scenario: With the feature key off the page shows a notice only
    When I log in as "manager1"
    Then "My team" "link" should not exist in the ".primary-navigation" "css_element"
    And I am on the "local_ltqteamview > Team" page
    And I should see "The team view is not switched on." in the "region-main" "region"
    And I should not see "Member1 Team" in the "region-main" "region"

  Scenario: The link to the team compliance appears only with its feature key
    Given the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    And the ltq teamview compliance team is approved and switched on
    When I log in as "manager1"
    And I am on the "local_ltqteamview > Team" page
    Then I should see "Remind the team of mandatory trainings (team compliance)" in the "region-main" "region"

  Scenario: With the team view in effect the entry of the team compliance is hidden and its page stays reachable
    Given the ltq teamview feature "relations" is switched on with fields ""
    And the ltq teamview compliance team is approved and switched on
    And I log in as "manager1"
    And "Team compliance" "link" should exist in the ".primary-navigation" "css_element"
    And I log out
    And the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    When I log in as "manager1"
    Then "My team" "link" should exist in the ".primary-navigation" "css_element"
    And "Team compliance" "link" should not exist in the ".primary-navigation" "css_element"
    And I am on the "local_ltqteamview > Team" page
    And I click on "Remind the team of mandatory trainings (team compliance)" "link" in the "region-main" "region"
    And I should see "Your team has no mandatory trainings." in the "region-main" "region"
