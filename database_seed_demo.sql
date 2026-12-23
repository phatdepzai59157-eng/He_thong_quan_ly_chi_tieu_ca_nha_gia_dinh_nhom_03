-- ==========================================================================
-- database_seed_demo.sql – Dữ liệu mẫu DEMO cho hệ thống Family Finance
-- (Sprint 4 – Tích hợp. File riêng, KHÔNG sửa database.sql.)
--
-- Cách dùng (XAMPP / phpMyAdmin):
--   1. Đảm bảo đã import database.sql (cấu trúc + danh mục mặc định).
--   2. Chọn cơ sở dữ liệu family_finance -> tab Import -> chọn file này -> Execute.
--   3. Đăng nhập bằng 1 trong 2 tài khoản demo dưới đây.
--
-- Tài khoản demo (mật khẩu: Demo@123):
--   + owner.demo@familyfinance.local  – Nguyễn Minh An (Owner)  – vai trò admin
--   + member.demo@familyfinance.local – Trần Thu Hà (Member)    – vai trò member
--
-- Nhóm gia đình demo:
--   + Tên nhóm : Gia đình An - Hà
--   + Mã mời   : DEMO2026
--
-- Dữ liệu demo được thiết kế để hiển thị đủ 3 trạng thái ngân sách tháng 12/2026:
--   + An toàn (<80%)        : ngân sách gia đình "Mua sắm"   2.000.000 / 4.000.000 = 50%
--   + Sắp đạt (80% – 100%) : ngân sách cá nhân  "Đi lại"    1.700.000 / 2.000.000 = 85%
--   + Vượt (>100%)          : ngân sách cá nhân  "Ăn uống"   6.500.000 / 5.000.000 = 130%
--
-- File có thể chạy lại nhiều lần: các câu lệnh DELETE ở bước 0 sẽ dọn
-- sạch dữ liệu demo cũ trước khi seed lại (không đụng dữ liệu thật).
-- ==========================================================================


-- --------------------------------------------------------------------------
-- 0. Dọn dữ liệu demo cũ (chạy trước khi seed để tránh trùng lặp)
-- --------------------------------------------------------------------------
DELETE FROM transactions
WHERE user_id IN (
    SELECT id FROM users
    WHERE email IN ('owner.demo@familyfinance.local', 'member.demo@familyfinance.local')
);


DELETE FROM budgets
WHERE user_id IN (
    SELECT id FROM users
    WHERE email IN ('owner.demo@familyfinance.local', 'member.demo@familyfinance.local')
);


DELETE FROM family_members
WHERE user_id IN (
    SELECT id FROM users
    WHERE email IN ('owner.demo@familyfinance.local', 'member.demo@familyfinance.local')
)
   OR family_id IN (SELECT id FROM families WHERE invite_code = 'DEMO2026');


DELETE FROM families WHERE invite_code = 'DEMO2026';


DELETE FROM users
WHERE email IN ('owner.demo@familyfinance.local', 'member.demo@familyfinance.local');


-- --------------------------------------------------------------------------
-- 1. Tài khoản demo (INSERT IGNORE theo email UNIQUE – mật khẩu bcrypt: Demo@123)
-- --------------------------------------------------------------------------
INSERT IGNORE INTO users (full_name, email, password) VALUES
('Nguyễn Minh An (Owner)', 'owner.demo@familyfinance.local',
 '2y12$BE5ljIGbNVPvHPBnSQdJ5e02fKhJWl6XtAnTP3mIcJqdTfTlhRDSy'),
('Trần Thu Hà (Member)', 'member.demo@familyfinance.local',
 '2y12$xeqd0/GB17mX4F4.3MnQd.NneDHEZAiVIis7FqefTm7AXF5UI7Aae');


