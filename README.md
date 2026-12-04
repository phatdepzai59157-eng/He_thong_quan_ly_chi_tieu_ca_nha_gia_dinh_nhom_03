# Hệ thống Quản lý Chi tiêu Cá nhân & Gia đình (Family Finance)

Ứng dụng web hỗ trợ cá nhân và hộ gia đình ghi chép thu chi, phân loại danh mục, quản lý nhóm gia đình, thiết lập ngân sách và theo dõi báo cáo tài chính.

## 1. Công nghệ sử dụng

- **Backend:** PHP 8+ thuần (PDO)
- **Database:** MySQL / MariaDB (XAMPP)
- **Frontend:** HTML5, CSS3, Bootstrap 5 CDN, JavaScript thuần

## 2. Lộ trình triển khai (24 User Stories)

- **Sprint 1:** Đăng ký (`US01`), Đăng nhập/Đăng xuất (`US02`), Thông tin cá nhân (`US03`), Thêm thu nhập (`US05`), Thêm chi tiêu (`US06`), Phân loại giao dịch (`US09`).
- **Sprint 2:** Danh sách giao dịch (`US07`), Sửa/Xóa giao dịch (`US08`), Tìm kiếm & Lọc (`US10`), Tạo gia đình (`US11`), Xem thành viên (`US13`), Rời nhóm (`US14`).
- **Sprint 3:** Mời thành viên (`US12`), Phân quyền (`US15`), Ngân sách cá nhân (`US16`), Ngân sách gia đình (`US17`), Theo dõi ngân sách (`US18`).
- **Sprint 4:** Cảnh báo ngân sách (`US19`), Tổng thu/chi/số dư (`US20`), Biểu đồ (`US21`), Báo cáo tháng (`US22`).
- **Backlog mở rộng:** Đổi mật khẩu (`US04`), Mục tiêu tiết kiệm (`US23`), Tiến độ tiết kiệm (`US24`).

## 3. Cấu trúc thư mục

- `config/`: Cấu hình kết nối MySQL (`db.php`)
- `models/`: Các hàm truy vấn dữ liệu PDO (`*_model.php`)
- `includes/`: Giao diện dùng chung (`header.php`, `footer.php`), bảo vệ phiên (`auth_guard.php`), kiểm tra dữ liệu (`val_*.php`), biểu mẫu (`form_*.php`)
- `auth/`: Đăng ký, đăng nhập, đăng xuất, hồ sơ cá nhân
- `transactions/`: Thu nhập, chi tiêu, danh sách, tìm kiếm lọc và danh mục
- `families/`: Quản lý nhóm gia đình và phân quyền (Sprint 2–3)
- `budgets/`: Quản lý và cảnh báo ngân sách (Sprint 3–4)
- `reports/`: Dashboard, biểu đồ và báo cáo tháng (Sprint 4)
- `tests/`: Kịch bản và mã nguồn kiểm thử tự động
