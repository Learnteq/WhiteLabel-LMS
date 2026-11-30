@local @local_ltqconsole @javascript
Feature: Switch a feature differently for a single course
  In order to run a function only where it is needed
  As an administrator
  I need to set exceptions on course level that other courses do not inherit

  Background:
    Given the following "categories" exist:
      | name       | category | idnumber |
      | Category A | 0        | CATA     |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | CATA     |
      | Course 2 | C2        | CATA     |

  Scenario: Admin turns a feature off for one course only
    Given I log in as "admin"
    And I am on "Course 1" course homepage
    When I navigate to "Feature flags" in current page administration
    Then I should see "Level: Course, Course 1."
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "No data is deleted" in the ".modal-dialog" "css_element"
    And I click on "Turn off" "button" in the ".modal-dialog" "css_element"
    And I should see "Set on this level" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "Not switchable on this level." in the "#ltq-feature-local-ltqfixture-dashboard" "css_element"
    And I am on "Course 2" course homepage
    And I navigate to "Feature flags" in current page administration
    And I should see "Inherited" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And the "aria-checked" attribute of "#ltq-feature-local-ltqfixture-reports-switch" "css_element" should contain "true"
    And I navigate to "Control console > Feature flags" in site administration
    And I should see "Course 1" in the "ltq-console-deviations" "table"
    And I should not see "Course 2" in the "ltq-console-deviations" "table"

  Scenario: Admin resets a course exception to the inherited value
    Given I log in as "admin"
    And I am on "Course 1" course homepage
    And I navigate to "Feature flags" in current page administration
    And I click on "Off" "button" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    And I should see "Set on this level" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    When I click on "Use inherited value" "button" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    Then I should see "Inherited" in the "#ltq-feature-local-ltqfixture-badges" "css_element"
    And the "aria-checked" attribute of "#ltq-feature-local-ltqfixture-badges-switch" "css_element" should contain "false"
