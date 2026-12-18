<?php


/**
 * US15-04 – Kiểm thử tự động quyền truy cập của Owner và Member.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/http://localhost/copy_he_thong/budgets/personal.php
/tests/test_us15.php
 *
 * Kịch bản:
 *  1. Logic phân quyền: isFamilyOwnerRole(), getAllowedActionsByRole() và
 *     canUserPerformFamilyAction() cho Owner (manage_permissions, manage_invite),
 *     Member (view_members, leave_family - KHÔNG manage_permissions)
 *     và người chưa thuộc nhóm (mảng rỗng []).
 *  2. Tạo 3 tài khoản test (Owner, Member, Outsider) bằng createUser() ->
 *     Owner tạo nhóm bằng createFamilyWithAdmin() -> thêm Member vào
 *     family_members (role='member') bằng Prepared Statement ->
 *     getFamilyMembersForPermissions() đủ 2 thành viên ->
 *     getPermissionMembershipByUser() của Outsider trả về false.
 *  3. validateMemberRoleUpdate() chặn: Member đổi vai trò, Outsider,
 *     hạ quyền chủ nhóm sáng lập, tự đổi vai trò mình, vai trò 'superadmin';
 *     hợp lệ khi Owner nâng Member lên 'admin' -> updateMemberRoleInFamily()
 *     + getTargetFamilyMember() xác nhận -> hạ lại 'member' và xác nhận.
 *  4. finally: DELETE families (family_members tự xóa theo FK CASCADE) +
 *     DELETE cả 3 tài khoản test khỏi users bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_family_permission.php (US15-03)
 * - models/family_permission_model.php (US15-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 và cả trong finally.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_permission.php';
require_once __DIR__ . '/../models/family_permission_model.php';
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
$ownerEmail = 'test_us15_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us15_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us15_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US15 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Logic phân quyền (dữ liệu mẫu, không cần database)
    // -------------------------------------------------------------------------
    $ownerSample = ['family_id' => 10, 'user_id' => 5, 'created_by' => 5, 'role' => 'admin'];
    $memberSample = ['family_id' => 10, 'user_id' => 6, 'created_by' => 5, 'role' => 'member'];


    addResult(
        'Kịch bản 1 - isFamilyOwnerRole(): chủ nhóm -> true',
        isFamilyOwnerRole($ownerSample) === true,
        isFamilyOwnerRole($ownerSample) ? 'Trả về true (đúng)' : 'Trả về false (sai)'
    );


    $ownerActions = getAllowedActionsByRole($ownerSample);
    addResult(
        'Kịch bản 1 - Owner có manage_permissions và manage_invite',
        array_key_exists('manage_permissions', $ownerActions)
        && array_key_exists('manage_invite', $ownerActions),
        'Owner actions: ' . implode(', ', array_keys($ownerActions))
    );


    addResult(
        'Kịch bản 1 - canUserPerformFamilyAction(Owner, manage_permissions) = true',
        canUserPerformFamilyAction($ownerSample, 'manage_permissions') === true,
        canUserPerformFamilyAction($ownerSample, 'manage_permissions') ? 'true (đúng)' : 'false (sai)'
    );


    addResult(
        'Kịch bản 1 - isFamilyOwnerRole(): thành viên thường -> false',
        isFamilyOwnerRole($memberSample) === false,
        isFamilyOwnerRole($memberSample) ? 'Trả về true (sai)' : 'Trả về false (đúng)'
    );


    $memberActions = getAllowedActionsByRole($memberSample);
    addResult(
        'Kịch bản 1 - Member có view_members + leave_family, KHÔNG có manage_permissions',
        array_key_exists('view_members', $memberActions)
        && array_key_exists('leave_family', $memberActions)
        && !array_key_exists('manage_permissions', $memberActions),
        'Member actions: ' . implode(', ', array_keys($memberActions))
    );


    addResult(
        'Kịch bản 1 - canUserPerformFamilyAction(Member, manage_permissions) = false',
        canUserPerformFamilyAction($memberSample, 'manage_permissions') === false,
        canUserPerformFamilyAction($memberSample, 'manage_permissions') ? 'true (sai)' : 'false (đúng)'
    );


    $emptyActions = getAllowedActionsByRole([]);
    addResult(
        'Kịch bản 1 - Người chưa có nhóm: mảng rỗng [] và không có quyền',
        $emptyActions === []
        && isFamilyOwnerRole([]) === false
        && canUserPerformFamilyAction([], 'view_members') === false,
        'actions=' . count($emptyActions) . ' phần tử'
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm thành viên
    // -------------------------------------------------------------------------
    $ownerCreated = createUser($pdo, 'Owner Test US15 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $ownerCreated === true,
        $ownerCreated ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $memberCreated = createUser($pdo, 'Member Test US15 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $memberCreated === true,
        $memberCreated ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $outsiderCreated = createUser($pdo, 'Outsider Test US15 ' . $stamp, $outsiderEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Outsider',
        $outsiderCreated === true,
        $outsiderCreated ? 'Đã tạo tài khoản Outsider' : 'Không tạo được tài khoản Outsider'
    );


    $idsStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $idsStmt->execute([':email' => $ownerEmail]);
    $ownerId = $idsStmt->fetchColumn();
    $idsStmt->execute([':email' => $memberEmail]);
    $memberId = $idsStmt->fetchColumn();
    $idsStmt->execute([':email' => $outsiderEmail]);
    $outsiderId = $idsStmt->fetchColumn();


    $idsReady = ($ownerId !== false && $memberId !== false && $outsiderId !== false);
    $ownerId = $idsReady ? (int) $ownerId : null;
    $memberId = $idsReady ? (int) $memberId : null;
    $outsiderId = $idsReady ? (int) $outsiderId : null;


    addResult(
        'Kịch bản 2 - Lấy được id 3 tài khoản test',
        $idsReady,
        $idsReady
            ? 'Owner=' . $ownerId . ', Member=' . $memberId . ', Outsider=' . $outsiderId
            : 'Không lấy được id từ users'
    );


    $family = ($ownerId !== null) ? createFamilyWithAdmin($pdo, $ownerId, $familyName) : false;
    addResult(
        'Kịch bản 2 - Owner tạo nhóm bằng createFamilyWithAdmin()',
        is_array($family) && (int) ($family['family_id'] ?? 0) > 0,
        is_array($family)
            ? 'family_id=' . $family['family_id']
            : 'Không tạo được nhóm test'
    );


    if (is_array($family)) {
        $familyId = (int) $family['family_id'];
    }


    // Thêm User Member vào nhóm với vai trò 'member' bằng Prepared Statement.
    $memberAdded = false;
    if ($familyId !== null && $memberId !== null) {
        $insStmt = $pdo->prepare(
            'INSERT INTO family_members (family_id, user_id, role)
             VALUES (:family_id, :user_id, \'member\')'
        );
        $insStmt->execute([':family_id' => $familyId, ':user_id' => $memberId]);
        $memberAdded = ($insStmt->rowCount() === 1);
    }
    addResult(
        'Kịch bản 2 - Thêm User Member vào family_members bằng Prepared Statement',
        $memberAdded,
        $memberAdded ? 'Đã thêm thành viên role=member' : 'Không thêm được thành viên'
    );


    $membersList = ($familyId !== null) ? getFamilyMembersForPermissions($pdo, $familyId) : [];
    addResult(
        'Kịch bản 2 - getFamilyMembersForPermissions() trả về đủ 2 thành viên',
        count($membersList) === 2,
        'Trả về ' . count($membersList) . ' thành viên (kỳ vọng 2)'
    );


    $ownerMembership = ($ownerId !== null) ? getPermissionMembershipByUser($pdo, $ownerId) : false;
    addResult(
        'Kịch bản 2 - getPermissionMembershipByUser() của Owner có role admin + created_by đúng',
        is_array($ownerMembership)
        && ($ownerMembership['role'] ?? '') === 'admin'
        && (int) ($ownerMembership['created_by'] ?? 0) === (int) $ownerId
        && (int) ($ownerMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($ownerMembership)
            ? 'role=' . $ownerMembership['role'] . ', family_id=' . $ownerMembership['family_id']
            : 'Không lấy được thông tin nhóm của Owner'
    );


    $memberMembership = ($memberId !== null) ? getPermissionMembershipByUser($pdo, $memberId) : false;
    addResult(
        'Kịch bản 2 - getPermissionMembershipByUser() của Member có role member',
        is_array($memberMembership) && ($memberMembership['role'] ?? '') === 'member',
        is_array($memberMembership) ? 'role=' . $memberMembership['role'] : 'Không lấy được thông tin Member'
    );


    $outsiderMembership = ($outsiderId !== null) ? getPermissionMembershipByUser($pdo, $outsiderId) : false;
    addResult(
        'Kịch bản 2 - getPermissionMembershipByUser() của Outsider trả về false',
        $outsiderMembership === false,
        $outsiderMembership === false ? 'false (đúng)' : 'Vẫn trả về dữ liệu (sai)'
    );


    // -------------------------------------------------------------------------
    // Kịch bản 3: Kiểm tra validateMemberRoleUpdate() + cập nhật vai trò
    // -------------------------------------------------------------------------
    $targetMember = ($familyId !== null && $memberId !== null)
        ? getTargetFamilyMember($pdo, $familyId, $memberId)
        : false;


    // Chặn: thành viên thường không được phân quyền.
    $errMember = validateMemberRoleUpdate($memberMembership, $targetMember, 'admin');
    addResult(
        'Kịch bản 3 - Chặn User Member đổi vai trò người khác',
        $errMember !== '' && $errMember === 'Chỉ chủ nhóm (Owner) mới có quyền phân quyền thành viên',
        'Lỗi trả về: ' . $errMember
    );


    // Chặn: người ngoài nhóm.
    $errOutsider = validateMemberRoleUpdate($outsiderMembership, $targetMember, 'admin');
    addResult(
        'Kịch bản 3 - Chặn User Outsider (chưa có nhóm)',
        $errOutsider !== '' && $errOutsider === 'Bạn chưa tham gia nhóm gia đình nào',
        'Lỗi trả về: ' . $errOutsider
    );


    // Chặn: hạ quyền chủ nhóm sáng lập (created_by).
    $creatorMember = ($familyId !== null && $ownerId !== null)
        ? getTargetFamilyMember($pdo, $familyId, $ownerId)
        : false;
    $errCreator = validateMemberRoleUpdate($ownerMembership, $creatorMember, 'member');
    addResult(
        'Kịch bản 3 - Chặn hạ quyền chủ nhóm sáng lập (created_by)',
        $errCreator !== '' && $errCreator === 'Không thể thay đổi vai trò của chủ nhóm sáng lập (Owner)',
        'Lỗi trả về: ' . $errCreator
    );


    // Chặn: tự đổi vai trò của chính mình (Owner không phải người sáng lập -> admin).
    $adminSelfSample = [
        'family_id' => (int) $familyId,
        'user_id' => (int) $memberId,
        'created_by' => (int) $ownerId,
        'role' => 'admin',
    ];
    $errSelf = validateMemberRoleUpdate($adminSelfSample, $targetMember, 'admin');
    addResult(
        'Kịch bản 3 - Chặn tự thay đổi vai trò của chính mình',
        $errSelf !== '' && $errSelf === 'Bạn không thể tự thay đổi vai trò của chính mình',
        'Lỗi trả về: ' . $errSelf
    );


    // Chặn: vai trò không hợp lệ.
    $errRole = validateMemberRoleUpdate($ownerMembership, $targetMember, 'superadmin');
    addResult(
        'Kịch bản 3 - Chặn vai trò không hợp lệ (superadmin)',
        $errRole !== '' && $errRole === 'Vai trò được chọn không hợp lệ',
        'Lỗi trả về: ' . $errRole
    );


    // Chặn: thành viên đã ở đúng vai trò yêu cầu.
    $errSame = validateMemberRoleUpdate($ownerMembership, $targetMember, 'member');
    addResult(
        'Kịch bản 3 - Chặn khi thành viên đã ở vai trò này',
        $errSame !== '' && $errSame === 'Thành viên hiện đã ở vai trò này',
        'Lỗi trả về: ' . $errSame
    );


    // Hợp lệ: Owner nâng Member lên admin.
    $errValid = validateMemberRoleUpdate($ownerMembership, $targetMember, 'admin');
    addResult(
        'Kịch bản 3 - Owner nâng Member lên admin -> hợp lệ ("" )',
        $errValid === '',
        $errValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $errValid
    );


    // updateMemberRoleInFamily() với vai trò không hợp lệ -> false (không đụng DB).
    $invalidUpdate = ($familyId !== null && $memberId !== null)
        ? updateMemberRoleInFamily($pdo, $familyId, $memberId, 'superadmin')
        : true;
    addResult(
        'Kịch bản 3 - updateMemberRoleInFamily() từ chối vai trò không hợp lệ',
        $invalidUpdate === false,
        $invalidUpdate === false ? 'Trả về false (đúng)' : 'Trả về true (sai)'
    );


    // Nâng lên admin.
    $updatedAdmin = ($familyId !== null && $memberId !== null)
        ? updateMemberRoleInFamily($pdo, $familyId, $memberId, 'admin')
        : false;
    addResult(
        'Kịch bản 3 - updateMemberRoleInFamily() nâng lên admin',
        $updatedAdmin === true,
        $updatedAdmin ? 'Đã UPDATE role=admin' : 'Không cập nhật được'
    );


    $memberAfterAdmin = ($familyId !== null && $memberId !== null)
        ? getTargetFamilyMember($pdo, $familyId, $memberId)
        : false;
    addResult(
        'Kịch bản 3 - Đọc lại bằng getTargetFamilyMember() xác nhận role = admin',
        is_array($memberAfterAdmin) && ($memberAfterAdmin['role'] ?? '') === 'admin',
        is_array($memberAfterAdmin) ? 'role=' . $memberAfterAdmin['role'] : 'Không tìm thấy thành viên'
    );


    // Hạ lại xuống member.
    $updatedMember = ($familyId !== null && $memberId !== null)
        ? updateMemberRoleInFamily($pdo, $familyId, $memberId, 'member')
        : false;
    addResult(
        'Kịch bản 3 - Hạ lại xuống member',
        $updatedMember === true,
        $updatedMember ? 'Đã UPDATE role=member' : 'Không cập nhật được'
    );


    $memberAfterDemote = ($familyId !== null && $memberId !== null)
        ? getTargetFamilyMember($pdo, $familyId, $memberId)
        : false;
    addResult(
        'Kịch bản 3 - Đọc lại xác nhận role = member',
        is_array($memberAfterDemote) && ($memberAfterDemote['role'] ?? '') === 'member',
        is_array($memberAfterDemote) ? 'role=' . $memberAfterDemote['role'] : 'Không tìm thấy thành viên'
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


        foreach ([$ownerId, $memberId, $outsiderId] as $testUserId) {
            if ($testUserId !== null) {
                $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $cleanupUser->execute([':id' => $testUserId]);
            }
        }


        // Xóa chắc chắn theo email phòng khi chưa lấy được id.
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email = :email');
        foreach ([$ownerEmail, $memberEmail, $outsiderEmail] as $testEmail) {
            $cleanupByEmail->execute([':email' => $testEmail]);
        }


        // Kiểm tra sạch: không còn dữ liệu test nào trong DB.
        $checkStmt = $pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM users WHERE email LIKE :prefix)
                  + (SELECT COUNT(*) FROM families WHERE name = :name) AS leftover'
        );
        $checkStmt->execute([':prefix' => 'test_us15_%', ':name' => $familyName]);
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
    <title>US15-04 - Kiểm thử phân quyền thành viên</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US15-04 - Kiểm thử tự động quyền truy cập của Owner và Member</h1>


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
