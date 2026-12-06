<?php


/**
 * US03-04 – Kiểm thử tự động chức năng xem và cập nhật thông tin cá nhân.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nhan_gia_dinh_nhom_03/tests/test_us03.php
 *
 * Kịch bản:
 *  1. validateProfile() với dữ liệu không hợp lệ -> chuỗi lỗi khác rỗng;
 *     với dữ liệu hợp lệ -> chuỗi rỗng "".
 *  2. Tạo 2 tài khoản test bằng createUser() -> getUserProfileById() tài khoản 1
 *     khớp họ tên, email ban đầu.
 *  3. isEmailTakenByOther() với email chính mình -> false, với email tài khoản 2 -> true;
 *     updateUserProfile() đổi họ tên + email -> getUserProfileById() xác nhận trong DB.
 *  4. DELETE cả 2 bản ghi test bằng Prepared Statement -> giữ sạch database.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_profile.php';
require_once __DIR__ . '/../models/user_create_model.php';
require_once __DIR__ . '/../models/user_update_model.php';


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
$email1 = 'test_us03_a_' . $stamp . '@example.com';
$email2 = 'test_us03_b_' . $stamp . '@example.com';
$name1 = 'Test US03 User A';
$name2 = 'Test US03 User B';
$newName1 = 'Test US03 User A Updated';
$newEmail1 = 'test_us03_a_new_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$id1 = null;
$id2 = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateProfile() không hợp lệ -> lỗi; hợp lệ -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'Tên rỗng' => validateProfile('', 'a@example.com'),
        'Tên 1 ký tự' => validateProfile('A', 'a@example.com'),
        'Email sai định dạng' => validateProfile('Nguyen Van A', 'not-an-email'),
        'Email quá 100 ký tự' => validateProfile('Nguyen Van A', str_repeat('a', 95) . '@x.com'),
    ];
    foreach ($invalidCases as $label => $error) {
        addResult(
            'Kịch bản 1 - ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $errorValid = validateProfile('Nguyen Van B', 'b@example.com');
    addResult(
        'Kịch bản 1 - Dữ liệu hợp lệ',
        $errorValid === '',
        $errorValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $errorValid
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: tạo 2 tài khoản test -> getUserProfileById() khớp dữ liệu
    // -------------------------------------------------------------------------
    $created1 = createUser($pdo, $name1, $email1, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản 1',
        $created1,
        $created1 ? 'Đã INSERT: ' . $email1 : 'createUser() trả về false'
    );


    $created2 = createUser($pdo, $name2, $email2, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản 2',
        $created2,
        $created2 ? 'Đã INSERT: ' . $email2 : 'createUser() trả về false'
    );


    if ($created1 && $created2) {
        $id1 = (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($email1))->fetchColumn();
        $id2 = (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($email2))->fetchColumn();


        $profile1 = getUserProfileById($pdo, $id1);
        $matchInitial = $profile1 !== false
            && $profile1['full_name'] === $name1
            && $profile1['email'] === $email1;
        addResult(
            'Kịch bản 2 - getUserProfileById() khớp dữ liệu ban đầu',
            $matchInitial,
            $matchInitial
                ? 'Đọc đúng họ tên và email: ' . $name1 . ' / ' . $email1
                : 'Dữ liệu không khớp: ' . var_export($profile1, true)
        );
    } else {
        $id1 = null;
        $id2 = null;
        addResult('Kịch bản 2 - getUserProfileById() khớp dữ liệu ban đầu', false, 'Bỏ qua vì không tạo đủ 2 tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: isEmailTakenByOther() 2 chiều -> updateUserProfile() -> đọc lại
    // -------------------------------------------------------------------------
    if ($id1 !== null && $id2 !== null) {
        $takenOwn = isEmailTakenByOther($pdo, $email1, $id1);
        addResult(
            'Kịch bản 3 - isEmailTakenByOther() email của chính mình',
            $takenOwn === false,
            $takenOwn === false ? 'Trả về false (đúng)' : 'Trả về true (kỳ vọng false)'
        );


        $takenOther = isEmailTakenByOther($pdo, $email2, $id1);
        addResult(
            'Kịch bản 3 - isEmailTakenByOther() email của tài khoản 2',
            $takenOther === true,
            $takenOther ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );


        $updated = updateUserProfile($pdo, $id1, $newName1, $newEmail1);
        addResult(
            'Kịch bản 3 - updateUserProfile() thành công',
            $updated,
            $updated ? 'Đã UPDATE tài khoản 1' : 'updateUserProfile() trả về false'
        );


        $profileAfter = getUserProfileById($pdo, $id1);
        $matchAfter = $profileAfter !== false
            && $profileAfter['full_name'] === $newName1
            && $profileAfter['email'] === $newEmail1;
        addResult(
            'Kịch bản 3 - Đọc lại xác nhận đã cập nhật',
            $matchAfter,
            $matchAfter
                ? 'DB đã lưu: ' . $newName1 . ' / ' . $newEmail1
                : 'Dữ liệu chưa đúng: ' . var_export($profileAfter, true)
        );
    } else {
        addResult('Kịch bản 3 - isEmailTakenByOther() email của chính mình', false, 'Bỏ qua vì thiếu tài khoản test');
        addResult('Kịch bản 3 - isEmailTakenByOther() email của tài khoản 2', false, 'Bỏ qua vì thiếu tài khoản test');
        addResult('Kịch bản 3 - updateUserProfile() thành công', false, 'Bỏ qua vì thiếu tài khoản test');
        addResult('Kịch bản 3 - Đọc lại xác nhận đã cập nhật', false, 'Bỏ qua vì thiếu tài khoản test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: xóa cả 2 bản ghi test bằng Prepared Statement
    // -------------------------------------------------------------------------
    if ($id1 !== null && $id2 !== null) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id IN (:id1, :id2)');
        $stmt->execute([':id1' => $id1, ':id2' => $id2]);
        $deleted = $stmt->rowCount() === 2;


        addResult(
            'Kịch bản 4 - DELETE cả 2 bản ghi bằng Prepared Statement',
            $deleted,
            $deleted ? 'Đã xóa 2 bản ghi test' : 'Số bản ghi xóa được: ' . $stmt->rowCount() . ' (kỳ vọng 2)'
        );


        $left1 = isEmailExists($pdo, $email1);
        $left2 = isEmailExists($pdo, $email2);
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            !$left1 && !$left2,
            (!$left1 && !$left2) ? 'Cả 2 tài khoản test đã bị xóa (đúng)' : 'Vẫn còn bản ghi test tồn tại'
        );
    } else {
        addResult('Kịch bản 4 - DELETE cả 2 bản ghi bằng Prepared Statement', false, 'Không có id tài khoản test để xóa');
    }
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($id1 !== null || $id2 !== null) {
            $cleanup = $pdo->prepare('DELETE FROM users WHERE id IN (:id1, :id2)');
            $cleanup->execute([':id1' => $id1 ?? 0, ':id2' => $id2 ?? 0]);
        }
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email IN (:email1, :email2, :email3)');
        $cleanupByEmail->execute([
            ':email1' => $email1,
            ':email2' => $email2,
            ':email3' => $newEmail1,
        ]);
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
    <title>US03-04 - Kiểm thử thông tin cá nhân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US03-04 - Kiểm thử tự động xem và cập nhật thông tin cá nhân</h1>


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
