@tool @tool_ltqmetrics
Feature: Configure the metrics endpoint
  In order to monitor the instance without exposing personal data
  As an administrator
  I need to switch the endpoint on, see where the token comes from and limit the networks

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The settings page shows the defaults and the source of the token
    Given I log in as "admin"
    When I navigate to "Server > Metrics endpoint > Metrics endpoint settings" in site administration
    Then the field "Switch on the endpoint" matches value "0"
    And the field "Only through the internal listener" matches value "0"
    And I should see "No token file is configured."
    And I should see "Allowed networks"
    And the ltq metrics endpoint should answer "404"

  Scenario: Switch the endpoint on with an allow list
    Given I log in as "admin"
    And I am on the "tool_ltqmetrics > Settings" page
    When I set the following fields to these values:
      | Switch on the endpoint | 1            |
      | Allowed networks       | 10.42.0.0/16 |
    And I press "Save changes"
    Then I should see "Changes saved"
    And the field "Switch on the endpoint" matches value "1"
    And the field "Allowed networks" matches value "10.42.0.0/16"

  Scenario: Invalid networks are refused
    Given I log in as "admin"
    And I am on the "tool_ltqmetrics > Settings" page
    When I set the field "Allowed networks" to "not a network"
    And I press "Save changes"
    Then I should see "These IP addresses are invalid: not a network"
    And I should not see "Changes saved"
    And the field "Allowed networks" matches value "not a network"
    And I am on the "tool_ltqmetrics > Settings" page
    And the field "Allowed networks" matches value ""

  Scenario: The endpoint answers only with the right token
    Given the ltq metrics endpoint is enabled with the token "behat-token-0123456789"
    Then the ltq metrics endpoint should answer "401"
    And the ltq metrics endpoint should answer "401" with the token "wrong-token-0123456789"
    And the ltq metrics endpoint should answer "200" with the token "behat-token-0123456789"
    And the ltq metrics endpoint should return "# TYPE ltq_users_accounts gauge" with the token "behat-token-0123456789"

  Scenario: The settings page shows a configured token file
    Given the ltq metrics endpoint is enabled with the token "behat-token-0123456789"
    And I log in as "admin"
    When I am on the "tool_ltqmetrics > Settings" page
    Then I should see "The token is read from the file"
    And I should see "tool_ltqmetrics_token"

  Scenario Outline: People without the right to configure the site cannot open the pages
    Given I log in as "<user>"
    Then the ltq metrics page "Settings" should deny access
    And the ltq metrics page "Diagnostics" should deny access

    Examples:
      | user     |
      | teacher1 |
      | manager1 |
