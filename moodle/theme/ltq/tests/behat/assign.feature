@theme @theme_ltq @mod_assign
Feature: Grading progress and submission status of assignments in the LTQ theme
  In order to know where an assignment stands
  As a learner or a teacher
  I need the status of my submission and the grading progress as text at the top of the assignment

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Sue       | Student  | student2@example.com |
      | student3 | Sid       | Student  | student3@example.com |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | student3 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name         | course | assignsubmission_onlinetext_enabled | assignsubmission_file_enabled | submissiondrafts | duedate        | cutoffdate     |
      | assign   | Essay        | C1     | 1                                   | 0                             | 1                | ##+1 week##    | 0              |
      | assign   | Report       | C1     | 1                                   | 0                             | 0                | ##-1 day##     | 0              |
      | assign   | Closed essay | C1     | 1                                   | 0                             | 1                | ##-2 days##    | ##-1 day##     |

  Scenario: A draft is shown as text and "Submit now" leads to the confirmation of the core
    Given the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext |
      | Essay  | student1 | My essay   |
    When I am on the "Essay" "assign activity" page logged in as student1
    Then I should see "Essay: Draft, not submitted yet" in the "[data-region='ltq-assign-status']" "css_element"
    And I should see "Next step: check your files and submit them for grading." in the "[data-region='ltq-assign-status']" "css_element"
    And I click on "Submit now" "link" in the "[data-region='ltq-assign-status']" "css_element"
    And I should see "Are you sure you want to submit your work for grading?" in the "region-main" "region"
    And I click on "Continue" "button" in the "region-main" "region"
    And I should see "Essay: Submitted" in the "[data-region='ltq-assign-status']" "css_element"
    And I should see "Submitted on" in the "[data-region='ltq-assign-status']" "css_element"
    And "Submit now" "link" should not exist in the "[data-region='ltq-assign-status']" "css_element"

  Scenario: Nothing submitted yet offers to add the submission
    When I am on the "Essay" "assign activity" page logged in as student1
    Then I should see "Essay: Nothing submitted yet" in the "[data-region='ltq-assign-status']" "css_element"
    And "Add submission" "link" should exist in the "[data-region='ltq-assign-status']" "css_element"

  Scenario: After the due date a draft is not submitted, with the next step and without a submit action
    Given the following "mod_assign > submissions" exist:
      | assign       | user     | onlinetext |
      | Closed essay | student1 | Too late   |
    When I am on the "Closed essay" "assign activity" page logged in as student1
    Then I should see "Closed essay: Not submitted: due date passed on" in the "[data-region='ltq-assign-status']" "css_element"
    And I should see "Please contact your teacher." in the "[data-region='ltq-assign-status']" "css_element"
    And "Submit now" "link" should not exist in the "[data-region='ltq-assign-status']" "css_element"
    And "[data-state='overdue']" "css_element" should exist in the "region-main" "region"

  Scenario: Teachers see the grading progress with links to the filters of the core, learners do not
    Given the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext |
      | Report | student1 | Late one   |
      | Report | student2 | In time    |
    And the following "mod_assign > extensions" exist:
      | assign | user     | extensionduedate |
      | Report | student2 | ##+1 day##       |
    When I am on the "Report" "assign activity" page logged in as teacher1
    Then I should see "Grading progress" in the "[data-region='ltq-grading-progress']" "css_element"
    And I should see "0 of 3 graded, 1 late, 1 without submission" in the "[data-region='ltq-grading-progress']" "css_element"
    And "[data-region='ltq-assign-status']" "css_element" should not exist in the "region-main" "region"
    And I click on "Needs grading: 2" "link" in the "[data-region='ltq-grading-progress']" "css_element"
    And I should see "Sam Student" in the "region-main" "region"
    And I should see "Sue Student" in the "region-main" "region"
    And I should not see "Sid Student" in the "region-main" "region"
    And I am on the "Report" "assign activity" page
    And I click on "No submission: 1" "link" in the "[data-region='ltq-grading-progress']" "css_element"
    And I should see "Sid Student" in the "region-main" "region"
    And I should not see "Sam Student" in the "region-main" "region"
    And I am on the "Report" "assign activity" page logged in as student3
    And "[data-region='ltq-grading-progress']" "css_element" should not exist in the "region-main" "region"
    And I should see "Report: Not submitted: due date passed on" in the "[data-region='ltq-assign-status']" "css_element"
