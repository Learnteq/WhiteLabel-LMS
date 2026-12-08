@editor @editor_tiny @tiny @tiny_ltqa11yhint @javascript @accessibility
Feature: Accessibility of the check in the editor
  In order to use the check with assistive technology and the keyboard
  As a course author
  I need a result dialog and a status line that meet the accessibility standards

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Tara      | Teacher  | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course | intro      | introformat | content            | contentformat |
      | page     | Page 1 | C1     | Page intro | 1           | <p>Plain text.</p> | 1             |

  Scenario: Dialog and status line meet the standards in Boost, also at 320 pixels
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4><p><img src='https://example.org/photo.png'></p>"
    And I should see "Accessibility: possible issues in this text: 2" in the "[data-editorid='id_page']" "css_element"
    Then the "[data-editorid='id_page']" "css_element" should meet accessibility standards
    And I click on the "Tools > Check accessibility" menu item for the "Page content" TinyMCE editor
    And I should see "Possible issues found: 2" in the ".modal-dialog" "css_element"
    And the ".modal-dialog" "css_element" should meet accessibility standards
    And I click on "Close" "button" in the ".modal-dialog" "css_element"
    And I change the viewport size to "320x800"
    And I am on the "Page 1" "page activity editing" page
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4><p><img src='https://example.org/photo.png'></p>"
    And I should see "Accessibility: possible issues in this text: 2" in the "[data-editorid='id_page']" "css_element"
    And I click on "Show issues" "button" in the "[data-editorid='id_page']" "css_element"
    And I should see "Possible issues found: 2" in the ".modal-dialog" "css_element"
    And the ".modal-dialog" "css_element" should meet accessibility standards

  Scenario: The settings page meets the standards
    Given I log in as "admin"
    When I visit "/admin/settings.php?section=tiny_ltqa11yhint_settings"
    Then the "region-main" "region" should meet accessibility standards

  Scenario Outline: Dialog and status line meet the standards with theme_ltq in <mode> mode
    Given the ltq a11yhint site uses the ltq theme in "<mode>" mode for "teacher1"
    And I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4><p><img src='https://example.org/photo.png'></p>"
    And I should see "Accessibility: possible issues in this text: 2" in the "[data-editorid='id_page']" "css_element"
    Then the "[data-editorid='id_page']" "css_element" should meet accessibility standards
    And I click on "Show issues" "button" in the "[data-editorid='id_page']" "css_element"
    And I should see "Possible issues found: 2" in the ".modal-dialog" "css_element"
    And the ".modal-dialog" "css_element" should meet accessibility standards

    Examples:
      | mode  |
      | light |
      | dark  |
