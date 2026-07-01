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

/**
 * Cloze (fill in the blank) page type for the lesson module.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/** Cloze question type. */
define("LESSON_PAGE_CLOZE", "12");

/**
 * Cloze fill-in-the-blank lesson page.
 */
class lesson_page_type_cloze extends lesson_page {
    /** @var int Page type (question). */
    protected $type = lesson_page::TYPE_QUESTION;
    /** @var int Numeric type id. */
    protected $typeid = LESSON_PAGE_CLOZE;
    /** @var string Machine id string. */
    protected $typeidstring = 'cloze';
    /** @var string|null Cached display string. */
    protected $string = null;

    /** @var string Fixed answer text for the correct routing row (never shown to learners). */
    private const ROW_CORRECT = 'correct';
    /** @var string Fixed answer text for the wrong routing row (never shown to learners). */
    private const ROW_WRONG = 'wrong';

    /**
     * Return the numeric type id of this page type.
     *
     * @return int
     */
    public function get_typeid() {
        return $this->typeid;
    }

    /**
     * Return the human readable name of this page type.
     *
     * @return string
     */
    public function get_typestring() {
        if ($this->string === null) {
            $this->string = get_string('pluginname', 'lessonpagetype_cloze');
        }
        return $this->string;
    }

    /**
     * Return the machine readable id string of this page type.
     *
     * @return string
     */
    public function get_idstring() {
        return $this->typeidstring;
    }

    /**
     * Cloze pages must render answers, so they are not a manual-grading page.
     *
     * @return bool
     */
    public function requires_manual_grading() {
        return false;
    }

    /**
     * Render only the page title; the gapped body is rendered as the qtype form
     * so it works inside the lesson appearance layouts.
     *
     * @param object $renderer
     * @return string
     */
    public function get_page_content($renderer): string {
        global $PAGE;
        $headinglevel = $PAGE->activityheader->get_heading_level();
        return $renderer->heading(format_string($this->properties->title), $headinglevel);
    }

    /**
     * Render the interactive gapped text as a form.
     *
     * @param object $renderer
     * @param object|false $attempt
     * @return string
     */
    public function get_qtype_content($renderer, $attempt): string {
        global $CFG, $PAGE;

        $mform = new lesson_display_answer_form_cloze($CFG->wwwroot . '/mod/lesson/continue.php', [
            'contents' => $this->get_contents(),
            'lessonid' => $this->lesson->id,
        ]);
        $data = new stdClass();
        $data->id = $PAGE->cm->id;
        $data->pageid = $this->properties->id;
        $mform->set_data($data);

        ob_start();
        $mform->display();
        $output = ob_get_contents();
        ob_end_clean();
        return $output;
    }

    /**
     * Classic (non-appearance) display path.
     *
     * @param object $renderer
     * @param object $attempt
     * @return string
     */
    public function display($renderer, $attempt) {
        global $CFG, $PAGE;

        $mform = new lesson_display_answer_form_cloze($CFG->wwwroot . '/mod/lesson/continue.php', [
            'contents' => $this->get_contents(),
            'lessonid' => $this->lesson->id,
        ]);
        $data = new stdClass();
        $data->id = $PAGE->cm->id;
        $data->pageid = $this->properties->id;
        $mform->set_data($data);

        // Trigger an event question viewed.
        $eventparams = [
            'context' => context_module::instance($PAGE->cm->id),
            'objectid' => $this->properties->id,
            'other' => ['pagetype' => $this->get_typestring()],
        ];
        \mod_lesson\event\question_viewed::create($eventparams)->trigger();

        return $mform->display();
    }

