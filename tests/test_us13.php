<?php


/**
 * US13-04 – Kiểm thử tự động chức năng xem danh sách thành viên gia đình.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 /tests/test_us13.php
 *
 * Kịch bản:
 *  1. validateFamilyIdParam() với family_id = -1, chuỗi chữ -> chuỗi lỗi;
 *     validateFamilyMemberAccess() khi $membership = false hoặc truy cập
 *     sai family_id của nhóm khác -> chuỗi lỗi khác rỗng.
 *  2. createUser() 3 tài khoản test (Owner, Member, Outsider);
 *     Owner tạo nhóm qua createFamilyWithAdmin(); thêm Member vào
 *     family_members với role = 'member' bằng Prepared Statement.
 *  3. Outsider: getFamilyMembershipByUser() = false và bị chặn;
 *     getFamilyMembersByFamilyId() -> đủ 2 thành viên kèm họ tên, email,
 *     phân biệt chính xác Owner (role admin / created_by) và Member.
 *  4. DELETE nhóm test khỏi families (family_members tự xóa theo FK CASCADE)
 *     + DELETE cả 3 tài khoản test bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_family_access.php (US13-03)
 * - models/family_member_list_model.php (US13-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 và cả trong finally.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_access.php';
require_once __DIR__ . '/../models/family_member_list_model.php';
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
$ownerEmail = 'test_us13_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us13_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us13_outsider_' . $stamp . '@example.com';
$testFamilyName = 'Nhom test US13 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$testFamilyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateFamilyIdParam() + validateFamilyMemberAccess() lỗi
    // -------------------------------------------------------------------------
    $idError = 'ID nhóm gia đình không hợp lệ';
    $invalidIdCases = [
        'family_id = -1' => validateFamilyIdParam(-1),
        'family_id = chuỗi chữ' => validateFamilyIdParam('abc'),
    ];
    foreach ($invalidIdCases as $label => $error) {
        addResult(
            'Kịch bản 1 - validateFamilyIdParam ' . $label,
            $error !== '' && $error === $idError,
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $noGroupError = validateFamilyMemberAccess(false);
    addResult(
        'Kịch bản 1 - validateFamilyMemberAccess($membership = false)',
        $noGroupError !== '',
        $noGroupError === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $noGroupError
    );


    // Truy cập sai family_id của nhóm khác (mô phỏng membership nhóm 5, yêu cầu nhóm 99).
    $otherGroupError = validateFamilyMemberAccess(['family_id' => 5, 'role' => 'admin'], 99);
    addResult(
        'Kịch bản 1 - validateFamilyMemberAccess sai family_id nhóm khác',
        $otherGroupError !== '',
        $otherGroupError === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $otherGroupError
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: 3 tài khoản test + Owner tạo nhóm + thêm Member (role member)
    // -------------------------------------------------------------------------
    $ownerCreated = createUser($pdo, 'US13 Test Owner', $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() User Owner',
        $ownerCreated,
        $ownerCreated ? 'Đã INSERT: ' . $ownerEmail : 'createUser() trả về false'
    );


    $memberCreated = createUser($pdo, 'US13 Test Member', $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() User Member',
        $memberCreated,
        $memberCreated ? 'Đã INSERT: ' . $memberEmail : 'createUser() trả về false'
    );


    $outsiderCreated = createUser($pdo, 'US13 Test Outsider', $outsiderEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() User Outsider',
        $outsiderCreated,
        $outsiderCreated ? 'Đã INSERT: ' . $outsiderEmail : 'createUser() trả về false'
    );


    if ($ownerCreated && $memberCreated) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $ownerEmail]);
        $ownerId = (int) $stmt->fetchColumn();
        $stmt->execute([':email' => $memberEmail]);
        $memberId = (int) $stmt->fetchColumn();


        // Owner tạo nhóm gia đình test.
        $family = createFamilyWithAdmin($pdo, $ownerId, $testFamilyName);
        addResult(
            'Kịch bản 2 - createFamilyWithAdmin() Owner tạo nhóm test',
            is_array($family) && $family['family_id'] > 0,
            is_array($family)
                ? 'family_id=' . $family['family_id'] . ', invite_code=' . $family['invite_code']
                : 'createFamilyWithAdmin() trả về false'
        );


        if (is_array($family)) {
            $testFamilyId = (int) $family['family_id'];


            // Thêm User Member vào family_members với role = 'member'.
            $insStmt = $pdo->prepare(
                'INSERT INTO family_members (family_id, user_id, role) VALUES (:family_id, :user_id, \'member\')'
            );
            $insStmt->execute([':family_id' => $testFamilyId, ':user_id' => $memberId]);
            addResult(
                'Kịch bản 2 - INSERT User Member vào family_members (role = member)',
                $insStmt->rowCount() === 1,
                'Đã INSERT ' . $insStmt->rowCount() . ' bản ghi family_members'
            );
        } else {
            addResult('Kịch bản 2 - INSERT User Member vào family_members (role = member)', false, 'Không có nhóm test để thêm thành viên');
        }
    } else {
        addResult('Kịch bản 2 - createFamilyWithAdmin() Owner tạo nhóm test', false, 'Bỏ qua vì không tạo đủ tài khoản');
        addResult('Kịch bản 2 - INSERT User Member vào family_members (role = member)', false, 'Bỏ qua vì không tạo đủ tài khoản');
    }


    if ($outsiderCreated) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $outsiderEmail]);
        $outsiderId = (int) $stmt->fetchColumn();
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: Outsider bị chặn + getFamilyMembersByFamilyId() đủ 2 thành viên
    // -------------------------------------------------------------------------
    if ($outsiderId !== null && $testFamilyId !== null && $ownerId !== null && $memberId !== null) {
        // Outsider chưa thuộc nhóm nào.
        $outsiderMembership = getFamilyMembershipByUser($pdo, $outsiderId);
        addResult(
            'Kịch bản 3 - Outsider: getFamilyMembershipByUser() -> false',
            $outsiderMembership === false,
            $outsiderMembership === false ? 'Chưa có nhóm (đúng)' : 'Trả về: ' . json_encode($outsiderMembership, JSON_UNESCAPED_UNICODE)
        );


        $outsiderBlocked = validateFamilyMemberAccess($outsiderMembership, $testFamilyId);
        addResult(
            'Kịch bản 3 - Outsider bị validateFamilyMemberAccess() chặn',
            $outsiderBlocked !== '',
            $outsiderBlocked === '' ? 'Không phát hiện lỗi (kỳ vọng bị chặn)' : 'Lỗi trả về: ' . $outsiderBlocked
        );


        // Danh sách thành viên của nhóm test.
        $members = getFamilyMembersByFamilyId($pdo, $testFamilyId);
        addResult(
            'Kịch bản 3 - getFamilyMembersByFamilyId() đủ 2 thành viên',
            count($members) === 2,
            'Số thành viên: ' . count($members) . ' (kỳ vọng 2)'
        );


        if (count($members) === 2) {
            // Đủ họ tên và email.
            $hasInfo = true;
            foreach ($members as $m) {
                if (($m['full_name'] ?? '') === '' || ($m['email'] ?? '') === '') {
                    $hasInfo = false;
                    break;
                }
            }
            addResult(
                'Kịch bản 3 - Đủ họ tên và email của từng thành viên',
                $hasInfo,
                $hasInfo
                    ? $members[0]['full_name'] . ' / ' . $members[1]['full_name']
                    : 'Thiếu full_name hoặc email'
            );


            // Phân biệt Owner: phải xếp đầu, role = admin và = created_by.
            $first = $members[0];
            $ownerRow = ($first['user_id'] ?? 0) == $ownerId
                && $first['role'] === 'admin'
                && (int) $first['created_by'] === (int) $ownerId
                && $first['full_name'] === 'US13 Test Owner';
            addResult(
                'Kịch bản 3 - Phân biệt User Owner (xếp đầu, role = admin, = created_by)',
                $ownerRow,
                $ownerRow
                    ? 'Owner: ' . $first['full_name'] . ' / ' . $first['role']
                    : 'Dòng đầu không phải Owner: ' . json_encode($first, JSON_UNESCAPED_UNICODE)
            );


            // Phân biệt User Member.
            $second = $members[1];
            $memberRow = ($second['user_id'] ?? 0) == $memberId
                && $second['role'] === 'member'
                && $second['full_name'] === 'US13 Test Member'
                && $second['email'] === $memberEmail;
            addResult(
                'Kịch bản 3 - Phân biệt User Member (role = member, đúng họ tên/email)',
                $memberRow,
                $memberRow
                    ? 'Member: ' . $second['full_name'] . ' / ' . $second['role']
                    : 'Dòng 2 không phải Member: ' . json_encode($second, JSON_UNESCAPED_UNICODE)
            );
        } else {
            addResult('Kịch bản 3 - Đủ họ tên và email của từng thành viên', false, 'Bỏ qua vì số thành viên không đúng 2');
            addResult('Kịch bản 3 - Phân biệt User Owner (xếp đầu, role = admin, = created_by)', false, 'Bỏ qua vì số thành viên không đúng 2');
            addResult('Kịch bản 3 - Phân biệt User Member (role = member, đúng họ tên/email)', false, 'Bỏ qua vì số thành viên không đúng 2');
        }
    } else {
        addResult('Kịch bản 3 - Outsider: getFamilyMembershipByUser() -> false', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Outsider bị validateFamilyMemberAccess() chặn', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - getFamilyMembersByFamilyId() đủ 2 thành viên', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Đủ họ tên và email của từng thành viên', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Phân biệt User Owner (xếp đầu, role = admin, = created_by)', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Phân biệt User Member (role = member, đúng họ tên/email)', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: DELETE nhóm test (FK CASCADE) + DELETE 3 tài khoản test
    // -------------------------------------------------------------------------
    if ($testFamilyId !== null) {
        $delFamily = $pdo->prepare('DELETE FROM families WHERE id = :id');
        $delFamily->execute([':id' => $testFamilyId]);
        $familyDeleted = $delFamily->rowCount() === 1;
        addResult(
            'Kịch bản 4 - DELETE nhóm test khỏi bảng families',
            $familyDeleted,
            $familyDeleted ? 'Đã xóa 1 bản ghi families' : 'Không xóa được bản ghi families'
        );


        // family_members phải tự xóa theo ON DELETE CASCADE.
        $memStmt = $pdo->prepare('SELECT COUNT(*) FROM family_members WHERE family_id = :fid');
        $memStmt->execute([':fid' => $testFamilyId]);
        $memLeft = (int) $memStmt->fetchColumn();
        addResult(
            'Kịch bản 4 - family_members tự xóa theo FK CASCADE',
            $memLeft === 0,
            $memLeft === 0 ? 'Không còn bản ghi family_members (đúng)' : 'Vẫn còn ' . $memLeft . ' bản ghi mồ côi'
        );
    } else {
        addResult('Kịch bản 4 - DELETE nhóm test khỏi bảng families', false, 'Không có nhóm test để xóa');
        addResult('Kịch bản 4 - family_members tự xóa theo FK CASCADE', false, 'Không có nhóm test để kiểm tra');
    }


    $deletedUsers = 0;
    foreach ([$ownerId, $memberId, $outsiderId] as $uid) {
        if ($uid !== null) {
            $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $delUser->execute([':id' => $uid]);
            $deletedUsers += $delUser->rowCount();
        }
    }
    addResult(
        'Kịch bản 4 - DELETE cả 3 tài khoản test bằng Prepared Statement',
        $deletedUsers === 3,
        'Đã xóa ' . $deletedUsers . '/3 tài khoản test'
    );


    // Kiểm tra sạch.
    $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email LIKE :prefix');
    $checkStmt->execute([':prefix' => 'test_us13_%']);
    $userLeft = (int) $checkStmt->fetchColumn();
    $famStmt = $pdo->prepare('SELECT COUNT(*) FROM families WHERE name = :name');
    $famStmt->execute([':name' => $testFamilyName]);
    $famLeft = (int) $famStmt->fetchColumn();
    addResult(
        'Kịch bản 4 - Kiểm tra sau khi xóa',
        $userLeft === 0 && $famLeft === 0,
        ($userLeft === 0 && $famLeft === 0)
            ? 'Nhóm và 3 tài khoản test đã bị xóa (đúng)'
            : 'Vẫn còn dữ liệu test: users=' . $userLeft . ', families=' . $famLeft
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($testFamilyId !== null) {
            $cleanupFamily = $pdo->prepare('DELETE FROM families WHERE id = :id');
            $cleanupFamily->execute([':id' => $testFamilyId]);
        }
        foreach ([$ownerId, $memberId, $outsiderId] as $uid) {
            if ($uid !== null) {
                $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $cleanupUser->execute([':id' => $uid]);
            }
        }
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email LIKE :prefix');
        $cleanupByEmail->execute([':prefix' => 'test_us13_%']);
        $cleanupFamilyByName = $pdo->prepare('DELETE FROM families WHERE name = :name');
        $cleanupFamilyByName->execute([':name' => $testFamilyName]);
    } catch (Throwable $e) {
        addResult('Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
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
$allPassed = $failCount === 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>US13-04 - Kiểm thử danh sách thành viên gia đình</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US13-04 - Kiểm thử tự động chức năng xem danh sách thành viên gia đình</h1>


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
