@local @local_ltqcontent
Feature: Metadata of a course in the course settings
  In order to make a course easier to find and reuse
  As a teacher
  I need to describe the course with structured metadata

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

  Scenario: A teacher stores and changes the metadata of a course
    Given I am on the "Course 1" "course editing" page logged in as "teacher1"
    And I should see "Content metadata"
    When I set the following fields to these values:
      | Learning objectives      | Name the steps of hand hygiene |
      | Level                    | Introductory                   |
      | Learning time in minutes | 90                             |
      | Language of the content  | German                         |
      | Origin of the content    | From a template                |
    And I press "Save and display"
    Then I should see "About this course"
    And I should see "Name the steps of hand hygiene" in the ".local-ltqcontent-metadata" "css_element"
    And I should see "90 minutes" in the ".local-ltqcontent-metadata" "css_element"
    And I should not see "From a template" in the ".local-ltqcontent-metadata" "css_element"
    And I am on the "Course 1" "course editing" page
    And the following fields match these values:
      | Learning objectives      | Name the steps of hand hygiene |
      | Level                    | Introductory                   |
      | Learning time in minutes | 90                             |
      | Origin of the content    | From a template                |
    And I set the following fields to these values:
      | Level                    | Not set |
      | Learning time in minutes |         |
    And I press "Save and display"
    And I should not see "90 minutes"
    And I should see "Name the steps of hand hygiene" in the ".local-ltqcontent-metadata" "css_element"

  Scenario: Wrong input is refused with a message at the field
    Given I am on the "Course 1" "course editing" page logged in as "teacher1"
    When I set the following fields to these values:
      | Learning time in minutes | ninety          |
      | Origin of the content    | Machine-created |
    And I press "Save and display"
    Then I should see "Enter a whole number of minutes from 1 to 99999."
    And I should see "This origin needs the role that reviewed the content."
    And I should see "This origin needs the date of the review."

  Scenario: The section is missing without the capability
    Given the following "permission overrides" exist:
      | capability                    | permission | role           | contextlevel | reference |
      | local/ltqcontent:editmetadata | Prohibit   | editingteacher | Course       | C1        |
    When I am on the "Course 1" "course editing" page logged in as "teacher1"
    Then I should not see "Content metadata"
