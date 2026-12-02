@local @local_ltqa11y
Feature: Reporting barriers
  In order to get barriers removed
  As a person with or without an account
  I need to report a barrier from the page where it occurs and get a reference number and an answer

  Background:
    Given the following config values are set as admin:
      | minfilltime | 0 | local_ltqa11y |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: A person without account reports a barrier from the footer and the manager answers
    Given I am on site homepage
    And I click on "Report a barrier" "link" in the ".local-ltqa11y-footer" "css_element"
    And the field "Address of the concerned page" does not match value ""
    And I set the following fields to these values:
      | Description of the barrier | The slider cannot be stopped. |
      | E-mail address             | guest@example.com             |
    When I click on "Send report" "button" in the "region-main" "region"
    Then I should see "Agree to the storage of your contact details" in the "region-main" "region"
    And I set the field "Consent" to "1"
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Your report was received." in the "#local-ltqa11y-receipt" "css_element"
    And the ltq a11y confirmation should show a reference number
    And I should see "We send a confirmation to your e-mail address" in the "#local-ltqa11y-receipt" "css_element"
    And I log in as "manager1"
    And I am on the "local_ltqa11y > Reports" page
    And I should see "New" in the ".local-ltqa11y-reports" "css_element"
    And I click on "A11Y-" "link" in the ".local-ltqa11y-reports" "css_element"
    And I should see "The slider cannot be stopped." in the ".local-ltqa11y-details" "css_element"
    And I should see "guest@example.com" in the ".local-ltqa11y-details" "css_element"
    And I should not see "Not given" in the ".local-ltqa11y-details" "css_element"
    And I set the following fields to these values:
      | Status                         | Resolved                              |
      | Answer to the reporting person | The slider now has a pause button.    |
    And I click on "Save changes" "button" in the "region-main" "region"
    And I should see "was saved" in the "region-main" "region"
    And I should see "There are no reports with this status." in the "region-main" "region"
    And the ltq a11y report with the description "The slider cannot be stopped." has the status "resolved"

  Scenario: A logged-in person reports anonymously and the address of another site is not taken over
    Given I log in as "student1"
    And I am on the "https://evil.example/phish" "local_ltqa11y > Report form for page" page
    And the field "Address of the concerned page" matches value ""
    And I set the field "Address of the concerned page" to "https://evil.example/phish"
    And I set the field "Description of the barrier" to "Images without text alternative."
    And I set the field "Anonymous report" to "1"
    When I click on "Send report" "button" in the "region-main" "region"
    Then I should see "Enter the address of a page of this site" in the "region-main" "region"
    And I set the field "Address of the concerned page" to ""
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "You reported anonymously." in the "#local-ltqa11y-receipt" "css_element"
    And "Back to the page" "link" should not exist in the "#local-ltqa11y-receipt" "css_element"

  Scenario: The honeypot and the rate limit refuse automated reports
    Given the following config values are set as admin:
      | ratelimitip | 1 | local_ltqa11y |
    And I am on the "local_ltqa11y > Report form" page
    And I set the field "Description of the barrier" to "First report."
    And I set the field "Leave this field empty" to "https://spam.example"
    When I click on "Send report" "button" in the "region-main" "region"
    Then I should see "The report could not be sent." in the "region-main" "region"
    And I set the field "Leave this field empty" to ""
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Your report was received." in the "#local-ltqa11y-receipt" "css_element"
    And I am on the "local_ltqa11y > Report form" page
    And I set the field "Description of the barrier" to "Second report."
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Too many reports were sent from your network in a short time." in the "region-main" "region"

  Scenario: Reaching the site limit asks the arithmetic task instead of refusing reports
    Given the following config values are set as admin:
      | ratelimitsite | 1 | local_ltqa11y |
    And the ltq a11y report "A11Y-TEST-0002" with the description "Spam text." exists
    When I am on the "local_ltqa11y > Report form" page
    Then I should see "What is" in the "region-main" "region"
    And I set the field "Description of the barrier" to "Contrast too low."
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "The result is not correct." in the "region-main" "region"
    And I log in as "student1"
    And I am on the "local_ltqa11y > Report form" page
    And I should not see "What is" in the "region-main" "region"
    And I set the field "Description of the barrier" to "Contrast too low."
    And I click on "Send report" "button" in the "region-main" "region"
    And I should see "Your report was received." in the "#local-ltqa11y-receipt" "css_element"

  Scenario: Only persons with the capability handle reports, and the feature switch closes the form
    Given the ltq a11y report "A11Y-TEST-0001" with the description "Focus is invisible." exists
    And I log in as "student1"
    And opening the ltq a11y page "/local/ltqa11y/reports.php" should show "Access denied"
    And I log out
    And I log in as "manager1"
    And I am on the "A11Y-TEST-0001" "local_ltqa11y > Report" page
    And I should see "Report A11Y-TEST-0001" in the "region-main" "region"
    And I should see "Focus is invisible." in the ".local-ltqa11y-details" "css_element"
    When the ltq a11y feature is switched off
    Then opening the ltq a11y page "/local/ltqa11y/report.php" should show "This function is not available on this site."
    And I am on the "local_ltqa11y > Reports" page
    And I should see "The feature is switched off" in the "region-main" "region"
