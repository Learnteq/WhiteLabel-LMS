@local @local_ltqplatform
Feature: Register an exam date in the quiz settings
  In order to have enough capacity during an online exam
  As a teacher
  I need to register the date and the expected participants of a quiz with the capacity planner

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Exam 1 | C1     |

  # The start keeps the proposed value of the form, three days ahead, so that the scenarios do not depend on the date.
  Scenario: A confirmed registration is shown after saving and in the settings
    Given the ltq platform is connected
    And I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    And I should see "Exam capacity"
    When I set the following fields to these values:
      | ltqplatform_examreserve       | 1    |
      | Duration in minutes           | 90   |
      | Expected participants         | 450  |
    And I press "Save and display"
    Then I should see "Capacity is reserved for this exam."
    And I am on the "Exam 1" "quiz activity editing" page
    And I should see "Reserved" in the "#local-ltqplatform-examstatus" "css_element"
    And I should see "90 minutes, 450 participants" in the "#local-ltqplatform-examstatus" "css_element"

  Scenario: A refusal names the largest number and keeps the quiz saved
    Given the ltq platform is connected
    And the ltq platform planner answers "reject"
    And I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    When I set the following fields to these values:
      | ltqplatform_examreserve      | 1    |
      | Duration in minutes          | 60   |
      | Expected participants        | 900  |
      | Name                         | Exam renamed |
    And I press "Save and display"
    Then I should see "The quiz was saved, but no capacity was reserved."
    And I should see "At most 300 participants can be reserved."
    And I should see "Exam renamed"
    And I am on the "Exam renamed" "quiz activity editing" page
    And I should see "Not reservable" in the "#local-ltqplatform-examstatus" "css_element"

  Scenario: An unreachable planner leaves the registration unconfirmed
    Given the ltq platform is connected
    And the ltq platform planner answers "unreachable"
    And I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    When I set the following fields to these values:
      | ltqplatform_examreserve      | 1    |
      | Expected participants        | 400  |
    And I press "Save and display"
    Then I should see "Not confirmed: the capacity planner could not be reached."

  Scenario: Wrong input is refused, switching the registration off saves the quiz
    Given the ltq platform is connected
    And I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    When I set the following fields to these values:
      | ltqplatform_examreserve      | 1    |
      | Duration in minutes          | 0    |
      | Expected participants        | 20   |
    And I press "Save and display"
    Then I should see "Enter a duration from 1 to 1440 minutes."
    And I should see "A registration is only needed from 300 participants."
    And I set the field "ltqplatform_examreserve" to "0"
    And I press "Save and display"
    And I should not see "Enter a duration from 1 to 1440 minutes."
    And I should not see "Capacity is reserved"

  Scenario: Without a connection to the platform the section is not offered
    Given I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    Then I should not see "Exam capacity"
    And "ltqplatform_examreserve" "field" should not exist
