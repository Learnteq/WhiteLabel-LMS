@local @local_ltqconsole @javascript @accessibility
Feature: Accessibility of the control console
  In order to use the control console with assistive technology
  As an administrator
  I need pages that meet the accessibility standards

  Scenario: The console on instance and course level meets accessibility standards
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And I log in as "admin"
    When I navigate to "Control console > Feature flags" in site administration
    Then the page should meet accessibility standards
    And the "ltq-console-features" "table" should meet accessibility standards with "best-practice" extra tests
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And the page should meet accessibility standards
    And I click on "Cancel" "button" in the ".modal-dialog" "css_element"
    And I am on "Course 1" course homepage
    And I navigate to "Feature flags" in current page administration
    And the page should meet accessibility standards
    And I navigate to "Control console > Approvals" in site administration
    And the page should meet accessibility standards
