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
 * Event observers for cleaning up deleted courses and quizzes.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Event callbacks for course and quiz lifecycle cleanup.
 */
final class observer {
    /**
     * Remove all plugin records associated with a deleted course.
     *
     * @param \core\event\course_deleted $event Course deleted event.
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        testcase_service::delete_course_data((int) $event->objectid);
    }

    /**
     * Remove all plugin records associated with a deleted quiz activity.
     *
     * @param \core\event\course_module_deleted $event Course module deleted event.
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        if (($event->other['modulename'] ?? '') !== 'quiz') {
            return;
        }
        $quizid = (int) ($event->other['instanceid'] ?? 0);
        if ($quizid > 0) {
            testcase_service::delete_quiz_data($quizid);
        }
    }
}
