@report @report_ltqprogress @javascript @accessibility
Feature: Accessibility of the course progress report
  In order to use the report with assistive technology and the keyboard
  As a teacher
  I need pages that meet the accessibility standards, also on a narrow screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
      | student1 | Lea       | Learner  | student1@example.com |
      | student2 | Sam       | Sleeper  | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "activities" exist:
      | activity | course | name    | completion |
      | page     | C1     | Reading | 1          |
    And the following config values are set as admin:
      | messaging | 1 |
    And the ltq course progress feature is switched on
    And the ltq course progress enrolment of "student2" in "C1" started "20" days ago

  Scenario: The report and the message form meet the standards, also at 320 pixels
    Given I log in as "teacher1"
    When I visit the ltq course progress report of "C1"
    Then the "report-ltqprogress" "region" should meet accessibility standards
    When I follow "Inactive participants"
    Then the "report-ltqprogress" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And the "report-ltqprogress" "region" should meet accessibility standards
    And I change the viewport size to "large"
    When I click on "Select all" "checkbox"
    And I press "Message selected participants"
    Then I should see "Message to participants"
    And the "region-main" "region" should meet accessibility standards
