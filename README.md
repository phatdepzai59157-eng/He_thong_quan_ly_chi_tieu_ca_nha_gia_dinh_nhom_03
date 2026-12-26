# Hệ thống Quản lý Chi tiêu Cá nhân & Gia đình (Family Finance)

## Giới thiệu

- Nhóm: Nhóm 03
- Đề tài: Hệ thống Quản lý Chi tiêu Cá nhân & Gia đình (Family Finance)
- Mô tả: Ứng dụng web hỗ trợ cá nhân và hộ gia đình ghi chép, quản lý các khoản thu chi hằng ngày một cách tập trung và trực quan. Hệ thống giúp người dùng phân loại giao dịch theo danh mục, tìm kiếm/lọc linh hoạt, lập nhóm gia đình dùng chung mã mời và phân quyền thành viên (Owner/Member). Ngoài ra, phần mềm cho phép thiết lập ngân sách cá nhân/gia đình theo tháng, tự động theo dõi tiến độ và cảnh báo vượt hạn mức, đồng thời cung cấp trang tổng quan tài chính, biểu đồ chi tiêu theo danh mục và báo cáo thu chi hằng tháng.
- Công nghệ: PHP 8+ thuần (PDO Prepared Statements), MySQL / MariaDB (XAMPP), HTML5, CSS3, Bootstrap 5.3 CDN, Chart.js CDN, JavaScript thuần
- Link Jira: https://phandinhphat0811.atlassian.net/jira/software/projects/WEB/boards/3

## Cài đặt và chạy

1. Yêu cầu: XAMPP (Apache, MySQL/MariaDB), PHP 8+, trình duyệt web hiện đại (cần kết nối Internet để tải Bootstrap 5.3 CDN và Chart.js CDN).
2. Cài thư viện: Không cần cài thêm thư viện ngoài (Bootstrap 5 và Chart.js được nhúng qua CDN).
3. Tạo cơ sở dữ liệu:
   - Mở phpMyAdmin (`http://localhost/phpmyadmin`), tạo cơ sở dữ liệu trùng với tên đã cấu hình trong `config/db.php`.
   - Import file `database.sql` để khởi tạo cấu trúc bảng và các danh mục thu/chi mặc định.
   - *(Tùy chọn cho kiểm thử/demo)* Import thêm file `database_seed_demo.sql` để nạp dữ liệu mẫu gồm 2 tài khoản, 1 nhóm gia đình, giao dịch 2 tháng (11–12/2026) và ngân sách đủ 3 mức cảnh báo.
4. Chạy chương trình:
   - Sao chép mã nguồn vào thư mục `htdocs/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03` của XAMPP.
   - Bật **Apache** và **MySQL** trong XAMPP Control Panel.
   - Truy cập `http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/`.
   - Có thể kiểm thử tự động từng User Story qua đường dẫn `.../tests/test_usXX.php` (ví dụ: `test_us01.php`, `test_us12.php`, `test_us22.php`).
5. Tài khoản dùng thử *(chỉ khả dụng sau khi import `database_seed_demo.sql`)*:
   - Chủ nhóm (Owner): `owner.demo@familyfinance.local` / `Demo@123`
   - Thành viên (Member): `member.demo@familyfinance.local` / `Demo@123`
   - Nhóm gia đình mẫu: `Gia đình An - Hà` — Mã mời: `DEMO2026`

## Thành viên

| Mã SV | Họ và tên | GitHub | Email commit | Vai trò |
|---|---|---|---|---|
| 25S1020087 | Trương Văn Quý | TruongVanQuy-spt | tdtruongquy@gmail.com | Thành viên (Frontend – Giao diện trang chính & Layout) |
| 25S1020098 | Nguyễn Thị Thảo | thaokid-tech | nguyenthithaokid@gmail.com | Thành viên (Backend – Xử lý luồng & API) |
| 25S1020066 | Nguyễn Duy Mạnh | nguyenmanhh | nguyenmanh1309006@gmail.com | Thành viên (Backend – Logic nghiệp vụ & Validation) |
| 25S1020077 | Phan Đình Phát | phatdepzai59157-eng | phatdepzai59157@gmail.com | Nhóm trưởng / Scrum Master (QA & Kiểm thử tự động) |
| 25S1020042 | Hoàng Phi Hùng | 1791256hung-prog | 1791256.hung@gmail.com | Thành viên (Frontend – Component/Form & Biểu đồ) |
| 25S1020126 | Lang Thị Kiều Oanh | Lkoanh-4 | langthikieuoanh417@gmail.com | Thành viên (Database – SQL/PDO & Mô hình dữ liệu) |

## Phân công và đóng góp

