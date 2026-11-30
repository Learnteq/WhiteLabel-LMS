@local @local_ltqconsole
Feature: Access to the control console requires capabilities
  In order to protect the configuration of the instance
  As an administrator
  I need users without the capabilities to be kept out of the control console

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

  Scenario: A user without capability does not see the console
    Given I log in as "teacher1"
    When I am on "Course 1" course homepage
    Then I should not see "Feature flags"
    And I should not see "Site administration"

  Scenario: A manager sees the console but not the approvals
    Given I log in as "manager1"
    When I navigate to "Control console > Feature flags" in site administration
    Then I should see "local_ltqfixture:reports"
    And I should not see "Approvals"
