@local @local_ltqa11y @javascript @accessibility
Feature: Accessibility of the statement and the report form
  In order to read the statement and report barriers with assistive technology
  As a person with or without an account
  I need pages and forms of the plugin that meet the accessibility standards

  Background:
    Given the following config values are set as admin:
      | minfilltime | 0 | local_ltqa11y |
    And the ltq a11y statement is published

  Scenario: Statement, report form with errors and confirmation meet the standards without login, also at 320 pixels
    Given I am on the "local_ltqa11y > Statement" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqa11y > Report form" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the following fields to these values:
      | Description of the barrier | The chart has no text alternative. |
      | E-mail address             | not an address                     |
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Enter a valid e-mail address." in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "E-mail address" to ""
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Your report was received." in the "#local-ltqa11y-receipt" "css_element"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I am on the "local_ltqa11y > Statement" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqa11y > Report form" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario: Editor, list and handling meet the standards for the admin, also at 320 pixels
    Given the ltq a11y report "A11Y-TEST-0002" with the description "Low contrast." exists
    And I log in as "admin"
    And I am on the "local_ltqa11y > Editor" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqa11y > Reports" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "A11Y-TEST-0002" "local_ltqa11y > Report" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I am on the "local_ltqa11y > Reports" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqa11y > Editor" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: Guests, learners and the admin use their pages with theme_ltq in <mode> mode
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |
    And the ltq a11y report "A11Y-TEST-0003" with the description "Keyboard trap." exists
    And the ltq a11y site uses the ltq theme in "<mode>" mode for "student1"
    And I am on the "local_ltqa11y > Statement" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log in as "student1"
    When I am on the "local_ltqa11y > Statement" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqa11y > Report form" page
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Required" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And the ltq a11y site uses the ltq theme in "<mode>" mode for "admin"
    And I log in as "admin"
    And I am on the "local_ltqa11y > Reports" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "A11Y-TEST-0003" "local_ltqa11y > Report" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I log in as "student1"
    And I change the viewport size to "320x800"
    And I am on the "local_ltqa11y > Statement" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
