# MP4 demo plugin V1 — Bản cuối 3:30

Tệp: [Demo_Plugin_V1_3m30.mp4](../../verification_evidence/delivery/Demo_Plugin_V1_3m30.mp4).

- Thời lượng: **210,000 giây**, 6.300 frame ở 30 fps.
- Khung hình: 1920 × 1080; H.264 Main, yuv420p, không B-frame; âm thanh AAC LC im lặng; faststart.
- Dung lượng: 16.54 MiB.
- Mở tại Dashboard. Tăng tốc đường đi vào bài cho cả giáo viên và sinh viên, cuộn nhanh hơn ở phần giáo viên ra đề.
- Bỏ phần giới thiệu cấu hình và các tab của giáo viên; giữ ra đề, duyệt và phản hồi.
- Nhãn Giáo Viên / Sinh Viên màu dịu ở góc trên, mỗi view có một phụ đề ngắn ở dải dưới. Không có phụ đề rời cùng tên trong thư mục giao video.
- Giữ vùng Moodle 1920 × 920 giữa hai dải, không crop mép khung hình. Trang dài xuất hiện qua các vị trí cuộn.
- Giữ đủ hai lượt dự đoán sai/đúng, lý do từng lượt, yêu cầu giải trình, câu trả lời, quyết định duyệt, kho chung và phản hồi. Không có cảnh xuất CSV.

## Kiểm chứng

Đã giải mã toàn bộ MP4 bằng FFmpeg, không có lỗi. FFprobe xác nhận 210 giây, 6.300 frame, H.264 Main và AAC LC. Đã phát thực bằng Chrome cài trên máy, kiểm tra thời gian và số frame tăng, tua tới 25%, 65%, 90% và tiếp tục phát thành công. Đã xem ảnh mở đầu, phần đề bài, lưu bài và kết quả đã lưu; kiểm tra ảnh của 12 cảnh.

- [Metadata FFprobe](../../verification_evidence/defense-v1/qa-3m30/ffprobe.json)
- [Manifest bản dựng](../../verification_evidence/demo_plugin_v1_3m30_manifest.json)
- [Ảnh kiểm tra bố cục](../../verification_evidence/defense-v1/qa-3m30/final-contact.jpg)
- [Bằng chứng dữ liệu đã lưu](../../verification_evidence/defense-v1/database-verification.json)

Chưa kiểm tra trực tiếp trong PowerPoint. Video dùng khóa học demo riêng 14 / Quiz 80 / câu hỏi 789, không phải dữ liệu thực nghiệm nghiên cứu. Lượt sai 126, lượt đúng 128 và đóng góp 46 đã được kiểm chứng; ba bước phản hồi, đánh giá 4 sao và một testcase trong kho chung được lưu.

SHA-256: 4431bbe9980a13fec3fa03255cb60e829edafeffc3f972333d6407edd47cfc51
