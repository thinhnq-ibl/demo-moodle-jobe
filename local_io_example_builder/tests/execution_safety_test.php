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
 * Regression tests for the public execution boundary.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Retired execution modes, input limits and per-quiz configuration.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(execution_service::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(testcase_service::class)]
final class execution_safety_test extends \advanced_testcase {
    public function test_request_keeps_reference_source_and_student_input_separate(): void {
        $source = "print(len(input()))\n";
        $input = '[0, -2]';
        $request = execution_service::build_request(['source' => $source], $input)['run_spec'];

        self::assertSame($source, $request['sourcecode']);
        self::assertSame($input, $request['input']);
        self::assertSame('python3', $request['language_id']);
        self::assertArrayNotHasKey('file_list', $request);
        self::assertSame(2, $request['parameters']['cputime']);
    }

    public function test_request_rejects_oversize_input(): void {
        $this->expectException(\moodle_exception::class);
        execution_service::build_request(['source' => 'print(0)'], str_repeat('x', execution_service::MAX_INPUT_BYTES + 1));
    }

    public function test_executable_testcode_is_rejected_before_loading_a_question(): void {
        $this->expectExceptionMessage(get_string('safe_policy_required', 'local_io_example_builder'));
        execution_service::resolve_context(0, ['input_mode' => 'testcode']);
    }

    public function test_template_mode_is_rejected_before_loading_a_question(): void {
        $this->expectExceptionMessage(get_string('safe_policy_required', 'local_io_example_builder'));
        execution_service::resolve_context(0, ['input_mode' => 'template']);
    }

    public function test_question_policy_is_scoped_to_a_quiz(): void {
        $this->resetAfterTest();
        $service = new testcase_service();
        $service->save_question_policy(1, 10, 1, ['input_mode' => 'stdin', 'normalization_mode' => 'raw']);
        $service->save_question_policy(2, 10, 1, ['input_mode' => 'disabled', 'normalization_mode' => 'trim']);

        self::assertSame('stdin', $service->question_policy(1, 10)['input_mode']);
        self::assertSame('raw', $service->question_policy(1, 10)['normalization_mode']);
        self::assertSame('disabled', $service->question_policy(2, 10)['input_mode']);
    }

    public function test_execution_origin_requires_a_distinct_https_hostname(): void {
        $this->resetAfterTest();
        set_config('jobe_host', 'https://grading.example.invalid:443', 'qtype_coderunner');
        set_config('executionhost', 'https://grading.example.invalid', 'local_io_example_builder');
        self::assertSame('', execution_service::configured_origin());

        set_config('executionhost', 'http://examples.example.invalid', 'local_io_example_builder');
        self::assertSame('', execution_service::configured_origin());

        set_config('executionhost', 'https://examples.example.invalid', 'local_io_example_builder');
        self::assertSame('https://examples.example.invalid', execution_service::configured_origin());
    }
}
