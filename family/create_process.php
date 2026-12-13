<?php


/**
 * US11-02 – Xử lý yêu cầu tạo nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 /family/create_process.php
 *
 * Chỉ nhận POST (GET -> chuyển hướng về create.php):
 *   1. validateFamilyName($name)          – lỗi tên nhóm.
 *   2. validateFamilyCreateRule($existing) – mỗi người chỉ có 1 nhóm.
 *   3. createFamilyWithAdmin()             – tạo nhóm + thêm admin (transaction).
 * Sau đó redirect về create.php với ?error=... hoặc ?success=... (urlencode).
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php, config/db.php
 * - includes/val_family_create.php (US11-03)
 * - models/family_create_model.php (US11-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý phương thức POST.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: create.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_create.php';
require_once __DIR__ . '/../models/family_create_model.php';


$userId = getCurrentUserId();
$name = trim($_POST['name'] ?? '');


// 1. Kiểm tra tên nhóm gia đình.
$nameError = validateFamilyName($name);
if ($nameError !== '') {
    header('Location: create.php?error=' . urlencode($nameError));
    exit;
}


// 2. Kiểm tra quy tắc: người dùng chưa thuộc nhóm gia đình nào.
$existingFamily = isUserInFamily($pdo, $userId);
$ruleError = validateFamilyCreateRule($existingFamily);
if ($ruleError !== '') {
    header('Location: create.php?error=' . urlencode($ruleError));
    exit;
}


// 3. Tạo nhóm gia đình (kèm thành viên admin trong 1 transaction).
$createdFamily = createFamilyWithAdmin($pdo, $userId, $name);


if ($createdFamily !== false) {
    header('Location: create.php?success=' . urlencode(
        'Tạo nhóm gia đình thành công! Mã mời của bạn là: ' . $createdFamily['invite_code']
    ));
    exit;
}


header('Location: create.php?error=' . urlencode('Không thể tạo nhóm gia đình, vui lòng thử lại'));
exit;


