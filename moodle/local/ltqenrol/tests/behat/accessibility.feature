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

  # The course search of the core (course meta link) is left out: its empty selection list fails axe
  # (aria-required-children) on every core page too, register OP-7.T14.
  Scenario: The assistant meets the standards, also at 320 pixels
    Given I log in as "admin"
    When I visit the ltq enrolment assistant of "C1"
    Then the "local-ltqenrol" "region" should meet accessibility standards
    And the "#id_selfheader" "css_element" should meet accessibility standards
    And the "#id_guestheader" "css_element" should meet accessibility standards
    And the "#id_cohortheader" "css_element" should meet accessibility standards
    And the "#fgroup_id_buttonar" "css_element" should meet accessibility standards
    And I change viewport size to "320x800"
    And the "#id_selfheader" "css_element" should meet accessibility standards
    And the "#id_guestheader" "css_element" should meet accessibility standards
    And the "#id_cohortheader" "css_element" should meet accessibility standards
    And the "#fgroup_id_buttonar" "css_element" should meet accessibility standards
    And I change viewport size to "large"
    When I set the field "Persons may enrol themselves" to "1"
    Then the "#id_selfheader" "css_element" should meet accessibility standards
    And the "#id_guestheader" "css_element" should meet accessibility standards
    And the "#id_cohortheader" "css_element" should meet accessibility standards
    And the "#fgroup_id_buttonar" "css_element" should meet accessibility standards
