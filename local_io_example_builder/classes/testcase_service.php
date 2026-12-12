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
 * Testcase workflow service.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Application service for private example checks and shared submissions.
 */
final class testcase_service {
    /** @var int Number of consecutive infrastructure failures before temporarily pausing dispatch. */
    public const FAILURE_THRESHOLD = 3;
    /** @var int Duration in seconds to pause dispatch after consecutive failures. */
    public const PAUSE_SECONDS = 15;
    /** @var string Cache key for circuit breaker failure counter. */
    private const CACHE_KEY_FAILURES = 'failures';
    /** @var string Cache key for circuit breaker pause deadline. */
    private const CACHE_KEY_PAUSED_UNTIL = 'pauseduntil';

    /** @var db_gateway Database access gateway. */
    private db_gateway $db;
    /** @var ?callable Optional runner callback for testing. */
    private $runner;
    /** @var ?callable Optional reference resolver callback for testing. */
    private $resolver;

    /**
     * Create the workflow service.
     *
     * @param mixed $db Optional db_gateway, moodle_database or null.
     * @param ?callable $runner Optional execution callback replacing execution_service::run_reference().
     * @param ?callable $resolver Optional reference resolver callback replacing execution_service::resolve_context().
     */
    public function __construct($db = null, ?callable $runner = null, ?callable $resolver = null) {
        if ($db instanceof db_gateway) {
            $this->db = $db;
        } else if ($db instanceof \moodle_database) {
            $this->db = new db_gateway($db);
        } else {
            $this->db = new db_gateway();
        }
        $this->runner = $runner;
        $this->resolver = $resolver;
    }

    /**
     * Return whether uncached runner dispatch is currently paused due to consecutive failures.
     *
     * @param ?int $now Optional Unix timestamp for deterministic testing.
     * @return bool
     */
    public static function is_runner_paused(?int $now = null): bool {
        $cache = \cache::make('local_io_example_builder', 'runnerstate');
        $pauseduntil = (int) ($cache->get(self::CACHE_KEY_PAUSED_UNTIL) ?: 0);
        return $pauseduntil > ($now ?? time());
    }

    /**
     * Update the circuit breaker state from a runner execution outcome.
     *
     * @param string $outcome Execution outcome string.
     * @param ?int $now Optional Unix timestamp for deterministic testing.
     */
    public static function record_runner_result(string $outcome, ?int $now = null): void {
        $cache = \cache::make('local_io_example_builder', 'runnerstate');
        if ($outcome === 'infrastructure_error') {
            $failures = (int) ($cache->get(self::CACHE_KEY_FAILURES) ?: 0) + 1;
            $cache->set(self::CACHE_KEY_FAILURES, $failures);
            if ($failures >= self::FAILURE_THRESHOLD) {
                $cache->set(self::CACHE_KEY_PAUSED_UNTIL, ($now ?? time()) + self::PAUSE_SECONDS);
            }
            return;
        }
        if (in_array($outcome, ['success', 'runtime_error', 'output_limit'], true)) {
            $cache->set(self::CACHE_KEY_FAILURES, 0);
            $cache->set(self::CACHE_KEY_PAUSED_UNTIL, 0);
        }
    }

    /**
     * Clear the circuit breaker state.
     */
    public static function reset_runner_state(): void {
        $cache = \cache::make('local_io_example_builder', 'runnerstate');
        $cache->delete(self::CACHE_KEY_FAILURES);
        $cache->delete(self::CACHE_KEY_PAUSED_UNTIL);
    }

    /**
     * Return settings for a Quiz.
     *
     * @param int $quizid Quiz ID.
     * @return array Quiz settings.
     */
    public function quiz_settings(int $quizid): array {
        $row = $this->db->fetch_row('SELECT * FROM {local_io_example_builder_quiz_settings} WHERE quiz_id = ?', [$quizid]);
        return $row ?: [
            'quiz_id' => $quizid,
            'enabled' => 0,
            'show_oracle_output' => 1,
            'show_shared_output' => 0,
            'max_runs_per_minute' => 10,
            'max_input_bytes' => 8192,
        ];
    }

