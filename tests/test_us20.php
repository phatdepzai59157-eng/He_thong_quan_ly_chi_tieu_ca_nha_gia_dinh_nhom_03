<?php


/**
 * US20-04 – Kiểm thử tự động thống kê tổng thu, chi và số dư.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/tests/test_us20.php
 *
 * Kịch bản:
 *  1. Validator + hàm tính toán:
 *     - validateFinanceSummaryParams() với tham số sai (scope='invalid',
 *       period='quarter', month=13 khi period='month', year=1999 khi
 *       period='year' -> lỗi khác rỗng) và hợp lệ ('personal','month',12,2026
 *       -> "").
 *     - calculateFinanceSummary([]): total_income === 0.0, total_expense === 0.0,
 *       balance === 0.0, balance_status === 'neutral', transaction_count === 0.
 *     - calculateFinanceSummary(thu 10tr, chi 6tr): balance === 4000000.0,
 *       saving_rate === 40.0, balance_status === 'positive', income_count === 1,
 *       expense_count === 1, transaction_count === 2.
 *     - calculateFinanceSummary(thu 3tr, chi 5tr): balance === -2000000.0,
 *       balance_status === 'negative'.
 *  2. Tạo 3 tài khoản (Owner, Member, Outsider) bằng createUser() -> id qua
 *     findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin() ->
 *     thêm Member role='member' bằng Prepared Statement ->
 *     lấy danh mục thu đầu qua getIncomeCategories() và danh mục chi đầu
 *     qua getExpenseCategories().
 *  3. Tích hợp PDO + đối chiếu PHP với SQL:
 *     - 11/2026 ('2026-11-10'): Owner thu 10tr, chi 3tr.
 *     - 12/2026 ('2026-12-10'): Owner thu 15tr, chi 5tr; Member thu 8tr,
 *       chi 4tr; Outsider thu 20tr, chi 9tr.
 *     - Cá nhân 12/2026 của Owner: PHP + SQL cùng
 *       income 15000000.0, expense 5000000.0, balance 10000000.0.
 *     - Cá nhân 'all' của Owner: income 25000000.0, expense 8000000.0,
 *       balance 17000000.0 (PHP + SQL).
 *     - Cá nhân kỳ 'year' 2026 của Owner: income 25000000.0, expense 8000000.0.
 *     - Gia đình 12/2026: PHP + SQL cùng income 23000000.0 (15tr + 8tr,
 *       loại 20tr Outsider), expense 9000000.0 (5tr + 4tr, loại 9tr),
 *       balance 14000000.0.
 *  4. finally: DELETE transactions (user_id IN) -> DELETE families
 *     (family_members tự xóa theo FK CASCADE) -> DELETE users bằng Prepared
 *     Statement để giữ sạch cơ sở dữ liệu.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_finance_summary.php (US20-03)
 * - models/finance_summary_model.php (US20-06)
 * - models/income_model.php (US05-06)
 * - models/expense_model.php (US06-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_finance_summary.php';
require_once __DIR__ . '/../models/finance_summary_model.php';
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
$ownerEmail = 'test_us20_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us20_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us20_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US20 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Validator + hàm tính toán
    // -------------------------------------------------------------------------
    $errScope = validateFinanceSummaryParams('invalid', 'month', 12, 2026);
    addResult(
        'Kịch bản 1 - Scope invalid -> lỗi khác rỗng',
        $errScope !== '' && $errScope === 'Phạm vi thống kê không hợp lệ',
        'Lỗi trả về: ' . $errScope
    );


    $errPeriod = validateFinanceSummaryParams('personal', 'quarter', 12, 2026);
    addResult(
        'Kịch bản 1 - Period = quarter -> lỗi khác rỗng',
        $errPeriod !== '' && $errPeriod === 'Kỳ thời gian thống kê không hợp lệ',
        'Lỗi trả về: ' . $errPeriod
    );


    $errMonth = validateFinanceSummaryParams('personal', 'month', 13, 2026);
    addResult(
        'Kịch bản 1 - Tháng = 13 (period=month) -> lỗi khác rỗng',
        $errMonth !== '' && $errMonth === 'Tháng thống kê phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth
    );


    $errYear = validateFinanceSummaryParams('personal', 'year', null, 1999);
    addResult(
        'Kịch bản 1 - Năm = 1999 (period=year) -> lỗi khác rỗng',
        $errYear !== '' && $errYear === 'Năm thống kê phải từ 2000 đến 2100',
        'Lỗi trả về: ' . $errYear
    );


    $errOk = validateFinanceSummaryParams('personal', 'month', 12, 2026);
    addResult(
        'Kịch bản 1 - Tham số hợp lệ -> chuỗi rỗng ""',
        $errOk === '',
        $errOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOk
    );


    $sumEmpty = calculateFinanceSummary([]);
    addResult(
        'Kịch bản 1 - calculateFinanceSummary([]): 0.0 / 0.0 / neutral',
        $sumEmpty['total_income'] === 0.0
        && $sumEmpty['total_expense'] === 0.0
        && $sumEmpty['balance'] === 0.0
        && $sumEmpty['balance_status'] === 'neutral'
        && $sumEmpty['transaction_count'] === 0,
        'income=' . var_export($sumEmpty['total_income'], true)
            . ', expense=' . var_export($sumEmpty['total_expense'], true)
            . ', balance=' . var_export($sumEmpty['balance'], true)
            . ', status=' . $sumEmpty['balance_status']
            . ', count=' . $sumEmpty['transaction_count']
    );


    $sumPositive = calculateFinanceSummary([
        ['type' => 'income', 'amount' => 10000000],
        ['type' => 'expense', 'amount' => 6000000],
    ]);
    addResult(
        'Kịch bản 1 - thu 10tr / chi 6tr: balance 4000000.0, rate 40.0, positive',
        $sumPositive['balance'] === 4000000.0
        && $sumPositive['saving_rate'] === 40.0
        && $sumPositive['balance_status'] === 'positive'
        && $sumPositive['income_count'] === 1
        && $sumPositive['expense_count'] === 1
        && $sumPositive['transaction_count'] === 2,
        'balance=' . var_export($sumPositive['balance'], true)
            . ', rate=' . var_export($sumPositive['saving_rate'], true)
            . ', status=' . $sumPositive['balance_status']
            . ', counts=' . $sumPositive['income_count'] . '/'
            . $sumPositive['expense_count'] . '/'
            . $sumPositive['transaction_count']
    );


    $sumNegative = calculateFinanceSummary([
        ['type' => 'income', 'amount' => 3000000],
        ['type' => 'expense', 'amount' => 5000000],
    ]);
    addResult(
        'Kịch bản 1 - thu 3tr / chi 5tr: balance -2000000.0, negative',
        $sumNegative['balance'] === -2000000.0
        && $sumNegative['balance_status'] === 'negative',
        'balance=' . var_export($sumNegative['balance'], true)
            . ', status=' . $sumNegative['balance_status']
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member, lấy danh mục
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US20 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US20 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US20 ' . $stamp, $outsiderEmail, $hashed);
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
    // Kịch bản 3: Tích hợp PDO + đối chiếu PHP với SQL
    // -------------------------------------------------------------------------
    // --- Giao dịch 11/2026: Owner thu 10tr, chi 3tr ---
    $novIncome = ($ownerId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $ownerId, $incomeCategoryId, '10000000', '2026-11-10', 'Test US20 nov income')
        : false;
    $novExpense = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '3000000', '2026-11-10', 'Test US20 nov expense')
        : false;
    addResult(
        'Kịch bản 3 - Tạo giao dịch 11/2026 (thu 10tr, chi 3tr)',
        $novIncome === true && $novExpense === true,
        'income=' . var_export($novIncome, true) . ', expense=' . var_export($novExpense, true)
    );


    // --- Giao dịch 12/2026: Owner 15tr/5tr; Member 8tr/4tr; Outsider 20tr/9tr ---
    $decOwnerIncome = ($ownerId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $ownerId, $incomeCategoryId, '15000000', '2026-12-10', 'Test US20 dec owner income')
        : false;
    $decOwnerExpense = ($ownerId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $expenseCategoryId, '5000000', '2026-12-10', 'Test US20 dec owner expense')
        : false;
    $decMemberIncome = ($memberId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $memberId, $incomeCategoryId, '8000000', '2026-12-10', 'Test US20 dec member income')
        : false;
    $decMemberExpense = ($memberId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $memberId, $expenseCategoryId, '4000000', '2026-12-10', 'Test US20 dec member expense')
        : false;
    $decOutsiderIncome = ($outsiderId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $outsiderId, $incomeCategoryId, '20000000', '2026-12-10', 'Test US20 dec outsider income')
        : false;
    $decOutsiderExpense = ($outsiderId !== null && $expenseCategoryId > 0)
        ? createExpenseTransaction($pdo, $outsiderId, $expenseCategoryId, '9000000', '2026-12-10', 'Test US20 dec outsider expense')
        : false;
    addResult(
        'Kịch bản 3 - Tạo 6 giao dịch 12/2026 (Owner/Member/Outsider)',
        $decOwnerIncome === true && $decOwnerExpense === true
        && $decMemberIncome === true && $decMemberExpense === true
        && $decOutsiderIncome === true && $decOutsiderExpense === true,
        'owner=' . var_export($decOwnerIncome, true) . '/' . var_export($decOwnerExpense, true)
            . ', member=' . var_export($decMemberIncome, true) . '/' . var_export($decMemberExpense, true)
            . ', outsider=' . var_export($decOutsiderIncome, true) . '/' . var_export($decOutsiderExpense, true)
    );


    // --- Cá nhân 12/2026 của Owner: PHP vs SQL ---
    $personalDecTxns = ($ownerId !== null)
        ? getPersonalTransactionsForSummary($pdo, $ownerId, 'month', 12, 2026)
        : [];
    $personalDecPhp = calculateFinanceSummary($personalDecTxns);
    $personalDecSql = ($ownerId !== null)
        ? getPersonalSummaryTotalsFromSql($pdo, $ownerId, 'month', 12, 2026)
        : ['total_income' => -1, 'total_expense' => -1];


    addResult(
        'Kịch bản 3 - Cá nhân 12/2026 (PHP): thu 15tr, chi 5tr, số dư 10tr',
        $personalDecPhp['total_income'] === 15000000.0
        && $personalDecPhp['total_expense'] === 5000000.0
        && $personalDecPhp['balance'] === 10000000.0,
        'income=' . var_export($personalDecPhp['total_income'], true)
            . ', expense=' . var_export($personalDecPhp['total_expense'], true)
            . ', balance=' . var_export($personalDecPhp['balance'], true)
    );


    addResult(
        'Kịch bản 3 - Cá nhân 12/2026 (SQL): thu 15tr, chi 5tr, số dư 10tr',
        $personalDecSql['total_income'] === 15000000.0
        && $personalDecSql['total_expense'] === 5000000.0
        && ($personalDecSql['total_income'] - $personalDecSql['total_expense']) === 10000000.0
        && $personalDecSql['transaction_count'] === 2,
        'income=' . var_export($personalDecSql['total_income'], true)
            . ', expense=' . var_export($personalDecSql['total_expense'], true)
            . ', count=' . var_export($personalDecSql['transaction_count'], true)
    );


    // --- Cá nhân toàn thời gian ('all') của Owner ---
    $personalAllTxns = ($ownerId !== null)
        ? getPersonalTransactionsForSummary($pdo, $ownerId, 'all', null, null)
        : [];
    $personalAllPhp = calculateFinanceSummary($personalAllTxns);
    $personalAllSql = ($ownerId !== null)
        ? getPersonalSummaryTotalsFromSql($pdo, $ownerId, 'all', null, null)
        : ['total_income' => -1, 'total_expense' => -1];


    addResult(
        'Kịch bản 3 - Cá nhân all (PHP): thu 25tr, chi 8tr, số dư 17tr',
        $personalAllPhp['total_income'] === 25000000.0
        && $personalAllPhp['total_expense'] === 8000000.0
        && $personalAllPhp['balance'] === 17000000.0,
        'income=' . var_export($personalAllPhp['total_income'], true)
            . ', expense=' . var_export($personalAllPhp['total_expense'], true)
            . ', balance=' . var_export($personalAllPhp['balance'], true)
    );


    addResult(
        'Kịch bản 3 - Cá nhân all (SQL): thu 25tr, chi 8tr, số dư 17tr',
        $personalAllSql['total_income'] === 25000000.0
        && $personalAllSql['total_expense'] === 8000000.0
        && ($personalAllSql['total_income'] - $personalAllSql['total_expense']) === 17000000.0,
        'income=' . var_export($personalAllSql['total_income'], true)
            . ', expense=' . var_export($personalAllSql['total_expense'], true)
    );


    // --- Cá nhân kỳ 'year' 2026 của Owner ---
    $personalYearTxns = ($ownerId !== null)
        ? getPersonalTransactionsForSummary($pdo, $ownerId, 'year', null, 2026)
        : [];
    $personalYearPhp = calculateFinanceSummary($personalYearTxns);
    addResult(
        'Kịch bản 3 - Cá nhân year 2026: thu 25tr, chi 8tr, 4 giao dịch',
        $personalYearPhp['total_income'] === 25000000.0
        && $personalYearPhp['total_expense'] === 8000000.0
        && $personalYearPhp['transaction_count'] === 4,
        'income=' . var_export($personalYearPhp['total_income'], true)
            . ', expense=' . var_export($personalYearPhp['total_expense'], true)
            . ', count=' . $personalYearPhp['transaction_count']
    );


    // --- Gia đình 12/2026 của nhóm test ---
    $familyDecTxns = ($familyId !== null)
        ? getFamilyTransactionsForSummary($pdo, $familyId, 'month', 12, 2026)
        : [];
    $familyDecPhp = calculateFinanceSummary($familyDecTxns);
    $familyDecSql = ($familyId !== null)
        ? getFamilySummaryTotalsFromSql($pdo, $familyId, 'month', 12, 2026)
        : ['total_income' => -1, 'total_expense' => -1];


    addResult(
        'Kịch bản 3 - Gia đình 12/2026 (PHP): thu 23tr, chi 9tr, số dư 14tr (loại Outsider)',
        $familyDecPhp['total_income'] === 23000000.0
        && $familyDecPhp['total_expense'] === 9000000.0
        && $familyDecPhp['balance'] === 14000000.0,
        'income=' . var_export($familyDecPhp['total_income'], true)
            . ', expense=' . var_export($familyDecPhp['total_expense'], true)
            . ', balance=' . var_export($familyDecPhp['balance'], true)
    );


    addResult(
        'Kịch bản 3 - Gia đình 12/2026 (SQL): thu 23tr, chi 9tr, số dư 14tr (loại Outsider)',
        $familyDecSql['total_income'] === 23000000.0
        && $familyDecSql['total_expense'] === 9000000.0
        && ($familyDecSql['total_income'] - $familyDecSql['total_expense']) === 14000000.0
        && $familyDecSql['transaction_count'] === 4,
        'income=' . var_export($familyDecSql['total_income'], true)
            . ', expense=' . var_export($familyDecSql['total_expense'], true)
            . ', count=' . var_export($familyDecSql['transaction_count'], true)
    );


    // --- Membership cho thống kê ---
    $summaryMembership = ($ownerId !== null)
        ? getSummaryFamilyMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 3 - getSummaryFamilyMembershipByUser() của Owner đúng family_id',
        is_array($summaryMembership)
        && (int) ($summaryMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($summaryMembership)
            ? 'family_id=' . $summaryMembership['family_id']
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
        $checkUsers->execute([':prefix' => 'test_us20_%']);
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
    <title>US20-04 - Kiểm thử thống kê tài chính</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US20-04 - Kiểm thử tự động thống kê tổng thu, chi và số dư</h1>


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
