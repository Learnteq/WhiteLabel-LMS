@local @local_ltqbuilder @javascript @accessibility
Feature: Accessibility of the page builder administration and the published front page
  In order to use the page builder and the front page with assistive technology in any colour mode
  As an administrator and as a visitor
  I need pages that meet the accessibility standards in light and dark mode

  Background:
    Given the ltq page builder is enabled
    And the site uses the ltq theme with the site home
    And the following "courses" exist:
      | fullname           | shortname |
      | Project management | PM        |
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "text": "Courses for everybody", "tone": "brand-subtle",
              "actions": [{"label": "Browse all courses", "url": "/course/index.php", "variant": "primary"}]}},
           {"id": "8b3e2c74-5a2f-4e3a-9c83-4f9d7a2a0c33", "type": "text", "version": 1,
            "props": {"html": "<p>Our academy offers courses for <strong>everybody</strong>.</p>"}},
           {"id": "9c4f3d85-6b3a-4f4b-8d94-5a0e8b3b1d44", "type": "cardgrid", "version": 1,
            "props": {"heading": "Start here", "level": 2, "columns": 3,
              "items": [{"title": "For students", "text": "Find your courses", "url": "/my/courses.php"},
                        {"title": "For teachers", "text": "Create a course", "url": "/course/index.php"}]}},
           {"id": "ad5a4e96-7c4b-4a5c-9ea5-6b1f9c4c2e55", "type": "courselist", "version": 1,
            "props": {"source": "category", "categoryid": 1, "heading": "Popular courses", "level": 2}}]}]},
         {"id": "be6b5fa7-8d5c-4b6d-8fb6-7c2a0d5d3f66", "label": "Contact", "landmark": true,
         "layout": "narrow", "background": "brand", "spacing": "l",
         "columns": [{"span": 12, "blocks": [
           {"id": "cf7c6ab8-9e6d-4c7e-9ac7-8d3b1e6e4a77", "type": "heading", "version": 1,
            "props": {"text": "Questions?", "level": 2}},
           {"id": "d08d7bc9-af7e-4d8f-8bd8-9e4c2f7f5b88", "type": "button", "version": 2,
            "props": {"label": "Contact the academy team", "url": "/user/contactsitesupport.php", "variant": "secondary"}}]}]}]}
      """
    And the ltq builder front page is published

  Scenario Outline: Page builder administration and published front page in <mode> mode
    Given the ltq builder colour mode of "admin" is "<mode>"
    And I log in as "admin"
    When I navigate to "Appearance > Page builder" in site administration
    Then the page should meet accessibility standards
    And I am on the ltq builder front page overview
    And the page should meet accessibility standards
    And I follow "Revisions"
    And the page should meet accessibility standards
    And I am on site homepage
    And I should see "Learn with the academy"
    And the page should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
