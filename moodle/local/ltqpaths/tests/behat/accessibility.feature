@local @local_ltqpaths @javascript @accessibility
Feature: Accessibility of the learning path assistant
  In order to use the assistant with assistive technology and the keyboard
  As a teacher
  I need a page that meets the accessibility standards, also on a narrow screen

  Background:
    Given the following "courses" exist:
      | fullname | shortname | enablecompletion |
      | Course 1 | C1        | 1                |
    And the following "activities" exist:
      | activity | course | name     | idnumber | section | completion |
      | page     | C1     | Step one | p1       | 1       | 1          |
      | page     | C1     | Step two | p2       | 1       | 1          |

  Scenario: The assistant meets the standards, also at 320 pixels
    Given I log in as "admin"
    When I visit the ltq learning path assistant of "C1"
    Then the "local-ltqpaths" "region" should meet accessibility standards
    And the "region-main" "region" should meet accessibility standards
    And I change viewport size to "320x800"
    And the "region-main" "region" should meet accessibility standards
    And I change viewport size to "large"
    When I press "Unlock one after the other"
    Then the "region-main" "region" should meet accessibility standards
