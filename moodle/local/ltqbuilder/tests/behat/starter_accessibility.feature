@local @local_ltqbuilder @javascript @accessibility
Feature: Accessibility of the starter sites
  In order to start with a front page that everybody can use
  As an administrator and as a visitor
  I need starter sites whose front pages meet the accessibility standards in light and dark mode

  Background:
    Given the ltq page builder is enabled
    And the site uses the ltq theme with the site home

  Scenario Outline: Front page of the starter site <key> in <mode> mode
    Given the ltq starter site "<key>" is installed
    And the ltq builder colour mode of "admin" is "<mode>"
    And I log in as "admin"
    When I am on site homepage
    Then I should see "<heading>"
    And the page should meet accessibility standards

    Examples:
      | key             | mode  | heading                                    |
      | ss01_university | light | University learning platform               |
      | ss02_school     | light | Our learning platform                      |
      | ss03_corporate  | light | Learning in the academy                    |
      | ss04_provider   | light | Summer academy 2027: book your place now   |
      | ss05_compliance | light | Mandatory training                         |
      | ss01_university | dark  | University learning platform               |
      | ss03_corporate  | dark  | Learning in the academy                    |
      | ss05_compliance | dark  | Mandatory training                         |

  Scenario: Starter site selection and preview dialog with the keyboard
    Given I log in as "admin"
    And I navigate to "Appearance > Starter sites" in site administration
    And the page should meet accessibility standards
    When I click on "Preview" "button" in the "SS02 School" "list_item"
    Then "Preview: School" "dialogue" should be visible
    And I click on "Course page" "button" in the "Preview: School" "dialogue"
    And the "aria-pressed" attribute of "Course page" "button" should contain "true"
    And I click on "Dark" "button" in the "Preview: School" "dialogue"
    And the "aria-pressed" attribute of ".modal-content button[data-value='dark']" "css_element" should contain "true"
    And the page should meet accessibility standards
    And I press the escape key
    And "Preview: School" "dialogue" should not exist
    And the focused element is "Preview" "button" in the "SS02 School" "list_item"
