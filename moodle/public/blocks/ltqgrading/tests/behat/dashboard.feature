@block @block_ltqgrading
Feature: Open grading on the dashboard of teachers
  In order to grade without searching course by course
  As a teacher
  I need the activities with open grading across my courses on the dashboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | tutor1   | Tutor     | One      | tutor1@example.com   |
      | teacher2 | Teacher   | Two      | teacher2@example.com |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following "courses" exist:
      | fullname   | shortname | groupmode |
      | Accounting | ACC       | 0         |
      | Biology    | BIO       | 1         |
      | Chemistry  | CHE       | 0         |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | ACC    | editingteacher |
      | teacher1 | BIO    | editingteacher |
      | teacher1 | CHE    | editingteacher |
      | tutor1   | BIO    | teacher        |
      | teacher2 | CHE    | editingteacher |
      | student1 | ACC    | student        |
      | student1 | BIO    | student        |
      | student1 | CHE    | student        |
      | student2 | ACC    | student        |
      | student2 | BIO    | student        |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | BIO    | GA       |
      | Group B | BIO    | GB       |
    And the following "group members" exist:
      | user     | group |
      | tutor1   | GA    |
      | student1 | GA    |
      | student2 | GB    |
    And the following "activities" exist:
      | activity | name           | course | idnumber | assignsubmission_onlinetext_enabled | submissiondrafts | groupmode |
      | assign   | Balance sheet  | ACC    | ASSIGN1  | 1                                   | 0                | 0         |
      | assign   | Cell report    | BIO    | ASSIGN2  | 1                                   | 0                | 1         |
      | assign   | Lab protocol   | CHE    | ASSIGN3  | 1                                   | 0                | 0         |
    And the following "mod_assign > submissions" exist:
      | assign        | user     | onlinetext |
      | Balance sheet | student1 | Answer     |
      | Balance sheet | student2 | Answer     |
      | Cell report   | student1 | Answer     |
      | Cell report   | student2 | Answer     |
      | Lab protocol  | student1 | Answer     |
    And the ltq grading submission of "student1" in "ASSIGN1" was made "2" hours ago
    And the ltq grading submission of "student2" in "ASSIGN1" was made "1" hours ago
    And the ltq grading submission of "student1" in "ASSIGN2" was made "5" hours ago
    And the ltq grading submission of "student2" in "ASSIGN2" was made "4" hours ago
    And the ltq grading submission of "student1" in "ASSIGN3" was made "3" hours ago
    And the following "blocks" exist:
      | blockname  | contextlevel | reference | pagetypepattern | defaultregion |
      | ltqgrading | System       | 1         | my-index        | content       |

  Scenario: The activities of three courses show the number of open submissions, the oldest first
    When I log in as "teacher1"
    Then "To grade" "block" should exist
    And I should see "5 to grade in 3 activities" in the "To grade" "block"
    And I should see "2 submissions to grade" in the "Cell report" "list_item"
    And I should see "Course Biology" in the "Cell report" "list_item"
    And I should see "Oldest submission" in the "Cell report" "list_item"
    And I should see "1 submission to grade" in the "Lab protocol" "list_item"
    And "Cell report" "list_item" should appear before "Lab protocol" "list_item"
    And "Lab protocol" "list_item" should appear before "Balance sheet" "list_item"
    And I should not see "Student One" in the "To grade" "block"

  Scenario: An entry opens the grading view of the oldest open submission in one click
    Given I log in as "teacher1"
    When I click on "Cell report" "link" in the "To grade" "block"
    Then the url should match "/mod/assign/view\.php\?id=[0-9]+&action=grader&userid=[0-9]+"

  Scenario: A tutor with separate groups sees only the own group
    When I log in as "tutor1"
    Then I should see "1 to grade in 1 activity" in the "To grade" "block"
    And I should see "1 submission to grade" in the "Cell report" "list_item"
    And I should not see "Balance sheet" in the "To grade" "block"

  Scenario: A teacher without open grading sees that all is graded
    Given the following "courses" exist:
      | fullname  | shortname |
      | Didactics | DID       |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher3 | Teacher   | Three    | teacher3@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher3 | DID    | editingteacher |
      | student1 | DID    | student        |
    And the following "activities" exist:
      | activity | name    | course | idnumber | assignsubmission_onlinetext_enabled |
      | assign   | Planned | DID    | ASSIGN4  | 1                                   |
    When I log in as "teacher3"
    Then I should see "All graded" in the "To grade" "block"
    And ".block-ltqgrading-list" "css_element" should not exist

  Scenario: A quiz attempt with an essay links to the manual grading of the question
    Given the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | CHE       | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype | name    | questiontext          |
      | Test questions   | essay | Essay 1 | Describe the reaction |
    And the following "activities" exist:
      | activity | name           | course | idnumber |
      | quiz     | Reaction check | CHE    | QUIZ1    |
    And quiz "Reaction check" contains the following questions:
      | question | page |
      | Essay 1  | 1    |
    And user "student1" has attempted "Reaction check" with responses:
      | slot | response          |
      | 1    | It gets very warm |
    When I log in as "teacher2"
    Then I should see "1 attempt to grade" in the "Reaction check" "list_item"
    And I click on "Reaction check" "link" in the "To grade" "block"
    And the url should match "/mod/quiz/report\.php\?id=[0-9]+&mode=grading&slot=1&qid=[0-9]+&grade=needsgrading"
    And I should see "Essay 1"

  Scenario: A person without a teaching role does not get the block
    When I log in as "student1"
    Then "To grade" "block" should not exist
    And ".block-ltqgrading" "css_element" should not exist

  Scenario: With the feature switched off the block is missing
    Given the ltq grading feature is switched off
    When I log in as "teacher1"
    Then "To grade" "block" should not exist
    And ".block-ltqgrading" "css_element" should not exist
