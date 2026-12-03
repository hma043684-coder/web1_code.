# NHÂN VIỆT V3.0 — Web 1
PHP MVC thuần / MySQL hoặc MariaDB / HTML CSS JS. Không cần Composer, Node, dịch vụ AI hoặc internet để chạy. Yêu cầu PHP 8.1+ (khuyến nghị 8.2), PDO MySQL, iconv, file uploads; MySQL 8 hoặc MariaDB 10.4+; Apache XAMPP. Múi giờ Việt Nam.

## Nâng cấp V2 (khuyến nghị nếu đã có dữ liệu)
1. Dừng thao tác trên web; sao lưu **toàn bộ** database `nhanviet` bằng phpMyAdmin > Xuất > SQL (cấu trúc + dữ liệu), và sao chép thư mục mã nguồn cũ ra ngoài htdocs. Thử trên bản sao trước khi dùng dữ liệu thật.
2. Trong phpMyAdmin chọn database `nhanviet`. Nếu bản V2 đã đăng nhập được bằng Employee, **không nhập lại** SQL V2. Nếu V2 còn lỗi cột/quyền, kiểm tra và dùng `database/fix_v2.sql` trước, không dùng script nâng cấp V2 cũ.
3. Import duy nhất `database/upgrade_v3.sql`. Script thêm 7 cột (2 attendance, 4 payroll, 1 users) và 9 bảng; kiểm tra tồn tại qua information_schema. Không DROP/DELETE/UPDATE/INSERT dữ liệu cũ. Có thể nhập lại nếu các bảng/cột hiện có đúng định nghĩa; không tự sửa cấu trúc tùy chỉnh sai. DDL tự commit: nếu lỗi thì không coi toàn bộ migration đã thành công.
4. Đổi tên thư mục cũ và sao chép thư mục `nhanviet` mới vào `C:\xampp\htdocs\nhanviet` (không chồng lẫn phiên bản). Giữ cấu hình `config/database.php` nếu máy dùng cổng/tài khoản khác. Tắt hiển thị lỗi PHP trên môi trường thực tế.
5. Mở http://localhost/nhanviet/ và đăng xuất/đăng nhập lại. Dữ liệu/tài khoản V2 giữ nguyên. Nếu không có tài khoản Employee thì dùng Admin tạo, chọn đúng hồ sơ đang làm. Kỳ lương V2 chưa chốt sẽ chỉ hiện với HR/Admin; chốt nguyên số liệu cũ sau khi kỳ kết thúc hoặc tính lại nếu muốn ghi đè nháp. Không nhập lại dữ liệu mẫu.

## Cài mới (chỉ nếu database chưa có bảng)
1. Bật Apache, MySQL trong XAMPP; copy thư mục `nhanviet` vào htdocs.
2. phpMyAdmin > Import `database/nhanviet.sql` (tạo database nhanviet và dữ liệu mẫu; không chạy trên database đã có dữ liệu).
3. Truy cập http://localhost/nhanviet/; nếu cấu hình MySQL khác sửa `config/database.php`.

| Vai trò | Tài khoản mẫu | Mật khẩu |
|---|---|---|
| Admin | admin | Admin@123 |
| HR | hr | NhanSu@123 |
| Employee | nv001 / nv002 | NhanVien@123 |

Đổi mật khẩu mẫu ngay. Không triển khai công khai với tài khoản MySQL root mặc định; tạo tài khoản DB riêng giới hạn quyền, bật HTTPS, bảo vệ backup. Không đưa dữ liệu thật lên môi trường demo.

