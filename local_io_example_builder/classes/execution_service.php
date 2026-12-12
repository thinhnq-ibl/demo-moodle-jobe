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
 * Runs whole-program reference solutions with stdin on a dedicated Jobe service.
 *
 * @package local_io_example_builder
 * @copyright 2026 Nguyen Quoc Thinh
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_io_example_builder;

/**
 * Defines the boundary between Moodle data and sandbox execution.
 */
final class execution_service {
    /** @var int Maximum size of student input in bytes. */
    public const MAX_INPUT_BYTES = 8192;
    /** @var int Maximum size of accepted runner output in bytes. */
    public const MAX_OUTPUT_BYTES = 16384;
    /** @var int Version of the runner policy stored with each check. */
    public const EXECUTION_VERSION = 1;
    /** @var int Maximum duration of an HTTP request in seconds. */
    public const HTTP_TIMEOUT = 8;

    /** @var string[] CodeRunner question types using a standalone Python program. */
    private const TYPES = ['python3', 'python3_w_input'];
    /** @var int Maximum size of the reference program in bytes. */
    private const MAX_SOURCE_BYTES = 65536;
    /** @var int Maximum size of the raw Jobe response in bytes. */
    private const MAX_RESPONSE_BYTES = 262144;
    /** @var int Jobe result code for a successful run. */
    private const JOBE_SUCCESS = 15;
    /** @var int Jobe result code for an internal error. */
    private const JOBE_INTERNAL_ERROR = 20;
    /** @var int Jobe result code for an unavailable worker. */
    private const JOBE_BUSY = 21;
    /** @var array Resource limits sent with each Jobe request. */
    private const LIMITS = [
        'cputime' => 2,
        'memorylimit' => 512,
        'numprocs' => 4,
        'disklimit' => 1,
        'streamsize' => 0.032,
    ];

    /**
     * Whether the public release supports this whole-program CodeRunner type.
     *
     * @param string $type CodeRunner question type.
     * @return bool Whether the type is supported.
     */
    public static function supports_type(string $type): bool {
        return in_array($type, self::TYPES, true);
    }

