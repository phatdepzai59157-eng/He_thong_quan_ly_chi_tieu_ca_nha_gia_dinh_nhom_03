<?php

/**
 * US16-04 – Kiểm thử tự động chức năng tạo và cập nhật ngân sách cá nhân.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us16.php
 *
 * Kịch bản:
 *  1. Kiểm tra validator: validatePersonalBudgetInput() với danh mục = 0,
 *     số tiền <= 0, tháng = 13, năm = 1999 (kỳ vọng chuỗi lỗi khác rỗng),
 *     dữ liệu hợp lệ (kỳ vọng "") và validatePersonalBudgetId(0) (khác rỗng).
 *  2. Tạo 2 tài khoản test (User A, User B) bằng createUser() -> lấy id qua
 *     findUserByEmail() -> danh mục chi tiêu đầu tiên qua
 *     getPersonalBudgetExpenseCategories() -> isValidPersonalBudgetCategory()
 *     true với id hợp lệ, false với id không tồn tại -> createPersonalBudget()
 *     (tháng 12/2026, hạn mức 5.000.000 cho User A) ->
 *     findPersonalBudgetByUserCategoryPeriod() thấy (family_id === null) ->
 *     getPersonalBudgetsByUser() có bản ghi đó.
 *  3. validatePersonalBudgetRule() chặn tạo trùng cùng danh mục/tháng/năm;
 *     getPersonalBudgetByIdAndUser() với User B trả về false và
 *     validatePersonalBudgetOwnership() chặn User B;
 *     updatePersonalBudgetByUser() nâng hạn mức lên 6.500.000 ->
 *     getPersonalBudgetByIdAndUser() xác nhận amount_limit = 6500000.00.
 *  4. finally: DELETE FROM budgets WHERE user_id IN (?, ?) và
 *     DELETE FROM users WHERE id IN (?, ?) bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_personal_budget.php (US16-03)
 * - models/personal_budget_model.php (US16-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_personal_budget.php';
require_once __DIR__ . '/../models/personal_budget_model.php';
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

// Chuẩn bị dữ liệu test dùng chung.
$stamp = date('YmdHis') . '_' . random_int(10000, 99999);
$emailA = 'test_us16_usera_' . $stamp . '@example.com';
$emailB = 'test_us16_userb_' . $stamp . '@example.com';
$hashed = password_hash('secret123', PASSWORD_DEFAULT);

$userAId = null;
$userBId = null;

try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Kiểm tra validator
    // -------------------------------------------------------------------------
    $errCategory = validatePersonalBudgetInput(0, 5000000, 12, 2026);
    addResult(
        'Kịch bản 1 - Danh mục = 0 -> lỗi khác rỗng',
        $errCategory !== '',
        'Lỗi trả về: ' . $errCategory
    );

    $errAmount = validatePersonalBudgetInput(1, 0, 12, 2026);
    addResult(
        'Kịch bản 1 - Số tiền <= 0 -> lỗi khác rỗng',
        $errAmount !== '',
        'Lỗi trả về: ' . $errAmount
    );

    $errAmountNeg = validatePersonalBudgetInput(1, -1000, 12, 2026);
    addResult(
        'Kịch bản 1 - Số tiền âm -> lỗi khác rỗng',
        $errAmountNeg !== '',
        'Lỗi trả về: ' . $errAmountNeg
    );

    $errMonth = validatePersonalBudgetInput(1, 5000000, 13, 2026);
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth !== '',
        'Lỗi trả về: ' . $errMonth
    );

    $errYear = validatePersonalBudgetInput(1, 5000000, 12, 1999);
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '',
        'Lỗi trả về: ' . $errYear
    );

    $errValid = validatePersonalBudgetInput(1, 5000000, 12, 2026);
    addResult(
        'Kịch bản 1 - Dữ liệu hợp lệ -> chuỗi rỗng ""',
        $errValid === '',
        $errValid === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errValid
    );

    $errBudgetId = validatePersonalBudgetId(0);
    addResult(
        'Kịch bản 1 - validatePersonalBudgetId(0) -> lỗi khác rỗng',
        $errBudgetId !== '',
        'Lỗi trả về: ' . $errBudgetId
    );

    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 2 tài khoản, kiểm tra danh mục, tạo ngân sách
    // -------------------------------------------------------------------------
    $createdA = createUser($pdo, 'User A Test US16 ' . $stamp, $emailA, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User A bằng createUser()',
        $createdA === true,
        $createdA ? 'Đã tạo User A' : 'Không tạo được User A'
    );

    $createdB = createUser($pdo, 'User B Test US16 ' . $stamp, $emailB, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User B bằng createUser()',
        $createdB === true,
        $createdB ? 'Đã tạo User B' : 'Không tạo được User B'
    );

    $userARow = findUserByEmail($pdo, $emailA);
    $userBRow = findUserByEmail($pdo, $emailB);
    $idsFound = (is_array($userARow) && !empty($userARow['id'])
        && is_array($userBRow) && !empty($userBRow['id']));
    if ($idsFound) {
        $userAId = (int) $userARow['id'];
        $userBId = (int) $userBRow['id'];
    }
    addResult(
        'Kịch bản 2 - Lấy id 2 tài khoản qua findUserByEmail()',
        $idsFound,
        $idsFound ? 'UserA=' . $userAId . ', UserB=' . $userBId : 'Không lấy được id từ findUserByEmail()'
    );

    $expenseCategories = ($userAId !== null)
        ? getPersonalBudgetExpenseCategories($pdo, $userAId)
        : [];
    addResult(
        'Kịch bản 2 - getPersonalBudgetExpenseCategories() có danh mục chi tiêu',
        count($expenseCategories) > 0,
        'Trả về ' . count($expenseCategories) . ' danh mục chi tiêu'
    );

    $categoryId = (count($expenseCategories) > 0) ? (int) $expenseCategories[0]['id'] : 0;

    $isValidCategory = ($userAId !== null && $categoryId > 0)
        ? isValidPersonalBudgetCategory($pdo, $categoryId, $userAId)
        : false;
    addResult(
        'Kịch bản 2 - isValidPersonalBudgetCategory() với id hợp lệ = true',
        $isValidCategory === true,
        $isValidCategory ? 'true (đúng)' : 'false (sai)'
    );

    $notExistId = 99999999;
    $isInvalidCategory = ($userAId !== null)
        ? isValidPersonalBudgetCategory($pdo, $notExistId, $userAId)
        : true;
    addResult(
        'Kịch bản 2 - isValidPersonalBudgetCategory() với id không tồn tại = false',
        $isInvalidCategory === false,
        $isInvalidCategory ? 'true (sai)' : 'false (đúng)'
    );

    $createdBudget = ($userAId !== null && $categoryId > 0)
        ? createPersonalBudget($pdo, $userAId, $categoryId, 5000000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 2 - createPersonalBudget() tháng 12/2026 hạn mức 5.000.000 = true',
        $createdBudget === true,
        $createdBudget ? 'Đã tạo ngân sách cá nhân' : 'Không tạo được ngân sách'
    );

    $foundBudget = ($userAId !== null && $categoryId > 0)
        ? findPersonalBudgetByUserCategoryPeriod($pdo, $userAId, $categoryId, 12, 2026)
        : false;
    addResult(
        'Kịch bản 2 - findPersonalBudgetByUserCategoryPeriod() tìm thấy, family_id === null',
        is_array($foundBudget) && array_key_exists('family_id', $foundBudget)
        && $foundBudget['family_id'] === null,
        is_array($foundBudget)
            ? 'id=' . $foundBudget['id'] . ', family_id='
                . var_export($foundBudget['family_id'], true)
            : 'Không tìm thấy ngân sách vừa tạo'
    );

    $budgetId = (is_array($foundBudget)) ? (int) $foundBudget['id'] : 0;

    $budgetsList = ($userAId !== null)
        ? getPersonalBudgetsByUser($pdo, $userAId, 12, 2026)
        : [];
    $listContains = false;
    foreach ($budgetsList as $row) {
        if ((int) ($row['id'] ?? 0) === $budgetId) {
            $listContains = true;
            break;
        }
    }
    addResult(
        'Kịch bản 2 - getPersonalBudgetsByUser() có chứa bản ghi vừa tạo',
        $listContains,
        'Trả về ' . count($budgetsList) . ' bản ghi, chứa id=' . $budgetId . ': '
            . ($listContains ? 'có' : 'không')
    );

    // -------------------------------------------------------------------------
    // Kịch bản 3: Chống trùng, quyền sở hữu và cập nhật
    // -------------------------------------------------------------------------
    $errDuplicate = validatePersonalBudgetRule($foundBudget, false, 0);
    addResult(
        'Kịch bản 3 - validatePersonalBudgetRule() chặn tạo trùng cùng danh mục/tháng/năm',
        $errDuplicate !== ''
        && $errDuplicate === 'Ngân sách cá nhân cho danh mục và tháng này đã tồn tại, vui lòng chọn Sửa để cập nhật',
        'Lỗi trả về: ' . $errDuplicate
    );

    $budgetForB = ($userBId !== null && $budgetId > 0)
        ? getPersonalBudgetByIdAndUser($pdo, $budgetId, $userBId)
        : true;
    addResult(
        'Kịch bản 3 - getPersonalBudgetByIdAndUser() với User B trả về false',
        $budgetForB === false,
        $budgetForB === false ? 'false (đúng)' : 'Trả về dữ liệu (sai)'
    );

    $errOwnership = validatePersonalBudgetOwnership($budgetForB, $userBId ?? 0);
    addResult(
        'Kịch bản 3 - validatePersonalBudgetOwnership() chặn User B',
        $errOwnership !== ''
        && $errOwnership === 'Ngân sách cá nhân không tồn tại hoặc bạn không có quyền thao tác',
        'Lỗi trả về: ' . $errOwnership
    );

    $errOtherDuplicate = validatePersonalBudgetRule($foundBudget, true, 999999);
    addResult(
        'Kịch bản 3 - Rule chặn cập nhật sang ngân sách KHÁC cùng kỳ',
        $errOtherDuplicate !== ''
        && $errOtherDuplicate === 'Đã tồn tại một ngân sách cá nhân khác cho danh mục và tháng này',
        'Lỗi trả về: ' . $errOtherDuplicate
    );

    $errSameBudget = validatePersonalBudgetRule($foundBudget, true, $budgetId);
    addResult(
        'Kịch bản 3 - Rule cho phép cập nhật chính ngân sách đang sửa ("" )',
        $errSameBudget === '',
        $errSameBudget === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errSameBudget
    );

    $updated = ($userAId !== null && $budgetId > 0)
        ? updatePersonalBudgetByUser($pdo, $budgetId, $userAId, $categoryId, 6500000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - updatePersonalBudgetByUser() nâng hạn mức lên 6.500.000',
        $updated === true,
        $updated ? 'Đã cập nhật ngân sách' : 'Không cập nhật được'
    );

    $budgetAfterUpdate = ($userAId !== null && $budgetId > 0)
        ? getPersonalBudgetByIdAndUser($pdo, $budgetId, $userAId)
        : false;
    $newLimit = is_array($budgetAfterUpdate)
        ? (float) ($budgetAfterUpdate['amount_limit'] ?? 0)
        : -1;
    addResult(
        'Kịch bản 3 - getPersonalBudgetByIdAndUser() xác nhận amount_limit = 6500000.00',
        is_array($budgetAfterUpdate) && abs($newLimit - 6500000.00) < 0.005,
        is_array($budgetAfterUpdate)
            ? 'amount_limit = ' . var_export($budgetAfterUpdate['amount_limit'], true)
            : 'Không đọc lại được ngân sách'
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-3 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // -------------------------------------------------------------------------
    // Kịch bản 4: Dọn toàn bộ dữ liệu test (kể cả khi lỗi giữa chừng).
    // -------------------------------------------------------------------------
    try {
        // 1) Xóa toàn bộ bản ghi ngân sách test (Prepared Statement vị trí).
        $delBudgets = $pdo->prepare('DELETE FROM budgets WHERE user_id IN (?, ?)');
        $delBudgets->execute([$userAId ?? 0, $userBId ?? 0]);
        $budgetsDeleted = $delBudgets->rowCount();

        // 2) Xóa 2 tài khoản test (budgets đã xóa trước, FK CASCADE thêm chắc chắn).
        $delUsers = $pdo->prepare('DELETE FROM users WHERE id IN (?, ?)');
        $delUsers->execute([$userAId ?? 0, $userBId ?? 0]);
        $usersDeleted = $delUsers->rowCount();

        // 3) Xóa chắc chắn theo email phòng khi chưa lấy được id.
        $delByEmail = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?)');
        $delByEmail->execute([$emailA, $emailB]);

        // 4) Kiểm tra sạch: không còn dữ liệu test nào trong DB.
        $checkUsers = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email LIKE :prefix');
        $checkUsers->execute([':prefix' => 'test_us16_%']);
        $leftoverUsers = (int) $checkUsers->fetchColumn();

        $checkBudgets = $pdo->prepare(
            'SELECT COUNT(*) FROM budgets WHERE user_id IN (?, ?)'
        );
        $checkBudgets->execute([$userAId ?? 0, $userBId ?? 0]);
        $leftoverBudgets = (int) $checkBudgets->fetchColumn();

        $leftover = $leftoverUsers + $leftoverBudgets;

        addResult(
            'Kịch bản 4 - Dữ liệu test đã được xóa sạch',
            $leftover === 0,
            $leftover === 0
                ? 'Đã xóa ' . $budgetsDeleted . ' ngân sách, ' . $usersDeleted
                    . ' tài khoản; không còn bản ghi test'
                : 'Còn ' . $leftoverUsers . ' users / ' . $leftoverBudgets . ' budgets test'
        );
    } catch (Throwable $e) {
        addResult('Kịch bản 4 - Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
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
$allPassed = ($failCount === 0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>US16-04 - Kiểm thử ngân sách cá nhân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US16-04 - Kiểm thử tự động chức năng tạo và cập nhật ngân sách cá nhân</h1>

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
