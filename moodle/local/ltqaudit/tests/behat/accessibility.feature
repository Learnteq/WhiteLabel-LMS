@local @local_ltqaudit @javascript @accessibility
Feature: Accessibility of the security log
  In order to analyse security incidents with assistive technology
  As an instance administrator
  I need a security log that meets the accessibility standards, also at 320 pixels and with theme_ltq

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And I run the scheduled task "\local_ltqaudit\task\purge_security_log"

  Scenario: The security log meets the standards, also at 320 pixels
    Given I log in as "admin"
    When I am on the "local_ltqaudit > Security log" page
    Then "Role assigned" "text" should exist in the "Mara Manager" "table_row"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I set the field "Account" to "nobody-here"
    And I click on "Show" "button" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqaudit > Security log" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: The security log with theme_ltq in <mode> mode
    Given the ltq audit site uses the ltq theme in "<mode>" mode for "admin"
    And I log in as "admin"
    When I am on the "local_ltqaudit > Security log" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqaudit > Security log" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
