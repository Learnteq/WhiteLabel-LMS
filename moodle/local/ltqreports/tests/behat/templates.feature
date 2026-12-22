@local @local_ltqreports
Feature: Report templates for the custom reports of the core
  In order to get meaningful reports within minutes and without SQL
  As a training manager
  I need ready-made templates that create ordinary custom reports

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
      | student1 | Stefan    | Student  | student1@example.com |
    And the following "roles" exist:
      | shortname     | name          | archetype |
      | reportcreator | Reportcreator |           |
    And the following "permission overrides" exist:
      | capability                | permission | role          | contextlevel | reference |
      | moodle/reportbuilder:edit | Allow      | reportcreator | System       |           |
    And the following "role assigns" exist:
      | user     | role          | contextlevel | reference |
      | manager1 | reportcreator | System       |           |
    And the following "courses" exist:
      | fullname    | shortname | enablecompletion |
      | Fire safety | C1        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |

  Scenario: The custom reports page leads to at least eight templates
    Given I log in as "manager1"
    And I am on the "local_ltqreports > Custom reports" page
    When I follow "Report templates"
    Then I should see "Course completion by course" in the "local-ltqreports-templates" "table"
    And I should see "Completion rate by course" in the "local-ltqreports-templates" "table"
    And I should see "Completion by category" in the "local-ltqreports-templates" "table"
    And I should see "Inactive participants, 30 days" in the "local-ltqreports-templates" "table"
    And I should see "Enrolments in a period" in the "local-ltqreports-templates" "table"
    And I should see "Enrolments by course, last 30 days" in the "local-ltqreports-templates" "table"
    And I should see "Last course access" in the "local-ltqreports-templates" "table"
    And I should see "Enrolled, never in the course" in the "local-ltqreports-templates" "table"

  Scenario: A template creates an ordinary custom report
    Given I log in as "manager1"
    And I am on the "local_ltqreports > Templates" page
    And I should see "0" in the "Course completion by course" "table_row"
    When I click on "Create report" "button" in the "Course completion by course" "table_row"
    Then I should see "Report created from the template."
    And I should see "Course completion by course"
    And I am on the "local_ltqreports > Templates" page
    And I should see "1" in the "Course completion by course" "table_row"
    And I am on the "local_ltqreports > Custom reports" page
    And I should see "Course completion by course"

  Scenario: With the feature switched off there are no template buttons
    Given I log in as "manager1"
    And I am on the "local_ltqreports > Templates" page
    And I click on "Create report" "button" in the "Inactive participants, 30 days" "table_row"
    And the ltq report templates feature is switched off
    When I am on the "local_ltqreports > Custom reports" page
    Then I should not see "Report templates"
    And I should see "Inactive participants, 30 days"
    And I am on the "local_ltqreports > Templates" page
    And I should see "Report templates are switched off."
    And "Create report" "button" should not exist
