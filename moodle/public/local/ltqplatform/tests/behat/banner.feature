@local @local_ltqplatform
Feature: Warning levels of the package limits
  In order to upgrade or tidy up in time
  As an administrator
  I need to see a banner when the usage reaches a warning level of a package limit

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |

  Scenario: Administrators see the reached level with links, others do not
    Given the ltq platform account limit is at the warning level "80"
    When I log in as "admin"
    Then I should see the ltq platform banner
    And I should see "Package limit almost reached: Accounts" in the "[data-region='local_ltqplatform-banners']" "css_element"
    And I click on "Show usage" "link" in the "[data-region='local_ltqplatform-banners']" "css_element"
    And I should see "Usage of the package limits"
    And I should see "80 % reached" in the "Accounts" "table_row"
    And I log out
    And I log in as "teacher1"
    And I should not see the ltq platform banner

  Scenario: A closed level stays hidden until the next level is reached
    Given the ltq platform account limit is at the warning level "80"
    And I log in as "admin"
    When I press "Hide"
    Then I should see "The notice is hidden until a higher warning level is reached."
    And I should not see the ltq platform banner
    And the ltq platform account limit is at the warning level "100"
    And I reload the page
    And I should see the ltq platform banner
    And I should see "Package limit reached: Accounts"
    And I should see "Existing accounts can still log in and learn."

  Scenario: No banner on login pages and without reached level
    Given I log in as "admin"
    And I should not see the ltq platform banner
    When the ltq platform account limit is at the warning level "100"
    And I visit "/login/index.php"
    Then I should not see the ltq platform banner
    And I am on homepage
    And I should see the ltq platform banner

  Scenario: The usage page shows the limits without a banner switch
    Given the ltq platform account limit is at the warning level "100"
    And I log in as "admin"
    When I am on the "local_ltqplatform > Package usage" page
    Then I should see "100 % reached" in the "Accounts" "table_row"
    And I press "Calculate now"
    And I should see "The usage was calculated again."
