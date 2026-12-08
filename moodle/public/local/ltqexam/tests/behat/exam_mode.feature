@local @local_ltqexam
Feature: Exam mode with session protection and visible saving
  In order to lose no answers through a timeout or a lost connection
  As a learner
  I need to see in an exam that my answers are saved and how long my session is kept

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

  Scenario: A teacher switches the exam mode on in the settings of a quiz
    Given I am on the "Exam quiz" "quiz activity editing" page logged in as "teacher1"
    And I should see "Exam mode" in the "#id_local_ltqexam_header" "css_element"
    When I set the following fields to these values:
      | local_ltqexam_enabled      | 1          |
      | Saving interval            | 30 seconds |
      | local_ltqexam_extensionmin | 5 minutes  |
    And I click on "Save and return to course" "button" in the "region-main" "region"
    And I am on the "Exam quiz" "quiz activity editing" page
    Then the field "local_ltqexam_enabled" matches value "1"
    And the field "Saving interval" matches value "30 seconds"
    And the field "local_ltqexam_extensionmin" matches value "5 minutes"

  Scenario: The attempt page shows the exam mode, the saving interval and the protected session
    Given the ltq exam mode is on for quiz "Exam quiz" with saving every "30" seconds
    And user "student1" has started an attempt at quiz "Exam quiz"
    When I am on the "Exam quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    Then I should see "Exam mode" in the "local-ltqexam-status" "region"
    And I should see "Your answers are saved automatically every 30 seconds after a change." in the "local-ltqexam-status" "region"
    And I should see "Your session is kept during the attempt until" in the "local-ltqexam-status" "region"
    And the ltq exam response header "Cache-Control" should contain "no-store"
    And I click on "Finish attempt ..." "button" in the "region-main" "region"
    And I should see "Your answers saved so far are kept in the attempt." in the "local-ltqexam-status" "region"
    And I should see "Your session is kept during the attempt until" in the "local-ltqexam-status" "region"

  Scenario: Without an end of the attempt the learner is told about the warning
    Given the ltq exam mode is on for quiz "Practice quiz" with saving every "60" seconds
    And user "student1" has started an attempt at quiz "Practice quiz"
    When I am on the "Practice quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    Then I should see "Before your session ends you get a warning and can extend the session." in the "local-ltqexam-status" "region"

  Scenario: Pages of a quiz in exam mode are not stored, the review shows no status
    Given the ltq exam mode is on for quiz "Exam quiz" with saving every "60" seconds
    And user "student1" has attempted "Exam quiz" with responses:
      | slot | response |
      | 1    | True     |
    And user "student1" has attempted "Practice quiz" with responses:
      | slot | response |
      | 1    | True     |
    When I am on the "Exam quiz > student1 > Attempt 1" "mod_quiz > Attempt review" page logged in as "student1"
    Then the ltq exam response header "Cache-Control" should contain "no-store"
    And "local-ltqexam-status" "region" should not exist
    And I am on the "Practice quiz > student1 > Attempt 1" "mod_quiz > Attempt review" page
    And the ltq exam response header "Cache-Control" should not contain "no-store"

  Scenario: Without exam mode the attempt page stays unchanged
    Given the ltq exam mode is off for quiz "Exam quiz"
    And user "student1" has started an attempt at quiz "Exam quiz"
    When I am on the "Exam quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    Then I should see "First question" in the "region-main" "region"
    And "local-ltqexam-status" "region" should not exist

  Scenario: With the feature switched off there is no exam mode and no section in the settings
    Given the ltq exam mode is on for quiz "Exam quiz" with saving every "60" seconds
    And the ltq exam feature is switched off
    And user "student1" has started an attempt at quiz "Exam quiz"
    When I am on the "Exam quiz > student1 > Attempt 1 > 1" "mod_quiz > Attempt view" page logged in as "student1"
    Then "local-ltqexam-status" "region" should not exist
    And I log out
    And I am on the "Exam quiz" "quiz activity editing" page logged in as "teacher1"
    And "#id_local_ltqexam_header" "css_element" should not exist
