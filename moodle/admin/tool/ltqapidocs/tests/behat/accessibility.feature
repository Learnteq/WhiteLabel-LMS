@tool @tool_ltqapidocs @javascript @accessibility
Feature: Accessibility of the web service documentation
  In order to read the documentation with assistive technology and on small screens
  As a manager who integrates other systems
  I need a documentation page that meets the accessibility standards

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The documentation with all functions, a search result and an empty result, also at 320 pixels
    Given I log in as "manager1"
    And I am on the "tool_ltqapidocs > Documentation" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Search functions" in the "region-main" "region" to "openapi"
    And I click on "Search" "button" in the ".tool-ltqapidocs-search" "css_element"
    And I should see "Functions matching" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Search functions" in the "region-main" "region" to "no function has this text"
    And I click on "Search" "button" in the ".tool-ltqapidocs-search" "css_element"
    And I should see "No function matches." in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I am on the "tool_ltqapidocs > Documentation" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: The manager reads the documentation with theme_ltq in <mode> mode
    Given the ltq API docs use the ltq theme in "<mode>" mode for "manager1"
    And I log in as "manager1"
    When I am on the "tool_ltqapidocs > Documentation" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "tool_ltqapidocs > Documentation" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
