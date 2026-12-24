@local @local_ltqcompliance @javascript
Feature: Open a mandatory training with the keyboard only
  In order to complete my trainings without a mouse
  As a learner
  I need to open the course of a training with the keyboard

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
    And the following ltq compliance rules exist:
      | name                             | course | department | duedate    |
      | Hazardous substances instruction | GEF    | Laboratory | 2035-06-30 |

  Scenario: Open the course of a training with the keyboard (US-E18-010 AK2)
    Given I log in as "student1"
    And I am on the "local_ltqcompliance > My trainings" page
    When I set the focus on the "Hazardous substances instruction" "link"
    And I press the enter key
    Then I should see "Instruction" in the "region-main" "region"
