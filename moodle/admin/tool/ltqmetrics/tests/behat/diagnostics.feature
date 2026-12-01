@tool @tool_ltqmetrics
Feature: Diagnose the metrics endpoint
  In order to check what the monitoring receives
  As an administrator
  I need to see the configuration, the collectors, the metric families and a preview of the output

  Scenario: The diagnostics explain why the endpoint does not answer
    Given I log in as "admin"
    When I navigate to "Server > Metrics endpoint > Metrics diagnostics" in site administration
    Then "Metrics diagnostics" "heading" should exist
    And I should see "The endpoint does not answer: it is switched off or no usable token is configured."
    And I should see "No token is configured." in the "State of the token" "table_row"
    And I should see "No" in the "Endpoint switched on" "table_row"

  Scenario: The diagnostics show collectors, metrics and a preview without a token
    Given the ltq metrics endpoint is enabled with the token "behat-token-0123456789"
    And I log in as "admin"
    When I am on the "tool_ltqmetrics > Diagnostics" page
    Then I should see "The endpoint answers requests with the configured token."
    And I should see "Configured and usable" in the "State of the token" "table_row"
    And I should see "Token file" in the "Source of the token" "table_row"
    And I should see "OK" in the "adhoc" "table_row"
    And I should see "gauge" in the "ltq_adhoc_queue_length" "table_row"
    And I should see "ltq_build_info{moodle_version=" in the "pre.tool-ltqmetrics-preview" "css_element"
    And I should not see "behat-token-0123456789"

  Scenario: Collect all values again
    Given I log in as "admin"
    And I am on the "tool_ltqmetrics > Diagnostics" page
    When I press "Collect all values again"
    Then I should see "The cached values were removed and collected again."
    And "Metrics diagnostics" "heading" should exist
