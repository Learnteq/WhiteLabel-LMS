@local @local_ltqenrol @javascript @accessibility
Feature: Accessibility of the enrolment assistant
  In order to use the assistant with assistive technology and the keyboard
  As a manager
  I need a page that meets the accessibility standards, also on a narrow screen

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "cohorts" exist:
      | name     | idnumber |
      | Cohort 1 | CH1      |
    And the following config values are set as admin:
      | enrol_plugins_enabled | manual,guest,self,cohort,meta |

  Scenario: The assistant meets the standards, also at 320 pixels
    Given I log in as "admin"
    When I visit the ltq enrolment assistant of "C1"
    Then the "local-ltqenrol" "region" should meet accessibility standards
    And the "region-main" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And the "region-main" "region" should meet accessibility standards
    And I change the viewport size to "large"
    When I set the field "Persons may enrol themselves" to "1"
    Then the "region-main" "region" should meet accessibility standards
