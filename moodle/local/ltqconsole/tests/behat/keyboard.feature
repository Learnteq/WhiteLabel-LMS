@local @local_ltqconsole @javascript
Feature: Operate the control console with the keyboard only
  In order to use the control console without a mouse
  As an administrator
  I need to reach and operate every switch and the confirmation dialog with the keyboard

  Scenario: Switch a feature off and on again with the keyboard
    Given I log in as "admin"
    And I navigate to "Control console > Feature flags" in site administration
    When I set the focus on the "#ltq-feature-local-ltqfixture-reports-switch" "css_element"
    And I press the enter key
    Then I should see "No data is deleted" in the ".modal-dialog" "css_element"
    And I press the escape key
    And I should not see "No data is deleted"
    And the focused element is "#ltq-feature-local-ltqfixture-reports-switch" "css_element"
    And I press the space key
    And I should see "No data is deleted" in the ".modal-dialog" "css_element"
    And I press the tab key
    And I press the tab key
    And I press the tab key
    And the focused element is "Turn off" "button"
    And I press the enter key
    And I should see "The feature state was saved."
    And the "aria-checked" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "false"
    And I set the focus on the "#ltq-feature-local-ltqfixture-reports-switch" "css_element"
    And I press the enter key
    And the "aria-checked" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "true"
