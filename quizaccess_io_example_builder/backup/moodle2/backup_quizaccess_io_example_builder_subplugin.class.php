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
 * Backup instructions for the quizaccess_io_example_builder subplugin.
 *
 * @package    quizaccess_io_example_builder
 * @category   backup
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/backup_mod_quiz_access_subplugin.class.php');

/**
 * Defines backup elements for quiz-level I/O Example Builder settings and question policies.
 *
 * @package    quizaccess_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quizaccess_io_example_builder_subplugin extends backup_mod_quiz_access_subplugin {
    /**
     * Define quiz subplugin backup structure.
     *
     * @return backup_subplugin_element
     */
    protected function define_quiz_subplugin_structure() {
        $subplugin = $this->get_subplugin_element();
        $subpluginwrapper = new backup_nested_element($this->get_recommended_name());

        $settings = new backup_nested_element(
            'quizaccess_io_example_builder_settings',
            null,
            ['enabled', 'show_oracle_output', 'show_shared_output', 'max_runs_per_minute', 'max_input_bytes']
        );
        $policies = new backup_nested_element('quizaccess_io_example_builder_policies');
        $policy = new backup_nested_element(
            'quizaccess_io_example_builder_policy',
            null,
            ['question_id', 'input_mode', 'normalization_mode']
        );

        $subplugin->add_child($subpluginwrapper);
        $subpluginwrapper->add_child($settings);
        $subpluginwrapper->add_child($policies);
        $policies->add_child($policy);

        $settings->set_source_table('local_io_example_builder_quiz_settings', ['quiz_id' => backup::VAR_ACTIVITYID]);
        $policy->set_source_table('local_io_example_builder_policies', ['quiz_id' => backup::VAR_ACTIVITYID]);

        return $subplugin;
    }
}
