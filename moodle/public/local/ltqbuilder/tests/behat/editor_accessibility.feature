@local @local_ltqbuilder @javascript @accessibility
Feature: Accessibility of the visual editor of the page builder
  In order to edit builder pages with assistive technology in any colour mode
  As a person who edits builder pages
  I need an editor that meets the accessibility standards in light and dark mode

  Background:
    Given the ltq page builder is enabled
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "tone": "brand-subtle"}},
           {"id": "9c4f3d85-6b3a-4f4b-8d94-5a0e8b3b1d44", "type": "heading", "version": 1,
            "props": {"text": "Skipped level", "level": 4}}]}]}]}
      """

  Scenario: Visual editor in light mode with the default theme
    Given I log in as "admin"
    When I open the ltq builder editor for the front page
    Then the page should meet accessibility standards
    And I click on "Skipped level" "text" in the "#ltq-editor-tree" "css_element"
    And I should see "skips a level" in the "#ltq-editor-form" "css_element"
    And the ltq builder editor is at rest
    And the page should meet accessibility standards
    And I click on "Insert block" "button"
    And the page should meet accessibility standards

  Scenario Outline: Visual editor in <mode> mode with theme_ltq
    Given the site uses the ltq theme with the site home
    And the ltq builder colour mode of "admin" is "<mode>"
    And I log in as "admin"
    When I open the ltq builder editor for the front page
    Then the page should meet accessibility standards
    And I click on "Skipped level" "text" in the "#ltq-editor-tree" "css_element"
    And I should see "skips a level" in the "#ltq-editor-form" "css_element"
    And the ltq builder editor is at rest
    And the page should meet accessibility standards
    And I click on "Check" "button" in the "[role='tablist']" "css_element"
    And the ltq builder editor is at rest
    And the page should meet accessibility standards
    And I click on "Insert block" "button"
    And the page should meet accessibility standards
    And I click on "Close" "button" in the ".modal-dialog" "css_element"
    And I click on "Revisions" "button"
    And the page should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
