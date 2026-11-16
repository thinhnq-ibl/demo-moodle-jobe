# Quy cách quay — Nhìn rõ thao tác, kết quả và toàn bộ trang

Áp dụng cho thiết kế 1.4. Ưu tiên khả năng theo dõi của hội đồng. Mục tiêu ban đầu khoảng 3 phút; lịch dựng mới **210 giây (3:30)** dành thêm thời gian đọc. Đây là phân bổ thiết kế, chưa phải thời lượng video đo thực tế.

## 1. Khung hình và chữ

- Video 1920 × 1080, 30 fps; viewport trang 1920 × 920 đặt nguyên vẹn vào canvas video, chừa dải 64 px phía trên và 96 px phía dưới. Khi ghép, giữ toàn bộ khung, đúng tỷ lệ; không dùng chế độ phóng to để lấp khung làm mất mép trên/dưới.
- Cỡ chữ nội dung mục tiêu 18 px; bảng và mã tối thiểu 16 px ở độ phân giải xuất. Xem thử trên màn hình trình chiếu thực tế; nếu khó đọc, tăng chữ và chia cảnh.
- Không thu nhỏ trang dài để ép đầu và cuối vào cùng một màn hình. Video thể hiện chiều dài trang qua các vị trí cuộn nối tiếp.
- Khi quay đầu trang: thấy trọn tiêu đề, tên bài/câu hỏi, thanh điều hướng và nhãn vai. Khi quay cuối trang: cuộn đúng đáy, thấy trọn phần cuối nội dung và footer Moodle nếu trang có footer. Bảng và hộp thoại không bị cắt cột hoặc mất nút lưu.
- Đối tượng cần đọc cách mép viewport và thanh cố định ít nhất 48 px khi bố cục cho phép. Nếu gần đáy trang không thể tạo khoảng trống, giữ nguyên đáy; dời chú thích, không che footer.

## 2. Nhịp thao tác

| Loại nội dung | Thời gian đứng yên tối thiểu sau khi đã hiển thị ổn định |
|---|---|
| Header, tên bài, vai hoặc tab mới | 3 giây |
| Input và dự đoán vừa nhập xong | 4 giây |
| Một kết quả sai/đúng, có ID và thời gian | 6 giây |
| Hai lượt thử cạnh nhau | 6 giây |
| Lý do của từng lượt đã lưu | 6 giây mỗi lượt |
| Câu hỏi giải trình hoặc câu trả lời | 7 giây |
| Nhận xét cuối cùng và trạng thái duyệt | 8 giây |
| Footer/đáy trang cần chứng minh | 3 giây |

Các khoảng đọc có thể trùng nhau nếu cùng nội dung nằm trong một khung đứng yên; không cộng thời gian cuộn/chờ tải vào thời gian đọc. Chỉ giữ một mục tiêu nhấn mạnh mỗi lúc. Trỏ chuột khoảng một giây trước khi bấm; sau khi bấm phải chờ dữ liệu ổn định rồi mới tính thời gian dừng.

Đoạn dài được dán vào ô, sau đó giữ khung cho người xem đọc. Không tua nhanh phản hồi, nhận xét hoặc bảng kết quả. Không nhập liên tục rồi chuyển trang ngay khi người xem chưa kịp nhìn nội dung.

## 3. Cuộn có kiểm soát

