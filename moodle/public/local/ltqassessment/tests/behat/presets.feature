@local @local_ltqassessment
Feature: Assessment presets
  In order to set up grading quickly and consistently
  As a teacher
  I need presets of the instance in the settings form of assignments and quizzes

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tobias    | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |

  Scenario: The administrator manages the presets of the instance
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Assessment presets and grade scheme" in site administration
    And I click on "Assessment presets" "link" in the "region-main" "region"
    Then I should see "Term paper with rubric" in the ".local-ltqassessment-presets" "css_element"
    And I should see "Anonymous exam submission" in the ".local-ltqassessment-presets" "css_element"
    And I should see "Self-test" in the ".local-ltqassessment-presets" "css_element"
    When I press "Add preset"
    And I set the following fields to these values:
      | Name             | Lab report          |
      | Description      | Points and comments |
      | Activity type    | Assignment          |
      | Maximum grade    | 40                  |
    And I press "Save changes"
    Then I should see "The preset \"Lab report\" was saved." in the "region-main" "region"
    And I should see "Lab report" in the ".local-ltqassessment-presets" "css_element"
    When I click on "Edit Lab report" "link" in the ".local-ltqassessment-presets" "css_element"
    And I set the field "Name" to "Lab report short"
    And I press "Save changes"
    Then I should see "Lab report short" in the ".local-ltqassessment-presets" "css_element"
    When I click on "Delete Lab report short" "link" in the ".local-ltqassessment-presets" "css_element"
    And I press "Continue"
    Then I should see "The preset \"Lab report short\" was deleted." in the "region-main" "region"
    And I should not see "Lab report short" in the ".local-ltqassessment-presets" "css_element"

  Scenario: A preset fills in anonymous marking before the assignment is saved
    Given I log in as "teacher1"
    And I add a "assign" activity to course "Course 1" section "1"
    When I set the field "Preset" to "Anonymous exam submission"
    And I press "Apply preset"
    Then I should see "The preset \"Anonymous exam submission\" was filled in." in the "region-main" "region"
    And the field "Anonymous submissions" matches value "Yes"
    And the field "Hide grader identity from students" matches value "Yes"
    And the field "Use marking workflow" matches value "Yes"
    And the field "Use marking allocation" matches value "Yes"
    And I set the field "Assignment name" to "Final exam"
    And I press "Save and return to course"
    And I am on the "Final exam" "assign activity editing" page
    And the field "Anonymous submissions" matches value "Yes"
    And the field "Use marking workflow" matches value "Yes"

  Scenario: A preset with a rubric template copies the rubric into the assignment
    Given I log in as "teacher1"
    And I add a "assign" activity to course "Course 1" section "1"
    When I set the field "Preset" to "Term paper with rubric"
    And I press "Apply preset"
    Then the field "Grading method" matches value "Rubric"
    And I set the field "Assignment name" to "Seminar paper"
    And I press "Save and return to course"
    And the ltq assessment assignment "Seminar paper" uses the rubric "Term paper"

  Scenario: The self-test preset sets immediate feedback, unlimited attempts and the weight 0
    Given I log in as "teacher1"
    And I add a "quiz" activity to course "Course 1" section "1"
    When I set the field "Preset" to "Self-test"
    And I press "Apply preset"
    Then the field "How questions behave" matches value "Immediate feedback"
    And the field "Attempts allowed" matches value "Unlimited"
    And I set the field "Name" to "Check yourself"
    And I press "Save and return to course"
    And the ltq assessment quiz "Check yourself" has the weight 0 in the gradebook

  Scenario: Without the feature the settings form has no presets
    Given the ltq assessment feature "presets" is switched off
    And I log in as "teacher1"
    When I add a "assign" activity to course "Course 1" section "1"
    Then I should not see "Assessment preset" in the "region-main" "region"
    And I should see "Grade" in the "region-main" "region"
