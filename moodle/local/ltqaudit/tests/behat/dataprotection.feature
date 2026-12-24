@local @local_ltqaudit
Feature: Data protection evidence for auditors
  In order to check the compliance with the data protection rules
  As an auditor
  I need to read data requests, policy versions and privacy providers

  Scenario: An administrator opens the three parts of the report
    Given I log in as "admin"
    When I am on the "local_ltqaudit > data protection" page
    Then I should see "Data requests" in the "region-main" "region"
    And I should see "No entries." in the "region-main" "region"
    When I follow "Policy versions"
    Then I should see "Moodle does not record from when to when a version applied." in the "region-main" "region"
    When I follow "Privacy providers"
    Then I should see "Privacy provider present" in the "local-ltqaudit-dataprotection" "table"
    And I should see "local_ltqaudit" in the "local-ltqaudit-dataprotection" "table"
