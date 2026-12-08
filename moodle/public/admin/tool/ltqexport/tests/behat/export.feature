@tool @tool_ltqexport
Feature: Export of many courses as course backups
  In order to keep and move the courses of my organisation
  As a person who manages courses
  I need to export many courses as standard course backups with a manifest, follow the progress and download the result

  Background:
    Given the following "categories" exist:
      | name     | category | idnumber |
      | Sciences | 0        | SCI      |
      | Arts     | 0        | ART      |
    And the following "courses" exist:
      | fullname  | shortname | category |
      | Biology   | BIO       | SCI      |
      | Chemistry | CHE       | SCI      |
      | Painting  | PAI       | ART      |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | Category     | SCI       |

  Scenario: The admin exports a category, follows the progress, downloads the package once and it expires
    Given I log in as "admin"
    And I am on the "tool_ltqexport > Export" page
    And I should see "You have not started any export yet." in the "region-main" "region"
    And I set the following fields in the "region-main" "region" to these values:
      | Selection | Courses of a category |
      | Category  | Sciences              |
    When I click on "Start export" "button" in the "region-main" "region"
    Then I should see "0 of 2 courses finished (0 %). Status: Queued." in the "region-main" "region"
    And I should see "Waiting or running: 2" in the ".tool-ltqexport-summary" "css_element"
    And I should see "Queued" in the ".tool-ltqexport-itemtable" "css_element"
    And "Download package" "link" should not exist in the "region-main" "region"
    And I run all adhoc tasks
    And I reload the page
    And I should see "2 of 2 courses finished (100 %). Status: Done." in the "region-main" "region"
    And I should see "Exported: 2" in the ".tool-ltqexport-summary" "css_element"
    And I should see "Biology" in the ".tool-ltqexport-itemtable" "css_element"
    And I should see "Chemistry" in the ".tool-ltqexport-itemtable" "css_element"
    And I should not see "Painting" in the ".tool-ltqexport-itemtable" "css_element"
    And I should see "SHA-256 of the manifest" in the ".tool-ltqexport-result" "css_element"
    And following "Download package" "link" in the ".tool-ltqexport-result" "css_element" should download a file that:
      | has mimetype         | application/zip |
      | contains file in zip | manifest.json   |
    And I reload the page
    And I should see "The package was downloaded completely on" in the ".tool-ltqexport-result" "css_element"
    And "Download package" "link" should not exist in the "region-main" "region"
    And the newest ltq export of "admin" has the status "done"
    And I run the scheduled task "\tool_ltqexport\task\cleanup_exports"
    And the newest ltq export of "admin" has the status "done"

  Scenario: A category manager exports a list of courses of the category only and without user data
    Given the following "permission overrides" exist:
      | capability                    | permission | role    | contextlevel | reference |
      | tool/ltqexport:exportuserdata | Prohibit   | manager | Category     | SCI       |
    And I log in as "manager1"
    And I am on the "SCI" "tool_ltqexport > Category export" page
    And I should see "Without user data. You do not have the right to export user data." in the "region-main" "region"
    And I set the following fields in the "region-main" "region" to these values:
      | Selection | List of courses |
      | Courses   | BIO, PAI        |
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "You may not export these courses: PAI" in the "region-main" "region"
    And I set the following fields in the "region-main" "region" to these values:
      | Courses | BIO |
    When I click on "Start export" "button" in the "region-main" "region"
    Then I should see "0 of 1 courses finished (0 %)" in the "region-main" "region"
    And I run all adhoc tasks
    And I reload the page
    And I should see "1 of 1 courses finished (100 %). Status: Done." in the "region-main" "region"
    And "Download package" "link" should exist in the ".tool-ltqexport-result" "css_element"
    And I click on "Back to the course export" "link" in the "region-main" "region"
    And I should see "Done" in the ".tool-ltqexport-jobtable" "css_element"
    And I log out
    And I log in as "student1"
    And opening the newest ltq export of "manager1" should show "This export does not exist or is not yours."

  Scenario: The admin sees the skipped courses, and the feature flag switches the export off
    Given I log in as "admin"
    And I am on the "tool_ltqexport > Export" page
    And I set the following fields in the "region-main" "region" to these values:
      | Selection | List of courses |
      | Courses   | PAI, NOPE       |
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "No course matches these entries: NOPE" in the "region-main" "region"
    And I set the following fields in the "region-main" "region" to these values:
      | Courses | PAI |
    And I click on "Start export" "button" in the "region-main" "region"
    And I should see "0 of 1 courses finished" in the "region-main" "region"
    And the ltq export test course "PAI" is deleted
    And I run all adhoc tasks
    When I reload the page
    Then I should see "Skipped" in the ".tool-ltqexport-itemtable" "css_element"
    And I should see "The course was deleted after the start of the export." in the ".tool-ltqexport-itemtable" "css_element"
    And I should see "No course could be exported, so there is no package." in the ".tool-ltqexport-result" "css_element"
    And the ltq export feature is switched off
    And opening the newest ltq export of "admin" should show "The course export is switched off."
