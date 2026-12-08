<?php


/**
 * US06-04 – Kiểm thử tự động chức năng thêm khoản chi tiêu.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us06.php
 *
 * Kịch bản:
 *  1. validateExpense() với tiền <= 0, category_id = 0, ngày tương lai -> lỗi;
 *     với dữ liệu chuẩn -> chuỗi rỗng "".
 *  2. getExpenseCategories($pdo, 0) không rỗng -> lấy id danh mục đầu tiên;
 *     isValidExpenseCategory() với id này -> true; với id không tồn tại -> false.
 *  3. createUser() tài khoản test -> createExpenseTransaction() ->
 *     truy vấn transactions xác nhận type = 'expense'.
 *  4. DELETE bản ghi giao dịch test + tài khoản test bằng Prepared Statement.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_expense.php';
require_once __DIR__ . '/../models/expense_model.php';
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
$testEmail = 'test_us06_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$noteTest = 'US06 test ' . $stamp;
$testUserId = null;
$transactionId = null;
$firstExpenseCategoryId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateExpense() lỗi khác rỗng; dữ liệu chuẩn -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'Số tiền = 0' => validateExpense('0', '4', $today, ''),
        'Số tiền âm' => validateExpense('-5000', '4', $today, ''),
        'category_id = 0' => validateExpense('1000', '0', $today, ''),
        'Ngày ở tương lai' => validateExpense('1000', '4', $tomorrow, ''),
    ];
    foreach ($invalidCases as $label => $error) {
        addResult(
            'Kịch bản 1 - ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $errorValid = validateExpense('350000', '4', $today, 'Ăn trưa');
    addResult(
        'Kịch bản 1 - Dữ liệu chuẩn hợp lệ',
        $errorValid === '',
        $errorValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $errorValid
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: getExpenseCategories($pdo, 0) + isValidExpenseCategory()
    // -------------------------------------------------------------------------
    $categories = getExpenseCategories($pdo, 0);
    $hasCategories = is_array($categories) && count($categories) > 0
        && isset($categories[0]['id'], $categories[0]['name']);
    addResult(
        'Kịch bản 2 - getExpenseCategories($pdo, 0) không rỗng',
        $hasCategories,
        $hasCategories
            ? 'Trả về ' . count($categories) . ' danh mục chi mặc định, đầu tiên: ' . $categories[0]['name']
            : 'Danh sách rỗng hoặc thiếu id/name'
    );


    if ($hasCategories) {
        $firstExpenseCategoryId = (int) $categories[0]['id'];


        $validCat = isValidExpenseCategory($pdo, $firstExpenseCategoryId, 0);
        addResult(
            'Kịch bản 2 - isValidExpenseCategory() với id danh mục đầu tiên',
            $validCat === true,
            $validCat ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );
    } else {
        addResult('Kịch bản 2 - isValidExpenseCategory() với id danh mục đầu tiên', false, 'Bỏ qua vì không lấy được danh mục');
    }


    $missingCat = isValidExpenseCategory($pdo, 999999, 0);
    addResult(
        'Kịch bản 2 - isValidExpenseCategory() với id không tồn tại',
        $missingCat === false,
        $missingCat === false ? 'Trả về false (đúng)' : 'Trả về true (kỳ vọng false)'
    );


    // -------------------------------------------------------------------------
    // Kịch bản 3: createUser() -> createExpenseTransaction() -> xác nhận trong DB
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US06 Automated', $testEmail, $hashed);
    addResult(
        'Kịch bản 3 - createUser() tài khoản test',
        $created,
        $created ? 'Đã INSERT: ' . $testEmail : 'createUser() trả về false'
    );


    if ($created) {
        $testUserId = (int) $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($testEmail))->fetchColumn();


        if ($firstExpenseCategoryId !== null) {
            $saved = createExpenseTransaction($pdo, $testUserId, $firstExpenseCategoryId, '350000', $today, $noteTest);
            addResult(
                'Kịch bản 3 - createExpenseTransaction() thành công',
                $saved,
                $saved ? 'Đã INSERT giao dịch chi tiêu test' : 'createExpenseTransaction() trả về false'
            );


            $stmt = $pdo->prepare('SELECT id, type FROM transactions WHERE user_id = :user_id AND note = :note LIMIT 1');
            $stmt->execute([':user_id' => $testUserId, ':note' => $noteTest]);
            $row = $stmt->fetch();
            $isExpense = $row !== false && $row['type'] === 'expense';
            addResult(
                'Kịch bản 3 - Bản ghi có type = expense',
                $isExpense,
                $isExpense
                    ? 'Đã lưu id=' . $row['id'] . ', type=expense'
                    : 'Không tìm thấy bản ghi hoặc sai type: ' . var_export($row, true)
            );
            if ($row !== false) {
                $transactionId = (int) $row['id'];
            }
        } else {
            addResult('Kịch bản 3 - createExpenseTransaction() thành công', false, 'Bỏ qua vì không có danh mục chi');
            addResult('Kịch bản 3 - Bản ghi có type = expense', false, 'Bỏ qua vì không có danh mục chi');
        }
    } else {
        addResult('Kịch bản 3 - createExpenseTransaction() thành công', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 3 - Bản ghi có type = expense', false, 'Bỏ qua vì không tạo được tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: DELETE giao dịch test + tài khoản test bằng Prepared Statement
    // -------------------------------------------------------------------------
    if ($testUserId !== null) {
        $delTx = $pdo->prepare('DELETE FROM transactions WHERE user_id = :user_id');
        $delTx->execute([':user_id' => $testUserId]);
        $txDeleted = $delTx->rowCount() >= 1;
        addResult(
            'Kịch bản 4 - DELETE bản ghi giao dịch test',
            $txDeleted,
            $txDeleted ? 'Đã xóa ' . $delTx->rowCount() . ' bản ghi giao dịch' : 'Không xóa được bản ghi giao dịch'
        );


        $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delUser->execute([':id' => $testUserId]);
        $userDeleted = $delUser->rowCount() === 1;
        addResult(
            'Kịch bản 4 - DELETE tài khoản test',
            $userDeleted,
            $userDeleted ? 'Đã xóa tài khoản test' : 'Không xóa được tài khoản test'
        );


        $userLeft = isEmailExists($pdo, $testEmail) ? 1 : 0;
        $stmtLeft = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = :user_id');
        $stmtLeft->execute([':user_id' => $testUserId]);
        $txLeft = (int) $stmtLeft->fetchColumn();
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            $userLeft === 0 && $txLeft === 0,
            ($userLeft === 0 && $txLeft === 0)
                ? 'Tài khoản và giao dịch test đã bị xóa (đúng)'
                : 'Vẫn còn dữ liệu test: users=' . $userLeft . ', transactions=' . $txLeft
        );
    } else {
        addResult('Kịch bản 4 - DELETE bản ghi giao dịch test', false, 'Không có tài khoản test để xóa');
        addResult('Kịch bản 4 - DELETE tài khoản test', false, 'Không có tài khoản test để xóa');
        addResult('Kịch bản 4 - Kiểm tra sau khi xóa', false, 'Không có tài khoản test để kiểm tra');
    }
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($testUserId !== null) {
            $cleanupTx = $pdo->prepare('DELETE FROM transactions WHERE user_id = :user_id');
            $cleanupTx->execute([':user_id' => $testUserId]);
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
    <title>US06-04 - Kiểm thử thêm khoản chi tiêu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US06-04 - Kiểm thử tự động chức năng thêm khoản chi tiêu</h1>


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
        Database: <code>family_finance</code> &mdash; dữ liệu test được tự xóa sau khi kiểm thử .
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
