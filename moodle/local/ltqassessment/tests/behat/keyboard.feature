@local @local_ltqassessment @javascript
Feature: Add an assessment preset with the keyboard only
  In order to manage presets without a mouse
  As an administrator
  I need to add a preset with the keyboard

  Scenario: Add a preset with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Assessment presets and grade scheme" in site administration
    And I click on "Assessment presets" "link" in the "region-main" "region"
    When I set the focus on the "Add preset" "button"
    And I press the enter key
    And I set the focus on the "Name" "field"
    And I type "Lab report"
    And I set the focus on the "Save changes" "button"
    And I press the enter key
    Then I should see "The preset \"Lab report\" was saved." in the "region-main" "region"
