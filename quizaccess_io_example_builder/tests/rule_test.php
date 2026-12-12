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

        // Delete removes configuration row.
        \quizaccess_io_example_builder::delete_settings($quiz);
        self::assertFalse($DB->record_exists('local_io_example_builder_quiz_settings', ['quiz_id' => $quiz->id]));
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
}
