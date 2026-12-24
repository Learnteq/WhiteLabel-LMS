@tool @tool_ltqexport @javascript
Feature: Start a course export with the keyboard only
  In order to export courses without a mouse
  As an administrator
  I need to start the export of a category with the keyboard

  Background:
    Given the following "categories" exist:
      | name     | category | idnumber |
      | Sciences | 0        | SCI      |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Biology  | BIO       | SCI      |

  Scenario: Start the export of a category with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I am on the "SCI" "tool_ltqexport > Category export" page
    When I set the focus on the "Start export" "button"
    And I press the enter key
    Then I should see "0 of 1 courses finished (0 %). Status: Queued." in the "region-main" "region"
