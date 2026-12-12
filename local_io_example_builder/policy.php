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
 * Configure example sharing and execution for a CodeRunner quiz question.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_io_example_builder\context_service;
use local_io_example_builder\execution_service;
use local_io_example_builder\practice_access;
use local_io_example_builder\testcase_service;

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('course', PARAM_INT);
$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/io_example_builder:manage', $context);

$plugin = 'local_io_example_builder';
$questions = [];
$modinfo = get_fast_modinfo($course);
foreach (context_service::questions_for_course($courseid) as $question) {
    $cm = $modinfo->get_instances_of('quiz')[(int) $question->quizid] ?? null;
    if (
        !$cm || !$cm->uservisible ||
            !has_capability('local/io_example_builder:manage', context_module::instance($cm->id)) ||
            !execution_service::supports_type((string) $question->coderunnertype)
    ) {
        continue;
    }
    $questions[$question->quizid . ':' . $question->questionid] = $question;
}
$key = optional_param('question', array_key_first($questions) ?? '', PARAM_RAW_TRIMMED);
$selected = $questions[$key] ?? null;
if ($key !== '' && !$selected) {
    throw new moodle_exception('invalidcontext', $plugin);
}
$url = new moodle_url('/local/io_example_builder/policy.php', ['course' => $courseid, 'question' => $key]);
$title = get_string('managepolicies', $plugin);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_title($title);
$PAGE->set_heading($title);

$data = [
    'sesskey' => sesskey(),
    'course_id' => $courseid,
    'question_key' => $key,
    'back_url' => (new moodle_url('/local/io_example_builder/index.php', ['course' => $courseid, 'question' => $key]))->out(false),
    'questions' => [],
    'has_question' => (bool) $selected,
];
foreach ($questions as $value => $question) {
    $data['questions'][] = [
        'value' => $value,
        'label' => format_string($question->quizname) . ' — ' . format_string($question->questionname),
        'selected' => $value === $key,
    ];
}
if ($selected) {
    $quizid = (int) $selected->quizid;
    $questionid = (int) $selected->questionid;
    $cm = $modinfo->get_instances_of('quiz')[$quizid];
    require_login($course, false, $cm);
    require_capability('local/io_example_builder:manage', context_module::instance($cm->id));
    $quiz = $DB->get_record('quiz', ['id' => $quizid, 'course' => $courseid], '*', MUST_EXIST);
    $supported = practice_access::supported($quiz, $cm);
    $data['practice_supported'] = $supported;
    $data['runner_unconfigured'] = execution_service::configured_origin() === '';
    $service = new testcase_service();
    $settings = $service->quiz_settings($quizid);
    $questionpolicy = $service->question_policy($quizid, $questionid);
    if (data_submitted()) {
        require_sesskey();
        $action = required_param('action', PARAM_ALPHAEXT);
        if ($action === 'save_sharing') {
            $enabled = optional_param('enabled', 0, PARAM_BOOL);
            if ($enabled && !$supported) {
                throw new moodle_exception('safe_practice_only', $plugin);
            }
            $service->save_quiz_settings($quizid, (int) $USER->id, [
                'enabled' => $enabled,
                'show_oracle_output' => optional_param('show_oracle_output', 0, PARAM_BOOL),
                'show_shared_output' => optional_param('show_shared_output', 0, PARAM_BOOL),
                'max_runs_per_minute' => required_param('max_runs_per_minute', PARAM_INT),
                'max_input_bytes' => required_param('max_input_bytes', PARAM_INT),
            ]);
        } else if ($action === 'save_execution') {
            $service->save_question_policy($quizid, $questionid, (int) $USER->id, [
                'input_mode' => required_param('input_mode', PARAM_ALPHA),
                'normalization_mode' => required_param('normalization_mode', PARAM_ALPHA),
            ]);
        } else {
            throw new moodle_exception('invalidcontext', $plugin);
        }
        redirect($url, get_string('policysaved', $plugin), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $data['settings'] = $settings;
    $data['questionpolicy'] = $questionpolicy;
    foreach (['disabled', 'stdin'] as $mode) {
        $data['input_modes'][] = [
            'value' => $mode,
            'label' => get_string('mvp_mode_' . $mode, $plugin),
            'selected' => $questionpolicy['input_mode'] === $mode,
        ];
    }
    foreach (['trim', 'raw', 'json'] as $mode) {
        $data['normalization_modes'][] = [
            'value' => $mode,
            'label' => get_string('mvp_norm_' . $mode, $plugin),
            'selected' => $questionpolicy['normalization_mode'] === $mode,
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_io_example_builder/policy', $data);
echo $OUTPUT->footer();
