@editor @editor_tiny @tiny @tiny_ltqa11yhint @javascript
Feature: Settings of the accessibility check in the editor
  In order to adapt the check to the rules of the organisation
  As an administrator
  I need to switch single check rules and see which functions the core provides

  Scenario: The administrator switches rules off and the choice is kept
    Given I log in as "admin"
    When I visit "/admin/settings.php?section=tiny_ltqa11yhint_settings"
    Then I should see "Active rules" in the "region-main" "region"
    And I should see "tiny_media" in the "region-main" "region"
    And I should see "tiny_accessibilitychecker" in the "region-main" "region"
    And the field "Text contrast too low" matches value "1"
    And I set the field "Text contrast too low" to "0"
    And I set the field "Table without header cells" to "0"
    And I click on "Save changes" "button" in the "region-main" "region"
    And I should see "Changes saved" in the "region-main" "region"
    And the field "Text contrast too low" matches value "0"
    And the field "Table without header cells" matches value "0"
    And the field "Skipped heading level" matches value "1"
    And the field "Media without captions" matches value "1"

  Scenario: The plugin is listed in the plugin management of the editor
    Given I log in as "admin"
    When I visit "/admin/settings.php?section=editorsettingstiny"
    Then I should see "Accessibility hints" in the "region-main" "region"
