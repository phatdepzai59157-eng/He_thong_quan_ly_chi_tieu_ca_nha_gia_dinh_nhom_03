<?php


/**
 * US02-04 – Kiểm thử tự động chức năng đăng nhập đúng, sai và đăng xuất.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us02.php
 *
 * Kịch bản:
 *  1. findUserByEmail() với email không tồn tại -> trả về false.
 *  2. createUser() tài khoản test -> findUserByEmail() -> password_verify() đúng
 *     -> findUserById() khớp email.
 *  3. password_verify() mật khẩu sai -> false; mô phỏng đăng nhập/đăng xuất
 *     bằng $_SESSION['user_id'] cho isLoggedIn().
 *  4. DELETE bản ghi test bằng Prepared Statement -> giữ sạch database.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';
require_once __DIR__ . '/../models/user_create_model.php';
require_once __DIR__ . '/../models/user_auth_model.php';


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


// Chuẩn bị dữ liệu test dùng chung cho các kịch bản.
$testEmail = 'test_us02_' . date('YmdHis') . '_' . random_int(10000, 99999) . '@example.com';
$testPassword = 'secret123';
$hashedPassword = password_hash($testPassword, PASSWORD_DEFAULT);
$createdUserId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: email không tồn tại -> findUserByEmail() trả về false
    // -------------------------------------------------------------------------
    $missingEmail = 'missing_us02_' . date('YmdHis') . '_' . random_int(10000, 99999) . '@example.com';
    $missingUser = findUserByEmail($pdo, $missingEmail);
    addResult(
        'Kịch bản 1 - Email không tồn tại',
        $missingUser === false,
        $missingUser === false ? 'Trả về false (đúng)' : 'Trả về: ' . var_export($missingUser, true)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: tạo tài khoản test -> tìm theo email -> verify mật khẩu đúng
    //             -> tìm theo id khớp email
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US02 Automated', $testEmail, $hashedPassword);
    addResult(
        'Kịch bản 2 - createUser() thành công',
        $created,
        $created ? 'Đã INSERT tài khoản test: ' . $testEmail : 'createUser() trả về false'
    );


    $user = findUserByEmail($pdo, $testEmail);
    addResult(
        'Kịch bản 2 - findUserByEmail() sau khi tạo',
        $user !== false,
        $user !== false ? 'Tìm thấy tài khoản (đúng)' : 'Không tìm thấy tài khoản (kỳ vọng có)'
    );


    if ($user !== false) {
        $createdUserId = (int) $user['id'];


        $verifyOk = password_verify($testPassword, $user['password']);
        addResult(
            'Kịch bản 2 - password_verify() mật khẩu đúng',
            $verifyOk,
            $verifyOk ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );


        $userById = findUserById($pdo, $createdUserId);
        $emailMatches = $userById !== false && $userById['email'] === $testEmail;
        addResult(
            'Kịch bản 2 - findUserById() khớp email',
            $emailMatches,
            $emailMatches
                ? 'findUserById() trả về đúng email: ' . $testEmail
                : 'Không khớp email: ' . var_export($userById, true)
        );
    } else {
        addResult('Kịch bản 2 - password_verify() mật khẩu đúng', false, 'Bỏ qua vì không tìm thấy tài khoản');
        addResult('Kịch bản 2 - findUserById() khớp email', false, 'Bỏ qua vì không tìm thấy tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: mật khẩu sai -> false; mô phỏng đăng nhập/đăng xuất
    // -------------------------------------------------------------------------
    $verifyWrong = password_verify('wrong_password_us02', $user['password'] ?? '');
    addResult(
        'Kịch bản 3 - password_verify() mật khẩu sai',
        $verifyWrong === false,
        $verifyWrong === false ? 'Trả về false (đúng)' : 'Trả về true (kỳ vọng false)'
    );


    // Mô phỏng đăng nhập: gán $_SESSION['user_id'] -> isLoggedIn() phải true.
    $_SESSION['user_id'] = $createdUserId ?? 0;
    $loggedIn = isLoggedIn();
    addResult(
        'Kịch bản 3 - isLoggedIn() khi đã gán phiên',
        $loggedIn === true,
        $loggedIn ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
    );


    // Mô phỏng đăng xuất: xóa $_SESSION['user_id'] -> isLoggedIn() phải false.
    unset($_SESSION['user_id']);
    $loggedOut = isLoggedIn();
    addResult(
        'Kịch bản 3 - isLoggedIn() sau khi xóa phiên',
        $loggedOut === false,
        $loggedOut === false ? 'Trả về false (đúng)' : 'Trả về true (kỳ vọng false)'
    );


    // -------------------------------------------------------------------------
    // Kịch bản 4: xóa bản ghi test bằng Prepared Statement
    // -------------------------------------------------------------------------
    if ($createdUserId !== null) {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $createdUserId]);
        $deleted = $stmt->rowCount() > 0;


        addResult(
            'Kịch bản 4 - DELETE bằng Prepared Statement',
            $deleted,
            $deleted ? 'Đã xóa 1 bản ghi test' : 'Không xóa được bản ghi test'
        );


        $existsAfterDelete = isEmailExists($pdo, $testEmail);
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            $existsAfterDelete === false,
            $existsAfterDelete ? 'Bản ghi vẫn tồn tại (kỳ vọng đã xóa)' : 'Bản ghi đã bị xóa (đúng)'
        );
    } else {
        addResult('Kịch bản 4 - DELETE bằng Prepared Statement', false, 'Không có id tài khoản test để xóa');
    }
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($createdUserId !== null) {
            $cleanup = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $cleanup->execute([':id' => $createdUserId]);
        }
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email = :email');
        $cleanupByEmail->execute([':email' => $testEmail]);
    } catch (Throwable $e) {
        addResult('Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
    }


    // Xóa mô phỏng phiên để không ảnh hưởng phiên trình duyệt thật.
    unset($_SESSION['user_id']);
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
    <title>US02-04 - Kiểm thử chức năng đăng nhập</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US02-04 - Kiểm thử tự động đăng nhập đúng, sai và đăng xuất</h1>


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
