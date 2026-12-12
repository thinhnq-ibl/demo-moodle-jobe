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
 * Workflow, upload validation, admission and circuit-breaker tests.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Tests for testcase_service, admission and ai_session_upload.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(testcase_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(admission::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(ai_session_upload::class)]
final class workflow_test extends \advanced_testcase {
    /**
     * Test circuit breaker requires three consecutive infrastructure failures and resets on success.
     */
    public function test_circuit_breaker_threshold_and_reset(): void {
        $this->resetAfterTest();
        testcase_service::reset_runner_state();
        $now = 1700000000;

        // BUSY does not trip the circuit breaker.
        testcase_service::record_runner_result('runner_busy', $now);
        testcase_service::record_runner_result('runner_busy', $now);
        testcase_service::record_runner_result('runner_busy', $now);
        self::assertFalse(testcase_service::is_runner_paused($now));

        // 1 and 2 infrastructure failures do not pause yet.
        testcase_service::record_runner_result('infrastructure_error', $now);
        self::assertFalse(testcase_service::is_runner_paused($now));
        testcase_service::record_runner_result('infrastructure_error', $now);
        self::assertFalse(testcase_service::is_runner_paused($now));

        // A valid runtime outcome resets the counter.
        testcase_service::record_runner_result('success', $now);
        testcase_service::record_runner_result('infrastructure_error', $now);
        testcase_service::record_runner_result('infrastructure_error', $now);
        self::assertFalse(testcase_service::is_runner_paused($now));

        // The 3rd consecutive infrastructure failure pauses for PAUSE_SECONDS.
        testcase_service::record_runner_result('infrastructure_error', $now);
        self::assertTrue(testcase_service::is_runner_paused($now));
        self::assertTrue(testcase_service::is_runner_paused($now + testcase_service::PAUSE_SECONDS - 1));
        self::assertFalse(testcase_service::is_runner_paused($now + testcase_service::PAUSE_SECONDS));
    }

    /**
     * Test admission slot non-blocking rejection when capacity is exhausted.
     */
    public function test_admission_rejects_when_slots_are_exhausted(): void {
        $this->resetAfterTest();
        $slot0 = admission::take_slot('testscope', 1);
        try {
            $this->expectExceptionMessage(get_string('safe_runner_busy', 'local_io_example_builder'));
            admission::take_slot('testscope', 1);
        } finally {
            $slot0->release();
        }
    }

    /**
     * Test shared_examples omits oracle_output when show_shared_output is disabled.
     */
    public function test_shared_examples_hides_oracle_output_server_side(): void {
        global $DB;

        $this->resetAfterTest();
        $now = time();
        $runid = $DB->insert_record('local_io_example_builder_runs', (object) [
            'course_id' => 2,
            'quiz_id' => 3,
            'question_id' => 4,
            'user_id' => 5,
            'input_raw' => '7',
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'input_raw_hash' => str_repeat('b', 64),
            'predicted_output' => '14',
            'oracle_output' => '14',
            'oracle_outcome' => 'success',
            'purpose' => 'Check doubling',
            'ai_tool' => 'none',
            'ai_other' => '',
            'ai_session' => '',
            'question_version' => 1,
            'oracle_version_hash' => str_repeat('c', 64),
            'execution_version' => 1,
            'timecreated' => $now,
        ]);
        $DB->insert_record('local_io_example_builder_contributions', (object) [
            'run_id' => $runid,
            'course_id' => 2,
            'quiz_id' => 3,
            'question_id' => 4,
            'user_id' => 5,
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'oracle_output' => '14',
            'purpose' => 'Check doubling',
            'status' => 'approved',
            'duplicate_of' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);

        $service = new testcase_service();
        $hidden = $service->shared_examples(2, 3, 4, false, 0, 20);
        self::assertCount(1, $hidden);
        self::assertSame('7', $hidden[0]->input_raw);
        self::assertObjectNotHasProperty('oracle_output', $hidden[0]);

        $shown = $service->shared_examples(2, 3, 4, true, 0, 20);
        self::assertCount(1, $shown);
        self::assertSame('14', $shown[0]->oracle_output);
    }

    /**
     * Test ai_session_upload rejects missing, invalid extension and oversize uploads.
     */
    public function test_ai_session_upload_rejects_invalid_uploads(): void {
        try {
            ai_session_upload::read(['error' => UPLOAD_ERR_NO_FILE]);
            self::fail('Expected missing file exception');
        } catch (\moodle_exception $e) {
            self::assertSame(get_string('mvp_ai_file_required', 'local_io_example_builder'), $e->getMessage());
        }

        try {
            ai_session_upload::read(['error' => UPLOAD_ERR_INI_SIZE]);
            self::fail('Expected oversize file exception');
        } catch (\moodle_exception $e) {
            self::assertSame(get_string('mvp_ai_file_too_long', 'local_io_example_builder'), $e->getMessage());
        }

        try {
            ai_session_upload::read([
                'error' => UPLOAD_ERR_OK,
                'name' => 'chat.pdf',
                'tmp_name' => '/tmp/nonexistent',
            ]);
            self::fail('Expected invalid file extension exception');
        } catch (\moodle_exception $e) {
            self::assertSame(get_string('mvp_ai_file_invalid', 'local_io_example_builder'), $e->getMessage());
        }
    }

    /**
     * Test pre-Jobe duplicate detection, identical run idempotency and publish deduplication.
     */
    public function test_pre_jobe_duplicate_rejection_and_run_idempotency(): void {
        global $DB;

        $this->resetAfterTest();
        testcase_service::reset_runner_state();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_user();
        $student1 = $gen->create_user();
        $student2 = $gen->create_user();
        $quiz = $gen->create_module('quiz', ['course' => $course->id, 'grade' => 0]);
        $questionid = 42;

        $runnercalls = 0;
        $runner = static function (array $reference, string $input) use (&$runnercalls): array {
            $runnercalls++;
            return ['output' => '2', 'outcome' => 'success'];
        };
        $resolver = static fn(int $qid, array $policy): array => [
            'question_id' => $qid,
            'question_version' => 1,
            'coderunnertype' => 'python3',
            'source' => "print(2)\n",
            'origin' => 'https://examples.example.invalid',
            'oracle_version_hash' => str_repeat('e', 64),
        ];

        $service = new testcase_service(null, $runner, $resolver);
        $service->save_quiz_settings((int) $quiz->id, (int) $teacher->id, ['enabled' => 1]);
        $service->save_question_policy((int) $quiz->id, $questionid, (int) $teacher->id, [
            'input_mode' => 'stdin',
            'normalization_mode' => 'trim',
        ]);
        $qctx = (object) ['questionid' => $questionid];

        // Student 1 runs an example with wrong prediction (invokes runner once).
        $wrongrun = $service->create_run(
            (int) $course->id,
            $quiz,
            $qctx,
            (int) $student1->id,
            '1 2',
            '999',
            'Check positive count',
            'none',
            '',
            ''
        );
        self::assertSame(1, $runnercalls);

        // Identical re-submit by Student 1 returns same run_id without calling runner or creating another row.
        $samewrongrun = $service->create_run(
            (int) $course->id,
            $quiz,
            $qctx,
            (int) $student1->id,
            '1 2',
            '999',
            'Check positive count',
            'none',
            '',
            ''
        );
        self::assertSame($wrongrun, $samewrongrun);
        self::assertSame(1, $runnercalls);
        self::assertSame(1, $DB->count_records('local_io_example_builder_runs', ['user_id' => $student1->id]));

        // Student 2 also checks the same input while it is not yet in the shared library (hits global cache).
        $student2run = $service->create_run(
            (int) $course->id,
            $quiz,
            $qctx,
            (int) $student2->id,
            '1 2',
            '2',
            'Two positives',
            'none',
            '',
            ''
        );
        self::assertSame(1, $runnercalls);

        // Student 1 corrects predicted_output for the unpublished input (hits cache, new run row).
        $fixedrun = $service->create_run(
            (int) $course->id,
            $quiz,
            $qctx,
            (int) $student1->id,
            '1 2',
            '2',
            'Check positive count',
            'none',
            '',
            ''
        );
        self::assertNotSame($wrongrun, $fixedrun);
        self::assertSame(1, $runnercalls);
        self::assertSame(2, $DB->count_records('local_io_example_builder_runs', ['user_id' => $student1->id]));

        // Student 1 publishes; repeat submit for same run_id is idempotent.
        self::assertSame('approved', $service->submit_contribution(
            $fixedrun,
            (int) $student1->id,
            (int) $course->id,
            (int) $quiz->id,
            $questionid
        ));
        self::assertSame('approved', $service->submit_contribution(
            $fixedrun,
            (int) $student1->id,
            (int) $course->id,
            (int) $quiz->id,
            $questionid
        ));
        self::assertSame(1, $DB->count_records('local_io_example_builder_contributions'));

        // Student 2's pre-checked run is still saved as a duplicate pointing to Student 1's approved entry.
        self::assertSame('duplicate', $service->submit_contribution(
            $student2run,
            (int) $student2->id,
            (int) $course->id,
            (int) $quiz->id,
            $questionid
        ));
        $approvedid = (int) $DB->get_field('local_io_example_builder_contributions', 'id', ['run_id' => $fixedrun]);
        self::assertSame(
            $approvedid,
            (int) $DB->get_field('local_io_example_builder_contributions', 'duplicate_of', ['run_id' => $student2run])
        );

        // Once approved in the shared library, a new check with normalized-identical input is blocked before Jobe.
        $callsbefore = $runnercalls;
        $runscountbefore = $DB->count_records('local_io_example_builder_runs');
        try {
            $service->create_run(
                (int) $course->id,
                $quiz,
                $qctx,
                (int) $student2->id,
                " 1 2 \n",
                '2',
                'Whitespace duplicate',
                'none',
                '',
                ''
            );
            self::fail('Expected already-in-library exception');
        } catch (\moodle_exception $e) {
            self::assertSame(get_string('mvp_already_in_library', 'local_io_example_builder'), $e->getMessage());
        }
        self::assertSame($callsbefore, $runnercalls);
        self::assertSame($runscountbefore, $DB->count_records('local_io_example_builder_runs'));
    }

    /**
     * Test course_module_deleted and course_deleted observers remove all plugin records.
     */
    public function test_course_and_quiz_deletion_observers_clean_all_tables(): void {
        global $DB;

        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course();
        $course2 = $gen->create_course();
        $teacher = $gen->create_user();
        $student = $gen->create_user();
        $quiz1 = $gen->create_module('quiz', ['course' => $course1->id, 'grade' => 0]);
        $quiz2 = $gen->create_module('quiz', ['course' => $course2->id, 'grade' => 0]);

        $runner = static fn(array $reference, string $input): array => ['output' => '2', 'outcome' => 'success'];
        $resolver = static fn(int $qid, array $policy): array => [
            'question_id' => $qid,
            'question_version' => 1,
            'coderunnertype' => 'python3',
            'source' => "print(2)\n",
            'origin' => 'https://examples.example.invalid',
            'oracle_version_hash' => str_repeat('f', 64),
        ];
        $service = new testcase_service(null, $runner, $resolver);

        foreach ([[$course1->id, $quiz1], [$course2->id, $quiz2]] as [$cid, $qz]) {
            $service->save_quiz_settings((int) $qz->id, (int) $teacher->id, ['enabled' => 1]);
            $service->save_question_policy((int) $qz->id, 99, (int) $teacher->id, [
                'input_mode' => 'stdin',
                'normalization_mode' => 'trim',
            ]);
            $runid = $service->create_run(
                (int) $cid,
                $qz,
                (object) ['questionid' => 99],
                (int) $student->id,
                '2',
                '2',
                'Rule',
                'none',
                '',
                ''
            );
            $service->submit_contribution($runid, (int) $student->id, (int) $cid, (int) $qz->id, 99);
        }

        // Delete quiz1 via course format actions: all five tables for quiz1 must be empty, quiz2 intact.
        \core_courseformat\formatactions::cm((int) $course1->id)->delete((int) $quiz1->cmid);
        foreach (['quiz_settings', 'policies', 'runs', 'contributions', 'canonical'] as $suffix) {
            $table = 'local_io_example_builder_' . $suffix;
            self::assertSame(0, $DB->count_records($table, ['quiz_id' => $quiz1->id]));
            self::assertSame(1, $DB->count_records($table, ['quiz_id' => $quiz2->id]));
        }

        // Delete course2 via delete_course: all plugin rows for quiz2/course2 must be removed.
        ob_start();
        delete_course($course2->id, false);
        ob_end_clean();
        foreach (['quiz_settings', 'policies', 'runs', 'contributions', 'canonical'] as $suffix) {
            $table = 'local_io_example_builder_' . $suffix;
            self::assertSame(0, $DB->count_records($table, ['quiz_id' => $quiz2->id]));
        }
    }
}
