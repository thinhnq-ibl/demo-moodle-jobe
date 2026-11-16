<?php
// Isolated, additive fixture for the recorded defense demo. No existing rows are deleted.
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/questionlib.php');

$tag = date('Ymd_His');
$teacher = $DB->get_record('user', ['username' => 'teacher1'], '*', MUST_EXIST);
$student = $DB->get_record('user', ['username' => 'student1'], '*', MUST_EXIST);
$course = create_course((object)[
    'fullname' => 'Thực hành thiết kế testcase', 'shortname' => 'TCE-V1-' . $tag,
    'category' => 1, 'format' => 'topics', 'numsections' => 1, 'visible' => 1,
    'summary' => '<p>Kiểm tra số nguyên tố · Dự đoán · Giải thích · Phản hồi</p>',
    'summaryformat' => FORMAT_HTML,
]);
$manual = current(array_filter(enrol_get_instances($course->id, true), fn($i) => $i->enrol === 'manual'));
if (!$manual) { throw new coding_exception('Missing manual enrolment'); }
$enrol = enrol_get_plugin('manual');
foreach ([[$teacher, 'editingteacher'], [$student, 'student']] as [$user, $role]) {
    $enrol->enrol_user($manual, $user->id, $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST));
}
$context = context_course::instance($course->id);
$defaultcategory = question_make_default_categories([$context]);
$categoryid = $DB->insert_record('question_categories', (object)[
    'name' => 'Bài tập kiểm thử', 'contextid' => $context->id,
    'info' => '', 'infoformat' => FORMAT_HTML, 'stamp' => make_unique_id_code(),
    'parent' => $defaultcategory->parent, 'sortorder' => 1,
]);
$question = clone $DB->get_record('question', ['id' => 119], '*', MUST_EXIST);
unset($question->id);
$question->name = 'Kiểm tra số nguyên tố';
$question->questiontext = '<p>Viết hàm <code>is_prime(n)</code> trả về <code>True</code> nếu n là số nguyên tố, ngược lại trả về <code>False</code>.</p><p>Đầu vào n là một số nguyên bất kỳ. Số nguyên tố là số nguyên lớn hơn 1, có đúng hai ước dương là 1 và chính nó.</p>';
$question->stamp = make_unique_id_code();
$question->timecreated = $question->timemodified = time();
$question->createdby = $question->modifiedby = $teacher->id;
$questionid = $DB->insert_record('question', $question);
$entryid = $DB->insert_record('question_bank_entries', (object)[
    'questioncategoryid' => $categoryid, 'idnumber' => 'TCE-V1-' . $tag, 'ownerid' => $teacher->id,
]);
$DB->insert_record('question_versions', (object)[
    'questionbankentryid' => $entryid, 'version' => 1, 'questionid' => $questionid, 'status' => 'ready',
]);
$options = clone $DB->get_record('question_coderunner_options', ['questionid' => 119], '*', MUST_EXIST);
unset($options->id);
$options->questionid = $questionid;
$options->answer = "def is_prime(n):\n    if n <= 1:\n        return False\n    for i in range(2, int(n ** 0.5) + 1):\n        if n % i == 0:\n            return False\n    return True";
$options->answerpreload = $options->answer;
$options->validateonsave = 0;
$DB->insert_record('question_coderunner_options', $options);
foreach ($DB->get_records('question_coderunner_tests', ['questionid' => 119]) as $test) {
    unset($test->id); $test->questionid = $questionid;
    $DB->insert_record('question_coderunner_tests', $test);
}
$quiz = clone $DB->get_record('quiz', ['id' => 2], '*', MUST_EXIST);
unset($quiz->id);
$quiz->course = $course->id;
$quiz->name = 'Bài thực hành: Thiết kế testcase';
$quiz->intro = '<p>Đọc đề, dự đoán kết quả và giải thích lý do chọn testcase.</p>';
$quiz->timeopen = $quiz->timeclose = 0;
$quiz->timecreated = $quiz->timemodified = time();
$quiz->preferredbehaviour = 'adaptive';
$quiz->attempts = 0; $quiz->grade = 1; $quiz->sumgrades = 0;
$quizid = $DB->insert_record('quiz', $quiz);
$quiz->id = $quizid;
$DB->insert_record('quiz_sections', (object)[
    'quizid' => $quizid, 'firstslot' => 1, 'heading' => '', 'shufflequestions' => 0,
]);
$moduleid = $DB->get_field('modules', 'id', ['name' => 'quiz'], MUST_EXIST);
$cmid = add_course_module((object)[
    'course' => $course->id, 'module' => $moduleid, 'instance' => $quizid,
    'section' => 1, 'added' => time(), 'visible' => 1,
]);
course_add_cm_to_section($course, $cmid, 1);
context_module::instance($cmid);
quiz_add_quiz_question($questionid, $quiz);
quiz_update_sumgrades($quiz);
$service = new \local_testcase_exchange\testcase_service();
$service->save_quiz_settings($quizid, $teacher->id, [
    'enabled' => 1, 'review_mode' => 'teacher', 'reward_policy' => 'none',
    'show_oracle_output' => 0, 'leaderboard_enabled' => 0,
    'max_runs_per_minute' => 30, 'max_input_bytes' => 8192,
]);
$DB->set_field('local_tce_quiz_settings', 'is_enabled', 1, ['quiz_id' => $quizid]);
$service->save_question_policy($quizid, $questionid, $teacher->id, [
    'input_mode' => 'testcode', 'testcode_template' => '', 'normalization_mode' => 'trim',
    'categories' => 'normal,boundary,empty,invalid,large,branch,other',
]);
rebuild_course_cache($course->id, true);
echo json_encode([
    'courseId' => (int)$course->id, 'quizId' => (int)$quizid, 'quizCmId' => (int)$cmid,
    'questionId' => (int)$questionid, 'questionValue' => $quizid . ':' . $questionid,
    'teacherId' => (int)$teacher->id, 'studentId' => (int)$student->id,
    'courseName' => $course->fullname, 'quizName' => $quiz->name,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
