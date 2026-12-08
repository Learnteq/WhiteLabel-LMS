@local @local_ltqcontent
Feature: Metadata and origin of an activity in the activity settings
  In order to label the origin of content and describe it
  As a teacher
  I need to store metadata in the settings of an activity, and learners need to see the origin as text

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

  Scenario: A teacher marks an activity as machine-created and learners see the origin
    Given I am on the "Hand hygiene" "page activity editing" page logged in as "teacher1"
    And I should see "Content metadata"
    When I set the following fields to these values:
      | Learning objectives                | Clean hands before every contact |
      | Origin of the content              | Machine-created                  |
      | Method of creation                 | Text generation                  |
      | Reviewed by (role)                 | Teacher                          |
      | id_ltqcontent_timereviewed_enabled | 1                                |
      | id_ltqcontent_timereviewed_day     | 30                               |
      | id_ltqcontent_timereviewed_month   | November                         |
      | id_ltqcontent_timereviewed_year    | 2026                             |
    And I press "Save and display"
    Then I should see "About this activity"
    And I should see "Machine-created (Text generation), reviewed by Teacher on 30 November 2026"
    And I should see "Origin of the content:" in the ".local-ltqcontent-provenance .visually-hidden" "css_element"
    And I log out
    And I am on the "Hand hygiene" "page activity" page logged in as "student1"
    And I should see "Machine-created (Text generation), reviewed by Teacher on 30 November 2026"
    And I should see "Clean hands before every contact" in the ".local-ltqcontent-metadata" "css_element"

  Scenario: The stored values are shown again in the form
    Given the following "local_ltqcontent > metadata" exist:
      | activity | objective | level    | provenance | provenancemethod |
      | PAGE1    | Steps     | advanced | imported   | Package import   |
    When I am on the "Hand hygiene" "page activity editing" page logged in as "teacher1"
    Then the following fields match these values:
      | Learning objectives   | Steps          |
      | Level                 | Advanced       |
      | Origin of the content | Imported       |
      | Method of creation    | Package import |

  Scenario: Students cannot edit the metadata
    Given the following "permission overrides" exist:
      | capability                    | permission | role    | contextlevel | reference |
      | moodle/course:manageactivities | Allow     | student | Course       | C1        |
    When I am on the "Hand hygiene" "page activity editing" page logged in as "student1"
    Then I should not see "Content metadata"