    /**
     * Return execution policy for a question.
     *
     * @param int $quizid Quiz ID.
     * @param int $questionid Question ID.
     * @return array Question policy.
     */
    public function question_policy(int $quizid, int $questionid): array {
        $row = $this->db->fetch_row(
            'SELECT * FROM {local_io_example_builder_policies} WHERE quiz_id = ? AND question_id = ?',
            [$quizid, $questionid]
        );
        return $row ?: [
            'question_id' => $questionid,
            'quiz_id' => $quizid,
            'input_mode' => 'disabled',
            'normalization_mode' => 'trim',
        ];
    }

    /**
     * Execute and store a private example check.
     *
     * @param int $courseid Course ID.
     * @param \stdClass $quiz Quiz record.
     * @param \stdClass $questioncontext Validated question context.
     * @param int $userid User ID.
     * @param string $input Raw input.
     * @param string $predicted Predicted output.
     * @param string $purpose Test purpose.
     * @param string $aitool Declared tool, or none.
     * @param string $aiother Name of another tool.
     * @param string $aisession Relevant AI exchange.
     * @return int ID of the saved check.
     */
    public function create_run(
        int $courseid,
        \stdClass $quiz,
        \stdClass $questioncontext,
        int $userid,
        string $input,
        string $predicted,
        string $purpose,
        string $aitool,
        string $aiother,
        string $aisession
    ): int {
        $purpose = trim($purpose);
        if ($purpose === '' || \core_text::strlen($purpose) > 1000) {
            throw new \moodle_exception('mvp_invalidpurpose', 'local_io_example_builder');
        }
        if (!in_array($aitool, ['none', 'gemini', 'chatgpt', 'claude', 'other'], true)) {
            throw new \moodle_exception('mvp_invalidai', 'local_io_example_builder');
        }
        $aiother = $aitool === 'other' ? trim($aiother) : '';
        $aisession = $aitool === 'none' ? '' : $aisession;
        if ($aitool === 'other' && ($aiother === '' || \core_text::strlen($aiother) > 120)) {
            throw new \moodle_exception('mvp_invalidai', 'local_io_example_builder');
        }
        if ($aitool !== 'none' && trim($aisession) === '') {
            throw new \moodle_exception('mvp_ai_file_empty', 'local_io_example_builder');
        }
        if (\core_text::strlen($aisession) > ai_session_upload::MAX_CHARACTERS) {
            throw new \moodle_exception('mvp_ai_file_too_long', 'local_io_example_builder');
        }

        $settings = $this->quiz_settings((int) $quiz->id);
        if (empty($settings['enabled'])) {
            throw new \moodle_exception('featuredisabled', 'local_io_example_builder');
        }
        if (strlen($input) > min(execution_service::MAX_INPUT_BYTES, (int) $settings['max_input_bytes'])) {
            throw new \moodle_exception('inputtoolarge', 'local_io_example_builder');
        }
        if (!execution_service::is_text($input)) {
            throw new \moodle_exception('safe_invalid_input', 'local_io_example_builder');
        }
        if (strlen($predicted) > execution_service::MAX_OUTPUT_BYTES || !execution_service::is_text($predicted)) {
            throw new \moodle_exception('safe_invalid_output', 'local_io_example_builder');
        }
        $policy = $this->question_policy((int) $quiz->id, (int) $questioncontext->questionid);
        try {
            $normalized = normalizer::normalize($input, (string) $policy['normalization_mode']);
        } catch (\JsonException $e) {
            throw new \moodle_exception('invalidjsoninput', 'local_io_example_builder');
        }
        $fingerprint = normalizer::fingerprint($normalized);
        $rawinputhash = hash('sha256', $input);
        $qid = (int) $questioncontext->questionid;

        $execcontext = $this->resolve_reference($qid, $policy);
        $oracleversionhash = (string) $execcontext['oracle_version_hash'];

        $lock = admission::for_user($userid);
        try {
            $this->enforce_rate_limit($userid, (int) $quiz->id, min(10, (int) $settings['max_runs_per_minute']));
            if ($this->has_published_fingerprint($courseid, (int) $quiz->id, $qid, $fingerprint)) {
                throw new \moodle_exception('mvp_already_in_library', 'local_io_example_builder');
            }
            $existingid = $this->find_identical_user_run(
                $courseid,
                (int) $quiz->id,
                $qid,
                $userid,
                $rawinputhash,
                $oracleversionhash,
                $predicted,
                $purpose,
                $aitool,
                $aiother,
                $aisession
            );
            if ($existingid !== null) {
                return $existingid;
            }
            $db = $this->db->get_db();
            $recent = $db->get_records_select(
                'local_io_example_builder_runs',
                'course_id = ? AND quiz_id = ? AND question_id = ? AND input_raw_hash = ? AND oracle_version_hash = ?
                    AND execution_version = ? AND oracle_outcome = ?',
                [
                    $courseid, (int) $quiz->id, $qid, $rawinputhash, $oracleversionhash, execution_service::EXECUTION_VERSION,
                    'success',
                ],
                'id DESC',
                'id, oracle_output, oracle_outcome',
                0,
                1
            );
            $cached = $recent ? reset($recent) : null;
            $record = [
                'course_id' => $courseid,
                'quiz_id' => (int) $quiz->id,
                'question_id' => $qid,
                'user_id' => $userid,
                'input_raw' => $input,
                'input_normalized' => $normalized,
                'input_fingerprint' => $fingerprint,
                'input_raw_hash' => $rawinputhash,
                'predicted_output' => $predicted,
                'oracle_output' => $cached?->oracle_output,
                'oracle_outcome' => $cached ? 'success' : 'pending',
                'purpose' => $purpose,
                'ai_tool' => $aitool,
                'ai_other' => $aiother,
                'ai_session' => $aisession,
                'question_version' => $execcontext['question_version'],
                'oracle_version_hash' => $oracleversionhash,
                'execution_version' => execution_service::EXECUTION_VERSION,
                'timecreated' => time(),
            ];
            if ($cached) {
                return $this->db->insert('local_io_example_builder_runs', $record);
            }

            return $this->execute_admitted_run($record, $execcontext);
        } finally {
            $lock->release();
        }
    }

