<?php


/**
 * US22-04 – Kiểm thử tự động chức năng báo cáo thu chi hàng tháng.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/tests/test_us22.php
 *
 * Kịch bản:
 *  1. Validator + hàm tổng hợp:
 *     - validateMonthlyReportParams() với tham số sai (month=0, month=13,
 *       year=1999, scope='invalid' -> lỗi khác rỗng) và hợp lệ (12, 2026,
 *       'personal' -> "").
 *     - buildMonthlyReportSummary(12000000, 7000000, 2, 3): income 12000000.0,
 *       expense 7000000.0, balance 5000000.0, positive, transaction_count 5.
 *     - buildMonthlyReportSummary(0, 0, 0, 0): balance 0.0, neutral,
 *       saving_rate 0.0.
 *     - calculateMonthlyBalanceChange(): income_diff 2000000.0,
 *       expense_diff -1000000.0, balance_diff 3000000.0.
 *  2. Tạo 3 tài khoản (Owner, Member, Outsider) bằng createUser() -> id qua
 *     findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin() ->
 *     thêm Member role='member' bằng Prepared Statement ->
 *     lấy danh mục thu đầu qua getIncomeCategories() và danh mục chi đầu
 *     qua getExpenseCategories().
 *  3. Tích hợp PDO (11/2026, 12/2026 và kỳ trống 1/2026):
 *     - 11/2026 ('2026-11-15'): Owner thu 10tr, chi 8tr.
 *     - 12/2026 ('2026-12-10'): Owner thu 12tr + 3 chi 4tr/2tr/1tr;
 *       Member thu 5tr, chi 3tr; Outsider thu 20tr, chi 9tr.
 *     - Cá nhân 12/2026: 12000000.0 / 7000000.0 / 5000000.0; top 2 giảm dần
 *       4000000.0 và 2000000.0.
 *     - Gia đình 12/2026: 17000000.0 (loại 20tr Outsider) /
 *       10000000.0 (loại 9tr Outsider) / 7000000.0; top 2 giảm dần
 *       4000000.0 và 3000000.0 (có user_name).
 *     - So sánh 12/2026 với 11/2026: income_diff 2000000.0,
 *       expense_diff -1000000.0, balance_diff 3000000.0.
 *     - Kỳ trống 1/2026: transaction_count 0, top [].
 *  4. finally: DELETE transactions (user_id IN) -> DELETE families
 *     (family_members tự xóa theo FK CASCADE) -> DELETE users bằng Prepared
 *     Statement để giữ sạch cơ sở dữ liệu.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_monthly_report.php (US22-03)
 * - models/monthly_report_model.php (US22-06)
 * - models/income_model.php (US05-06)
 * - models/expense_model.php (US06-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_monthly_report.php';
require_once __DIR__ . '/../models/monthly_report_model.php';
require_once __DIR__ . '/../models/income_model.php';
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
$ownerEmail = 'test_us22_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us22_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us22_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US22 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Validator + hàm tổng hợp
    // -------------------------------------------------------------------------
    $errMonth0 = validateMonthlyReportParams(0, 2026, 'personal');
    addResult(
        'Kịch bản 1 - Tháng = 0 -> lỗi khác rỗng',
        $errMonth0 !== '' && $errMonth0 === 'Tháng báo cáo phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth0
    );


    $errMonth13 = validateMonthlyReportParams(13, 2026, 'personal');
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth13 !== '' && $errMonth13 === 'Tháng báo cáo phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth13
    );


    $errYear = validateMonthlyReportParams(12, 1999, 'personal');
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '' && $errYear === 'Năm báo cáo phải từ 2000 đến 2100',
        'Lỗi trả về: ' . $errYear
    );


    $errScope = validateMonthlyReportParams(12, 2026, 'invalid');
    addResult(
        'Kịch bản 1 - Scope invalid -> lỗi khác rỗng',
        $errScope !== '' && $errScope === 'Phạm vi báo cáo tháng không hợp lệ',
        'Lỗi trả về: ' . $errScope
    );


    $errOk = validateMonthlyReportParams(12, 2026, 'personal');
    addResult(
        'Kịch bản 1 - Tham số hợp lệ -> chuỗi rỗng ""',
        $errOk === '',
        $errOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOk
    );


    $sum1 = buildMonthlyReportSummary(12000000, 7000000, 2, 3);
    addResult(
        'Kịch bản 1 - buildMonthlyReportSummary(12tr, 7tr, 2, 3): 5tr positive, 5 GD',
        $sum1['total_income'] === 12000000.0
        && $sum1['total_expense'] === 7000000.0
        && $sum1['balance'] === 5000000.0
        && $sum1['balance_status'] === 'positive'
        && $sum1['transaction_count'] === 5,
        'income=' . var_export($sum1['total_income'], true)
            . ', expense=' . var_export($sum1['total_expense'], true)
            . ', balance=' . var_export($sum1['balance'], true)
            . ', status=' . $sum1['balance_status']
            . ', txn=' . $sum1['transaction_count']
    );


    $sum2 = buildMonthlyReportSummary(0, 0, 0, 0);
    addResult(
        'Kịch bản 1 - buildMonthlyReportSummary(0, 0, 0, 0): neutral, rate 0.0',
        $sum2['balance'] === 0.0
        && $sum2['balance_status'] === 'neutral'
        && $sum2['saving_rate'] === 0.0,
        'balance=' . var_export($sum2['balance'], true)
            . ', status=' . $sum2['balance_status']
            . ', rate=' . var_export($sum2['saving_rate'], true)
    );


    $change = calculateMonthlyBalanceChange(
        buildMonthlyReportSummary(12000000, 7000000, 2, 3),
        buildMonthlyReportSummary(10000000, 8000000, 2, 2)
    );
    addResult(
        'Kịch bản 1 - calculateMonthlyBalanceChange(): +2tr / -1tr / +3tr',
        $change['income_diff'] === 2000000.0
        && $change['expense_diff'] === -1000000.0
        && $change['balance_diff'] === 3000000.0,
        'income_diff=' . var_export($change['income_diff'], true)
            . ', expense_diff=' . var_export($change['expense_diff'], true)
            . ', balance_diff=' . var_export($change['balance_diff'], true)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member, lấy danh mục
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US22 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US22 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US22 ' . $stamp, $outsiderEmail, $hashed);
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


    $incomeCategories = ($ownerId !== null) ? getIncomeCategories($pdo, $ownerId) : [];
    $expenseCategories = ($ownerId !== null) ? getExpenseCategories($pdo, $ownerId) : [];
    addResult(
        'Kịch bản 2 - getIncomeCategories() + getExpenseCategories() có dữ liệu',
        count($incomeCategories) > 0 && count($expenseCategories) > 0,
        'income=' . count($incomeCategories) . ' danh mục, expense='
            . count($expenseCategories) . ' danh mục'
    );


    $incomeCategoryId = (count($incomeCategories) > 0) ? (int) $incomeCategories[0]['id'] : 0;
    $expenseCategoryId = (count($expenseCategories) > 0) ? (int) $expenseCategories[0]['id'] : 0;


    // -------------------------------------------------------------------------
    // Kịch bản 3: Tích hợp PDO (11/2026, 12/2026, kỳ trống 1/2026)
    // -------------------------------------------------------------------------
    // --- 11/2026: Owner thu 10tr, chi 8tr ---
    $novIncome = ($ownerId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $ownerId, $incomeCategoryId, '10000000', '2026-11-15', 'Test US22 nov income')
        : false;
    $novExpense = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '8000000', '2026-11-15', 'Test US22 nov expense')
        : false;
    addResult(
        'Kịch bản 3 - Tạo giao dịch 11/2026 (thu 10tr, chi 8tr)',
        $novIncome === true && $novExpense === true,
        'income=' . var_export($novIncome, true) . ', expense=' . var_export($novExpense, true)
    );


    // --- 12/2026: Owner thu 12tr + 3 chi 4/2/1tr; Member 5tr/3tr; Outsider 20tr/9tr ---
    $decOwnerIncome = ($ownerId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $ownerId, $incomeCategoryId, '12000000', '2026-12-10', 'Test US22 dec income')
        : false;
    $decOwnerE1 = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '4000000', '2026-12-10', 'Test US22 dec e1')
        : false;
    $decOwnerE2 = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '2000000', '2026-12-10', 'Test US22 dec e2')
        : false;
    $decOwnerE3 = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '1000000', '2026-12-10', 'Test US22 dec e3')
        : false;
    $decMemberIncome = ($memberId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $memberId, $incomeCategoryId, '5000000', '2026-12-10', 'Test US22 dec member income')
        : false;
    $decMemberExpense = ($memberId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $memberId, $expenseCategoryId, '3000000', '2026-12-10', 'Test US22 dec member expense')
        : false;
    $decOutsiderIncome = ($outsiderId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $outsiderId, $incomeCategoryId, '20000000', '2026-12-10', 'Test US22 dec outsider income')
        : false;
    $decOutsiderExpense = ($outsiderId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $outsiderId, $expenseCategoryId, '9000000', '2026-12-10', 'Test US22 dec outsider expense')
        : false;
    addResult(
        'Kịch bản 3 - Tạo 9 giao dịch 12/2026 (Owner 4, Member 2, Outsider 2)',
        $decOwnerIncome === true && $decOwnerE1 === true && $decOwnerE2 === true
        && $decOwnerE3 === true && $decMemberIncome === true && $decMemberExpense === true
        && $decOutsiderIncome === true && $decOutsiderExpense === true,
        'owner=' . var_export($decOwnerIncome, true)
            . '/' . var_export($decOwnerE1, true) . '/' . var_export($decOwnerE2, true)
            . '/' . var_export($decOwnerE3, true)
            . ', member=' . var_export($decMemberIncome, true) . '/' . var_export($decMemberExpense, true)
            . ', outsider=' . var_export($decOutsiderIncome, true) . '/' . var_export($decOutsiderExpense, true)
    );


    // --- Cá nhân 12/2026 của Owner ---
    $personalDecTotals = ($ownerId !== null)
        ? getPersonalMonthlyReportTotals($pdo, $ownerId, 12, 2026)
        : ['total_income' => -1, 'total_expense' => -1];
    $personalDecSummary = buildMonthlyReportSummary(
        $personalDecTotals['total_income'],
        $personalDecTotals['total_expense'],
        $personalDecTotals['income_count'],
        $personalDecTotals['expense_count'],
        $personalDecTotals['transaction_count']
    );
    addResult(
        'Kịch bản 3 - Cá nhân 12/2026: thu 12tr, chi 7tr, số dư 5tr',
        $personalDecSummary['total_income'] === 12000000.0
        && $personalDecSummary['total_expense'] === 7000000.0
        && $personalDecSummary['balance'] === 5000000.0,
        'income=' . var_export($personalDecSummary['total_income'], true)
            . ', expense=' . var_export($personalDecSummary['total_expense'], true)
            . ', balance=' . var_export($personalDecSummary['balance'], true)
    );


    $personalTop2 = ($ownerId !== null)
        ? getPersonalTopExpensesByMonth($pdo, $ownerId, 12, 2026, 2)
        : [];
    addResult(
        'Kịch bản 3 - Top 2 chi tiêu cá nhân 12/2026: 4tr rồi 2tr',
        count($personalTop2) === 2
        && (float) ($personalTop2[0]['amount'] ?? 0) === 4000000.0
        && (float) ($personalTop2[1]['amount'] ?? 0) === 2000000.0,
        'top=' . implode(', ', array_map(
            function ($r) {
                return (float) $r['amount'];
            },
            $personalTop2
        ))
    );


    // --- Gia đình 12/2026 của nhóm test ---
    $familyDecTotals = ($familyId !== null)
        ? getFamilyMonthlyReportTotals($pdo, $familyId, 12, 2026)
        : ['total_income' => -1, 'total_expense' => -1];
    $familyDecSummary = buildMonthlyReportSummary(
        $familyDecTotals['total_income'],
        $familyDecTotals['total_expense'],
        $familyDecTotals['income_count'],
        $familyDecTotals['expense_count'],
        $familyDecTotals['transaction_count']
    );
    addResult(
        'Kịch bản 3 - Gia đình 12/2026: thu 17tr, chi 10tr, số dư 7tr (loại Outsider)',
        $familyDecSummary['total_income'] === 17000000.0
        && $familyDecSummary['total_expense'] === 10000000.0
        && $familyDecSummary['balance'] === 7000000.0,
        'income=' . var_export($familyDecSummary['total_income'], true)
            . ', expense=' . var_export($familyDecSummary['total_expense'], true)
            . ', balance=' . var_export($familyDecSummary['balance'], true)
    );


    $familyTop2 = ($familyId !== null)
        ? getFamilyTopExpensesByMonth($pdo, $familyId, 12, 2026, 2)
        : [];
    $familyTopOk = count($familyTop2) === 2
        && (float) ($familyTop2[0]['amount'] ?? 0) === 4000000.0
        && (float) ($familyTop2[1]['amount'] ?? 0) === 3000000.0
        && trim((string) ($familyTop2[0]['user_name'] ?? '')) !== ''
        && trim((string) ($familyTop2[1]['user_name'] ?? '')) !== '';
    addResult(
        'Kịch bản 3 - Top 2 chi tiêu gia đình 12/2026: 4tr rồi 3tr (có user_name)',
        $familyTopOk,
        'top=' . implode(', ', array_map(
            function ($r) {
                return (float) $r['amount'] . ' (' . ($r['user_name'] ?? '') . ')';
            },
            $familyTop2
        ))
    );


    // --- So sánh 12/2026 với 11/2026 của Owner ---
    $novTotals = ($ownerId !== null)
        ? getPersonalMonthlyReportTotals($pdo, $ownerId, 11, 2026)
        : ['total_income' => -1, 'total_expense' => -1];
    $novSummary = buildMonthlyReportSummary(
        $novTotals['total_income'],
        $novTotals['total_expense'],
        $novTotals['income_count'],
        $novTotals['expense_count'],
        $novTotals['transaction_count']
    );
    $monthDiff = calculateMonthlyBalanceChange($personalDecSummary, $novSummary);
    addResult(
        'Kịch bản 3 - Chênh lệch 12/2026 vs 11/2026: +2tr / -1tr / +3tr',
        $monthDiff['income_diff'] === 2000000.0
        && $monthDiff['expense_diff'] === -1000000.0
        && $monthDiff['balance_diff'] === 3000000.0,
        'income_diff=' . var_export($monthDiff['income_diff'], true)
            . ', expense_diff=' . var_export($monthDiff['expense_diff'], true)
            . ', balance_diff=' . var_export($monthDiff['balance_diff'], true)
    );


    // --- Kỳ trống 1/2026 của Owner ---
    $janTotals = ($ownerId !== null)
        ? getPersonalMonthlyReportTotals($pdo, $ownerId, 1, 2026)
        : ['transaction_count' => -1];
    $janTop = ($ownerId !== null)
        ? getPersonalTopExpensesByMonth($pdo, $ownerId, 1, 2026, 5)
        : [['amount' => -1]];
    addResult(
        'Kịch bản 3 - Kỳ trống 1/2026: transaction_count 0, top []',
        (int) ($janTotals['transaction_count'] ?? -1) === 0 && $janTop === [],
        'txn=' . var_export($janTotals['transaction_count'] ?? null, true)
            . ', top=' . count($janTop)
    );


    // --- Membership cho báo cáo ---
    $reportMembership = ($ownerId !== null)
        ? getMonthlyReportFamilyMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 3 - getMonthlyReportFamilyMembershipByUser() đúng family_id',
        is_array($reportMembership)
        && (int) ($reportMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($reportMembership)
            ? 'family_id=' . $reportMembership['family_id']
            : 'Không lấy được membership'
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-3 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // -------------------------------------------------------------------------
    // Kịch bản 4: Dọn toàn bộ dữ liệu test (kể cả khi lỗi giữa chừng).
    // -------------------------------------------------------------------------
    try {
        // 1) Xóa giao dịch test (theo user_id của 3 tài khoản test).
        $delTxns = $pdo->prepare('DELETE FROM transactions WHERE user_id IN (?, ?, ?)');
        $delTxns->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $txnsDeleted = $delTxns->rowCount();


        // 2) Xóa nhóm gia đình test (family_members tự xóa theo FK CASCADE).
        $familiesDeleted = 0;
        if ($familyId !== null) {
            $delFamily = $pdo->prepare('DELETE FROM families WHERE id = ?');
            $delFamily->execute([$familyId]);
            $familiesDeleted = $delFamily->rowCount();
        }


        // 3) Xóa 3 tài khoản test.
        $delUsers = $pdo->prepare('DELETE FROM users WHERE id IN (?, ?, ?)');
        $delUsers->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $usersDeleted = $delUsers->rowCount();


        // Xóa chắc chắn theo email phòng khi chưa lấy được id.
        $delByEmail = $pdo->prepare('DELETE FROM users WHERE email IN (?, ?, ?)');
        $delByEmail->execute([$ownerEmail, $memberEmail, $outsiderEmail]);


        // 4) Kiểm tra sạch: không còn dữ liệu test nào trong DB.
        $checkUsers = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email LIKE :prefix');
        $checkUsers->execute([':prefix' => 'test_us22_%']);
        $leftoverUsers = (int) $checkUsers->fetchColumn();


        $checkFamily = $pdo->prepare('SELECT COUNT(*) FROM families WHERE name = :name');
        $checkFamily->execute([':name' => $familyName]);
        $leftoverFamilies = (int) $checkFamily->fetchColumn();


        $checkTxns = $pdo->prepare(
            'SELECT COUNT(*) FROM transactions WHERE user_id IN (?, ?, ?)'
        );
        $checkTxns->execute([$ownerId ?? 0, $memberId ?? 0, $outsiderId ?? 0]);
        $leftoverTxns = (int) $checkTxns->fetchColumn();


        $leftover = $leftoverUsers + $leftoverFamilies + $leftoverTxns;


        addResult(
            'Kịch bản 4 - Dữ liệu test đã được xóa sạch',
            $leftover === 0,
            $leftover === 0
                ? 'Đã xóa ' . $txnsDeleted . ' giao dịch, ' . $familiesDeleted
                    . ' nhóm, ' . $usersDeleted . ' tài khoản; không còn bản ghi test'
                : 'Còn ' . $leftoverUsers . ' users / ' . $leftoverFamilies
                    . ' families / ' . $leftoverTxns . ' transactions test'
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
    <title>US22-04 - Kiểm thử báo cáo thu chi hàng tháng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US22-04 - Kiểm thử tự động báo cáo thu chi hàng tháng</h1>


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
