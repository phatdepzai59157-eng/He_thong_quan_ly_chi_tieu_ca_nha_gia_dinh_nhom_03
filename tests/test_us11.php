<?php


/**
 * US11-04 – Kiểm thử tự động chức năng tạo nhóm gia đình.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 /tests/test_us11.php
 *
 * Kịch bản:
 *  1. validateFamilyName(): chuỗi rỗng, 1 ký tự, > 100 ký tự -> chuỗi lỗi
 *     khác rỗng; tên hợp lệ -> chuỗi rỗng "".
 *  2. createUser() tài khoản test ngẫu nhiên -> isUserInFamily() ban đầu false
 *     -> createFamilyWithAdmin() -> mảng có family_id > 0 và invite_code hợp lệ.
 *  3. isUserInFamily() lần 2 -> bản ghi có trong cả families lẫn family_members
 *     với role = 'admin'; validateFamilyCreateRule() chặn tạo nhóm thứ hai.
 *  4. DELETE nhóm test khỏi families (family_members tự xóa theo FK CASCADE)
 *     + DELETE tài khoản test khỏi users bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_family_create.php (US11-03)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 và cả trong finally.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_create.php';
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
$testEmail = 'test_us11_' . $stamp . '@example.com';
$testFamilyName = 'Nhom test US11 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$testUserId = null;
$testFamilyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateFamilyName() sai -> lỗi; chuẩn -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'Chuỗi rỗng' => '',
        'Chuỗi 1 ký tự' => 'A',
        'Chuỗi > 100 ký tự' => str_repeat('B', 101),
    ];
    foreach ($invalidCases as $label => $name) {
        $error = validateFamilyName($name);
        addResult(
            'Kịch bản 1 - Sai: ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $validError = validateFamilyName('  ' . $testFamilyName . '  ');
    addResult(
        'Kịch bản 1 - Tên nhóm hợp lệ (2-100 ký tự)',
        $validError === '',
        $validError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $validError
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: createUser() -> isUserInFamily() = false
    //              -> createFamilyWithAdmin() -> family_id > 0 + invite_code hợp lệ
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US11 Automated', $testEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản test ngẫu nhiên',
        $created,
        $created ? 'Đã INSERT: ' . $testEmail : 'createUser() trả về false'
    );


    if ($created) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $testEmail]);
        $testUserId = (int) $stmt->fetchColumn();


        // isUserInFamily() ban đầu -> false.
        $before = isUserInFamily($pdo, $testUserId);
        addResult(
            'Kịch bản 2 - isUserInFamily() ban đầu -> false',
            $before === false,
            $before === false ? 'Chưa có nhóm (đúng)' : 'Trả về: ' . json_encode($before, JSON_UNESCAPED_UNICODE)
        );


        // Tạo nhóm gia đình test.
        $family = createFamilyWithAdmin($pdo, $testUserId, $testFamilyName);
        $inviteOk = is_array($family)
            && preg_match('/^[A-Z0-9]{8}$/', $family['invite_code'] ?? '') === 1;
        addResult(
            'Kịch bản 2 - createFamilyWithAdmin() -> family_id > 0 + invite_code hợp lệ',
            is_array($family) && $family['family_id'] > 0 && $inviteOk,
            is_array($family)
                ? 'family_id=' . $family['family_id'] . ', invite_code=' . $family['invite_code']
                : 'createFamilyWithAdmin() trả về false'
        );


        if (is_array($family)) {
            $testFamilyId = (int) $family['family_id'];
        }
    } else {
        addResult('Kịch bản 2 - isUserInFamily() ban đầu -> false', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 2 - createFamilyWithAdmin() -> family_id > 0 + invite_code hợp lệ', false, 'Bỏ qua vì không tạo được tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: isUserInFamily() lần 2 -> có trong families + family_members
    //              (role='admin'); validateFamilyCreateRule() chặn nhóm thứ hai
    // -------------------------------------------------------------------------
    if ($testUserId !== null && $testFamilyId !== null) {
        $info = isUserInFamily($pdo, $testUserId);
        addResult(
            'Kịch bản 3 - isUserInFamily() lần 2 -> mảng thông tin nhóm',
            is_array($info) && (int) $info['family_id'] === $testFamilyId && $info['role'] === 'admin',
            is_array($info)
                ? 'family_id=' . $info['family_id'] . ', name=' . $info['name'] . ', role=' . $info['role']
                : 'Trả về false (kỳ vọng mảng)'
        );


        // Bản ghi trong bảng families.
        $famStmt = $pdo->prepare('SELECT name, invite_code, created_by FROM families WHERE id = :id');
        $famStmt->execute([':id' => $testFamilyId]);
        $famRow = $famStmt->fetch();
        addResult(
            'Kịch bản 3 - Bản ghi tồn tại trong bảng families',
            $famRow !== false
                && $famRow['name'] === $testFamilyName
                && (int) $famRow['created_by'] === $testUserId,
            $famRow !== false
                ? 'name=' . $famRow['name'] . ', created_by=' . $famRow['created_by']
                : 'Không tìm thấy bản ghi families'
        );


        // Bản ghi trong bảng family_members với role = 'admin'.
        $memStmt = $pdo->prepare('SELECT role FROM family_members WHERE family_id = :fid AND user_id = :uid');
        $memStmt->execute([':fid' => $testFamilyId, ':uid' => $testUserId]);
        $role = $memStmt->fetchColumn();
        addResult(
            'Kịch bản 3 - Bản ghi family_members với role = admin',
            $role === 'admin',
            $role === 'admin' ? 'role=admin (đúng)' : 'role=' . var_export($role, true) . ' (kỳ vọng admin)'
        );


        // validateFamilyCreateRule() chặn tạo nhóm thứ hai.
        $ruleError = validateFamilyCreateRule($info);
        addResult(
            'Kịch bản 3 - validateFamilyCreateRule() chặn nhóm thứ hai',
            $ruleError !== '',
            $ruleError === '' ? 'Không phát hiện lỗi (kỳ vọng bị chặn)' : 'Lỗi trả về: ' . $ruleError
        );
    } else {
        addResult('Kịch bản 3 - isUserInFamily() lần 2 -> mảng thông tin nhóm', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Bản ghi tồn tại trong bảng families', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - Bản ghi family_members với role = admin', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - validateFamilyCreateRule() chặn nhóm thứ hai', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: DELETE nhóm test (family_members tự xóa theo FK CASCADE)
    //              + DELETE tài khoản test bằng Prepared Statement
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


    if ($testUserId !== null) {
        $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delUser->execute([':id' => $testUserId]);
        $userDeleted = $delUser->rowCount() === 1;
        addResult(
            'Kịch bản 4 - DELETE tài khoản test bằng Prepared Statement',
            $userDeleted,
            $userDeleted ? 'Đã xóa tài khoản test' : 'Không xóa được tài khoản test'
        );


        // Kiểm tra sạch.
        $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = :id');
        $checkStmt->execute([':id' => $testUserId]);
        $userLeft = (int) $checkStmt->fetchColumn();
        $famStmt = $pdo->prepare('SELECT COUNT(*) FROM families WHERE created_by = :uid');
        $famStmt->execute([':uid' => $testUserId]);
        $famLeft = (int) $famStmt->fetchColumn();
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            $userLeft === 0 && $famLeft === 0,
            ($userLeft === 0 && $famLeft === 0)
                ? 'Tài khoản và nhóm test đã bị xóa (đúng)'
                : 'Vẫn còn dữ liệu test: users=' . $userLeft . ', families=' . $famLeft
        );
    } else {
        addResult('Kịch bản 4 - DELETE tài khoản test bằng Prepared Statement', false, 'Không có tài khoản test để xóa');
        addResult('Kịch bản 4 - Kiểm tra sau khi xóa', false, 'Không có tài khoản test để kiểm tra');
    }
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($testFamilyId !== null) {
            $cleanupFamily = $pdo->prepare('DELETE FROM families WHERE id = :id');
            $cleanupFamily->execute([':id' => $testFamilyId]);
        }
        if ($testUserId !== null) {
            $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $cleanupUser->execute([':id' => $testUserId]);
        }
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email = :email');
        $cleanupByEmail->execute([':email' => $testEmail]);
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
    <title>US11-04 - Kiểm thử tạo nhóm gia đình</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US11-04 - Kiểm thử tự động chức năng tạo nhóm gia đình</h1>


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
