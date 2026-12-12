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

namespace local_io_example_builder\privacy;

use context;
use context_course;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_io_example_builder implementing Moodle Privacy API.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe personal data stored by the plugin.
     *
     * @param collection $collection Metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_io_example_builder_runs', [
            'user_id' => 'privacy:metadata:runs:user_id',
            'input_raw' => 'privacy:metadata:runs:input_raw',
            'predicted_output' => 'privacy:metadata:runs:predicted_output',
            'oracle_output' => 'privacy:metadata:runs:oracle_output',
            'purpose' => 'privacy:metadata:runs:purpose',
            'ai_tool' => 'privacy:metadata:runs:ai_tool',
            'ai_other' => 'privacy:metadata:runs:ai_other',
            'ai_session' => 'privacy:metadata:runs:ai_session',
            'timecreated' => 'privacy:metadata:runs:timecreated',
        ], 'privacy:metadata:runs');

        $collection->add_database_table('local_io_example_builder_contributions', [
            'user_id' => 'privacy:metadata:contributions:user_id',
            'input_normalized' => 'privacy:metadata:contributions:input_normalized',
            'oracle_output' => 'privacy:metadata:contributions:oracle_output',
            'purpose' => 'privacy:metadata:contributions:purpose',
            'status' => 'privacy:metadata:contributions:status',
            'timecreated' => 'privacy:metadata:contributions:timecreated',
        ], 'privacy:metadata:contributions');

        $collection->add_database_table('local_io_example_builder_quiz_settings', [
            'updated_by' => 'privacy:metadata:quiz_settings:updated_by',
            'timecreated' => 'privacy:metadata:quiz_settings:timecreated',
            'timemodified' => 'privacy:metadata:quiz_settings:timemodified',
        ], 'privacy:metadata:quiz_settings');

        $collection->add_database_table('local_io_example_builder_policies', [
            'updated_by' => 'privacy:metadata:policies:updated_by',
            'timecreated' => 'privacy:metadata:policies:timecreated',
            'timemodified' => 'privacy:metadata:policies:timemodified',
        ], 'privacy:metadata:policies');

        $collection->add_external_location_link('jobe', [
            'source' => 'privacy:metadata:jobe:source',
            'input' => 'privacy:metadata:jobe:input',
        ], 'privacy:metadata:jobe');

        return $collection;
    }

    /**
     * Find course contexts containing data for a user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $courseids = self::course_ids_for_users([$userid]);
        if ($courseids) {
            global $DB;
            [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'course');
            $params['contextlevel'] = CONTEXT_COURSE;
            $contextlist->add_from_sql(
                "SELECT id FROM {context} WHERE contextlevel = :contextlevel AND instanceid {$insql}",
                $params
            );
        }
        return $contextlist;
    }

    /**
     * Export a user's example builder data grouped by course.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_course) {
                continue;
            }
            $courseid = (int) $context->instanceid;

            // Safe field selection: never export reference outputs if policy hides them or internal solution snapshots.
            $privateruns = $DB->get_records_sql(
                'SELECT id, quiz_id, question_id, input_raw, input_normalized,
                        predicted_output, purpose, ai_tool, ai_other, ai_session, timecreated
                   FROM {local_io_example_builder_runs}
                  WHERE course_id = ? AND user_id = ?
                  ORDER BY id ASC',
                [$courseid, $userid]
            );
            $exportedruns = [];
            foreach ($privateruns as $run) {
                $run->timecreated = transform::datetime((int) $run->timecreated);
                $exportedruns[] = $run;
            }

            $contributions = $DB->get_records_sql(
                'SELECT id, quiz_id, question_id, input_normalized, purpose,
                        status, timecreated, timemodified
                   FROM {local_io_example_builder_contributions}
                  WHERE course_id = ? AND user_id = ?
                  ORDER BY id ASC',
                [$courseid, $userid]
            );
            $exportedcontributions = [];
            foreach ($contributions as $contribution) {
                $contribution->timecreated = transform::datetime((int) $contribution->timecreated);
                $contribution->timemodified = transform::datetime((int) $contribution->timemodified);
                $exportedcontributions[] = $contribution;
            }

            $data = (object) [
                'private_runs' => $exportedruns,
                'contributions' => $exportedcontributions,
            ];
            writer::with_context($context)->export_data(
                [get_string('privacy:path', 'local_io_example_builder')],
                $data
            );
        }
    }

    /**
     * Delete all plugin data in a course context.
     *
     * @param context $context Context to erase.
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        if (!$context instanceof context_course) {
            return;
        }
        self::delete_course_data((int) $context->instanceid);
    }

    /**
     * Delete one user's data in approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $courseids = [];
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_course) {
                $courseids[] = (int) $context->instanceid;
            }
        }
        self::delete_user_data((int) $contextlist->get_user()->id, $courseids);
    }

    /**
     * Add users with stored data to a course user list.
     *
     * @param userlist $userlist User list.
     */
    public static function get_users_in_context(userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if (!$context instanceof context_course) {
            return;
        }
        $courseid = (int) $context->instanceid;

        $sql = "SELECT user_id FROM {local_io_example_builder_runs} WHERE course_id = :c1
                UNION
                SELECT user_id FROM {local_io_example_builder_contributions} WHERE course_id = :c2
                UNION
                SELECT qs.updated_by AS user_id
                  FROM {local_io_example_builder_quiz_settings} qs
                  JOIN {quiz} qz1 ON qz1.id = qs.quiz_id
                 WHERE qz1.course = :c3 AND qs.updated_by IS NOT NULL
                UNION
                SELECT p.updated_by AS user_id
                  FROM {local_io_example_builder_policies} p
                  JOIN {quiz} qz2 ON qz2.id = p.quiz_id
                 WHERE qz2.course = :c4 AND p.updated_by IS NOT NULL";
        $records = $DB->get_records_sql($sql, [
            'c1' => $courseid,
            'c2' => $courseid,
            'c3' => $courseid,
            'c4' => $courseid,
        ]);
        $userids = [];
        foreach ($records as $r) {
            if (!empty($r->user_id)) {
                $userids[] = (int) $r->user_id;
            }
        }
        $userlist->add_users($userids);
    }

    /**
     * Delete data for users approved in a course context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof context_course) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            self::delete_user_data((int) $userid, [(int) $context->instanceid]);
        }
    }

    /**
     * Find course IDs associated with supplied users.
     *
     * @param int[] $userids User IDs.
     * @return int[] Course IDs.
     */
    private static function course_ids_for_users(array $userids): array {
        global $DB;

        if (empty($userids)) {
            return [];
        }
        [$in1, $p1] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u1');
        [$in2, $p2] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u2');
        [$in3, $p3] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u3');
        [$in4, $p4] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED, 'u4');
        $params = array_merge($p1, $p2, $p3, $p4);

        $sql = "SELECT course_id FROM {local_io_example_builder_runs} WHERE user_id {$in1}
                UNION
                SELECT course_id FROM {local_io_example_builder_contributions} WHERE user_id {$in2}
                UNION
                SELECT qz1.course AS course_id
                  FROM {local_io_example_builder_quiz_settings} qs
                  JOIN {quiz} qz1 ON qz1.id = qs.quiz_id
                 WHERE qs.updated_by {$in3}
                UNION
                SELECT qz2.course AS course_id
                  FROM {local_io_example_builder_policies} p
                  JOIN {quiz} qz2 ON qz2.id = p.quiz_id
                 WHERE p.updated_by {$in4}";
        $records = $DB->get_records_sql($sql, $params);
        $courseids = [];
        foreach ($records as $r) {
            if (!empty($r->course_id)) {
                $courseids[] = (int) $r->course_id;
            }
        }
        return array_values(array_unique($courseids));
    }

    /**
     * Delete all plugin records belonging to a course.
     *
     * @param int $courseid Course ID.
     */
    private static function delete_course_data(int $courseid): void {
        global $DB;

        $tx = $DB->start_delegated_transaction();
        try {
            $DB->delete_records('local_io_example_builder_canonical', ['course_id' => $courseid]);
            $DB->delete_records('local_io_example_builder_contributions', ['course_id' => $courseid]);
            $DB->delete_records('local_io_example_builder_runs', ['course_id' => $courseid]);
            self::delete_course_policies($courseid);
            $tx->allow_commit();
        } catch (\Throwable $e) {
            $tx->rollback($e);
            throw $e;
        }
    }

    /**
     * Delete or anonymise one user's data in selected courses.
     *
     * @param int $userid User ID.
     * @param int[] $courseids Course IDs.
     */
    private static function delete_user_data(int $userid, array $courseids): void {
        global $DB;

        foreach (array_unique(array_map('intval', $courseids)) as $courseid) {
            $tx = $DB->start_delegated_transaction();
            try {
                $owned = $DB->get_records(
                    'local_io_example_builder_contributions',
                    ['course_id' => $courseid, 'user_id' => $userid],
                    'id ASC',
                    'id, status'
                );

                foreach ($owned as $contrib) {
                    $contribid = (int) $contrib->id;
                    $canonical = $DB->get_record(
                        'local_io_example_builder_canonical',
                        ['canonical_contribution_id' => $contribid]
                    );
                    if ($canonical) {
                        $next = $DB->get_records_select(
                            'local_io_example_builder_contributions',
                            'duplicate_of = :dup AND user_id <> :uid',
                            ['dup' => $contribid, 'uid' => $userid],
                            'id ASC',
                            'id',
                            0,
                            1
                        );
                        $replacement = $next ? reset($next) : null;
                        if ($replacement) {
                            $newcanonicalid = (int) $replacement->id;
                            $DB->update_record('local_io_example_builder_contributions', (object) [
                                'id' => $newcanonicalid,
                                'status' => 'approved',
                                'duplicate_of' => null,
                                'timemodified' => time(),
                            ]);
                            $DB->execute(
                                'UPDATE {local_io_example_builder_contributions}
                                    SET duplicate_of = :newid
                                  WHERE duplicate_of = :oldid',
                                ['newid' => $newcanonicalid, 'oldid' => $contribid]
                            );
                            $DB->update_record('local_io_example_builder_canonical', (object) [
                                'id' => (int) $canonical->id,
                                'canonical_contribution_id' => $newcanonicalid,
                            ]);
                        } else {
                            $DB->delete_records('local_io_example_builder_canonical', ['id' => (int) $canonical->id]);
                        }
                    } else {
                        $DB->execute(
                            'UPDATE {local_io_example_builder_contributions}
                                SET duplicate_of = NULL
                              WHERE duplicate_of = :oldid',
                            ['oldid' => $contribid]
                        );
                    }
                }

                if (!empty($owned)) {
                    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($owned), SQL_PARAMS_NAMED, 'contrib');
                    $DB->delete_records_select('local_io_example_builder_contributions', "id {$insql}", $inparams);
                }

                $DB->delete_records('local_io_example_builder_runs', ['course_id' => $courseid, 'user_id' => $userid]);
                self::anonymise_policy_editor($courseid, $userid);
                $tx->allow_commit();
            } catch (\Throwable $e) {
                $tx->rollback($e);
                throw $e;
            }
        }
    }

    /**
     * Delete Quiz and question policies associated with a course.
     *
     * @param int $courseid Course whose quiz and question policies are being erased.
     */
    private static function delete_course_policies(int $courseid): void {
        global $DB;

        $quizids = self::quiz_ids_for_course($courseid);
        if (!$quizids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($quizids, SQL_PARAMS_NAMED, 'quiz');
        $DB->delete_records_select('local_io_example_builder_policies', "quiz_id {$insql}", $params);
        $DB->delete_records_select('local_io_example_builder_quiz_settings', "quiz_id {$insql}", $params);
    }

    /**
     * Remove a deleted user's identity from policy audit fields.
     *
     * @param int $courseid Course ID.
     * @param int $userid User whose audit identity is being removed.
     */
    private static function anonymise_policy_editor(int $courseid, int $userid): void {
        global $DB;

        $quizids = self::quiz_ids_for_course($courseid);
        if (!$quizids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($quizids, SQL_PARAMS_NAMED, 'quiz');
        $params['uid'] = $userid;
        $DB->execute(
            "UPDATE {local_io_example_builder_quiz_settings}
                SET updated_by = NULL
              WHERE quiz_id {$insql} AND updated_by = :uid",
            $params
        );
        $DB->execute(
            "UPDATE {local_io_example_builder_policies}
                SET updated_by = NULL
              WHERE quiz_id {$insql} AND updated_by = :uid",
            $params
        );
    }

    /**
     * Find Quiz IDs in a Moodle course.
     *
     * @param int $courseid Course ID.
     * @return int[] Quiz IDs in the course.
     */
    private static function quiz_ids_for_course(int $courseid): array {
        global $DB;
        return array_map('intval', $DB->get_fieldset_select('quiz', 'id', 'course = :courseid', [
            'courseid' => $courseid,
        ]));
    }
}
