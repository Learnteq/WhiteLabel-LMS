@tool @tool_ltqapidocs
Feature: Documentation of the web services of the suite
  In order to connect other systems to the platform
  As an integrator or administrator
  I need a documentation of all web service functions of the suite with an OpenAPI description to download

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | manager1 | Mara      | Manager  | manager1@example.com |
      | student1 | Sam       | Student  | student1@example.com |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: The admin finds the documentation, searches a function and downloads the OpenAPI description
    Given I log in as "admin"
    And I navigate to "Server > Web services > Web service documentation" in site administration
    And I should see "Undocumented functions: 0." in the ".tool-ltqapidocs-summary" "css_element"
    And I should see "Web service documentation" in the ".tool-ltqapidocs-nav" "css_element"
    And I should see "tool_ltqapidocs_get_openapi" in the "[aria-labelledby='tool-ltqapidocs-f-tool_ltqapidocs_get_openapi']" "css_element"
    And I should see "Parameters of tool_ltqapidocs_get_openapi" in the "[aria-labelledby='tool-ltqapidocs-f-tool_ltqapidocs_get_openapi']" "css_element"
    And I should see "tool/ltqapidocs:view" in the "[aria-labelledby='tool-ltqapidocs-f-tool_ltqapidocs_get_openapi']" "css_element"
    And I should see "0.1.0" in the "[aria-labelledby='tool-ltqapidocs-f-tool_ltqapidocs_get_openapi']" "css_element"
    When I set the field "Search functions" in the "region-main" "region" to "openapi"
    And I click on "Search" "button" in the ".tool-ltqapidocs-search" "css_element"
    Then I should see "Functions matching \"openapi\": 1." in the ".tool-ltqapidocs-result" "css_element"
    And I should see "tool_ltqapidocs_get_openapi" in the "region-main" "region"
    And I click on "Show all functions" "link" in the ".tool-ltqapidocs-result" "css_element"
    And I should not see "Functions matching" in the "region-main" "region"
    And I set the field "Search functions" in the "region-main" "region" to "no function has this text"
    And I click on "Search" "button" in the ".tool-ltqapidocs-search" "css_element"
    And I should see "No function matches." in the "region-main" "region"
    And following "Download OpenAPI 3.1 description (JSON)" "link" in the "region-main" "region" should download a file that:
      | contains text | tool_ltqapidocs_get_openapi |
      | contains text | x-ltq-personal-data         |

  Scenario: A manager reads the documentation, a person without the capability may not
    Given I log in as "manager1"
    When I am on the "tool_ltqapidocs > Documentation" page
    Then I should see "tool_ltqapidocs_get_openapi" in the "region-main" "region"
    And "Download OpenAPI 3.1 description (JSON)" "link" should exist in the "region-main" "region"
    And I log out
    And I log in as "student1"
    And opening the ltq API documentation should show "Access denied"

  Scenario: With the feature key switched off the documentation answers with a defined message
    Given the ltq API documentation feature is switched off
    And I log in as "admin"
    Then opening the ltq API documentation should show "The web service documentation is switched off."
