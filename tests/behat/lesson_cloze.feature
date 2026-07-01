@mod @mod_lesson @lessonpagetype_cloze
Feature: Cloze fill-in-the-blank lesson pages
  In order to test recall inline
  As a teacher
  I need to author cloze pages and have them graded

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email             |
      | teacher1 | Teacher   | One      | teacher1@test.com |
      | student1 | Student   | One      | student1@test.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity | name       | course | idnumber |
      | lesson   | Test cloze | C1     | lesson1  |

  @javascript
  Scenario: Teacher creates a cloze page and a student answers it correctly
    When I am on the "Test cloze" "lesson activity" page logged in as teacher1
    And I follow "Add a question page"
    And I set the field "Select a question type" to "Cloze (fill in the blank)"
    And I press "Add a question page"
    And I set the following fields to these values:
      | Page title    | Fill it                                   |
      | Page contents | The {1:SHORTANSWER:=cat} sat on the mat.  |
    And I press "Save page"
    Then I should see "Fill it"

    When I am on the "Test cloze" "lesson activity" page logged in as student1
    And I set the field "cloze[1]" to "cat"
    And I press "Submit"
    Then I should see "Congratulations - end of lesson reached"
    And I should see "Your score is 1 (out of 1)"
