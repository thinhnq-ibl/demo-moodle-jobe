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

namespace local_io_example_builder;

use context_course;
use core\hook\output\before_footer_html_generation;
use html_writer;
use moodle_url;

/**
 * Output hook callbacks.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Add the practice Quiz contribution call to action before the page footer.
     *
     * @param before_footer_html_generation $hook Footer generation hook.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        $html = self::render_quiz_cta();
        if ($html !== '') {
            $hook->add_html($html);
        }
    }

    /**
     * Build contribution links in an enabled practice Quiz.
     *
     * @return string HTML displayed before the page footer.
     */
    private static function render_quiz_cta(): string {
        global $PAGE, $USER;

        if (!isloggedin() || isguestuser()) {
            return '';
        }
        try {
            $cm = $PAGE->cm;
        } catch (\Throwable $e) {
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

        $service = new testcase_service();
        if (empty($service->quiz_settings((int) $cm->instance)['enabled'])) {
            return '';
        }
        if (!practice_access::student_quiz($cm, (int) $USER->id)) {
            return '';
        }

        $links = [];
        $questions = context_service::questions_for_course((int) $cm->course);
        foreach ($questions as $question) {
            if (
                (int) $question->quizid !== (int) $cm->instance ||
                    !execution_service::supports_type((string) $question->coderunnertype) ||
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
                ['class' => 'btn btn-primary me-2 mb-2']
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
}
