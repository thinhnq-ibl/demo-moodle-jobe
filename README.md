# Chạy thử I/O Example Builder

Môi trường này dùng Moodle 4.4, CodeRunner và hai thành phần I/O Example Builder `local_io_example_builder` 2.4.4 beta và `quizaccess_io_example_builder` 2.3.3 beta.

## Khởi động

Clone nhánh `mvp` rồi chạy với Docker Compose v2.

```bash
git clone --branch mvp --single-branch https://github.com/thinhnq-ibl/demo-moodle-jobe.git
cd demo-moodle-jobe
docker compose up --build -d
docker compose logs -f moodle
```

Mở Moodle tại [http://localhost:8081](http://localhost:8081) sau khi log báo Apache đã khởi động. Tài khoản demo là `admin` / `AdminPassword123!`. Có thể đặt `MVP_ADMIN_PASSWORD` trước lần khởi động đầu tiên và `MVP_PORT=8082` nếu cổng 8081 đang được dùng.

Môi trường có cơ sở dữ liệu mới để tạo dữ liệu kiểm thử. Moodle dùng một Jobe cho CodeRunner và một Jobe riêng qua HTTPS để kiểm tra ví dụ. Máy chủ chỉ công bố cổng Moodle trên localhost. Cấu hình cURL giữ các dải chặn mặc định của Moodle 4.4 và cho phép đúng địa chỉ của proxy TLS trong mạng nội bộ của demo.

## Kiểm thử trên Moodle

1. Đăng nhập quản trị và mở [trang kiểm tra kết nối Jobe](http://localhost:8081/local/io_example_builder/health.php). Kiểm tra runner hỗ trợ Python 3.
2. Tạo khóa học và ghi danh hai tài khoản học viên. Tạo Quiz luyện tập với **Maximum grade = 0**, tắt giới hạn thời gian và dùng **No groups**. Bật **I/O Example Builder** trong thiết lập Quiz.
3. Thêm câu CodeRunner loại **Python 3** hoặc **Python 3 with input**. Thử đề bài đọc một số nguyên và in gấp đôi. Điền mã đáp án mẫu `print(2 * int(input()))`. Thêm testcase CodeRunner phù hợp nếu mẫu câu hỏi yêu cầu.
4. Trong trang chính sách của I/O Example Builder, cho phép kiểm tra bằng **standard input** cho câu hỏi và bật phản hồi riêng cùng kho ví dụ.
5. Đăng nhập một học viên và mở I/O Example Builder từ trang Quiz. Nhập input `7`, output dự đoán `14` và giải thích rằng chương trình nhân đôi số đã đọc. Kiểm tra phản hồi khớp và chia sẻ ví dụ. Thử input `8` với output dự đoán `17` để kiểm tra phản hồi khi dự đoán sai.
6. Đăng nhập học viên thứ hai. Nộp lại ví dụ `7 → 14` và kiểm tra kho chỉ có một bản. Nếu thử nộp hội thoại AI, dùng tệp TXT hoặc Markdown giả lập và kiểm tra nội dung chỉ xuất hiện ở phần nộp riêng.

Tắt môi trường bằng `docker compose down`. Dữ liệu kiểm thử vẫn có khi khởi động lại vì Compose sử dụng volume riêng.
