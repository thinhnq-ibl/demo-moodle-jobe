# Demo plugin V1 — Thu thập dữ liệu với Testcase Exchange

Bản thiết kế **1.4**, ngày 16/11/2026, cập nhật theo **sơ đồ 4.5** người dùng cung cấp. Mục tiêu: **210 giây (3 phút 30 giây)**, một giảng viên, một sinh viên, một bài tập. Theo yêu cầu mới, demo tập trung **mở lại kết quả đã lưu trên giao diện**, không có thao tác xuất CSV.

**Thông điệp:** Mỗi lượt thử cung cấp dữ liệu dự đoán và lý do. Testcase có input mới, output khớp và được giảng viên duyệt sẽ bổ sung vào ngân hàng chung.

**Đã quay và xuất MP4 cuối cùng.** Xem [video và kết quả kiểm chứng](VIDEO_FINAL.md). Video thực tế khoảng 4 phút để giữ thời gian đọc; timeline 210 giây dưới đây là kế hoạch ban đầu.

## 1. Đủ hai nhánh trong sơ đồ

| Nội dung sơ đồ 4.5 | Thời gian | Bằng chứng trên màn hình |
|---|---|---|
| Nhập input, output dự đoán và lý do | 00:49–01:09 | Ba nội dung do sinh viên tự nhập trước phản hồi. |
| Đối chiếu với lời giải chuẩn | 01:09–01:25 | Nhãn Không khớp Solution ở lần dự đoán sai. |
| Input mới và output khớp | 01:25–01:48 | Tra cứu chưa có trong kho; lượt mới Khớp, nút gửi đóng góp. |
| Sinh viên đề xuất · Giảng viên duyệt | 01:25–02:39 | Gửi → hỏi thêm → trả lời → chấp thuận và nhận xét. |
| Ngân hàng testcase chung | 02:39–02:54 | Chính testcase vừa duyệt xuất hiện trong kho. |
| Lưu dữ liệu nghiên cứu: mọi lượt, dự đoán sai, lý do | Ghi ngay khi thử; kiểm chứng 02:54–03:20 | Hai bản ghi khác ID, cùng input, dự đoán True/False, lý do từng lượt, kết quả đối chiếu và thời điểm. |

**Nhánh lưu dữ liệu bắt đầu từ lượt thử, không đợi duyệt.** Cảnh dữ liệu ở cuối mở lại những gì đã ghi. Lượt sai không vào kho chung nhưng vẫn nằm trong dữ liệu nghiên cứu.

“Input mới” là mới đối với kho/đề xuất theo phạm vi và quy tắc chống trùng của hệ thống; không phải chưa xuất hiện trong lịch sử thử riêng. Do đó sửa output của cùng input vẫn có thể tạo lượt dự đoán mới và đủ điều kiện đề xuất.

## 2. Câu chuyện xuyên suốt

Giảng viên giao bài is_prime(n) trên miền mọi số nguyên, chuẩn bị lời giải tham chiếu và chọn chế độ giảng viên duyệt. Sinh viên chọn số âm -7, ban đầu dự đoán True. Plugin báo không khớp và lưu lượt sai.

Sinh viên sửa dự đoán thành False, làm rõ lý do, chạy lại. Tra cứu input chưa có trong kho rồi gửi đóng góp. Giảng viên hỏi lỗi mà testcase có thể phát hiện; sinh viên giải thích; giảng viên chấp thuận.

Hội đồng thấy testcase vào kho chung, đồng thời cả lượt sai và lượt sửa đúng vẫn nằm trong dữ liệu nghiên cứu. Kết thúc ở giao diện sinh viên nhận phản hồi.

## 3. Timeline khoảng 3 phút 30 giây

