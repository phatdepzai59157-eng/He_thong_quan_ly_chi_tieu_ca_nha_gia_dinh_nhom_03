<?php


/**
 * US09-04 – Kiểm thử tự động chức năng phân loại giao dịch (danh mục).
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us09.php
 *
 * Kịch bản:
 *  1. validateCategory() với tên rỗng, tên 1 ký tự, loại sai -> lỗi;
 *     dữ liệu chuẩn -> chuỗi rỗng "".
 *  2. getCategoriesByType($pdo, 0, 'income'/'expense') -> danh mục mặc định
 *     trong database.sql tồn tại và phân tách đúng loại (3 thu / 5 chi).
 *  3. createUser() tài khoản test -> createCategory() 1 danh mục thu + 1 danh mục chi
 *     cá nhân -> isCategoryExists() true khi trùng tên ->
 *     getAllCategoriesByUser() bao gồm cả 2 danh mục vừa tạo.
 *  4. deleteUserCategory() xóa 2 danh mục cá nhân test + DELETE tài khoản test
 *     bằng Prepared Statement -> giữ sạch database.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_category.php';
require_once __DIR__ . '/../models/category_model.php';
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
$testEmail = 'test_us09_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$incomeCatName = 'Thu nhap test ' . $stamp;
$expenseCatName = 'Chi tieu test ' . $stamp;
$testUserId = null;
$incomeCatId = null;
$expenseCatId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateCategory() không hợp lệ -> lỗi; hợp lệ -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'Tên rỗng' => validateCategory('', 'income'),
        'Tên 1 ký tự' => validateCategory('A', 'income'),
        'Loại sai khác income/expense' => validateCategory('Du lich', 'khac'),
        'Loại là INCOME chữ hoa' => validateCategory('Du lich', 'INCOME'),
    ];
    foreach ($invalidCases as $label => $error) {
        addResult(
            'Kịch bản 1 - ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $errorValid = validateCategory('Du lich', 'income');
    addResult(
        'Kịch bản 1 - Dữ liệu chuẩn hợp lệ',
        $errorValid === '',
        $errorValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $errorValid
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: danh mục mặc định theo loại (income 3 / expense 5 theo database.sql)
    // -------------------------------------------------------------------------
    $incomeDefaults = getCategoriesByType($pdo, 0, 'income');
    $expenseDefaults = getCategoriesByType($pdo, 0, 'expense');


    $incomeOk = count($incomeDefaults) === 3;
    foreach ($incomeDefaults as $c) {
        if ($c['type'] !== 'income') {
            $incomeOk = false;
        }
    }
    addResult(
        'Kịch bản 2 - getCategoriesByType($pdo, 0, income) = 3 danh mục',
        $incomeOk,
        $incomeOk
            ? 'Đúng 3 danh mục thu mặc định: ' . implode(', ', array_column($incomeDefaults, 'name'))
            : 'Số lượng hoặc loại không đúng: ' . count($incomeDefaults)
    );


    $expenseOk = count($expenseDefaults) === 5;
    foreach ($expenseDefaults as $c) {
        if ($c['type'] !== 'expense') {
            $expenseOk = false;
        }
    }
    addResult(
        'Kịch bản 2 - getCategoriesByType($pdo, 0, expense) = 5 danh mục',
        $expenseOk,
        $expenseOk
            ? 'Đúng 5 danh mục chi mặc định: ' . implode(', ', array_column($expenseDefaults, 'name'))
            : 'Số lượng hoặc loại không đúng: ' . count($expenseDefaults)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 3: createUser -> createCategory thu + chi -> isCategoryExists
    //             -> getAllCategoriesByUser bao gồm danh mục mới
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US09 Automated', $testEmail, $hashed);
    addResult(
        'Kịch bản 3 - createUser() tài khoản test',
        $created,
        $created ? 'Đã INSERT: ' . $testEmail : 'createUser() trả về false'
    );


    if ($created) {
        $testUserId = (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($testEmail))->fetchColumn();


        $incCreated = createCategory($pdo, $testUserId, $incomeCatName, 'income');
        addResult(
            'Kịch bản 3 - createCategory() danh mục thu nhập cá nhân',
            $incCreated,
            $incCreated ? 'Đã INSERT: ' . $incomeCatName : 'createCategory() trả về false'
        );


        $expCreated = createCategory($pdo, $testUserId, $expenseCatName, 'expense');
        addResult(
            'Kịch bản 3 - createCategory() danh mục chi tiêu cá nhân',
            $expCreated,
            $expCreated ? 'Đã INSERT: ' . $expenseCatName : 'createCategory() trả về false'
        );


        if ($incCreated) {
            $incomeCatId = (int) $pdo->query('SELECT id FROM categories WHERE user_id = ' . $testUserId . ' AND name = ' . $pdo->quote($incomeCatName))->fetchColumn();
        }
        if ($expCreated) {
            $expenseCatId = (int) $pdo->query('SELECT id FROM categories WHERE user_id = ' . $testUserId . ' AND name = ' . $pdo->quote($expenseCatName))->fetchColumn();
        }


        $existsDup = isCategoryExists($pdo, $testUserId, $incomeCatName, 'income');
        addResult(
            'Kịch bản 3 - isCategoryExists() trùng tên danh mục thu',
            $existsDup === true,
            $existsDup ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );


        $allCats = getAllCategoriesByUser($pdo, $testUserId);
        $names = array_column($allCats, 'name');
        $includesBoth = in_array($incomeCatName, $names, true) && in_array($expenseCatName, $names, true);
        addResult(
            'Kịch bản 3 - getAllCategoriesByUser() gồm 2 danh mục vừa tạo',
            $includesBoth,
            $includesBoth
                ? 'Tổng ' . count($allCats) . ' danh mục (8 mặc định + 2 cá nhân)'
                : 'Thiếu danh mục test trong danh sách'
        );
    } else {
        addResult('Kịch bản 3 - createCategory() danh mục thu nhập cá nhân', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 3 - createCategory() danh mục chi tiêu cá nhân', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 3 - isCategoryExists() trùng tên danh mục thu', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 3 - getAllCategoriesByUser() gồm 2 danh mục vừa tạo', false, 'Bỏ qua vì không tạo được tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: deleteUserCategory() 2 danh mục cá nhân + DELETE tài khoản test
    // -------------------------------------------------------------------------
    if ($incomeCatId !== null && $expenseCatId !== null) {
        $delInc = deleteUserCategory($pdo, $incomeCatId, $testUserId);
        $delExp = deleteUserCategory($pdo, $expenseCatId, $testUserId);
        addResult(
            'Kịch bản 4 - deleteUserCategory() xóa 2 danh mục cá nhân',
            $delInc && $delExp,
            ($delInc && $delExp) ? 'Đã xóa cả 2 danh mục test' : 'Xóa thất bại (inc=' . var_export($delInc, true) . ', exp=' . var_export($delExp, true) . ')'
        );
    } else {
        addResult('Kịch bản 4 - deleteUserCategory() xóa 2 danh mục cá nhân', false, 'Không có id danh mục test để xóa');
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


        $userLeft = isEmailExists($pdo, $testEmail) ? 1 : 0;
        $catLeftStmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE user_id = :user_id');
        $catLeftStmt->execute([':user_id' => $testUserId]);
        $catLeft = (int) $catLeftStmt->fetchColumn();
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            $userLeft === 0 && $catLeft === 0,
            ($userLeft === 0 && $catLeft === 0)
                ? 'Tài khoản và danh mục test đã bị xóa (đúng)'
                : 'Vẫn còn dữ liệu test: users=' . $userLeft . ', categories=' . $catLeft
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
        if ($incomeCatId !== null || $expenseCatId !== null) {
            $cleanupCat = $pdo->prepare('DELETE FROM categories WHERE id IN (:id1, :id2)');
            $cleanupCat->execute([':id1' => $incomeCatId ?? 0, ':id2' => $expenseCatId ?? 0]);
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
    <title>US09-04 - Kiểm thử phân loại giao dịch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US09-04 - Kiểm thử tự động chức năng phân loại giao dịch</h1>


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
