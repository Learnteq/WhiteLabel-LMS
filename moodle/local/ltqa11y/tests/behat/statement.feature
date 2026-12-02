@local @local_ltqa11y
Feature: Accessibility statement
  In order to meet the legal duty to publish an accessibility statement
  As an admin
  I need to write, publish and version the statement, and everybody needs to reach it from the footer

  Scenario: An incomplete statement is not published and the errors are shown at the fields
    Given I log in as "admin"
    And I am on the "local_ltqa11y > Editor" page
    And I set the field "Responsible body" to ""
    When I click on "Save and publish" "button" in the "region-main" "region"
    Then I should see "This information is required for the publication." in the "region-main" "region"
    And I should see "Enter an e-mail address for feedback." in the "region-main" "region"
    And I should see "Describe at least one limitation" in the "region-main" "region"
    And I should see "No version has been published in this language yet." in the "#local-ltqa11y-state" "css_element"

  Scenario: The admin publishes the statement with a suggestion and everybody reads it from the footer
    Given I log in as "admin"
    And I am on the "local_ltqa11y > Editor" page
    And I click on "Insert suggestion" "button" in the "region-main" "region"
    And I should see "known limitations were added as a suggestion" in the "region-main" "region"
    And the field "limitationtitle[0]" matches value "Course index for persons who edit a course"
    And I set the following fields to these values:
      | Responsible body             | Behat Academy                       |
      | E-mail address for feedback  | accessibility@example.com           |
    And I click on "Save draft" "button" in the "region-main" "region"
    And I should see "The draft was saved." in the "region-main" "region"
    And I should see "Draft: version 1." in the "#local-ltqa11y-state" "css_element"
    And I should not see "Accessibility statement" in the ".local-ltqa11y-footer" "css_element"
    When I click on "Save and publish" "button" in the "region-main" "region"
    Then I should see "Version 1 of the statement was published." in the "region-main" "region"
    And I should see "Published: version 1" in the "#local-ltqa11y-state" "css_element"
    And I log out
    And I am on site homepage
    And I click on "Accessibility statement" "link" in the ".local-ltqa11y-footer" "css_element"
    And I should see "Behat Academy is committed to making its website accessible" in the ".local-ltqa11y-statement" "css_element"
    And I should see "Content that is not accessible" in the ".local-ltqa11y-statement" "css_element"
    And I should see "Course index for persons who edit a course" in the ".local-ltqa11y-statement" "css_element"
    And I should see "accessibility@example.com" in the ".local-ltqa11y-statement" "css_element"
    And I should see "Conciliation body under section 16" in the ".local-ltqa11y-statement" "css_element"
    And I should see "Version 1 of" in the ".local-ltqa11y-statement" "css_element"
    And "Report a barrier" "link" should exist in the ".local-ltqa11y-statement" "css_element"

  Scenario: A change creates a new version and the earlier version stays in the history
    Given the ltq a11y statement is published
    And I log in as "admin"
    And I am on the "local_ltqa11y > Editor" page
    And I set the field "Responsible body" to "Renamed Academy"
    When I click on "Save and publish" "button" in the "region-main" "region"
    Then I should see "Version 2 of the statement was published." in the "region-main" "region"
    And I should see "View version 1" in the ".local-ltqa11y-tablewrap" "css_element"
    And I click on "View version 1" "link" in the ".local-ltqa11y-tablewrap" "css_element"
    And I should see "Preview of version 1." in the ".local-ltqa11y-statement" "css_element"
    And I should see "Behat Academy is committed" in the ".local-ltqa11y-statement" "css_element"
    And I am on the "local_ltqa11y > Statement" page
    And I should see "Renamed Academy is committed" in the ".local-ltqa11y-statement" "css_element"
    And I should see "Version 2 of" in the ".local-ltqa11y-statement" "css_element"

  Scenario: Without a published statement or with the feature off the footer shows no link to the statement
    Given I am on site homepage
    And "Accessibility statement" "link" should not exist in the ".local-ltqa11y-footer" "css_element"
    And "Report a barrier" "link" should exist in the ".local-ltqa11y-footer" "css_element"
    And the ltq a11y statement is published
    And I reload the page
    And "Accessibility statement" "link" should exist in the ".local-ltqa11y-footer" "css_element"
    When the ltq a11y feature is switched off
    And I reload the page
    Then ".local-ltqa11y-footer" "css_element" should not exist
    And opening the ltq a11y page "/local/ltqa11y/statement.php" should show "This function is not available on this site."
