@local @local_ltqbuilder
Feature: Visual editor without JavaScript
  In order to understand why the editor does not open
  As a person who edits builder pages
  I need a notice and the overview that works without JavaScript

  Background:
    Given the ltq page builder is enabled
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2}, "sections": []}
      """

  Scenario: The overview links to the editor, which needs JavaScript
    Given I log in as "admin"
    And I am on the ltq builder front page overview
    When I follow "Open editor"
    Then I should see "The editor needs JavaScript."
    And I should see "Academy" in the "#ltq-editor-heading" "css_element"
    And "Edit JSON (expert view)" "link" should exist

  Scenario: Without the capability to manage pages there is no expert view
    Given the following "users" exist:
      | username | firstname | lastname | email            |
      | mira     | Mira      | Author   | mira@example.com |
    And the following "roles" exist:
      | shortname  | name        | archetype |
      | pageeditor | Page editor |           |
    And the following "permission overrides" exist:
      | capability            | permission | role       | contextlevel | reference |
      | local/ltqbuilder:edit | Allow      | pageeditor | System       |           |
    And the following "role assigns" exist:
      | user | role       | contextlevel | reference |
      | mira | pageeditor | System       |           |
    And I log in as "mira"
    When I open the ltq builder editor for the front page
    Then I should see "The editor needs JavaScript."
    And "Edit JSON (expert view)" "link" should not exist
