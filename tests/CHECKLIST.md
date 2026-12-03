# Kiểm thử tích hợp V3 trên XAMPP — kết quả mong đợi (chưa chạy MySQL)
Dùng bản sao DB. Ghi Đạt/Không đạt thực tế và ảnh minh chứng.

| ID | Thao tác | Kết quả mong đợi |
|---|---|---|
| IT01 | Cài mới nhanviet.sql trong DB trống | 17 bảng, dữ liệu mẫu, 4 tài khoản |
| IT02 | Sao lưu V2; import upgrade_v3.sql hai lần | 17 bảng, thêm 7 cột, dữ liệu cũ giữ nguyên, không trùng cột |
| IT03 | Admin/HR login, HR truy cập users/audit/backup | Admin đầy đủ; HR 403 các route quản trị |
| IT04 | NV001 login, thử đổi ID hồ sơ, hợp đồng, công, lương, KPI, avatar sang NV002 | Dashboard cá nhân, không trả dữ liệu NV002 (404/403) |
| IT05 | NV001 gọi create/edit/delete/export bằng URL hoặc POST có CSRF | 403, không sửa hồ sơ người khác hoặc chính mình |
| IT06 | NV001 check-in trong ca ngày chưa có công; gửi lại POST | Một bản ghi duy nhất; POST lại từ chối |
| IT07 | NV001 check-out, thử lại lần 2 | Tính giờ theo ca, ghi đi muộn/về sớm, không sửa sau checkout |
| IT08 | HR nhập công cho ngày không có check-in; thử ghi đè ngày có check-in | Lưu công thủ công; không ghi đè chấm công tự phục vụ |
| IT09 | NV001 gửi đơn từ hôm nay; sửa employee_id trong POST thành NV002 | Đơn vẫn gắn NV001; trùng đơn bị từ chối |
| IT10 | HR duyệt đơn, kiểm tra công từng ngày và thông báo; thử duyệt lần nữa | Đúng ngày nghỉ, thông báo chỉ cho NV001, lần hai bị từ chối |
| IT11 | Duyệt đơn chồng ngày đã có công | Rollback, không ghi đè, đơn còn chờ |
| IT12 | HR tạo ca, phân ca, tạo OT duyệt; kiểm tra NV001 chỉ thấy ca/OT mình | Đúng quan hệ, ca qua đêm và OT > 12h bị từ chối |
| IT13 | Tính nháp kỳ trước, kiểm tra công thức; NV001 truy cập nháp | Số tiền đúng, NV001 không thấy nháp |
| IT14 | Sửa công/OT sau khi tính nháp, chốt | Bị yêu cầu tính lại; kỳ hiện tại chưa được chốt |
| IT15 | Tính lại, chốt kỳ đã kết thúc | Có closed_at, thông báo, PDF tải được; không sửa/xóa lương, công, OT, ca kỳ chốt |
| IT16 | Chốt số liệu V2 ở kỳ cũ | Giữ base_salary, allowance, deduction, net_salary cũ; nhân viên xem được |
| IT17 | NV001 tải PDF NV002; thử tài khoản khác tải avatar NV001 | 403/404, không rò dữ liệu |
| IT18 | HR cập nhật ảnh JPEG/PNG hợp lệ, thử file PHP/SVG hoặc >1MB | Ảnh hợp lệ hiển thị; tệp sai bị từ chối |
| IT19 | HR gửi thông báo NV001, NV002 thử đánh dấu ID đó | NV002 không sửa được; NV001 đánh dấu đã đọc |
| IT20 | Admin xem audit; HR thử truy cập | Ghi hành động, không chứa mật khẩu; HR 403 |
| IT21 | Admin reset mật khẩu NV001 đang login ở trình duyệt khác | Mật khẩu mới đúng; phiên cũ bị hủy |
| IT22 | HR chuyển nhân viên nghỉ việc; nhân viên truy cập | Phiên bị hủy, không đăng nhập lại được |
| IT23 | Admin xuất JSON và nhập lại đúng file; sửa một bản ghi hiện có rồi nhập | File hợp lệ; skip bản ghi giống; bản khác gây rollback |
| IT24 | Restore JSON thiếu bản ghi độc lập trên DB bản sao | Thêm ID thiếu, không xóa/ghi đè; lỗi FK rollback |
| IT25 | Tuyển dụng, KPI, thưởng/kỷ luật CRUD; điểm KPI 101 | CRUD đúng vai trò; điểm sai từ chối |
| IT26 | Reports lọc tháng, org, theme dark, FAQ | Biểu đồ đúng dữ liệu; sơ đồ nhóm phòng; dark duy trì; FAQ trả lời |
| IT27 | POST không CSRF, dữ liệu XSS, export CSV có ô bắt đầu '=' | 403; escape HTML và CSV injection |
| IT28 | Đăng xuất, truy cập lại trang dữ liệu | Chuyển đăng nhập; không truy cập được nội dung |