    /**
     * Return the explicitly configured HTTPS origin, or an empty value.
     */
    public static function configured_origin(): string {
        $origin = rtrim(trim((string) get_config('local_io_example_builder', 'executionhost')), '/');
        if (!preg_match('~^https://(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?$~iD', $origin)) {
            return '';
        }
        $parts = parse_url($origin);
        if (
            $parts === false || empty($parts['host']) ||
                (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535))
        ) {
            return '';
        }
        $jobehost = trim((string) get_config('qtype_coderunner', 'jobe_host'));
        foreach (explode(';', $jobehost) as $configured) {
            $configured = trim($configured);
            if ($configured === '') {
                continue;
            }
            $originparts = parse_url(str_contains($configured, '://') ? $configured : 'http://' . $configured);
            if (strtolower($originparts['host'] ?? '') === strtolower($parts['host'])) {
                // Use a separate hostname and isolated pool from CodeRunner grading.
                return '';
            }
        }
        return $origin;
    }

    /**
     * Resolve a bounded, standalone reference solution and its cache identity.
     *
     * @param int $questionid CodeRunner question ID.
     * @param array $policy Question execution policy.
     * @return array Reference program and runner context.
     */
    public static function resolve_context(int $questionid, array $policy): array {
        global $CFG;

        if (($policy['input_mode'] ?? '') !== 'stdin') {
            throw new \moodle_exception('safe_policy_required', 'local_io_example_builder');
        }
        $origin = self::configured_origin();
        if ($origin === '') {
            throw new \moodle_exception('safe_runner_required', 'local_io_example_builder');
        }

        require_once($CFG->libdir . '/questionlib.php');
        \question_bank::load_question_definition_classes('coderunner');
        $question = \question_bank::load_question($questionid);
        if (
            !$question instanceof \qtype_coderunner_question ||
                !self::supports_type((string) $question->coderunnertype)
        ) {
            throw new \moodle_exception('safe_unsupported_type', 'local_io_example_builder');
        }
        $source = (string) $question->answer;
        if (trim($source) === '') {
            throw new \moodle_exception('missingoracle', 'local_io_example_builder');
        }
        if (strlen($source) > self::MAX_SOURCE_BYTES || !self::is_text($source)) {
            throw new \moodle_exception('safe_invalid_source', 'local_io_example_builder');
        }

        // CodeRunner provides the source only. Its question, prototype and grader templates are never rendered.
        $version = (int) ($question->version ?? 1);
        $identity = [
            self::EXECUTION_VERSION, $questionid, $version, $question->coderunnertype, $source, $origin, self::LIMITS,
            $policy['normalization_mode'] ?? 'trim', (string) get_config('local_io_example_builder', 'runnerrevision'),
        ];
        return [
            'source' => $source,
            'origin' => $origin,
            'question_version' => $version,
            'oracle_version_hash' => hash('sha256', serialize($identity)),
        ];
    }

    /**
     * Enforce a byte budget and accept only UTF-8 text for execution and feedback.
     *
     * @param string $value Candidate text.
     * @return bool Whether the text is UTF-8 and contains no null bytes.
     */
    public static function is_text(string $value): bool {
        return !str_contains($value, "\0") && preg_match('//u', $value) === 1;
    }

    /**
     * Create a Jobe request with trusted Python source and untrusted stdin kept separate.
     *
     * @param array $reference Reference program context.
     * @param string $input Student input for standard input.
     * @return array Jobe REST request.
     */
    public static function build_request(array $reference, string $input): array {
        if (strlen($input) > self::MAX_INPUT_BYTES || !self::is_text($input)) {
            throw new \moodle_exception('safe_invalid_input', 'local_io_example_builder');
        }
        return ['run_spec' => [
            'language_id' => 'python3',
            'sourcefilename' => 'example.py',
            'sourcecode' => $reference['source'],
            'input' => $input,
            'parameters' => self::LIMITS,
        ]];
    }

    /**
     * Execute one bounded job. Raw runner errors and credentials stay out of feedback.
     *
     * @param array $reference Reference program and runner context.
     * @param string $input Student input for standard input.
     * @return array Outcome and bounded standard output.
     */
    public static function run_reference(array $reference, string $input): array {
        $request = self::build_request($reference, $input);
        $oversize = false;
        $response = self::request($reference['origin'], 'runs', $request, $oversize);
        return self::interpret_response($response, $oversize);
    }

    /**
     * Interpret a raw Jobe REST response into bounded plugin outcomes.
     *
     * @param array|null $response Decoded Jobe response, or null on transport failure.
     * @param bool $oversize Whether the HTTP response exceeded the byte limit.
     * @return array Outcome and bounded standard output.
     */
    public static function interpret_response(?array $response, bool $oversize = false): array {
        if ($oversize) {
            return ['output' => '', 'outcome' => 'output_limit'];
        }
        if ($response === null || !isset($response['outcome'])) {
            return ['output' => '', 'outcome' => 'infrastructure_error'];
        }
        if ($response['outcome'] === self::JOBE_BUSY) {
            return ['output' => '', 'outcome' => 'runner_busy'];
        }
        if ($response['outcome'] === self::JOBE_INTERNAL_ERROR) {
            return ['output' => '', 'outcome' => 'infrastructure_error'];
        }
        if (
            $response['outcome'] !== self::JOBE_SUCCESS || !is_string($response['stdout'] ?? null) ||
                trim((string) ($response['stderr'] ?? '')) !== ''
        ) {
            return ['output' => '', 'outcome' => 'runtime_error'];
        }
        $output = $response['stdout'];
        if (strlen($output) > self::MAX_OUTPUT_BYTES || !self::is_text($output)) {
            return ['output' => '', 'outcome' => 'output_limit'];
        }
        return ['output' => rtrim($output), 'outcome' => 'success'];
    }

    /**
     * Check connectivity without dispatching a job.
     */
    public static function runner_ready(): bool {
        $origin = self::configured_origin();
        $languages = $origin === '' ? null : self::request($origin, 'languages');
        foreach ($languages ?? [] as $language) {
            if (is_array($language) && ($language[0] ?? null) === 'python3') {
                return true;
            }
        }
        return false;
    }

    /**
     * Call the fixed Jobe REST resource with Moodle's URL security checks.
     *
     * @param string $origin Configured Jobe HTTPS origin.
     * @param string $resource Jobe REST resource.
     * @param array|null $payload POST request body, or null for GET.
     * @param bool $oversize Set to true when the response exceeds the byte limit.
     * @return array|null Decoded response, or null on request failure.
     */
    private static function request(
        string $origin,
        string $resource,
        ?array $payload = null,
        bool &$oversize = false
    ): ?array {
        global $CFG;

        require_once($CFG->libdir . '/filelib.php');
        $curl = new \curl();
        $headers = ['Accept: application/json', 'Content-Type: application/json; charset=utf-8'];
        $key = (string) get_config('local_io_example_builder', 'jobe_api_key');
        if ($key !== '' && !preg_match('/^[!-~]{1,255}$/D', $key)) {
            return null;
        }
        if ($key !== '') {
            $headers[] = 'X-API-KEY: ' . $key;
        }
        $curl->setHeader($headers);
        $body = '';
        $options = [
            'CURLOPT_CONNECTTIMEOUT' => 2,
            'CURLOPT_TIMEOUT' => self::HTTP_TIMEOUT,
            'CURLOPT_FOLLOWLOCATION' => false,
            'CURLOPT_SSL_VERIFYPEER' => true,
            'CURLOPT_SSL_VERIFYHOST' => 2,
            'CURLOPT_RETURNTRANSFER' => false,
            'CURLOPT_WRITEFUNCTION' => static function ($handle, string $chunk) use (&$body, &$oversize): int {
                if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE_BYTES) {
                    $oversize = true;
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ];
        $url = $origin . '/jobe/index.php/restapi/' . $resource;
        try {
            if ($payload === null) {
                $curl->get($url, [], $options);
            } else {
                $curl->post($url, json_encode($payload, JSON_THROW_ON_ERROR), $options);
            }
            if ($curl->get_errno() !== 0 || (int) ($curl->get_info()['http_code'] ?? 0) !== 200) {
                return null;
            }
            $result = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
            return is_array($result) ? $result : null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
