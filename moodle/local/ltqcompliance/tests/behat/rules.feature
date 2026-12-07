@local @local_ltqcompliance
Feature: Rules of mandatory trainings
  In order to assign mandatory trainings automatically
  As a compliance officer
  I need to define rules by profile fields and see whom they affect before saving

  Background:
    Given the following "courses" exist:
      | fullname             | shortname | enablecompletion |
      | Hazardous substances | GEF       | 1                |
    And the following "users" exist:
      | username | firstname | lastname | email                | department |
      | student1 | Sam       | Student  | student1@example.com | Laboratory |
      | student2 | Lea       | Learner  | student2@example.com | Laboratory |
      | student3 | Otto      | Office   | student3@example.com | Sales      |
    And the ltq compliance user fields are locked

  Scenario: The compliance officer previews and saves a rule, the recalculation assigns and enrols the persons
    Given I log in as "admin"
    And I am on the "local_ltqcompliance > Add rule" page
    And I set the following fields to these values:
      | Name of the training        | Hazardous substances instruction |
      | Course                      | Hazardous substances             |
      | Assign automatically        | 1                                |
      | Condition 1: source         | Profile field                    |
      | Condition 1: field          | Department                       |
      | Condition 1: comparison     | is                               |
      | Condition 1: value          | laboratory                       |
      | Days until the deadline     | 30                               |
    When I click on "Preview" "button" in the "region-main" "region"
    Then I should see "Preview: the rule currently applies to 2 person(s)." in the "region-main" "region"
    And the field "Condition 1: value" matches value "laboratory"
    And I click on "Save changes" "button" in the "region-main" "region"
    And I should see "The rule \"Hazardous substances instruction\" was saved." in the "region-main" "region"
    And I run the scheduled task "\local_ltqcompliance\task\sync_assignments"
    And I am on the "local_ltqcompliance > Rules" page
    And I should see "Hazardous substances instruction" in the "region-main" "region"
    And the following should exist in the "local-ltqcompliance-rules" table:
      | Name of the training             | Assignments of mandatory trainings |
      | Hazardous substances instruction | 2                                  |
    And I am on the "local_ltqcompliance > Assignments" page
    And I should see "Sam Student" in the "region-main" "region"
    And I should see "Lea Learner" in the "region-main" "region"
    And I should not see "Otto Office" in the "region-main" "region"

  Scenario: A rule without conditions is not saved
    Given I log in as "admin"
    And I am on the "local_ltqcompliance > Add rule" page
    And I set the following fields to these values:
      | Name of the training | Empty rule           |
      | Course               | Hazardous substances |
    When I click on "Save changes" "button" in the "region-main" "region"
    Then I should see "Add at least one condition." in the "region-main" "region"