    /**
     * Reserve both runner slots and the database row before dispatching a job.
     *
     * @param array $record Data for the admitted check.
     * @param array $reference Runner context.
     * @return int ID of the saved check.
     */
    private function execute_admitted_run(array $record, array $reference): int {
        if (self::is_runner_paused()) {
            throw new \moodle_exception('safe_runner_busy', 'local_io_example_builder');
        }

        $quizcapacity = max(1, min(4, (int) (get_config('local_io_example_builder', 'quizslots') ?: 1)));
        $sitecapacity = max(1, min(8, (int) (get_config('local_io_example_builder', 'siteslots') ?: 2)));
        $quizlock = admission::take_slot('quiz:' . $record['quiz_id'], $quizcapacity);
        try {
            $sitelock = admission::take_slot('runner', $sitecapacity);
            try {
                $runid = $this->db->insert('local_io_example_builder_runs', $record);
                try {
                    $result = $this->runner !== null
                        ? ($this->runner)($reference, $record['input_raw'])
                        : execution_service::run_reference($reference, $record['input_raw']);
                } catch (\Throwable $e) {
                    $this->db->update('local_io_example_builder_runs', [
                        'id' => $runid,
                        'oracle_output' => '',
                        'oracle_outcome' => 'infrastructure_error',
                    ]);
                    self::record_runner_result('infrastructure_error');
                    throw $e;
                }

                if ($result['outcome'] === 'runner_busy') {
                    $this->db->delete('local_io_example_builder_runs', ['id' => $runid]);
                    throw new \moodle_exception('safe_runner_busy', 'local_io_example_builder');
                }

                $this->db->update('local_io_example_builder_runs', [
                    'id' => $runid,
                    'oracle_output' => $result['output'],
                    'oracle_outcome' => $result['outcome'],
                ]);
                self::record_runner_result($result['outcome']);
                return $runid;
            } finally {
                $sitelock->release();
            }
        } finally {
            $quizlock->release();
        }
    }

    /**
     * Whether a predicted value matches successful reference execution.
     *
     * @param string $outcome Reference run outcome.
     * @param string $predicted Predicted output.
     * @param string $reference Reference output.
     * @return bool Whether the prediction matches.
     */
    public static function matches_reference(string $outcome, string $predicted, string $reference): bool {
        return $outcome === 'success' && trim($predicted) === trim($reference);
    }

