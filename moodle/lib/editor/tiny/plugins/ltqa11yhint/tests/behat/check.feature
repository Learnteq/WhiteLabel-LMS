@editor @editor_tiny @tiny @tiny_ltqa11yhint @javascript
Feature: Accessibility check while writing
  In order to write accessible course content
  As a course author
  I need the editor to list barriers with location and fix hint and to remind me after saving without blocking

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

  Scenario: The check lists a skipped heading level and a low contrast with location and fix hint (US-E05-006 AK2)
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4><p><span style='color:#999999'>Light grey text</span></p>"
    When I click on the "Tools > Check accessibility" menu item for the "Page content" TinyMCE editor
    Then I should see "Possible issues found: 2" in the ".modal-dialog" "css_element"
    And I should see "Skipped heading level" in the ".modal-dialog" "css_element"
    And I should see "A heading of level 4 follows a heading of level 2." in the ".modal-dialog" "css_element"
    And I should see "Skipped level" in the ".modal-dialog .tiny-ltqa11yhint-item q" "css_element"
    And I should see "Use the next level below the previous heading" in the ".modal-dialog" "css_element"
    And I should see "Text contrast too low" in the ".modal-dialog" "css_element"
    And I should see "Contrast 2.84:1, at least 4.5:1 is required." in the ".modal-dialog" "css_element"
    And I should see "Choose a darker text colour" in the ".modal-dialog" "css_element"
    And I click on "Go to location" "button" in the ".modal-dialog" "css_element"
    And ".modal-dialog" "css_element" should not exist
    And I switch to the "Page content" TinyMCE editor iframe
    And "h4[data-ltqa11yhint-mark]" "css_element" should exist
    And I switch to the main frame

  Scenario: The keyboard shortcut opens the check, the live region announces the result and the location gets the focus
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4>"
    When I press the ltq a11yhint shortcut in the TinyMCE editor "id_page"
    Then I should see "Possible issues found: 1" in the ".modal-dialog [data-region='summary']" "css_element"
    And I click on "Go to location" "button" in the ".modal-dialog" "css_element"
    And ".modal-dialog" "css_element" should not exist
    And the focus should be in the ltq a11yhint TinyMCE editor "id_page"
    And I switch to the "Page content" TinyMCE editor iframe
    And "h4[data-ltqa11yhint-mark]" "css_element" should exist
    And I switch to the main frame

  Scenario: Images without alternative text, media without captions, links without text and tables without headers are listed (US-E03-008 AK3)
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<p><img src='https://example.org/rabatt-50%.png'></p><video controls='true'><source src='https://example.org/clip.mp4'></video><p><a href='https://example.org/'><img src='https://example.org/icon.png' alt='' role='presentation'></a></p><p><a href='https://example.org/next'><span aria-hidden='true'>&gt;&gt;</span></a></p><table><tbody><tr><td>a</td></tr></tbody></table>"
    When I click on the "Tools > Check accessibility" menu item for the "Page content" TinyMCE editor
    Then I should see "Possible issues found: 5" in the ".modal-dialog" "css_element"
    And I should see "The image has no alternative text." in the ".modal-dialog" "css_element"
    And I should see "rabatt-50%.png" in the ".modal-dialog .tiny-ltqa11yhint-item q" "css_element"
    And I should see "The video has no caption or subtitle track." in the ".modal-dialog" "css_element"
    And I should see "The link has no text that a screen reader can announce." in the ".modal-dialog" "css_element"
    And I should see ">>" in the ".modal-dialog" "css_element"
    And I should see "The table has no header cells." in the ".modal-dialog" "css_element"

  Scenario: Large text needs a contrast of 3:1, a video with captions passes
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<p><span style='color:#949494;font-size:24px'>Large grey</span></p><p><span style='color:#a0a0a0;font-size:24px'>Large light grey</span></p><video controls='true'><source src='https://example.org/clip.mp4'><track kind='captions' src='https://example.org/clip.vtt' srclang='en' label='English'></video>"
    When I click on the "Tools > Check accessibility" menu item for the "Page content" TinyMCE editor
    Then I should see "Possible issues found: 1" in the ".modal-dialog" "css_element"
    And I should see "at least 3:1 is required." in the ".modal-dialog" "css_element"
    And I should see "Large light grey" in the ".modal-dialog .tiny-ltqa11yhint-item q" "css_element"
    And I should not see "Media without captions" in the ".modal-dialog" "css_element"

  Scenario: Saving is not blocked and the hint stays visible (US-E05-006 AK3)
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4><p><img src='https://example.org/photo.png'></p>"
    And I should see "Accessibility: possible issues in this text: 2" in the "[data-editorid='id_page']" "css_element"
    When I click on "Save and display" "button" in the "region-main" "region"
    Then I should see "Skipped level" in the "region-main" "region"
    And I should see "Number of possible accessibility issues in the submitted text: 2" in the ".alert-warning" "css_element"
    # The notification of the core is shown once; afterwards the status line of the editor keeps the hint.
    And I reload the page
    And I should not see "Number of possible accessibility issues" in the "page" "region"
    And I am on the "Page 1" "page activity editing" page
    And I should see "Accessibility: possible issues in this text: 2" in the "[data-editorid='id_page']" "css_element"
    And I click on "Show issues" "button" in the "[data-editorid='id_page']" "css_element"
    And I should see "Possible issues found: 2" in the ".modal-dialog" "css_element"

  Scenario: "Do not show again" switches the automatic hints off and the dialog switches them on again
    Given I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4>"
    And I should see "Accessibility: possible issues in this text: 1" in the "[data-editorid='id_page']" "css_element"
    When I click on "Do not show again" "button" in the "[data-editorid='id_page']" "css_element"
    Then "[data-editorid='id_page']" "css_element" should not exist
    And I click on "Save and display" "button" in the "region-main" "region"
    And I should see "Skipped level" in the "region-main" "region"
    And I should not see "Number of possible accessibility issues" in the "page" "region"
    And I am on the "Page 1" "page activity editing" page
    And "[data-editorid='id_page']" "css_element" should not exist
    And I click on the "Tools > Check accessibility" menu item for the "Page content" TinyMCE editor
    And the field "Show hints automatically while writing and after saving" matches value "0"
    And I set the field "Show hints automatically while writing and after saving" to "1"
    And I click on "Close" "button" in the ".modal-dialog" "css_element"
    And I should see "Accessibility: possible issues in this text: 1" in the "[data-editorid='id_page']" "css_element"

  Scenario: With the feature key off the editor offers no check and no hint
    Given the ltq a11yhint feature "check" is switched off
    When I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4>"
    Then "Check accessibility" button should not exist in the "Page content" TinyMCE editor
    And "[data-editorid='id_page']" "css_element" should not exist

  Scenario: With the automatic hint off the check stays and no hint is shown after saving
    Given the ltq a11yhint feature "hint" is switched off
    When I am on the "Page 1" "page activity editing" page logged in as "teacher1"
    And I set the field "Page content" to "<h2>Intro</h2><h4>Skipped level</h4>"
    Then "[data-editorid='id_page']" "css_element" should not exist
    And I click on "Save and display" "button" in the "region-main" "region"
    And I should see "Skipped level" in the "region-main" "region"
    And I should not see "Number of possible accessibility issues" in the "page" "region"
