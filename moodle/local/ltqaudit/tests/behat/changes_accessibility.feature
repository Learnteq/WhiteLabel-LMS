@local @local_ltqaudit @javascript @accessibility
Feature: Accessibility of the change log of the configuration
  In order to read the change log with assistive technology
  As an auditor
  I need a page that meets the accessibility standards, also at 320 pixels

  Scenario: The change log meets the standards, also at 320 pixels
    Given I log in as "admin"
    And I navigate to "Security > Site security settings" in site administration
    And I set the field "Force users to log in to view user pictures" to "1"
    And I press "Save changes"
    When I am on the "local_ltqaudit > Change log" page
    Then I should see "core | forceloginforprofileimage" in the "local-ltqaudit-changes" "table"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change viewport size to "320x800"
    And I am on the "local_ltqaudit > Change log" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
