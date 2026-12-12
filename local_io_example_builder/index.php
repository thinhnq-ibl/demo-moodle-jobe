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
 * I/O Example Builder dashboard for CodeRunner quiz questions.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_io_example_builder\ai_session_upload;
use local_io_example_builder\context_service;
use local_io_example_builder\execution_service;
use local_io_example_builder\practice_access;
use local_io_example_builder\testcase_service;

require_once(__DIR__ . '/../../config.php');

require_login();
$courseid = optional_param('course', 0, PARAM_INT);
$plugin = 'local_io_example_builder';
$dashboard = '/local/io_example_builder/index.php';
if (data_submitted()) {
    require_sesskey();
}

if (!$courseid) {
    $courses = [];
    foreach (context_service::courses_with_coderunner() as $record) {
        $context = context_course::instance((int) $record->courseid);
        if (has_capability('local/io_example_builder:view', $context)) {
            $courses[] = [
                'name' => format_string($record->fullname),
                'url' => (new moodle_url($dashboard, ['course' => $record->courseid]))->out(false),
            ];
        }
    }
    $title = get_string('coursehub', $plugin);
    $PAGE->set_context(context_system::instance());
    $PAGE->set_url(new moodle_url($dashboard));
    $PAGE->set_title($title);
    $PAGE->set_heading($title);
    echo $OUTPUT->header();
    echo $OUTPUT->render_from_template('local_io_example_builder/dashboard', ['coursehub' => true, 'courses' => $courses]);
    echo $OUTPUT->footer();
    exit;
}

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/io_example_builder:view', $context);
$canmanage = has_capability('local/io_example_builder:manage', $context);
$caninspect = has_capability('local/io_example_builder:review', $context);
$preview = ($canmanage || $caninspect) && optional_param('preview', 0, PARAM_BOOL);
$teacherview = ($canmanage || $caninspect) && !$preview;
$service = new testcase_service();

$questionkey = optional_param('question', '', PARAM_RAW_TRIMMED);
$quizfilter = optional_param('quiz', 0, PARAM_INT);
$attemptid = optional_param('attempt', 0, PARAM_INT);
$runid = optional_param('result', 0, PARAM_INT);
$showlibrary = optional_param('library', 0, PARAM_BOOL);
$librarypage = min(1000, max(0, optional_param('page', 0, PARAM_INT)));
$viewquiz = get_fast_modinfo($course);
$questions = [];
$quizsettings = [];
$quizaccess = [];
$quizsupported = [];
$questionpolicies = [];
foreach (context_service::questions_for_course($courseid) as $question) {
    $quizid = (int) $question->quizid;
    $cm = $viewquiz->get_instances_of('quiz')[$quizid] ?? null;
    if (!$cm || !$cm->uservisible) {
        continue;
    }
    $modulecontext = context_module::instance($cm->id);
    if (
        !has_capability('local/io_example_builder:view', $modulecontext) ||
            !execution_service::supports_type((string) $question->coderunnertype)
    ) {
        continue;
    }
    $quizsettings[$quizid] ??= $service->quiz_settings($quizid);
    if ($teacherview || $preview) {
        if (
            !has_capability('local/io_example_builder:manage', $modulecontext) &&
                !has_capability('local/io_example_builder:review', $modulecontext)
        ) {
            continue;
        }
        $quizsupported[$quizid] ??= practice_access::supported(
            $DB->get_record('quiz', ['id' => $quizid], '*', MUST_EXIST),
            $cm
        );
        if (!$quizsupported[$quizid]) {
            continue;
        }
    } else {
        if (empty($quizsettings[$quizid]['enabled'])) {
            continue;
        }
        if (!array_key_exists($quizid, $quizaccess)) {
            $quizaccess[$quizid] = practice_access::student_quiz($cm, (int) $USER->id);
        }
        if (!$quizaccess[$quizid]) {
            continue;
        }
        $questionpolicies[$quizid] ??= $DB->get_records(
            'local_io_example_builder_policies',
            ['quiz_id' => $quizid],
            '',
            'question_id, input_mode'
        );
        if (($questionpolicies[$quizid][$question->questionid]->input_mode ?? '') !== 'stdin') {
            continue;
        }
    }
    $questions[$quizid . ':' . $question->questionid] = $question;
}

