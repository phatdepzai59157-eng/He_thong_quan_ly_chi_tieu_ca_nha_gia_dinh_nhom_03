<?php

/**
 * index.php – Trang mặc định của hệ thống (thư mục gốc).
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/
 *
 * Điều hướng theo trạng thái phiên:
 *   - Đã đăng nhập   -> transactions/list.php (Sprint 4 sẽ đổi sang dashboard/index.php).
 *   - Chưa đăng nhập -> auth/login.php.
 *
 * File chỉ điều hướng, không sinh HTML (không dùng header.php/footer.php).
 */

require_once __DIR__ . '/includes/auth_guard.php';

if (isLoggedIn()) {
    header('Location: transactions/list.php');
    exit;
}

header('Location: auth/login.php');
exit;
