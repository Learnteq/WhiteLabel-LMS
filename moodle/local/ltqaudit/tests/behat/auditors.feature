@local @local_ltqaudit
Feature: Auditors of the security log
  In order to let an auditor check the evidence without help and without risk
  As an instance administrator
  I need to grant read access to the security log that ends on its own

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | auditor1 | Anna      | Auditor  | auditor1@example.com |

  Scenario: The administrator grants access and the auditor reads the security log
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Auditors" page
    And I should see "Nobody has access as an auditor at the moment."
    When I set the field "User name" to "auditor1"
    And I press "Grant access"
    Then I should see "Read access to the security log and the data protection evidence granted to Anna Auditor"
    And I should see "Anna Auditor" in the "local-ltqaudit-auditors" "table"
    And I should see "Admin User" in the "local-ltqaudit-auditors" "table"
    And I log out
    And I log in as "auditor1"
    And I am on the "local_ltqaudit > Security log" page
    And I should see "Security log" in the "region-main" "region"
    And I should see "Access for an auditor granted" in the "local-ltqaudit-log" "table"
    And I log out
    And I log in as "admin"
    And I am on the "local_ltqaudit > Security log" page
    And I should see "Security log viewed by an auditor" in the "local-ltqaudit-log" "table"

  Scenario: The administrator revokes the access
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Auditors" page
    And I set the field "User name" to "auditor1"
    And I press "Grant access"
    When I press "Revoke access of Anna Auditor"
    Then I should see "Access revoked."
    And I should see "Nobody has access as an auditor at the moment."
    And I should see "Revoked" in the "local-ltqaudit-auditors-ended" "table"

  Scenario: An unknown user name is named in the form
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Auditors" page
    When I set the field "User name" to "nobody-here"
    And I press "Grant access"
    Then I should see "No active account has this user name."
    And I should see "Nobody has access as an auditor at the moment."
