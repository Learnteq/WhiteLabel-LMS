@block @block_ltqnext
Feature: Next up on the dashboard
  In order to continue learning without searching
  As a learner
  I need the next open activity across my courses on the dashboard, or a clear message when nothing is open

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
      | student2 | Student   | Two      | student2@example.com |
    And the following "courses" exist:
      | fullname                | shortname | enablecompletion |
      | Business administration | BA        | 1                |
      | Statistics              | ST        | 1                |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | BA     | student |
      | student1 | ST     | student |
    And the following "activities" exist:
      | activity | name         | course | idnumber | completion | duedate      | assignsubmission_onlinetext_enabled |
      | page     | Reading list | ST     | PAGE1    | 1          |              |                                     |
      | assign   | Case study   | BA     | ASSIGN1  | 1          | ##tomorrow## | 1                                   |
    And the following "blocks" exist:
      | blockname | contextlevel | reference | pagetypepattern | defaultregion |
      | ltqnext   | System       | 1         | my-index        | content       |

  Scenario: The activity with the next deadline comes first and opens in one click
    When I log in as "student1"
    Then "Next up" "block" should exist
    And I should see "Case study" in the ".block-ltqnext-title" "css_element"
    And I should see "Business administration" in the ".block-ltqnext-course" "css_element"
    And I should see "Due" in the ".block-ltqnext-meta" "css_element"
    And I should see "Reading list" in the ".block-ltqnext-list" "css_element"
    And I should see "Course Statistics" in the ".block-ltqnext-list" "css_element"
    And I click on "Continue learning" "link" in the ".block-ltqnext-card" "css_element"
    And "Add submission" "button" should exist

  Scenario: All activities completed shows all done with the course catalogue
    Given the ltq next activity "PAGE1" is completed by "student1"
    And the ltq next activity "ASSIGN1" is completed by "student1"
    When I log in as "student1"
    Then I should see "All done" in the "Next up" "block"
    And "Open course catalogue" "link" should exist in the "Next up" "block"
    And ".block-ltqnext-card" "css_element" should not exist

  Scenario: A person without courses gets a hint instead of an empty area
    When I log in as "student2"
    Then I should see "No courses yet" in the "Next up" "block"
    And "Open course catalogue" "link" should exist in the "Next up" "block"

  Scenario: With the feature switched off the block is missing
    Given the ltq next feature is switched off
    When I log in as "student1"
    Then "Next up" "block" should not exist
    And ".block-ltqnext" "css_element" should not exist

  Scenario: The list of further activities can be collapsed and shortened without JavaScript
    Given the following "activities" exist:
      | activity | name           | course | idnumber | completion |
      | page     | Second reading | BA     | PAGE2    | 1          |
    And the ltq next activity "ASSIGN1" is completed by "student1"
    When I log in as "student1"
    Then I should see "Reading list" in the "Next up" "block"
    And I should see "Second reading" in the "Next up" "block"
    And ".block-ltqnext-list .block-ltqnext-entry" "css_element" should exist
    And I press "Further activities"
    And ".block-ltqnext-list[hidden]" "css_element" should exist
    And the "aria-expanded" attribute of "Further activities" "button" should contain "false"
    And I press "Further activities"
    And ".block-ltqnext-list[hidden]" "css_element" should not exist
    And I set the field "Further activities shown" to "1"
    And I press "Apply"
    And the field "Further activities shown" matches value "1"