| Thời gian | Vai / cảnh | Thao tác nhìn thấy |
|---|---|---|
| 00:00–00:04 | Mở đầu · Hai nhánh dữ liệu | Tên plugin trên giao diện thật, nhãn hai nhánh. |
| 00:04–00:31 | Giảng viên · Giao bài | Dashboard → khóa học → Quiz; mở câu hỏi nháp; cho thấy đề và lời giải; lưu; vào plugin xác nhận chế độ duyệt. |
| 00:31–00:49 | Sinh viên · Vào plugin từ Moodle | Dashboard → khóa học → Quiz → attempt → câu hỏi → Check bài làm chuẩn bị sẵn → liên kết plugin. |
| 00:49–01:09 | Sinh viên · Nhập testcase và lý do | Nhập print(is_prime(-7)), dự đoán True, lý do Kiểm tra số âm., phân loại boundary; chạy. |
| 01:09–01:25 | Sinh viên · Dự đoán sai vẫn được lưu | Cuộn dòng mới nhất; giữ ID, thời gian và nhãn Không khớp Solution; tải lại trang và cho thấy cùng ID cùng dự đoán sai vẫn còn. |
| 01:25–01:48 | Sinh viên · Input mới, output khớp, đề xuất | Sửa False và lý do; chạy; thấy hai lượt. Khám phá testcase → tra input chưa có trong kho; quay lại gửi lượt mới nhất. |
| 01:48–02:05 | Giảng viên · Yêu cầu giải trình | Tải lại tab duyệt; đúng đề xuất; needs_explanation; nhập câu hỏi; lưu. |
| 02:05–02:22 | Sinh viên · Sinh viên trả lời | Tải lại contributions; đọc yêu cầu; nhập giải thích đã chuẩn bị; gửi lại. |
| 02:22–02:39 | Giảng viên · Duyệt và nhận xét | Tải lại; đọc giải trình đầy đủ; approved, rating 4, nhận xét; lưu. |
| 02:39–02:54 | Giảng viên · Ngân hàng chung | Tab bank, mục đóng góp được duyệt; chỉ đúng ID, input -7, output False, lý do và người đóng góp. |
| 02:54–03:20 | Sinh viên · Mở lại kết quả đã lưu | Trở lại phiên sinh viên, mở lịch sử và tải lại trang. Giữ hai dòng cùng input, khác ID, dự đoán True/False và đối chiếu sai/đúng. Mở chi tiết từng lượt để đọc lý do gốc và lý do đã sửa; giữ mỗi chi tiết ít nhất 6 giây. Không thực hiện tải tệp. |
| 03:20–03:30 | Sinh viên · Nhận phản hồi và kết thúc | Mở contributions; giữ trọn trạng thái đã duyệt, 4 sao và nhận xét thật ít nhất 8 giây sau khi hiển thị ổn định; kết thúc. |

Từ 00:49 đến hết dành **161/210 giây** cho testcase và hai nhánh sơ đồ. Đã tăng 30 giây so với bản 1.2 để có điểm dừng và đọc kết quả; đổi thưởng, bảng xếp hạng, nhập XML và hạ tầng dành cho clip phụ/phần hỏi đáp.

## 4. Lời dẫn để trình chiếu

**00:00–00:04.** “Testcase Exchange thu thập dữ liệu thử nghiệm và hỗ trợ xây dựng ngân hàng testcase chung.”

**00:04–00:31.** “Giảng viên giao bài kiểm tra số nguyên tố trên miền số nguyên, chuẩn bị lời giải tham chiếu và bật chế độ duyệt. Sinh viên sẽ tạo testcase cho chính bài tập này trong Moodle.”

**00:31–00:49.** “Sinh viên vào khóa học, mở Quiz và câu hỏi lập trình, kiểm tra bài làm rồi chọn Testcase Exchange.”

**00:49–01:09.** “Sinh viên nhập đầu vào âm bảy, dự đoán True và ghi lý do kiểm tra số âm. Đây là thông tin do sinh viên tự cung cấp trước khi nhận phản hồi.”

**01:09–01:25.** “Dự đoán chưa khớp với lời giải tham chiếu. Lượt thử và lý do vẫn được lưu, dù testcase chưa đủ điều kiện đề xuất.”

