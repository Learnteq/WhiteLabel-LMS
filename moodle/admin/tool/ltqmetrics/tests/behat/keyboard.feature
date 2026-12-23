@tool @tool_ltqmetrics @javascript
Feature: Operate the metrics diagnostics with the keyboard only
  In order to check the metrics endpoint without a mouse
  As an administrator
  I need to collect all values again with the keyboard

  Scenario: Collect all values again with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I am on the "tool_ltqmetrics > Diagnostics" page
    When I set the focus on the "Collect all values again" "button"
    And I press the enter key
    Then I should see "The cached values were removed and collected again."