if ($questionkey === '') {
    foreach ($questions as $key => $question) {
        if (!$quizfilter || (int) $question->quizid === $quizfilter) {
            $questionkey = $key;
            break;
        }
    }
}
$selected = $questions[$questionkey] ?? null;
if ($questionkey !== '' && !$selected) {
    throw new moodle_exception('invalidcontext', $plugin);
}

$params = ['course' => $courseid];
if ($selected) {
    $params['question'] = $questionkey;
}
if ($preview) {
    $params['preview'] = 1;
}
if ($attemptid) {
    $params['attempt'] = $attemptid;
}
$url = new moodle_url($dashboard, $params);
$title = get_string('nav_testcase_bank', $plugin);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname) . ' — ' . $title);

$data = [
    'dashboard' => true,
    'course_id' => $courseid,
    'home_url' => (new moodle_url($dashboard))->out(false),
    'base_url' => $url->out(false),
    'preview' => $preview,
    'preview_url' => (new moodle_url($dashboard, $params + ['preview' => 1]))->out(false),
    'exit_preview_url' => (new moodle_url($dashboard, array_diff_key($params, ['preview' => 1])))->out(false),
    'teacher' => $teacherview,
    'student' => !$teacherview,
    'show_library' => $showlibrary,
    'question_options' => [],
    'has_question' => (bool) $selected,
    'sesskey' => sesskey(),
];
foreach ($questions as $key => $question) {
    $data['question_options'][] = [
        'value' => $key,
        'label' => format_string($question->quizname) . ' — ' . format_string($question->questionname),
        'selected' => $key === $questionkey,
    ];
}