**01:25–01:48.** “Sinh viên sửa dự đoán thành False và làm rõ lý do. Lượt mới khớp; lượt cũ vẫn còn. Đầu vào chưa có trong kho nên em gửi đề xuất.”

**01:48–02:05.** “Giảng viên xem testcase và hỏi thêm: ca này giúp phát hiện lỗi cài đặt nào? Yêu cầu được gửi về cho sinh viên.”

**02:05–02:22.** “Sinh viên giải thích rằng ca số âm kiểm tra trường hợp cài đặt bỏ qua điều kiện n không lớn hơn một, rồi gửi lại.”

**02:22–02:39.** “Giảng viên đọc phần giải thích, chấp thuận testcase và gửi nhận xét cụ thể. Đối chiếu tự động và quyết định thẩm định là hai bước riêng.”

**02:39–02:54.** “Testcase được duyệt xuất hiện trong ngân hàng chung, với đầu vào, kết quả kỳ vọng và nguồn đóng góp. Đây là nhánh phát triển ngân hàng testcase.”

**02:54–03:20.** “Mở lại lịch sử sau khi tải trang, cả lượt dự đoán sai và lượt sửa đúng vẫn còn. Mỗi lượt giữ đầu vào, dự đoán, lý do và thời điểm riêng. Việc được duyệt không xóa lần thử sai.”

**03:20–03:30.** “Sinh viên nhận phản hồi; hệ thống giữ dữ liệu thử nghiệm và testcase được duyệt.”

Đọc thử trước khi thu âm; để khoảng lặng cho hội đồng đọc giao diện. SRT là nhãn cảnh ngắn, không phải toàn bộ lời dẫn.

## 5. Dữ liệu nhập sẵn và bảng nghiên cứu

Đề bài: “Viết hàm is_prime(n) trả về True nếu n là số nguyên tố, ngược lại False. n là số nguyên bất kỳ. Số nguyên tố phải lớn hơn 1.”

Dùng chế độ **testcode**, không nhập nguyên print(...) vào cấu hình stdin. Bài làm sinh viên và lời giải tham chiếu là bản đúng đã chạy thử; lỗi minh họa nằm ở output dự đoán, không cần sửa mã trong plugin.

| Nội dung | Lượt 1 | Lượt 2 |
|---|---|---|
| Input | print(is_prime(-7)) | Giữ nguyên |
| Output dự đoán | True | False |
| Lý do | Kiểm tra số âm. | Số nguyên tố phải lớn hơn 1; kiểm tra nhánh n <= 1. |
| Phân loại | Giá trị biên | Giá trị biên |
| Đối chiếu | Không khớp | Khớp |
| Xử lý | Giữ bản ghi nghiên cứu | Giữ bản ghi nghiên cứu; đề xuất nếu input mới |

Giảng viên hỏi: **“Ca này giúp phát hiện lỗi cài đặt nào?”**

Sinh viên trả lời: **“Nếu bỏ điều kiện n <= 1, một số cách cài đặt có thể trả về True cho số âm. Em chọn -7 để kiểm tra nhánh xử lý này.”**

Giảng viên chấp thuận, **4 sao**; nhận xét: **“Lý do đã rõ. Em có thể bổ sung n = 0 và n = 1 để kiểm tra thêm các giá trị sát biên.”**

Bảng chi tiết nghiên cứu cần bổ sung là màn hình **chỉ đọc, lấy từ dữ liệu thật**. Mẫu bố trí dưới đây chưa phải dữ liệu đã thu:

| Lượt | Thời điểm | Input | Dự đoán | Đối chiếu | Lý do |
|---|---|---|---|---|---|
| ID thật R1 | Thời gian thật | print(is_prime(-7)) | True | Không khớp | Kiểm tra số âm. |
| ID thật R2 | Thời gian thật | print(is_prime(-7)) | False | Khớp | Số nguyên tố phải lớn hơn 1; kiểm tra nhánh n <= 1. |

