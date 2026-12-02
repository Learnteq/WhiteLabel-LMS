@block @block_ltqgrading @javascript @accessibility
Feature: Accessibility of the block To grade
  In order to use the block with assistive technology and the keyboard
  As a teacher
  I need a block that meets the accessibility standards in light and dark mode, also on a narrow screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname   | shortname |
      | Accounting | ACC       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | ACC    | editingteacher |
      | student1 | ACC    | student        |
    And the following "activities" exist:
      | activity | name      | course | idnumber | assignsubmission_onlinetext_enabled | submissiondrafts | duedate       |
      | assign   | Task 1    | ACC    | ASSIGN1  | 1                                   | 0                | ##yesterday## |
      | assign   | Task 2    | ACC    | ASSIGN2  | 1                                   | 0                |               |
      | assign   | Task 3    | ACC    | ASSIGN3  | 1                                   | 0                |               |
      | assign   | Task 4    | ACC    | ASSIGN4  | 1                                   | 0                |               |
      | assign   | Task 5    | ACC    | ASSIGN5  | 1                                   | 0                |               |
      | assign   | Task 6    | ACC    | ASSIGN6  | 1                                   | 0                | ##tomorrow##  |
    And the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext |
      | Task 1 | student1 | Answer     |
      | Task 2 | student1 | Answer     |
      | Task 3 | student1 | Answer     |
      | Task 4 | student1 | Answer     |
      | Task 5 | student1 | Answer     |
      | Task 6 | student1 | Answer     |
    And the ltq grading submission of "student1" in "ASSIGN1" was made "6" hours ago
    And the ltq grading submission of "student1" in "ASSIGN2" was made "5" hours ago
    And the ltq grading submission of "student1" in "ASSIGN3" was made "4" hours ago
    And the ltq grading submission of "student1" in "ASSIGN4" was made "3" hours ago
    And the ltq grading submission of "student1" in "ASSIGN5" was made "2" hours ago
    And the following "blocks" exist:
      | blockname  | contextlevel | reference | pagetypepattern | defaultregion |
      | ltqgrading | System       | 1         | my-index        | content       |

  Scenario: The block meets the standards with Boost, also at 320 pixels
    Given I log in as "teacher1"
    When I am on homepage
    Then I should see "6 to grade in 6 activities" in the "To grade" "block"
    And the "To grade" "block" should meet accessibility standards
    And I change the viewport size to "320x800"
    And I reload the page
    And the "To grade" "block" should meet accessibility standards

  Scenario: Further activities open with the keyboard
    Given I log in as "teacher1"
    And I am on homepage
    And the further activities of the ltq grading block are closed
    And "Task 6" "link" in the "To grade" "block" should not be visible
    When I set the focus on the ".block-ltqgrading-moresummary" "css_element"
    And I press the enter key
    Then the further activities of the ltq grading block are open
    And "Task 6" "link" in the "To grade" "block" should be visible
    And the "To grade" "block" should meet accessibility standards
    And I press the space key
    And the further activities of the ltq grading block are closed
    And "Task 6" "link" in the "To grade" "block" should not be visible

  Scenario Outline: The block meets the standards with theme_ltq in <mode> mode
    Given the ltq grading site uses the ltq theme in "<mode>" mode for "teacher1"
    And I log in as "teacher1"
    When I am on homepage
    Then the "To grade" "block" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
