@theme @theme_ltq
Feature: Brand colour with contrast check
  In order to show the brand of my organisation without losing accessibility
  As an administrator
  I need the brand colour to be checked and corrected when it is saved

  Background:
    Given the following config values are set as admin:
      | theme | ltq |
    And I log in as "admin"
    And I navigate to "Appearance > Themes" in site administration
    And I click on "Edit theme settings 'LTQ'" "link"

  Scenario: A conformant brand colour is saved as entered
    When I set the field "Brand colour" to "#0b5cad"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I should see "Brand colour #0b5cad meets all contrast requirements"

  Scenario: An invalid colour is rejected and the previous colour stays
    Given the following config values are set as admin:
      | brandcolour | #0b5cad | theme_ltq |
    When I set the field "Brand colour" to "#12345G"
    And I press "Save changes"
    Then I should see "Invalid colour \"#12345G\""
    And I should not see "Changes saved"
    And I navigate to "Appearance > Themes" in site administration
    And I click on "Edit theme settings 'LTQ'" "link"
    And the field "Brand colour" matches value "#0b5cad"

  Scenario: A colour without enough contrast is corrected to the nearest conformant step
    When I set the field "Brand colour" to "#f06418"
    And I press "Save changes"
    Then I should see "Changes saved"
    And I should see "Conformant variant: your brand colour #f06418"
    And I should see "#bf4a00"

  Scenario: Additional SCSS with an error is never saved
    When I set the field "Additional SCSS" to ".ltq-broken { color: red;"
    And I press "Save changes"
    Then I should see "The SCSS was not saved because it contains an error"
    And the field "Additional SCSS" matches value ".ltq-broken { color: red;"
    And I am on site homepage
    And ".ltq-topbar" "css_element" should exist

  Scenario: An error is announced and tied to the field
    When I set the field "Brand colour" to "#12345G"
    And I press "Save changes"
    Then "#id_s_theme_ltq_brandcolour_error[role=alert]" "css_element" should exist
    And the "aria-describedby" attribute of "#id_s_theme_ltq_brandcolour" "css_element" should contain "id_s_theme_ltq_brandcolour_error"
    And the "aria-invalid" attribute of "#id_s_theme_ltq_brandcolour" "css_element" should contain "true"

  Scenario: Additional SCSS that overrides colour tokens is not saved
    When I set the field "Additional SCSS" to ":root { --ltq-color-text-default: #fff; --ltq-color-surface-page: #fff; }"
    And I press "Save changes"
    Then I should see "The SCSS was not saved because it sets colour tokens of the theme"
    And I should see "--ltq-color-surface-page, --ltq-color-text-default"
    And "#id_s_theme_ltq_customscss_error[role=alert]" "css_element" should exist
    And the "aria-invalid" attribute of "#id_s_theme_ltq_customscss" "css_element" should contain "true"
    And I should not see "Changes saved"

  @javascript @accessibility
  Scenario: The page with a setting error meets the accessibility standards
    Given I click on "Advanced" "link" in the ".nav-tabs" "css_element"
    When I set the field "Additional SCSS" to ".ltq-broken { color: red;"
    And I press "Save changes"
    Then I should see "The SCSS was not saved because it contains an error"
    And the page should meet accessibility standards
