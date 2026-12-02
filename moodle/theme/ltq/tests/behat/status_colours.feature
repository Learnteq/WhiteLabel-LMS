@theme @theme_ltq @javascript @accessibility
Feature: Status colours of activity completion and assignments in the LTQ theme
  In order to read the completion and submission state of my activities in any colour mode
  As a student
  I need the completion conditions and the submission status to meet the accessibility standards in light and dark mode

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format | enablecompletion |
      | Course 1 | C1        | topics | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "activities" exist:
      | activity | name         | course | completion | completionview | completionsubmit | assignsubmission_onlinetext_enabled | submissiondrafts |
      | page     | Introduction | C1     | 2          | 1              | 0                | 0                                   | 0                |
      | page     | Reading list | C1     | 1          | 0              | 0                | 0                                   | 0                |
      | assign   | Case study   | C1     | 2          | 0              | 1                | 1                                   | 0                |
    And the following "mod_assign > submissions" exist:
      | assign     | user     | onlinetext |
      | Case study | student1 | My answer  |

  Scenario Outline: Completed conditions, the hovered completion button and the submission status meet the accessibility standards in <mode> mode
    Given the ltq colour mode of "student1" is "<mode>"
    When I am on the "Introduction" "page activity" page logged in as "student1"
    Then the page should be shown in the ltq colour mode "<mode>"
    And I should see "Done" in the "[data-region='activity-information']" "css_element"
    And the "[data-region='activity-information']" "css_element" should meet accessibility standards with "wcag143" extra tests
    And I am on the "Case study" "assign activity" page
    And I should see "Done" in the "[data-region='activity-information']" "css_element"
    And the "[data-region='activity-information']" "css_element" should meet accessibility standards with "wcag143" extra tests
    And I should see "Submitted for grading" in the ".submissionstatustable" "css_element"
    And I should see "Not graded" in the ".submissionstatustable" "css_element"
    And the ".submissionstatustable" "css_element" should meet accessibility standards with "wcag143" extra tests
    And I am on the "Reading list" "page activity" page
    And I toggle the manual completion state of "Reading list"
    And the manual completion button of "Reading list" is displayed as "Done"
    And I hover "[data-action='toggle-manual-completion']" "css_element"
    And the "[data-region='activity-information']" "css_element" should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
