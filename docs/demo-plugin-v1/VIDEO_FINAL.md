# MP4 demo plugin V1 — Bản cuối

Tệp: [demo_testcase_exchange_v1_final_v3.mp4](../../verification_evidence/delivery/demo_testcase_exchange_v1_final_v3.mp4).

- Thời lượng thực tế: **240.13 giây**, khoảng **4 phút**. Dài hơn lịch 3:30 để giữ nhịp thao tác và khoảng đọc.
- Khung hình: 1920 × 1080, 30 fps; video H.264, yuv420p; track AAC im lặng, không có lời thu âm.
- Dung lượng: 14.25 MiB.
- Nhãn Giáo Viên / Sinh Viên màu xanh xám nhạt, chữ tối, cố định ở dải trên; phụ đề nội dung một dòng ngắn cho mỗi view, gắn trực tiếp ở dải dưới.
- Vùng Moodle 1920 × 920 được đặt nguyên vẹn giữa hai dải, không crop header/footer. Trang dài được quay qua các vị trí cuộn.
- Không có cảnh xuất CSV.

## Nội dung đã quay

Giáo viên vào khóa học/Quiz, mở và lưu câu hỏi, kiểm tra chế độ duyệt. Một sinh viên vào câu hỏi, Check hợp lệ với Correct / Passed all tests, tạo dự đoán sai rồi sửa đúng và gửi testcase. Giáo viên yêu cầu giải trình; sinh viên trả lời; giáo viên chấp thuận và nhận xét. Mở kho chung và tải lại lịch sử để đọc hai lượt dự đoán, lý do riêng cùng phản hồi cuối.

## Kiểm chứng

- Giải mã toàn bộ MP4 bằng FFmpeg kết thúc với exit code 0, không báo lỗi.
- FFprobe xác nhận codec, kích thước, fps, thời lượng và dung lượng trong defense-v1/ffprobe.json.
- Đã trích 42 frame để rà bố cục các cảnh; xem các bảng contact sheet và các frame rõ kết quả. Cảnh vào bài được quay lại với kiểm tra chặt Correct / Passed all tests; ảnh coderunner-valid.png lưu bằng chứng. Sau lần thay cuối đã giải mã toàn bộ MP4 và kiểm tra frame trong cảnh thay.
- DB chỉ đọc xác nhận lượt 126 dự đoán True, lượt 128 dự đoán False, cùng input -7; lý do riêng còn nguyên. Đóng góp 46 được duyệt, giải trình đã lưu, 3 chuyển trạng thái, 4 sao và nhận xét cuối, 1 canonical trong kho chung.
- Hai lượt dự đoán không đồng nghĩa với hai lần gọi Jobe; cache có thể được dùng.
- JavaScript syntax, Python compile, PHP lint và git diff --check đã qua. Các kiểm tra này không thay cho QA trên thiết bị trình chiếu thực tế.
- Video là demo trên khóa học riêng 14 / Quiz 80 / câu hỏi 789, không phải dữ liệu thực nghiệm nghiên cứu.

SHA-256: 430be28d3e73adf20d5e7a2e80ab5edb7bed59ecd5ac705660dfc752f4c10e5f

## Các điều chỉnh để quay dữ liệu thật

Đã thêm vùng lý do đầy đủ trong hộp duyệt, mở chi tiết lý do từng lượt, mở lại giải trình đã gửi phía sinh viên. Input lý do/giải trình lưu nguyên ký hiệu như n <= 1, vẫn escape khi hiển thị bằng Mustache. Các kết quả cũ ngoài bộ bài demo được giữ nguyên.

## Bản V3 theo góp ý

Mở đầu tại Dashboard giáo viên. Tất cả 12 view dùng một câu ngắn, như “Sinh viên vào bài”; bỏ dòng giải thích đường đi. Một lớp chữ được gắn từ WebM gốc, nhãn vai ở góc riêng; thư mục delivery chỉ có MP4, phụ đề rời ở vị trí khác. Đã rà ảnh đủ 12 view, ảnh mở đầu 0,2 giây và giải mã toàn bộ MP4 thành công.