- Bắt đầu mỗi trang plugin mới bằng đầu trang, rồi xuống vùng đang thao tác. Trước khi rời lần giới thiệu giao diện giảng viên/sinh viên, có cảnh nhìn rõ đáy trang. Các lần quay lại cùng trang chỉ định vị vùng cần xem; không lặp hành trình từ đầu tới cuối.
- Tốc độ cuộn mục tiêu **200–300 px/giây**, mỗi chặng không quá **30% chiều cao viewport**, giữ phần nội dung chồng nhau ít nhất 50% giữa hai vị trí.
- Sau mỗi chặng dừng khoảng 1,5 giây để định hướng; tới nội dung quan trọng thì dừng theo bảng thời gian đọc. Chờ hết chuyển động mới bấm hoặc đọc số liệu.
- Không cuộn nhanh từ đầu xuống đáy, không vừa cuộn vừa chuyển tab, không dùng nhiều lệnh cuộn ngược chiều liên tiếp.
- Nếu vùng cách xa hơn hai màn hình: quay đủ hành trình trong bản gốc; bản dựng có thể cắt phần không liên quan bằng chuyển cảnh ngắn, giữ cùng vai, tên trang và nhãn “Cuộn xuống phần kết quả”. Giữ nguyên thứ tự đầu → giữa → cuối; phần bị bỏ không được chứa bước làm thay đổi kết quả. Phần giới thiệu trang plugin phải đi đủ các vùng nội dung chính, không bỏ một khối chức năng chưa từng xuất hiện.
- Với khung cuộn riêng trong bảng/textarea/modal, phân biệt rõ cuộn bên trong và cuộn toàn trang. Quay đủ đầu/cuối đoạn cần đọc; nếu quá dài, mở chi tiết thay vì cuộn chữ liên tục trong ô hẹp.

## 4. Các cảnh cần có đầu, giữa và cuối

| Giao diện | Đầu trang | Vùng giữa | Cuối trang |
|---|---|---|---|
| Giảng viên lần đầu | Tiêu đề, câu hỏi, các tab | Chế độ giảng viên duyệt; các khối giao diện chính | Nút lưu cuối khối/trang, footer nếu có |
| Sinh viên lần đầu | Tên bài, đề bài, các tab | Form input/dự đoán/lý do | Nút chạy, lịch sử và footer nếu có |
| Thẩm định | Tiêu đề đúng đóng góp, đúng sinh viên | Lý do, giải trình, quyết định, nhận xét | Toàn bộ nút lưu; nếu modal dài phải nhìn rõ phần cuối modal |
| Kho chung | Tên tab và tên câu hỏi | Đúng testcase, input/output, người đóng góp | Đáy bảng không bị cắt; footer nếu đây là lần giới thiệu vùng cuối chưa quay |
| Mở lại dữ liệu | Tên câu hỏi, lịch sử | Hai lượt khác ID, lý do riêng sau tải trang | Dòng cuối và các thao tác chi tiết còn trong khung |

Không yêu cầu header và footer của trang dài cùng xuất hiện trong một frame. Yêu cầu là toàn bộ phần đầu/cuối và nội dung chính được ghi nhận rõ qua chuỗi cảnh có định hướng. Với trang Moodle chỉ đi ngang để điều hướng, giữ tên trang và nút đích; thời gian giới thiệu toàn bộ ưu tiên các giao diện plugin.

## 5. Cảnh kiểm chứng đã lưu — 02:54 đến 03:20

Ngân sách 26 giây dự kiến:

1. 0–4 giây: quay lại phiên sinh viên, tải lại lịch sử, đợi trang ổn định.
2. 4–10 giây: đứng yên, thấy hai dòng cùng input -7; True/không khớp và False/khớp, ID và thời điểm riêng.
3. 10–17 giây: mở lý do R1, giữ tối thiểu 6 giây sau khi mở.
4. 17–24 giây: mở lý do R2, giữ tối thiểu 6 giây sau khi mở.
5. 24–26 giây: giữ bảng, trỏ lượt cũ vẫn còn; chuẩn bị chuyển sang kết quả cuối.

Các thao tác mở chi tiết phải là dữ liệu đã lưu, không phải nội dung form đang nhập. Nếu tải trang mất hơn ngân sách, tăng cảnh theo thời gian thực tế; không rút các khoảng đọc tối thiểu. Cảnh cuối 03:20–03:30 mở phần phản hồi và giữ ít nhất 8 giây sau ổn định.

## 6. Quy tắc giữ thời lượng