    /**
     * Grade the submitted gaps and pick the correct/wrong routing row.
     *
     * @return stdClass
     */
    public function check_answer() {
        global $CFG;

        $result = parent::check_answer();

        $mform = new lesson_display_answer_form_cloze($CFG->wwwroot . '/mod/lesson/continue.php', [
            'contents' => $this->get_contents(),
            'lessonid' => $this->lesson->id,
        ]);
        $data = $mform->get_data();
        require_sesskey();

        $submitted = (isset($data->cloze) && is_array($data->cloze)) ? $data->cloze : [];
        $parsed = \lessonpagetype_cloze\cloze_parser::parse($this->get_contents());

        $answered = false;
        $allcorrect = true;
        $responses = [];
        foreach ($parsed->gaps as $index => $gap) {
            $raw = isset($submitted[$index]) ? trim((string) $submitted[$index]) : '';
            $responses[$index] = $raw;
            if ($raw !== '') {
                $answered = true;
            }
            if (\lessonpagetype_cloze\cloze_parser::grade_gap($gap, $raw) < 1.0) {
                $allcorrect = false;
            }
        }

        if (!$answered) {
            $result->noanswer = true;
            return $result;
        }

        // Routing rows: first = correct, second = wrong.
        $answers = array_values($this->get_answers());
        $correctrow = $answers[0];
        $wrongrow = $answers[1] ?? $answers[0];
        $row = $allcorrect ? $correctrow : $wrongrow;
        $row = parent::rewrite_answers_urls($row);

        $options = new stdClass();
        $options->para = false;
        $options->noclean = true;

        $result->correctanswer = $allcorrect;
        $result->answerid = $row->id;
        $result->newpageid = $row->jumpto;
        $result->response = format_text($row->response, $row->responseformat, $options);
        $result->userresponse = json_encode($responses);
        $result->studentanswer = s(implode(', ', $responses));
        $result->studentanswerformat = FORMAT_PLAIN;
        return $result;
    }

    /**
     * Partial credit under custom scoring: sum of weight x fraction over gaps.
     *
     * @param array $answers Answer records (unused; kept for signature).
     * @param object $attempt The stored attempt (uses $attempt->useranswer).
     * @return float
     */
    public function earned_score($answers, $attempt) {
        $responses = json_decode($attempt->useranswer ?? '', true);
        if (!is_array($responses)) {
            return 0;
        }

        $parsed = \lessonpagetype_cloze\cloze_parser::parse($this->get_contents());
        $earned = 0.0;
        foreach ($parsed->gaps as $index => $gap) {
            $raw = isset($responses[$index]) ? (string) $responses[$index] : '';
            $earned += $gap['weight'] * \lessonpagetype_cloze\cloze_parser::grade_gap($gap, $raw);
        }
        return $earned;
    }

    /**
     * Create the two routing answer rows for a new cloze page.
     *
     * @param object $properties Submitted form data.
     */
    public function create_answers($properties) {
        $this->write_routing_rows($properties);
    }

    /**
     * Update page contents and the two routing rows.
     *
     * @param object $properties Submitted form data.
     * @param context|null $context
     * @param int|null $maxbytes
     * @return bool
     */
    public function update($properties, $context = null, $maxbytes = null) {
        global $DB, $PAGE;

        $properties->id = $this->properties->id;
        $properties->lessonid = $this->lesson->id;
        $properties->timemodified = time();
        $properties = file_postupdate_standard_editor(
            $properties,
            'contents',
            ['noclean' => true, 'maxfiles' => EDITOR_UNLIMITED_FILES, 'maxbytes' => $PAGE->course->maxbytes],
            context_module::instance($PAGE->cm->id),
            'mod_lesson',
            'page_contents',
            $properties->id
        );
        $DB->update_record('lesson_pages', $properties);

        \mod_lesson\event\page_updated::create_from_lesson_page($this, $context)->trigger();

        $this->write_routing_rows($properties, true);
        return true;
    }

    /**
     * Insert or update the correct/wrong routing rows from the form data.
     *
     * @param object $properties Submitted form data (response_editor/jumpto/score at 0,1).
     * @param bool $isupdate Whether existing rows should be updated.
     */
    private function write_routing_rows($properties, bool $isupdate = false): void {
        global $DB;

        $pageid = $this->properties->id;
        $totalweight = $this->total_weight($properties);
        $existing = $isupdate
            ? array_values($DB->get_records(
                'lesson_answers',
                ['pageid' => $pageid, 'lessonid' => $this->lesson->id],
                'id'
            ))
            : [];

        $rows = [
            0 => ['answer' => self::ROW_CORRECT, 'score' => $totalweight, 'jumpto' => LESSON_NEXTPAGE],
            1 => ['answer' => self::ROW_WRONG, 'score' => 0, 'jumpto' => LESSON_THISPAGE],
        ];

        foreach ($rows as $i => $meta) {
            $row = $existing[$i] ?? new stdClass();
            $row->lessonid = $this->lesson->id;
            $row->pageid = $pageid;
            $row->timecreated = $row->timecreated ?? time();
            $row->timemodified = time();
            $row->answer = $meta['answer'];
            $row->answerformat = FORMAT_PLAIN;

            if (isset($properties->response_editor[$i]) && is_array($properties->response_editor[$i])) {
                $row->response = $properties->response_editor[$i]['text'];
                $row->responseformat = $properties->response_editor[$i]['format'];
            } else {
                $row->response = $row->response ?? '';
                $row->responseformat = $row->responseformat ?? FORMAT_HTML;
            }

            $row->jumpto = $properties->jumpto[$i] ?? $meta['jumpto'];
            $row->score = ($this->lesson->custom && isset($properties->score[$i]))
                ? $properties->score[$i] : $meta['score'];

            if (empty($row->id)) {
                $row->id = $DB->insert_record('lesson_answers', $row);
            } else {
                $DB->update_record('lesson_answers', $row);
            }
        }
    }

