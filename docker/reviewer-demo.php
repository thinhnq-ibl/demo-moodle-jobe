<?php
// Bootstrap an isolated reviewer site, or export and verify its sample course.
define('CLI_SCRIPT', true);

require '/var/www/html/config.php';
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use local_io_example_builder\execution_service;
use local_io_example_builder\testcase_service;
use mod_quiz\quiz_settings;

const DEMO_SHORTNAME = 'IOEB-DEMO';
const DEMO_IDNUMBER = 'io-example-builder-reviewer-demo';
const DEMO_QUIZ = 'I/O Example Builder practice quiz';

[$options, $unknown] = cli_get_params(['backup' => '', 'verify' => false]);
if ($unknown || ($options['backup'] && $options['verify'])) {
    cli_error('Usage: reviewer-demo.php [--backup=/path/course-nu.mbz | --verify]');
}

\core\session\manager::set_user(get_admin());
$course = $DB->get_record('course', ['shortname' => DEMO_SHORTNAME]);
$service = new testcase_service();

if ($options['backup'] || $options['verify']) {
    if (!$course) {
        cli_error('The reviewer course could not be found.');
    }
    if ($options['backup']) {
        export_course((int) $course->id, $options['backup']);
    } else {
        $quiz = $DB->get_record('quiz', ['course' => $course->id, 'name' => DEMO_QUIZ], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
        $questions = \local_io_example_builder\context_service::questions_for_quiz((int) $course->id, (int) $quiz->id);
        $question = reset($questions);
        if (
            count($questions) !== 1 ||
            !\local_io_example_builder\practice_access::supported($quiz, $cm) ||
            empty($service->quiz_settings((int) $quiz->id)['enabled'])
        ) {
            cli_error('The sample quiz or its Builder settings are missing.');
        }
        $policy = $service->question_policy((int) $quiz->id, (int) $question->questionid);
        $reference = execution_service::resolve_context((int) $question->questionid, $policy);
        $result = execution_service::run_reference($reference, '7');
        if ($result['outcome'] !== 'success' || trim($result['output']) !== '14') {
            cli_error('The sample question did not return 14 on the Builder Jobe.');
        }
        mtrace('Verified quiz, restored question policy and reference execution.');
    }
    exit(0);
}

$password = getenv('MOODLE_DEMO_PASSWORD');
if (!$password) {
    cli_error('Set MOODLE_DEMO_PASSWORD before provisioning reviewer accounts.');
}

$generator = new testing_data_generator();
$transaction = $DB->start_delegated_transaction();
try {
    if (!$course) {
        $course = $generator->create_course([
            'fullname' => 'I/O Example Builder reviewer demo',
            'shortname' => DEMO_SHORTNAME,
            'idnumber' => DEMO_IDNUMBER,
            'numsections' => 1,
        ]);
        create_practice_quiz($generator, $course, $service);
    } else if ($course->idnumber !== DEMO_IDNUMBER) {
        throw new RuntimeException('The demo course short name already belongs to another course.');
    }
    enrol_reviewers($generator, (int) $course->id, $password);
    $transaction->allow_commit();
} catch (Throwable $error) {
    $transaction->rollback($error);
}
mtrace('Reviewer course ready at ' . (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false));

function create_practice_quiz(testing_data_generator $generator, stdClass $course, testcase_service $service): void {
    global $USER;

    $quiz = $generator->create_module('quiz', [
        'course' => $course->id,
        'name' => DEMO_QUIZ,
        'section' => 1,
        'grade' => 0,
        'timelimit' => 0,
        'groupmode' => NOGROUPS,
        'preferredbehaviour' => 'adaptive_adapted_for_coderunner',
    ]);
    $context = context_module::instance($quiz->cmid);
    $category = question_get_default_category($context->id, true);

    $import = new qformat_xml();
    $import->setCategory($category);
    $import->setCourse($course);
    $import->setFilename(__DIR__ . '/double-integer.xml');
    $import->setStoponerror(true);
    $import->set_display_progress(false);
    if (!$import->importpreprocess() || !$import->importprocess() || !$import->importpostprocess()) {
        throw new RuntimeException('Could not import the sample CodeRunner question.');
    }
    if (count($import->questionids) !== 1) {
        throw new RuntimeException('Expected exactly one sample CodeRunner question.');
    }
    $questionid = (int) reset($import->questionids);
    quiz_add_quiz_question($questionid, $quiz);
    quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();

    $service->save_quiz_settings((int) $quiz->id, (int) $USER->id, [
        'enabled' => true,
        'show_oracle_output' => true,
        'show_shared_output' => true,
    ]);
    $service->save_question_policy((int) $quiz->id, $questionid, (int) $USER->id, [
        'input_mode' => 'stdin',
        'normalization_mode' => 'trim',
    ]);
}

function enrol_reviewers(testing_data_generator $generator, int $courseid, string $password): void {
    global $CFG, $DB;

    foreach ([
        'reviewer_teacher' => ['Teacher', 'editingteacher'],
        'reviewer_student1' => ['Student One', 'student'],
        'reviewer_student2' => ['Student Two', 'student'],
    ] as $username => [$firstname, $role]) {
        $identity = ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id, 'deleted' => 0];
        $user = $DB->get_record('user', $identity);
        if (!$user) {
            $user = $generator->create_user($identity + [
                'firstname' => $firstname,
                'lastname' => 'Demo',
                'email' => $username . '@example.invalid',
                'idnumber' => DEMO_IDNUMBER,
                'password' => $password,
            ]);
        } else if ($user->idnumber !== DEMO_IDNUMBER) {
            throw new RuntimeException("The demo username {$username} already belongs to another account.");
        }
        if (!$generator->enrol_user($user->id, $courseid, $role)) {
            throw new RuntimeException("Could not enrol {$username} using manual enrolment.");
        }
    }
}

function export_course(int $courseid, string $destination): void {
    global $CFG, $USER;

    require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
    $backup = new backup_controller(
        backup::TYPE_1COURSE,
        $courseid,
        backup::FORMAT_MOODLE,
        backup::INTERACTIVE_YES,
        backup::MODE_GENERAL,
        $USER->id,
    );
    try {
        $backup->get_plan()->get_setting('users')->set_value(false);
        $backup->get_plan()->get_setting('filename')->set_value(basename($destination));
        $backup->finish_ui();
        $backup->execute_plan();

        $file = $backup->get_results()['backup_destination'];
        if (!$file || !$file->copy_content_to($destination)) {
            throw new RuntimeException("Could not write course backup to {$destination}.");
        }
        $file->delete();
    } finally {
        $backup->destroy();
    }
    mtrace("Saved reviewer course without users to {$destination}.");
}
