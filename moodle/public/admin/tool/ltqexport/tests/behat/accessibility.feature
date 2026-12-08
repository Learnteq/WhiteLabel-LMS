@tool @tool_ltqexport @javascript @accessibility
Feature: Accessibility of the course export
  In order to export courses with assistive technology and on small screens
  As a person who manages courses
  I need a start page, a status page and a list that meet the accessibility standards

  Background:
    Given the following "categories" exist:
      | name     | category | idnumber |
      | Sciences | 0        | SCI      |
    And the following "courses" exist:
      | fullname  | shortname | category |
      | Biology   | BIO       | SCI      |
      | Chemistry | CHE       | SCI      |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | Category     | SCI       |

  Scenario: Start page with an error, status page while running, after the end and after the expiry, also at 320 pixels
    Given I log in as "manager1"
    And I am on the "SCI" "tool_ltqexport > Category export" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Selection" in the "region-main" "region" to "List of courses"
    And I set the field "Courses" in the "region-main" "region" to "NOPE"
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "No course matches these entries: NOPE" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Courses" in the "region-main" "region" to "BIO, CHE"
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "0 of 2 courses finished" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I run all adhoc tasks
    And I reload the page
    And I should see "2 of 2 courses finished (100 %)" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I reload the page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "SCI" "tool_ltqexport > Category export" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario: The settings meet the standards for the admin
    Given I log in as "admin"
    When I am on the "tool_ltqexport > Settings" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: The manager uses start and status page with theme_ltq in <mode> mode
    Given the ltq export site uses the ltq theme in "<mode>" mode for "manager1"
    And I log in as "manager1"
    And I am on the "SCI" "tool_ltqexport > Category export" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Category" in the "region-main" "region" to "Sciences"
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "0 of 2 courses finished" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I run all adhoc tasks
    When I reload the page
    Then I should see "2 of 2 courses finished (100 %)" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I reload the page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
