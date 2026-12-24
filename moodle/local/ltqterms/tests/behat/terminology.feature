@local @local_ltqterms
Feature: Terminology of the site
  In order to make the site speak the language of my organisation
  As an administrator
  I need to activate and remove a terminology set in one place

  Scenario: An administrator activates a terminology set and removes it again
    Given the following config values are set as admin:
      | enablemycourses | 1 |
    And I log in as "admin"
    And I should see "My courses"
    When I navigate to "Language > Terminology" in site administration
    And I press "Activate set: Corporate"
    Then I should see "8 texts replaced, 0 left alone."
    And I should see "My trainings"
    And I should not see "My courses"
    And I should see "Corporate (active)" in the "local-ltqterms" "region"
    And I should see "Training category" in the "local-ltqterms" "region"
    And I should see "No new texts since the set was activated"
    When I press "Remove terminology"
    Then I should see "8 texts restored, 0 changed texts kept."
    And I should see "My courses"
    And I should not see "My trainings"

  Scenario: With the feature switched off the page is missing from the administration
    Given the ltq terminology feature is switched off
    And I log in as "admin"
    When I visit "/admin/category.php?category=language"
    Then I should see "Language settings"
    And I should not see "Terminology"
