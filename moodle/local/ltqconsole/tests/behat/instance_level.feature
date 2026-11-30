@local @local_ltqconsole @javascript
Feature: Switch features on the instance level
  In order to show only the functions the organisation needs
  As an administrator
  I need to switch features off and on again without losing data

  Scenario: Admin turns a feature off with confirmation and on again
    Given I log in as "admin"
    When I navigate to "Control console > Feature flags" in site administration
    Then the "aria-pressed" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "true"
    And I should see "Active" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "No data is deleted" in the ".modal-dialog" "css_element"
    And I click on "Turn off" "button" in the ".modal-dialog" "css_element"
    And I should see "The feature state was saved."
    And the "aria-pressed" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "false"
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I click on "Off" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "The feature state was saved."
    And the "aria-pressed" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "true"

  Scenario: Cancelling the confirmation keeps the feature on
    Given I log in as "admin"
    When I navigate to "Control console > Feature flags" in site administration
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I click on "Cancel" "button" in the ".modal-dialog" "css_element"
    Then the "aria-pressed" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "true"
    And I should not see "The feature state was saved."

  Scenario: A dependent feature is inactive while its requirement is off
    Given I log in as "admin"
    And I navigate to "Control console > Feature flags" in site administration
    When I click on "Off" "button" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    And I should see "Active" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I click on "Turn off" "button" in the ".modal-dialog" "css_element"
    Then I should see "Inactive" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    And I should see "Not effective because a required feature is off" in the "#ltq-feature-local-ltqfixture-badges" "css_element"

  Scenario: A feature with personal evaluations cannot be switched on without approval
    Given I log in as "admin"
    When I navigate to "Control console > Feature flags" in site administration
    Then the "disabled" attribute of "#ltq-feature-local-ltqfixture-teamview-switch" "css_element" should be set
    And I should see "A documented approval is required" in the "#ltq-feature-local-ltqfixture-teamview" "css_element"
