@local @local_ltqteamview @javascript
Feature: Use the team view with the keyboard only
  In order to see the trainings of my team without a mouse
  As a line manager
  I need to open the team view and filter it with the keyboard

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
    And the following "course enrolments" exist:
      | user    | course | role    |
      | member1 | FIRE   | student |
      | member2 | FIRE   | student |
      | member3 | FIRE   | student |
      | member4 | FIRE   | student |
      | member5 | FIRE   | student |
      | member6 | FIRE   | student |
    And the ltq teamview line manager of "member1" is "manager1"
    And the ltq teamview line manager of "member2" is "manager1"
    And the ltq teamview line manager of "member3" is "manager1"
    And the ltq teamview line manager of "member4" is "manager1"
    And the ltq teamview line manager of "member5" is "manager1"
    And the ltq teamview line manager of "member6" is "manager1"

  Scenario: Open the team view and apply the filter with the keyboard (US-E18-010 AK2)
    Given the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"
    And I log in as "manager1"
    When I set the focus on the "//div[contains(@class, 'primary-navigation')]//a[normalize-space(.)='My team']" "xpath_element"
    And I press the enter key
    Then I should see "Duty trainings of your team (6 persons)" in the "region-main" "region"
    And I set the focus on the "Show state" "field"
    # Nothing is overdue, so the notice below appears only if Enter submitted the filter.
    And I type "Overdue"
    And I press the tab key
    And the focused element is "Show" "button" in the "region-main" "region"
    And I press the enter key
    And I should see "No training has this state." in the "region-main" "region"
    And I should not see "Member1 Team" in the "region-main" "region"
