@local @local_ltqsso @javascript
Feature: Choose an identity provider with the keyboard only
  In order to set up single sign-on without a mouse
  As an admin
  I need to choose the provider and continue with the keyboard

  Scenario: Choose a provider with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I am on the "local_ltqsso > Assistant" page
    When I set the focus on the "Keycloak (OpenID Connect)" "radio"
    And I press the space key
    And I set the focus on the "Continue" "button"
    And I press the enter key
    Then I should see "Connect the OpenID Connect provider" in the "region-main" "region"
    And the field "Name of the login button" matches value "Keycloak"
