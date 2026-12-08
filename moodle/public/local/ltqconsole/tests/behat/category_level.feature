@local @local_ltqconsole @javascript
Feature: Switch a feature off for a category branch
  In order to run a function only in the departments that need it
  As an administrator
  I need values on category level that apply to subcategories and courses of that category only

  Background:
    Given the following "categories" exist:
      | name           | category | idnumber |
      | Category A     | 0        | CATA     |
      | Subcategory A1 | CATA     | CATA1    |
      | Category B     | 0        | CATB     |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | CATA1    |
      | Course 2 | C2        | CATB     |

  Scenario: A value on category level applies to its subcategories and courses only
    Given I log in as "admin"
    And I am on the "CATA" "category" page
    When I navigate to "Feature flags" in current page administration
    Then I should see "Level: Category, Category A."
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "No data is deleted" in the ".modal-dialog" "css_element"
    And I click on "Turn off" "button" in the ".modal-dialog" "css_element"
    And I should see "Set on this level" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I am on the "CATA1" "category" page
    And I navigate to "Feature flags" in current page administration
    And I should see "Inherited" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I am on "Course 1" course homepage
    And I navigate to "Feature flags" in current page administration
    And I should see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I am on the "CATB" "category" page
    And I navigate to "Feature flags" in current page administration
    And I should see "Active" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I should not see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I am on "Course 2" course homepage
    And I navigate to "Feature flags" in current page administration
    And I should not see "Inactive" in the "#ltq-feature-local-ltqfixture-reports" "css_element"

  Scenario: The overview lists deviations with their context and a link
    Given I log in as "admin"
    And I am on the "CATA" "category" page
    And I navigate to "Feature flags" in current page administration
    And I click on "On" "button" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
    And I click on "Turn off" "button" in the ".modal-dialog" "css_element"
    When I navigate to "Control console > Feature flags" in site administration
    Then I should see "Category A" in the "ltq-console-deviations" "table"
    And I should see "Off" in the "ltq-console-deviations" "table"
    And I should not see "Category B" in the "ltq-console-deviations" "table"
    And I click on "Category A" "link" in the "ltq-console-deviations" "table"
    And I should see "Level: Category, Category A."
    And I should see "Set on this level" in the "#ltq-feature-local-ltqfixture-reports" "css_element"
