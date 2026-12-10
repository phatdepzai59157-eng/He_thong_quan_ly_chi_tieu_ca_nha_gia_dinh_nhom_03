<?php


/**
 * US07-04 – Kiểm thử tự động chức năng hiển thị danh sách giao dịch.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us07.php
 *
 * Kịch bản:
 *  1. validateTransactionListAccess(0), validateTransactionListParams(0, 500)
 *     -> chuỗi lỗi; normalizeListPagination(0, 500) -> page = 1, limit = 100, offset = 0.
 *  2. createUser() tài khoản test ngẫu nhiên -> createIncomeTransaction() 1 giao
 *     dịch thu + createExpenseTransaction() 1 giao dịch chi (danh mục mặc định hệ thống).
 *  3. countTransactionsByUser() = 2; getTransactionsByUser() đủ 2 giao dịch kèm
 *     cột category_name; phân trang limit = 1, offset = 1 -> đúng 1 bản ghi.
 *  4. DELETE giao dịch test trong transactions + DELETE tài khoản test trong users
 *     bằng Prepared Statement -> giữ sạch cơ sở dữ liệu.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_list.php';
require_once __DIR__ . '/../models/transaction_list_model.php';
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
$testEmail = 'test_us07_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$testUserId = null;
$incomeCatId = null;
$expenseCatId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validator tham số sai -> lỗi; normalize -> page 1 / limit 100
    // -------------------------------------------------------------------------
    $accessError = validateTransactionListAccess(0);
    addResult(
        'Kịch bản 1 - validateTransactionListAccess(0) trả về lỗi',
        $accessError !== '',
        $accessError === ''
            ? 'Không phát hiện lỗi (kỳ vọng có lỗi)'
            : 'Lỗi trả về: ' . $accessError
    );


    $accessValid = validateTransactionListAccess(1);
    addResult(
        'Kịch bản 1 - validateTransactionListAccess(1) hợp lệ',
        $accessValid === '',
        $accessValid === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $accessValid
    );


    $paramsError = validateTransactionListParams(0, 500);
    addResult(
        'Kịch bản 1 - validateTransactionListParams(0, 500) trả về lỗi',
        $paramsError !== '',
        $paramsError === ''
            ? 'Không phát hiện lỗi (kỳ vọng có lỗi)'
            : 'Lỗi trả về: ' . $paramsError
    );


    $pagination = normalizeListPagination(0, 500);
    $normalizeOk = $pagination === ['page' => 1, 'limit' => 100, 'offset' => 0];
    addResult(
        'Kịch bản 1 - normalizeListPagination(0, 500) = page 1, limit 100, offset 0',
        $normalizeOk,
        $normalizeOk
            ? 'page=' . $pagination['page'] . ', limit=' . $pagination['limit'] . ', offset=' . $pagination['offset']
            : 'Kết quả thực tế: ' . json_encode($pagination, JSON_UNESCAPED_UNICODE)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: createUser() -> createIncomeTransaction() + createExpenseTransaction()
    // -------------------------------------------------------------------------
    $created = createUser($pdo, 'Test US07 Automated', $testEmail, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản test ngẫu nhiên',
        $created,
        $created ? 'Đã INSERT: ' . $testEmail : 'createUser() trả về false'
    );


    if ($created) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $testEmail]);
        $testUserId = (int) $stmt->fetchColumn();


        // Danh mục mặc định hệ thống (user_id IS NULL) theo database.sql.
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
            '15000000',
            '2026-12-05',
            'Luong test US07 ' . $stamp
        );
        addResult(
            'Kịch bản 2 - createIncomeTransaction() 1 giao dịch thu nhập',
            $incomeOk,
            $incomeOk
                ? 'Đã INSERT income, amount=15000000, category_id=' . $incomeCatId
                : 'createIncomeTransaction() trả về false (category_id=' . $incomeCatId . ')'
        );


        $expenseOk = $expenseCatId > 0 && createExpenseTransaction(
            $pdo,
            $testUserId,
            $expenseCatId,
            '350000',
            '2026-12-08',
            'An uong test US07 ' . $stamp
        );
        addResult(
            'Kịch bản 2 - createExpenseTransaction() 1 giao dịch chi tiêu',
            $expenseOk,
            $expenseOk
                ? 'Đã INSERT expense, amount=350000, category_id=' . $expenseCatId
                : 'createExpenseTransaction() trả về false (category_id=' . $expenseCatId . ')'
        );
    } else {
        addResult('Kịch bản 2 - createIncomeTransaction() 1 giao dịch thu nhập', false, 'Bỏ qua vì không tạo được tài khoản');
        addResult('Kịch bản 2 - createExpenseTransaction() 1 giao dịch chi tiêu', false, 'Bỏ qua vì không tạo được tài khoản');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: countTransactionsByUser() = 2; getTransactionsByUser() đủ 2
    //             dòng + category_name; phân trang limit=1, offset=1 -> 1 bản ghi
    // -------------------------------------------------------------------------
    if ($testUserId !== null && $incomeOk && $expenseOk) {
        $total = countTransactionsByUser($pdo, $testUserId);
        addResult(
            'Kịch bản 3 - countTransactionsByUser() = 2',
            $total === 2,
            'Số giao dịch đếm được: ' . $total . ' (kỳ vọng 2)'
        );


        $rows = getTransactionsByUser($pdo, $testUserId);
        $rowsOk = count($rows) === 2;
        $hasCategoryName = $rowsOk;
        $hasBothTypes = $rowsOk;
        foreach ($rows as $row) {
            if (!array_key_exists('category_name', $row) || $row['category_name'] === null || $row['category_name'] === '') {
                $hasCategoryName = false;
            }
        }
        $types = $rowsOk ? array_column($rows, 'type') : [];
        if (count($types) === 2) {
            sort($types);
            $hasBothTypes = ($types === ['expense', 'income']);
        } else {
            $hasBothTypes = false;
        }


        addResult(
            'Kịch bản 3 - getTransactionsByUser() đủ 2 giao dịch',
            $rowsOk,
            'Số dòng trả về: ' . count($rows) . ' (kỳ vọng 2)'
        );


        addResult(
            'Kịch bản 3 - danh sách có cột category_name (JOIN danh mục)',
            $hasCategoryName,
            $hasCategoryName
                ? 'category_name: ' . implode(', ', array_column($rows, 'category_name'))
                : 'Thiếu hoặc rỗng cột category_name'
        );


        addResult(
            'Kịch bản 3 - danh sách gồm đủ 1 income + 1 expense',
            $hasBothTypes,
            $hasBothTypes ? 'Đúng 2 loại giao dịch' : 'Thiếu hoặc sai loại giao dịch'
        );


        $pageRows = getTransactionsByUser($pdo, $testUserId, 1, 1);
        addResult(
            'Kịch bản 3 - phân trang limit = 1, offset = 1 trả về 1 bản ghi',
            count($pageRows) === 1,
            'Số dòng trang 2: ' . count($pageRows) . ' (kỳ vọng 1)'
        );
    } else {
        addResult('Kịch bản 3 - countTransactionsByUser() = 2', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - getTransactionsByUser() đủ 2 giao dịch', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - danh sách có cột category_name (JOIN danh mục)', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - danh sách gồm đủ 1 income + 1 expense', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - phân trang limit = 1, offset = 1 trả về 1 bản ghi', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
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
    <title>US07-04 - Kiểm thử hiển thị danh sách giao dịch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US07-04 - Kiểm thử tự động chức năng hiển thị danh sách giao dịch</h1>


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
