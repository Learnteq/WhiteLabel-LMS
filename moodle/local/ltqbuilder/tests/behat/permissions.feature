@local @local_ltqbuilder
Feature: Builder permissions
  In order to run an editorial process with approval
  As an administrator
  I need people who may edit but not publish

  Background:
    Given the ltq page builder is enabled
    And the following "users" exist:
      | username | firstname | lastname | email             |
      | mira     | Mira      | Author   | mira@example.com  |
      | jonas    | Jonas     | Weber    | jonas@example.com |
    And the following "roles" exist:
      | shortname | name          | archetype |
      | pageeditor | Page editor  |           |
    And the following "permission overrides" exist:
      | capability                    | permission | role       | contextlevel | reference |
      | local/ltqbuilder:edit         | Allow      | pageeditor | System       |           |
      | local/ltqbuilder:managepages  | Allow      | pageeditor | System       |           |
    And the following "role assigns" exist:
      | user  | role       | contextlevel | reference |
      | mira  | pageeditor | System       |           |
      | jonas | pageeditor | System       |           |
    And the ltq builder front page exists with the document:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy", "lang": "en", "headingStart": 2}, "sections": []}
      """

  Scenario: A person without the publish capability saves drafts but cannot publish
    Given I log in as "mira"
    When I am on the ltq builder front page overview
    Then I should see "Errors: 0," in the "#ltq-check-summary" "css_element"
    And "Publish" "button" should not exist
    And "Restore" "button" should not exist
    And I follow "Edit document"
    And I set the field "Page document (JSON)" to multiline:
      """
      {"schemaVersion": "1.0.0", "meta": {"title": "Academy by Mira", "lang": "en", "headingStart": 2}, "sections": []}
      """
    And I press "Save draft"
    And I should see "Draft saved as revision"
    And I follow "Revisions"
    And I should see "Mira Author" in the "ltq-builder-revisions" "table"
    And "Restore" "button" should not exist

  Scenario: The second person sees who edits the page and opens it read only
    Given I log in as "mira"
    And I am on the ltq builder front page overview
    And I follow "Edit document"
    And I log out
    When I log in as "jonas"
    And I am on the ltq builder front page overview
    Then I should see "Mira Author is editing this page since" in the "#ltq-lock-notice" "css_element"
    And I follow "Edit document"
    And I should see "Mira Author is editing this page since" in the "#ltq-lock-notice" "css_element"
    And "Save draft" "button" should not exist

  Scenario: A person with the edit capability only cannot edit the document directly
    Given the following "users" exist:
      | username | firstname | lastname | email            |
      | sam      | Sam       | Editor   | sam@example.com  |
    And the following "roles" exist:
      | shortname  | name        | archetype |
      | blockeditor | Block editor |          |
    And the following "permission overrides" exist:
      | capability            | permission | role        | contextlevel | reference |
      | local/ltqbuilder:edit | Allow      | blockeditor | System       |           |
    And the following "role assigns" exist:
      | user | role        | contextlevel | reference |
      | sam  | blockeditor | System       |           |
    And I log in as "sam"
    When I am on the ltq builder front page overview
    Then I should see "Errors: 0," in the "#ltq-check-summary" "css_element"
    And "Edit document" "link" should not exist
    And "Publish" "button" should not exist
