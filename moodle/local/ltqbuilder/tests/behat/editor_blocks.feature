@local @local_ltqbuilder @javascript
Feature: New block types in the visual editor
  In order to use the whole block library
  As a person who edits builder pages
  I need forms for every block type and a login form that cannot be removed

  Background:
    Given the ltq page builder is enabled
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "tone": "brand-subtle"}}]}]}]}
      """

  Scenario: Insert a FAQ block and a contact block and edit them with the generated forms
    Given I log in as "admin"
    And I open the ltq builder editor for the front page
    And I click on "Hero: Learn with the academy" "text"
    When I click on "Insert block" "button"
    And I set the field "Search blocks" to "FAQ"
    And I click on "button[data-type='faq']" "css_element"
    And I set the field "Question" to "How do I log in?"
    And I set the field "Answer" to "With your university account."
    And I click on "Insert block" "button"
    And I set the field "Search blocks" to "contact"
    And I click on "button[data-type='contact']" "css_element"
    And I set the field "E-mail" to "service@example.org"
    And I set the field "Telephone" to "+49 30 1234567"
    And I press "Save draft"
    Then I should see "Draft saved at" in the "#ltq-editor-status" "css_element"
    And the ltq builder front page draft should contain "How do I log in?"
    And the ltq builder front page draft should contain "service@example.org"

  Scenario: The login form is a mandatory block of the login page
    Given the ltq builder login page exists
    And I log in as "admin"
    And I open the ltq builder editor for the login page
    When I click on "Login form" "text" in the "#ltq-editor-tree" "css_element"
    Then the "aria-disabled" attribute of "Remove" "button" should contain "true"
    And I click on "Remove" "button"
    And I should see "Login form" in the "#ltq-editor-tree" "css_element"
