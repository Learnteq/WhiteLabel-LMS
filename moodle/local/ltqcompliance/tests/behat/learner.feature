@local @local_ltqcompliance
Feature: Own mandatory trainings
  In order to know which trainings I must complete by when
  As a learner
  I need a page with my trainings, their state and their deadline

  Background:
    Given the following "courses" exist:
      | fullname             | shortname | enablecompletion |
      | Hazardous substances | GEF       | 1                |
    And the following "activities" exist:
      | activity | name        | course | idnumber | completion |
      | page     | Instruction | GEF    | page1    | 1          |
    And the following "users" exist:
      | username | firstname | lastname | email                | department |
      | student1 | Sam       | Student  | student1@example.com | Laboratory |
      | student2 | Otto      | Office   | student2@example.com | Sales      |
    And the following ltq compliance rules exist:
      | name                             | course | department | duedate    |
      | Hazardous substances instruction | GEF    | Laboratory | 2035-06-30 |

  Scenario: The learner sees the training with deadline and state, and the state follows the progress
    Given I log in as "student1"
    And I am on the "local_ltqcompliance > My trainings" page
    And I should see "Hazardous substances instruction" in the "region-main" "region"
    And I should see "30 June 2035" in the "region-main" "region"
    And I should see "Open" in the "region-main" "region"
    And "student1" has completed the activity "page1"
    When I am on the "local_ltqcompliance > My trainings" page
    Then I should see "In progress" in the "region-main" "region"
    And "student1" has completed the course "GEF"
    And I am on the "local_ltqcompliance > My trainings" page
    And I should see "Completed" in the "region-main" "region"
    And I am on "Hazardous substances" course homepage
    And I should see "Instruction" in the "region-main" "region"

  Scenario: A person without trainings sees a note and no menu entry
    Given I log in as "student2"
    When I am on the "local_ltqcompliance > My trainings" page
    Then I should see "You have no mandatory trainings." in the "region-main" "region"
    And I should not see "My mandatory trainings" in the ".primary-navigation" "css_element"

  Scenario: The line manager sees the team only with the approved team feature and reminds a member
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mia       | Manager  | manager1@example.com |
    And the ltq compliance line manager of "student1" is "manager1"
    And the following ltq compliance rules exist:
      | name        | course | department | dueoffsetdays |
      | Fire safety | GEF    | Laboratory | 5             |
    And I log in as "manager1"
    And I am on the "local_ltqcompliance > Team" page
    And I should see "The team compliance status is not switched on." in the "region-main" "region"
    And I log out
    And the ltq compliance feature "team" is approved and switched on
    And I log in as "manager1"
    When I am on the "local_ltqcompliance > Team" page
    Then I should see "Sam Student" in the "region-main" "region"
    And I should see "Hazardous substances instruction" in the "region-main" "region"
    And I should not see "Otto Office" in the "region-main" "region"
    And I click on "Remind Sam Student" "button" in the "region-main" "region"
    And I should see "1 reminder(s) sent." in the "region-main" "region"

  Scenario: The team compliance shows only the deadline and state that the approval names
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mia       | Manager  | manager1@example.com |
    And the ltq compliance line manager of "student1" is "manager1"
    And the ltq compliance feature "team" is approved with the fields "completionstate" and switched on
    And I log in as "manager1"
    When I am on the "local_ltqcompliance > Team" page
    Then I should see "Hazardous substances instruction" in the "region-main" "region"
    And I should see "Open" in the "region-main" "region"
    And I should not see "30 June 2035" in the "region-main" "region"
    And "Remind Sam Student" "button" should exist in the "region-main" "region"

  Scenario: Without the state in the approval the team compliance lists the persons only
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mia       | Manager  | manager1@example.com |
    And the ltq compliance line manager of "student1" is "manager1"
    And the ltq compliance feature "team" is approved with the fields "duedate" and switched on
    And I log in as "manager1"
    When I am on the "local_ltqcompliance > Team" page
    Then I should see "Sam Student" in the "region-main" "region"
    And I should see "The approval of the team view does not include the state of the trainings." in the "region-main" "region"
    And I should not see "Hazardous substances instruction" in the "region-main" "region"
    And I should not see "30 June 2035" in the "region-main" "region"
    And "Remind Sam Student" "button" should not exist in the "region-main" "region"
    And "Remind overdue and soon due persons" "button" should not exist in the "region-main" "region"