-- --------------------------------------------------------------------------
-- 2. Nhóm gia đình demo (mã mời DEMO2026, chủ nhóm = tài khoản Owner)
-- --------------------------------------------------------------------------
INSERT IGNORE INTO families (name, invite_code, created_by) VALUES
('Gia đình An - Hà', 'DEMO2026',
 (SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'));


-- --------------------------------------------------------------------------
-- 3. Thành viên nhóm (Owner = admin, Member = member)
-- --------------------------------------------------------------------------
INSERT IGNORE INTO family_members (family_id, user_id, role) VALUES
((SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), 'admin'),
((SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM users WHERE email = 'member.demo@familyfinance.local'), 'member');


-- --------------------------------------------------------------------------
-- 4. Giao dịch mẫu tháng 11 và 12/2026
--    - Giao dịch cá nhân: family_id = NULL (dùng cho ngân sách cá nhân).
--    - Giao dịch chung nhóm: family_id = nhóm demo.
--    - category_id lấy từ danh mục mặc định hệ thống (user_id IS NULL).
-- --------------------------------------------------------------------------
INSERT INTO transactions (user_id, family_id, category_id, type, amount, note, transaction_date) VALUES
-- ----- Tháng 11/2026 -----
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Lương' AND type = 'income' LIMIT 1),
 'income', 25000000, 'Lương tháng 11/2026', '2026-11-05'),


((SELECT id FROM users WHERE email = 'member.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Lương' AND type = 'income' LIMIT 1),
 'income', 15000000, 'Lương tháng 11/2026', '2026-11-10'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Ăn uống' AND type = 'expense' LIMIT 1),
 'expense', 3000000, 'Chi tiêu ăn uống tháng 11', '2026-11-12'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Đi lại' AND type = 'expense' LIMIT 1),
 'expense', 900000, 'Đi lại tháng 11', '2026-11-15'),


((SELECT id FROM users WHERE email = 'member.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Học tập' AND type = 'expense' LIMIT 1),
 'expense', 600000, 'Học tập tháng 11', '2026-11-18'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'),
 (SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Mua sắm' AND type = 'expense' LIMIT 1),
 'expense', 1500000, 'Mua sắm chung tháng 11', '2026-11-20'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'),
 (SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Hóa đơn & Tiện ích' AND type = 'expense' LIMIT 1),
 'expense', 1200000, 'Điện nước tháng 11', '2026-11-22'),


-- ----- Tháng 12/2026 -----
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Lương' AND type = 'income' LIMIT 1),
 'income', 25000000, 'Lương tháng 12/2026', '2026-12-05'),


((SELECT id FROM users WHERE email = 'member.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Lương' AND type = 'income' LIMIT 1),
 'income', 15000000, 'Lương tháng 12/2026', '2026-12-05'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Thưởng' AND type = 'income' LIMIT 1),
 'income', 3000000, 'Thưởng cuối năm', '2026-12-18'),


-- Ăn uống (cá nhân): 4.000.000 + 2.500.000 = 6.500.000 -> 130% -> VƯỢT
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Ăn uống' AND type = 'expense' LIMIT 1),
 'expense', 4000000, 'Chi tiêu ăn uống đầu tháng 12', '2026-12-03'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Ăn uống' AND type = 'expense' LIMIT 1),
 'expense', 2500000, 'Chi tiêu ăn uống giữa tháng 12', '2026-12-15'),


-- Đi lại (cá nhân): 1.700.000 -> 85% -> SẮP ĐẠT
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Đi lại' AND type = 'expense' LIMIT 1),
 'expense', 1700000, 'Đi lại tháng 12', '2026-12-08'),


-- Mua sắm: 1.200.000 (cá nhân An) + 200.000 (cá nhân Hà) + 600.000 (chung nhóm)
--          = 2.000.000 -> 50% ngân sách gia đình -> AN TOÀN
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Mua sắm' AND type = 'expense' LIMIT 1),
 'expense', 1200000, 'Mua sắm cá nhân', '2026-12-10'),


((SELECT id FROM users WHERE email = 'member.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Mua sắm' AND type = 'expense' LIMIT 1),
 'expense', 200000, 'Mua sắm cá nhân', '2026-12-12'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'),
 (SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Mua sắm' AND type = 'expense' LIMIT 1),
 'expense', 600000, 'Mua sắm chung tháng 12', '2026-12-18'),


((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'),
 (SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Hóa đơn & Tiện ích' AND type = 'expense' LIMIT 1),
 'expense', 900000, 'Điện nước tháng 12', '2026-12-01');


-- --------------------------------------------------------------------------
-- 5. Ngân sách tháng 12/2026 (cá nhân + gia đình) – đủ 3 trạng thái cảnh báo
-- --------------------------------------------------------------------------
INSERT INTO budgets (user_id, family_id, category_id, amount_limit, month, year) VALUES
-- Cá nhân (Owner): Ăn uống – VƯỢT ngân sách
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Ăn uống' AND type = 'expense' LIMIT 1),
 5000000, 12, 2026),


-- Cá nhân (Owner): Đi lại – SẮP ĐẠT giới hạn
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'), NULL,
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Đi lại' AND type = 'expense' LIMIT 1),
 2000000, 12, 2026),


-- Gia đình: Mua sắm – AN TOÀN (tạo bởi Owner/Admin)
((SELECT id FROM users WHERE email = 'owner.demo@familyfinance.local'),
 (SELECT id FROM families WHERE invite_code = 'DEMO2026'),
 (SELECT id FROM categories WHERE user_id IS NULL AND name = 'Mua sắm' AND type = 'expense' LIMIT 1),
 4000000, 12, 2026);


-- ==========================================================================
-- KẾT THÚC SEED – Dữ liệu demo sẵn sàng cho: Dashboard, Ngân sách,
-- Cảnh báo ngân sách (3 mức), Biểu đồ danh mục và Báo cáo thu chi tháng.
-- ==========================================================================


