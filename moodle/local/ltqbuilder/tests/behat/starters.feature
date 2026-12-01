@local @local_ltqbuilder
Feature: Starter sites
  In order to present my site right away
  As an administrator
  I need to install a starter site in a few clicks, preview it without data and remove its example content again

  Background:
    Given the ltq page builder is enabled
    And the following "categories" exist:
      | name         | idnumber |
      | Own category | OWN      |
    And the following "courses" exist:
      | fullname   | shortname | category |
      | Own course | OWN1      | OWN      |

  Scenario: Install a starter site in at most three clicks and remove only its example content
    Given I log in as "admin"
    And I navigate to "Appearance > Starter sites" in site administration
    And I should see "SS01 University"
    And I should see "Faculty of Engineering" in the "SS01 University" "list_item"
    When I click on "Install" "link" in the "SS01 University" "list_item"
    And I should see "Install the starter site University?"
    And I press "Install now"
    Then I should see "The starter site University is installed"
    And the ltq builder published front page should contain "University learning platform"
    And I am on course index
    And I should see "Faculties"
    And I should see "Central institutions"
    And I should see "Own category"
    And I navigate to "Appearance > Starter sites" in site administration
    And I should see "Installed: University, version 1.0.0"
    And "Install" "link" should not exist in the "SS02 School" "list_item"
    And I click on "Remove example content" "link"
    And I press "Remove now"
    And I should see "Example content removed: 13 objects deleted or restored."
    And I am on course index
    And I should not see "Faculties"
    And I should not see "Central institutions"
    And I should see "Own category"
    And I am on "Own course" course homepage
    And I should see "Own course"

  Scenario: Preview a starter site without creating data
    Given I log in as "admin"
    When I visit "/local/ltqbuilder/starterpreview.php?key=ss05_compliance"
    Then I should see "Mandatory training"
    And I should see "Questions about deadlines"
    And I should see "Data protection"
    And I visit "/local/ltqbuilder/starterpreview.php?key=ss05_compliance&page=course"
    And I should see "Data protection basics"
    And I am on course index
    And I should not see "Data protection"

  Scenario: Create the login page with the mandatory login block
    Given I log in as "admin"
    And I navigate to "Appearance > Page builder" in site administration
    When I press "Create the login page"
    Then I should see "Errors: 0, warnings: 0." in the "#ltq-check-summary" "css_element"
    And I press "Publish"
    And the ltq builder published login page should contain "Welcome. Log in with your account to continue."
