@local @local_ltqcontent
Feature: Display of metadata and origin on course and activity pages
  In order to know where content comes from and what it is about
  As a learner
  I need to see the metadata and the origin as text, and nothing when no value is set

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And the following "activities" exist:
      | activity | name    | course | idnumber |
      | page     | Page A  | C1     | PAGEA    |
      | page     | Page B  | C1     | PAGEB    |
      | page     | Page C  | C1     | PAGEC    |

  Scenario: Only stored values are shown and manual content carries no marking
    Given the following "local_ltqcontent > metadata" exist:
      | activity | provenance | provenancemethod | level        | durationmin |
      | PAGEA    | imported   | Package import   |              |             |
      | PAGEB    | manual     |                  | introductory | 20          |
    When I am on the "Page A" "page activity" page logged in as "student1"
    Then I should see "Imported (Package import)" in the ".local-ltqcontent-provenance" "css_element"
    And I am on the "Page B" "page activity" page
    And I should see "Introductory" in the ".local-ltqcontent-metadata" "css_element"
    And I should see "20 minutes" in the ".local-ltqcontent-metadata" "css_element"
    And ".local-ltqcontent-provenance" "css_element" should not exist
    And I should not see "Created by people"
    And I am on the "Page C" "page activity" page
    And ".local-ltqcontent-metadata" "css_element" should not exist

  Scenario: The origin stays when the setting of the display is off only for the page, not in the data
    Given the following "local_ltqcontent > metadata" exist:
      | activity | provenance |
      | PAGEA    | imported   |
    And the following config values are set as admin:
      | display | 0 | local_ltqcontent |
    When I am on the "Page A" "page activity" page logged in as "student1"
    Then ".local-ltqcontent-metadata" "css_element" should not exist
    And the following config values are set as admin:
      | display | 1 | local_ltqcontent |
    And I reload the page
    And I should see "Imported" in the ".local-ltqcontent-provenance" "css_element"

  Scenario: Course metadata appear on the course page
    Given the following "local_ltqcontent > metadata" exist:
      | course | objective              | lang |
      | C1     | Basics of hand hygiene | de   |
    When I am on the "Course 1" course page logged in as student1
    Then I should see "About this course"
    And I should see "Basics of hand hygiene" in the ".local-ltqcontent-metadata" "css_element"
    And I should see "German" in the ".local-ltqcontent-metadata" "css_element"
