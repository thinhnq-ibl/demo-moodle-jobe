<?php
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../config.php');
$runs = array_values($DB->get_records('local_tce_runs', [
    'course_id' => 14, 'quiz_id' => 80, 'question_id' => 789, 'user_id' => 3,
], 'id ASC'));
if (count($runs) !== 2 || $runs[0]->predicted_output !== 'True' || $runs[1]->predicted_output !== 'False' ||
    trim($runs[0]->oracle_output) !== 'False' || trim($runs[1]->oracle_output) !== 'False' ||
    $runs[0]->purpose !== 'Kiểm tra số âm.' ||
    $runs[1]->purpose !== 'Số nguyên tố phải lớn hơn 1; kiểm tra nhánh n <= 1.') {
    throw new coding_exception('Saved run evidence mismatch');
}
$c = $DB->get_record('local_tce_contributions', ['id' => 46, 'course_id' => 14, 'question_id' => 789, 'user_id' => 3], '*', MUST_EXIST);
if ($c->status !== 'approved' || (int)$c->run_id !== (int)$runs[1]->id ||
    strpos($c->purpose, 'Nếu bỏ điều kiện n <= 1') === false) {
    throw new coding_exception('Saved contribution evidence mismatch');
}
$reviews = array_values($DB->get_records('local_tce_reviews', ['contribution_id' => $c->id], 'id ASC'));
if (count($reviews) !== 3 || $reviews[0]->to_status !== 'needs_explanation' ||
    $reviews[1]->to_status !== 'submitted' || $reviews[2]->to_status !== 'approved' ||
    (int)$reviews[2]->rating !== 4 ||
    $reviews[2]->review_note !== 'Lý do đã rõ. Em có thể bổ sung n = 0 và n = 1 để kiểm tra thêm các giá trị sát biên.') {
    throw new coding_exception('Saved feedback history mismatch');
}
$canonicalcount = $DB->count_records('local_tce_canonical', [
    'course_id' => 14, 'quiz_id' => 80, 'question_id' => 789, 'canonical_contribution_id' => $c->id,
]);
if ($canonicalcount !== 1) { throw new coding_exception('Canonical bank evidence mismatch'); }
echo json_encode([
    'verified' => true, 'scope' => ['course' => 14, 'quiz' => 80, 'question' => 789, 'student' => 3],
    'runs' => array_map(fn($r) => ['id' => (int)$r->id, 'input' => $r->input_raw,
        'prediction' => $r->predicted_output, 'purpose' => $r->purpose,
        'reference_output' => $r->oracle_output, 'timecreated' => (int)$r->timecreated], $runs),
    'approved_contribution' => (int)$c->id, 'saved_explanation' => $c->purpose,
    'review_transitions' => array_map(fn($r) => [$r->from_status, $r->to_status], $reviews),
    'final_rating' => 4, 'final_feedback' => $reviews[2]->review_note, 'canonical_count' => $canonicalcount,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
