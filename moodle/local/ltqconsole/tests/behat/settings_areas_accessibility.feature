@local @local_ltqconsole @javascript @accessibility
Feature: Accessibility of the settings ordered by task
  In order to read the settings with assistive technology
  As an administrator
  I need a page that meets the accessibility standards, also at 320 pixels

  Scenario: The page with a changed setting meets the standards, also at 320 pixels
    Given the following config values are set as admin:
      | minpasswordlength  | 12 |
      | passwordreuselimit | 5  |
    And I log in as "admin"
    When I navigate to "Control console > Settings by task" in site administration
    Then I should see "Changed" in the "[data-group='passwordrules']" "css_element"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I press "Expert"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change viewport size to "320x800"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
