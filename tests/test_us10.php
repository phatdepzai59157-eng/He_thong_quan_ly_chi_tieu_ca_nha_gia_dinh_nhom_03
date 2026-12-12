<?php


/**
 * US10-04 – Kiểm thử tự động chức năng tìm kiếm và lọc giao dịch.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 	/tests/test_us10.php
 *
 * Kịch bản:
 *  1. validateTransactionFilter() với điều kiện sai (loại không hợp lệ,
 *     date_from > date_to, từ khóa > 100 ký tự) -> chuỗi lỗi khác rỗng;
 *     bộ điều kiện hợp lệ -> chuỗi rỗng "".
 *  2. createUser() tài khoản test ngẫu nhiên -> createIncomeTransaction()
 *     (ghi chú "Luong du an alpha test") + createExpenseTransaction()
 *     (ghi chú "An trua bun bo test") vào 2 ngày khác nhau.
 *  3. searchTransactionsByUser() 3 trường hợp:
 *     - keyword "bun bo" -> đúng 1 giao dịch chi;
 *     - type='income' + date_from/date_to -> đúng 1 giao dịch thu;
 *     - keyword "khong_co_du_lieu_999" -> mảng rỗng [].
 *  4. DELETE giao dịch test + DELETE tài khoản test bằng Prepared Statement.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_filter.php';
require_once __DIR__ . '/../models/transaction_search_model.php';
require_once __DIR__ . '/../models/income_model.php';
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
$testEmail = 'test_us10_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$testUserId = null;
$incomeCatId = null;
$expenseCatId = null;


$incomeNote = 'Luong du an alpha test';
$expenseNote = 'An trua bun bo test';
$incomeDate = '2026-12-03';
$expenseDate = '2026-12-07';


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateTransactionFilter() điều kiện sai -> lỗi; chuẩn -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'Loại giao dịch không hợp lệ' => validateTransactionFilter(['type' => 'all']),
        'date_from > date_to' => validateTransactionFilter([
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-01',
        ]),
        'Từ khóa > 100 ký tự' => validateTransactionFilter([
            'keyword' => str_repeat('a', 101),
        ]),
    ];
    foreach ($invalidCases as $label => $error) {
        addResult(
            'Kịch bản 1 - Sai: ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $validError = validateTransactionFilter([
        'keyword' => 'bun bo',
        'type' => 'income',
        'category_id' => '3',
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-31',
    ]);
    addResult(
        'Kịch bản 1 - Bộ điều kiện hợp lệ',
        $validError === '',
        $validError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $validError
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: createUser() + 1 giao dịch thu + 1 giao dịch chi (2 ngày khác nhau)
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US10 Automated', $testEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản test ngẫu nhiên',
        $created,
        $created ? 'Đã INSERT: ' . $testEmail : 'createUser() trả về false'
    );


    if ($created) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $testEmail]);
        $testUserId = (int) $stmt->fetchColumn();


        $incStmt = $pdo->prepare(
            'SELECT id FROM categories WHERE user_id IS NULL AND type = \'income\' ORDER BY id ASC LIMIT 1'
        );
        $incStmt->execute();
        $incomeCatId = (int) $incStmt->fetchColumn();


        $expStmt = $pdo->prepare(
            'SELECT id FROM categories WHERE user_id IS NULL AND type = \'expense\' ORDER BY id ASC LIMIT 1'
        );
        $expStmt->execute();
        $expenseCatId = (int) $expStmt->fetchColumn();


        $incomeOk = $incomeCatId > 0 && createIncomeTransaction(
            $pdo,
            $testUserId,
            $incomeCatId,
            '20000000',
            $incomeDate,
            $incomeNote . ' ' . $stamp
        );
        addResult(
            'Kịch bản 2 - createIncomeTransaction() ghi chú "Luong du an alpha test"',
            $incomeOk,
            $incomeOk
                ? 'Đã INSERT income ngày ' . $incomeDate
                : 'createIncomeTransaction() trả về false (category_id=' . $incomeCatId . ')'
        );


        $expenseOk = $expenseCatId > 0 && createExpenseTransaction(
            $pdo,
            $testUserId,
            $expenseCatId,
            '85000',
            $expenseDate,
            $expenseNote . ' ' . $stamp
        );
        addResult(
            'Kịch bản 2 - createExpenseTransaction() ghi chú "An trua bun bo test"',
            $expenseOk,
            $expenseOk
                ? 'Đã INSERT expense ngày ' . $expenseDate . ' (khác ngày income)'
                : 'createExpenseTransaction() trả về false (category_id=' . $expenseCatId . ')'
        );
    } else {
        addResult('Kịch bản 2 - createIncomeTransaction() ghi chú "Luong du an alpha test"', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 2 - createExpenseTransaction() ghi chú "An trua bun bo test"', false, 'Bỏ qua vì không tạo được tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: searchTransactionsByUser() 3 trường hợp
    // -------------------------------------------------------------------------
    if ($testUserId !== null && $incomeOk && $expenseOk) {
        // 3a. Tìm theo từ khóa "bun bo" -> đúng 1 giao dịch chi.
        $byKeyword = searchTransactionsByUser($pdo, $testUserId, ['keyword' => 'bun bo']);
        $keywordOk = count($byKeyword) === 1
            && $byKeyword[0]['type'] === 'expense'
            && strpos($byKeyword[0]['note'], $expenseNote) !== false;
        addResult(
            'Kịch bản 3 - keyword "bun bo" -> đúng 1 giao dịch chi',
            $keywordOk,
            count($byKeyword) === 1
                ? 'Tìm thấy: ' . $byKeyword[0]['type'] . ' / ' . $byKeyword[0]['note']
                    . ' / ' . $byKeyword[0]['category_name']
                : 'Số kết quả: ' . count($byKeyword) . ' (kỳ vọng 1)'
        );


        // 3b. type='income' + khoảng ngày -> đúng 1 giao dịch thu.
        $byTypeDate = searchTransactionsByUser($pdo, $testUserId, [
            'type' => 'income',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-05',
        ]);
        $typeDateOk = count($byTypeDate) === 1
            && $byTypeDate[0]['type'] === 'income'
            && $byTypeDate[0]['transaction_date'] === $incomeDate
            && strpos($byTypeDate[0]['note'], $incomeNote) !== false;
        addResult(
            'Kịch bản 3 - type=income + date_from/date_to -> đúng 1 giao dịch thu',
            $typeDateOk,
            count($byTypeDate) === 1
                ? 'Tìm thấy: ' . $byTypeDate[0]['type'] . ' ngày ' . $byTypeDate[0]['transaction_date']
                    . ' / ' . $byTypeDate[0]['note']
                : 'Số kết quả: ' . count($byTypeDate) . ' (kỳ vọng 1)'
        );


        // 3c. Từ khóa không tồn tại -> mảng rỗng [].
        $noResult = searchTransactionsByUser($pdo, $testUserId, ['keyword' => 'khong_co_du_lieu_999']);
        addResult(
            'Kịch bản 3 - keyword "khong_co_du_lieu_999" -> mảng rỗng []',
            is_array($noResult) && count($noResult) === 0,
            'Số kết quả: ' . count($noResult) . ' (kỳ vọng 0)'
        );
    } else {
        addResult('Kịch bản 3 - keyword "bun bo" -> đúng 1 giao dịch chi', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - type=income + date_from/date_to -> đúng 1 giao dịch thu', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - keyword "khong_co_du_lieu_999" -> mảng rỗng []', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: DELETE giao dịch test + DELETE tài khoản test (Prepared Statement)
    // -------------------------------------------------------------------------
    if ($testUserId !== null) {
        $delTx = $pdo->prepare('DELETE FROM transactions WHERE user_id = :user_id');
        $delTx->execute([':user_id' => $testUserId]);
        $txDeleted = $delTx->rowCount();
        addResult(
            'Kịch bản 4 - DELETE giao dịch test bằng Prepared Statement',
            $txDeleted >= 0,
            'Đã xóa ' . $txDeleted . ' giao dịch test khỏi bảng transactions'
        );


        $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delUser->execute([':id' => $testUserId]);
        $userDeleted = $delUser->rowCount() === 1;
        addResult(
            'Kịch bản 4 - DELETE tài khoản test bằng Prepared Statement',
            $userDeleted,
            $userDeleted ? 'Đã xóa tài khoản test' : 'Không xóa được tài khoản test'
        );


        $userLeft = isEmailExists($pdo, $testEmail) ? 1 : 0;
        $leftStmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = :user_id');
        $leftStmt->execute([':user_id' => $testUserId]);
        $txLeft = (int) $leftStmt->fetchColumn();
        addResult(
            'Kịch bản 4 - Kiểm tra sau khi xóa',
            $userLeft === 0 && $txLeft === 0,
            ($userLeft === 0 && $txLeft === 0)
                ? 'Tài khoản và giao dịch test đã bị xóa (đúng)'
                : 'Vẫn còn dữ liệu test: users=' . $userLeft . ', transactions=' . $txLeft
        );
    } else {
        addResult('Kịch bản 4 - DELETE giao dịch test bằng Prepared Statement', false, 'Không có tài khoản test để xóa giao dịch');
        addResult('Kịch bản 4 - DELETE tài khoản test bằng Prepared Statement', false, 'Không có tài khoản test để xóa');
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
    <title>US10-04 - Kiểm thử tìm kiếm, lọc giao dịch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US10-04 - Kiểm thử tự động chức năng tìm kiếm và lọc giao dịch</h1>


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
