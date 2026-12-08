@theme @theme_ltq @javascript @accessibility @mod_assign
Feature: Accessibility of the assignment, the course editor and the appearance dialog of the LTQ theme
  In order to submit, grade, edit a course and adjust the appearance with assistive technology and on small screens
  As a learner, a teacher or any user
  I need these pages to meet the accessibility standards in light and dark mode and at 320 pixels

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | student2 | Sue       | Student  | student2@example.com |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format | numsections |
      | Course 1 | C1        | topics | 2           |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course | section | assignsubmission_onlinetext_enabled | assignsubmission_file_enabled | submissiondrafts | duedate     |
      | assign   | Essay  | C1     | 1       | 1                                   | 0                             | 1                | ##+1 week## |
      | page     | Notes  | C1     | 1       |                                     |                               |                  |             |
    And the following "mod_assign > submissions" exist:
      | assign | user     | onlinetext |
      | Essay  | student1 | My essay   |
      | Essay  | student2 | Her essay  |

  Scenario Outline: The submission status meets the accessibility standards in <mode> mode at <size>
    Given the ltq colour mode of "student1" is "<mode>"
    And I change window size to "<size>"
    When I am on the "Essay" "assign activity" page logged in as student1
    Then I should see "Essay: Draft, not submitted yet" in the "[data-region='ltq-assign-status']" "css_element"
    And the page should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  | size     |
      | light | large    |
      | dark  | large    |
      | light | 320x800  |
      | dark  | 320x800  |

  Scenario Outline: The grading progress and the grader meet the accessibility standards in <mode> mode
    Given the ltq colour mode of "teacher1" is "<mode>"
    When I am on the "Essay" "assign activity" page logged in as teacher1
    Then I should see "0 of 2 graded" in the "[data-region='ltq-grading-progress']" "css_element"
    And the page should meet accessibility standards with "wcag143" extra tests
    And I go to "Sam Student" "Essay" activity advanced grading page
    And I should see "Sam Student" in the "[data-region='user-info']" "css_element"
    And the page should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario: In the grader "Save and show next" comes right after the grading form and opens the next submission
    Given I am on the "Essay" "assign activity" page logged in as teacher1
    And I go to "Sam Student" "Essay" activity advanced grading page
    And I should see "Sam Student" in the "[data-region='user-info']" "css_element"
    Then "//form[@data-region='grading-actions-form']/button[1][@name='saveandshownext']" "xpath_element" should exist
    And "//button[@name='saveandshownext']/following-sibling::button[@name='savechanges']" "xpath_element" should exist
    And "//button[@name='resetbutton']/following::input[@name='sendstudentnotifications']" "xpath_element" should exist
    And I set the field "Grade out of 100" to "50"
    And I click on "Save and show next" "button" in the "[data-region='grading-actions-form']" "css_element"
    And I should see "Sue Student" in the "[data-region='user-info']" "css_element"

  Scenario Outline: The activity chooser of the course editor shows one line of description and meets the standards in <mode> mode
    Given the ltq colour mode of "teacher1" is "<mode>"
    And I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And the field "Edit mode" matches value "1"
    When I open the activity chooser
    Then "//div[@data-region='chooser-option-container'][@data-internal='assign']//div[@data-region='ltq-chooser-description'][normalize-space(.) != '']" "xpath_element" should exist
    And the page should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario: Moving an activity is announced with section and position
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And the field "Edit mode" matches value "1"
    When I move "Notes" activity to section "2"
    Then "//div[@data-region='ltq-course-editor-live'][contains(., 'Notes moved to')][contains(., 'position 1')]" "xpath_element" should exist

  Scenario Outline: The appearance dialog changes the text size at once, closes with Escape and meets the standards in <mode> mode
    Given the ltq colour mode of "student1" is "<mode>"
    And I change window size to "<size>"
    And I log in as "student1"
    When I follow "Appearance" in the user menu
    Then "[data-region='ltq-appearance']" "css_element" should exist
    And the page should meet accessibility standards with "wcag143" extra tests
    And I click on "150 %" "radio" in the "[data-region='ltq-appearance']" "css_element"
    And the "data-ltq-fontscale" attribute of "html" "css_element" should contain "150"
    And I press the escape key
    And "[data-region='ltq-appearance']" "css_element" should not exist
    And I reload the page
    And the "data-ltq-fontscale" attribute of "html" "css_element" should contain "150"

    Examples:
      | mode  | size    |
      | light | large   |
      | dark  | large   |
      | dark  | 320x800 |