    /**
     * Publish a private run checked against the current reference solution.
     *
     * @param int $runid ID of the checked example.
     * @param int $userid Submitting user ID.
     * @param int $courseid Course ID.
     * @param int $quizid Quiz ID.
     * @param int $questionid CodeRunner question ID.
     * @return string Publication status.
     */
    public function submit_contribution(int $runid, int $userid, int $courseid, int $quizid, int $questionid): string {
        $run = $this->owned_run($runid, $userid);
        if (
            (int) $run['course_id'] !== $courseid || (int) $run['quiz_id'] !== $quizid ||
                (int) $run['question_id'] !== $questionid
        ) {
            throw new \moodle_exception('invalidrun', 'local_io_example_builder');
        }
        if (empty($this->quiz_settings($quizid)['enabled'])) {
            throw new \moodle_exception('featuredisabled', 'local_io_example_builder');
        }
        $previous = $this->db->get_db()->get_record(
            'local_io_example_builder_contributions',
            ['run_id' => (int) $run['id']],
            'id, status'
        );
        if ($previous) {
            return (string) $previous->status;
        }
        if (empty($run['ai_tool']) || trim((string) $run['purpose']) === '') {
            throw new \moodle_exception('mvp_checkagain', 'local_io_example_builder');
        }
        if (!self::matches_reference($run['oracle_outcome'], (string) $run['predicted_output'], (string) $run['oracle_output'])) {
            throw new \moodle_exception('mvp_mismatch', 'local_io_example_builder');
        }

        $policy = $this->question_policy($quizid, $questionid);
        $reference = $this->resolve_reference($questionid, $policy);
        if ($reference['oracle_version_hash'] !== $run['oracle_version_hash']) {
            throw new \moodle_exception('mvp_checkagain', 'local_io_example_builder');
        }

        $scope = [
            'course_id' => $courseid,
            'quiz_id' => $quizid,
            'question_id' => $questionid,
            'input_fingerprint' => (string) $run['input_fingerprint'],
        ];
        $factory = \core\lock\lock_config::get_lock_factory('local_io_example_builder');
        $lock = $factory->get_lock('publish:' . implode(':', $scope), 0);
        if (!$lock) {
            throw new \moodle_exception('mvp_publishbusy', 'local_io_example_builder');
        }
        try {
            return $this->publish_checked_run($run, $scope);
        } finally {
            $lock->release();
        }
    }

