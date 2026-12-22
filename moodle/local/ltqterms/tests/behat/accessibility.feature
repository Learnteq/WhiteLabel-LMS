@local @local_ltqterms @javascript @accessibility
Feature: Accessibility of the terminology page
  In order to manage the terminology with assistive technology and the keyboard
  As an administrator
  I need a page that meets the accessibility standards, also on a narrow screen

  Scenario: The page meets the standards with and without an active set, also at 320 pixels
    Given I log in as "admin"
    When I navigate to "Language > Terminology" in site administration
    Then the "local-ltqterms" "region" should meet accessibility standards
    When I press "Activate set: Corporate"
    Then I should see "8 texts replaced"
    And the "local-ltqterms" "region" should meet accessibility standards
    And I change the viewport size to "320x800"
    And the "local-ltqterms" "region" should meet accessibility standards
    And I change the viewport size to "large"
