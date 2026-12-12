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
 * Plugin navigation callbacks.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the I/O Example Builder link to course navigation.
 *
 * @param navigation_node $parentnode Course navigation node.
 * @param stdClass $course Current course.
 * @param context_course $context Course context.
 */
function local_io_example_builder_extend_navigation_course(navigation_node $parentnode, stdClass $course, context_course $context) {
    if (!isloggedin() || isguestuser()) {
        return;
    }

    if (!has_capability('local/io_example_builder:view', $context)) {
        return;
    }

    $url = new moodle_url('/local/io_example_builder/index.php', ['course' => $course->id]);
    $node = navigation_node::create(
        get_string('nav_testcase_bank', 'local_io_example_builder'),
        $url,
        navigation_node::TYPE_CUSTOM,
        null,
        'io_example_builder_node',
        new pix_icon('i/report', '')
    );

    $node->showinflatnavigation = true;
    $parentnode->add_node($node);
}

/**
 * Add contextual links to course and Quiz settings navigation.
 *
 * @param settings_navigation $navigation Settings navigation.
 * @param context $context Current page context.
 */
function local_io_example_builder_extend_settings_navigation(settings_navigation $navigation, context $context): void {
    if (!isloggedin() || isguestuser()) {
        return;
    }

    if ($context->contextlevel === CONTEXT_COURSE) {
        if (!has_capability('local/io_example_builder:view', $context)) {
            return;
        }
        $courseadmin = $navigation->get('courseadmin');
        if ($courseadmin) {
            $bankurl = new moodle_url('/local/io_example_builder/index.php', ['course' => $context->instanceid]);
            $courseadmin->add(
                get_string('nav_testcase_bank', 'local_io_example_builder'),
                $bankurl,
                navigation_node::TYPE_SETTING,
                null,
                'io_example_builder_course_bank',
                new pix_icon('i/report', '')
            );
        }
        return;
    }

    if ($context->contextlevel !== CONTEXT_MODULE) {
        return;
    }

    $cm = get_coursemodule_from_id('', $context->instanceid, 0, false, IGNORE_MISSING);
    if (!$cm || $cm->modname !== 'quiz') {
        return;
    }
    if (!has_capability('local/io_example_builder:view', $context)) {
        return;
    }

    $url = new moodle_url('/local/io_example_builder/index.php', ['course' => $cm->course, 'quiz' => $cm->instance]);
    $label = get_string('nav_testcase_bank', 'local_io_example_builder');
    if (has_capability('local/io_example_builder:manage', $context)) {
        $questions = \local_io_example_builder\context_service::questions_for_quiz((int) $cm->course, (int) $cm->instance);
        if ($questions) {
            $first = reset($questions);
            $url = new moodle_url('/local/io_example_builder/policy.php', [
                'course' => $cm->course,
                'question' => $first->quizid . ':' . $first->questionid,
            ]);
        }
        $label = get_string('configuretestcasecontributions', 'local_io_example_builder');
    }

    $navigation->add(
        $label,
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'io_example_builder_quiz',
        new pix_icon('i/report', '')
    );
}

/**
 * Serve question statement files rewritten via question_rewrite_question_preview_urls().
 *
 * @param context $previewcontext Quiz module context where the question is rendered.
 * @param int $questionid Question ID.
 * @param context $filecontext Context owning the question files.
 * @param string $filecomponent Component owning the question files.
 * @param string $filearea File area name.
 * @param array $args Remaining path segments.
 * @param bool $forcedownload Whether to force download.
 * @param array $options Additional file serving options.
 */
function local_io_example_builder_question_preview_pluginfile(
    $previewcontext,
    $questionid,
    $filecontext,
    $filecomponent,
    $filearea,
    $args,
    $forcedownload,
    $options = []
) {
    global $USER;

    if ($filecomponent !== 'question' || $filearea !== 'questiontext') {
        send_file_not_found();
    }
    if ($previewcontext->contextlevel !== CONTEXT_MODULE) {
        send_file_not_found();
    }

    [$context, $course, $cm] = get_context_info_array($previewcontext->id);
    if (!$cm || $cm->modname !== 'quiz') {
        send_file_not_found();
    }
    require_login($course, false, $cm);
    require_capability('local/io_example_builder:view', $context);

    $qid = (int) $questionid;
    try {
        $question = \local_io_example_builder\context_service::validate((int) $course->id, (int) $cm->instance, $qid);
    } catch (\moodle_exception $e) {
        send_file_not_found();
    }
    if ((int) $filecontext->id !== (int) $question->questioncontextid || (int) ($args[0] ?? 0) !== $qid) {
        send_file_not_found();
    }

    $canmanage = has_capability('local/io_example_builder:manage', $context);
    $canreview = has_capability('local/io_example_builder:review', $context);
    if (!$canmanage && !$canreview) {
        $service = new \local_io_example_builder\testcase_service();
        $enabled = !empty($service->quiz_settings((int) $cm->instance)['enabled']);
        $studentok = (bool) \local_io_example_builder\practice_access::student_quiz($cm, (int) $USER->id);
        $stdinok = ($service->question_policy((int) $cm->instance, $qid)['input_mode'] ?? '') === 'stdin';
        if (!$enabled || !$studentok || !$stdinok) {
            send_file_not_found();
        }
    }

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/{$filecontext->id}/{$filecomponent}/{$filearea}/{$relativepath}";
    $file = $fs->get_file_by_hash(sha1($fullpath));
    if (!$file || $file->is_directory()) {
        send_file_not_found();
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}
