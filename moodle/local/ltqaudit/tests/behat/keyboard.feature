@local @local_ltqaudit @javascript
Feature: Filter the security log with the keyboard only
  In order to analyse security incidents without a mouse
  As an instance administrator
  I need to filter the log with the keyboard

  Scenario: Filter the security log by account with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I am on the "local_ltqaudit > Security log" page
    When I set the focus on the "Account" "field"
    And I type "nobody-here"
    And I press the enter key
    Then I should see "No account matches the value in the field Account, so no entries are shown." in the "region-main" "region"
