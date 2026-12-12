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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;

/**
 * Access rule to toggle student I/O example building per quiz.
 *
 * @package    quizaccess_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_io_example_builder extends access_rule_base {
    /**
     * Factory method: Returns rule instance if enabled for this quiz.
     *
     * @param quiz_settings $quizobj Quiz settings object.
     * @param int $timenow Current timestamp.
     * @param bool $canignoretimelimits Whether time limits can be ignored.
     * @return quizaccess_io_example_builder|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $quiz = $quizobj->get_quiz();
        if (
            self::is_quiz_enabled((int) $quiz->id) &&
                \local_io_example_builder\practice_access::supported($quiz, $quizobj->get_cm())
        ) {
            return new self($quizobj, $timenow);
        }
        return null;
    }

    /**
     * Check if I/O Example Builder is enabled for a given quiz ID.
     *
     * @param int $quizid Quiz ID.
     * @return bool
     */
    public static function is_quiz_enabled(int $quizid): bool {
        global $DB;

        try {
            if (!$DB->get_manager()->table_exists('local_io_example_builder_quiz_settings')) {
                return false;
            }
            $record = $DB->get_record('local_io_example_builder_quiz_settings', ['quiz_id' => $quizid], 'enabled');
            return $record && !empty($record->enabled);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Add settings elements to the quiz settings form (mod_form).
     *
     * @param mod_quiz_mod_form $quizform Quiz form object.
     * @param MoodleQuickForm $mform QuickForm form.
     */
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        $mform->addElement('header', 'ioexamplebuilderhdr', get_string('testcaseexchangehdr', 'quizaccess_io_example_builder'));

        $mform->addElement(
            'selectyesno',
            'enable_io_example_builder',
            get_string('enabletestcaseexchange', 'quizaccess_io_example_builder')
        );
        $mform->addHelpButton('enable_io_example_builder', 'enabletestcaseexchange', 'quizaccess_io_example_builder');

        $defaultval = 0;
        $currentquiz = $quizform->get_current();
        if (!empty($currentquiz->id)) {
            $defaultval = self::is_quiz_enabled((int) $currentquiz->id) ? 1 : 0;
        }
        $mform->setDefault('enable_io_example_builder', $defaultval);
    }

    /**
     * Validate Quiz eligibility when enabling I/O Example Builder.
     *
     * @param array $errors Existing validation errors.
     * @param array $data Submitted form data.
     * @param array $files Submitted files.
     * @param mod_quiz_mod_form $quizform Quiz form object.
     * @return array Validation errors.
     */
    public static function validate_settings_form_fields(
        array $errors,
        array $data,
        $files,
        mod_quiz_mod_form $quizform
    ): array {
        if (empty($data['enable_io_example_builder'])) {
            return $errors;
        }

        $timelimit = (int) ($data['timelimit'] ?? 0);
        $groupmode = (int) ($data['groupmode'] ?? NOGROUPS);
        $current = $quizform->get_current();
        $grade = isset($current->grade)
            ? (float) $current->grade
            : (float) get_config('quiz', 'maximumgrade');

        if ($grade !== 0.0 || $timelimit !== 0 || $groupmode === SEPARATEGROUPS) {
            $errors['enable_io_example_builder'] = get_string('practice_quiz_required', 'quizaccess_io_example_builder');
        }

        return $errors;
    }

    /**
     * Save the settings when the quiz form is submitted.
     *
     * @param stdClass $quiz Quiz object.
     */
    public static function save_settings($quiz) {
        global $DB, $USER;

        if (
            !isset($quiz->enable_io_example_builder)
            || !$DB->get_manager()->table_exists('local_io_example_builder_quiz_settings')
        ) {
            return;
        }

        $quizid = (int) $quiz->id;
        $cm = get_coursemodule_from_id('quiz', (int) $quiz->coursemodule, (int) $quiz->course, false, MUST_EXIST);
        $quizrecord = $DB->get_record('quiz', ['id' => $quizid], '*', MUST_EXIST);
        $service = new \local_io_example_builder\testcase_service();
        $settings = $service->quiz_settings($quizid);
        $settings['enabled'] = !empty($quiz->enable_io_example_builder) &&
            \local_io_example_builder\practice_access::supported($quizrecord, $cm);
        $service->save_quiz_settings($quizid, (int) $USER->id, $settings);
    }

    /**
     * Delete settings when the quiz is deleted.
     *
     * @param stdClass $quiz Quiz object.
     */
    public static function delete_settings($quiz) {
        global $DB;

        $quizid = (int) $quiz->id;
        try {
            if ($DB->get_manager()->table_exists('local_io_example_builder_quiz_settings')) {
                $DB->delete_records('local_io_example_builder_quiz_settings', ['quiz_id' => $quizid]);
            }
        } catch (\Throwable $e) {
            debugging('Error deleting I/O Example Builder settings: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Display informative banner and action button on Quiz view page when rule is enabled.
     *
     * @return string
     */
    public function description() {
        if (!has_capability('local/io_example_builder:view', $this->quizobj->get_context())) {
            return '';
        }

        $quizid = $this->quiz->id;
        $courseid = $this->quiz->course;

        $dashboardurl = new \moodle_url('/local/io_example_builder/index.php', [
            'course' => $courseid,
            'quiz' => $quizid,
        ]);

        $btn = \html_writer::link(
            $dashboardurl,
            get_string('gotodashboard', 'quizaccess_io_example_builder'),
            ['class' => 'btn btn-outline-primary fw-bold text-nowrap']
        );

        $headertext = get_string('testcasebanner', 'quizaccess_io_example_builder');
        $desctext = get_string('testcasebanner_desc', 'quizaccess_io_example_builder');

        return \html_writer::div(
            '<div class="d-flex align-items-center justify-content-between flex-wrap">' .
                '<div class="me-3 mb-2 mb-md-0">' .
                    '<div class="fw-bold text-dark mb-1">' . $headertext . '</div>' .
                    '<div class="text-muted small">' . $desctext . '</div>' .
                '</div>' .
                '<div class="mt-1 mt-md-0">' . $btn . '</div>' .
            '</div>',
            'card bg-light border p-3 my-4'
        );
    }
}
