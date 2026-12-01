@tool @tool_ltqmetrics @javascript @accessibility
Feature: Accessibility of the metrics diagnostics
  In order to check the endpoint with assistive technology
  As an administrator
  I need the settings and the diagnostics to meet the accessibility standards and to work with the keyboard

  Scenario: Settings and diagnostics meet the accessibility standards
    Given the ltq metrics endpoint is enabled with the token "behat-token-0123456789"
    And I log in as "admin"
    When I am on the "tool_ltqmetrics > Settings" page
    Then the page should meet accessibility standards
    And I am on the "tool_ltqmetrics > Diagnostics" page
    And the ltq metrics diagnostics are at rest
    And the page should meet accessibility standards
    And I press "Collect all values again"
    And I should see "The cached values were removed and collected again."
    And the ltq metrics diagnostics are at rest
    And the page should meet accessibility standards

  Scenario: Diagnostics meet the accessibility standards at a narrow width
    Given the ltq metrics endpoint is enabled with the token "behat-token-0123456789"
    And I log in as "admin"
    And I change the viewport size to "320x800"
    When I am on the "tool_ltqmetrics > Diagnostics" page
    And the ltq metrics diagnostics are at rest
    Then the ltq metrics page should not scroll horizontally
    And the page should meet accessibility standards
