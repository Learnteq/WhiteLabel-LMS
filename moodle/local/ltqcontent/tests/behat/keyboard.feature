@local @local_ltqcontent @javascript
Feature: Add a field profile with the keyboard only
  In order to manage field profiles without a mouse
  As an administrator
  I need to add a field profile with the keyboard

  Scenario: Add a field profile with the keyboard (US-E18-010 AK2)
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Content and metadata > Field profiles" in site administration
    When I set the focus on the "Add field profile" "button"
    And I press the enter key
    And I set the focus on the "Short name" "field"
    And I type "titlesonly"
    And I set the focus on the "Name" "field"
    And I type "Titles only"
    And I set the focus on the "Save changes" "button"
    And I press the enter key
    Then I should see "Field profile \"Titles only\" saved. The preview shows an example response."
