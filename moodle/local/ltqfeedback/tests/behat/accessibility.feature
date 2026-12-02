@local @local_ltqfeedback @javascript @accessibility
Feature: Accessibility of My feedback
  In order to use My feedback with assistive technology and the keyboard
  As a learner
  I need a page that meets the accessibility standards in light and dark mode, also on a narrow screen

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Lea       | Learner  | student1@example.com |
    And the following "courses" exist:
      | fullname   | shortname |
      | Accounting | ACC       |
      | Biology    | BIO       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | ACC    | student |
      | student1 | BIO    | student |
    And the following "activities" exist:
      | activity | name          | course | idnumber | assignsubmission_onlinetext_enabled | assignfeedback_comments_enabled |
      | assign   | Balance sheet | ACC    | ASSIGN1  | 1                                   | 1                               |
    And the following "grade items" exist:
      | itemname  | course | grademax |
      | Oral exam | BIO    | 100      |
    And the following "grade grades" exist:
      | gradeitem | user     | grade | feedback               |
      | Oral exam | student1 | 72    | Confident presentation |
    And the ltq feedback assignment "Balance sheet" is graded "87" for "student1" with feedback "Clear structure"
    And "student1" visited ltq feedback "48" hours ago

  Scenario: The page meets the standards with Boost, also at 320 pixels
    Given I log in as "student1"
    When I follow "My feedback" in the user menu
    Then I should see "2 entries" in the "local-ltqfeedback-results" "region"
    And the "local-ltqfeedback" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And I reload the page
    And the "local-ltqfeedback" "region" should meet accessibility standards

  Scenario: The filter works with the keyboard
    Given I log in as "student1"
    And I follow "My feedback" in the user menu
    When I set the field "Course" in the "local-ltqfeedback" "region" to "Biology"
    And I set the focus on the "#local-ltqfeedback .local-ltqfeedback-actions button[type=submit]" "css_element"
    And I press the enter key
    Then I should see "1 entry" in the "local-ltqfeedback-results" "region"
    And I should see "Oral exam" in the "local-ltqfeedback-results" "region"
    And the "local-ltqfeedback" "region" should meet accessibility standards

  Scenario Outline: The page meets the standards with theme_ltq in <mode> mode
    Given the ltq feedback site uses the ltq theme in "<mode>" mode for "student1"
    And I log in as "student1"
    When I follow "My feedback" in the user menu
    Then the "local-ltqfeedback" "region" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
