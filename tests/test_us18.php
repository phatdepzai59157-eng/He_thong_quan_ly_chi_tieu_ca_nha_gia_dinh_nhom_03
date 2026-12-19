<?php


/**
 * US18-04 – Kiểm thử tự động kết quả tính toán và theo dõi ngân sách.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/tests/test_us18.php
 *
 * Kịch bản:
 *  1. Logic tính toán + validator: validateBudgetTrackingParams() với tham số
 *     sai (scope='invalid', month=13, year=1999 -> lỗi khác rỗng) và hợp lệ
 *     ('all', 12, 2026 -> ""); calculateBudgetUsage(10000000, 6000000)
 *     -> remaining 4000000.0, usage 60.0, progress 60.0;
 *     calculateBudgetUsage(10000000, 12000000) -> remaining -2000000.0,
 *     usage 120.0, progress 100.0; calculateBudgetUsage(0, 500000) -> usage 0.0.
 *  2. Tạo 3 tài khoản (Owner, Member, Outsider) bằng createUser() -> lấy id qua
 *     findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin() ->
 *     thêm Member vào family_members role='member' bằng Prepared Statement ->
 *     lấy danh mục chi tiêu đầu qua getPersonalBudgetExpenseCategories().
 *  3. Theo dõi ngân sách (kỳ 12/2026, giao dịch '2026-12-10'):
 *     - createPersonalBudget() 10.000.000 cho Owner + createFamilyBudget()
 *       10.000.000 cho nhóm.
 *     - createExpenseTransaction(): Owner 4.000.000, Member 2.000.000,
 *       Outsider 5.000.000 (cùng danh mục).
 *     - getPersonalExpenseTotalByCategoryPeriod(Owner) = 4.000.000.0 ->
 *       calculateBudgetUsage() còn 6.000.000.0.
 *     - getFamilyExpenseTotalByCategoryPeriod(nhóm) = 6.000.000.0
 *       (4.000.000 + 2.000.000, KHÔNG cộng 5.000.000 của Outsider) ->
 *       calculateBudgetUsage() còn 4.000.000.0, đạt 60.0%.
 *     - calculateBudgetTrackingSummary() với 2 mục -> tổng chính xác.
 *  4. finally: DELETE transactions (user_id IN) -> DELETE budgets
 *     (family_id = ? OR user_id IN) -> DELETE families -> DELETE users
 *     bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_budget_tracking.php (US18-03)
 * - models/budget_tracking_model.php (US18-06)
 * - models/personal_budget_model.php (US16-06)
 * - models/family_budget_model.php (US17-06)
 * - models/expense_model.php (US06-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_budget_tracking.php';
require_once __DIR__ . '/../models/budget_tracking_model.php';
require_once __DIR__ . '/../models/personal_budget_model.php';
require_once __DIR__ . '/../models/family_budget_model.php';
require_once __DIR__ . '/../models/expense_model.php';
require_once __DIR__ . '/../models/family_create_model.php';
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
$ownerEmail = 'test_us18_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us18_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us18_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US18 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Logic tính toán + validator
    // -------------------------------------------------------------------------
    $errScope = validateBudgetTrackingParams('invalid', 12, 2026);
    addResult(
        'Kịch bản 1 - Scope invalid -> lỗi khác rỗng',
        $errScope !== '' && $errScope === 'Phạm vi theo dõi ngân sách không hợp lệ',
        'Lỗi trả về: ' . $errScope
    );


    $errMonth = validateBudgetTrackingParams('all', 13, 2026);
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth !== '' && $errMonth === 'Tháng theo dõi phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth
    );


    $errYear = validateBudgetTrackingParams('all', 12, 1999);
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '' && $errYear === 'Năm theo dõi phải từ 2000 đến 2100',
        'Lỗi trả về: ' . $errYear
    );


    $errOk = validateBudgetTrackingParams('all', 12, 2026);
    addResult(
        'Kịch bản 1 - Tham số hợp lệ -> chuỗi rỗng ""',
        $errOk === '',
        $errOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOk
    );


    $usage1 = calculateBudgetUsage(10000000, 6000000);
    addResult(
        'Kịch bản 1 - Usage(10tr, 6tr): còn 4.000.000, 60%, progress 60%',
        $usage1['remaining_amount'] === 4000000.0
        && $usage1['usage_percent'] === 60.0
        && $usage1['progress_percent'] === 60.0,
        'remaining=' . var_export($usage1['remaining_amount'], true)
            . ', usage=' . var_export($usage1['usage_percent'], true)
            . ', progress=' . var_export($usage1['progress_percent'], true)
    );


    $usage2 = calculateBudgetUsage(10000000, 12000000);
    addResult(
        'Kịch bản 1 - Usage(10tr, 12tr): còn -2.000.000, 120%, progress 100%',
        $usage2['remaining_amount'] === -2000000.0
        && $usage2['usage_percent'] === 120.0
        && $usage2['progress_percent'] === 100.0,
        'remaining=' . var_export($usage2['remaining_amount'], true)
            . ', usage=' . var_export($usage2['usage_percent'], true)
            . ', progress=' . var_export($usage2['progress_percent'], true)
    );


    $usage3 = calculateBudgetUsage(0, 500000);
    addResult(
        'Kịch bản 1 - Usage(0, 500k): usage_percent = 0.0',
        $usage3['usage_percent'] === 0.0,
        'usage=' . var_export($usage3['usage_percent'], true)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US18 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US18 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US18 ' . $stamp, $outsiderEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Outsider',
        $createdOutsider === true,
        $createdOutsider ? 'Đã tạo tài khoản Outsider' : 'Không tạo được tài khoản Outsider'
    );


    $idsStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $idsStmt->execute([':email' => $ownerEmail]);
    $ownerIdRaw = $idsStmt->fetchColumn();
    $idsStmt->execute([':email' => $memberEmail]);
    $memberIdRaw = $idsStmt->fetchColumn();
    $idsStmt->execute([':email' => $outsiderEmail]);
    $outsiderIdRaw = $idsStmt->fetchColumn();


    $idsFound = ($ownerIdRaw !== false && $memberIdRaw !== false && $outsiderIdRaw !== false);
    $ownerId = $idsFound ? (int) $ownerIdRaw : null;
    $memberId = $idsFound ? (int) $memberIdRaw : null;
    $outsiderId = $idsFound ? (int) $outsiderIdRaw : null;


    addResult(
        'Kịch bản 2 - Lấy id 3 tài khoản qua findUserByEmail()',
        $idsFound,
        $idsFound
            ? 'Owner=' . $ownerId . ', Member=' . $memberId . ', Outsider=' . $outsiderId
            : 'Không lấy được id từ users'
    );


    $family = ($ownerId !== null) ? createFamilyWithAdmin($pdo, $ownerId, $familyName) : false;
    addResult(
        'Kịch bản 2 - Owner tạo nhóm bằng createFamilyWithAdmin()',
        is_array($family) && (int) ($family['family_id'] ?? 0) > 0,
        is_array($family)
            ? 'family_id=' . $family['family_id']
            : 'Không tạo được nhóm test'
    );


    if (is_array($family)) {
        $familyId = (int) $family['family_id'];
    }


    // Thêm Member vào nhóm role='member' bằng Prepared Statement.
    $memberAdded = false;
    if ($familyId !== null && $memberId !== null) {
        $insStmt = $pdo->prepare(
            'INSERT INTO family_members (family_id, user_id, role)
             VALUES (:family_id, :user_id, \'member\')'
        );
        $insStmt->execute([':family_id' => $familyId, ':user_id' => $memberId]);
        $memberAdded = ($insStmt->rowCount() === 1);
    }
    addResult(
        'Kịch bản 2 - Thêm Member vào family_members bằng Prepared Statement',
        $memberAdded,
        $memberAdded ? 'Đã thêm thành viên role=member' : 'Không thêm được thành viên'
    );


    $expenseCategories = ($ownerId !== null)
        ? getPersonalBudgetExpenseCategories($pdo, $ownerId)
        : [];
    addResult(
        'Kịch bản 2 - Lấy danh mục chi tiêu đầu qua getPersonalBudgetExpenseCategories()',
        count($expenseCategories) > 0,
        'Trả về ' . count($expenseCategories) . ' danh mục chi tiêu'
    );


    $categoryId = (count($expenseCategories) > 0) ? (int) $expenseCategories[0]['id'] : 0;


    // -------------------------------------------------------------------------
    // Kịch bản 3: Theo dõi ngân sách cá nhân + gia đình (kỳ 12/2026)
    // -------------------------------------------------------------------------
    // Tạo 2 ngân sách 10.000.000.
    $personalBudgetCreated = ($ownerId !== null && $categoryId > 0)
        ? createPersonalBudget($pdo, $ownerId, $categoryId, 10000000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - createPersonalBudget() 10.000.000 cho Owner = true',
        $personalBudgetCreated === true,
        $personalBudgetCreated ? 'Đã tạo ngân sách cá nhân' : 'Không tạo được ngân sách cá nhân'
    );


    $familyBudgetCreated = ($ownerId !== null && $familyId !== null && $categoryId > 0)
        ? createFamilyBudget($pdo, $ownerId, $familyId, $categoryId, 10000000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - createFamilyBudget() 10.000.000 cho nhóm = true',
        $familyBudgetCreated === true,
        $familyBudgetCreated ? 'Đã tạo ngân sách gia đình' : 'Không tạo được ngân sách gia đình'
    );


    // Thêm 3 khoản chi cùng danh mục, ngày 2026-12-10.
    $txnDate = '2026-12-10';
    $txnOwner = ($ownerId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $categoryId, '4000000', $txnDate, 'Test US18 owner')
        : false;
    $txnMember = ($memberId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $memberId, $categoryId, '2000000', $txnDate, 'Test US18 member')
        : false;
    $txnOutsider = ($outsiderId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $outsiderId, $categoryId, '5000000', $txnDate, 'Test US18 outsider')
        : false;
    addResult(
        'Kịch bản 3 - Tạo 3 khoản chi: Owner 4tr, Member 2tr, Outsider 5tr',
        $txnOwner === true && $txnMember === true && $txnOutsider === true,
        'owner=' . var_export($txnOwner, true)
            . ', member=' . var_export($txnMember, true)
            . ', outsider=' . var_export($txnOutsider, true)
    );


    // Tổng chi cá nhân của Owner.
    $personalSpent = ($ownerId !== null && $categoryId > 0)
        ? getPersonalExpenseTotalByCategoryPeriod($pdo, $ownerId, $categoryId, 12, 2026)
        : -1;
    addResult(
        'Kịch bản 3 - getPersonalExpenseTotalByCategoryPeriod(Owner) = 4.000.000.0',
        abs($personalSpent - 4000000.0) < 0.005,
        'total_spent = ' . var_export($personalSpent, true)
    );


    $personalUsage = calculateBudgetUsage(10000000, $personalSpent);
    addResult(
        'Kịch bản 3 - calculateBudgetUsage() cá nhân còn 6.000.000.0',
        $personalUsage['remaining_amount'] === 6000000.0,
        'remaining = ' . var_export($personalUsage['remaining_amount'], true)
    );


    // Tổng chi của nhóm (chỉ thành viên trong nhóm, KHÔNG cộng Outsider).
    $familySpent = ($familyId !== null && $categoryId > 0)
        ? getFamilyExpenseTotalByCategoryPeriod($pdo, $familyId, $categoryId, 12, 2026)
        : -1;
    addResult(
        'Kịch bản 3 - getFamilyExpenseTotalByCategoryPeriod(nhóm) = 6.000.000.0',
        abs($familySpent - 6000000.0) < 0.005,
        'total_spent = ' . var_export($familySpent, true)
            . ' (không cộng 5.000.000 của Outsider)'
    );


    $familyUsage = calculateBudgetUsage(10000000, $familySpent);
    addResult(
        'Kịch bản 3 - calculateBudgetUsage() gia đình còn 4.000.000.0, đạt 60.0%',
        $familyUsage['remaining_amount'] === 4000000.0
        && $familyUsage['usage_percent'] === 60.0,
        'remaining = ' . var_export($familyUsage['remaining_amount'], true)
            . ', usage = ' . var_export($familyUsage['usage_percent'], true)
    );


    // Danh sách ngân sách theo kỳ (model get...ForTracking).
    $personalList = ($ownerId !== null)
        ? getPersonalBudgetsForTracking($pdo, $ownerId, 12, 2026)
        : [];
    $familyList = ($familyId !== null)
        ? getFamilyBudgetsForTracking($pdo, $familyId, 12, 2026)
        : [];
    addResult(
        'Kịch bản 3 - getPersonalBudgetsForTracking() + getFamilyBudgetsForTracking() có dữ liệu',
        count($personalList) >= 1 && count($familyList) >= 1,
        'personal=' . count($personalList) . ' bản ghi, family=' . count($familyList) . ' bản ghi'
    );


    // Membership cho theo dõi.
    $trackingMembership = ($ownerId !== null)
        ? getTrackingFamilyMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 3 - getTrackingFamilyMembershipByUser() của Owner đúng family_id',
        is_array($trackingMembership)
        && (int) ($trackingMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($trackingMembership)
            ? 'family_id=' . $trackingMembership['family_id']
            : 'Không lấy được membership'
    );


    // Tổng hợp 2 mục theo dõi.
    $trackingItems = [
        array_merge(['scope' => 'personal'], $personalUsage),
        array_merge(['scope' => 'family'], $familyUsage),
    ];
    $summary = calculateBudgetTrackingSummary($trackingItems);
    addResult(
        'Kịch bản 3 - calculateBudgetTrackingSummary() tổng chính xác',
        $summary['total_budget'] === 20000000.0
        && $summary['total_spent'] === 10000000.0
        && $summary['total_remaining'] === 10000000.0
        && $summary['overall_percent'] === 50.0,
        'budget=' . var_export($summary['total_budget'], true)
            . ', spent=' . var_export($summary['total_spent'], true)
            . ', remaining=' . var_export($summary['total_remaining'], true)
            . ', percent=' . var_export($summary['overall_percent'], true)
    );


    // Kiểm tra normalize + summary rỗng.
    $normalized = normalizeBudgetTrackingParams(['scope' => 'family', 'month' => '5', 'year' => '2026']);
    addResult(
        'Kịch bản 3 - normalizeBudgetTrackingParams() chuẩn hóa đúng',
        $normalized['scope'] === 'family'
        && $normalized['month'] === 5
        && $normalized['year'] === 2026,
        'scope=' . $normalized['scope'] . ', month=' . $normalized['month']
            . ', year=' . $normalized['year']
    );


    $emptySummary = calculateBudgetTrackingSummary([]);
    addResult(
        'Kịch bản 3 - Summary của mảng rỗng = 0',
        $emptySummary['total_budget'] === 0.0
        && $emptySummary['total_spent'] === 0.0
        && $emptySummary['overall_percent'] === 0.0,
        'budget=' . var_export($emptySummary['total_budget'], true)
            . ', percent=' . var_export($emptySummary['overall_percent'], true)
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-3 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // -------------------------------------------------------------------------
    // Kịch bản 4: Dọn toàn bộ dữ liệu test (kể cả khi lỗi giữa chừng).
    // -------------------------------------------------------------------------
    try {
        // 1) Xóa giao dịch test trước (theo user_id của 3 tài khoản test).
        $delTxns = $pdo->prepare('DELETE FROM transactions WHERE user_id IN (?, ?, ?)');
        $delTxns->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $txnsDeleted = $delTxns->rowCount();


        // 2) Xóa ngân sách test (nhóm test + 3 tài khoản test).
        $delBudgets = $pdo->prepare(
            'DELETE FROM budgets WHERE family_id = ? OR user_id IN (?, ?, ?)'
        );
        $delBudgets->execute([
            $familyId ?? 0,
            $ownerId ?? 0,
            $memberId ?? 0,
            $outsiderId ?? 0,
        ]);
        $budgetsDeleted = $delBudgets->rowCount();


        // 3) Xóa nhóm gia đình test (family_members tự xóa theo FK CASCADE).
        $familiesDeleted = 0;
        if ($familyId !== null) {
            $delFamily = $pdo->prepare('DELETE FROM families WHERE id = ?');
            $delFamily->execute([$familyId]);
            $familiesDeleted = $delFamily->rowCount();
        }


        // 4) Xóa 3 tài khoản test.
        $delUsers = $pdo->prepare('DELETE FROM users WHERE id IN (?, ?, ?)');
        $delUsers->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $usersDeleted = $delUsers->rowCount();


        // Xóa chắc chắn theo email phòng khi chưa lấy được id.
        $delByEmail = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?, ?)');
        $delByEmail->execute([$ownerEmail, $memberEmail, $outsiderEmail]);


        // 5) Kiểm tra sạch: không còn dữ liệu test nào trong DB.
        $checkUsers = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email LIKE :prefix');
        $checkUsers->execute([':prefix' => 'test_us18_%']);
        $leftoverUsers = (int) $checkUsers->fetchColumn();


        $checkFamily = $pdo->prepare('SELECT COUNT(*) FROM families WHERE name = :name');
        $checkFamily->execute([':name' => $familyName]);
        $leftoverFamilies = (int) $checkFamily->fetchColumn();


        $checkBudgets = $pdo->prepare(
            'SELECT COUNT(*) FROM budgets WHERE family_id = ? OR user_id IN (?, ?, ?)'
        );
        $checkBudgets->execute([
            $familyId ?? 0,
            $ownerId ?? 0,
            $memberId ?? 0,
            $outsiderId ?? 0,
        ]);
        $leftoverBudgets = (int) $checkBudgets->fetchColumn();


        $checkTxns = $pdo->prepare(
            'SELECT COUNT(*) FROM transactions WHERE user_id IN (?, ?, ?)'
        );
        $checkTxns->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $leftoverTxns = (int) $checkTxns->fetchColumn();


        $leftover = $leftoverUsers + $leftoverFamilies + $leftoverBudgets + $leftoverTxns;


        addResult(
            'Kịch bản 4 - Dữ liệu test đã được xóa sạch',
            $leftover === 0,
            $leftover === 0
                ? 'Đã xóa ' . $txnsDeleted . ' giao dịch, ' . $budgetsDeleted
                    . ' ngân sách, ' . $familiesDeleted . ' nhóm, ' . $usersDeleted
                    . ' tài khoản; không còn bản ghi test'
                : 'Còn ' . $leftoverUsers . ' users / ' . $leftoverFamilies
                    . ' families / ' . $leftoverBudgets . ' budgets / '
                    . $leftoverTxns . ' transactions test'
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
    <title>US18-04 - Kiểm thử theo dõi ngân sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US18-04 - Kiểm thử tự động kết quả tính toán và theo dõi ngân sách</h1>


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
