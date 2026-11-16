> Cập nhật thực hiện: đã hoàn thành quay và xuất MP4. Các mục dưới giữ căn cứ rà soát trước triển khai; phần lý do/giải trình đã được bổ sung. Xem VIDEO_FINAL.md để biết kết quả thực tế.

# Đối chiếu thiết kế với sơ đồ 4.5

Ngày 16/11/2026, thiết kế 1.4. Đọc mã nguồn cục bộ; không sửa plugin, không reset fixture, không truy cập DB, chưa quay video trong lần này. Demo kiểm chứng kết quả bằng tải lại trang và mở bản ghi trên giao diện; không trình diễn xuất CSV.

## 1. Bằng chứng sáu nội dung

| Nội dung sơ đồ | Nguồn trong local_testcase_exchange | Dấu hiệu |
|---|---|---|
| Nhập input, dự đoán, lý do | templates/dashboard.mustache: runTestForm, test_input, predicted_output, purpose | Ba nội dung có trong form. |
| Đối chiếu lời giải chuẩn | index.php: expected_matches_oracle, run_outcome_label | Khớp / Không khớp Solution dựa trên dự đoán với tham chiếu, độc lập quyết định duyệt. |
| Input mới, output khớp | index.php: existing_canonical, can_contribute; template: btnCheckDuplicate; classes/testcase_service.php: submit_contribution() | Kiểm tra seed, đóng góp trước, canonical và dự đoán. Tra cứu hỗ trợ quan sát; kiểm tra phía hệ thống khi gửi mới quyết định. |
| Đề xuất và duyệt | index.php: contribute, teacher_review, explain; testcase_service.php: review(), resubmit_explanation() | Có cần giải trình, trả lời, duyệt, nhận xét và lịch sử. |
| Ngân hàng chung | template: tab_bank, approved_peer_testcases; index.php: approved_peer_inputs | Kho giảng viên có input/output/lý do; kho sinh viên công khai input đã duyệt, không mặc nhiên công khai output chuẩn. |
| Lưu dữ liệu nghiên cứu | testcase_service.php: create_run(), persist_run_record(); template: bảng lịch sử runs | Lưu dự đoán/lý do/input/tham chiếu; thay dự đoán tạo bản ghi mới. Giao diện lịch sử hiện có ID, thời điểm, input, dự đoán và kết quả đối chiếu. |

## 2. Giới hạn cần xử lý trước quay

- **Lý do đầy đủ:** purpose bị text-truncate ở bảng giảng viên; modal chưa có khối toàn bộ lý do. Cần hiển thị đầy đủ có escape/xuống dòng. Phần giải trình nối vào purpose đóng góp, tách với purpose gốc từng lượt thử.
- **Lý do từng lượt:** bảng lịch sử hiện chưa render purpose; bổ sung phần mở chi tiết lấy purpose và category từ đúng bản ghi run. Sau tải trang phải đọc lại được lý do cũ của R1 và lý do mới của R2, không dùng nội dung bản nháp hiện tại thay thế.
- **Giải trình đã gửi:** phía sinh viên đang có ô nhập khi cần giải trình và nhận xét giảng viên; cần vùng đọc lại giải trình đã lưu sau gửi/duyệt để chứng minh rõ câu trả lời còn tồn tại. Dùng purpose/hồ sơ thẩm định của đúng đóng góp, phân biệt với lý do gốc trong run.
- **Mọi lượt:** create_run() tái sử dụng lượt cũ khi user/question, input gốc, source, oracle version và dự đoán trùng nhau; khóa không gồm purpose. Chưa thể tuyên bố lưu từng lần bấm hoặc mọi thay đổi lý do. Nếu cần mức này, thêm nhật ký sự kiện trước phản hồi.
- **Quyết định được lưu:** sau tải lại, đối chiếu ID đóng góp, trạng thái duyệt, số sao và nhận xét giữa hai vai; nếu mở lịch sử thẩm định, lấy chuyển trạng thái từ reviews thay vì suy ra toàn bộ lịch sử từ trạng thái cuối.

Đây là yêu cầu thiết kế/triển khai, chưa phải các thay đổi đã hoàn thành.

## 3. Kiểm chứng trên bộ demo thật

1. Input chưa có trong seed/đóng góp/canonical đúng phạm vi; người học chưa đề xuất input này.
2. R1 giữ dự đoán True, lý do ban đầu, thời điểm; đối chiếu không khớp.
3. R2 khác R1, dự đoán False, lý do mới; R1 và lý do cũ nguyên vẹn. Kết quả Jobe có thể từ cache.
4. C1 tham chiếu R2; khi chờ duyệt chưa nằm trong danh sách đã duyệt.
5. Sau hỏi/đáp và duyệt: có lịch sử chuyển trạng thái, C1 ở kho một lần; R1/R2 không bị ghi đè.
6. Tải lại và mở từng ID: input, dự đoán, lý do, đối chiếu và thời điểm còn nguyên. Hai bản ghi chạy khác nhiều sự kiện thẩm định.
7. Sinh viên đọc lại được giải trình đã gửi, quyết định, số sao và nhận xét cuối sau tải trang; không gắn nhãn dữ liệu thật cho bảng mẫu.

Xuất CSV không thuộc phạm vi trình diễn hoặc điều kiện hoàn thành demo này. Chỉ cần màn hình chi tiết kết quả đã lưu rõ ràng, đọc được trên video.

## 4. Diễn giải trước hội đồng

“Lượt dự đoán sai vẫn được giữ để nghiên cứu tiến trình dự đoán và điều chỉnh. Nhánh đóng góp có điều kiện riêng: input mới, output khớp và được giảng viên duyệt. Tập dữ liệu nghiên cứu vì vậy rộng hơn tập testcase trong ngân hàng chung.”

Đây là minh họa cơ chế; chưa phải bằng chứng hiệu quả học tập hoặc suy luận mức năng lực.

## 5. Kiểm chứng khả năng theo dõi video

Thiết kế 1.4 dành 210 giây thay cho 180 giây, có khoảng đọc được bảo vệ cho từng cảnh trong timeline.json. Áp dụng quy-cach-quay.md: header/footer hiện đầy đủ qua chuỗi vị trí cuộn; tốc độ 200–300 px/giây; bảng kết quả đứng yên 6 giây, nhận xét cuối 8 giây. Kiểm tra MP4 1x và frame đầu/giữa/cuối trang plugin; đây là tiêu chí trước quay, chưa phải video đã đạt.
