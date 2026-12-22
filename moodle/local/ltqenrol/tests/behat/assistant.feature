@local @local_ltqenrol
Feature: Enrolment assistant of a course
  In order to set up how people get into a course without switching between pages
  As a teacher or manager
  I need one page for self enrolment, guest access, cohort sync and course meta link

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
      | student1 | Lea       | Learner  | student1@example.com |
      | student2 | Sam       | Sleeper  | student2@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
      | Course 2 | C2        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student1 | C2     | student        |
    And the following "cohorts" exist:
      | name     | idnumber |
      | Cohort 1 | CH1      |
    And the following "cohort members" exist:
      | user     | cohort |
      | student2 | CH1    |
    And the following config values are set as admin:
      | enrol_plugins_enabled | manual,guest,self,cohort,meta |

  Scenario: A teacher switches on self enrolment with a key in three clicks
    Given I am on the "Course 1" course page logged in as teacher1
    When I navigate to "Enrolment assistant" in current page administration
    And I set the field "Persons may enrol themselves" to "1"
    And I set the field "Enrolment key" to "Schluessel-2026"
    And I press "Save changes"
    Then I should see "Self enrolment switched on."
    And the field "Persons may enrol themselves" matches value "1"
    And I follow "All enrolment methods and further settings"
    And I should see "Self enrolment"

  Scenario: Guest access is switched on and off again
    Given I log in as "teacher1"
    When I visit the ltq enrolment assistant of "C1"
    And I set the field "Guests may view the course" to "1"
    And I press "Save changes"
    Then I should see "Guest access switched on."
    When I set the field "Guests may view the course" to "0"
    And I press "Save changes"
    Then I should see "Guest access switched off."
    When I press "Save changes"
    Then I should see "Nothing changed."

  Scenario: A cohort sync enrols the members of the cohort
    Given I log in as "admin"
    When I visit the ltq enrolment assistant of "C1"
    And I set the field "Add cohort" to "Cohort 1"
    And I press "Save changes"
    Then I should see "Cohort sync added"
    And I should see "Cohort 1" in the "local-ltqenrol" "region"
    And I am on the "Course 1" "enrolled users" page
    And I should see "Sam Sleeper"

  Scenario: The same cohort is not added twice
    Given I log in as "admin"
    And I visit the ltq enrolment assistant of "C1"
    And I set the field "Add cohort" to "Cohort 1"
    And I press "Save changes"
    When I set the field "Add cohort" to "Cohort 1"
    And I press "Save changes"
    Then I should see "Cohort is already synchronised with selected role"
    And I should not see "Cohort sync added"

  Scenario: A required key is asked for
    Given the following config values are set as admin:
      | requirepassword | 1 | enrol_self |
    And I log in as "teacher1"
    When I visit the ltq enrolment assistant of "C1"
    And I set the field "Persons may enrol themselves" to "1"
    And I press "Save changes"
    Then I should see "Required"
    And I should not see "Self enrolment switched on."

  Scenario: A participant gets an error instead of the assistant
    Given I log in as "student1"
    When I visit the ltq enrolment assistant of "C1"
    Then I should see "Sorry, but you do not currently have permissions to do that"
    And I should not see "Save changes"

  Scenario: With the feature switched off the assistant is missing
    Given the ltq enrolment assistant feature is switched off
    And I log in as "teacher1"
    When I visit the ltq enrolment assistant of "C1"
    Then I should see "This feature is switched off."
    And I should not see "Save changes"
