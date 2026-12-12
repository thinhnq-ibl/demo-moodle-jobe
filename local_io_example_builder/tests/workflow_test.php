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
}
