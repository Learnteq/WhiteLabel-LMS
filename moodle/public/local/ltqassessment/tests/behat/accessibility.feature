@local @local_ltqassessment @javascript @accessibility
Feature: Accessibility of the grade scheme assistant and the presets
  In order to set up grading with assistive technology and the keyboard
  As a teacher
  I need pages and forms that meet the accessibility standards in light and dark mode, also on a narrow screen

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
    And the following "grade items" exist:
      | itemname | course | grademax |
      | Essay    | C1     | 20       |
      | Talk     | C1     | 10       |

  Scenario: All steps of the assistant meet the standards with Boost, also at 320 pixels
    Given I log in as "teacher1"
    And I open the ltq grade scheme assistant of course "C1"
    Then the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I set the field "Weighted categories" to "1"
    And I set the field "Category 1" to "Written"
    And I set the field "Category 2" to "Oral"
    And I press "Next"
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I set the field "Essay (20 points)" to "Written"
    And I set the field "Talk (10 points)" to "Oral"
    And I press "Next"
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I set the field "Written (20 points), weight in percent" to "40"
    And I set the field "Oral (10 points), weight in percent" to "50"
    And I press "Next"
    And I should see "Sum 90 %." in the "local-ltqassessment-gradescheme" "region"
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I set the field "Oral (10 points), weight in percent" to "60"
    And I press "Next"
    And I should see "Step 4 of 4: Preview" in the "local-ltqassessment-gradescheme" "region"
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And I reload the page
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards

  Scenario: The section with the presets meets the standards
    Given I log in as "teacher1"
    And I add a "assign" activity to course "Course 1" section "1"
    When I set the field "Preset" to "Anonymous exam submission"
    And I press "Apply preset"
    Then I should see "The preset \"Anonymous exam submission\" was filled in." in the "region-main" "region"
    And the "#id_ltqassessment_header" "css_element" should meet accessibility standards

  Scenario Outline: The assistant meets the standards with theme_ltq in <mode> mode
    Given the ltq assessment site uses the ltq theme in "<mode>" mode for "teacher1"
    And I log in as "teacher1"
    When I open the ltq grade scheme assistant of course "C1"
    Then the "local-ltqassessment-gradescheme" "region" should meet accessibility standards
    And I press "Next"
    And the "local-ltqassessment-gradescheme" "region" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
