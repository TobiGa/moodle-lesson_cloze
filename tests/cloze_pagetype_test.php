<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace lessonpagetype_cloze;

/**
 * Tests for the cloze lesson pagetype.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \lesson_page_type_cloze
 */
final class cloze_pagetype_test extends \advanced_testcase {
    public function test_pagetype_is_registered(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/lesson/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $lessonrecord = $this->getDataGenerator()->create_module('lesson', ['course' => $course->id]);
        $lesson = new \lesson($DB->get_record('lesson', ['id' => $lessonrecord->id]));

        $manager = \lesson_page_type_manager::get($lesson);
        $strings = $manager->get_page_type_strings();

        $this->assertArrayHasKey((int) LESSON_PAGE_CLOZE, $strings);
        $this->assertSame('cloze', $manager->get_page_type_idstring(LESSON_PAGE_CLOZE));
    }

    /**
     * Create a lesson with a single cloze page and correct/wrong routing rows.
     *
     * @param string $contents Gapped contents.
     * @param bool $custom Whether to enable custom scoring.
     * @return \lesson_page
     */
    private function make_cloze_page(string $contents, bool $custom = false): \lesson_page {
        global $CFG, $DB, $PAGE;
        require_once($CFG->dirroot . '/mod/lesson/locallib.php');

        $course = $this->getDataGenerator()->create_course();
        $lessonrecord = $this->getDataGenerator()->create_module(
            'lesson',
            ['course' => $course->id, 'custom' => $custom ? 1 : 0]
        );
        $cm = get_coursemodule_from_instance('lesson', $lessonrecord->id);
        $lessondata = $DB->get_record('lesson', ['id' => $lessonrecord->id], '*', MUST_EXIST);
        $lessondata->cmid = $cm->id;

        /** @var \mod_lesson_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_lesson');
        $pagerecord = $gen->create_question_cloze($lessondata, [
            'title' => 'Gap page',
            'contents_editor' => ['text' => $contents, 'format' => FORMAT_HTML, 'itemid' => 0],
        ]);

        // The runtime grading methods rely on $PAGE->cm for context resolution.
        $PAGE->set_cm($cm, $course);

        $lesson = new \lesson($lessondata);
        return $lesson->load_page($pagerecord->id);
    }

    public function test_check_answer_all_correct_routes_to_correct_row(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->make_cloze_page('The {1:SHORTANSWER:=cat} sat on {1:NUMERICAL:=4:0}.');

        $answers = array_values($page->get_answers());
        $_POST = [];
        $_POST['sesskey'] = sesskey();
        $_POST['_qf__lesson_display_answer_form_cloze'] = 1;
        $_POST['id'] = 0;
        $_POST['pageid'] = $page->id;
        $_POST['cloze'] = [1 => 'cat', 2 => '4'];

        $result = $page->check_answer();

        $this->assertTrue($result->correctanswer);
        $this->assertEquals($answers[0]->id, $result->answerid);
    }

    public function test_check_answer_one_wrong_routes_to_wrong_row(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $page = $this->make_cloze_page('The {1:SHORTANSWER:=cat} sat on {1:NUMERICAL:=4:0}.');

        $answers = array_values($page->get_answers());
        $_POST = [];
        $_POST['sesskey'] = sesskey();
        $_POST['_qf__lesson_display_answer_form_cloze'] = 1;
        $_POST['id'] = 0;
        $_POST['pageid'] = $page->id;
        $_POST['cloze'] = [1 => 'dog', 2 => '4'];

        $result = $page->check_answer();

        $this->assertFalse($result->correctanswer);
        $this->assertEquals($answers[1]->id, $result->answerid);
    }

    public function test_earned_score_sums_gap_weights(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        // Two gaps: weights 2 and 1; only the first is answered correctly.
        $page = $this->make_cloze_page(
            'A {2:SHORTANSWER:=cat} and a {1:SHORTANSWER:=dog}.',
            true
        );

        $attempt = (object) [
            'useranswer' => json_encode([1 => 'cat', 2 => 'fish']),
            'answerid' => 0,
        ];

        $score = $page->earned_score($page->get_answers(), $attempt);
        $this->assertEqualsWithDelta(2.0, $score, 0.0001);
    }

    public function test_add_form_rejects_contents_without_gaps(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/lesson/locallib.php');
        require_once($CFG->dirroot . '/mod/lesson/pagetype/cloze/pagetype.php');
        $this->resetAfterTest();

        $errors = \lesson_add_page_form_cloze::validate_contents('Plain text, no gaps.');
        $this->assertArrayHasKey('contents_editor', $errors);

        $ok = \lesson_add_page_form_cloze::validate_contents('A {1:SHORTANSWER:=cat}.');
        $this->assertSame([], $ok);
    }
}
