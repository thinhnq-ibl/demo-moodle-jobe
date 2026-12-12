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
 * CLI tool to export student learning and testcase timeline.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognized] = cli_get_params([
    'help'         => false,
    'course'       => 0,
    'quiz'         => 0,
    'userid'       => 0,
    'username'     => '',
    'format'       => 'json',
    'include-code' => false,
    'out'          => '',
], [
    'h' => 'help',
    'c' => 'course',
    'q' => 'quiz',
    'u' => 'userid',
    'f' => 'format',
    'o' => 'out',
]);

if ($options['help']) {
    $help = <<<EOF
CLI tool to export student learning and testcase timeline.

Options:
-h, --help            Print this help.
-c, --course=ID       Filter by Course ID (optional).
-q, --quiz=ID         Filter by Quiz ID (optional).
-u, --userid=ID       Filter by Moodle User ID (optional).
    --username=STRING Filter by Moodle Username (optional).
-f, --format=FORMAT   Export format: 'json'.
    --include-code    Include source code snapshot, input, and output in JSON.
-o, --out=PATH        Output file path (default: stdout).

Examples:
  # Export the timeline of student1 in Course 6, Quiz 41 to JSON
  php local/io_example_builder/cli/export_student_timeline.php --username=student1 --course=6 --quiz=41 -o=/tmp/timeline.json

  # Export all students in Course 6 to JSON
  php local/io_example_builder/cli/export_student_timeline.php --course=6 --format=json -o=/tmp/course6.json
EOF;
    cli_writeln($help);
    exit(0);
}

$whereclauses = [];
$params = [];

if (!empty($options['course'])) {
    $whereclauses[] = 'tl.course_id = :courseid';
    $params['courseid'] = (int)$options['course'];
}
if (!empty($options['quiz'])) {
    $whereclauses[] = 'tl.quiz_id = :quizid';
    $params['quizid'] = (int)$options['quiz'];
}
if (!empty($options['userid'])) {
    $whereclauses[] = 'tl.user_id = :userid';
    $params['userid'] = (int)$options['userid'];
} else if (!empty($options['username'])) {
    $userrec = $DB->get_record('user', ['username' => trim($options['username'])]);
    if (!$userrec) {
        cli_error("User with username '{$options['username']}' not found.");
    }
    $whereclauses[] = 'tl.user_id = :userid';
    $params['userid'] = (int)$userrec->id;
}

$wheresql = !empty($whereclauses) ? ('WHERE ' . implode(' AND ', $whereclauses)) : '';

$sql = "
SELECT
    tl.event_time,
    tl.user_id,
    u.username,
    " . $DB->sql_fullname('u.firstname', 'u.lastname') . " AS fullname,
    tl.course_id,
    tl.quiz_id,
    tl.question_id,
    tl.event_type,
    tl.event_name,
    tl.code_version,
    tl.status,
    tl.rating,
    tl.comment,
    tl.details,
    tl.code_snapshot,
    tl.test_input,
    tl.test_output
