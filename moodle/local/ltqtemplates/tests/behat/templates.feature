@local @local_ltqtemplates
Feature: Course templates: publish, create courses and maintain the library
  In order to build consistent courses quickly
  As a course author
  I need to publish courses as templates and create new courses from released templates

  Background:
    Given the following "categories" exist:
      | name       | idnumber | category |
      | Category A | CATA     | 0        |
      | Category B | CATB     | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mira      | Manager  | manager1@example.com |
      | teacher1 | Tobias    | Teacher  | teacher1@example.com |
      | creator1 | Clara     | Creator  | creator1@example.com |
      | creator2 | Carl      | Creator  | creator2@example.com |
      | manager2 | Max       | Manager  | manager2@example.com |
    And the following "courses" exist:
      | fullname      | shortname | category | enablecompletion |
      | Source course | SRC       | CATA     | 1                |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | manager1 | SRC    | manager        |
      | manager2 | SRC    | manager        |
      | teacher1 | SRC    | editingteacher |
    And the following "role assigns" exist:
      | user     | role          | contextlevel | reference |
      | manager1 | manager       | Category     | CATA      |
      | creator1 | coursecreator | Category     | CATA      |
      | creator2 | coursecreator | Category     | CATB      |
    And the following "activities" exist:
      | activity | name         | course | section |
      | page     | Welcome page | SRC    | 1       |
      | assign   | First task   | SRC    | 1       |

  Scenario: A course author publishes a course as a template for a category
    Given I am on the "Source course" "local_ltqtemplates > Publish" page logged in as "manager1"
    And "Publish as template" "link" should exist in the ".secondary-navigation" "css_element"
    And the "Released for categories" select box should contain "Category A"
    And the "Released for categories" select box should not contain "Category B"
    And the "Released for categories" select box should not contain "All categories"
    When I set the following fields to these values:
      | Name of the template    | Source template                  |
      | Description             | Two sections with a welcome page |
      | Released for categories | Category A                       |
    And I click on "Publish" "button" in the "local-ltqtemplates-publish" "region"
    Then I should see "The template \"Source template\" was saved as version 1." in the "region-main" "region"
    And I am on the "Category A" "local_ltqtemplates > Create" page logged in as "creator1"
    And I should see "Source template" in the "#fgroup_id_templategroup" "css_element"
    And I should see "Two sections with a welcome page" in the "#fgroup_id_templategroup" "css_element"

  Scenario: A course is created from a template with name and category in one form
    Given the course "SRC" is published as ltq template "Source template" for category "CATA"
    And I am on the "Category A" "category" page logged in as "creator1"
    And "Create course from template" "link" should exist in the ".secondary-navigation" "css_element"
    When I am on the "Category A" "local_ltqtemplates > Create" page
    And I set the field "Source template" to "1"
    And I set the field "Course full name" to "Biology 2027"
    And I click on "Create course" "button" in the "local-ltqtemplates-create" "region"
    Then I should see "Course created from the template \"Source template\"" in the "region-main" "region"
    And I should see "Welcome page" in the "region-main" "region"
    And I should see "First task" in the "region-main" "region"

  Scenario: A new version leaves courses created before unchanged
    Given the course "SRC" is published as ltq template "Source template" for category "CATA"
    And a course "Course from version 1" is created from ltq template "Source template" in category "CATA"
    And the following "activities" exist:
      | activity | name       | course | section |
      | page     | Added page | SRC    | 1       |
    When I am on the "Source course" "local_ltqtemplates > Publish" page logged in as "manager1"
    And I should see "Publishing creates version 2" in the "region-main" "region"
    And I click on "Publish" "button" in the "local-ltqtemplates-publish" "region"
    Then I should see "was saved as version 2." in the "region-main" "region"
    And the ltq template "Source template" should have "2" versions
    And I am on the "Course from version 1" course page logged in as "admin"
    And I should see "Welcome page" in the "region-main" "region"
    And I should not see "Added page" in the "region-main" "region"

  Scenario: A manager of a single course saves a draft but cannot release it for categories
    Given I am on the "Source course" "local_ltqtemplates > Publish" page logged in as "manager2"
    And I should see "Only a person who manages a category can release the template for it." in the "local-ltqtemplates-publish" "region"
    And "Released for categories" "field" should not exist in the "local-ltqtemplates-publish" "region"
    And the "Status" select box should not contain "Released"
    When I set the field "Name of the template" to "Draft template"
    And I click on "Publish" "button" in the "local-ltqtemplates-publish" "region"
    Then I should see "The template \"Draft template\" was saved as version 1." in the "region-main" "region"
    And I am on the "Category A" "local_ltqtemplates > Create" page logged in as "creator1"
    And I should see "No template is released for your categories yet." in the "region-main" "region"
    And I should not see "Draft template" in the "region-main" "region"

  Scenario: Templates of other categories and the actions without rights are not available
    Given the course "SRC" is published as ltq template "Source template" for category "CATA"
    When I am on the "Category B" "local_ltqtemplates > Create" page logged in as "creator2"
    Then I should see "No template is released for your categories yet." in the "region-main" "region"
    And opening the "Category A" "local_ltqtemplates > Create" page should show a permission message
    And I log out
    And I log in as "teacher1"
    And opening the "Source course" "local_ltqtemplates > Publish" page should show a permission message
    And I am on "Source course" course homepage
    And "Publish as template" "link" should not exist in the ".secondary-navigation" "css_element"

  Scenario: The form "Add a new course" offers the templates, and without the feature it stays unchanged
    Given the course "SRC" is published as ltq template "Source template" for category "CATA"
    And I am on the "Category A" "local_ltqtemplates > New course" page logged in as "admin"
    And I should see "Start with a template" in the "local-ltqtemplates-hint" "region"
    And I click on "Source template" "link" in the "local-ltqtemplates-hint" "region"
    And the field "Course category" matches value "Category A"
    When the ltq templates feature is switched off
    And I am on the "Category A" "local_ltqtemplates > New course" page
    Then "local-ltqtemplates-hint" "region" should not exist
    And I set the following fields to these values:
      | Course full name  | Plain course |
      | Course short name | PLAIN        |
    And I click on "Save and display" "button" in the "region-main" "region"
    And I should see "Plain course" in the "page-header" "region"

  Scenario: The library lists the starter templates and lets the administration take back and delete templates
    Given the ltq templates starter templates are installed
    And I am on the "local_ltqtemplates > Library" page logged in as "admin"
    And I should see "Seminar with term paper" in the "local-ltqtemplates-library" "region"
    And I should see "Self-paced course" in the "local-ltqtemplates-library" "region"
    And I should see "Mandatory training" in the "local-ltqtemplates-library" "region"
    And I should see "School subject" in the "local-ltqtemplates-library" "region"
    And I should see "Blended learning" in the "local-ltqtemplates-library" "region"
    When I click on "Take back" "button" in the "Seminar with term paper" "table_row"
    Then I should see "Taken back" in the "Seminar with term paper" "table_row"
    And I am on the "Category A" "local_ltqtemplates > Create" page logged in as "creator1"
    And I should see "Blended learning" in the "#fgroup_id_templategroup" "css_element"
    And I should not see "Seminar with term paper" in the "#fgroup_id_templategroup" "css_element"
    And I am on the "local_ltqtemplates > Library" page logged in as "admin"
    And I click on "Delete" "link" in the "Blended learning" "table_row"
    And I click on "Continue" "button" in the "region-main" "region"
    And I should see "The template \"Blended learning\" was deleted." in the "region-main" "region"
    And I should not see "Blended learning" in the "local-ltqtemplates-library" "region"

  Scenario: The library edits the release of a template without a new version
    Given the course "SRC" is published as ltq template "Source template" for category "CATA"
    And I am on the "Source template" "local_ltqtemplates > Edit" page logged in as "admin"
    When I set the following fields to these values:
      | Released for categories | Category B |
    And I click on "Save changes" "button" in the "local-ltqtemplates-edit" "region"
    Then I should see "The template \"Source template\" was saved." in the "region-main" "region"
    And the ltq template "Source template" should have "1" versions
    And I am on the "Category B" "local_ltqtemplates > Create" page logged in as "creator2"
    And I should see "Source template" in the "#fgroup_id_templategroup" "css_element"