## Luồng nghiệp vụ
- Dashboard nhân viên: chỉ dữ liệu mình; xem hồ sơ, hợp đồng, công, nghỉ, lương đã chốt, ca, tăng ca, KPI, khen thưởng/kỷ luật. Nhân viên không có CRUD hồ sơ, không xem người khác, không xuất CSV toàn công ty. Hành động riêng được cấp: check-in/out, gửi đơn, đánh dấu thông báo, đổi mật khẩu.
- Chấm công lấy thời gian máy chủ; ca mặc định 08:00–17:00, nghỉ 60 phút, hoặc ca được phân theo ngày. Giờ thực tế nằm trong ca trừ thời gian nghỉ cố định; không qua đêm, không tự xác thực vị trí, không chấm lại ngày đã có bản ghi. Nếu quên check-out, HR cần xử lý ngoài luồng demo; không tự sửa bản ghi tự phục vụ. HR có thể nhập công thủ công cho ngày chưa có check-in và chưa duyệt phép. Ca đã phân công không sửa trực tiếp; tạo ca mới.
- Nghỉ phép: gửi đơn từ hôm nay, tối đa 31 ngày, không trùng đơn đang chờ/đã duyệt; duyệt ghi công nghỉ phép cho tất cả ngày lịch trong khoảng, từ chối nếu đã có công. Chưa theo dõi hạn mức phép năm, ngày lễ hoặc nghỉ có lương.
- Lương: tính từng nhân viên theo tháng. Giờ chuẩn = ca đã phân theo ngày, nếu chưa phân ca thì 8 giờ thứ 2–6; bỏ ngày trước ngày vào làm. Lương kỳ = lương cơ bản × min(giờ công, giờ chuẩn)/giờ chuẩn; tăng ca đã duyệt = lương cơ bản/giờ chuẩn × giờ OT × 1.5; phụ cấp nhập tay + OT − khấu trừ. Thưởng/kỷ luật là hồ sơ độc lập, không tự khấu trừ. Công thức minh họa học tập, không phải bảng lương pháp định; không tự tính thuế, bảo hiểm, lương ngày phép. Chỉ chốt sau cuối tháng, nếu công/ca thay đổi phải tính lại nháp. Chốt khóa công/phép/OT/phân ca của kỳ; bản lương chốt chỉ xem, không mở lại qua web. Phiếu PDF tải thật, chữ không dấu để dùng font PDF tích hợp. Có thể in giao diện tiếng Việt qua trình duyệt.
- Hồ sơ mở rộng: quản lý cập nhật ảnh JPEG/PNG/WebP tối đa 1 MB, học vấn, kinh nghiệm; ảnh lưu DB và truy cập qua kiểm tra quyền. Nhân viên chỉ xem.
- Thông báo: HR/Admin gửi cho một nhân viên; tự sinh khi duyệt/từ chối phép và chốt lương; nhân viên đánh dấu đọc. Nhắc hợp đồng sắp hết hạn hiện ở Dashboard quản lý như V2.
- Nhật ký: Admin xem 300 thao tác gần nhất; ghi login, logout, đổi/reset mật khẩu, CRUD, nghiệp vụ, sao lưu. Không ghi mật khẩu. Không phải nhật ký bất biến/chống sửa ở cấp DB.
- Báo cáo: tháng, cơ cấu phòng ban, giới tính, trạng thái công, quỹ lương chốt 12 kỳ; thống kê không phải lịch sử biến động nhân sự đầy đủ.
- Reset mật khẩu: Admin đặt lại cho HR/Employee khác, không reset Admin; hủy phiên cũ nhờ session_version. Hết phiên khi không hoạt động 30 phút; tài khoản nhân viên nghỉ việc không đăng nhập được. Throttle V2 vẫn theo session.
- Sao lưu/phục hồi: Admin tải JSON nghiệp vụ (15 bảng, không tài khoản và nhật ký); restore **bổ sung** ID thiếu, bỏ qua bản ghi giống hệt, dừng và rollback khi ID trùng khác nội dung, lỗi FK/unique. Chỉ dùng file đáng tin cậy từ cùng hệ thống. Không phải chức năng khôi phục toàn bộ DB; dùng SQL xuất/nhập phpMyAdmin khi cần phục hồi đầy đủ (thử ở DB riêng). JSON chứa dữ liệu cá nhân, cất giữ bảo mật; hạn upload 10 MB, PHP có thể đặt nhỏ hơn.
- Giao diện sáng/tối lưu trên trình duyệt; hỗ trợ mobile.
- Ca làm việc, phân ca, tăng ca, tuyển dụng (hồ sơ ứng viên và trạng thái), KPI 0–100, khen thưởng/kỷ luật CRUD theo quyền; nhân viên chỉ xem dữ liệu được liên kết (không xem tuyển dụng).
- Sơ đồ tổ chức theo phòng ban/chức vụ cho HR/Admin; chưa có cây quản lý trực tiếp. Chatbot FAQ chạy offline trong JS, trả lời hướng dẫn cố định, không dùng LLM và không truy cập dữ liệu nhạy cảm.

## Kiến trúc
`public/index.php` router/session/CSRF → `app/Controllers` (CrudController, WorkController, AuthController, UserController) → `app/Models` (Record, Work, Dashboard, User) → PDO MySQL → `app/Views`. `Access` kiểm quyền và phạm vi, `Modules` mô tả CRUD, `Validator` xác thực dữ liệu, `Payslip` kết xuất PDF. `database/` chứa SQL, `tests/` chứa unit và kịch bản tích hợp. Apache .htaccess chặn app/config/database/tests. Với PHP built-in server dùng document root public/.

## Kiểm thử
`php tests/unit.php` hoặc `C:\xampp\php\php.exe tests\unit.php` từ thư mục nhanviet. Xem UNIT_RESULTS.txt, LINT_RESULTS.txt và CHECKLIST.md. Kiểm tra cú pháp JS bằng `node --check public/assets/app.js` (chỉ để phát triển, không cần Node khi chạy web). Môi trường xây dựng không có PDO MySQL và MySQL/MariaDB server; chưa xác nhận migration/luồng DB end-to-end. Các ảnh preview dùng fixture, không phải dữ liệu DB thực. Chạy checklist trên bản sao trước khi nộp.
