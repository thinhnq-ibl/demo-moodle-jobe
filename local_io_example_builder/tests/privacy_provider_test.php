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
 * Privacy API tests for local_io_example_builder.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

use context_course;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_io_example_builder\privacy\provider;

/**
 * Tests for Privacy API metadata, export, canonical promotion, and deletion.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Test metadata covers all user-linked tables and external Jobe location.
     */
    public function test_get_metadata(): void {
        $collection = new collection('local_io_example_builder');
        $result = provider::get_metadata($collection);
        $items = $result->get_collection();
        $names = array_map(static fn($item) => $item->get_name(), $items);

        self::assertContains('local_io_example_builder_runs', $names);
        self::assertContains('local_io_example_builder_contributions', $names);
        self::assertContains('local_io_example_builder_quiz_settings', $names);
        self::assertContains('local_io_example_builder_policies', $names);
        self::assertContains('jobe', $names);
    }

    /**
     * Test export includes AI declaration and excludes oracle_output, and deletion promotes duplicates.
     */
    public function test_export_and_deletion_with_canonical_promotion_and_policy_editor(): void {
        global $DB;

        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $teacher = $gen->create_user();
        $student1 = $gen->create_user();
        $student2 = $gen->create_user();
        $quiz = $gen->create_module('quiz', ['course' => $course->id, 'grade' => 0]);

        $service = new testcase_service();
        $service->save_quiz_settings((int) $quiz->id, (int) $teacher->id, ['enabled' => 1]);
        $service->save_question_policy((int) $quiz->id, 101, (int) $teacher->id, [
            'input_mode' => 'stdin',
            'normalization_mode' => 'trim',
        ]);

        $now = time();
        $run1id = $DB->insert_record('local_io_example_builder_runs', (object) [
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => $student1->id,
            'input_raw' => '7',
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'input_raw_hash' => str_repeat('b', 64),
            'predicted_output' => '14',
            'oracle_output' => 'SECRET_ORACLE',
            'oracle_outcome' => 'success',
            'purpose' => 'Check doubling',
            'ai_tool' => 'other',
            'ai_other' => 'LocalLLM',
            'ai_session' => 'Prompt and response transcript',
            'question_version' => 1,
            'oracle_version_hash' => str_repeat('c', 64),
            'execution_version' => 1,
            'timecreated' => $now,
        ]);
        $run2id = $DB->insert_record('local_io_example_builder_runs', (object) [
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => $student2->id,
            'input_raw' => ' 7 ',
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'input_raw_hash' => str_repeat('d', 64),
            'predicted_output' => '14',
            'oracle_output' => 'SECRET_ORACLE',
            'oracle_outcome' => 'success',
            'purpose' => 'Second check',
            'ai_tool' => 'none',
            'ai_other' => '',
            'ai_session' => '',
            'question_version' => 1,
            'oracle_version_hash' => str_repeat('c', 64),
            'execution_version' => 1,
            'timecreated' => $now,
        ]);

        $c1id = $DB->insert_record('local_io_example_builder_contributions', (object) [
            'run_id' => $run1id,
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => $student1->id,
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'oracle_output' => 'SECRET_ORACLE',
            'purpose' => 'Check doubling',
            'status' => 'approved',
            'duplicate_of' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $c2id = $DB->insert_record('local_io_example_builder_contributions', (object) [
            'run_id' => $run2id,
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'user_id' => $student2->id,
            'input_normalized' => '7',
            'input_fingerprint' => str_repeat('a', 64),
            'oracle_output' => 'SECRET_ORACLE',
            'purpose' => 'Second check',
            'status' => 'duplicate',
            'duplicate_of' => $c1id,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $DB->insert_record('local_io_example_builder_canonical', (object) [
            'course_id' => $course->id,
            'quiz_id' => $quiz->id,
            'question_id' => 101,
            'input_fingerprint' => str_repeat('a', 64),
            'canonical_contribution_id' => $c1id,
            'timecreated' => $now,
        ]);

        $coursecontext = context_course::instance($course->id);

        // Context lookup finds both students and the policy-editing teacher.
        $student1contexts = array_map('intval', provider::get_contexts_for_userid((int) $student1->id)->get_contextids());
        $teachercontexts = array_map('intval', provider::get_contexts_for_userid((int) $teacher->id)->get_contextids());
        self::assertContains((int) $coursecontext->id, $student1contexts);
        self::assertContains((int) $coursecontext->id, $teachercontexts);

        $userlist = new userlist($coursecontext, 'local_io_example_builder');
        provider::get_users_in_context($userlist);
        self::assertEqualsCanonicalizing(
            [(int) $teacher->id, (int) $student1->id, (int) $student2->id],
            $userlist->get_userids()
        );

        // Export Student 1 data and verify AI fields present while oracle_output is omitted.
        $approved1 = new approved_contextlist($student1, 'local_io_example_builder', [$coursecontext->id]);
        provider::export_user_data($approved1);
        $exported = writer::with_context($coursecontext)->get_data([get_string('privacy:path', 'local_io_example_builder')]);
        self::assertCount(1, $exported->private_runs);
        self::assertSame('other', $exported->private_runs[0]->ai_tool);
        self::assertSame('LocalLLM', $exported->private_runs[0]->ai_other);
        self::assertSame('Prompt and response transcript', $exported->private_runs[0]->ai_session);
        self::assertObjectNotHasProperty('oracle_output', $exported->private_runs[0]);
        self::assertCount(1, $exported->contributions);
        self::assertObjectNotHasProperty('oracle_output', $exported->contributions[0]);

        // Delete Student 1: c2 must be promoted to approved and canonical updated to c2.
        provider::delete_data_for_user($approved1);
        self::assertFalse($DB->record_exists('local_io_example_builder_runs', ['id' => $run1id]));
        self::assertFalse($DB->record_exists('local_io_example_builder_contributions', ['id' => $c1id]));
        $promoted = $DB->get_record('local_io_example_builder_contributions', ['id' => $c2id], '*', MUST_EXIST);
        self::assertSame('approved', $promoted->status);
        self::assertNull($promoted->duplicate_of);
        $canonical = $DB->get_record('local_io_example_builder_canonical', ['course_id' => $course->id], '*', MUST_EXIST);
        self::assertSame((int) $c2id, (int) $canonical->canonical_contribution_id);

        // Delete Teacher: updated_by must be anonymised to NULL.
        $approvedteacher = new approved_userlist($coursecontext, 'local_io_example_builder', [(int) $teacher->id]);
        provider::delete_data_for_users($approvedteacher);
        self::assertNull($DB->get_field('local_io_example_builder_quiz_settings', 'updated_by', ['quiz_id' => $quiz->id]));
        self::assertNull($DB->get_field('local_io_example_builder_policies', 'updated_by', ['quiz_id' => $quiz->id]));

        // Delete remaining course data.
        provider::delete_data_for_all_users_in_context($coursecontext);
        self::assertSame(0, $DB->count_records('local_io_example_builder_contributions', ['course_id' => $course->id]));
        self::assertSame(0, $DB->count_records('local_io_example_builder_canonical', ['course_id' => $course->id]));
        self::assertSame(0, $DB->count_records('local_io_example_builder_quiz_settings', ['quiz_id' => $quiz->id]));
    }
}
