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
 * Unit tests for quizaccess_io_example_builder.
 *
 * @package    quizaccess_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace quizaccess_io_example_builder;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/accessrule/io_example_builder/rule.php');

/**
 * Tests for quizaccess_io_example_builder rule settings and privacy provider.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_io_example_builder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(privacy\provider::class)]
final class rule_test extends \advanced_testcase {
    /**
     * Test save_settings, is_quiz_enabled, and delete_settings lifecycle.
     */
    public function test_quiz_settings_lifecycle(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $course->id, 'grade' => 0, 'timelimit' => 0]);

        $quiz->coursemodule = $quiz->cmid;
        $quiz->enable_io_example_builder = 1;
        \quizaccess_io_example_builder::save_settings($quiz);
        self::assertTrue(\quizaccess_io_example_builder::is_quiz_enabled((int) $quiz->id));

        // Graded quiz cannot be enabled.
        $DB->set_field('quiz', 'grade', 10, ['id' => $quiz->id]);
        \quizaccess_io_example_builder::save_settings($quiz);
        self::assertFalse(\quizaccess_io_example_builder::is_quiz_enabled((int) $quiz->id));

        // Populate extra dependent tables and confirm delete_settings cleans all tables for this quiz.
        $service = new \local_io_example_builder\testcase_service();
        $service->save_question_policy((int) $quiz->id, 101, 2, ['input_mode' => 'stdin', 'normalization_mode' => 'raw']);
        $now = time();
        $runid = $DB->insert_record('local_io_example_builder_runs', (object) [
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => 2,
            'input_raw' => '5',
            'input_normalized' => '5',
            'input_fingerprint' => str_repeat('a', 64),
            'input_raw_hash' => str_repeat('b', 64),
            'predicted_output' => '5',
            'oracle_output' => '5',
            'oracle_outcome' => 'success',
            'purpose' => 'Rule',
            'ai_tool' => 'none',
            'ai_other' => '',
            'ai_session' => '',
            'question_version' => 1,
            'oracle_version_hash' => str_repeat('c', 64),
            'execution_version' => 1,
            'timecreated' => $now,
        ]);
        $cid = $DB->insert_record('local_io_example_builder_contributions', (object) [
            'run_id' => $runid,
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => 2,
            'input_normalized' => '5',
            'input_fingerprint' => str_repeat('a', 64),
            'oracle_output' => '5',
            'purpose' => 'Rule',
            'status' => 'approved',
            'duplicate_of' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $DB->insert_record('local_io_example_builder_canonical', (object) [
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'input_fingerprint' => str_repeat('a', 64),
            'canonical_contribution_id' => $cid,
            'timecreated' => $now,
        ]);

        \quizaccess_io_example_builder::delete_settings($quiz);
        self::assertFalse($DB->record_exists('local_io_example_builder_quiz_settings', ['quiz_id' => $quiz->id]));
        self::assertFalse($DB->record_exists('local_io_example_builder_policies', ['quiz_id' => $quiz->id]));
        self::assertFalse($DB->record_exists('local_io_example_builder_runs', ['quiz_id' => $quiz->id]));
        self::assertFalse($DB->record_exists('local_io_example_builder_contributions', ['quiz_id' => $quiz->id]));
        self::assertFalse($DB->record_exists('local_io_example_builder_canonical', ['quiz_id' => $quiz->id]));
    }

    /**
     * Test validate_settings_form_fields rejects graded, timed, or separate-groups quizzes.
     */
    public function test_validate_settings_form_fields(): void {
        global $CFG;

        require_once($CFG->dirroot . '/mod/quiz/mod_form.php');

        $this->resetAfterTest();
        $practiceform = $this->createStub(\mod_quiz_mod_form::class);
        $practiceform->method('get_current')->willReturn((object) ['grade' => 0.0]);

        self::assertSame([], \quizaccess_io_example_builder::validate_settings_form_fields(
            [],
            ['enable_io_example_builder' => 1, 'timelimit' => 0, 'groupmode' => NOGROUPS],
            [],
            $practiceform
        ));

        $timederrors = \quizaccess_io_example_builder::validate_settings_form_fields(
            [],
            ['enable_io_example_builder' => 1, 'timelimit' => 600, 'groupmode' => NOGROUPS],
            [],
            $practiceform
        );
        self::assertArrayHasKey('enable_io_example_builder', $timederrors);

        $grouperrors = \quizaccess_io_example_builder::validate_settings_form_fields(
            [],
            ['enable_io_example_builder' => 1, 'timelimit' => 0, 'groupmode' => SEPARATEGROUPS],
            [],
            $practiceform
        );
        self::assertArrayHasKey('enable_io_example_builder', $grouperrors);

        $gradedform = $this->createStub(\mod_quiz_mod_form::class);
        $gradedform->method('get_current')->willReturn((object) ['grade' => 10.0]);
        $gradederrors = \quizaccess_io_example_builder::validate_settings_form_fields(
            [],
            ['enable_io_example_builder' => 1, 'timelimit' => 0, 'groupmode' => NOGROUPS],
            [],
            $gradedform
        );
        self::assertArrayHasKey('enable_io_example_builder', $gradederrors);
    }

    /**
     * Test privacy null provider returns expected reason string key.
     */
    public function test_privacy_provider_reason(): void {
        self::assertSame('privacy:metadata', privacy\provider::get_reason());
    }

    /**
     * Test backup and restore preserves quiz settings and question policies.
     */
    public function test_backup_and_restore_preserves_settings_and_policies(): void {
        global $CFG, $DB, $USER;

        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $this->resetAfterTest();
        $this->setAdminUser();

        $gen = $this->getDataGenerator();
        $sourcecourse = $gen->create_course();
        $targetcourse = $gen->create_course();
        $quiz = $gen->create_module('quiz', ['course' => $sourcecourse->id, 'grade' => 0, 'timelimit' => 0]);

        $qgen = $gen->get_plugin_generator('core_question');
        $cat = $qgen->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $question = $qgen->create_question('shortanswer', null, ['category' => $cat->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $service = new \local_io_example_builder\testcase_service();
        $service->save_quiz_settings((int) $quiz->id, (int) $USER->id, [
            'enabled' => 1,
            'show_oracle_output' => 0,
            'show_shared_output' => 1,
            'max_runs_per_minute' => 4,
            'max_input_bytes' => 2048,
        ]);
        $service->save_question_policy((int) $quiz->id, (int) $question->id, (int) $USER->id, [
            'input_mode' => 'stdin',
            'normalization_mode' => 'json',
        ]);

        // Back up source quiz.
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $quiz->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $results = $bc->get_results();
        $backupfile = $results['backup_destination'];
        $bc->destroy();

        $backuppath = make_backup_temp_directory($backupid);
        $backupfile->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $backuppath);

        // Restore into target course.
        $rc = new \restore_controller(
            $backupid,
            $targetcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        self::assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restoredquiz = $DB->get_record('quiz', ['course' => $targetcourse->id], '*', MUST_EXIST);
        self::assertNotEquals((int) $quiz->id, (int) $restoredquiz->id);

        $restoredsettings = $DB->get_record(
            'local_io_example_builder_quiz_settings',
            ['quiz_id' => $restoredquiz->id],
            '*',
            MUST_EXIST
        );
        self::assertSame(1, (int) $restoredsettings->enabled);
        self::assertSame(0, (int) $restoredsettings->show_oracle_output);
        self::assertSame(1, (int) $restoredsettings->show_shared_output);
        self::assertSame(4, (int) $restoredsettings->max_runs_per_minute);
        self::assertSame(2048, (int) $restoredsettings->max_input_bytes);

        $restoredpolicies = $DB->get_records('local_io_example_builder_policies', ['quiz_id' => $restoredquiz->id]);
        self::assertCount(1, $restoredpolicies);
        $restoredpolicy = reset($restoredpolicies);
        self::assertSame('stdin', $restoredpolicy->input_mode);
        self::assertSame('json', $restoredpolicy->normalization_mode);
        self::assertGreaterThan(0, (int) $restoredpolicy->question_id);
    }
}
