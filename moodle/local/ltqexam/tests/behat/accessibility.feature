@local @local_ltqexam @javascript @accessibility
Feature: Accessibility of the exam mode
  In order to follow the saving and keep my session with assistive technology and the keyboard
  As a learner
  I need a status with a polite live region and a warning with a button that meet the accessibility standards

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lea       | Learner  | student1@example.com |
      | teacher1 | Tobias    | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name          | course | idnumber | timelimit |
      | quiz     | Exam quiz     | C1     | exam1    | 5400      |
      | quiz     | Practice quiz | C1     | quiz2    | 0         |
      | qbank    | Exam bank     | C1     | qbank1   |           |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | qbank1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name | questiontext   |
      | Test questions   | truefalse | TF1  | First question |
    And quiz "Exam quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And quiz "Practice quiz" contains the following questions:
      | question | page |
      | TF1      | 1    |
    And the ltq exam mode is on for quiz "Exam quiz" with saving every "15" seconds
    And the ltq exam mode is on for quiz "Practice quiz" with saving every "15" seconds

  Scenario: The status box with its live region meets the standards with Boost, also at 320 pixels
    Given user "student1" has started an attempt at quiz "Exam quiz"
    When I am on the "Exam quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    Then "[role='status'][aria-live='polite']" "css_element" should exist in the "local-ltqexam-status" "region"
    And the "local-ltqexam-status" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And I reload the page
    And the "local-ltqexam-status" "region" should meet accessibility standards

  Scenario: A changed answer is saved and announced without moving the focus
    Given user "student1" has started an attempt at quiz "Exam quiz"
    And I am on the "Exam quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    When I click on "True" "radio" in the "First question" "question"
    And I wait "20" seconds
    Then I should see "Saved at" in the "local-ltqexam-status" "region"
    And the focused element is "True" "radio" in the "First question" "question"
    And the "local-ltqexam-status" "region" should meet accessibility standards

  Scenario: The session warning offers "Extend session" for the keyboard
    Given the ltq exam site has a session timeout of "300" seconds
    And user "student1" has started an attempt at quiz "Practice quiz"
    And I am on the "Practice quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    When I wait "5" seconds
    Then I should see "Your session ends in" in the "local-ltqexam-status" "region"
    And the "local-ltqexam-status" "region" should meet accessibility standards
    And I set the focus on the "#local-ltqexam-status button[data-action=extend]" "css_element"
    And I press the enter key
    And I should see "Session extended until" in the "local-ltqexam-status" "region"
    And I should not see "Your session ends in" in the "local-ltqexam-status" "region"
    And the ltq exam session log of "student1" should have "1" "warned" entries
    And the ltq exam session log of "student1" should have "1" "extended" entries

  Scenario: The section in the settings form meets the standards
    Given I am on the "Exam quiz" "quiz activity editing" page logged in as "teacher1"
    When I expand all fieldsets
    Then the "#id_local_ltqexam_header" "css_element" should meet accessibility standards

  Scenario Outline: The status box meets the standards with theme_ltq in <mode> mode
    Given the ltq exam site uses the ltq theme in "<mode>" mode for "student1"
    And the ltq exam site has a session timeout of "300" seconds
    And user "student1" has started an attempt at quiz "Practice quiz"
    When I am on the "Practice quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    And I wait "5" seconds
    Then I should see "Your session ends in" in the "local-ltqexam-status" "region"
    And the "local-ltqexam-status" "region" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
