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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Applies Moodle Quiz access rules to I/O example activities.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Defines the scope supported by the public practice workflow.
 */
final class practice_access {
    /**
     * The shared library covers one ungraded, untimed quiz without separate groups.
     *
     * @param \stdClass $quiz Quiz record.
     * @param \cm_info|\stdClass $cm Course module information.
     * @return bool Whether the quiz is eligible for the example builder.
     */
    public static function supported(\stdClass $quiz, \cm_info|\stdClass $cm): bool {
        return (float) $quiz->grade === 0.0 && (int) $quiz->timelimit === 0 &&
            groups_get_activity_groupmode($cm) !== SEPARATEGROUPS;
    }

    /**
     * Apply activity visibility, attempt capability and user-specific access rules.
     *
     * @param \cm_info $cm Quiz course module.
     * @param int $userid User requesting access.
     * @return \stdClass|null Accessible quiz record, if eligible.
     */
    public static function student_quiz(\cm_info $cm, int $userid): ?\stdClass {
        global $CFG;

        if (!$cm->uservisible || !has_capability('mod/quiz:attempt', \context_module::instance($cm->id), $userid)) {
            return null;
        }
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $settings = \mod_quiz\quiz_settings::create_for_cmid($cm->id, $userid);
        $quiz = $settings->get_quiz();
        if (!self::supported($quiz, $cm)) {
            return null;
        }
        $access = $settings->get_access_manager(time());
        if ($access->prevent_access() || $access->is_preflight_check_required(null)) {
            return null;
        }

        return $quiz;
    }
}
