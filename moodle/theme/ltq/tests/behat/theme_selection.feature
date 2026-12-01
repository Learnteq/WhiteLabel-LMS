@theme @theme_ltq
Feature: Select the LTQ theme
  In order to give the site the look of the design system
  As an administrator
  I need to select the LTQ theme without errors

  Scenario: The administrator selects the LTQ theme
    Given the following config values are set as admin:
      | theme | boost |
    And I log in as "admin"
    And I navigate to "Appearance > Themes" in site administration
    When I click on "#theme-select-form-ltq button[type=submit]" "css_element"
    Then "#current-theme-ltq" "css_element" should exist
    And I am on site homepage
    And ".ltq-topbar" "css_element" should exist
    And "#page-footer.ltq-footer" "css_element" should exist

  Scenario: The settings of the theme are found by the admin search
    Given I log in as "admin"
    And I visit "/admin/search.php"
    When I set the field "Search" to "Brand colour"
    And I press "Search"
    Then I should see "theme_ltq | brandcolour"
    And I visit "/admin/search.php"
    And I set the field "Search" to "Colour mode toggle in the header"
    And I press "Search"
    And I should see "theme_ltq | headertoggle"
    And I visit "/admin/search.php"
    And I set the field "Search" to "Additional SCSS"
    And I press "Search"
    And I should see "theme_ltq | customscss"
