@tool @tool_ltqpresets @javascript @accessibility
Feature: Accessibility of the configuration presets
  In order to manage presets with assistive technology in any colour mode
  As an administrator
  I need the overview, the preview, the confirmation, the log and the import to meet the accessibility standards

  Scenario Outline: Presets pages meet the accessibility standards in <mode> mode
    Given the ltq presets colour mode is "<mode>" for "admin"
    And I log in as "admin"
    When I navigate to "Configuration presets" in site administration
    Then the page should meet accessibility standards
    And I click on "Preview" "link" in the "Sovereign" "table_row"
    And the page should meet accessibility standards
    And I press "Apply preset"
    And the page should meet accessibility standards
    And I press "Apply preset"
    And I should see "Preset applied:"
    And the focused element is "Summary" "heading"
    And the page should meet accessibility standards
    And I click on "Back to the log" "button"
    And the page should meet accessibility standards
    And I navigate to "Configuration presets" in site administration
    And I follow "Import preset"
    And the page should meet accessibility standards
    And I navigate to "Configuration presets" in site administration
    And I follow "Compare presets"
    And I press "Compare"
    And the page should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
