@local @local_ltqaudit
Feature: Change log of the configuration
  In order to check that controls work
  As an auditor
  I need to see every change of settings, feature flags, roles and plugins with the old and the new value

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | auditor1 | Anna      | Auditor  | auditor1@example.com |

  Scenario: A changed setting shows the old and the new value
    Given I log in as "admin"
    And I navigate to "Security > Site security settings" in site administration
    And I set the field "Force users to log in to view user pictures" to "1"
    And I press "Save changes"
    When I am on the "local_ltqaudit > Change log" page
    Then I should see "Change log of the configuration" in the "region-main" "region"
    And I should see "Settings" in the "core | forceloginforprofileimage" "table_row"
    And I should see "Admin User" in the "core | forceloginforprofileimage" "table_row"
    And I set the field "Kind" to "Roles and capabilities"
    And I click on ".local-ltqaudit-changes button[type=submit]" "css_element"
    And I should not see "core | forceloginforprofileimage"
    And I set the field "Kind" to "Settings"
    And I click on ".local-ltqaudit-changes button[type=submit]" "css_element"
    And I should see "core | forceloginforprofileimage" in the "local-ltqaudit-changes" "table"

  Scenario: An auditor with access reads the change log
    Given I log in as "admin"
    And I navigate to "Security > Site security settings" in site administration
    And I set the field "Force users to log in to view user pictures" to "1"
    And I press "Save changes"
    And I am on the "local_ltqaudit > Auditors" page
    And I set the field "User name" to "auditor1"
    And I press "Grant access"
    And I log out
    When I log in as "auditor1"
    And I am on the "local_ltqaudit > Change log" page
    Then I should see "core | forceloginforprofileimage" in the "local-ltqaudit-changes" "table"
    And I should see "Settings" in the "core | forceloginforprofileimage" "table_row"
