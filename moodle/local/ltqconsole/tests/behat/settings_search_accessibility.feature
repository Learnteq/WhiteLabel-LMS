@local @local_ltqconsole @javascript @accessibility
Feature: Accessibility of the settings search
  In order to search settings with assistive technology
  As an administrator
  I need a search page that meets the accessibility standards, also at 320 pixels

  Scenario: The search with hits meets the standards, also at 320 pixels
    Given I log in as "admin"
    And I navigate to "Control console > Search settings" in site administration
    And the page should meet accessibility standards
    When I set the field "What do you want to set?" to "ltqfixture"
    Then I should see "Module off" in the "#ltq-settingsearch-hits" "css_element"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change viewport size to "320x800"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
