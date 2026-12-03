@local @local_studybuddy
Feature: StudyBuddy course navigation
  In a course with StudyBuddy enabled
  As a student
  I can open the course chat from Moodle navigation

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |
    And the following "course enrolments" exist:
      | user | course | role |
      | student1 | C1 | student |

  Scenario: Student opens StudyBuddy chat from the course
    Given I log in as "student1"
    And I am on "Course 1" course homepage
    When I follow "Study Buddy"
    Then I should see "Chat with course sources"
