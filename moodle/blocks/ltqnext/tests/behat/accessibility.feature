@block @block_ltqnext @javascript @accessibility
Feature: Accessibility of the block Next up
  In order to use the block with assistive technology and the keyboard
  As a learner
  I need a block that meets the accessibility standards in light and dark mode, also on a narrow screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname                | shortname | enablecompletion |
      | Business administration | BA        | 1                |
      | Statistics              | ST        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BA     | student |
      | student1 | ST     | student |
    And the following "activities" exist:
      | activity | name         | course | idnumber | completion | duedate        | assignsubmission_onlinetext_enabled |
      | page     | Reading list | ST     | PAGE1    | 1          |                |                                     |
      | page     | Methods      | ST     | PAGE2    | 1          |                |                                     |
      | assign   | Case study   | BA     | ASSIGN1  | 1          | ##tomorrow##   | 1                                   |
      | assign   | Late essay   | BA     | ASSIGN2  | 1          | ##yesterday##  | 1                                   |
      | assign   | Exercise     | ST     | ASSIGN3  | 1          | ##+3 days##    | 1                                   |
    And the following "blocks" exist:
      | blockname | contextlevel | reference | pagetypepattern | defaultregion |
      | ltqnext   | System       | 1         | my-index        | content       |
      | ltqnext   | Course       | ST        | course-view-*   | side-pre      |

  Scenario: Dashboard and course page meet the standards with Boost, also at 320 pixels
    Given I log in as "student1"
    When I am on homepage
    Then I should see "Late essay" in the ".block-ltqnext-title" "css_element"
    And the "Next up" "block" should meet accessibility standards
    And I am on "Statistics" course homepage
    And I should see "Reading list" in the ".block-ltqnext-title" "css_element"
    And the "Continue learning" "block" should meet accessibility standards
    And I change the viewport size to "320x800"
    And I am on homepage
    And the "Next up" "block" should meet accessibility standards

  Scenario: The course page with the next deadline meets the standards with Boost in dark mode
    Given the ltq next site uses Boost in "dark" mode for "student1"
    And I log in as "student1"
    When I am on "Statistics" course homepage
    Then I should see "Exercise" in the ".block-ltqnext-nextdue" "css_element"
    And the "Continue learning" "block" should meet accessibility standards
    And I am on homepage
    And the "Next up" "block" should meet accessibility standards

  Scenario: The list of further activities is switched with the keyboard and keeps its state
    Given I log in as "student1"
    And I am on homepage
    When I set the focus on the "Further activities" "button"
    And I press the enter key
    Then the "aria-expanded" attribute of "Further activities" "button" should contain "false"
    And the focused element is "Further activities" "button"
    And "Reading list" "link" should not be visible
    And I reload the page
    And the "aria-expanded" attribute of "Further activities" "button" should contain "false"
    And I set the focus on the "Further activities" "button"
    And I press the space key
    And the "aria-expanded" attribute of "Further activities" "button" should contain "true"
    And "Reading list" "link" should be visible

  Scenario Outline: The block meets the standards with theme_ltq in <mode> mode
    Given the ltq next site uses the ltq theme in "<mode>" mode for "student1"
    And I log in as "student1"
    When I am on homepage
    Then the "Next up" "block" should meet accessibility standards
    And I am on "Statistics" course homepage
    And the "Continue learning" "block" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
