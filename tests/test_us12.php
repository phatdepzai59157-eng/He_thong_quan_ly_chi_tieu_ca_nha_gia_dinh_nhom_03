<?php

/**
 * US12-04 – Kiểm thử tự động chức năng tạo mã mời và tham gia nhóm gia đình.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us12.php
 *
 * Kịch bản:
 *  1. Validator: validateInviteCodeFormat() mã rỗng/quá ngắn/ký tự đặc biệt
 *     -> chuỗi lỗi khác rỗng, "AB12CD34" -> ""; validateInviteCodeExpiry()
 *     mốc quá khứ -> lỗi, tương lai/null -> ""; validateGenerateInvitePermission()
 *     chặn member/người ngoài nhóm, cho phép Owner/Admin.
 *  2. Tạo 2 tài khoản test (Owner, Guest) bằng createUser() -> Owner tạo nhóm
 *     bằng createFamilyWithAdmin() -> đổi mã mời bằng generateNewInviteCode()
 *     + updateFamilyInviteCode() -> mã cũ trả về false, mã mới trả về đúng id.
 *  3. validateJoinFamilyCondition() chặn Owner (đã thuộc nhóm) và mã sai ->
 *     addMemberToFamily() cho Guest -> getInviteFamilyByUser() xác nhận
 *     role='member' + đúng family_id -> gọi lần 2 trả về false (không trùng).
 *  4. finally: DELETE families (family_members tự xóa theo FK CASCADE) +
 *     DELETE cả 2 tài khoản test khỏi users bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_family_invite.php (US12-03)
 * - models/family_invite_model.php (US12-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 và cả trong finally.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_invite.php';
require_once __DIR__ . '/../models/family_invite_model.php';
require_once __DIR__ . '/../models/family_create_model.php';
require_once __DIR__ . '/../models/user_create_model.php';

$results = [];

/**
 * Ghi kết quả một ca kiểm thử.
 *
 * @param string $label   Tên ca kiểm thử.
 * @param bool   $passed  true = PASS, false = FAIL.
 * @param string $message Chi tiết kết quả.
 */
function addResult(string $label, bool $passed, string $message): void
{
    global $results;
    $results[] = ['label' => $label, 'passed' => $passed, 'message' => $message];
}

// Chuẩn bị dữ liệu test dùng chung.
$stamp = date('YmdHis') . '_' . random_int(10000, 99999);
$ownerEmail = 'test_us12_owner_' . $stamp . '@example.com';
$guestEmail = 'test_us12_guest_' . $stamp . '@example.com';
$familyName = 'Nhom test US12 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);

$ownerId = null;
$guestId = null;
$familyId = null;

