@theme @theme_ltq @javascript @accessibility
Feature: Accessibility of the LTQ theme in light and dark mode
  In order to use the site with assistive technology in any colour mode
  As a user
  I need dashboard, course page and login page to meet the accessibility standards in light and dark mode

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Course 1 | C1        | topics |
    And the following "activities" exist:
      | activity | name         | course |
      | page     | Introduction | C1     |
      | assign   | Case study   | C1     |

  Scenario Outline: Dashboard and course page meet the accessibility standards in <mode> mode
    Given the ltq colour mode of "admin" is "<mode>"
    And I log in as "admin"
    When I visit "/my/"
    Then the page should be shown in the ltq colour mode "<mode>"
    And the page should meet accessibility standards
    And I am on "Course 1" course homepage
    And the page should be shown in the ltq colour mode "<mode>"
    And the page should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario: The login page meets the accessibility standards in light and dark mode
    Given I visit "/login/index.php"
    And the page should be shown in the ltq colour mode "light"
    And the page should meet accessibility standards
    When I click on "Dark mode" "button"
    Then the page should be shown in the ltq colour mode "dark"
    And the page should meet accessibility standards
