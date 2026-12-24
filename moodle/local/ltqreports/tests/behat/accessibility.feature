@local @local_ltqreports @javascript @accessibility
Feature: Accessibility of the report templates
  In order to create reports from templates with assistive technology
  As a training manager
  I need a page that meets the accessibility standards, also at 320 pixels

  Scenario: The templates meet the standards, also at 320 pixels
    Given I log in as "admin"
    And I am on the "local_ltqreports > Templates" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change viewport size to "320x800"
    And I am on the "local_ltqreports > Templates" page
    Then I should see "Course completion by course" in the "local-ltqreports-templates" "table"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario: The page with the feature switched off meets the standards
    Given the ltq report templates feature is switched off
    And I log in as "admin"
    When I am on the "local_ltqreports > Templates" page
    Then I should see "Report templates are switched off."
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
