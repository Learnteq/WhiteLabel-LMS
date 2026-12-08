@local @local_ltqbuilder @javascript
Feature: Content of builder pages stays data in the editor
  In order to open pages that other people edited without risk
  As a manager of builder pages
  I need the editor to show page content as text, keep unsaved copies only for me and say what undo did

  Background:
    Given the ltq page builder is enabled
    And the following "users" exist:
      | username | firstname | lastname | email             |
      | jonas    | Jonas     | Weber    | jonas@example.com |
    And the following "roles" exist:
      | shortname  | name        | archetype |
      | pageeditor | Page editor |           |
    And the following "permission overrides" exist:
      | capability            | permission | role       | contextlevel | reference |
      | local/ltqbuilder:edit | Allow      | pageeditor | System       |           |
    And the following "role assigns" exist:
      | user  | role       | contextlevel | reference |
      | jonas | pageeditor | System       |           |
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "<img src=x onerror=\"window.__ltqxss=1\">Hi", "tone": "brand-subtle"}},
           {"id": "8b3e2c74-5a2f-4e3a-9c83-4f9d7a2a0c33", "type": "text", "version": 1,
            "props": {"html": "<p>Courses <img src=y onerror=\"window.__ltqxss=2\">for everybody.</p>"}}]}]},
         {"id": "1c7e5b9f-7b54-4e6c-9d7d-3b1d5e2fa032", "label": "Courses", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "9c4f3d85-6b3a-4f4b-8d94-5a0e8b3b1d44", "type": "heading", "version": 1,
            "props": {"text": "Our programmes", "level": 2}}]}]}]}
      """

  Scenario: Markup in page content is shown as text in the structure and never runs (QA-B0.2.0-001)
    Given I log in as "admin"
    When I open the ltq builder editor for the front page
    Then I should see "Hero: <img src=x onerror=" in the "#ltq-editor-tree" "css_element"
    And I should see "Text: Courses for everybody." in the "#ltq-editor-tree" "css_element"
    And no script from the ltq builder page content should have run

  Scenario: Removing a section with blocks asks first, undo brings it back with focus and announcement (QA-B0.2.0-008)
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I click on "Section 2: Courses" "text"
    When I click on "Remove" "button" in the "#ltq-editor" "css_element"
    And I click on "Remove section" "button" in the "Remove section" "dialogue"
    Then I should not see "Section 2: Courses" in the "#ltq-editor-tree" "css_element"
    And I click on "Undo" "button"
    And I should see "Section 2: Courses" in the "#ltq-editor-tree [aria-selected='true']" "css_element"
    And the focused element is "#ltq-editor-tree [aria-selected='true']" "css_element"
    And the ltq builder editor should announce "Undone: removing Section 2: Courses."
    And I click on "Redo" "button"
    And I should not see "Section 2: Courses" in the "#ltq-editor-tree" "css_element"
    And the ltq builder editor should announce "Redone: removing Section 2: Courses."

  Scenario: A copy in the browser is offered only to the person it belongs to (QA-B0.2.0-006)
    Given I log in as "admin"
    And the browser keeps an ltq builder copy of "jonas" for the front page
    When I open the ltq builder editor for the front page
    Then I should not see "This browser keeps changes that were not saved."
    And the browser should keep 0 ltq builder copies
    And the browser keeps an ltq builder copy of "admin" for the front page
    And I open the ltq builder editor for the front page
    And I should see "This browser keeps changes that were not saved."
    And the browser should keep 1 ltq builder copy of "admin"

  Scenario: The login page removes all copies in the browser (QA-B0.2.0-006)
    Given I log in as "jonas"
    And the browser keeps an ltq builder copy of "jonas" for the front page
    And the browser should keep 2 ltq builder copies
    When I log out
    And I visit "/login/index.php"
    Then the browser should keep 0 ltq builder copies
