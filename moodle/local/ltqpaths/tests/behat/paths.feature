@local @local_ltqpaths
Feature: Learning path assistant of a course
  In order to let participants work through a course step by step
  As a teacher
  I need one button that makes every activity wait for the one before it

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
      | student1 | Lea       | Learner  | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | course | name       | idnumber | section | completion |
      | page     | C1     | Step one   | p1       | 1       | 1          |
      | page     | C1     | Step two   | p2       | 1       | 1          |
      | page     | C1     | Step three | p3       | 2       | 1          |

  Scenario: A teacher makes the course a linear path
    Given I am on the "Course 1" course page logged in as teacher1
    When I navigate to "Learning path assistant" in current page administration
    Then I should see "First step, stays open" in the "Step one" "table_row"
    And I should see "Requires: Step one" in the "Step two" "table_row"
    And I should see "Requires: Step two" in the "Step three" "table_row"
    When I press "Unlock one after the other"
    Then I should see "Learning path set: 2 activities restricted"
    And I should see "Already requires: Step one" in the "Step two" "table_row"
    And I log out
    And I am on the "Course 1" course page logged in as student1
    And I should see "Not available unless"
    And I should see "Step one"

  @javascript
  Scenario: A restriction of its own stays until the teacher confirms to replace it
    Given I am on the "Step two" "page activity editing" page logged in as teacher1
    And I expand all fieldsets
    And I press "Add restriction..."
    And I click on "Date" "button" in the "Add restriction..." "dialogue"
    And I press "Save and return to course"
    When I navigate to "Learning path assistant" in current page administration
    Then I should see "Keeps its restriction" in the "Step two" "table_row"
    And I should see "Some activities already have a restriction of their own."
    When I press "Unlock one after the other"
    Then I should see "1 kept"
    And I should see "Keeps its restriction" in the "Step two" "table_row"
    When I set the field "Replace restrictions of activities that have one of their own" to "1"
    And I press "Unlock one after the other"
    Then I should see "1 restrictions replaced"
    And I should see "Already requires: Step one" in the "Step two" "table_row"

  Scenario: The assistant names what is missing
    Given the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 2 | C2        | 0                |
    And I log in as "admin"
    When I visit the ltq learning path assistant of "C2"
    Then I should see "Completion tracking is switched off on this site or in this course."
    And "Unlock one after the other" "button" should not exist

  Scenario: A participant finds no way to the assistant
    When I am on the "Course 1" course page logged in as student1
    Then I should not see "Learning path assistant"

  Scenario: With the feature switched off the assistant is gone
    Given the ltq learning path assistant feature is switched off
    When I am on the "Course 1" course page logged in as teacher1
    Then I should not see "Learning path assistant"
