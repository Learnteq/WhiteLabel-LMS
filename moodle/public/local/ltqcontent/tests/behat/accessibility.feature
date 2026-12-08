@local @local_ltqcontent @javascript @accessibility
Feature: Accessibility of the metadata section, the display and the field profiles
  In order to use the metadata with assistive technology
  As a teacher, learner or administrator
  I need the section, the display and the field profiles to meet the accessibility standards and to work with the keyboard

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name         | course | idnumber |
      | page     | Hand hygiene | C1     | PAGE1    |

  Scenario: The section of the activity form shows the dependent fields and meets the standards
    Given I am on the "Hand hygiene" "page activity editing" page logged in as "teacher1"
    When I expand all fieldsets
    And I wait until the page is ready
    And "Learning objectives" "field" should be visible
    And I set the field "Origin of the content" to "Machine-created"
    And I wait until the page is ready
    Then "Method of creation" "field" should be visible
    And "Reviewed by (role)" "field" should be visible
    And the "#id_local_ltqcontent_metadata" "css_element" should meet accessibility standards

  Scenario: The section of the course form meets the standards
    Given I am on the "Course 1" "course editing" page logged in as "teacher1"
    When I expand all fieldsets
    And I wait until the page is ready
    And "Learning objectives" "field" should be visible
    Then the "#id_local_ltqcontent_metadata" "css_element" should meet accessibility standards

  Scenario: The display of the origin meets the standards, also on a narrow screen
    Given the following "local_ltqcontent > metadata" exist:
      | activity | objective | durationmin | provenance | provenancemethod | reviewerrole   | timereviewed |
      | PAGE1    | Steps     | 15          | machine    | Text generation  | editingteacher | 2026-11-30   |
    And I change the viewport size to "320x800"
    When I am on the "Hand hygiene" "page activity" page logged in as "student1"
    Then I should see "Machine-created (Text generation)"
    And the page should meet accessibility standards

  Scenario: The field profiles meet the standards
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    And the page should meet accessibility standards
    When I click on "Edit field profile Content only" "link"
    Then I should see "Preview of a response"
    And the page should meet accessibility standards
