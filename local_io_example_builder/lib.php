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
 * Plugin callbacks and configuration helpers.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
/**
 * Add the testcase exchange link to course navigation.
 *
 * @param navigation_node $parentnode Course navigation node.
 * @param stdClass $course Current course.
 * @param context_course $context Course context.
 */
function local_io_example_builder_extend_navigation_course(navigation_node $parentnode, stdClass $course, context_course $context) {
    // Hide the link from guests and logged-out users.
    if (!isloggedin() || isguestuser()) {
        return;
    }

    // Respect the course-level view capability.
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
 * Add contextual testcase links to Quiz navigation.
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
    $context = context_course::instance($cm->course);
    if (!has_capability('local/io_example_builder:view', $context)) {
        return;
    }

    $url = new moodle_url('/local/io_example_builder/index.php', ['course' => $cm->course]);
    $label = get_string('nav_testcase_bank', 'local_io_example_builder');
    if (has_capability('local/io_example_builder:manage', $context)) {
        $questions = \local_io_example_builder\context_service::questions_for_course($cm->course);
        foreach ($questions as $question) {
            if ((int) $question->quizid === (int) $cm->instance) {
                $url = new moodle_url('/local/io_example_builder/policy.php', [
                    'course' => $cm->course,
                    'question' => $question->quizid . ':' . $question->questionid,
                ]);
                break;
            }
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
 * Note: Quiz settings toggle is managed centrally by quizaccess_io_example_builder (Quiz Access Rule)
 * to comply with standard Moodle architecture and prevent duplicate form fields.
 */

/**
 * Show contribution links in an enabled practice quiz.
 *
 * @return string HTML displayed before the page footer.
 */
function local_io_example_builder_before_footer(): string {
    global $PAGE, $USER;

    if (!isloggedin() || isguestuser()) {
        return '';
    }
    try {
        $cm = $PAGE->cm;
    } catch (Throwable $e) {
        return '';
    }
    if (!$cm || $cm->modname !== 'quiz') {
        return '';
    }
    if (
        !in_array($PAGE->pagetype, [
        'mod-quiz-attempt',
        'mod-quiz-summary',
        'mod-quiz-view',
        'mod-quiz-review',
        ], true)
    ) {
        return '';
    }

    $coursecontext = context_course::instance($cm->course);
    if (!has_capability('local/io_example_builder:contribute', $coursecontext)) {
        return '';
    }

    $service = new \local_io_example_builder\testcase_service();
    if (empty($service->quiz_settings((int) $cm->instance)['enabled'])) {
        return '';
    }
    if (!\local_io_example_builder\practice_access::student_quiz($cm, (int) $USER->id)) {
        return '';
    }

    $links = [];
    $questions = \local_io_example_builder\context_service::questions_for_course((int) $cm->course);
    foreach ($questions as $question) {
        if (
            (int) $question->quizid !== (int) $cm->instance ||
                !\local_io_example_builder\execution_service::supports_type((string) $question->coderunnertype) ||
                ($service->question_policy((int) $cm->instance, (int) $question->questionid)['input_mode'] ?? '') !== 'stdin'
        ) {
            continue;
        }
        $url = new moodle_url('/local/io_example_builder/index.php', [
            'course' => $cm->course,
            'question' => $question->quizid . ':' . $question->questionid,
        ]);
        $links[] = html_writer::link(
            $url,
            get_string('contributetestcaseafterquiz', 'local_io_example_builder') . ': ' . s($question->questionname),
            ['class' => 'btn btn-primary mr-2 mb-2']
        );
    }
    if (!$links) {
        return '';
    }

    $content = html_writer::tag(
        'p',
        get_string('contributetestcaseafterquizintro', 'local_io_example_builder'),
        ['class' => 'mb-2']
    );
    $content .= implode('', $links);
    return html_writer::div($content, 'card card-body mt-4 mb-4');
}
