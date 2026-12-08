@tool @tool_ltqpresets
Feature: Manage configuration presets
  In order to transfer a proven configuration without manual clicks
  As an administrator
  I need to preview, apply, undo, import, export and compare presets

  Background:
    Given I log in as "admin"

  Scenario: The overview lists the shipped presets
    When I navigate to "Configuration presets" in site administration
    Then I should see "Sovereign" in the "Available presets" "table"
    And I should see "Youth protection" in the "Available presets" "table"
    And I should see "Self-registration with consent" in the "Available presets" "table"
    And I should see "Package Professional" in the "Available presets" "table"
    And I should see "Shipped" in the "Sovereign" "table_row"
    And I should see "There is no run that can be undone."
    And I should see "Presets never contain passwords, keys, tokens or personal data."

  Scenario: The preview shows current and new values without changing anything
    Given I navigate to "Configuration presets" in site administration
    When I click on "Preview" "link" in the "Youth protection" "table_row"
    Then I should see "Preview: Youth protection"
    And I should see "Result of the dry run"
    And I should see "Nothing was written."
    And I should see "Users can only see their own blog" in the "core/bloglevel" "table_row"
    And I should see "Change" in the "core/bloglevel" "table_row"
    And I should see "Blog entries are only visible to their authors" in the "core/bloglevel" "table_row"
    And I should see "Unchanged" in the "core/registerauth" "table_row"
    And I navigate to "Configuration presets" in site administration
    And I should see "There is no run that can be undone."

  Scenario: Applying needs a confirmation and can be cancelled
    Given I navigate to "Configuration presets" in site administration
    And I click on "Preview" "link" in the "Youth protection" "table_row"
    When I press "Apply preset"
    Then I should see "Apply preset: Youth protection"
    And I should see "The run is logged and can be undone."
    And I press "Cancel"
    And I should see "Preview: Youth protection"
    And I navigate to "Configuration presets" in site administration
    And I should see "There is no run that can be undone."

  Scenario: Apply a preset, see the log and undo the run
    Given I navigate to "Configuration presets" in site administration
    And I click on "Preview" "link" in the "Youth protection" "table_row"
    And I press "Apply preset"
    And I should see "Apply preset: Youth protection"
    When I press "Apply preset"
    Then I should see "Preset applied:"
    And I should see "Summary"
    And I should see "Applied" in the "core/bloglevel" "table_row"
    And I should see "Youth protection (youth-protection)"
    And I click on "Back to the log" "button"
    And I should see "Applied" in the "Preset runs, newest first" "table"
    And I navigate to "Configuration presets" in site administration
    And I should see "Youth protection 1.1.0, applied on"
    And I press "Undo most recent run"
    And I should see "Values that are restored"
    And I should see "All site users can see all blog entries" in the "core/bloglevel" "table_row"
    And I should see "Undo the run?"
    And I press "Undo most recent run"
    And I should see "was undone:"
    And I should see "Restored" in the "core/bloglevel" "table_row"
    And I navigate to "Configuration presets" in site administration
    And I should see "There is no run that can be undone."
    And I click on "Preview" "link" in the "Youth protection" "table_row"
    And I should see "Change" in the "core/bloglevel" "table_row"

  Scenario: Import a pasted preset, preview it and delete it
    Given I navigate to "Configuration presets" in site administration
    And I follow "Import preset"
    When I set the field "Or paste the JSON text" to multiline:
      """
      {"schemaVersion": "1.0.0",
       "preset": {"id": "staging-copy", "name": "Staging copy", "version": "1.2.0"},
       "settings": [{"component": "core", "name": "bloglevel", "value": "1"},
                    {"component": "core", "name": "frontpage", "value": "1"}]}
      """
    And I press "Import"
    Then I should see "was imported. Check the preview before you apply it."
    And I should see "1 entries are skipped"
    And I should see "Preview: Staging copy"
    And I should see "Not on the allowlist of the presets." in the "core/frontpage" "table_row"
    And I navigate to "Configuration presets" in site administration
    And I should see "Imported" in the "Staging copy" "table_row"
    And I click on "Delete" "link" in the "Staging copy" "table_row"
    And I press "Delete"
    And I should see "was deleted."
    And I should not see "Staging copy" in the "Available presets" "table"

  Scenario: Import rejects secrets and invalid files
    Given I navigate to "Configuration presets" in site administration
    And I follow "Import preset"
    When I set the field "Or paste the JSON text" to multiline:
      """
      {"schemaVersion": "1.0.0",
       "preset": {"id": "leak", "name": "Leak", "version": "1.0.0"},
       "settings": [{"component": "core", "name": "smtppass", "value": "secret"}]}
      """
    And I press "Import"
    Then I should see "core/smtppass holds a password, key or token and must not be part of a preset."
    And I set the field "Or paste the JSON text" to multiline:
      """
      {"schemaVersion":
      """
    And I press "Import"
    And I should see "The file is no valid JSON"
    And I press "Cancel"
    And I should not see "Leak" in the "Available presets" "table"

  Scenario: Export the configuration and download a preset file
    Given I navigate to "Configuration presets" in site administration
    Then following "Export current configuration" should download between "500" and "200000" bytes
    And following "Download Sovereign" should download between "500" and "200000" bytes

  Scenario: Compare two presets
    Given I navigate to "Configuration presets" in site administration
    And I follow "Compare presets"
    When I set the following fields to these values:
      | First preset  | Sovereign        |
      | Second preset | Youth protection |
    And I press "Compare"
    Then I should see "Result of the comparison"
    And I should see "Only in the first preset" in the "core/updateautocheck" "table_row"
    And I should see "Only in the second preset" in the "core/bloglevel" "table_row"
    And I should see "Equal" in the "core/enablegravatar" "table_row"

  Scenario Outline: People without the right to configure the site cannot open <page>
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
      | manager1 | Manager   | One      | manager1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |
    And the following "permission overrides" exist:
      | capability              | permission | role    | contextlevel | reference |
      | tool/ltqpresets:manage  | Allow      | manager | System       |           |
    And I log out
    When I log in as "teacher1"
    Then the presets page "<page>" should deny access
    And I log out
    And I log in as "manager1"
    And the presets page "<page>" should deny access

    Examples:
      | page                         |
      | index.php                    |
      | preview.php?id=sovereign     |
      | apply.php?id=sovereign       |
      | undo.php                     |
      | import.php                   |
      | export.php                   |
      | compare.php                  |
      | log.php                      |
      | delete.php?id=sovereign      |

  Scenario: Confirmations need the session key and the content that was previewed
    Given the presets page "apply.php?id=youth-protection&confirm=1" should require a session key
    And the presets page "undo.php?confirm=1" should require a session key
    And I navigate to "Configuration presets" in site administration
    And I should see "There is no run that can be undone."
    When I visit "/admin/tool/ltqpresets/apply.php?id=youth-protection&hash=0123abcd"
    Then I should see "The preset was changed after the preview."
    And I should see "Preview: Youth protection"
    And I navigate to "Configuration presets" in site administration
    And I should see "There is no run that can be undone."

  Scenario: Names of presets are shown as text on every page
    Given an imported ltq preset "markup-name" is named "<b>Bold</b> <i>name</i>"
    And I navigate to "Configuration presets" in site administration
    And I should see "<b>Bold</b> <i>name</i>" in the "Available presets" "table"
    When I click on "Preview" "link" in the "markup-name" "table_row"
    Then I should see "Preview: <b>Bold</b> <i>name</i>"
    And I should see "/preset/name: texts of a preset must not contain HTML."
    And I should not see "Apply preset" in the "region-main" "region"
    And I visit "/admin/tool/ltqpresets/apply.php?id=markup-name"
    And I should see "Apply preset: <b>Bold</b> <i>name</i>"
    And I navigate to "Configuration presets" in site administration
    And I follow "Compare presets"
    And I set the following fields to these values:
      | First preset  | <b>Bold</b> <i>name</i> |
      | Second preset | Sovereign               |
    And I press "Compare"
    And I should see "Value in <b>Bold</b> <i>name</i>"
    And I navigate to "Configuration presets" in site administration
    And I click on "Delete" "link" in the "markup-name" "table_row"
    And I should see "Delete preset: <b>Bold</b> <i>name</i>"
    And I press "Delete"
    And I should see "The preset \"<b>Bold</b> <i>name</i>\" was deleted."
