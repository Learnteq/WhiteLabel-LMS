@local @local_ltqconsole
Feature: Personal evaluations only after a documented approval
  In order to meet co-determination and data protection before the first use
  As an administrator
  I need to record an approval before switching on a personal evaluation and lose the function when it is revoked

  Scenario: Record an approval, switch the feature on and revoke the approval
    Given I log in as "admin"
    And I navigate to "Control console > Approvals" in site administration
    And I should see "No approvals have been recorded."
    When I set the following fields to these values:
      | Feature            | local_ltqfixture:teamview |
      | Legal basis        | Works agreement 2026/04   |
      | Responsible body   | Works council             |
      | Document reference | BV-2026-04                |
      | Visible fields     | completionstate, duedate  |
    And I press "Record approval"
    Then I should see "The approval was recorded."
    And I should see "Works agreement 2026/04"
    And I should see "completionstate, duedate"
    And I should see "Valid"
    And I navigate to "Control console > Feature flags" in site administration
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
    And I click on "Off" "button" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
    And I should see "The feature state was saved."
    And I should see "Active" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
    And I should not see "Inactive" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
    And I navigate to "Control console > Approvals" in site administration
    And I press "Revoke approval for local_ltqfixture:teamview"
    And I should see "The approval was revoked."
    And I should see "Revoked on"
    And I navigate to "Control console > Feature flags" in site administration
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
    And I should see "A documented approval is required" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"

  Scenario: An approval without visible fields is not recorded
    Given I log in as "admin"
    And I navigate to "Control console > Approvals" in site administration
    When I set the following fields to these values:
      | Legal basis      | Works agreement 2026/04 |
      | Responsible body | Works council           |
      | Visible fields   | due date                |
    And I press "Record approval"
    Then I should see "Use only letters, digits, hyphens and underscores"
    And I should see "No approvals have been recorded."
