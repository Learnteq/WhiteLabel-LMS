@local @local_ltqassessment
Feature: Grade scheme assistant
  In order to set up the gradebook without knowing aggregation types
  As a teacher
  I need a guided assistant with a preview of the final grade

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tobias    | Teacher  | teacher1@example.com |
      | student1 | Lea       | Learner  | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "grade items" exist:
      | itemname      | course | grademax |
      | Expose        | C1     | 10       |
      | Search log    | C1     | 15       |
      | Draft         | C1     | 50       |
      | Final paper   | C1     | 30       |
      | Peer feedback | C1     | 20       |
    And the following "grade grades" exist:
      | gradeitem     | user     | grade |
      | Expose        | student1 | 10    |
      | Search log    | student1 | 15    |
      | Draft         | student1 | 10    |

  Scenario: Weighted categories in four steps with preview, then undo
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage
    When I navigate to "Set up grade scheme" in current page administration
    Then I should see "Step 1 of 4: Scheme" in the "local-ltqassessment-gradescheme" "region"
    And I set the field "Weighted categories" to "1"
    And I set the field "Grade letters" to "University grades 1,0 to 5,0"
    And I set the field "Category 1" to "Expose part"
    And I set the field "Category 2" to "Paper part"
    And I press "Next"
    Then I should see "Step 2 of 4: Assignment" in the "local-ltqassessment-gradescheme" "region"
    And I set the following fields to these values:
      | Expose (10 points)        | Expose part |
      | Search log (15 points)    | Expose part |
      | Draft (50 points)         | Paper part  |
      | Final paper (30 points)   | Paper part  |
      | Peer feedback (20 points) | Paper part  |
    And I press "Next"
    Then I should see "Step 3 of 4: Weights" in the "local-ltqassessment-gradescheme" "region"
    And I set the field "Expose part (25 points), weight in percent" to "40"
    And I set the field "Paper part (100 points), weight in percent" to "50"
    And I press "Next"
    Then I should see "Sum 90 %. The weights must add up to 100 %. Adjust the category \"Paper part\"." in the "local-ltqassessment-gradescheme" "region"
    And I should see "Step 3 of 4: Weights" in the "local-ltqassessment-gradescheme" "region"
    And I set the field "Paper part (100 points), weight in percent" to "60"
    And I press "Next"
    Then I should see "Step 4 of 4: Preview" in the "local-ltqassessment-gradescheme" "region"
    And I should see "0.4 × 92 % + 0.6 × 85 % = 87.80 %" in the "local-ltqassessment-gradescheme" "region"
    And I should see "1 of 1 participants with grades get a different final grade." in the "local-ltqassessment-gradescheme" "region"
    And I press "Save scheme"
    Then I should see "Confirm that you checked the preview." in the "local-ltqassessment-gradescheme" "region"
    And I set the field "I checked the preview and want to save the scheme in the gradebook." to "1"
    And I press "Save scheme"
    Then I should see "The grade scheme was saved." in the "region-main" "region"
    And I should see "Undo last change" in the "local-ltqassessment-gradescheme" "region"
    And I am on the "Course 1" "grades > gradebook setup" page
    And I should see "Expose part" in the "#grade_edit_tree_table" "css_element"
    And I should see "Paper part" in the "#grade_edit_tree_table" "css_element"
    And I open the ltq grade scheme assistant of course "C1"
    And I press "Undo last change"
    And I press "Continue"
    Then I should see "The last change of the grade scheme was undone." in the "region-main" "region"
    And I am on the "Course 1" "grades > gradebook setup" page
    And I should not see "Expose part" in the "#grade_edit_tree_table" "css_element"

  Scenario: A category without points blocks saving
    Given I log in as "teacher1"
    And I open the ltq grade scheme assistant of course "C1"
    And I set the field "Category 1" to "Exams"
    And I set the field "Category 2" to "Empty"
    And I press "Next"
    And I set the field "Expose (10 points)" to "Exams"
    And I press "Next"
    Then I should see "The category \"Empty\" has a maximum of 0 points." in the "local-ltqassessment-gradescheme" "region"
    And I should see "Step 2 of 4: Assignment" in the "local-ltqassessment-gradescheme" "region"

  Scenario: Students and the switched off feature have no assistant
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    Then "Set up grade scheme" "link" should not exist in the ".secondary-navigation" "css_element"
    And I log out
    And the ltq assessment feature "gradescheme" is switched off
    And I log in as "teacher1"
    And I am on "Course 1" course homepage
    Then "Set up grade scheme" "link" should not exist in the ".secondary-navigation" "css_element"