| Mã SV | Họ và tên | Nhiệm vụ chính | PR tiêu biểu | Đóng góp (%) |
|---|---|---|---|---|
| 25S1020087 | Trương Văn Quý | Xây dựng các trang giao diện chính cho tài khoản, giao dịch, nhóm gia đình, ngân sách, tổng quan và báo cáo; tích hợp thanh điều hướng dùng chung và trang chuyển hướng mặc định | [#106](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/106), [#113](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/113), [#126](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/126), [#137](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/137) | 100 |

| 25S1020098 | Nguyễn Thị Thảo | Xây dựng tầng xử lý yêu cầu và API dữ liệu cho toàn bộ các chức năng qua 4 Sprint; đồng bộ khung đầu trang, chân trang và thanh chuyển nhanh cụm quản lý gia đình | [#111](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/111), [#123](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/123), [#135](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/135), [#136](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/136) | 100 |

| 25S1020066 | Nguyễn Duy Mạnh | Xây dựng logic kiểm tra dữ liệu và tính toán nghiệp vụ cho các chức năng trong 4 Sprint; đồng bộ thanh chuyển nhanh và mô tả cụm quản lý ngân sách | [#114](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/114), [#115](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/115), [#129](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/129), [#140](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/140) | 100 |

| 25S1020077 | Phan Đình Phát | Phụ trách chính chức năng mời thành viên và phân quyền; xây dựng toàn bộ kịch bản kiểm thử tự động cho 21 User Stories; tạo dữ liệu mẫu phục vụ kiểm thử và trình diễn | [#110](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/110), [#122](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/122), [#134](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/134), [#138](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/138) | 100 |

| 25S1020042 | Hoàng Phi Hùng | Phụ trách chính chức năng ngân sách cá nhân, ngân sách gia đình, theo dõi và cảnh báo ngân sách; xây dựng các thành phần biểu mẫu, bảng, hộp thoại, thanh tiến độ và biểu đồ; chuẩn hóa nhãn vai trò và phong cách giao diện chung | [#105](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/105), [#117](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/117), [#130](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/130), [#141](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/141) | 100 |

| 25S1020126 | Lang Thị Kiều Oanh | Phụ trách chính chức năng thống kê tổng thu, chi, số dư, biểu đồ chi tiêu theo danh mục và báo cáo tháng; xây dựng toàn bộ tầng truy vấn cơ sở dữ liệu; đồng bộ thanh chuyển nhanh cụm tổng quan và báo cáo | [#103](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/103), [#121](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/121), [#125](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/125), [#139](https://github.com/phatdepzai59157-eng/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/pull/139) | 100 |

Ghi chú: Không có.

## Lộ trình triển khai (24 User Stories)

- **Sprint 1:** Đăng ký (`US01`), Đăng nhập/Đăng xuất (`US02`), Thông tin cá nhân (`US03`), Thêm thu nhập (`US05`), Thêm chi tiêu (`US06`), Phân loại giao dịch (`US09`).
- **Sprint 2:** Danh sách giao dịch (`US07`), Sửa/Xóa giao dịch (`US08`), Tìm kiếm & Lọc (`US10`), Tạo gia đình (`US11`), Xem thành viên (`US13`), Rời nhóm (`US14`).
- **Sprint 3:** Mời thành viên (`US12`), Phân quyền (`US15`), Ngân sách cá nhân (`US16`), Ngân sách gia đình (`US17`), Theo dõi ngân sách (`US18`).
- **Sprint 4:** Cảnh báo ngân sách (`US19`), Tổng thu/chi/số dư (`US20`), Biểu đồ chi tiêu theo danh mục (`US21`), Báo cáo tháng (`US22`).
- **Backlog mở rộng:** Đổi mật khẩu (`US04`), Mục tiêu tiết kiệm (`US23`), Tiến độ tiết kiệm (`US24`).

## Cấu trúc thư mục

- `config/`: Cấu hình kết nối MySQL (`db.php`)
- `models/`: Các hàm truy vấn dữ liệu PDO Prepared Statements (`*_model.php`)
- `includes/`: Giao diện dùng chung (`header.php`, `footer.php`), bảo vệ phiên (`auth_guard.php`), kiểm tra dữ liệu và logic nghiệp vụ (`val_*.php`), component biểu mẫu/hiển thị (`form_*.php`)
- `assets/css/`: Tài nguyên CSS tùy chỉnh (`style.css`)
- `auth/`: Đăng ký, đăng nhập, đăng xuất, hồ sơ cá nhân và file xử lý `*_process.php`
- `transactions/`: Thu nhập, chi tiêu, danh sách, sửa/xóa, tìm kiếm lọc, danh mục và file xử lý `*_process.php`
- `family/`: Tạo nhóm, mời/tham gia bằng mã mời, xem thành viên, phân quyền, rời nhóm và file xử lý `*_process.php`
- `budgets/`: Ngân sách cá nhân, ngân sách gia đình, theo dõi tiến độ và file xử lý `*_process.php`
- `dashboard/`: Trang tổng quan thu/chi/số dư (`index.php`), cảnh báo ngân sách (`budget_alerts.php`) và file xử lý `*_process.php`
- `reports/`: Biểu đồ chi tiêu theo danh mục (`category_chart.php`), báo cáo thu chi hàng tháng (`monthly.php`) và file xử lý `*_process.php`
- `tests/`: Kịch bản kiểm thử tự động (`test_us01.php`–`test_us03.php`, `test_us05.php`–`test_us22.php`)
- `index.php`: Trang điều hướng mặc định theo trạng thái đăng nhập
- `database.sql`: Script khởi tạo cấu trúc cơ sở dữ liệu và danh mục mặc định
- `database_seed_demo.sql`: Script dữ liệu mẫu dùng cho kiểm thử và demo