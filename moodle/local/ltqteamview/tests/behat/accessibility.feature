@local @local_ltqteamview @javascript @accessibility
Feature: Accessibility of the team view, the transparency page and the pages of line managers
  In order to use the team view with assistive technology
  As a line manager, employee or administrator
  I need pages that meet the accessibility standards, also at 320 pixels and with theme_ltq

  # Moodle 5.2.6 and 5.3.2 changed the accessible name of the button of the manual completion (MDL-90539). The
  # scenarios therefore use the core step "the manual completion button of ... is displayed as ...", which knows the
  # old and the new markup, and click links only inside the region "region-main".

  Background:
    Given the following "courses" exist:
      | fullname    | shortname | enablecompletion |
      | Fire safety | FIRE      | 1                |
    And the following "activities" exist:
      | activity | name         | course | idnumber | completion |
      | page     | Safety rules | FIRE   | PAGE1    | 1          |
    And the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | manager1 | Mia       | Manager  | manager1@example.com | M-1      |
      | member1  | Member1   | Team     | member1@example.com  | E-1      |
      | member2  | Member2   | Team     | member2@example.com  | E-2      |
      | member3  | Member3   | Team     | member3@example.com  | E-3      |
      | member4  | Member4   | Team     | member4@example.com  | E-4      |
      | member5  | Member5   | Team     | member5@example.com  | E-5      |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | member1 | FIRE   | student |
      | member2 | FIRE   | student |
      | member3 | FIRE   | student |
      | member4 | FIRE   | student |
      | member5 | FIRE   | student |
    And the ltq teamview line manager of "member1" is "manager1"
    And the ltq teamview line manager of "member2" is "manager1"
    And the ltq teamview line manager of "member3" is "manager1"
    And the ltq teamview line manager of "member4" is "manager1"
    And the ltq teamview line manager of "member5" is "manager1"
    And the ltq teamview import is prepared
    And the ltq teamview feature "team view" is switched on with fields "completionstate, duedate"

  Scenario: Learner, line manager and administrator pages meet the standards in Boost, also at 320 pixels
    Given I log in as "member1"
    And I am on "Fire safety" course homepage
    And the manual completion button of "Safety rules" is displayed as "Mark as done"
    And I toggle the manual completion state of "Safety rules"
    And the manual completion button of "Safety rules" is displayed as "Done"
    And I am on the "member1" "user > profile" page
    And I click on "Who sees my learning data" "link" in the "region-main" "region"
    And I should see "Mia Manager" in the "region-main" "region"
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqteamview > Visibility" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I change the viewport size to "large"
    When I log in as "manager1"
    And I am on the "local_ltqteamview > Team" page
    Then I should see "In progress" in the "region-main" "region"
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqteamview > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I change the viewport size to "large"
    And I log in as "admin"
    And I am on the "local_ltqteamview > Import" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqteamview > Status" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqteamview > Import" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqteamview > Status" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  @_file_upload
  Scenario: The report of the import meets the standards
    Given the ltq teamview feature "relations" is switched on with fields ""
    And I log in as "admin"
    And I am on the "local_ltqteamview > Import" page
    And I upload "local/ltqteamview/tests/fixtures/import.csv" file to "CSV file" filemanager
    And I set the field "Delimiter" to "semicolon"
    When I press "Check without import"
    Then I should see "Result of the check (nothing written)" in the "region-main" "region"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

  Scenario Outline: Team view and transparency page with theme_ltq in <mode> mode
    Given the ltq teamview site uses the ltq theme in "<mode>" mode for "member1"
    And the ltq teamview site uses the ltq theme in "<mode>" mode for "manager1"
    And the ltq teamview site uses the ltq theme in "<mode>" mode for "admin"
    And I log in as "member1"
    When I am on the "local_ltqteamview > Visibility" page
    Then the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqteamview > Visibility" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I change the viewport size to "large"
    And I log in as "manager1"
    And I am on the "local_ltqteamview > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I change the viewport size to "320x800"
    And I am on the "local_ltqteamview > Team" page
    And the page should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I log out
    And I change the viewport size to "large"
    And I log in as "admin"
    And I am on the "local_ltqteamview > Import" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
    And I am on the "local_ltqteamview > Status" page
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests

    Examples:
      | mode  |
      | light |
      | dark  |
