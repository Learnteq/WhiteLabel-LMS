@report @report_ltqprogress
Feature: Course progress report for teachers
  In order to support participants who fall behind
  As a teacher
  I need an overview of progress, open submissions and inactive participants in my course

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
      | activity | course | name         | completion | assignsubmission_onlinetext_enabled |
      | page     | C1     | Reading      | 1          |                                     |
      | assign   | C1     | First report | 0          | 1                                   |
    And the following config values are set as admin:
      | messaging | 1 |

  Scenario: A teacher reaches the report in two clicks and sees every participant
    Given I am on the "Course 1" course page logged in as teacher1
    When I navigate to "Reports" in current page administration
    And I click on "Course progress" "link" in the "region-main" "region"
    Then I should see "Course progress" in the "#report-ltqprogress h2" "css_element"
    And I should see "Participants: 2"
    And I should see "0 % (0 of 1 activities)" in the "Lea Learner" "table_row"
    And I should see "Never" in the "Sam Sleeper" "table_row"
    And I should not see "Tina Teacher" in the "#report-ltqprogress table" "css_element"

  @javascript
  Scenario: The report follows the progress of a participant
    Given I am on the "Reading" "page activity" page logged in as student1
    And I press "Mark as done"
    And I log out
    When I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Reports" in current page administration
    And I click on "Course progress" "link" in the "region-main" "region"
    Then I should see "100 % (1 of 1 activities)" in the "Lea Learner" "table_row"
    And I should not see "Never" in the "Lea Learner" "table_row"
    And I should see "0 % (0 of 1 activities)" in the "Sam Sleeper" "table_row"

  Scenario: The filter lists inactive participants and a message reaches them
    Given the ltq course progress enrolment of "student2" in "C1" started "20" days ago
    And I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Reports" in current page administration
    And I click on "Course progress" "link" in the "region-main" "region"
    When I follow "Inactive participants"
    Then I should see "Participants without access to the course for more than 14 days: 1"
    And I should see "Sam Sleeper" in the "#report-ltqprogress table" "css_element"
    And I should not see "Lea Learner" in the "#report-ltqprogress table" "css_element"
    When I set the field "Select Sam Sleeper" to "1"
    And I press "Message selected participants"
    Then I should see "Message to participants"
    And I should see "Sam Sleeper"
    When I set the field "Message" to "Please have a look at the open report."
    And I press "Send message"
    Then I should see "Messages sent: 1"
    And I should see "Inactive participants"

  Scenario: Without a selection no message is written
    Given I am on the "Course 1" course page logged in as teacher1
    And I navigate to "Reports" in current page administration
    And I click on "Course progress" "link" in the "region-main" "region"
    When I press "Message selected participants"
    Then I should see "Select at least one participant."

  Scenario: A participant gets an error instead of the report
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    When I visit the ltq course progress report of "C1"
    Then I should see "Sorry, but you do not currently have permissions to do that"
    And I should not see "Sam Sleeper"

  Scenario: With the feature switched off the report is missing
    Given the ltq course progress feature is switched off
    And I am on the "Course 1" course page logged in as teacher1
    When I navigate to "Reports" in current page administration
    Then I should not see "Course progress" in the "region-main" "region"
