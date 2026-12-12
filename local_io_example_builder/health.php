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
 * Administrator service health page.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_io_example_builder\execution_service;
use local_io_example_builder\testcase_service;

require_once(__DIR__ . '/../../config.php');

require_login();
require_capability('moodle/site:config', context_system::instance());

$plugin = 'local_io_example_builder';
$PAGE->set_url(new moodle_url('/local/io_example_builder/health.php'));
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('healthcheck', $plugin));
$PAGE->set_heading(get_string('healthcheck', $plugin));

$ready = execution_service::runner_ready();
$paused = testcase_service::is_runner_paused();

echo $OUTPUT->header();
echo $OUTPUT->notification(
    get_string($ready ? 'safe_runner_healthy' : 'safe_runner_required', $plugin),
    $ready ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING
);
if ($paused) {
    echo $OUTPUT->notification(
        get_string('safe_runner_busy', $plugin),
        \core\output\notification::NOTIFY_WARNING
    );
}
echo $OUTPUT->footer();
