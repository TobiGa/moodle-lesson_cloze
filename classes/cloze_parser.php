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
 * Cloze parser/grader for the cloze lesson pagetype.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace lessonpagetype_cloze;

/**
 * Parses Moodle Cloze/embedded-answers syntax and grades single gaps.
 *
 * Reuses the core parser {@see qtype_multianswer_extract_question()} for
 * robustness, but grades with lesson's own model (no question engine).
 */
class cloze_parser {
    /**
     * Parse gapped contents into ordered segments and gap metadata.
     *
     * @param string $contents The page contents containing Cloze syntax.
     * @return parsed_cloze
     */
    public static function parse(string $contents): parsed_cloze {
        global $CFG;
        require_once($CFG->dirroot . '/question/type/multianswer/questiontype.php');

        $result = new parsed_cloze();

        try {
            $extracted = qtype_multianswer_extract_question([
                'text' => $contents,
                'format' => FORMAT_HTML,
                'itemid' => 0,
            ]);
        } catch (\Throwable $e) {
            $result->errors[] = get_string('errorinvalidsyntax', 'lessonpagetype_cloze', $e->getMessage());
            return $result;
        }

        $questions = $extracted->options->questions ?? [];
        foreach ($questions as $index => $wrapped) {
            $result->gaps[(int) $index] = self::map_gap((int) $index, $wrapped);
        }

        // Build ordered segments from the processed text (gaps replaced by {#index}).
        $text = $extracted->questiontext['text'] ?? '';
        $parts = preg_split('/\{#([0-9]+)\}/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($parts as $k => $part) {
            if ($k % 2 === 0) {
                if ($part !== '') {
                    $result->segments[] = ['type' => 'text', 'content' => $part];
                }
            } else {
                $result->segments[] = ['type' => 'gap', 'index' => (int) $part];
            }
        }

        if (empty($result->gaps)) {
            $result->errors[] = get_string('errornogaps', 'lessonpagetype_cloze');
        }

        return $result;
    }

    /**
     * Map one core sub-question ($wrapped) into a neutral gap array.
     *
     * @param int $index 1-based gap index.
     * @param \stdClass $wrapped Sub-question from qtype_multianswer_extract_question().
     * @return array
     */
    private static function map_gap(int $index, \stdClass $wrapped): array {
        $gap = [
            'index' => $index,
            'subtype' => $wrapped->qtype,
            'weight' => (float) $wrapped->defaultmark,
            'usecase' => isset($wrapped->usecase) ? (int) $wrapped->usecase : 0,
            'answers' => [],
            'options' => [],
        ];

        foreach ($wrapped->answer as $i => $ans) {
            $fraction = (float) ($wrapped->fraction[$i] ?? 0);
            if ($wrapped->qtype === 'multichoice') {
                $textvalue = is_array($ans) ? ($ans['text'] ?? '') : (string) $ans;
                $gap['answers'][] = ['text' => $textvalue, 'fraction' => $fraction];
                $gap['options'][] = ['text' => $textvalue, 'fraction' => $fraction];
            } else if ($wrapped->qtype === 'numerical') {
                $gap['answers'][] = [
                    'value' => (float) $ans,
                    'tolerance' => (float) ($wrapped->tolerance[$i] ?? 0),
                    'fraction' => $fraction,
                ];
            } else { // Shortanswer.
                $gap['answers'][] = ['text' => (string) $ans, 'fraction' => $fraction];
            }
        }

        return $gap;
    }

    /**
     * Grade a single student response for one gap.
     *
     * @param array $gap A gap array from {@see parse()}.
     * @param string $raw The raw student response for this gap.
     * @return float Fraction between 0.0 and 1.0.
     */
    public static function grade_gap(array $gap, string $raw): float {
        $raw = trim($raw);
        if ($raw === '') {
            return 0.0;
        }

        $best = 0.0;
        if ($gap['subtype'] === 'numerical') {
            $value = self::to_float($raw);
            if ($value === null) {
                return 0.0;
            }
            foreach ($gap['answers'] as $ans) {
                if (abs($value - $ans['value']) <= $ans['tolerance']) {
                    $best = max($best, $ans['fraction']);
                }
            }
        } else {
            $casesensitive = !empty($gap['usecase']);
            foreach ($gap['answers'] as $ans) {
                $target = trim((string) $ans['text']);
                $match = $casesensitive
                    ? ($raw === $target)
                    : (\core_text::strtolower($raw) === \core_text::strtolower($target));
                if ($match) {
                    $best = max($best, $ans['fraction']);
                }
            }
        }

        return max(0.0, min(1.0, $best));
    }

    /**
     * Parse a localized/plain numeric string to float, or null if invalid.
     *
     * @param string $raw The raw numeric string.
     * @return float|null
     */
    private static function to_float(string $raw): ?float {
        $normalized = str_replace(',', '.', trim($raw));
        if (!is_numeric($normalized)) {
            return null;
        }
        return (float) $normalized;
    }
}