    /**
     * Sum of gap weights for the page contents (page max points).
     *
     * @param object $properties Submitted form data.
     * @return float
     */
    private function total_weight($properties): float {
        $contents = '';
        if (isset($properties->contents_editor['text'])) {
            $contents = $properties->contents_editor['text'];
        } else if (isset($properties->contents)) {
            $contents = $properties->contents;
        } else {
            $contents = $this->get_contents();
        }
        $parsed = \lessonpagetype_cloze\cloze_parser::parse($contents);
        $total = 0.0;
        foreach ($parsed->gaps as $gap) {
            $total += $gap['weight'];
        }
        return $total > 0 ? $total : 1.0;
    }

    /**
     * Show the two routing rows on the lesson edit/preview page.
     *
     * @param html_table $table
     * @return html_table
     */
    public function display_answers(html_table $table) {
        $answers = array_values($this->get_answers());
        $options = new stdClass();
        $options->noclean = true;
        $options->para = false;

        $labels = [
            get_string('correctresponse', 'lessonpagetype_cloze'),
            get_string('wrongresponse', 'lessonpagetype_cloze'),
        ];
        foreach ($answers as $i => $answer) {
            $answer = parent::rewrite_answers_urls($answer);
            $cells = ['<label>' . ($labels[$i] ?? '') . '</label>:',
                format_text($answer->response, $answer->responseformat, $options)];
            $table->data[] = new html_table_row($cells);

            $cells = ['<label>' . get_string('score', 'lesson') . '</label>:', $answer->score];
            $table->data[] = new html_table_row($cells);

            $cells = ['<label>' . get_string('jump', 'lesson') . '</label>:',
                $this->get_jump_name($answer->jumpto)];
            $table->data[] = new html_table_row($cells);
        }
        return $table;
    }

    /**
     * Aggregate per-page answer statistics.
     *
     * @param array $pagestats
     * @param int $tries
     * @return bool
     */
    public function stats(array &$pagestats, $tries) {
        $temp = $this->lesson->get_last_attempt($tries);
        $key = $temp->correct ? 'correct' : 'wrong';
        if (isset($pagestats[$temp->pageid][$key])) {
            $pagestats[$temp->pageid][$key]++;
        } else {
            $pagestats[$temp->pageid][$key] = 1;
        }
        if (isset($pagestats[$temp->pageid]['total'])) {
            $pagestats[$temp->pageid]['total']++;
        } else {
            $pagestats[$temp->pageid]['total'] = 1;
        }
        return true;
    }

    /**
     * Render an individual student's answer in the lesson report.
     *
     * @param object $answerpage
     * @param object $answerdata
     * @param object $useranswer
     * @param array $pagestats
     * @param int $i
     * @param int $n
     * @return object
     */
    public function report_answers($answerpage, $answerdata, $useranswer, $pagestats, &$i, &$n) {
        $data = '';
        if ($useranswer != null) {
            $responses = json_decode($useranswer->useranswer ?? '', true);
            $shown = is_array($responses) ? implode(', ', $responses) : '';
            $data = '<input type="text" size="50" disabled="disabled" readonly="readonly" '
                . 'class="form-control" value="' . s($shown) . '" />';
        }
        $answerdata->answers[] = [$data, ''];
        if ($useranswer != null) {
            if ($useranswer->correct) {
                $answerdata->response = get_string('thatsthecorrectanswer', 'lesson');
                $answerdata->score = get_string('receivedcredit', 'lesson');
            } else {
                $answerdata->response = get_string('thatsthewronganswer', 'lesson');
                $answerdata->score = get_string('didnotreceivecredit', 'lesson');
            }
        }
        $answerpage->answerdata = $answerdata;
        return $answerpage;
    }
}