Chứng minh lưu kết quả bằng thao tác thật: tải lại trang, quay về tab lịch sử và mở đúng ID từng lượt. Hiển thị lý do của bản ghi tương ứng, không lấy giá trị đang nhập trong form để thay cho lý do đã lưu. Không cần tạo một màn hình nghiên cứu riêng; bổ sung phần mở chi tiết ngay dưới dòng lịch sử là đủ.

Các kết quả phải đọc được trong video:

- Lượt sai: ID, thời điểm, input -7, dự đoán True, nhãn không khớp và lý do ban đầu.
- Lượt sửa: ID khác, cùng input, dự đoán False, nhãn khớp và lý do đã cập nhật; lượt cũ vẫn còn.
- Đóng góp: đúng ID đề xuất, yêu cầu giải trình, câu trả lời được lưu và trạng thái cuối đã duyệt.
- Phản hồi: 4 sao và nhận xét cuối hiện lại sau khi tải trang trong tài khoản sinh viên.
- Kho chung: đúng testcase được duyệt xuất hiện một lần, có nguồn đóng góp và lý do.

Giữ hai dòng kết quả trong khung ít nhất 6 giây và phần lý do từng lượt ít nhất 6 giây. Nhãn “đã lưu” phải đi kèm việc mở lại dữ liệu thật sau tải trang. Chỉ dùng nhãn “2 lượt thử → 1 đóng góp được duyệt” khi bộ demo thật đúng như vậy. Xuất CSV nằm ngoài kịch bản và không phải điều kiện hoàn thành demo này.

## 6. Các điều chỉnh đã thực hiện để quay

1. **Lý do đầy đủ:** bảng giảng viên hiện rút gọn purpose; modal duyệt cần khối lý do/giải trình đầy đủ, escape và giữ xuống dòng.
2. **Chi tiết kết quả đã lưu:** bảng lịch sử hiện có ID, thời điểm, input, dự đoán và đối chiếu nhưng chưa hiển thị lý do từng lượt. Cần phần mở chi tiết từ bản ghi đã lưu để đọc đúng purpose và phân loại của từng ID sau tải trang. Phía sinh viên cũng cần đọc lại phần giải trình đã gửi sau khi thẩm định. Không dùng bản nháp trong form hoặc chú thích dựng thay dữ liệu thật. Không yêu cầu sửa chức năng xuất CSV để quay demo.
3. **Đơn vị “mọi lượt”:** mã hiện tái sử dụng lượt cũ nếu mã nguồn, input, dự đoán và phiên bản oracle trùng nhau. Chỉ sửa lý do rồi bấm lại cũng có thể tái sử dụng. Demo này giữ hai lượt dự đoán khác nhau. Nếu nghiên cứu cần từng lần bấm hoặc mọi thay đổi lý do, thêm nhật ký sự kiện riêng trước khi tuyên bố lưu đầy đủ; không cần chạy lại Jobe cho mỗi sự kiện.

Phần đọc lại lý do, giải trình và giữ nguyên ký hiệu so sánh đã được triển khai và kiểm chứng trên video/DB. Giới hạn về đơn vị “mọi lượt” vẫn áp dụng; demo này có hai dự đoán khác nhau. Xem VIDEO_FINAL.md.

Recorder cũ còn tìm student_code_ace, chưa có cảnh kho và kiểm chứng dữ liệu theo bản này. Template đang đọc không có tceLatestResultCard; dùng dòng lịch sử thực tế. Không coi record:demo-single là lệnh đã quay đúng kịch bản mới.

## 7. Quay và nghiệm thu

**Nhãn vai luôn hiện ở góc trên bên trái:** “Giáo Viên” nền xanh xám nhạt, “Sinh Viên” nền xanh lá xám nhạt, chữ đậm màu tối 28 px. Nhãn nằm trong dải riêng phía trên, ngoài vùng trang, và đứng yên khi cuộn/tải trang và đổi ngay cùng frame chuyển vai, bám tài khoản thật đang thao tác. Dùng nhan-vai-tro.ass để dựng nhãn theo timeline, độc lập chú thích nội dung SRT. Cảnh mở đầu trung tính 00:00–00:04 không gắn vai. Kiểm tra nhãn không che header hoặc nút; xem quy-cach-quay.md.

