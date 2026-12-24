@tool @tool_ltqapidocs @javascript
Feature: Search the web service documentation with the keyboard only
  In order to find a function without a mouse
  As an administrator
  I need to search the documentation with the keyboard

  Scenario: Search for a function with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I am on the "tool_ltqapidocs > Documentation" page
    When I set the focus on the "Search functions" "field"
    And I type "openapi"
    And I press the tab key
    Then the focused element is "Search" "button" in the ".tool-ltqapidocs-search" "css_element"
    And I press the enter key
    And I should see "Functions matching \"openapi\": 1." in the ".tool-ltqapidocs-result" "css_element"
