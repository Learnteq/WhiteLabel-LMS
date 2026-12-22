@local @local_ltqaudit @javascript @accessibility
Feature: Accessibility of the page for auditors of the security log
  In order to manage the access of auditors with assistive technology
  As an instance administrator
  I need a page that meets the accessibility standards, also at 320 pixels

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | auditor1 | Anna      | Auditor  | auditor1@example.com |
      | auditor2 | Otto      | Old      | auditor2@example.com |

  Scenario: The page meets the standards with active and ended access, also at 320 pixels
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Auditors" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I set the field "User name" to "auditor1"
    And I press "Grant access"
    And I set the field "User name" to "auditor2"
    And I press "Grant access"
    And I press "Revoke access of Otto Old"
    Then I should see "Otto Old" in the "local-ltqaudit-auditors-ended" "table"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change viewport size to "320x800"
    And I am on the "local_ltqaudit > Auditors" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