FROM (
    -- 1. Playground test runs
    SELECT
        tr.timecreated AS event_time,
        tr.user_id,
        tr.course_id,
        tr.quiz_id,
        tr.question_id,
        'PLAYGROUND_TEST' AS event_type,
        'Chạy thử nghiệm (Contribute Zone)' AS event_name,
        COALESCE(scr.step_number, 1) AS code_version,
        tr.student_outcome AS status,
        " . $DB->sql_cast_char2int('NULL') . " AS rating,
        NULL AS comment,
        " . $DB->sql_concat(
            "'Mục đích: '",
            "COALESCE(tr.purpose, 'N/A')",
            "' | Phân loại: '",
            "COALESCE(tr.category, 'N/A')",
            "' | Kết quả SV: '",
            "tr.student_outcome",
            "' | Kết quả Oracle: '",
            "tr.oracle_outcome"
        ) . " AS details,
        tr.student_code_snapshot AS code_snapshot,
        tr.input_raw AS test_input,
        tr.student_run_output AS test_output
    FROM {local_io_example_builder_runs} tr
    LEFT JOIN {local_io_example_builder_revisions} scr ON tr.code_revision_id = scr.id

    UNION ALL

    -- 2. Testcase contributions
    SELECT
        tc.timecreated AS event_time,
        tc.user_id,
        tc.course_id,
        tc.quiz_id,
        tc.question_id,
        'TESTCASE_CONTRIBUTE' AS event_type,
        'Đề xuất đóng góp Testcase' AS event_name,
        NULL AS code_version,
        tc.status AS status,
        NULL AS rating,
        NULL AS comment,
        " . $DB->sql_concat(
            "'Testcase #' ",
            "tc.id",
            "' | Mục đích: '",
            "COALESCE(tc.purpose, 'N/A')",
            "' | Phân loại: '",
            "COALESCE(tc.category, 'N/A')"
        ) . " AS details,
        NULL AS code_snapshot,
        tc.input_normalized AS test_input,
        tc.oracle_output AS test_output
    FROM {local_io_example_builder_contributions} tc

    UNION ALL

    -- 3. Testcase reviews, accept/reject, rating & teacher comment
    SELECT
        cr.timecreated AS event_time,
        tc.user_id,
        tc.course_id,
        tc.quiz_id,
        tc.question_id,
        'TESTCASE_REVIEW' AS event_type,
        CASE
            WHEN cr.to_status = 'approved' AND cr.rating IS NOT NULL THEN 'Testcase được Duyệt & Chấm điểm'
            WHEN cr.to_status = 'approved' THEN 'Testcase được Duyệt (Accepted)'
            WHEN cr.to_status = 'rejected' THEN 'Testcase bị Từ chối (Rejected)'
            ELSE 'Thẩm định & Đánh giá Testcase'
        END AS event_name,
        NULL AS code_version,
        cr.to_status AS status,
        cr.rating AS rating,
        cr.review_note AS comment,
        " . $DB->sql_concat(
            "'Testcase #' ",
            "tc.id",
            "' ['",
            "cr.from_status",
            "' -> '",
            "cr.to_status",
            "']'",
            "CASE WHEN cr.rating IS NOT NULL THEN " . $DB->sql_concat("' | Đánh giá: '", "cr.rating", "' sao'") . " ELSE '' END",
            "CASE WHEN cr.review_note IS NOT NULL AND cr.review_note <> '' THEN "
            . $DB->sql_concat("' | Nhận xét GV: '", "cr.review_note") . " ELSE '' END"
        ) . " AS details,
        NULL AS code_snapshot,
        tc.input_normalized AS test_input,
        tc.oracle_output AS test_output
    FROM {local_io_example_builder_reviews} cr
    JOIN {local_io_example_builder_contributions} tc ON cr.contribution_id = tc.id

    UNION ALL

    -- 4. Testcase rewards
    SELECT
        COALESCE(trw.claimed_at, trw.timecreated) AS event_time,
        trw.receiver_user_id AS user_id,
        trw.course_id,
        trw.quiz_id,
        trw.question_id,
        'TESTCASE_REWARD' AS event_type,
        'Nhận testcase thưởng (Kho chung)' AS event_name,
        NULL AS code_version,
        CASE WHEN trw.is_claimed = 1 THEN 'claimed' ELSE 'unclaimed' END AS status,
        NULL AS rating,
        NULL AS comment,
        " . $DB->sql_concat(
            "'Nhận Testcase #' ",
            "COALESCE(trw.contribution_id, trw.seed_id, 0)",
            "' từ nguồn: '",
            "trw.reward_source",
            "CASE WHEN trw.is_claimed = 1 THEN ' (Đã mở khóa)' ELSE ' (Chưa mở khóa)' END"
        ) . " AS details,
        NULL AS code_snapshot,
        NULL AS test_input,
        NULL AS test_output
    FROM {local_io_example_builder_rewards} trw

    UNION ALL

    -- 5. Quiz submissions
    SELECT
        qa.timefinish AS event_time,
        qa.userid AS user_id,
        q.course AS course_id,
        qa.quiz AS quiz_id,
        0 AS question_id,
        'QUIZ_SUBMIT' AS event_type,
        'Nộp bài thi Quiz lấy điểm' AS event_name,
        NULL AS code_version,
        qa.state AS status,
        NULL AS rating,
        NULL AS comment,
        " . $DB->sql_concat(
            "'Lần nộp thi #' ",
            "qa.attempt",
            "' | Điểm đạt: '",
            "COALESCE(qa.sumgrades, 0)",
            "' / '",
            "q.sumgrades"
        ) . " AS details,
        NULL AS code_snapshot,
        NULL AS test_input,
        NULL AS test_output
    FROM {quiz_attempts} qa
    JOIN {quiz} q ON qa.quiz = q.id
    WHERE qa.timefinish > 0
) tl
JOIN {user} u ON tl.user_id = u.id
{$wheresql}
ORDER BY tl.event_time ASC
";

if (strtolower($options['format']) !== 'json') {
    cli_error('Only JSON export is supported.');
}

$records = $DB->get_recordset_sql($sql, $params);
$outputfile = (string) $options['out'];
$handle = $outputfile === '' ? STDOUT : fopen($outputfile, 'wb');
if (!$handle) {
    $records->close();
    cli_error('Could not open the export.');
}

$count = 0;
try {
    fwrite($handle, '[');
    foreach ($records as $record) {
        $row = (array) $record;
        if (!$options['include-code']) {
            unset($row['code_snapshot'], $row['test_input'], $row['test_output']);
        }
        $time = (int) ($row['event_time'] ?? 0);
        $row['event_time'] = $time ? date('Y-m-d H:i:s', $time) : '';
        $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        fwrite($handle, ($count++ ? ",\n" : "\n") . $line);
    }
    fwrite($handle, "\n]\n");
} finally {
    $records->close();
    if ($outputfile !== '') {
        fclose($handle);
    }
}
if ($outputfile !== '') {
    cli_writeln('Exported ' . $count . ' events to JSON.');
}
