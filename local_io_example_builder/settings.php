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
 * Administrative settings for the testcase exchange.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_io_example_builder', get_string('pluginname', 'local_io_example_builder'));

    $settings->add(new admin_setting_heading(
        'local_io_example_builder/jobesettings',
        get_string('settings_jobe_heading', 'local_io_example_builder'),
        get_string('settings_jobe_heading_desc', 'local_io_example_builder')
    ));

    $settings->add(new admin_setting_configtext(
        'local_io_example_builder/executionhost',
        get_string('safe_execution_host', 'local_io_example_builder'),
        get_string('safe_execution_host_help', 'local_io_example_builder'),
        '',
        PARAM_URL
    ));
    $settings->add(new admin_setting_configtext(
        'local_io_example_builder/runnerrevision',
        get_string('safe_runner_revision', 'local_io_example_builder'),
        get_string('safe_runner_revision_help', 'local_io_example_builder'),
        '1',
        PARAM_ALPHANUMEXT
    ));
    $settings->add(new admin_setting_configselect(
        'local_io_example_builder/siteslots',
        get_string('safe_site_slots', 'local_io_example_builder'),
        get_string('safe_site_slots_help', 'local_io_example_builder'),
        2,
        array_combine(range(1, 8), range(1, 8))
    ));
    $settings->add(new admin_setting_configselect(
        'local_io_example_builder/quizslots',
        get_string('safe_quiz_slots', 'local_io_example_builder'),
        get_string('safe_quiz_slots_help', 'local_io_example_builder'),
        1,
        array_combine(range(1, 4), range(1, 4))
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_io_example_builder/jobe_api_key',
        get_string('settings_jobe_api_key', 'local_io_example_builder'),
        get_string('settings_jobe_api_key_desc', 'local_io_example_builder'),
        ''
    ));

    $ADMIN->add('localplugins', $settings);
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_io_example_builder_dashboard',
        get_string('nav_testcase_bank', 'local_io_example_builder'),
        new moodle_url('/local/io_example_builder/index.php')
    ));
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_io_example_builder_health',
        get_string('healthcheck', 'local_io_example_builder'),
        new moodle_url('/local/io_example_builder/health.php')
    ));
}
