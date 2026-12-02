@local @local_ltqtemplates @javascript @accessibility
Feature: Accessibility of course templates
  In order to work with course templates with assistive technology and the keyboard
  As a course author
  I need forms, the library and the courses of the starter templates that meet the accessibility standards

  Background:
    Given the following "categories" exist:
      | name       | idnumber | category |
      | Category A | CATA     | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | creator1 | Clara     | Creator  | creator1@example.com |
      | learner1 | Lena      | Learner  | learner1@example.com |
    And the following "role assigns" exist:
      | user     | role          | contextlevel | reference |
      | creator1 | coursecreator | Category     | CATA      |
    And the ltq templates starter templates are installed

  Scenario: The form "Create course from template" meets the standards and works with the keyboard
    Given I am on the "Category A" "local_ltqtemplates > Create" page logged in as "creator1"
    Then the "#local-ltqtemplates-create" "css_element" should meet accessibility standards
    And I set the focus on the "#local-ltqtemplates-create input[name=template]" "css_element"
    And I press the space key
    And I set the field "Course full name" to "Keyboard course"
    And I press the enter key
    And I should see "Course created from the template" in the "region-main" "region"
    And I change the viewport size to "320x800"
    And I am on the "Category A" "local_ltqtemplates > Create" page
    And the "#local-ltqtemplates-create" "css_element" should meet accessibility standards

  Scenario: The publish form, the library and the hint in the form "Add a new course" meet the standards
    Given the following "courses" exist:
      | fullname      | shortname | category |
      | Source course | SRC       | CATA     |
    When I am on the "Source course" "local_ltqtemplates > Publish" page logged in as "admin"
    Then the "#local-ltqtemplates-publish" "css_element" should meet accessibility standards
    And I am on the "local_ltqtemplates > Library" page
    And the "local-ltqtemplates-library" "region" should meet accessibility standards
    And I am on the "Category A" "local_ltqtemplates > New course" page
    And the "local-ltqtemplates-hint" "region" should meet accessibility standards

  Scenario Outline: The form meets the standards with theme_ltq in <mode> mode
    Given the ltq templates site uses the ltq theme in "<mode>" mode for "creator1"
    When I am on the "Category A" "local_ltqtemplates > Create" page logged in as "creator1"
    Then the "#local-ltqtemplates-create" "css_element" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario Outline: A course created from the starter template "<template>" meets the standards for learners on the course page and in all visible activities
    Given a course "From <template>" is created from ltq template "<template>" in category "CATA"
    Then the ltq course "From <template>" and its activities meet accessibility standards for "learner1"

    Examples:
      | template                |
      | Seminar with term paper |
      | Self-paced course       |
      | Mandatory training      |
      | School subject          |
      | Blended learning        |

  Scenario Outline: A course created from the starter template "<template>" meets the standards with theme_ltq in <mode> mode
    Given the ltq templates site uses the ltq theme in "<mode>" mode for "admin"
    And a course "From <template>" is created from ltq template "<template>" in category "CATA"
    When I log in as "admin"
    Then the ltq course "From <template>" and all its activities should meet accessibility standards

    Examples:
      | template                | mode  |
      | Seminar with term paper | light |
      | Self-paced course       | light |
      | Mandatory training      | light |
      | School subject          | light |
      | Blended learning        | light |
      | Seminar with term paper | dark  |
      | Self-paced course       | dark  |
      | Mandatory training      | dark  |
      | School subject          | dark  |
      | Blended learning        | dark  |
