@theme @theme_ltq @javascript @accessibility
Feature: Accessibility of the course page, activity pages and course cards of the LTQ theme
  In order to learn with assistive technology and on small screens in any colour mode
  As a learner
  I need the course page, activity pages and my courses to meet the accessibility standards in light and dark mode and at 320 pixels

  Background:
    Given the following config values are set as admin:
      | theme              | ltq |
      | enableavailability | 1   |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
      | teacher1 | Tina      | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname | format | enablecompletion | numsections |
      | Course 1 | C1        | topics | 1                | 3           |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name        | course | section | completion | completionview | availability                                                                 |
      | page     | First page  | C1     | 1       | 2          | 1              |                                                                              |
      | page     | Second page | C1     | 1       | 1          | 0              |                                                                              |
      | page     | Final page | C1     | 1       | 0          | 0              | {"op":"&","c":[{"type":"date","d":">=","t":4102444800}],"showc":[true]} |
      | page     | Third page  | C1     | 2       | 1          | 0              |                                                                              |

  Scenario Outline: Course page, activity page and my courses meet the accessibility standards in <mode> mode
    Given the ltq colour mode of "student1" is "<mode>"
    When I am on the "Course 1" course page logged in as student1
    Then the page should be shown in the ltq colour mode "<mode>"
    And I should see "To do:" in the "First page" "activity"
    And the page should meet accessibility standards with "wcag143" extra tests
    And I am on the "Second page" "page activity" page
    And I should see "Next activity locked:" in the "[data-region='ltq-locked-next']" "css_element"
    And the page should meet accessibility standards with "wcag143" extra tests
    And I visit "/my/courses.php"
    And I should see "Course 1" in the "region-main" "region"
    And the page should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario Outline: At 320 pixels the pages meet the accessibility standards in <mode> mode
    Given the ltq colour mode of "student1" is "<mode>"
    And I change window size to "320x800"
    When I am on the "Course 1" course page logged in as student1
    Then I should see "Locked" in the "Final page" "activity"
    And the page should meet accessibility standards with "wcag143" extra tests
    And I am on the "Second page" "page activity" page
    And I should see "Third page" in the "#next-activity-link" "css_element"
    And the page should meet accessibility standards with "wcag143" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario: The progress in the course header follows the manual completion without reloading the page
    Given the ltq course header source is available
    And I am on the "Course 1" course page logged in as student1
    And I should see "0 of 3 activities completed" in the "page-header" "region"
    When I toggle the manual completion state of "Second page"
    Then the manual completion button of "Second page" is displayed as "Done"
    And I should see "1 of 3 activities completed" in the "page-header" "region"
    And I should see "33%" in the "page-header" "region"

  Scenario: The skip link leads to the main heading and the state of a section is kept in a new session
    Given I am on the "Course 1" course page logged in as student1
    And the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "false"
    When I press the tab key
    Then the focused element is "Skip to main content" "link"
    And I press the enter key
    And the focused element is "h1" "css_element"
    And I click on "#section-2 [data-for='sectiontoggler']" "css_element"
    And the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "true"
    And I log out
    And I am on the "Course 1" course page logged in as student1
    And the "aria-expanded" attribute of "#section-2 [data-for='sectiontoggler']" "css_element" should contain "true"

  Scenario Outline: The activity navigation has targets of at least 44 pixels at <size>
    Given I change window size to "<size>"
    When I am on the "Second page" "page activity" page logged in as student1
    Then the "#prev-activity-link" "css_element" should be at least 44 pixels wide and high
    And the "#next-activity-link" "css_element" should be at least 44 pixels wide and high

    Examples:
      | size    |
      | 320x800 |
      | 360x800 |

  Scenario: My courses shows the progress on each card, the filters and the search of the core
    Given the following "courses" exist:
      | fullname | shortname |
      | Extra 01 | E01       |
      | Extra 02 | E02       |
      | Extra 03 | E03       |
      | Extra 04 | E04       |
      | Extra 05 | E05       |
      | Extra 06 | E06       |
      | Extra 07 | E07       |
      | Extra 08 | E08       |
      | Extra 09 | E09       |
      | Extra 10 | E10       |
      | Extra 11 | E11       |
      | Extra 12 | E12       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | E01    | student |
      | student1 | E02    | student |
      | student1 | E03    | student |
      | student1 | E04    | student |
      | student1 | E05    | student |
      | student1 | E06    | student |
      | student1 | E07    | student |
      | student1 | E08    | student |
      | student1 | E09    | student |
      | student1 | E10    | student |
      | student1 | E11    | student |
      | student1 | E12    | student |
    When I am on the "My courses" page logged in as "student1"
    Then I should see "0%" in the "[data-region='ltq-card-progress']" "css_element"
    And ".ltq-card-progress__bar" "css_element" should exist in the "Course overview" "block"
    And "#groupingdropdown" "css_element" should exist in the "Course overview" "block"
    And I set the field "Search courses" in the "Course overview" "block" to "Extra 0"
    And I should see "Extra 01" in the "Course overview" "block"
    And I should not see "Extra 12" in the "Course overview" "block"

  Scenario: A wide table keeps its labelled region after the dynamic table of the core is sorted
    Given I change window size to "320x800"
    And I am on the "C1" "enrolled users" page logged in as "teacher1"
    And "#region-main [data-ltq-table-region='set'][role='region'][tabindex='0'][aria-label]" "css_element" should exist
    When I click on "Last name" "link" in the "participants" "table"
    And I wait until "#region-main [data-ltq-table-region='set'][role='region'][tabindex='0'][aria-label]" "css_element" exists
    Then I should see "Sam" in the "participants" "table"
