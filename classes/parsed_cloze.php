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
 * Value object holding a parsed cloze text.
 *
 * @package    lessonpagetype_cloze
 * @copyright  2026 mebis
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace lessonpagetype_cloze;

/**
 * Value object holding a parsed cloze text.
 */
class parsed_cloze {
    /** @var array<int,array> Ordered segments: text or gap references. */
    public array $segments = [];
    /** @var array<int,array> Gap definitions keyed by 1-based index. */
    public array $gaps = [];
    /** @var string[] Parse errors. */
    public array $errors = [];

    /**
     * Whether the text parsed into at least one gap with no errors.
     *
     * @return bool
     */
    public function is_valid(): bool {
        return empty($this->errors) && !empty($this->gaps);
    }
}
