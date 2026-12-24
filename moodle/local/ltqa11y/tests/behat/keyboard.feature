@local @local_ltqa11y @javascript
Feature: Report a barrier with the keyboard only
  In order to report a barrier without a mouse
  As a person with an account
  I need to describe the barrier and send the report with the keyboard

  Background:
    Given the following config values are set as admin:
      | minfilltime | 0 | local_ltqa11y |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Sam       | Student  | student1@example.com |

  Scenario: Send a report with the keyboard (US-E18-010 AK2)
    Given I log in as "student1"
    And I am on the "local_ltqa11y > Report form" page
    When I set the focus on the "Description of the barrier" "field"
    And I type "The slider cannot be stopped."
    And I set the focus on the "Send report" "button"
    And I press the enter key
    Then I should see "Your report was received." in the "#local-ltqa11y-receipt" "css_element"
