@block @block_ltqnext
Feature: Continue learning on the course page
  In order to continue where I left off
  As a learner
  I need the progress of the course and a button to the next open activity on the course page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname        | shortname | enablecompletion |
      | Hand hygiene    | HH        | 1                |
      | Without records | WR        | 0                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | HH     | student |
      | student1 | WR     | student |
    And the following "activities" exist:
      | activity | name         | course | idnumber | completion | section |
      | page     | Introduction | HH     | PAGEA    | 1          | 1       |
      | page     | Steps        | HH     | PAGEB    | 1          | 1       |
      | page     | Summary      | HH     | PAGEC    | 1          | 2       |
      | page     | Overview     | WR     | PAGED    | 0          | 1       |
      | page     | Details      | WR     | PAGEE    | 0          | 1       |
    And the following "blocks" exist:
      | blockname | contextlevel | reference | pagetypepattern | defaultregion |
      | ltqnext   | Course       | HH        | course-view-*   | side-pre      |
      | ltqnext   | Course       | WR        | course-view-*   | side-pre      |

  Scenario: A new learner starts the course with the first activity
    When I am on the "Hand hygiene" course page logged in as student1
    Then I should see "0 %" in the "Continue learning" "block"
    And I should see "0 of 3 activities completed" in the "Continue learning" "block"
    And I should see "Introduction" in the ".block-ltqnext-title" "css_element"
    And I click on "Start course" "link" in the "Continue learning" "block"
    And I should see "Test page content"
    And "Continue learning" "block" should not exist

  Scenario: The learner continues at the last visited open activity
    Given the ltq next activity "PAGEA" is completed by "student1"
    And I am on the "Steps" "page activity" page logged in as student1
    When I am on "Hand hygiene" course homepage
    Then I should see "33 %" in the "Continue learning" "block"
    And I should see "Steps" in the ".block-ltqnext-title" "css_element"
    And "Continue learning" "link" should exist in the "Continue learning" "block"
    And I should see "Summary" in the ".block-ltqnext-list" "css_element"

  Scenario: All activities completed
    Given the ltq next activity "PAGEA" is completed by "student1"
    And the ltq next activity "PAGEB" is completed by "student1"
    And the ltq next activity "PAGEC" is completed by "student1"
    When I am on the "Hand hygiene" course page logged in as student1
    Then I should see "100 %" in the "Continue learning" "block"
    And I should see "You have completed all activities of this course." in the "Continue learning" "block"

  Scenario: A course without activity completion shows no progress
    Given I am on the "Details" "page activity" page logged in as student1
    When I am on "Without records" course homepage
    Then ".block-ltqnext-progress" "css_element" should not exist
    And I should see "Details" in the ".block-ltqnext-title" "css_element"
    And "Continue learning" "link" should exist in the "Continue learning" "block"
