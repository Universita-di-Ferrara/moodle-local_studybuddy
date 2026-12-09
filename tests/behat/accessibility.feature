@local @local_studybuddy
Feature: StudyBuddy accessibility
  In a course with StudyBuddy enabled
  As a student or teacher
  I can use StudyBuddy features with keyboard and assistive technology

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |
      | teacher1 | Teacher | One | teacher1@example.com |
    And the following "course enrolments" exist:
      | user | course | role |
      | student1 | C1 | student |
      | teacher1 | C1 | editingteacher |

  @javascript @accessibility
  Scenario: Student uses chat and practice at mobile width
    Given I log in as "student1"
    When I open the StudyBuddy chat page for course "Course 1"
    Then I should see "Chat with course sources"
    And the page should meet accessibility standards with "wcag143" extra tests
    And I change viewport size to "mobile"
    And "[data-region='studybuddy-chat']" "css_element" should exist
    When I open the StudyBuddy practice page for course "Course 1"
    And I should see "Temporary AI practice"
    And "#id_query" "css_element" should exist
    And the page should meet accessibility standards with "wcag143" extra tests

  @javascript @accessibility
  Scenario: Teacher opens and closes question preview with keyboard
    Given the following "local_studybuddy > drafts" exist:
      | course | user | title | activitytype | resultjson |
      | C1 | teacher1 | Accessibility draft | quiz | {"questions":[{"type":"multichoice","questiontext":"Which option is correct?","answers":[{"text":"Correct answer","fraction":100},{"text":"Another answer","fraction":0}],"feedback":"Review the course material."}]} |
    And the following "permission overrides" exist:
      | capability | permission | role | contextlevel | reference |
      | local/studybuddy:review | Allow | editingteacher | Course | C1 |
    And I log in as "teacher1"
    When I open the StudyBuddy teacher page for course "Course 1"
    And I follow "Review"
    And I follow "Edit question"
    And I click on "button[aria-label='Preview mode']" "css_element"
    Then "#local-studybuddy-question-preview-0" "css_element" should be visible
    And the focused element is "#local-studybuddy-question-preview-0" "css_element"
    And the "role" attribute of "#local-studybuddy-question-preview-0" "css_element" should be set
    And the "aria-labelledby" attribute of "#local-studybuddy-question-preview-0" "css_element" should be set
    And the "aria-modal" attribute of "#local-studybuddy-question-preview-0" "css_element" should be set
    And the page should meet accessibility standards with "wcag143" extra tests
    And I press the escape key
    And "#local-studybuddy-question-preview-0" "css_element" should not be visible
    And the focused element is "button[aria-controls='local-studybuddy-question-preview-0']" "css_element"
