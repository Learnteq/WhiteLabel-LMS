@local @local_ltqbuilder
Feature: Build, check and publish the front page
  In order to present the academy without code
  As an administrator
  I need to create the front page from blocks, fix accessibility errors and publish it

  Background:
    Given the ltq page builder is enabled

  Scenario: The administrator creates the front page from the template
    Given I log in as "admin"
    When I navigate to "Appearance > Page builder" in site administration
    Then I should see "There are no builder pages yet."
    And I press "Create front page from template (empty front page)"
    And I should see "The front page was created as draft."
    And I should see "Draft" in the "#ltq-page-status" "css_element"
    And I should see "Errors: 0, warnings: 0." in the "#ltq-check-summary" "css_element"
    And I navigate to "Appearance > Page builder" in site administration
    And I should see "Front page" in the "ltq-builder-pages" "table"
    And "Create front page from template (empty front page)" "button" should not exist

  Scenario: A missing alternative text blocks publication until it is corrected
    Given the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "tone": "brand-subtle"}},
           {"id": "7a2d1b63-4f1e-4d2f-8b72-3e8c6f1f9b22", "type": "image", "version": 1,
            "props": {"file": "campus.webp", "decorative": false}}]}]}]}
      """
    And I log in as "admin"
    When I am on the ltq builder front page overview
    Then I should see "Errors: 1, warnings: 1." in the "#ltq-check-summary" "css_element"
    And I should see "The image has no alternative text and is not marked as decorative." in the "#ltq-check-errors" "css_element"
    And I should see "Section 1, block 2 (Image)" in the "#ltq-check-errors" "css_element"
    And I should see "Publishing is blocked while errors are open (errors: 1)." in the "#ltq-publish-blocked" "css_element"
    And I press "Publish"
    And I should see "Publishing is blocked while errors are open (errors: 1). First error: R01"
    And I should see "Draft" in the "#ltq-page-status" "css_element"
    And I follow "Edit document"
    And I set the field "Page document (JSON)" to multiline:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "tone": "brand-subtle"}},
           {"id": "7a2d1b63-4f1e-4d2f-8b72-3e8c6f1f9b22", "type": "image", "version": 1,
            "props": {"file": "campus.webp", "alt": "Students in the library", "decorative": false}}]}]}]}
      """
    And I press "Save draft"
    And I should see "Draft saved as revision"
    And I should see "Errors: 0," in the "#ltq-check-summary" "css_element"
    And I press "Publish"
    And I should see "The page was published."
    And I should see "Published" in the "#ltq-page-status" "css_element"

  Scenario: The document editor rejects a document that does not follow the schema
    Given the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2}, "sections": []}
      """
    And I log in as "admin"
    And I am on the ltq builder front page overview
    When I follow "Edit document"
    And I set the field "Page document (JSON)" to multiline:
      """
      {"schemaVersion": "1.0.0", "meta": {"lang": "en"}, "sections": [], "colour": "#ff0000"}
      """
    And I press "Save draft"
    Then I should see "The document was not saved. Errors: 2." in the "#ltq-document-errors" "css_element"
    And I should see "/meta/title" in the "#ltq-document-errors" "css_element"
    And I should see "/colour" in the "#ltq-document-errors" "css_element"
    And "#ltq-document-errors[role='alert']" "css_element" should exist

  Scenario: The published front page shows the content with the ltq theme
    Given the site uses the ltq theme with the site home
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2},
       "sections": [{"id": "0b6f4a8e-6a43-4d5b-8f6c-2a0c4f1d9e21", "label": "Welcome", "landmark": true,
         "layout": "contained", "background": "surface", "spacing": "m",
         "columns": [{"span": 12, "blocks": [
           {"id": "6f1c0a52-3f0e-4c1e-9a61-2d7b5f0e8a11", "type": "hero", "version": 1,
            "props": {"heading": "Learn with the academy", "text": "Courses for everybody", "tone": "brand-subtle"}},
           {"id": "7a2d1b63-4f1e-4d2f-8b72-3e8c6f1f9b22", "type": "button", "version": 2,
            "props": {"label": "Browse all courses", "url": "/course/index.php", "variant": "primary"}}]}]}]}
      """
    And I log in as "admin"
    And I am on site homepage
    And I should not see "Learn with the academy"
    When the ltq builder front page is published
    And I am on site homepage
    Then I should see "Learn with the academy" in the "section[aria-label='Welcome']" "css_element"
    And "Browse all courses" "link" should exist in the ".ltq-slot-frontpage" "css_element"
    And "h2.ltq-hero-heading" "css_element" should exist

  Scenario: An older revision is restored as a new revision
    Given the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "First title", "lang": "en", "headingStart": 2}, "sections": []}
      """
    And the ltq builder front page is published
    And I log in as "admin"
    And I am on the ltq builder front page overview
    And I follow "Edit document"
    And I set the field "Page document (JSON)" to multiline:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Second title", "lang": "en", "headingStart": 2}, "sections": []}
      """
    And I press "Save draft"
    And I should see "Second title"
    When I follow "Revisions"
    Then I should see "Published" in the "ltq-builder-revisions" "table"
    And I should see "Draft" in the "ltq-builder-revisions" "table"
    And I click on "Restore" "button" in the "Published" "table_row"
    And I should see "was restored as new revision"
    And I should see "First title"
    And I follow "Revisions"
    And I should see "Restored from revision" in the "ltq-builder-revisions" "table"

  Scenario: A title with markup is shown as text on every administration page
    Given the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy \"><i id=\"ltq-xss\">x</i><script>document.title = 1;</script>", "lang": "en", "headingStart": 2}, "sections": []}
      """
    And I log in as "admin"
    When I am on the ltq builder front page overview
    Then I should see "Page builder: Academy \"><i id=\"ltq-xss\">x</i>"
    And "#ltq-xss" "css_element" should not exist
    And "#ltq-check-summary" "css_element" should exist
    And I follow "Revisions"
    And I should see "<i id=\"ltq-xss\">x</i>"
    And "#ltq-xss" "css_element" should not exist
    And "ltq-builder-revisions" "table" should exist
    And I am on the ltq builder front page overview
    And I follow "Edit document"
    And I should see "<i id=\"ltq-xss\">x</i>"
    And "#ltq-xss" "css_element" should not exist
    And "Save draft" "button" should exist
