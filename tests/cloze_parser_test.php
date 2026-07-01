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
 * Tests for the cloze parser.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \lessonpagetype_cloze\cloze_parser
 */
final class cloze_parser_test extends \advanced_testcase {
    public function test_parse_extracts_all_subtypes(): void {
        $contents = 'The {1:SHORTANSWER:=cat} sat on {2:NUMERICAL:=4:0.5} '
            . '{1:MULTICHOICE:=red~blue} mats.';
        $parsed = cloze_parser::parse($contents);

        $this->assertTrue($parsed->is_valid());
        $this->assertCount(3, $parsed->gaps);
        $this->assertSame('shortanswer', $parsed->gaps[1]['subtype']);
        $this->assertSame('numerical', $parsed->gaps[2]['subtype']);
        $this->assertSame('multichoice', $parsed->gaps[3]['subtype']);
        $this->assertEqualsWithDelta(2.0, $parsed->gaps[2]['weight'], 0.0001);
        $this->assertEqualsWithDelta(0.5, $parsed->gaps[2]['answers'][0]['tolerance'], 0.0001);

        // Segments alternate literal text and gaps in reading order.
        $gapsegments = array_values(array_filter($parsed->segments, fn($s) => $s['type'] === 'gap'));
        $this->assertSame([1, 2, 3], array_column($gapsegments, 'index'));
    }

    public function test_parse_reports_error_when_no_gaps(): void {
        $parsed = cloze_parser::parse('Just plain text, no gaps.');
        $this->assertFalse($parsed->is_valid());
        $this->assertNotEmpty($parsed->errors);
    }

    public function test_grade_gap_shortanswer_case_insensitive_by_default(): void {
        $gap = cloze_parser::parse('{1:SHORTANSWER:=Cat}')->gaps[1];
        $this->assertEqualsWithDelta(1.0, cloze_parser::grade_gap($gap, 'cat'), 0.0001);
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, 'dog'), 0.0001);
    }

    public function test_grade_gap_shortanswer_case_sensitive(): void {
        $gap = cloze_parser::parse('{1:SHORTANSWER_C:=Cat}')->gaps[1];
        $this->assertEqualsWithDelta(1.0, cloze_parser::grade_gap($gap, 'Cat'), 0.0001);
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, 'cat'), 0.0001);
    }

    public function test_grade_gap_numerical_tolerance(): void {
        $gap = cloze_parser::parse('{1:NUMERICAL:=4:0.5}')->gaps[1];
        $this->assertEqualsWithDelta(1.0, cloze_parser::grade_gap($gap, '4.4'), 0.0001);
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, '5'), 0.0001);
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, 'notanumber'), 0.0001);
    }

    public function test_grade_gap_multichoice(): void {
        $gap = cloze_parser::parse('{1:MULTICHOICE:=red~blue}')->gaps[1];
        $this->assertEqualsWithDelta(1.0, cloze_parser::grade_gap($gap, 'red'), 0.0001);
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, 'blue'), 0.0001);
    }

    public function test_grade_gap_empty_is_zero(): void {
        $gap = cloze_parser::parse('{1:SHORTANSWER:=cat}')->gaps[1];
        $this->assertEqualsWithDelta(0.0, cloze_parser::grade_gap($gap, '   '), 0.0001);
    }
}