try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Validator
    // -------------------------------------------------------------------------
    $invalidCodes = [
        'Mã rỗng' => '',
        'Mã quá ngắn (4 ký tự)' => 'AB12',
        'Mã quá dài (21 ký tự)' => str_repeat('A', 21),
        'Mã chứa ký tự đặc biệt' => 'AB@#12',
        'Mã chứa khoảng trắng' => 'AB 12CD',
    ];
    foreach ($invalidCodes as $label => $code) {
        $error = validateInviteCodeFormat($code);
        addResult(
            'Kịch bản 1 - Định dạng sai: ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }

    $validFormatError = validateInviteCodeFormat(' AB12CD34 ');
    addResult(
        'Kịch bản 1 - Định dạng hợp lệ "AB12CD34"',
        $validFormatError === '',
        $validFormatError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $validFormatError
    );

    $pastError = validateInviteCodeExpiry(date('Y-m-d H:i:s', time() - 3600));
    addResult(
        'Kịch bản 1 - Hết hạn (mốc quá khứ)',
        $pastError !== '',
        $pastError === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $pastError
    );

    $futureError = validateInviteCodeExpiry(date('Y-m-d H:i:s', time() + 3600));
    addResult(
        'Kịch bản 1 - Còn hạn (mốc tương lai)',
        $futureError === '',
        $futureError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $futureError
    );

    $nullExpiryError = validateInviteCodeExpiry(null);
    addResult(
        'Kịch bản 1 - Chưa có hạn dùng (null)',
        $nullExpiryError === '',
        $nullExpiryError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $nullExpiryError
    );

    $outsideError = validateGenerateInvitePermission(false, 999999);
    addResult(
        'Kịch bản 1 - Quyền: người ngoài nhóm bị chặn',
        $outsideError !== '',
        $outsideError === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $outsideError
    );

    $memberError = validateGenerateInvitePermission(
        ['family_id' => 10, 'role' => 'member', 'created_by' => 123456],
        999999
    );
    addResult(
        'Kịch bản 1 - Quyền: thành viên thường bị chặn',
        $memberError !== '',
        $memberError === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $memberError
    );

    $ownerPermError = validateGenerateInvitePermission(
        ['family_id' => 10, 'role' => 'admin', 'created_by' => 555],
        555
    );
    addResult(
        'Kịch bản 1 - Quyền: chủ nhóm (Owner) được phép',
        $ownerPermError === '',
        $ownerPermError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $ownerPermError
    );

    $adminPermError = validateGenerateInvitePermission(
        ['family_id' => 10, 'role' => 'admin', 'created_by' => 123456],
        999999
    );
    addResult(
        'Kịch bản 1 - Quyền: Admin không phải chủ vẫn được phép',
        $adminPermError === '',
        $adminPermError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $adminPermError
    );

    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 2 tài khoản, tạo nhóm, đổi mã mời
    // -------------------------------------------------------------------------
    $ownerCreated = createUser($pdo, 'Owner Test US12 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $ownerCreated === true,
        $ownerCreated ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );

    $guestCreated = createUser($pdo, 'Guest Test US12 ' . $stamp, $guestEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Guest',
        $guestCreated === true,
        $guestCreated ? 'Đã tạo tài khoản Guest' : 'Không tạo được tài khoản Guest'
    );

    $ownerStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $ownerStmt->execute([':email' => $ownerEmail]);
    $ownerId = $ownerStmt->fetchColumn();

    $guestStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $guestStmt->execute([':email' => $guestEmail]);
    $guestId = $guestStmt->fetchColumn();

    $idsReady = ($ownerId !== false && $guestId !== false);
    $ownerId = $idsReady ? (int) $ownerId : null;
    $guestId = $idsReady ? (int) $guestId : null;

    addResult(
        'Kịch bản 2 - Lấy được id 2 tài khoản test',
        $idsReady,
        $idsReady ? 'Owner=' . $ownerId . ', Guest=' . $guestId : 'Không lấy được id từ users'
    );

    $family = ($ownerId !== null) ? createFamilyWithAdmin($pdo, $ownerId, $familyName) : false;
    addResult(
        'Kịch bản 2 - Owner tạo nhóm bằng createFamilyWithAdmin()',
        is_array($family) && (int) ($family['family_id'] ?? 0) > 0,
        is_array($family)
            ? 'family_id=' . $family['family_id'] . ', invite_code=' . $family['invite_code']
            : 'Không tạo được nhóm test'
    );

    if (is_array($family)) {
        $familyId = (int) $family['family_id'];
        $oldCode = (string) $family['invite_code'];

        // Đổi sang mã mời mới.
        $newCode = generateNewInviteCode($pdo);
        $updated = updateFamilyInviteCode($pdo, $familyId, $newCode);

        addResult(
            'Kịch bản 2 - generateNewInviteCode() sinh mã hợp lệ (6-20 ký tự chữ in hoa + số)',
            (bool) preg_match('/^[A-Z0-9]{6,20}$/', $newCode),
            'Mã mới: ' . $newCode
        );

        addResult(
            'Kịch bản 2 - updateFamilyInviteCode() lưu được mã mới',
            $updated === true,
            $updated ? 'Đã UPDATE families.invite_code' : 'Không cập nhật được mã mời'
        );

        addResult(
            'Kịch bản 2 - Mã cũ đã bị vô hiệu hóa (findFamilyByInviteCode trả về false)',
            findFamilyByInviteCode($pdo, $oldCode) === false,
            'Tìm mã cũ "' . $oldCode . '" -> '
                . (findFamilyByInviteCode($pdo, $oldCode) === false ? 'false (đúng)' : 'vẫn tìm thấy (sai)')
        );

        $foundNew = findFamilyByInviteCode($pdo, $newCode);
        addResult(
            'Kịch bản 2 - Mã mới trả về đúng family_id',
            is_array($foundNew) && (int) $foundNew['id'] === $familyId,
            is_array($foundNew)
                ? 'Tìm thấy id=' . $foundNew['id'] . ' (kỳ vọng ' . $familyId . ')'
                : 'Không tìm thấy nhóm theo mã mới'
        );
    } else {
        addResult('Kịch bản 2 - generateNewInviteCode()', false, 'Không có nhóm để kiểm tra');
        addResult('Kịch bản 2 - updateFamilyInviteCode()', false, 'Không có nhóm để kiểm tra');
        addResult('Kịch bản 2 - Mã cũ bị vô hiệu hóa', false, 'Không có nhóm để kiểm tra');
        addResult('Kịch bản 2 - Mã mới trả về đúng family_id', false, 'Không có nhóm để kiểm tra');
    }

    // -------------------------------------------------------------------------
    // Kịch bản 3: Điều kiện tham gia + thêm thành viên (không trùng)
    // -------------------------------------------------------------------------
    $targetFamily = ($familyId !== null) ? findFamilyByInviteCode($pdo, $newCode ?? '') : false;
    $ownerMembership = getInviteFamilyByUser($pdo, (int) $ownerId);

    $blockedOwner = validateJoinFamilyCondition($targetFamily, $ownerMembership);
    addResult(
        'Kịch bản 3 - Chặn Owner đã thuộc nhóm tham gia nhóm mới',
        $blockedOwner !== '',
        $blockedOwner === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $blockedOwner
    );

    $blockedWrongCode = validateJoinFamilyCondition(false, false);
    addResult(
        'Kịch bản 3 - Chặn mã mời không tồn tại',
        $blockedWrongCode !== '',
        $blockedWrongCode === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $blockedWrongCode
    );

    $guestJoinable = validateJoinFamilyCondition($targetFamily, false);
    addResult(
        'Kịch bản 3 - Guest (chưa có nhóm) thỏa điều kiện tham gia',
        $guestJoinable === '',
        $guestJoinable === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $guestJoinable
    );

    $addedFirst = ($familyId !== null && $guestId !== null)
        ? addMemberToFamily($pdo, $familyId, $guestId)
        : false;
    addResult(
        'Kịch bản 3 - addMemberToFamily() thêm Guest thành công',
        $addedFirst === true,
        $addedFirst ? 'Đã thêm Guest vào nhóm' : 'Không thêm được Guest'
    );

    $guestMembership = ($guestId !== null) ? getInviteFamilyByUser($pdo, $guestId) : false;
    addResult(
        'Kịch bản 3 - getInviteFamilyByUser() xác nhận Guest là member đúng nhóm',
        is_array($guestMembership)
        && ($guestMembership['role'] ?? '') === 'member'
        && (int) ($guestMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($guestMembership)
            ? 'role=' . $guestMembership['role'] . ', family_id=' . $guestMembership['family_id']
            : 'Guest chưa có nhóm'
    );

    $addedSecond = ($familyId !== null && $guestId !== null)
        ? addMemberToFamily($pdo, $familyId, $guestId)
        : false;
    addResult(
        'Kịch bản 3 - Gọi lại addMemberToFamily() trả về false (không trùng thành viên)',
        $addedSecond === false,
        $addedSecond === false ? 'Bị khóa unique_family_user chặn (đúng)' : 'Thêm trùng thành viên (sai)'
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-3 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // -------------------------------------------------------------------------
    // Kịch bản 4: Dọn toàn bộ dữ liệu test (kể cả khi lỗi giữa chừng).
    // -------------------------------------------------------------------------
    try {
        if ($familyId !== null) {
            // family_members tự xóa theo ON DELETE CASCADE.
            $cleanupFamily = $pdo->prepare('DELETE FROM families WHERE id = :id');
            $cleanupFamily->execute([':id' => $familyId]);
        }

        foreach ([$ownerId, $guestId] as $testUserId) {
            if ($testUserId !== null) {
                $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $cleanupUser->execute([':id' => $testUserId]);
            }
        }

        // Xóa chắc chắn theo email phòng khi chưa lấy được id.
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email = :email');
        foreach ([$ownerEmail, $guestEmail] as $testEmail) {
            $cleanupByEmail->execute([':email' => $testEmail]);
        }

        // Kiểm tra sạch: không còn dữ liệu test nào trong DB.
        $checkStmt = $pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM users WHERE email LIKE :prefix)
                  + (SELECT COUNT(*) FROM families WHERE name = :name) AS leftover'
        );
        $checkStmt->execute([':prefix' => 'test_us12_%', ':name' => $familyName]);
        $leftover = (int) $checkStmt->fetchColumn();

        addResult(
            'Kịch bản 4 - Dữ liệu test đã được xóa sạch',
            $leftover === 0,
            $leftover === 0 ? 'Không còn bản ghi test trong users/families' : 'Còn ' . $leftover . ' bản ghi test'
        );
    } catch (Throwable $e) {
        addResult('Kịch bản 4 - Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------------
// Hiển thị kết quả
// ---------------------------------------------------------------------------
$passCount = 0;
$failCount = 0;
foreach ($results as $r) {
    if ($r['passed']) {
        $passCount++;
    } else {
        $failCount++;
    }
}
$allPassed = ($failCount === 0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>US12-04 - Kiểm thử mã mời và tham gia nhóm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US12-04 - Kiểm thử tự động tạo mã mời và tham gia nhóm gia đình</h1>

    <div class="alert <?php echo $allPassed ? 'alert-success' : 'alert-danger'; ?>" role="alert">
        Tổng kết: <strong><?php echo $passCount; ?> PASS</strong> /
        <strong><?php echo $failCount; ?> FAIL</strong>
        &mdash; <?php echo $allPassed ? 'Tất cả ca kiểm thử đạt' : 'Còn ca kiểm thử chưa đạt'; ?>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <table class="table table-striped mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:45%">Ca kiểm thử</th>
                        <th style="width:12%">Kết quả</th>
                        <th>Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $r): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <span class="badge <?php echo $r['passed'] ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo $r['passed'] ? 'PASS' : 'FAIL'; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($r['message'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="text-muted small mt-3">
        Database: <code>family_finance</code> &mdash; dữ liệu test được tự xóa sau khi kiểm thử.
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