if ($selected) {
    $quizid = (int) $selected->quizid;
    $questionid = (int) $selected->questionid;
    $settings = $quizsettings[$quizid];
    $cm = $viewquiz->get_instances_of('quiz')[$quizid];
    require_login($course, false, $cm);
    $quizcontext = context_module::instance($cm->id);
    require_capability('local/io_example_builder:view', $quizcontext);
    $canmanage = has_capability('local/io_example_builder:manage', $quizcontext);
    $caninspect = has_capability('local/io_example_builder:review', $quizcontext);
    $showsharedoutput = !empty($settings['show_shared_output']);
    $data['show_shared_output'] = $showsharedoutput;
    $data['question_name'] = format_string($selected->questionname);
    $data['policy_url'] = $canmanage
        ? (new moodle_url('/local/io_example_builder/policy.php', [
            'course' => $courseid,
            'question' => $questionkey,
        ]))->out(false)
        : '';
    $data['back_to_quiz'] = (new moodle_url('/mod/quiz/view.php', ['id' => $cm->id]))->out(false);
    $data['library_url'] = (new moodle_url($url, ['library' => 1]))->out(false);
    require_once($CFG->libdir . '/questionlib.php');
    $questiontext = question_rewrite_question_preview_urls(
        (string) $selected->questiontext,
        $questionid,
        (int) $selected->questioncontextid,
        'question',
        'questiontext',
        $questionid,
        $quizcontext->id,
        'local_io_example_builder'
    );
    $data['question_text'] = format_text($questiontext, $selected->questiontextformat, ['context' => $quizcontext]);

    $limit = 20;
    if ($teacherview && ($caninspect || $canmanage)) {
        $userfieldsapi = \core_user\fields::for_name();
        $namefields = $userfieldsapi->get_sql('u', false, '', '', false)->selects;
        $data['teacher_examples'] = array_values($DB->get_records_sql(
            "SELECT c.id, c.status, r.input_raw, r.predicted_output, c.purpose, r.ai_tool, r.ai_other, r.ai_session,
                    {$namefields}
               FROM {local_io_example_builder_contributions} c
               JOIN {local_io_example_builder_runs} r ON r.id = c.run_id
               JOIN {user} u ON u.id = c.user_id
              WHERE c.course_id = ? AND c.quiz_id = ? AND c.question_id = ? AND r.execution_version = ?
           ORDER BY c.id DESC",
            [$courseid, $quizid, $questionid, execution_service::EXECUTION_VERSION],
            $librarypage * $limit,
            $limit + 1
        ));
        $hasnext = count($data['teacher_examples']) > $limit;
        if ($hasnext) {
            array_pop($data['teacher_examples']);
        }
        foreach ($data['teacher_examples'] as $example) {
            $example->author = fullname($example);
            $example->status_label = get_string('status_' . $example->status, $plugin);
            $example->ai_tool_label = $example->ai_tool ? get_string('mvp_ai_' . $example->ai_tool, $plugin) : '';
            $example->has_ai_session = (string) $example->ai_session !== '';
            $example->has_empty_input = (string) $example->input_raw === '';
            $example->has_empty_output = (string) $example->predicted_output === '';
        }
        $data['has_teacher_examples'] = !empty($data['teacher_examples']);
    } else if ($showlibrary) {
        $examples = $service->shared_examples($courseid, $quizid, $questionid, $showsharedoutput, $librarypage, $limit);
        $hasnext = count($examples) > $limit;
        if ($hasnext) {
            array_pop($examples);
        }
        foreach ($examples as $example) {
            $example->has_empty_input = (string) $example->input_raw === '';
            $example->has_empty_output = $showsharedoutput && (string) $example->oracle_output === '';
        }
        $data['shared_examples'] = $examples;
        $data['has_shared_examples'] = !empty($examples);
    }

    if ($teacherview || $showlibrary) {
        $navparams = $showlibrary ? ['library' => 1] : [];
        if ($librarypage > 0) {
            $data['previous_url'] = (new moodle_url($url, $navparams + ['page' => $librarypage - 1]))->out(false);
        }
        if (!empty($hasnext)) {
            $data['next_url'] = (new moodle_url($url, $navparams + ['page' => $librarypage + 1]))->out(false);
        }
    }

    if (!$teacherview && !$showlibrary) {
        $canrun = !$preview && has_capability('local/io_example_builder:run', $quizcontext);
        $cancontribute = !$preview && has_capability('local/io_example_builder:contribute', $quizcontext);
        $data['can_run'] = $canrun;
        $data['readonly'] = !$canrun;
        $data['input_hint'] = get_string('mvp_input_stdin', $plugin);
        $form = [];
        if ($attemptid) {
            $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'quiz' => $quizid, 'userid' => $USER->id]);
            if ($attempt && $attempt->state !== 'abandoned') {
                $path = $attempt->state === 'finished' ? '/mod/quiz/review.php' : '/mod/quiz/attempt.php';
                $data['back_to_quiz'] = (new moodle_url($path, ['attempt' => $attemptid, 'cmid' => $cm->id]))->out(false);
            }
        }

        if (data_submitted()) {
            $action = required_param('action', PARAM_ALPHAEXT);
            try {
                if ($action === 'run' && $canrun) {
                    $form = [
                        'input_raw' => required_param('test_input', PARAM_RAW),
                        'predicted_output' => required_param('predicted_output', PARAM_RAW),
                        'purpose' => optional_param('purpose', '', PARAM_TEXT),
                        'ai_tool' => optional_param('ai_tool', '', PARAM_ALPHA),
                        'ai_other' => optional_param('ai_other', '', PARAM_TEXT),
                        'empty_input' => (bool) optional_param('empty_input', 0, PARAM_BOOL),
                        'empty_output' => (bool) optional_param('empty_output', 0, PARAM_BOOL),
                    ];
                    if (
                        ($form['input_raw'] === '') !== $form['empty_input'] ||
                            ($form['predicted_output'] === '') !== $form['empty_output']
                    ) {
                        throw new moodle_exception('mvp_confirmempty', $plugin);
                    }

                    $aisession = in_array($form['ai_tool'], ['gemini', 'chatgpt', 'claude', 'other'], true) ?
                        ai_session_upload::read($_FILES['ai_session_file'] ?? []) : '';
                    $quiz = $quizaccess[$quizid];
                    $runid = $service->create_run(
                        $courseid,
                        $quiz,
                        $selected,
                        (int) $USER->id,
                        $form['input_raw'],
                        $form['predicted_output'],
                        $form['purpose'],
                        $form['ai_tool'],
                        $form['ai_other'],
                        $aisession
                    );
                    redirect(new moodle_url($url, ['result' => $runid], 'io-feedback'));
                }
                if ($action === 'contribute' && $cancontribute) {
                    $runid = required_param('run_id', PARAM_INT);
                    $status = $service->submit_contribution($runid, (int) $USER->id, $courseid, $quizid, $questionid);
                    if (in_array($status, ['approved', 'duplicate'], true)) {
                        redirect(
                            new moodle_url($url, ['result' => $runid], 'io-feedback'),
                            get_string($status === 'duplicate' ? 'mvp_duplicate' : 'mvp_published', $plugin),
                            null,
                            \core\output\notification::NOTIFY_SUCCESS
                        );
                    }
                    throw new moodle_exception('mvp_checkagain', $plugin);
                }
                throw new moodle_exception('invalidcontext', $plugin);
            } catch (moodle_exception $e) {
                $data['form_error'] = $e->getMessage();
            } catch (Throwable $e) {
                debugging('I/O Example Builder request failed: ' . get_class($e), DEBUG_DEVELOPER);
                $data['form_error'] = get_string('unexpectederror', $plugin);
            }
        }

        if ($runid && !$preview) {
            $run = $DB->get_record('local_io_example_builder_runs', [
                'id' => $runid,
                'user_id' => $USER->id,
                'course_id' => $courseid,
                'quiz_id' => $quizid,
                'question_id' => $questionid,
                'execution_version' => execution_service::EXECUTION_VERSION,
            ], 'id, input_raw, predicted_output, purpose, ai_tool, ai_other, oracle_outcome, oracle_output', MUST_EXIST);
            if (empty($data['form_error']) || ($action ?? '') !== 'run') {
                $form = (array) $run;
                $form['empty_input'] = $run->ai_tool && (string) $run->input_raw === '';
                $form['empty_output'] = $run->ai_tool && (string) $run->predicted_output === '';
            }

            $match = testcase_service::matches_reference(
                $run->oracle_outcome,
                (string) $run->predicted_output,
                (string) $run->oracle_output
            );
            $showreference = !empty($settings['show_oracle_output']) && $run->oracle_outcome === 'success';
            $submitted = $DB->record_exists('local_io_example_builder_contributions', ['run_id' => $runid]);
            $data['feedback'] = [
                'run_id' => $runid,
                'message' => get_string(
                    $run->oracle_outcome !== 'success' ? 'mvp_reference_error' : ($match ? 'mvp_match' : 'mvp_mismatch'),
                    $plugin
                ),
                'type' => $match ? 'success' : 'warning',
                'can_publish' => $cancontribute && $match && !$submitted && !empty($run->ai_tool),
                'show_reference' => $showreference,
                'reference_output' => $showreference ? $run->oracle_output : null,
                'reference_empty' => $showreference && (string) $run->oracle_output === '',
            ];
        }
        $data['form'] = $form;
        $data['ai_options'] = [];
        foreach (['none', 'gemini', 'chatgpt', 'claude', 'other'] as $tool) {
            $data['ai_options'][] = [
                'value' => $tool,
                'label' => get_string('mvp_ai_' . $tool, $plugin),
                'selected' => ($form['ai_tool'] ?? '') === $tool,
            ];
        }

        if (!$preview) {
            $data['history'] = array_values($DB->get_records_sql(
                "SELECT r.id, r.timecreated, c.status
                   FROM {local_io_example_builder_runs} r
              LEFT JOIN {local_io_example_builder_contributions} c ON c.run_id = r.id
                  WHERE r.course_id = ? AND r.quiz_id = ? AND r.question_id = ? AND r.user_id = ? AND r.execution_version = ?
               ORDER BY r.id DESC",
                [$courseid, $quizid, $questionid, $USER->id, execution_service::EXECUTION_VERSION],
                0,
                10
            ));
            $data['has_history'] = !empty($data['history']);
            foreach ($data['history'] as $entry) {
                $entry->date = userdate($entry->timecreated);
                $entry->url = (new moodle_url($url, ['result' => $entry->id], 'io-feedback'))->out(false);
                $entry->status_label = $entry->status ? get_string('status_' . $entry->status, $plugin) : '';
            }
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_io_example_builder/dashboard', $data);
echo $OUTPUT->footer();
