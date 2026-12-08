@local @local_ltqteamview
Feature: Who sees my learning data
  In order to know what my line manager sees about my learning
  As an employee
  I need a page in the user menu and the profile that names my line managers and the kinds of data

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mia       | Manager  | manager1@example.com |
      | member1  | Sam       | Member   | member1@example.com  |
      | lonely   | Lou       | Lonely   | lonely@example.com   |
    And the ltq teamview line manager of "member1" is "manager1"

  Scenario: The page names the line manager, the kinds of data and the approval
    Given the ltq teamview feature "team view" is switched on with fields "completionstate"
    When I log in as "member1"
    And I follow "Who sees my learning data" in the user menu
    Then I should see "Your line managers" in the "region-main" "region"
    And I should see "Mia Manager" in the "region-main" "region"
    And I should see "Completion state per duty training" in the "region-main" "region"
    And I should not see "Deadline per duty training" in the "region-main" "region"
    And I should see "Legal basis of the team view: Works agreement 2026/4" in the "region-main" "region"
    And I should see "Line managers do not see grades" in the "region-main" "region"
    And I should see "Site administrators can open all data of the platform, including yours. Number of persons: 1" in the "region-main" "region"

  Scenario: Without an effective view the page says that no line manager sees the data
    When I log in as "member1"
    And I am on the "member1" "user > profile" page
    And I click on "Who sees my learning data" "link" in the "region-main" "region"
    Then I should see "No line manager sees your learning data" in the "region-main" "region"
    And I should not see "Mia Manager" in the "region-main" "region"
    And I log out
    And I log in as "lonely"
    And I am on the "local_ltqteamview > Visibility" page
    And I should see "No line manager sees your learning data" in the "region-main" "region"

  Scenario: With the transparency key off the page and the menu entry are gone
    Given the ltq teamview feature "transparency" is switched off
    When I log in as "member1"
    Then "Who sees my learning data" "link" should not exist in the user menu
    And I am on the "local_ltqteamview > Visibility" page
    And I should see "This page is switched off." in the "region-main" "region"
