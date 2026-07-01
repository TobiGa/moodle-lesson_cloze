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
 * Strings for component 'lessonpagetype_cloze'.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addcloze'] = 'Create a Cloze question page';
$string['cloze'] = 'Cloze (fill in the blank)';
$string['clozehelp'] = 'Write your text and embed gaps using the Moodle Cloze syntax, e.g. The {1:SHORTANSWER:=cat} sat on the {1:NUMERICAL:=4:0} mats.';
$string['clozehelp_help'] = 'Each gap uses the form {weight:TYPE:=answer~answer}. TYPE is one of SHORTANSWER (SA), NUMERICAL (NM) or MULTICHOICE (MC). Prefix a correct answer with = or %100%. NUMERICAL answers may include a tolerance after a colon, e.g. {1:NUMERICAL:=4:0.5}.';
$string['correctresponse'] = 'Response for a fully correct answer';
$string['editcloze'] = 'Editing a Cloze question page';
$string['errorinvalidsyntax'] = 'The Cloze syntax could not be parsed: {$a}';
$string['errornogaps'] = 'The contents must contain at least one Cloze gap, e.g. {1:SHORTANSWER:=answer}.';
$string['pluginname'] = 'Cloze (fill in the blank)';
$string['privacy:metadata'] = 'The Cloze question page plugin does not store any personal data; attempts are stored by the lesson module.';
$string['wrongresponse'] = 'Response for an incorrect answer';
