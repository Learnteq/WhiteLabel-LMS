@local @local_ltqteamview @javascript @_file_upload
Feature: Import of line managers
  In order to maintain line managers without a directory
  As an administrator
  I need to import a CSV file and get a report of the faulty rows with their numbers

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                | idnumber |
      | boss     | Mia       | Manager  | boss@example.com     | M-1      |
      | emp1     | Sam       | Member   | emp1@example.com     | E-1      |
      | emp2     | Kim       | Member   | emp2@example.com     | E-2      |
    And the ltq teamview import is prepared
    And the ltq teamview feature "relations" is switched on with fields ""

  Scenario: The check writes nothing, the import adds valid rows and reports faulty rows
    Given I log in as "admin"
    And I am on the "local_ltqteamview > Import" page
    And I upload "local/ltqteamview/tests/fixtures/import.csv" file to "CSV file" filemanager
    And I set the field "Delimiter" to "semicolon"
    When I press "Check without import"
    Then I should see "Result of the check (nothing written)" in the "region-main" "region"
    And I should see "Line manager added: 2" in the "region-main" "region"
    And I should see "Faulty rows: 2" in the "region-main" "region"
    And I should see "No account with the ID number of the person" in the "X-404" "table_row"
    And "//table[contains(@class, 'local-ltqteamview-errors')]//tr[td[normalize-space(.)='X-404']]/th[normalize-space(.)='4']" "xpath_element" should exist
    And I should see "Person and line manager are the same account" in the "region-main" "region"
    And I am on the "local_ltqteamview > Import" page
    And I upload "local/ltqteamview/tests/fixtures/import.csv" file to "CSV file" filemanager
    And I set the field "Delimiter" to "semicolon"
    And I press "Import"
    And I should see "Result of the import" in the "region-main" "region"
    And I should see "Line manager added: 2" in the "region-main" "region"
    And I should see "Download faulty rows as CSV" in the "region-main" "region"
    And I am on the "local_ltqteamview > Status" page
    And I should see "Derived assignments" in the "region-main" "region"
