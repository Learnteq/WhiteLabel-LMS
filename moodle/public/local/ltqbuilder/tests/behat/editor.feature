@local @local_ltqbuilder @javascript
Feature: Visual editor of the page builder
  In order to design the front page without code
  As a person who edits builder pages
  I need an editor that works with the keyboard, checks the page and keeps revisions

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
            "props": {"heading": "Learn with the academy", "tone": "brand-subtle"}},
           {"id": "8b3e2c74-5a2f-4e3a-9c83-4f9d7a2a0c33", "type": "text", "version": 1,
            "props": {"html": "<p>Courses for everybody.</p>"}}]}]}]}
      """

  Scenario: Insert a block with the keyboard, change a property, move it with the menu and save
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I click on "Hero: Learn with the academy" "text"
    When I set the focus on the "Insert block" "button"
    And I press the enter key
    And I type "level"
    And I press the tab key
    And I press the enter key
    Then I should see "Heading: New content" in the "#ltq-editor-tree" "css_element"
    And the focused element is "#ltq-editor-tree [aria-selected='true']" "css_element"
    And I press the enter key
    And the focused element is "Text" "field"
    And I set the field "Text" to "Our programmes"
    And I should see "Heading: Our programmes" in the "#ltq-editor-tree" "css_element"
    And "Heading: Our programmes" "text" should appear after "Hero: Learn with the academy" "text"
    And "Heading: Our programmes" "text" should appear before "Text: Courses for everybody." "text"
    And I click on "Move down" "button"
    And "Heading: Our programmes" "text" should appear after "Text: Courses for everybody." "text"
    And I press "Save draft"
    And I should see "Draft saved at" in the "#ltq-editor-status" "css_element"
    And the ltq builder front page draft should contain "Our programmes"

  Scenario: Move a block with the keyboard and undo the move
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    When I click on "Text: Courses for everybody." "text"
    And I press the alt up key
    Then "Text: Courses for everybody." "text" should appear before "Hero: Learn with the academy" "text"
    And I click on "Undo" "button"
    And "Text: Courses for everybody." "text" should appear after "Hero: Learn with the academy" "text"

  Scenario: The checks block publishing until the error is fixed
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I click on "Hero: Learn with the academy" "text"
    And I click on "Insert block" "button"
    And I set the field "Search blocks" to "level"
    And I click on "button[data-type='heading']" "css_element"
    And I set the field "Text" to "Skipped level"
    And I set the field "Heading level" to "4"
    When I press "Publish"
    Then I should see "skips a level (level 4). Suggested level: 3." in the "#ltq-editor-form" "css_element"
    And the focused element is "Heading level" "field"
    And the "aria-invalid" attribute of "Heading level" "field" should contain "true"
    And I set the field "Heading level" to "3"
    And I should not see "skips a level" in the "#ltq-editor-form" "css_element"
    And I press "Publish"
    And I click on "Publish" "button" in the ".modal-dialog" "css_element"
    And I should see "Published." in the "#ltq-editor-status" "css_element"
    And the ltq builder published front page should contain "Skipped level"

  Scenario: Compare revisions on block level and restore a revision
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I click on "Hero: Learn with the academy" "text"
    And I set the field "Heading" to "Learn with us"
    And I press "Save draft"
    And I should see "Draft saved at" in the "#ltq-editor-status" "css_element"
    When I click on "Revisions" "button"
    Then I should see "Changed" in the "#ltq-compare-result" "css_element"
    And I should see "Learn with the academy" in the "#ltq-compare-result del" "css_element"
    And I should see "Learn with us" in the "#ltq-compare-result ins" "css_element"
    And I click on "[data-action='restorerevision']" "css_element"
    And I should see "Hero: Learn with the academy" in the "#ltq-editor-tree" "css_element"
    And the ltq builder front page draft should contain "Learn with the academy"

  Scenario: A second person sees who edits the page and opens it read only
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I log out
    When I log in as "jonas"
    And I open the ltq builder editor for the front page
    Then I should see "Admin User is editing this page since" in the "#ltq-editor-lock-text" "css_element"
    And "Insert block" "button" should not be visible
    And "Take over editing" "button" should not be visible
    And "Publish" "button" should not be visible
