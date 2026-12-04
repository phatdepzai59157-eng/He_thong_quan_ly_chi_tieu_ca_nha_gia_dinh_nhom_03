<?php


/**
 * US01-04 – Kiểm thử tự động chức năng đăng ký.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us01.php
 *
 * Kịch bản:
 *  1. validateRegister() với dữ liệu không hợp lệ -> chuỗi lỗi khác rỗng.
 *  2. validateRegister() với dữ liệu hợp lệ -> chuỗi rỗng "".
 *  3. createUser() với email test ngẫu nhiên -> isEmailExists() trả true.
 *  4. DELETE bản ghi test bằng Prepared Statement -> giữ sạch database.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_register.php';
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


// ---------------------------------------------------------------------------
// Kịch bản 1: dữ liệu không hợp lệ -> trả về chuỗi lỗi khác rỗng
// ---------------------------------------------------------------------------
$case1 = [
    'Trường rỗng' => validateRegister('', '', '', ''),
    'Sai định dạng email' => validateRegister('Nguyen Van A', 'not-an-email', 'secret123', 'secret123'),
    'Mật khẩu dưới 6 ký tự' => validateRegister('Nguyen Van A', 'a@example.com', '12345', '12345'),
    'Lệch mật khẩu xác nhận' => validateRegister('Nguyen Van A', 'a@example.com', 'secret123', 'secret124'),
];


foreach ($case1 as $label => $error) {
    addResult(
        'Kịch bản 1 - ' . $label,
        $error !== '',
        $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
    );
}


// ---------------------------------------------------------------------------
// Kịch bản 2: dữ liệu hợp lệ -> trả về chuỗi rỗng
// ---------------------------------------------------------------------------
$errorValid = validateRegister('Nguyen Van A', 'a@example.com', 'secret123', 'secret123');
addResult(
    'Kịch bản 2 - Dữ liệu hợp lệ',
    $errorValid === '',
    $errorValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $errorValid
);


// ---------------------------------------------------------------------------
// Kịch bản 3 + 4: tạo tài khoản test, kiểm tra, rồi xóa để giữ sạch DB
// ---------------------------------------------------------------------------
$testEmail = 'test_us01_' . date('YmdHis') . '_' . random_int(10000, 99999) . '@example.com';
$created = false;


try {
    // Kịch bản 3: createUser() rồi isEmailExists() phải trả true.
    $hashed = password_hash('secret123', PASSWORD_DEFAULT);
    $created = createUser($pdo, 'Test US01 Automated', $testEmail, $hashed);


    addResult(
        'Kịch bản 3 - createUser() thành công',
        $created,
        $created ? 'Đã INSERT tài khoản test: ' . $testEmail : 'createUser() trả về false'
    );


    $exists = isEmailExists($pdo, $testEmail);
    addResult(
        'Kịch bản 3 - isEmailExists() sau khi tạo',
        $exists === true,
        $exists ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
    );


    // Kịch bản 4: xóa bản ghi test bằng Prepared Statement.
    $stmt = $pdo->prepare('DELETE FROM users WHERE email = :email');
    $stmt->execute([':email' => $testEmail]);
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
} catch (Throwable $e) {
    addResult('Kịch bản 3/4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Đảm bảo không để lại dữ liệu test nếu có lỗi giữa chừng.
    if ($created) {
        try {
            $cleanup = $pdo->prepare('DELETE FROM users WHERE email = :email');
            $cleanup->execute([':email' => $testEmail]);
        } catch (Throwable $e) {
            addResult('Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
        }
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
    <title>US01-04 - Kiểm thử chức năng đăng ký</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US01-04 - Kiểm thử tự động chức năng đăng ký</h1>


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
        Database: <code>family_finance</code> &mdash; dữ liệu test được tự xóa sau khi kiểm thử (AGENTS.md Mục 11).
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
