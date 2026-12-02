@local @local_ltqfeedback
Feature: My feedback across courses
  In order to learn from feedback and miss nothing
  As a learner
  I need all released grades and feedback of my courses on one page

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lea       | Learner  | student1@example.com |
      | student2 | Otto      | Other    | student2@example.com |
      | teacher1 | Tobias    | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname   | shortname |
      | Accounting | ACC       |
      | Biology    | BIO       |
      | Chemistry  | CHE       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | ACC    | student        |
      | student1 | BIO    | student        |
      | student1 | CHE    | student        |
      | student2 | ACC    | student        |
      | teacher1 | ACC    | editingteacher |
    And the following "activities" exist:
      | activity | name          | course | idnumber | assignsubmission_onlinetext_enabled | assignfeedback_comments_enabled | markingworkflow |
      | assign   | Balance sheet | ACC    | ASSIGN1  | 1                                   | 1                               | 0               |
      | assign   | Cell report   | BIO    | ASSIGN2  | 1                                   | 1                               | 0               |
      | assign   | Lab protocol  | CHE    | ASSIGN3  | 1                                   | 1                               | 1               |
    And the following "grade items" exist:
      | itemname   | course | grademax |
      | Oral exam  | CHE    | 100      |
    And the following "grade items" exist:
      | itemname    | course | grademax | hidden |
      | Final paper | BIO    | 100      | 1      |
    And the following "grade grades" exist:
      | gradeitem   | user     | grade | feedback               |
      | Oral exam   | student1 | 72    | Confident presentation |
      | Final paper | student1 | 55    | Not yet released       |
    And the ltq feedback assignment "Balance sheet" is graded "87" for "student1" with feedback "Clear structure"
    And the ltq feedback assignment "Balance sheet" is graded "40" for "student2" with feedback "Feedback for Otto"
    And the ltq feedback assignment "Cell report" is graded "64" for "student1" with feedback "Label the axes"
    And the ltq feedback of "student1" in "Balance sheet" was given "3" hours ago
    And the ltq feedback of "student1" in "Cell report" was given "1" hours ago
    And the ltq feedback of "student1" in "Oral exam" was given "2" hours ago

  Scenario: Feedback of three courses opens from the user menu, newest first
    Given I log in as "student1"
    When I follow "My feedback" in the user menu
    Then I should see "My feedback" in the "page-header" "region"
    And I should see "3 entries" in the "local-ltqfeedback-results" "region"
    And the ltq feedback list shows "Cell report, Oral exam, Balance sheet" in this order
    And I should see "Biology" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Cell report')]]" "xpath_element"
    And I should see "64.00 out of 100.00" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Cell report')]]" "xpath_element"
    And I should see "Label the axes" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Cell report')]]" "xpath_element"
    And I should see "Chemistry" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Oral exam')]]" "xpath_element"
    And I should see "Confident presentation" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Oral exam')]]" "xpath_element"
    And I should see "Clear structure" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Balance sheet')]]" "xpath_element"
    And I should see "Admin User" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Balance sheet')]]" "xpath_element"
    And I should not see "Feedback for Otto" in the "local-ltqfeedback-results" "region"
    And I should not see "Otto Other" in the "local-ltqfeedback-results" "region"

  Scenario: An entry links to its activity
    Given I log in as "student1"
    And I follow "My feedback" in the user menu
    When I click on "Cell report" "link" in the "local-ltqfeedback-results" "region"
    Then the url should match "/mod/assign/view\.php\?id=[0-9]+"

  Scenario: Hidden and unreleased grades are missing
    Given the ltq feedback assignment "Lab protocol" is graded "90" for "student1" with feedback "Waiting for release" in state "inmarking"
    When I log in as "student1"
    And I follow "My feedback" in the user menu
    Then I should not see "Final paper" in the "local-ltqfeedback-results" "region"
    And I should not see "Not yet released" in the "local-ltqfeedback-results" "region"
    And I should not see "Lab protocol" in the "local-ltqfeedback-results" "region"
    And I should not see "Waiting for release" in the "local-ltqfeedback-results" "region"
    And the ltq feedback assignment "Lab protocol" is graded "90" for "student1" with feedback "Now released" in state "released"
    And I reload the page
    And I should see "Now released" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Lab protocol')]]" "xpath_element"
    And I should see "90.00 out of 100.00" in the "//li[contains(@class, 'local-ltqfeedback-entry')][.//h3[contains(., 'Lab protocol')]]" "xpath_element"

  Scenario: Entries released after the last visit are marked as new
    Given "student1" visited ltq feedback "2" hours ago
    When I log in as "student1"
    And I follow "My feedback" in the user menu
    Then I should see "1 new" in the "local-ltqfeedback-results" "region"
    And I should see "New" in the "//li[contains(@class, 'local-ltqfeedback-entry')]//h3[contains(., 'Cell report')]" "xpath_element"
    And I should not see "New" in the "//li[contains(@class, 'local-ltqfeedback-entry')]//h3[contains(., 'Oral exam')]" "xpath_element"
    And I should not see "New" in the "//li[contains(@class, 'local-ltqfeedback-entry')]//h3[contains(., 'Balance sheet')]" "xpath_element"
    And I reload the page
    And I should not see "New" in the "local-ltqfeedback-results" "region"

  Scenario: Filter by course and period
    Given I log in as "student1"
    And I follow "My feedback" in the user menu
    When I set the field "Course" in the "local-ltqfeedback" "region" to "Accounting"
    And I click on "Show" "button" in the "local-ltqfeedback" "region"
    Then I should see "1 entry" in the "local-ltqfeedback-results" "region"
    And I should see "Balance sheet" in the "local-ltqfeedback-results" "region"
    And I should not see "Cell report" in the "local-ltqfeedback-results" "region"
    And I set the field "Course" in the "local-ltqfeedback" "region" to "All courses"
    And I set the field "Period" in the "local-ltqfeedback" "region" to "Last 7 days"
    And I click on "Show" "button" in the "local-ltqfeedback" "region"
    And I should see "3 entries" in the "local-ltqfeedback-results" "region"
    And I click on "Show all feedback" "link" in the "local-ltqfeedback" "region"
    And I should see "3 entries" in the "local-ltqfeedback-results" "region"

  Scenario: Without feedback the page shows that there is none yet
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student3 | Nora      | New      | student3@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student3 | ACC    | student |
    When I log in as "student3"
    And I follow "My feedback" in the user menu
    Then I should see "No feedback yet" in the "local-ltqfeedback-results" "region"

  Scenario: With the feature switched off the user menu has no entry
    Given the ltq feedback feature is switched off
    When I log in as "student1"
    Then "My feedback" "link" should not exist in the "user-action-menu" "region"
    And I should see "Preferences" in the "user-action-menu" "region"

  Scenario: The own profile links to My feedback
    Given I log in as "student1"
    When I follow "Profile" in the user menu
    And I click on "My feedback" "link" in the "region-main" "region"
    Then I should see "3 entries" in the "local-ltqfeedback-results" "region"
