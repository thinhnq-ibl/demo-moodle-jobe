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
 * Vietnamese language strings.
 *
 * @package    local_io_example_builder
 * @copyright  2026 Nguyen Quoc Thinh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allcourses'] = 'Tất cả khóa học';
$string['cachedef_runnerstate'] = 'Trạng thái sẵn sàng của máy chủ Jobe dành riêng';
$string['configuretestcasecontributions'] = 'Cấu hình I/O Example Builder';
$string['contributetestcaseafterquiz'] = 'Tạo ví dụ input/output';
$string['coursehub'] = 'I/O Example Builder — Danh sách khóa học';
$string['featuredisabled'] = 'I/O Example Builder đang tắt cho bài Quiz này.';
$string['healthcheck'] = 'Trạng thái kết nối runner I/O Example Builder';
$string['inputmode'] = 'Chế độ input';
$string['inputtoolarge'] = 'Input vượt quá giới hạn kích thước đã cấu hình.';
$string['invalidcontext'] = 'Câu hỏi đã chọn không thuộc khóa học và Quiz này.';
$string['invalidjsoninput'] = 'Input không phải JSON hợp lệ theo chính sách của câu hỏi.';
$string['invalidrun'] = 'Lượt kiểm tra không tồn tại hoặc không thuộc về bạn.';
$string['io_example_builder:contribute'] = 'Gửi ví dụ đã kiểm chứng vào kho của lớp';
$string['io_example_builder:manage'] = 'Cấu hình chính sách Quiz và câu hỏi';
$string['io_example_builder:review'] = 'Xem ví dụ sinh viên đã gửi';
$string['io_example_builder:run'] = 'Kiểm tra ví dụ input/output với lời giải mẫu';
$string['io_example_builder:view'] = 'Xem I/O Example Builder';
$string['managepolicies'] = 'Cấu hình chính sách';
$string['maxinputbytes'] = 'Kích thước input tối đa theo byte';
$string['missingoracle'] = 'Câu hỏi chưa có lời giải tham chiếu của giảng viên.';
$string['mvp_ai_chatgpt'] = 'ChatGPT';
$string['mvp_ai_claude'] = 'Claude';
$string['mvp_ai_file_empty'] = 'Tệp đang trống. Hãy tải lên tệp có nội dung trao đổi với AI.';
$string['mvp_ai_file_invalid'] = 'Hãy dùng tệp .txt hoặc .md có thể đọc được và được mã hóa UTF-8.';
$string['mvp_ai_file_required'] = 'Hãy tải lên tệp .txt hoặc .md chứa nội dung trao đổi với AI.';
$string['mvp_ai_file_too_long'] = 'Tệp nội dung trao đổi với AI chỉ được chứa tối đa 12.000 ký tự.';
$string['mvp_ai_gemini'] = 'Gemini';
$string['mvp_ai_label'] = 'Bạn có dùng AI để tạo input và output kỳ vọng này không?';
$string['mvp_ai_legacy'] = 'Chưa có thông tin khai báo';
$string['mvp_ai_none'] = 'Không';
$string['mvp_ai_other'] = 'Khác';
$string['mvp_ai_other_name'] = 'Tên công cụ AI';
$string['mvp_ai_select'] = 'Chọn một phương án';
$string['mvp_ai_session'] = 'Nội dung trao đổi với AI';
$string['mvp_ai_session_hint'] = 'Tải lên tệp .txt hoặc .md mã hóa UTF-8, tối đa 12.000 ký tự. Nếu sửa ví dụ rồi kiểm tra lại, hãy đính kèm lại tệp. Bạn học không xem được nội dung này.';
$string['mvp_already_in_library'] = 'Kho ví dụ của lớp đã có input này. Hãy thử một input khác.';
$string['mvp_back_to_quiz'] = 'Quay lại bài Quiz';
$string['mvp_build'] = 'Tạo ví dụ input/output';
$string['mvp_check'] = 'Kiểm tra với lời giải mẫu';
$string['mvp_checkagain'] = 'Hãy kiểm tra lại ví dụ này trước khi gửi.';
$string['mvp_checking'] = 'Đang kiểm tra...';
$string['mvp_confirmempty'] = 'Đánh dấu ô tương ứng nếu input hoặc output cố ý để trống. Bỏ dấu chọn khi ô đã có dữ liệu.';
$string['mvp_duplicate'] = 'Hệ thống đã lưu bài gửi của bạn. Kho ví dụ đã có input này.';
$string['mvp_empty_input'] = 'Input này rỗng';
$string['mvp_empty_output'] = 'Chương trình không in gì';
$string['mvp_empty_value'] = '(rỗng)';
$string['mvp_enable'] = 'Bật I/O Example Builder cho bài Quiz này';
$string['mvp_exit_preview'] = 'Thoát chế độ xem thử';
$string['mvp_feedback'] = 'Kết quả kiểm tra';
$string['mvp_history'] = 'Các lượt kiểm tra gần đây';
$string['mvp_input'] = 'Input';
$string['mvp_input_stdin'] = 'Nhập dữ liệu mà chương trình đọc từ đầu vào chuẩn.';
$string['mvp_invalidai'] = 'Hãy khai báo việc dùng AI. Nếu chọn Khác, hãy nhập tên công cụ.';
$string['mvp_invalidpurpose'] = 'Hãy giải thích quy tắc hoặc ràng buộc mà ví dụ kiểm tra, tối đa 1.000 ký tự.';
$string['mvp_library'] = 'Kho ví dụ của lớp';
$string['mvp_limits'] = 'Giới hạn thực thi';
$string['mvp_match'] = 'Output kỳ vọng khớp với lời giải mẫu. Bạn có thể gửi ví dụ vào kho của lớp.';
$string['mvp_max_runs'] = 'Số lượt kiểm tra mỗi phút cho mỗi sinh viên';
$string['mvp_mismatch'] = 'Output kỳ vọng khác kết quả lời giải mẫu. Hãy xem lại quy tắc đang kiểm tra rồi thử lại.';
$string['mvp_mode_disabled'] = 'Tắt kiểm tra';
$string['mvp_mode_stdin'] = 'Dữ liệu đầu vào chuẩn';
$string['mvp_no_examples'] = 'Chưa có ví dụ để hiển thị.';
$string['mvp_no_questions'] = 'Chưa có câu hỏi CodeRunner mà bạn có thể truy cập.';
$string['mvp_norm_json'] = 'JSON (chuẩn hóa thứ tự khóa)';
$string['mvp_norm_raw'] = 'Giữ nguyên khoảng trắng (chuẩn hóa xuống dòng)';
$string['mvp_norm_trim'] = 'Cắt khoảng trắng đầu/cuối và cuối dòng';
$string['mvp_normalization'] = 'Chuẩn hóa input để nhận diện ví dụ trùng';
$string['mvp_open'] = 'Mở';
$string['mvp_prediction'] = 'Output kỳ vọng';
$string['mvp_publish'] = 'Gửi vào kho ví dụ của lớp';
$string['mvp_publishbusy'] = 'Hệ thống đang xử lý một lượt gửi khác. Hãy gửi lại.';
$string['mvp_published'] = 'Ví dụ của bạn đã được đưa vào kho của lớp.';
$string['mvp_publishing'] = 'Đang gửi...';
$string['mvp_purpose'] = 'Bạn muốn kiểm tra quy tắc hoặc ràng buộc nào của đề bài?';
$string['mvp_purpose_hint'] = 'Nêu quy tắc và giải thích vì sao bạn chọn input này và dự đoán output như vậy. Ví dụ: “Số 0 không phải số dương. Với input [0, -2], tôi dự đoán output là 0 vì danh sách không có số dương.”';
$string['mvp_question'] = 'Câu hỏi trong bài Quiz';
$string['mvp_question_settings'] = 'Cấu hình thực thi cho câu hỏi';
$string['mvp_quiz_settings'] = 'Cấu hình bài Quiz';
$string['mvp_reference_error'] = 'Lời giải mẫu không chạy được với ví dụ này. Hãy kiểm tra định dạng input hoặc thử lại sau.';
$string['mvp_reference_output'] = 'Output từ lời giải mẫu';
$string['mvp_show_private'] = 'Hiện output lời giải mẫu trong phản hồi riêng';
$string['mvp_show_shared'] = 'Hiện cả input và output trong kho của sinh viên';
$string['mvp_teacher_examples'] = 'Ví dụ sinh viên đã gửi';
$string['nav_testcase_bank'] = 'I/O Example Builder';
$string['pluginname'] = 'I/O Example Builder';
$string['policysaved'] = 'Đã lưu chính sách Quiz và câu hỏi.';
$string['privacy:metadata:contributions'] = 'Các ví dụ đã kiểm chứng được sinh viên gửi vào kho của lớp.';
$string['privacy:metadata:contributions:input_normalized'] = 'Dữ liệu đầu vào ví dụ đã qua chuẩn hóa.';
$string['privacy:metadata:contributions:oracle_output'] = 'Kết quả đầu ra của lời giải mẫu cho ví dụ này.';
$string['privacy:metadata:contributions:purpose'] = 'Quy tắc hoặc ràng buộc mà ví dụ kiểm tra.';
$string['privacy:metadata:contributions:status'] = 'Trạng thái công bố hoặc trùng lặp của ví dụ.';
$string['privacy:metadata:contributions:timecreated'] = 'Thời điểm gửi ví dụ vào kho.';
$string['privacy:metadata:contributions:user_id'] = 'ID người dùng Moodle của sinh viên đóng góp ví dụ.';
$string['privacy:metadata:jobe'] = 'Chương trình mẫu và input ví dụ được gửi tới Jobe sandbox dành riêng để thực thi; plugin không lưu chúng tại Jobe.';
$string['privacy:metadata:jobe:input'] = 'Input ví dụ truyền qua đầu vào chuẩn khi chạy sandbox.';
$string['privacy:metadata:jobe:source'] = 'Chương trình tham chiếu độc lập do tác giả câu hỏi cung cấp.';
$string['privacy:metadata:policies'] = 'Chính sách thực thi và chuẩn hóa theo từng câu hỏi.';
$string['privacy:metadata:policies:timecreated'] = 'Thời điểm tạo chính sách câu hỏi.';
$string['privacy:metadata:policies:timemodified'] = 'Thời điểm cập nhật chính sách câu hỏi gần nhất.';
$string['privacy:metadata:policies:updated_by'] = 'ID người dùng Moodle của giảng viên cập nhật chính sách.';
$string['privacy:metadata:quiz_settings'] = 'Cấu hình theo từng bài Quiz cho I/O Example Builder.';
$string['privacy:metadata:quiz_settings:timecreated'] = 'Thời điểm tạo cấu hình Quiz.';
$string['privacy:metadata:quiz_settings:timemodified'] = 'Thời điểm cập nhật cấu hình Quiz gần nhất.';
$string['privacy:metadata:quiz_settings:updated_by'] = 'ID người dùng Moodle của giảng viên cập nhật cấu hình Quiz.';
$string['privacy:metadata:runs'] = 'Các lượt kiểm tra ví dụ riêng của sinh viên với lời giải mẫu.';
$string['privacy:metadata:runs:ai_other'] = 'Tên công cụ AI khác do sinh viên khai báo.';
$string['privacy:metadata:runs:ai_session'] = 'Phần trao đổi với AI do sinh viên nộp cho ví dụ này.';
$string['privacy:metadata:runs:ai_tool'] = 'Khai báo của sinh viên về công cụ AI đã dùng cho ví dụ này.';
$string['privacy:metadata:runs:input_raw'] = 'Dữ liệu đầu vào thô dùng để kiểm tra ví dụ.';
$string['privacy:metadata:runs:oracle_output'] = 'Kết quả đầu ra thu được khi chạy lời giải mẫu.';
$string['privacy:metadata:runs:predicted_output'] = 'Kết quả đầu ra do sinh viên tự dự đoán.';
$string['privacy:metadata:runs:purpose'] = 'Quy tắc hoặc ràng buộc sinh viên muốn kiểm tra.';
$string['privacy:metadata:runs:timecreated'] = 'Thời điểm thực hiện lượt kiểm tra.';
$string['privacy:metadata:runs:user_id'] = 'ID người dùng Moodle của sinh viên đã thực hiện lượt kiểm tra.';
$string['privacy:path'] = 'I/O Example Builder';
$string['ratelimited'] = 'Bạn kiểm tra quá nhiều lần. Vui lòng chờ một phút rồi thử lại.';
$string['safe_daily_limit'] = 'Bạn đã đạt giới hạn 200 lượt kiểm tra trong 24 giờ gần nhất.';
$string['safe_execution_host'] = 'Địa chỉ HTTPS của Jobe dành riêng';
$string['safe_execution_host_help'] = 'Nhập một địa chỉ HTTPS cho cụm kiểm tra ví dụ, dùng tên máy chủ khác với cụm chấm CodeRunner. Chỉ nhập tên máy chủ và cổng nếu có.';
$string['safe_invalid_input'] = 'Hãy nhập dữ liệu UTF-8 hợp lệ và không có byte rỗng.';
$string['safe_invalid_output'] = 'Output kỳ vọng phải là văn bản UTF-8 hợp lệ và tối đa 16 KB.';
$string['safe_invalid_source'] = 'Lời giải mẫu phải là chương trình Python mã hóa UTF-8 trong giới hạn kích thước.';
$string['safe_policy_required'] = 'Giảng viên cần bật kiểm tra qua đầu vào chuẩn cho câu hỏi này.';
$string['safe_practice_only'] = 'Chỉ bật cho Quiz luyện tập có điểm tối đa bằng 0, không giới hạn thời gian làm bài và không dùng chế độ nhóm riêng biệt.';
$string['safe_question_help'] = 'Dùng lời giải mẫu Python 3 dạng chương trình độc lập đọc từ đầu vào chuẩn. Cách chuẩn hóa chỉ dùng để nhận diện input trùng.';
$string['safe_quiz_slots'] = 'Số lượt kiểm tra đồng thời mỗi Quiz';
$string['safe_quiz_slots_help'] = 'Giới hạn số lượt mà một Quiz có thể sử dụng cùng lúc.';
$string['safe_runner_busy'] = 'Hệ thống đang bận. Vui lòng thử lại sau ít giây.';
$string['safe_runner_healthy'] = 'Máy chủ Jobe dành riêng phản hồi và hỗ trợ Python 3.';
$string['safe_runner_required'] = 'Cần một máy chủ Jobe riêng qua HTTPS có Python 3. Hãy liên hệ quản trị viên Moodle để kiểm tra cấu hình.';
$string['safe_runner_revision'] = 'Phiên bản cấu hình runner';
$string['safe_runner_revision_help'] = 'Đổi giá trị này sau khi thay hoặc chỉnh cấu hình runner để làm mới bộ nhớ đệm output.';
$string['safe_site_slots'] = 'Số lượt kiểm tra đồng thời toàn Moodle';
$string['safe_site_slots_help'] = 'Chọn theo sức chứa của Jobe dành riêng. Yêu cầu vượt hạn mức được trả thông báo bận.';
$string['safe_unsupported_type'] = 'Bản này hỗ trợ câu hỏi CodeRunner dạng chương trình Python 3 độc lập đọc đầu vào chuẩn.';
$string['settings_jobe_api_key'] = 'Jobe API key';
$string['settings_jobe_api_key_desc'] = 'Khóa API của Jobe dành riêng cho plugin, nếu quản trị viên runner yêu cầu.';
$string['settings_jobe_heading'] = 'Jobe runner';
$string['settings_jobe_heading_desc'] = 'Cấu hình Jobe tách riêng dành cho việc kiểm tra ví dụ input/output.';
$string['status_approved'] = 'Đã đưa vào kho';
$string['status_duplicate'] = 'Trùng lặp';
$string['unexpectederror'] = 'Không thể hoàn tất thao tác. Vui lòng thử lại hoặc liên hệ quản trị viên.';
$string['view_as_student'] = 'Xem thử như sinh viên';