Áp dụng đầy đủ [quy cách quay](quy-cach-quay.md): cuộn 200–300 px/giây theo từng chặng; kết quả đứng yên tối thiểu 6 giây, nhận xét cuối 8 giây. Quay rõ đầu → nội dung chính → cuối trang plugin bằng các vị trí cuộn; giữ nguyên khung, không crop header/footer và không giảm chữ để ép toàn bộ trang vào một frame.

Mốc khoảng 3 phút ban đầu là định hướng. Bản dựng mục tiêu 3:30; nếu rehearsal cần thêm thời gian, nới theo kết quả thực tế. Cắt chờ tải và lời dẫn lặp trước, giữ thời gian đọc.

- Hai phiên đúng vai; lần đầu mỗi vai đi qua Dashboard → khóa học → Quiz. Sinh viên tiếp tục qua lượt làm/câu hỏi rồi vào plugin. Quay lại phiên cũ kèm nhãn vai, không nhập URL plugin trong video.
- Xuất 1920 × 1080, 30 fps. Chữ đọc được trên màn hình trình chiếu; chú thích không che bảng/nút. Dán đoạn dài; có thể cắt thời gian tải nhưng giữ thứ tự nhân quả.
- Dùng khóa học/Quiz demo riêng, kiểm tra input chưa có trong seed/canonical/đóng góp, cập nhật ID theo dữ liệu thật. Không chạy phần xóa dữ liệu recorder cũ trên lớp đang dùng.
- Rehearsal toàn vòng: sai → R1 → sửa dự đoán/lý do → R2 → tra cứu input mới → đề xuất → hỏi/đáp → duyệt → kho chung → mở lại R1/R2 sau tải trang → sinh viên nhận phản hồi.
- Trước duyệt, testcase chưa ở kho đã duyệt; sau duyệt, đúng ID xuất hiện một lần. R1/R2 và lý do từng lượt không bị ghi đè.
- Tải lại trang phải giữ đúng ID và nội dung từng lượt, phần giải trình đã gửi, trạng thái cuối và nhận xét. Phân biệt cache, bản ghi lượt thử và số lần thực thi Jobe; hai dự đoán không nhất thiết cần hai lượt Jobe.
- Xem lại MP4 hoàn chỉnh: đủ sáu nội dung sơ đồ, dữ liệu có cả lượt sai, đọc được lý do/nhận xét, khoảng 3 phút 30 giây, ưu tiên đủ thời gian đọc.

Video minh họa cơ chế thu thập và luồng sử dụng. Dự đoán sai là quan sát; tự nó chưa chứng minh mức năng lực hay hiệu quả học tập.

## 8. Tệp đi kèm

- VIDEO_FINAL.md: tệp MP4 cuối, thời lượng thực tế và bằng chứng kiểm chứng.
- timeline.json: 12 cảnh liên tục 0–210 giây, lời dẫn, thao tác và ánh xạ các ô sơ đồ.
- nhan-vai-tro.ass: nhãn góc “Giáo Viên” / “Sinh Viên” xuất hiện liên tục theo vai, đồng bộ timeline.
- chu-thich-man-hinh.srt: chú thích ngắn một dòng đồng bộ timeline.
- quy-cach-quay.md: nhịp đọc, cuộn, bố cục đầu/cuối trang và nghiệm thu video.
- doi-chieu-so-do.md: bằng chứng mã nguồn, giới hạn và kiểm chứng cần thực hiện.

Đã có video cuối và báo cáo VIDEO_FINAL.md; các mốc 210 giây là kế hoạch tham chiếu, thời lượng thực tế lấy từ FFprobe.

Bản giao mới nhất là V3 trong VIDEO_FINAL.md: bắt đầu tại Dashboard, mỗi view chỉ một câu phụ đề ngắn.
