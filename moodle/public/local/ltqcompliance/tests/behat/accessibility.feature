@local @local_ltqcompliance @javascript @accessibility
Feature: Accessibility of the pages of mandatory trainings
  In order to use the mandatory trainings with assistive technology
  As a learner, line manager or compliance officer
  I need pages that meet the accessibility standards, also at 320 pixels and with theme_ltq

  Background:
    Given the following "courses" exist:
      | fullname             | shortname | enablecompletion |
      | Hazardous substances | GEF       | 1                |
    And the following "users" exist:
      | username | firstname | lastname | email                | department |
      | student1 | Sam       | Student  | student1@example.com | Laboratory |
      | manager1 | Mia       | Manager  | manager1@example.com | Management |
    And the following ltq compliance rules exist:
      | name                             | course | department | dueoffsetdays |
      | Hazardous substances instruction | GEF    | Laboratory | 5             |
    And the ltq compliance line manager of "student1" is "manager1"
    And the ltq compliance feature "team" is approved and switched on

  Scenario: Pages of the compliance officer meet the standards, also at 320 pixels
    Given I log in as "admin"
    And I am on the "local_ltqcompliance > Rules" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "Hazardous substances instruction" "local_ltqcompliance > Edit rule" page
    And I click on "Preview" "button" in the "region-main" "region"
    And I should see "Preview: the rule currently applies to 1 person(s)." in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Assignments" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "student1" "local_ltqcompliance > Extend deadline" page
    And I should see "Change deadline: Sam Student" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Matrix" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I am on the "local_ltqcompliance > Rules" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "Hazardous substances instruction" "local_ltqcompliance > Edit rule" page
    And I click on "Preview" "button" in the "region-main" "region"
    And I should see "Preview: the rule currently applies to 1 person(s)." in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Assignments" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "student1" "local_ltqcompliance > Extend deadline" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Matrix" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario: Pages of the learner and the line manager meet the standards, also at 320 pixels
    Given I log in as "student1"
    And I am on the "local_ltqcompliance > My trainings" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I log in as "manager1"
    And I am on the "local_ltqcompliance > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    When I change the viewport size to "320x800"
    And I am on the "local_ltqcompliance > Team" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: Learner and line manager use their pages with theme_ltq in <mode> mode
    Given the ltq compliance site uses the ltq theme in "<mode>" mode for "student1"
    And the ltq compliance site uses the ltq theme in "<mode>" mode for "manager1"
    And I log in as "student1"
    When I am on the "local_ltqcompliance > My trainings" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I log in as "manager1"
    And I am on the "local_ltqcompliance > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqcompliance > My trainings" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |

  Scenario Outline: The compliance officer uses the management pages with theme_ltq in <mode> mode
    Given the ltq compliance site uses the ltq theme in "<mode>" mode for "admin"
    And the ltq compliance site uses the ltq theme in "<mode>" mode for "manager1"
    And I log in as "admin"
    When I am on the "local_ltqcompliance > Rules" page
    Then the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "Hazardous substances instruction" "local_ltqcompliance > Edit rule" page
    And I click on "Preview" "button" in the "region-main" "region"
    And I should see "Preview: the rule currently applies to 1 person(s)." in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Assignments" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "student1" "local_ltqcompliance > Extend deadline" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqcompliance > Matrix" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqcompliance > Assignments" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I log in as "manager1"
    And I am on the "local_ltqcompliance > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
