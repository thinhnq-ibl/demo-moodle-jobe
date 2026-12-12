# Chạy thử I/O Example Builder (Moodle 5.3 LTS)

Môi trường demo này chạy **Moodle 5.3 LTS** (`PHP 8.4`, `MariaDB 11.4`), CodeRunner `v5.10.6` và hai thành phần I/O Example Builder: `local_io_example_builder` `2.5.0-beta` và `quizaccess_io_example_builder` `2.4.0-beta`.

## Khởi động

Clone nhánh `mvp` rồi chạy với Docker Compose v2:

```bash
git clone --branch mvp --single-branch https://github.com/thinhnq-ibl/demo-moodle-jobe.git
cd demo-moodle-jobe
docker compose up --build -d
docker compose logs -f moodle
```

Mở Moodle tại [http://localhost:8081](http://localhost:8081) sau khi log báo `Moodle and I/O Example Builder are ready.`. Tài khoản demo là `admin` / `AdminPassword123!`. Có thể đặt `MVP_ADMIN_PASSWORD` trước lần khởi động đầu tiên và `MVP_PORT=8082` nếu cổng `8081` đang được dùng.

Môi trường sử dụng hai máy chủ Jobe tách biệt: `grading-jobe` cho CodeRunner và `builder-jobe` sau proxy TLS HTTPS (`https://builder-tls`) dành riêng cho I/O Example Builder. Cấu hình `curlsecurityblockedhosts` giữ các dải chặn mặc định và chỉ mở đúng địa chỉ proxy TLS trong mạng nội bộ của demo.

## Kiểm thử trên Moodle

1. Đăng nhập quản trị và mở [trang kiểm tra kết nối Jobe](http://localhost:8081/local/io_example_builder/health.php). Kiểm tra runner phản hồi và hỗ trợ Python 3.
2. Tạo khóa học và ghi danh hai tài khoản học viên (có thể thêm tài khoản giảng viên / trợ giảng). Tạo Quiz luyện tập với **Maximum grade = 0**, tắt giới hạn thời gian và dùng **No groups**. Bật **I/O Example Builder** trong thiết lập Quiz.
3. Thêm câu CodeRunner loại **Python 3** hoặc **Python 3 with input**. Thử đề bài đọc một số nguyên và in gấp đôi với lời giải mẫu `print(2 * int(input()))`.
4. Trong trang cấu hình chính sách của I/O Example Builder, bật kiểm tra qua **standard input** cho câu hỏi và thiết lập tùy chọn hiển thị output ở phản hồi riêng / kho chung.
5. Đăng nhập học viên 1, mở I/O Example Builder từ trang Quiz. Nhập input `7`, output kỳ vọng `14`, mô tả quy tắc và kiểm tra phản hồi khớp rồi gửi vào kho. Thử `8 → 17` để kiểm tra phản hồi sai.
6. Đăng nhập học viên 2, gửi lại `7 → 14` và xác nhận kho chỉ hiển thị một bản. Thử tải tệp `.txt`/`.md` cho phần khai báo AI và xác nhận chỉ giảng viên xem được nội dung văn bản đã thoát HTML.

Tắt môi trường bằng `docker compose down`. Báo lỗi hoặc đóng góp tại [GitHub Issues](https://github.com/thinhnq-ibl/demo-moodle-jobe/issues).
