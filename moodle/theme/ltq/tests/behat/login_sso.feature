@theme @theme_ltq @javascript @accessibility
Feature: Single sign-on on the login page
  In order to sign in with the account of my organisation
  As a learner
  I need the button of the identity provider above the local login

  Scenario: The button of the provider is above the local login (US-E01-002 AK1)
    Given the following config values are set as admin:
      | theme | ltq |
    And the ltq theme identity provider "Staff account" is configured
    When I visit "/login/index.php"
    Then "Staff account" "link" should appear before "Username" "field"
    And the "region-main" "region" should meet accessibility standards with "wcag131, wcag143, wcag412" extra tests