    /**
     * Save the contribution and update the shared listing's canonical key atomically.
     *
     * @param array $run Checked example record.
     * @param array $scope Quiz, question and input identity.
     * @return string Publication status.
     */
    private function publish_checked_run(array $run, array $scope): string {
        $db = $this->db->get_db();
        $previous = $db->get_record('local_io_example_builder_contributions', ['run_id' => (int) $run['id']], 'id, status');
        if ($previous) {
            return $previous->status;
        }

        $tx = $this->db->start_transaction();
        try {
            $canonical = $db->get_record('local_io_example_builder_canonical', $scope);
            $published = $db->get_records_sql(
                'SELECT c.id
                   FROM {local_io_example_builder_contributions} c
                   JOIN {local_io_example_builder_runs} r ON r.id = c.run_id
                  WHERE c.course_id = ? AND c.quiz_id = ? AND c.question_id = ? AND c.input_fingerprint = ?
                    AND c.status = ? AND r.execution_version = ?
               ORDER BY c.id ASC',
                [...array_values($scope), 'approved', execution_service::EXECUTION_VERSION],
                0,
                1
            );
            $duplicate = $published ? reset($published) : null;
            $status = $duplicate ? 'duplicate' : 'approved';
            $now = time();
            $contributionid = $this->db->insert('local_io_example_builder_contributions', $scope + [
                'run_id' => (int) $run['id'],
                'user_id' => (int) $run['user_id'],
                'input_normalized' => (string) $run['input_normalized'],
                'oracle_output' => (string) $run['oracle_output'],
                'purpose' => (string) $run['purpose'],
                'status' => $status,
                'duplicate_of' => $duplicate ? (int) $duplicate->id : null,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            if (!$duplicate) {
                if ($canonical) {
                    $canonical->canonical_contribution_id = $contributionid;
                    $db->update_record('local_io_example_builder_canonical', $canonical);
                } else {
                    $this->db->insert('local_io_example_builder_canonical', $scope + [
                        'canonical_contribution_id' => $contributionid,
                        'timecreated' => $now,
                    ]);
                }
            }
            $tx->allow_commit();
            return $status;
        } catch (\Throwable $e) {
            $tx->rollback($e);
            throw $e;
        }
    }

    /**
     * List published examples for the selected quiz question.
     *
     * @param int $courseid Course ID.
     * @param int $quizid Quiz ID.
     * @param int $questionid CodeRunner question ID.
     * @param bool $showoutput Whether to include reference output.
     * @param int $page Zero-based page number.
     * @param int $limit Page size.
     * @return array Examples for the requested page.
     */
    public function shared_examples(int $courseid, int $quizid, int $questionid, bool $showoutput, int $page, int $limit): array {
        $output = $showoutput ? ', c.oracle_output' : '';
        $sql = "SELECT c.id, COALESCE(r.input_raw, c.input_normalized) AS input_raw{$output}
                  FROM {local_io_example_builder_contributions} c
             JOIN {local_io_example_builder_runs} r ON r.id = c.run_id
                 WHERE c.course_id = ? AND c.quiz_id = ? AND c.question_id = ? AND c.status = ? AND r.execution_version = ?
              ORDER BY c.id DESC";
        return array_values($this->db->get_db()->get_records_sql(
            $sql,
            [$courseid, $quizid, $questionid, 'approved', execution_service::EXECUTION_VERSION],
            $page * $limit,
            $limit + 1
        ));
    }

    /**
     * Save Quiz-level policy settings.
     *
     * @param int $quizid Quiz ID.
     * @param int $userid Editor user ID.
     * @param array $values Quiz settings to save.
     */
    public function save_quiz_settings(int $quizid, int $userid, array $values): void {
        $enabled = !empty($values['enabled']) ? 1 : 0;
        $showoracle = !empty($values['show_oracle_output']) ? 1 : 0;
        $showsharedoutput = !empty($values['show_shared_output']) ? 1 : 0;
        $maxruns = max(1, min(10, (int) ($values['max_runs_per_minute'] ?? 10)));
        $maxbytes = max(64, min(execution_service::MAX_INPUT_BYTES, (int) ($values['max_input_bytes'] ?? 8192)));
        $timenow = time();

        $existing = $this->db->fetch_row('SELECT id FROM {local_io_example_builder_quiz_settings} WHERE quiz_id = ?', [$quizid]);
        if ($existing) {
            $this->db->update('local_io_example_builder_quiz_settings', [
                'id' => (int) $existing['id'],
                'quiz_id' => $quizid,
                'enabled' => $enabled,
                'show_oracle_output' => $showoracle,
                'show_shared_output' => $showsharedoutput,
                'max_runs_per_minute' => $maxruns,
                'max_input_bytes' => $maxbytes,
                'updated_by' => $userid,
                'timemodified' => $timenow,
            ]);
        } else {
            $this->db->insert('local_io_example_builder_quiz_settings', [
                'quiz_id' => $quizid,
                'enabled' => $enabled,
                'show_oracle_output' => $showoracle,
                'show_shared_output' => $showsharedoutput,
                'max_runs_per_minute' => $maxruns,
                'max_input_bytes' => $maxbytes,
                'updated_by' => $userid,
                'timecreated' => $timenow,
                'timemodified' => $timenow,
            ]);
        }
    }

    /**
     * Save question-level execution policy.
     *
     * @param int $quizid Quiz ID.
     * @param int $questionid CodeRunner question ID.
     * @param int $userid Editor user ID.
     * @param array $values Execution settings to save.
     */
    public function save_question_policy(int $quizid, int $questionid, int $userid, array $values): void {
        $curr = $this->question_policy($quizid, $questionid);
        $mode = $values['input_mode'];
        if (!in_array($mode, ['disabled', 'stdin'], true)) {
            throw new \moodle_exception('safe_policy_required', 'local_io_example_builder');
        }

        $norm = $values['normalization_mode'];
        $normalization = in_array($norm, ['raw', 'trim', 'json'], true) ? $norm : 'trim';
        $record = [
            'quiz_id' => $quizid,
            'question_id' => $questionid,
            'input_mode' => $mode,
            'normalization_mode' => $normalization,
            'updated_by' => $userid,
            'timemodified' => time(),
        ];
        if (!empty($curr['id'])) {
            $this->db->update('local_io_example_builder_policies', $record + ['id' => (int) $curr['id']]);
        } else {
            $this->db->insert('local_io_example_builder_policies', $record + ['timecreated' => time()]);
        }
    }

    /**
     * Resolve reference program context via optional test hook or execution service.
     *
     * @param int $questionid CodeRunner question ID.
     * @param array $policy Question execution policy.
     * @return array Reference program and runner context.
     */
    private function resolve_reference(int $questionid, array $policy): array {
        return $this->resolver !== null
            ? ($this->resolver)($questionid, $policy)
            : execution_service::resolve_context($questionid, $policy);
    }

    /**
     * Return whether an approved example with the normalized fingerprint already exists in the shared library.
     *
     * @param int $courseid Course ID.
     * @param int $quizid Quiz ID.
     * @param int $questionid CodeRunner question ID.
     * @param string $fingerprint Normalized input SHA-256 fingerprint.
     * @return bool
     */
    private function has_published_fingerprint(int $courseid, int $quizid, int $questionid, string $fingerprint): bool {
        $sql = 'SELECT 1
                  FROM {local_io_example_builder_contributions} c
                  JOIN {local_io_example_builder_runs} r ON r.id = c.run_id
                 WHERE c.course_id = ? AND c.quiz_id = ? AND c.question_id = ?
                   AND c.input_fingerprint = ? AND c.status = ? AND r.execution_version = ?';
        return $this->db->get_db()->record_exists_sql(
            $sql,
            [$courseid, $quizid, $questionid, $fingerprint, 'approved', execution_service::EXECUTION_VERSION]
        );
    }

    /**
     * Find an identical recent successful run owned by the same user to avoid duplicate runs on re-submit.
     *
     * @param int $courseid Course ID.
     * @param int $quizid Quiz ID.
     * @param int $questionid CodeRunner question ID.
     * @param int $userid Owner user ID.
     * @param string $rawinputhash Raw input SHA-256 hash.
     * @param string $oracleversionhash Reference solution context hash.
     * @param string $predicted Student predicted output.
     * @param string $purpose Test purpose.
     * @param string $aitool Declared AI tool.
     * @param string $aiother Custom AI tool name.
     * @param string $aisession AI conversation transcript.
     * @return ?int Existing run ID if identical, otherwise null.
     */
    private function find_identical_user_run(
        int $courseid,
        int $quizid,
        int $questionid,
        int $userid,
        string $rawinputhash,
        string $oracleversionhash,
        string $predicted,
        string $purpose,
        string $aitool,
        string $aiother,
        string $aisession
    ): ?int {
        $records = $this->db->get_db()->get_records_select(
            'local_io_example_builder_runs',
            'course_id = ? AND quiz_id = ? AND question_id = ? AND user_id = ? AND input_raw_hash = ?
                AND oracle_version_hash = ? AND execution_version = ? AND oracle_outcome = ?',
            [
                $courseid,
                $quizid,
                $questionid,
                $userid,
                $rawinputhash,
                $oracleversionhash,
                execution_service::EXECUTION_VERSION,
                'success',
            ],
            'id DESC',
            'id, predicted_output, purpose, ai_tool, ai_other, ai_session',
            0,
            1
        );
        if (!$records) {
            return null;
        }
        $own = reset($records);
        $same = (string) $own->predicted_output === $predicted
            && (string) $own->purpose === $purpose
            && (string) $own->ai_tool === $aitool
            && (string) $own->ai_other === $aiother
            && (string) $own->ai_session === $aisession;
        return $same ? (int) $own->id : null;
    }

    /**
     * Load a private run owned by a user.
     *
     * @param int $runid Check ID.
     * @param int $userid Owner user ID.
     * @return array The check record.
     */
    private function owned_run(int $runid, int $userid): array {
        $row = $this->db->fetch_row(
            'SELECT * FROM {local_io_example_builder_runs} WHERE id = ? AND user_id = ? AND execution_version = ?',
            [$runid, $userid, execution_service::EXECUTION_VERSION]
        );
        if (!$row) {
            throw new \moodle_exception('invalidrun', 'local_io_example_builder');
        }
        return $row;
    }

    /**
     * Enforce per-user Quiz run rate limit.
     *
     * @param int $userid User requesting the check.
     * @param int $quizid Quiz ID.
     * @param int $limit Maximum checks for this user per minute in the quiz.
     */
    private function enforce_rate_limit(int $userid, int $quizid, int $limit): void {
        $db = $this->db->get_db();
        $now = time();
        $conditions = 'user_id = :user AND timecreated >= :since AND execution_version = :version';
        $recent = ['user' => $userid, 'since' => $now - 60, 'version' => execution_service::EXECUTION_VERSION];
        if (
            $db->count_records_select(
                'local_io_example_builder_runs',
                $conditions . ' AND quiz_id = :quiz',
                $recent + ['quiz' => $quizid]
            ) >= $limit ||
                $db->count_records_select('local_io_example_builder_runs', $conditions, $recent) >= 10
        ) {
            throw new \moodle_exception('ratelimited', 'local_io_example_builder');
        }
        $daily = array_replace($recent, ['since' => $now - DAYSECS]);
        if ($db->count_records_select('local_io_example_builder_runs', $conditions, $daily) >= 200) {
            throw new \moodle_exception('safe_daily_limit', 'local_io_example_builder');
        }
    }

    /**
     * Delete all plugin data belonging to a deleted quiz.
     *
     * @param int $quizid Quiz ID.
     */
    public static function delete_quiz_data(int $quizid): void {
        global $DB;

        if ($quizid <= 0) {
            return;
        }
        $manager = $DB->get_manager();
        $tables = [
            'local_io_example_builder_canonical',
            'local_io_example_builder_contributions',
            'local_io_example_builder_runs',
            'local_io_example_builder_policies',
            'local_io_example_builder_quiz_settings',
        ];
        $tx = $DB->start_delegated_transaction();
        try {
            foreach ($tables as $table) {
                if ($manager->table_exists($table)) {
                    $DB->delete_records($table, ['quiz_id' => $quizid]);
                }
            }
            $tx->allow_commit();
        } catch (\Throwable $e) {
            $tx->rollback($e);
            throw $e;
        }
    }

    /**
     * Delete all plugin data belonging to a deleted course.
     *
     * @param int $courseid Course ID.
     */
    public static function delete_course_data(int $courseid): void {
        global $DB;

        if ($courseid <= 0) {
            return;
        }
        $manager = $DB->get_manager();
        $tx = $DB->start_delegated_transaction();
        try {
            $quizids = array_map('intval', $DB->get_fieldset_select('quiz', 'id', 'course = ?', [$courseid]));
            if ($manager->table_exists('local_io_example_builder_runs')) {
                $quizids = array_merge(
                    $quizids,
                    array_map('intval', $DB->get_fieldset_select(
                        'local_io_example_builder_runs',
                        'DISTINCT quiz_id',
                        'course_id = ?',
                        [$courseid]
                    ))
                );
            }
            if ($manager->table_exists('local_io_example_builder_contributions')) {
                $quizids = array_merge(
                    $quizids,
                    array_map('intval', $DB->get_fieldset_select(
                        'local_io_example_builder_contributions',
                        'DISTINCT quiz_id',
                        'course_id = ?',
                        [$courseid]
                    ))
                );
            }
            $quizids = array_values(array_unique(array_filter($quizids)));

            if ($quizids) {
                if ($manager->table_exists('local_io_example_builder_policies')) {
                    $DB->delete_records_list('local_io_example_builder_policies', 'quiz_id', $quizids);
                }
                if ($manager->table_exists('local_io_example_builder_quiz_settings')) {
                    $DB->delete_records_list('local_io_example_builder_quiz_settings', 'quiz_id', $quizids);
                }
            }
            $runtables = [
                'local_io_example_builder_canonical',
                'local_io_example_builder_contributions',
                'local_io_example_builder_runs',
            ];
            foreach ($runtables as $table) {
                if ($manager->table_exists($table)) {
                    $DB->delete_records($table, ['course_id' => $courseid]);
                }
            }
            $tx->allow_commit();
        } catch (\Throwable $e) {
            $tx->rollback($e);
            throw $e;
        }
    }
}
