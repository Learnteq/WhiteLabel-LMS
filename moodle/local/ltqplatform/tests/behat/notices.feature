@local @local_ltqplatform
Feature: Notices of the platform
  In order to prepare training and communication
  As an administrator
  I need to read the notices the platform delivers and mark them as read

  Scenario: Read and mark notices
    Given the ltq platform delivers the following notices:
      | id           | title              | body                                   |
      | release-2027 | New course editor  | The course editor shows cards.         |
      | update-5.3   | Planned update     | The update takes place on Saturday.    |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | One      | teacher1@example.com |
    When I log in as "admin"
    Then I should see "Unread notices of the platform: 2."
    And I click on "Read the notices" "link" in the "[data-region='local_ltqplatform-banners']" "css_element"
    And I should see "New course editor"
    And I should see "The update takes place on Saturday."
    And I press "Mark as read: Planned update"
    And I should see "The notices were marked as read."
    And I should see "Unread notices of the platform: 1."
    And I press "Mark all notices as read"
    And I should see "The notices were marked as read."
    And I should not see the ltq platform banner
    And I should see "Read" in the "New course editor" "list_item"
    And I log out
    And I log in as "teacher1"
    And I should not see the ltq platform banner
