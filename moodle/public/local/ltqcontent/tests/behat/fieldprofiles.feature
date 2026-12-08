@local @local_ltqcontent
Feature: Field profiles of the content interface
  In order to give connected systems only the data they need
  As an administrator
  I need to define which fields the content interface returns and see an example response

  Scenario: The standard profiles are listed and the default cannot be deleted
    Given I log in as "admin"
    When I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    Then I should see "Content only"
    And I should see "Structure only"
    And "Delete field profile Content only" "link" should not exist
    And "Delete field profile Structure only" "link" should exist
    And "Edit field profile Content only" "link" should exist

  Scenario: A new profile shows a preview with exactly the chosen fields
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    When I press "Add field profile"
    And I set the following fields to these values:
      | Short name            | titlesonly  |
      | Name                  | Titles only |
      | field_type            | 0           |
      | field_visible         | 0           |
      | field_provenance      | 1           |
      | Calling components    | local_example |
    And I press "Save changes"
    Then I should see "Field profile \"Titles only\" saved. The preview shows an example response."
    And I should see "Preview of a response"
    And I should see "\"provenance\"" in the "[data-region=preview]" "css_element"
    And I should see "\"title\"" in the "[data-region=preview]" "css_element"
    And I should not see "\"type\"" in the "[data-region=preview]" "css_element"
    And I should not see "\"objective\"" in the "[data-region=preview]" "css_element"
    And I should not see "\"visible\"" in the "[data-region=preview]" "css_element"

  Scenario: Wrong input is refused and a profile can be deleted
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    And I press "Add field profile"
    When I set the following fields to these values:
      | Short name         | Bad Name      |
      | Name               | Bad           |
      | Calling components | not a plugin  |
    And I press "Save changes"
    Then I should see "Use 2 to 100 lower case letters, digits and underscores, starting with a letter."
    And I should see "is not a valid component name"
    And I set the following fields to these values:
      | Short name         | goodname |
      | Calling components |          |
    And I press "Save changes"
    And I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    And I click on "Delete field profile Bad" "link"
    And I press "Continue"
    And I should see "Field profile \"Bad\" deleted."
    And I should not see "goodname"
