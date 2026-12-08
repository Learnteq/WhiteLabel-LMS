@local @local_ltqaudit
Feature: Security log
  In order to analyse security incidents
  As an instance administrator
  I need a log of sign-ins, role changes, configuration changes and exports that nobody can change or delete

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The administrator sees the role assignment and filters by category, account and period
    Given I log in as "student1"
    And I log out
    And I log in as "admin"
    When I am on the "local_ltqaudit > Security log" page
    Then I should see "Security log" in the "region-main" "region"
    And "Role assigned" "text" should exist in the "Mara Manager" "table_row"
    And "Roles and capabilities" "text" should exist in the "Mara Manager" "table_row"
    And I should see "User has logged in" in the "local-ltqaudit-log" "table"
    And I set the field "Category" to "Roles and capabilities"
    And I click on "Show" "button" in the "region-main" "region"
    And "Role assigned" "text" should exist in the "Mara Manager" "table_row"
    And I should not see "User has logged in" in the "local-ltqaudit-log" "table"
    And I set the field "Category" to "All categories"
    And I set the field "Account" to "student1"
    And I click on "Show" "button" in the "region-main" "region"
    And I should see "User has logged in" in the "local-ltqaudit-log" "table"
    And I should see "Sam Student" in the "local-ltqaudit-log" "table"
    And I should not see "Mara Manager" in the "local-ltqaudit-log" "table"
    And "Download the filtered entries as CSV" "link" should exist in the "region-main" "region"
    And I set the field "Account" to "nobody-here"
    And I click on "Show" "button" in the "region-main" "region"
    And I should see "No account matches the value in the field Account, so no entries are shown." in the "region-main" "region"
    And I should see "No entries match the filters." in the "region-main" "region"
    And I set the field "Account" to ""
    And I set the field "From (date)" to "2099-01-01"
    And I click on "Show" "button" in the "region-main" "region"
    And I should see "No entries match the filters." in the "region-main" "region"

  Scenario: The log offers no way to change or delete entries and shows the deletion runs
    Given I run the scheduled task "\local_ltqaudit\task\purge_security_log"
    And I log in as "admin"
    When I navigate to "Reports > Security log" in site administration
    Then "Delete" "button" should not exist in the "region-main" "region"
    And "Delete" "link" should not exist in the "region-main" "region"
    And "Edit" "link" should not exist in the "region-main" "region"
    And I should see "Deletion log" in the "region-main" "region"
    And "1095 days" "text" should exist in the "local-ltqaudit-purges" "table"
    And "Done" "text" should exist in the "local-ltqaudit-purges" "table"

  Scenario: A manager without the capability does not find the log among the reports
    Given I log in as "manager1"
    When I visit "/admin/category.php?category=reports"
    Then I should see "Logs" in the "region-main" "region"
    And I should not see "Security log" in the "region-main" "region"

  Scenario: The administrator changes the retention and the change is logged
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Audit centre" in site administration
    And I set the field "Retention of the security log" to "1200"
    And I press "Save changes"
    When I am on the "local_ltqaudit > Security log" page
    Then I should see "Config log created" in the "local-ltqaudit-log" "table"
    And I should see "name: retention" in the "local-ltqaudit-log" "table"
    And I should see "oldvalue: 94608000; value: 103680000" in the "local-ltqaudit-log" "table"
    And I should see "Entries are kept for 1200 days" in the "region-main" "region"

  Scenario: The CSV download of the log is itself recorded
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Security log" page
    When I click on "Download the filtered entries as CSV" "link" in the "region-main" "region"
    And I am on the "local_ltqaudit > Security log" page
    Then I should see "Security log downloaded as CSV" in the "local-ltqaudit-log" "table"
    And I should see "userfilter: false" in the "local-ltqaudit-log" "table"

  Scenario: A user name of digits that is also the id of another account asks for the prefix id:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | 2        | Zahl      | Name     | zahlname@example.com |
    And I log in as "admin"
    And I am on the "local_ltqaudit > Security log" page
    When I set the field "Account" to "2"
    And I click on "Show" "button" in the "region-main" "region"
    Then I should see "before the number to search by ID" in the "region-main" "region"
    And I set the field "Account" to "id:2"
    And I click on "Show" "button" in the "region-main" "region"
    And I should not see "before the number to search by ID" in the "region-main" "region"

  Scenario: With the feature key off the page shows a notice
    Given the ltq security log is switched off
    And I log in as "admin"
    When I am on the "local_ltqaudit > Security log" page
    Then I should see "The security log is switched off in the control console." in the "region-main" "region"
    And "local-ltqaudit-log" "table" should not exist
