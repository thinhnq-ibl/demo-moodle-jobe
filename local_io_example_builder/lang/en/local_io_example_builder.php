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
 * English language strings.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allcourses'] = 'All courses';
$string['cachedef_runnerstate'] = 'Isolated Jobe runner availability state';
$string['configuretestcasecontributions'] = 'Configure I/O Example Builder';
$string['contributetestcaseafterquiz'] = 'Build an I/O example';
$string['coursehub'] = 'I/O Example Builder — Course Hub';
$string['featuredisabled'] = 'I/O Example Builder is disabled for this Quiz.';
$string['healthcheck'] = 'I/O Example Builder runner health';
$string['inputmode'] = 'Input mode';
$string['inputtoolarge'] = 'The test input exceeds the configured size limit.';
$string['invalidcontext'] = 'The selected question does not belong to this course and Quiz.';
$string['invalidjsoninput'] = 'The input is not valid JSON for this question policy.';
$string['invalidrun'] = 'The example check does not exist or does not belong to you.';
$string['io_example_builder:contribute'] = 'Submit verified examples to the shared library';
$string['io_example_builder:manage'] = 'Configure Quiz and question policies';
$string['io_example_builder:review'] = 'View student example submissions';
$string['io_example_builder:run'] = 'Check input/output examples against the reference solution';
$string['io_example_builder:view'] = 'View I/O Example Builder';
$string['managepolicies'] = 'Configure policy';
$string['maxinputbytes'] = 'Maximum input size in bytes';
$string['missingoracle'] = 'The selected question has no teacher reference answer.';
$string['mvp_ai_chatgpt'] = 'ChatGPT';
$string['mvp_ai_claude'] = 'Claude';
$string['mvp_ai_file_empty'] = 'The AI conversation file is empty. Upload a file containing your exchange.';
$string['mvp_ai_file_invalid'] = 'Upload a readable UTF-8 .txt or .md file.';
$string['mvp_ai_file_required'] = 'Upload the AI conversation as a .txt or .md file.';
$string['mvp_ai_file_too_long'] = 'The AI conversation file must contain at most 12,000 characters.';
$string['mvp_ai_gemini'] = 'Gemini';
$string['mvp_ai_label'] = 'Did you use AI to prepare this input and expected output?';
$string['mvp_ai_legacy'] = 'No declaration recorded';
$string['mvp_ai_none'] = 'No';
$string['mvp_ai_other'] = 'Other';
$string['mvp_ai_other_name'] = 'Name of the AI tool';
$string['mvp_ai_select'] = 'Choose an option';
$string['mvp_ai_session'] = 'AI conversation';
$string['mvp_ai_session_hint'] = 'Upload the relevant prompts and replies as a UTF-8 .txt or .md file (up to 12,000 characters). Attach the file again when checking an edited example. Your classmates cannot see it.';
$string['mvp_already_in_library'] = 'An example with this input is already in the shared library. Try a different input.';
$string['mvp_back_to_quiz'] = 'Back to quiz';
$string['mvp_build'] = 'Create an input/output example';
$string['mvp_check'] = 'Check with the reference solution';
$string['mvp_checkagain'] = 'Check this example again before submitting it.';
$string['mvp_checking'] = 'Checking...';
$string['mvp_confirmempty'] = 'Select the empty value checkbox for an intentionally blank input or output. Clear the checkbox when the field contains a value.';
$string['mvp_duplicate'] = 'Your submission was saved. An example with this input is already in the shared library.';
$string['mvp_empty_input'] = 'The input is empty';
$string['mvp_empty_output'] = 'The program produces no output';
$string['mvp_empty_value'] = '(empty)';
$string['mvp_enable'] = 'Enable I/O Example Builder for this quiz';
$string['mvp_exit_preview'] = 'Exit student preview';
$string['mvp_feedback'] = 'Check result';
$string['mvp_history'] = 'Recent checks';
$string['mvp_input'] = 'Input';
$string['mvp_input_stdin'] = 'Enter the data the program reads from standard input.';
$string['mvp_invalidai'] = 'Choose whether you used AI. If you choose Other, enter the tool name.';
$string['mvp_invalidpurpose'] = 'Explain the rule or constraint this example tests in up to 1,000 characters.';
$string['mvp_library'] = 'Shared examples';
$string['mvp_limits'] = 'Execution limits';
$string['mvp_match'] = 'Your expected output matches the reference solution. You can submit this example to the shared library.';
$string['mvp_max_runs'] = 'Checks per student per minute';
$string['mvp_mismatch'] = 'Your expected output differs from the reference solution. Review the rule you are testing and try again.';
$string['mvp_mode_disabled'] = 'Checks disabled';
$string['mvp_mode_stdin'] = 'Standard input';
$string['mvp_no_examples'] = 'There are no examples to display.';
$string['mvp_no_questions'] = 'There are no accessible CodeRunner questions here.';
$string['mvp_norm_json'] = 'JSON (canonical key order)';
$string['mvp_norm_raw'] = 'Exact whitespace (line endings normalized)';
$string['mvp_norm_trim'] = 'Trim outer and trailing line whitespace';
$string['mvp_normalization'] = 'Input normalization for duplicate detection';
$string['mvp_open'] = 'Open';
$string['mvp_prediction'] = 'Expected output';
$string['mvp_publish'] = 'Submit to the shared library';
$string['mvp_publishbusy'] = 'Another submission is processing. Try submitting again.';
$string['mvp_published'] = 'Your example is now in the shared library.';
$string['mvp_publishing'] = 'Submitting...';
$string['mvp_purpose'] = 'Which rule or constraint in the problem are you testing?';
$string['mvp_purpose_hint'] = 'Name the rule and explain how your input and expected output test it. For example, “Zero is not positive. For the input [0, -2], I expect 0 because the list has no positive values.”';
$string['mvp_question'] = 'Quiz question';
$string['mvp_question_settings'] = 'Question execution settings';
$string['mvp_quiz_settings'] = 'Quiz settings';
$string['mvp_reference_error'] = 'The reference solution could not run this example. Check the input format or try again later.';
$string['mvp_reference_output'] = 'Reference output';
$string['mvp_show_private'] = 'Show reference output in private check feedback';
$string['mvp_show_shared'] = 'Show output alongside input in the student library';
$string['mvp_teacher_examples'] = 'Student submissions';
$string['nav_testcase_bank'] = 'I/O Example Builder';
$string['pluginname'] = 'I/O Example Builder';
$string['policysaved'] = 'The Quiz and question policy was saved.';
$string['privacy:metadata:contributions'] = 'Verified examples submitted by students to the shared library.';
$string['privacy:metadata:contributions:input_normalized'] = 'Normalized example input text.';
$string['privacy:metadata:contributions:oracle_output'] = 'Output generated by the reference solution for this input.';
$string['privacy:metadata:contributions:purpose'] = 'The stated rule or constraint tested by the example.';
$string['privacy:metadata:contributions:status'] = 'Current publication or duplicate status.';
$string['privacy:metadata:contributions:timecreated'] = 'Timestamp when the contribution was submitted.';
$string['privacy:metadata:contributions:user_id'] = 'The Moodle user ID of the contributing student.';
$string['privacy:metadata:jobe'] = 'The reference program and example input are sent to the dedicated Jobe sandbox for execution and are not persisted there by this plugin.';
$string['privacy:metadata:jobe:input'] = 'The example input passed to standard input during execution.';
$string['privacy:metadata:jobe:source'] = 'The standalone reference program supplied by the question author.';
$string['privacy:metadata:policies'] = 'Per-question execution and normalization policies.';
$string['privacy:metadata:policies:timecreated'] = 'Timestamp when the policy was created.';
$string['privacy:metadata:policies:timemodified'] = 'Timestamp when the policy was last modified.';
$string['privacy:metadata:policies:updated_by'] = 'The Moodle user ID of the teacher who last updated the policy.';
$string['privacy:metadata:quiz_settings'] = 'Per-quiz settings for I/O Example Builder.';
$string['privacy:metadata:quiz_settings:timecreated'] = 'Timestamp when the quiz settings were created.';
$string['privacy:metadata:quiz_settings:timemodified'] = 'Timestamp when the quiz settings were last modified.';
$string['privacy:metadata:quiz_settings:updated_by'] = 'The Moodle user ID of the teacher who last updated the quiz settings.';
$string['privacy:metadata:runs'] = 'Private example checks performed by students against the reference solution.';
$string['privacy:metadata:runs:ai_other'] = 'Name supplied for an AI tool outside the offered choices.';
$string['privacy:metadata:runs:ai_session'] = 'The student-provided conversation excerpts used to prepare this example.';
$string['privacy:metadata:runs:ai_tool'] = 'The student’s declaration of AI assistance for this example.';
$string['privacy:metadata:runs:input_raw'] = 'Raw input text submitted for example checking.';
$string['privacy:metadata:runs:oracle_output'] = 'Output obtained by executing the reference solution.';
$string['privacy:metadata:runs:predicted_output'] = 'Student-predicted expected output.';
$string['privacy:metadata:runs:purpose'] = 'The rule or constraint the student intended to test.';
$string['privacy:metadata:runs:timecreated'] = 'Timestamp when the example check was performed.';
$string['privacy:metadata:runs:user_id'] = 'The Moodle user ID of the student who performed the check.';
$string['privacy:path'] = 'I/O Example Builder';
$string['ratelimited'] = 'Too many checks. Please wait one minute and try again.';
$string['safe_daily_limit'] = 'You have reached 200 checks in the last 24 hours.';
$string['safe_execution_host'] = 'Dedicated Jobe HTTPS origin';
$string['safe_execution_host_help'] = 'Enter a single HTTPS origin for the isolated example-check pool. Use a hostname different from the CodeRunner grading pool and do not include the REST path.';
$string['safe_invalid_input'] = 'Enter valid UTF-8 input without null bytes.';
$string['safe_invalid_output'] = 'The expected output must be valid UTF-8 and no larger than 16 KB.';
$string['safe_invalid_source'] = 'The reference solution must be a UTF-8 Python program within the execution size limit.';
$string['safe_policy_required'] = 'An authorised teacher must enable standard-input checks for this question.';
$string['safe_practice_only'] = 'Use an ungraded quiz (maximum grade 0), with no time limit and without separate groups.';
$string['safe_question_help'] = 'Use a standalone Python 3 reference program that reads standard input. The selected normalization applies to duplicate detection.';
$string['safe_quiz_slots'] = 'Concurrent checks per quiz';
$string['safe_quiz_slots_help'] = 'Limits the runner capacity consumed by one quiz.';
$string['safe_runner_busy'] = 'The example checker is busy. Please try again shortly.';
$string['safe_runner_healthy'] = 'The dedicated Jobe runner responds and offers Python 3.';
$string['safe_runner_required'] = 'A dedicated HTTPS Jobe runner with Python 3 is required. Ask your Moodle administrator to check the configuration.';
$string['safe_runner_revision'] = 'Runner configuration revision';
$string['safe_runner_revision_help'] = 'Change this value after replacing or reconfiguring the isolated runner to invalidate cached outputs.';
$string['safe_site_slots'] = 'Concurrent checks across the site';
$string['safe_site_slots_help'] = 'Use a capacity that the dedicated runner can sustain. Additional requests are rejected promptly.';
$string['safe_unsupported_type'] = 'This release supports standalone Python 3 CodeRunner questions that read standard input.';
$string['settings_jobe_api_key'] = 'Jobe API key';
$string['settings_jobe_api_key_desc'] = 'API key for the dedicated Jobe runner, if required by its administrator.';
$string['settings_jobe_heading'] = 'Jobe runner';
$string['settings_jobe_heading_desc'] = 'Configure the isolated Jobe service reserved for I/O example checks.';
$string['status_approved'] = 'In the shared library';
$string['status_duplicate'] = 'Duplicate';
$string['unexpectederror'] = 'The operation could not be completed. Please try again or contact the administrator.';
$string['view_as_student'] = 'Preview as Student';
