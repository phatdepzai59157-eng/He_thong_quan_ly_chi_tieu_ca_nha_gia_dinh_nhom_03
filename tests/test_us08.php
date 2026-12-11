<?php


/**
 * US08-04 – Kiểm thử tự động chức năng sửa, xóa giao dịch.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us08.php
 *
 * Kịch bản:
 *  1. validateTransactionEdit() với dữ liệu sai (transaction_id = 0, amount <= 0,
 *     ngày tương lai, ghi chú > 500 ký tự) -> chuỗi lỗi khác rỗng;
 *     dữ liệu chuẩn -> chuỗi rỗng "".
 *  2. createUser() 2 tài khoản test (User A, User B) -> createIncomeTransaction()
 *     cho User A -> getTransactionByIdAndUser() khớp với User A, false với User B
 *     -> validateTransactionOwnership() chặn User B.
 *  3. updateTransactionByUser() với User A -> getTransactionByIdAndUser() xác nhận
 *     dữ liệu đã đổi -> deleteTransactionByUser() User B = false, User A = true
 *     -> giao dịch biến mất khỏi bảng transactions.
 *  4. DELETE cả 2 tài khoản test khỏi bảng users bằng Prepared Statement.
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_transaction_edit.php';
require_once __DIR__ . '/../models/transaction_update_delete_model.php';
require_once __DIR__ . '/../models/income_model.php';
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
$emailA = 'test_us08_a_' . $stamp . '@example.com';
$emailB = 'test_us08_b_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);
$userAId = null;
$userBId = null;
$transactionId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: validateTransactionEdit() dữ liệu sai -> lỗi; chuẩn -> ""
    // -------------------------------------------------------------------------
    $invalidCases = [
        'transaction_id = 0' => validateTransactionEdit(0, '1500000', 3, '2026-12-10', 'Ghi chu'),
        'amount <= 0' => validateTransactionEdit(5, '0', 3, '2026-12-10', 'Ghi chu'),
        'ngày tương lai' => validateTransactionEdit(5, '1500000', 3, date('Y-m-d', strtotime('+1 day')), 'Ghi chu'),
        'ghi chú > 500 ký tự' => validateTransactionEdit(5, '1500000', 3, '2026-12-10', str_repeat('a', 501)),
    ];
    foreach ($invalidCases as $label => $error) {
        addResult(
            'Kịch bản 1 - Sai: ' . $label,
            $error !== '',
            $error === '' ? 'Không phát hiện lỗi (kỳ vọng có lỗi)' : 'Lỗi trả về: ' . $error
        );
    }


    $validError = validateTransactionEdit(5, '1500000', 3, '2026-12-10', 'Ghi chu hop le');
    addResult(
        'Kịch bản 1 - Dữ liệu chuẩn hợp lệ',
        $validError === '',
        $validError === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $validError
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: tạo User A + User B, giao dịch thu cho A,
    //             getTransactionByIdAndUser khớp A / false B, ownership chặn B
    // -------------------------------------------------------------------------
    $createdA = createUser($pdo, 'Test US08 User A', $emailA, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản User A',
        $createdA,
        $createdA ? 'Đã INSERT: ' . $emailA : 'createUser() trả về false'
    );


    $createdB = createUser($pdo, 'Test US08 User B', $emailB, $hashed);
    addResult(
        'Kịch bản 2 - createUser() tài khoản User B',
        $createdB,
        $createdB ? 'Đã INSERT: ' . $emailB : 'createUser() trả về false'
    );


    if ($createdA) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $emailA]);
        $userAId = (int) $stmt->fetchColumn();
    }
    if ($createdB) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $emailB]);
        $userBId = (int) $stmt->fetchColumn();
    }


    $incomeCatId = null;
    if ($userAId !== null) {
        $catStmt = $pdo->prepare(
            'SELECT id FROM categories WHERE user_id IS NULL AND type = \'income\' ORDER BY id ASC LIMIT 1'
        );
        $catStmt->execute();
        $incomeCatId = (int) $catStmt->fetchColumn();
    }


    $incomeCreated = ($userAId !== null && $incomeCatId > 0) && createIncomeTransaction(
        $pdo,
        $userAId,
        $incomeCatId,
        '15000000',
        '2026-12-05',
        'Luong test US08 ' . $stamp
    );
    addResult(
        'Kịch bản 2 - createIncomeTransaction() cho User A',
        $incomeCreated,
        $incomeCreated
            ? 'Đã INSERT income, amount=15000000, category_id=' . $incomeCatId
            : 'createIncomeTransaction() trả về false'
    );


    if ($incomeCreated && $userAId !== null && $userBId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM transactions WHERE user_id = :user_id ORDER BY id DESC LIMIT 1');
        $stmt->execute([':user_id' => $userAId]);
        $transactionId = (int) $stmt->fetchColumn();


        $rowA = getTransactionByIdAndUser($pdo, $transactionId, $userAId);
        $rowAOk = is_array($rowA)
            && (int) $rowA['user_id'] === $userAId
            && $rowA['type'] === 'income'
            && (string) $rowA['amount'] === '15000000.00'
            && $rowA['transaction_date'] === '2026-12-05'
            && ($rowA['category_name'] ?? '') !== '';
        addResult(
            'Kịch bản 2 - getTransactionByIdAndUser() với User A trả về khớp',
            $rowAOk,
            $rowAOk
                ? 'Đúng giao dịch: amount=' . $rowA['amount'] . ', date=' . $rowA['transaction_date']
                    . ', category=' . $rowA['category_name']
                : 'Dữ liệu trả về không khớp (transaction_id=' . $transactionId . ')'
        );


        $rowB = getTransactionByIdAndUser($pdo, $transactionId, $userBId);
        addResult(
            'Kịch bản 2 - getTransactionByIdAndUser() với User B trả về false',
            $rowB === false,
            $rowB === false ? 'Trả về false (đúng)' : 'Trả về: ' . json_encode($rowB, JSON_UNESCAPED_UNICODE)
        );


        $ownerB = validateTransactionOwnership($rowB, $userBId);
        addResult(
            'Kịch bản 2 - validateTransactionOwnership() chặn User B',
            $ownerB !== '',
            $ownerB === ''
                ? 'Không phát hiện lỗi (kỳ vọng bị chặn)'
                : 'Lỗi trả về: ' . $ownerB
        );


        $ownerA = validateTransactionOwnership($rowA, $userAId);
        addResult(
            'Kịch bản 2 - validateTransactionOwnership() cho User A hợp lệ',
            $ownerA === '',
            $ownerA === '' ? 'Trả về chuỗi rỗng "" (đúng)' : 'Trả về: ' . $ownerA
        );
    } else {
        addResult('Kịch bản 2 - getTransactionByIdAndUser() với User A trả về khớp', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 2 - getTransactionByIdAndUser() với User B trả về false', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 2 - validateTransactionOwnership() chặn User B', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 2 - validateTransactionOwnership() cho User A hợp lệ', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 3: update bằng A -> dữ liệu đổi; delete bằng B = false;
    //             delete bằng A = true -> giao dịch biến mất
    // -------------------------------------------------------------------------
    if ($transactionId !== null && $userAId !== null && $userBId !== null) {
        $updated = updateTransactionByUser(
            $pdo,
            $transactionId,
            $userAId,
            $incomeCatId,
            '25000000.50',
            '2026-12-09',
            'Da cap nhat ' . $stamp
        );
        addResult(
            'Kịch bản 3 - updateTransactionByUser() với User A',
            $updated === true,
            $updated ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );


        $after = getTransactionByIdAndUser($pdo, $transactionId, $userAId);
        $afterOk = is_array($after)
            && (string) $after['amount'] === '25000000.50'
            && $after['transaction_date'] === '2026-12-09'
            && $after['note'] === 'Da cap nhat ' . $stamp
            && (int) $after['category_id'] === $incomeCatId;
        addResult(
            'Kịch bản 3 - getTransactionByIdAndUser() xác nhận dữ liệu đã đổi',
            $afterOk,
            $afterOk
                ? 'amount=' . $after['amount'] . ', date=' . $after['transaction_date'] . ', note=' . $after['note']
                : 'Dữ liệu chưa đổi: ' . json_encode($after, JSON_UNESCAPED_UNICODE)
        );


        $delB = deleteTransactionByUser($pdo, $transactionId, $userBId);
        addResult(
            'Kịch bản 3 - deleteTransactionByUser() với User B trả về false',
            $delB === false,
            $delB ? 'Trả về true (kỳ vọng false - không được xóa của người khác)' : 'Trả về false (đúng)'
        );


        $stillThere = getTransactionByIdAndUser($pdo, $transactionId, $userAId);
        addResult(
            'Kịch bản 3 - giao dịch vẫn còn sau khi User B thử xóa',
            $stillThere !== false,
            $stillThere !== false ? 'Giao dịch vẫn tồn tại (đúng)' : 'Giao dịch đã bị xóa sai'
        );


        $delA = deleteTransactionByUser($pdo, $transactionId, $userAId);
        addResult(
            'Kịch bản 3 - deleteTransactionByUser() với User A trả về true',
            $delA === true,
            $delA ? 'Trả về true (đúng)' : 'Trả về false (kỳ vọng true)'
        );


        $goneStmt = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE id = :id');
        $goneStmt->execute([':id' => $transactionId]);
        $goneCount = (int) $goneStmt->fetchColumn();
        addResult(
            'Kịch bản 3 - giao dịch đã biến mất khỏi bảng transactions',
            $goneCount === 0,
            'Số bản ghi còn lại: ' . $goneCount . ' (kỳ vọng 0)'
        );
    } else {
        addResult('Kịch bản 3 - updateTransactionByUser() với User A', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - getTransactionByIdAndUser() xác nhận dữ liệu đã đổi', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - deleteTransactionByUser() với User B trả về false', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - giao dịch vẫn còn sau khi User B thử xóa', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - deleteTransactionByUser() với User A trả về true', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
        addResult('Kịch bản 3 - giao dịch đã biến mất khỏi bảng transactions', false, 'Bỏ qua vì chưa tạo đủ dữ liệu test');
    }


    // -------------------------------------------------------------------------
    // Kịch bản 4: DELETE cả 2 tài khoản test bằng Prepared Statement
    // -------------------------------------------------------------------------
    $deletedCount = 0;
    if ($userAId !== null) {
        $delStmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delStmt->execute([':id' => $userAId]);
        $deletedCount += $delStmt->rowCount();
    } else {
        $delStmt = $pdo->prepare('DELETE FROM users WHERE email = :email');
        $delStmt->execute([':email' => $emailA]);
        $deletedCount += $delStmt->rowCount();
    }


    if ($userBId !== null) {
        $delStmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delStmt->execute([':id' => $userBId]);
        $deletedCount += $delStmt->rowCount();
    } else {
        $delStmt = $pdo->prepare('DELETE FROM users WHERE email = :email');
        $delStmt->execute([':email' => $emailB]);
        $deletedCount += $delStmt->rowCount();
    }


    addResult(
        'Kịch bản 4 - DELETE cả 2 tài khoản test bằng Prepared Statement',
        $deletedCount === 2,
        'Đã xóa ' . $deletedCount . ' bản ghi users (kỳ vọng 2)'
    );


    $leftStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email IN (:email_a, :email_b)');
    $leftStmt->execute([':email_a' => $emailA, ':email_b' => $emailB]);
    $usersLeft = (int) $leftStmt->fetchColumn();
    addResult(
        'Kịch bản 4 - Kiểm tra sau khi xóa',
        $usersLeft === 0,
        $usersLeft === 0
            ? 'Không còn tài khoản test trong database'
            : 'Vẫn còn ' . $usersLeft . ' tài khoản test'
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-4 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // Dọn toàn bộ dữ liệu test nếu còn sót (kể cả khi lỗi giữa chừng).
    try {
        if ($transactionId !== null) {
            $cleanupTx = $pdo->prepare('DELETE FROM transactions WHERE id = :id');
            $cleanupTx->execute([':id' => $transactionId]);
        }
        if ($userAId !== null) {
            $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $cleanupUser->execute([':id' => $userAId]);
        }
        if ($userBId !== null) {
            $cleanupUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $cleanupUser->execute([':id' => $userBId]);
        }
        $cleanupByEmail = $pdo->prepare('DELETE FROM users WHERE email IN (:email_a, :email_b)');
        $cleanupByEmail->execute([':email_a' => $emailA, ':email_b' => $emailB]);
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
    <title>US08-04 - Kiểm thử sửa, xóa giao dịch</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US08-04 - Kiểm thử tự động chức năng sửa, xóa giao dịch</h1>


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


