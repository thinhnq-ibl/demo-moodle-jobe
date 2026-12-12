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
 * Restore instructions for the quizaccess_io_example_builder subplugin.
 *
 * @package    quizaccess_io_example_builder
 * @category   backup
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/restore_mod_quiz_access_subplugin.class.php');

/**
 * Restores quiz-level I/O Example Builder settings and per-question policies.
 *
 * @package    quizaccess_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_quizaccess_io_example_builder_subplugin extends restore_mod_quiz_access_subplugin {
    /**
     * Define paths handled when restoring quiz subplugin data.
     *
     * @return array
     */
    protected function define_quiz_subplugin_structure() {
        return [
            new restore_path_element(
                'quizaccess_io_example_builder_settings',
                $this->get_pathfor('/quizaccess_io_example_builder_settings')
            ),
            new restore_path_element(
                'quizaccess_io_example_builder_policy',
                $this->get_pathfor('/quizaccess_io_example_builder_policies/quizaccess_io_example_builder_policy')
            ),
        ];
    }

    /**
     * Restore quiz settings row for the restored quiz.
     *
     * @param stdClass|array $data Backed-up settings data.
     */
    public function process_quizaccess_io_example_builder_settings($data): void {
        global $DB, $USER;

        if (!$DB->get_manager()->table_exists('local_io_example_builder_quiz_settings')) {
            return;
        }
        $data = (object) $data;
        $quizid = (int) $this->get_new_parentid('quiz');
        if ($quizid <= 0) {
            return;
        }
        $now = time();
        $record = (object) [
            'quiz_id' => $quizid,
            'enabled' => !empty($data->enabled) ? 1 : 0,
            'show_oracle_output' => !empty($data->show_oracle_output) ? 1 : 0,
            'show_shared_output' => !empty($data->show_shared_output) ? 1 : 0,
            'max_runs_per_minute' => max(1, min(10, (int) ($data->max_runs_per_minute ?? 10))),
            'max_input_bytes' => max(64, min(8192, (int) ($data->max_input_bytes ?? 8192))),
            'updated_by' => !empty($USER->id) ? (int) $USER->id : null,
            'timemodified' => $now,
        ];

        $existing = $DB->get_record('local_io_example_builder_quiz_settings', ['quiz_id' => $quizid], 'id');
        if ($existing) {
            $record->id = (int) $existing->id;
            $DB->update_record('local_io_example_builder_quiz_settings', $record);
        } else {
            $record->timecreated = $now;
            $DB->insert_record('local_io_example_builder_quiz_settings', $record);
        }
    }

    /**
     * Restore a per-question policy row with the mapped question ID.
     *
     * @param stdClass|array $data Backed-up question policy data.
     */
    public function process_quizaccess_io_example_builder_policy($data): void {
        global $DB, $USER;

        if (!$DB->get_manager()->table_exists('local_io_example_builder_policies')) {
            return;
        }
        $data = (object) $data;
        $quizid = (int) $this->get_new_parentid('quiz');
        if ($quizid <= 0) {
            return;
        }
        $oldqid = (int) ($data->question_id ?? 0);
        $newqid = (int) $this->get_mappingid('question', $oldqid);
        if ($newqid <= 0 && $this->task->is_samesite() && $oldqid > 0 && $DB->record_exists('question', ['id' => $oldqid])) {
            $newqid = $oldqid;
        }
        if ($newqid <= 0) {
            return;
        }

        $inputmode = in_array($data->input_mode ?? '', ['disabled', 'stdin'], true) ? $data->input_mode : 'disabled';
        $normmode = in_array($data->normalization_mode ?? '', ['raw', 'trim', 'json'], true)
            ? $data->normalization_mode : 'trim';
        $now = time();
        $record = (object) [
            'quiz_id' => $quizid,
            'question_id' => $newqid,
            'input_mode' => $inputmode,
            'normalization_mode' => $normmode,
            'updated_by' => !empty($USER->id) ? (int) $USER->id : null,
            'timemodified' => $now,
        ];

        $existing = $DB->get_record(
            'local_io_example_builder_policies',
            ['quiz_id' => $quizid, 'question_id' => $newqid],
            'id'
        );
        if ($existing) {
            $record->id = (int) $existing->id;
            $DB->update_record('local_io_example_builder_policies', $record);
        } else {
            $record->timecreated = $now;
            $DB->insert_record('local_io_example_builder_policies', $record);
        }
    }
}