// The lesson pagetype architecture requires the runtime and authoring form classes to be
// defined as global classes in this file, which is required (not autoloaded) by
// lesson_page_type_manager::load_lesson_types(). This mirrors the core lesson pagetypes.
// phpcs:disable PSR1.Classes.ClassDeclaration.MultipleClasses

/**
 * Runtime form shown to the learner: renders the gapped sentence with controls.
 */
class lesson_display_answer_form_cloze extends moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;
        $contents = $this->_customdata['contents'];

        $parsed = \lessonpagetype_cloze\cloze_parser::parse($contents);

        $mform->setDisableShortforms();
        $mform->addElement('header', 'pageheader');

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'pageid');
        $mform->setType('pageid', PARAM_INT);

        $group = [];
        foreach ($parsed->segments as $segment) {
            if ($segment['type'] === 'text') {
                $group[] = $mform->createElement(
                    'static',
                    '',
                    '',
                    str_replace(['<p>', '</p>'], '', $segment['content'])
                );
                continue;
            }

            $index = $segment['index'];
            $gap = $parsed->gaps[$index];
            $elementname = 'cloze[' . $index . ']';

            if ($gap['subtype'] === 'multichoice') {
                $options = ['' => get_string('choosedots')];
                $labels = array_column($gap['options'], 'text');
                shuffle($labels);
                foreach ($labels as $label) {
                    $options[$label] = $label;
                }
                $group[] = $mform->createElement('select', $elementname, '', $options);
            } else {
                $group[] = $mform->createElement('text', $elementname, '', ['size' => 12]);
            }
            $mform->setType($elementname, PARAM_TEXT);
        }

        $mform->addGroup($group, 'clozegroup', '', ' ', false);
        $mform->addElement('html', '<div class="lessonpagetype-cloze-marker"></div>');

        $this->add_action_buttons(null, get_string('submit', 'lesson'));
    }
}

/**
 * Authoring form for cloze pages: contents carry the gaps; two routing rows only.
 */
class lesson_add_page_form_cloze extends lesson_add_page_form_base {
    /** @var string Classic qtype id. */
    public $qtype = 'cloze';
    /** @var string Qtype string. */
    public $qtypestring = 'cloze';
    /** @var string Answer format (unused; answers live in contents). */
    protected $answerformat = '';
    /** @var string Response format. */
    protected $responseformat = LESSON_ANSWER_HTML;

    /**
     * Add cloze-specific elements: a help hint and the correct/wrong routing rows.
     */
    public function custom_definition() {
        $mform = $this->_form;

        $mform->addElement('static', 'clozehint', '', get_string('clozehelp', 'lessonpagetype_cloze'));
        $mform->addHelpButton('clozehint', 'clozehelp', 'lessonpagetype_cloze');

        // Correct routing row (index 0).
        $mform->addElement('header', 'correctrow', get_string('correctresponse', 'lessonpagetype_cloze'));
        $this->add_response(0);
        $this->add_jumpto(0, get_string('correctresponse', 'lessonpagetype_cloze'), LESSON_NEXTPAGE);
        $this->add_score(0, null, 1);

        // Wrong routing row (index 1).
        $mform->addElement('header', 'wrongrow', get_string('wrongresponse', 'lessonpagetype_cloze'));
        $this->add_response(1);
        $this->add_jumpto(1, get_string('wrongresponse', 'lessonpagetype_cloze'), LESSON_THISPAGE);
        $this->add_score(1, null, 0);
    }

    /**
     * Validate that the contents parse into at least one gap.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $contents = $data['contents_editor']['text'] ?? '';
        return array_merge($errors, self::validate_contents($contents));
    }

    /**
     * Reusable contents validation (also unit-testable).
     *
     * @param string $contents
     * @return array Map of formfield => error string (empty if valid).
     */
    public static function validate_contents(string $contents): array {
        $parsed = \lessonpagetype_cloze\cloze_parser::parse($contents);
        if (!$parsed->is_valid()) {
            return ['contents_editor' => implode(' ', $parsed->errors)];
        }
        return [];
    }
}
