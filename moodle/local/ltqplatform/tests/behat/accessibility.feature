@local @local_ltqplatform @javascript @accessibility
Feature: Accessibility of the banner and of the exam registration
  In order to use the platform functions with assistive technology
  As an administrator or teacher
  I need the banner and the section in the quiz settings to meet the accessibility standards and to work with the keyboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Exam 1 | C1     |

  Scenario: The banner meets the standards and is closed with the keyboard
    Given the ltq platform account limit is at the warning level "80"
    And the ltq platform delivers the following notices:
      | id      | title       | body          |
      | release | New release | Short notice. |
    And I log in as "admin"
    And the ltq platform page is at rest
    Then the page should meet accessibility standards
    And I set the focus on the "Read the notices" "link"
    And I press the shift tab key
    And the focused element is "Hide" "button"
    And I press the enter key
    And I should see "The notice is hidden until a higher warning level is reached."
    And the ltq platform page is at rest
    And the page should meet accessibility standards

  Scenario: The banner fits a narrow screen
    Given the ltq platform account limit is at the warning level "100"
    And I change the viewport size to "320x800"
    And I log in as "admin"
    And the ltq platform page is at rest
    Then the ltq platform page should not scroll horizontally
    And the page should meet accessibility standards

  Scenario: The section and the refusal in the quiz settings meet the standards
    Given the ltq platform is connected
    And the ltq platform planner answers "reject"
    And I am on the "Exam 1" "quiz activity editing" page logged in as "teacher1"
    And I expand all fieldsets
    When I set the focus on the "ltqplatform_examreserve" "field"
    And I press the space key
    And I press the tab key
    And the focused element is "ltqplatform_examstart[day]" "field"
    And the ltq platform page is at rest
    # The settings form of the quiz belongs to the core; the check covers the section of this plugin.
    Then the "#id_local_ltqplatform_exam" "css_element" should meet accessibility standards
    And I set the following fields to these values:
      | Expected participants       | 900  |
    And I press "Save and display"
    And I should see "At most 300 participants can be reserved."
    And the ltq platform page is at rest
    And the "#user-notifications" "css_element" should meet accessibility standards
    And I am on the "Exam 1" "quiz activity editing" page
    And I expand all fieldsets
    And the ltq platform page is at rest
    And the "#id_local_ltqplatform_exam" "css_element" should meet accessibility standards
    And the "aria-describedby" attribute of "ltqplatform_examreserve" "field" should contain "local-ltqplatform-examstatus"
    And the "role" attribute of "#local-ltqplatform-examstatus" "css_element" should contain "status"
