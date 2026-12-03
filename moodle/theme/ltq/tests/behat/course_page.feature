@theme @theme_ltq
Feature: Course page and activity pages of the LTQ theme for learners
  In order to find my way through a course
  As a learner
  I need completion conditions and restrictions as text, the course progress, sections that start collapsed and labelled navigation between activities

  Background:
    Given the following config values are set as admin:
      | theme              | ltq |
      | enableavailability | 1   |
    And the following "users" exist:
      | username | firstname | lastname | email                | timezone         |
      | student1 | Sam       | Student  | student1@example.com | Europe/Berlin    |
      | student2 | Sue       | Student  | student2@example.com | America/New_York |
      | teacher1 | Tina      | Teacher  | teacher1@example.com | Europe/Berlin    |
    And the following "courses" exist:
      | fullname | shortname | format | enablecompletion | numsections |
      | Course 1 | C1        | topics | 1                | 4           |
      | Course 2 | C2        | topics | 0                | 1           |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
      | teacher1 | C1     | editingteacher |
      | student1 | C2     | student        |
    And the following "activities" exist:
      | activity | name        | course | section | completion | completionview | availability                                                                 |
      | page     | First page  | C1     | 1       | 2          | 1              |                                                                              |
      | page     | Second page | C1     | 1       | 1          | 0              |                                                                              |
      | page     | Final page | C1     | 1       | 0          | 0              | {"op":"&","c":[{"type":"date","d":">=","t":4102444800}],"showc":[true]} |
      | page     | Third page  | C1     | 2       | 1          | 0              |                                                                              |
      | page     | Only page   | C2     | 1       | 0          | 0              |                                                                              |

  Scenario: Completion conditions are shown as text with their status
    When I am on the "Course 1" course page logged in as student1
    Then I should see "To do:" in the "First page" "activity"
    And I should see "View" in the "First page" "activity"
    And "Mark Second page as done" "button" should exist in the "Second page" "activity"
    And ".ltq-completion__list" "css_element" should not exist in the "Second page" "activity"

  Scenario: Teachers keep the completion dialog of the core
    When I am on the "Course 1" course page logged in as teacher1
    Then ".ltq-completion__list" "css_element" should not exist in the "region-main" "region"
    And "[data-region='ltq-locked']" "css_element" should not exist in the "region-main" "region"

  Scenario Outline: A restricted activity is locked and shows its condition in the time zone of the learner
    When I am on the "Course 1" course page logged in as <user>
    Then I should see "Locked" in the "Final page" "activity"
    And I should see "Locked" in the "[data-region='ltq-locked']" "css_element"
    And "[data-region='ltq-locked']" "css_element" should exist in the "Final page" "activity"
    And "[data-region='ltq-locked']" "css_element" should not exist in the "First page" "activity"
    And I should see "Available from" in the "Final page" "activity"
    And I should see "<date>" in the "Final page" "activity"

    Examples:
      | user     | date                       |
      | student1 | 1 January 2100, 1:00 AM    |
      | student2 | 31 December 2099, 7:00 PM  |

  Scenario: The navigation between activities shows previous, next and the locked next activity with its reason
    When I am on the "Second page" "page activity" page logged in as student1
    Then I should see "Previous:" in the "#prev-activity-link" "css_element"
    And I should see "First page" in the "#prev-activity-link" "css_element"
    And I should see "Next:" in the "#next-activity-link" "css_element"
    And I should see "Third page" in the "#next-activity-link" "css_element"
    And I should see "Next activity locked:" in the "[data-region='ltq-locked-next']" "css_element"
    And I should see "Final page" in the "[data-region='ltq-locked-next']" "css_element"
    And I should see "Available from" in the "[data-region='ltq-locked-next']" "css_element"
    And "[data-for='course-linear-navigation-footer'] a[href$='/next']" "css_element" should not exist
    And "[data-for='course-linear-navigation-footer'] a[href$='/previous']" "css_element" should not exist
    And I click on "#next-activity-link" "css_element" in the ".ltq-activity-nav" "css_element"
    And I should see "Third page" in the "page-header" "region"
    And "#next-activity-link" "css_element" should not exist
    And I should see "Second page" in the "#prev-activity-link" "css_element"

  Scenario: Only the section with the first open activity is expanded on the first visit, later changes are kept
    When I am on the "Course 1" course page logged in as student1
    Then the "aria-expanded" attribute of "#section-1 [data-for='sectiontoggler']" "css_element" should contain "true"
    And the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "false"
    And the "aria-expanded" attribute of "#section-3 [data-for='sectiontoggler']" "css_element" should contain "false"
    And I am on "Course 1" course homepage
    And the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "false"

  Scenario: Teachers see all sections expanded as in Boost
    When I am on the "Course 1" course page logged in as teacher1
    Then the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "true"
    And the "aria-expanded" attribute of "#section-3 [data-for='sectiontoggler']" "css_element" should contain "true"

  Scenario: The skip link to the main content comes first
    When I am on the "Course 1" course page logged in as student1
    Then "Skip to main content" "link" should exist in the ".ltq-skip-links" "css_element"
    And the "data-ltq-skip" attribute of ".ltq-skip-links a" "css_element" should contain "maincontent"

  Scenario: The course header shows the progress and the button to start the course
    Given the ltq course header source is available
    When I am on the "Course 1" course page logged in as student1
    Then I should see "0%" in the "page-header" "region"
    And I should see "0 of 3 activities completed" in the "page-header" "region"
    And I click on "Start course" "link" in the "page-header" "region"
    And I should see "First page" in the "page-header" "region"
    And I am on "Course 1" course homepage
    And "Continue learning" "link" should exist in the "page-header" "region"

  Scenario: Teachers see no course header
    Given the ltq course header source is available
    When I am on the "Course 1" course page logged in as teacher1
    Then "Start course" "link" should not exist in the "page-header" "region"
    And "[data-region='ltq-course-header']" "css_element" should not exist

  Scenario: A course without activity completion shows no progress
    Given the ltq course header source is available
    And I am on the "Only page" "page activity" page logged in as student1
    When I am on "Course 2" course homepage
    Then ".ltq-course-header__progress" "css_element" should not exist
    And "[data-region='ltq-course-header'][data-total]" "css_element" should not exist