- Quay bản gốc đủ chậm và đủ vùng trang; bản gốc có thể dài hơn bản dựng.
- Rút màn chờ tải không có thông tin, đoạn điều hướng lặp, lời dẫn lặp. Không bỏ bước lưu, thay đổi trạng thái hoặc bằng chứng nhân quả.
- Không tăng tốc video toàn cảnh, không rút thời gian đọc và không giảm cỡ chữ để ép về 180 giây.
- Nếu rehearsal cho thấy 210 giây vẫn thiếu, nới bản dựng theo thời gian cần đọc và ghi nhận thời lượng thật. Mốc khoảng 3 phút là định hướng; không tuyên bố bản 210 giây đã kiểm chứng khi chưa quay.

## 7. Kiểm tra video trước khi trình chiếu

- Xem bản MP4 ở tốc độ 1× trên kích thước trình chiếu dự kiến. Người xem thử phải chỉ được vai đang dùng, testcase, lần sai/đúng, lý do, quyết định và testcase trong kho mà không cần dừng video để đọc.
- Lấy frame đầu, giữa và cuối các trang plugin chính; kiểm tra header, footer, cột bảng, nút lưu và dấu tiếng Việt không bị cắt/che. Ảnh toàn trang chỉ dùng bổ sung khi kiểm tra, không thay chuỗi cảnh video.
- Kiểm tra riêng các đoạn cuộn: không giật, không nhảy mục tiêu, không làm mất định hướng; khi đọc kết quả thì trang đứng yên.
- Kiểm tra lời dẫn/chú thích khớp thao tác; không đổi vai khi câu đang giải thích kết quả của vai trước.
- Đo thời gian đứng yên từ video xuất cuối, không chỉ dựa vào wait trong recorder. Ghi hình, cắt ghép và phụ đề đều có thể làm thay đổi khoảng đọc.

Đây là tiêu chí thiết kế và nghiệm thu; chưa phải báo cáo video đã đạt.

## 8. Nhãn vai ở góc màn hình

- Nội dung đúng theo yêu cầu: **Giáo Viên** hoặc **Sinh Viên**. Chữ đậm DejaVu Sans 28 px màu tối; giáo viên nền xanh xám nhạt #DCE4EB, chữ #334155; sinh viên nền xanh lá xám nhạt #DFE7E3, chữ #3E514A. Chữ xác định vai, màu hỗ trợ nhận biết.
- Vị trí mặc định góc trên bên trái, cách trái 32 px và cách trên 17 px, nằm trong dải 64 px ngoài vùng trang trong khung 1920 × 1080. Giữ nhãn suốt cảnh, kể cả đang cuộn, tải lại hoặc mở hộp thoại. Không chỉ hiện lúc chuyển cảnh.
- File nhan-vai-tro.ass chứa lớp nhãn góc, độc lập với chu-thich-man-hinh.srt cho nội dung cảnh. Nhãn ASS cần được ghép cố định vào hình ở bản MP4 cuối để không phụ thuộc người xem bật phụ đề; chỉ đính kèm file ASS chưa đủ.
- Đổi nhãn đúng frame đổi vai; không để nhãn giáo viên trên thao tác sinh viên hoặc ngược lại. Cảnh trung tính đầu 4 giây không gắn vai. Không suy ra vai từ tên trang: lấy đúng phiên tài khoản đang thao tác.
- Khi kiểm tra bố cục, nhãn không được che tiêu đề, logo Moodle, tên tài khoản, tab hoặc nút. Nếu góc trái bị chiếm, chọn góc phải trống trước khi dựng và cập nhật Alignment/Margin của cả hai style ASS; giữ cùng vị trí mới xuyên suốt, không để nhãn chạy theo con trỏ.
- Kiểm tra riêng các mốc 00:04, 00:31, 01:48, 02:05, 02:22, 02:54. Cùng vai qua nhiều cảnh phải giữ nhãn liên tục. Thời lượng tổng vẫn 3:30.
- Chưa ghép nhãn vào video trong lần thiết kế này; cần xem frame thật của bản xuất để xác nhận tiếng Việt, màu, vị trí và đúng vai.
