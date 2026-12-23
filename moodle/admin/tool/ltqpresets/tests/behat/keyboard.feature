@tool @tool_ltqpresets @javascript
Feature: Apply a configuration preset with the keyboard only
  In order to apply a preset without a mouse
  As an administrator
  I need to reach the preview, apply and confirm with the keyboard

  Scenario: Preview and apply a preset with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I navigate to "Configuration presets" in site administration
    When I set the focus on the "//tr[contains(., 'Sovereign')]//a[contains(., 'Preview')]" "xpath_element"
    And I press the enter key
    Then I should see "Result of the dry run"
    And I set the focus on the "Apply preset" "button"
    And I press the enter key
    And I should see "Apply preset: Sovereign"
    And I set the focus on the "Apply preset" "button"
    And I press the enter key
    And I should see "Preset applied:"
    And the focused element is "Summary" "heading"
