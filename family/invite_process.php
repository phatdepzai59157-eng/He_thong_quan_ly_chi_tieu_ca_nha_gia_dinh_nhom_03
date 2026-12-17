<?php


/**
 * US12-02 – Xử lý tạo mã mời và tiếp nhận yêu cầu tham gia nhóm gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/family/invite_process.php (chỉ nhận POST)
 *
 * 2 hành động (name="action" trong form của form_family_invite.php):
 *   - action=regenerate -> kiểm tra quyền -> sinh mã mới -> UPDATE families
 *     (mã cũ hết hiệu lực) -> redirect invite.php?success=... / ?error=...
 *   - action=join       -> kiểm tra định dạng mã -> tìm nhóm theo mã
 *     -> kiểm tra điều kiện tham gia -> kiểm tra hạn dùng -> INSERT thành viên
 *     -> redirect invite.php?success=... / ?error=...
 *   - action khác       -> redirect invite.php?error=Yêu cầu không hợp lệ
 *
 * Phụ thuộc (đã tồn tại):
 * - includes/auth_guard.php (US02)
 * - config/db.php
 * - includes/val_family_invite.php (US12-03)
 * - models/family_invite_model.php (US12-06)
 */


// Chặn người dùng chưa đăng nhập.
require_once __DIR__ . '/../includes/auth_guard.php';
requireLogin('../auth/login.php');


// Chỉ xử lý phương thức POST; truy cập trực tiếp bằng GET -> về trang mời.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: invite.php');
    exit;
}


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_invite.php';
require_once __DIR__ . '/../models/family_invite_model.php';


$userId = getCurrentUserId();
$action = trim((string) ($_POST['action'] ?? ''));


// Thông tin nhóm hiện tại của người dùng (dùng cho cả 2 hành động).
$currentMembership = getInviteFamilyByUser($pdo, $userId);


// ---------------------------------------------------------------------------
// Hành động 1: tạo lại mã mời (chỉ Owner/Admin).
// ---------------------------------------------------------------------------
if ($action === 'regenerate') {
    $permError = validateGenerateInvitePermission($currentMembership, $userId);
    if ($permError !== '') {
        header('Location: invite.php?error=' . urlencode($permError));
        exit;
    }


    // validateGenerateInvitePermission() đã đảm bảo có family_id hợp lệ.
    $newCode = generateNewInviteCode($pdo);
    $updated = updateFamilyInviteCode($pdo, (int) $currentMembership['family_id'], $newCode);


    if ($updated === true) {
        header('Location: invite.php?success=' . urlencode(
            'Đã tạo mã mời mới thành công: ' . $newCode . ' (mã cũ đã hết hiệu lực)'
        ));
        exit;
    }


    header('Location: invite.php?error=' . urlencode('Không thể tạo mã mời mới, vui lòng thử lại'));
    exit;
}


// ---------------------------------------------------------------------------
// Hành động 2: tham gia nhóm gia đình bằng mã mời.
// ---------------------------------------------------------------------------
if ($action === 'join') {
    $inviteCode = strtoupper(trim((string) ($_POST['invite_code'] ?? '')));


    $formatError = validateInviteCodeFormat($inviteCode);
    if ($formatError !== '') {
        header('Location: invite.php?error=' . urlencode($formatError));
        exit;
    }


    $targetFamily = findFamilyByInviteCode($pdo, $inviteCode);


    $joinError = validateJoinFamilyCondition($targetFamily, $currentMembership);
    if ($joinError !== '') {
        header('Location: invite.php?error=' . urlencode($joinError));
        exit;
    }


    // Bảng families hiện chưa có cột hạn dùng riêng -> truyền null -> luôn hợp lệ;
    // giữ sẵn kiểm tra để không cần sửa file này khi thêm cột.
    $expiryError = validateInviteCodeExpiry($targetFamily['invite_expires_at'] ?? null);
    if ($expiryError !== '') {
        header('Location: invite.php?error=' . urlencode($expiryError));
        exit;
    }


    $added = addMemberToFamily($pdo, (int) $targetFamily['id'], $userId);


    if ($added === true) {
        header('Location: invite.php?success=' . urlencode(
            'Tham gia nhóm gia đình ' . $targetFamily['name'] . ' thành công'
        ));
        exit;
    }


    header('Location: invite.php?error=' . urlencode('Không thể tham gia nhóm gia đình, vui lòng thử lại'));
    exit;
}


// Hành động không hợp lệ.
header('Location: invite.php?error=' . urlencode('Yêu cầu không hợp lệ'));
exit;


