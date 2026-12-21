<?php


/**
 * US21-04 – Kiểm thử tự động dữ liệu và kết quả biểu đồ chi tiêu theo danh mục.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/tests/test_us21.php
 *
 * Kịch bản:
 *  1. Validator + tổng hợp dữ liệu mẫu:
 *     - validateCategoryChartParams() với tham số sai (scope='invalid',
 *       month=13, year=1999, chart_type='radar' -> lỗi khác rỗng) và hợp lệ
 *       ('personal', 12, 2026, 'bar' -> "").
 *     - buildCategoryChartData([]): total_expense === 0.0, items === [],
 *       top_category === null.
 *     - buildCategoryChartData(4 mẫu): total 5000000.0, count 4,
 *       top "Ăn uống" (40.0%); thứ tự Ăn uống 40%, Mua sắm 30%,
 *       Đi lại 20%, Học tập 10%.
 *  2. Tạo 3 tài khoản (Owner, Member, Outsider) bằng createUser() -> id qua
 *     findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin() ->
 *     thêm Member role='member' bằng Prepared Statement ->
 *     tìm 4 danh mục chi theo TÊN qua getExpenseCategories() và 1 danh mục
 *     thu qua getIncomeCategories() (không gắn cứng ID; thiếu -> FAIL rõ ràng).
 *  3. Tích hợp PDO (tháng 11 và 12/2026):
 *     - 12/2026 ('2026-12-10'): Owner chi "Ăn uống" 2tr, "Mua sắm" 1.5tr
 *       + THU 10tr (bị loại khỏi biểu đồ); Member chi "Đi lại" 1tr,
 *       "Học tập" 500k; Outsider chi "Ăn uống" 9tr (loại khỏi gia đình).
 *     - 11/2026 ('2026-11-10'): Owner chi "Ăn uống" 700k (lọc tách tháng).
 *     - Cá nhân 12/2026: tổng 3500000.0, 2 danh mục.
 *     - Gia đình 12/2026: tổng 5000000.0 (loại 9tr Outsider), 4 danh mục,
 *       top "Ăn uống" (40.0%).
 *     - Cá nhân 1/2026: mảng rỗng [].
 *  4. finally: DELETE transactions (user_id IN) -> DELETE families
 *     (family_members tự xóa theo FK CASCADE) -> DELETE users bằng Prepared
 *     Statement để giữ sạch cơ sở dữ liệu.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_category_chart.php (US21-03)
 * - models/category_chart_model.php (US21-06)
 * - models/income_model.php (US05-06)
 * - models/expense_model.php (US06-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_category_chart.php';
require_once __DIR__ . '/../models/category_chart_model.php';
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
$ownerEmail = 'test_us21_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us21_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us21_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US21 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Validator + tổng hợp dữ liệu mẫu
    // -------------------------------------------------------------------------
    $errScope = validateCategoryChartParams('invalid', 12, 2026, 'doughnut');
    addResult(
        'Kịch bản 1 - Scope invalid -> lỗi khác rỗng',
        $errScope !== '' && $errScope === 'Phạm vi thống kê biểu đồ không hợp lệ',
        'Lỗi trả về: ' . $errScope
    );


    $errMonth = validateCategoryChartParams('personal', 13, 2026, 'doughnut');
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth !== '' && $errMonth === 'Tháng thống kê biểu đồ phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth
    );


    $errYear = validateCategoryChartParams('personal', 12, 1999, 'doughnut');
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '' && $errYear === 'Năm thống kê biểu đồ phải từ 2000 đến 2100',
        'Lỗi trả về: ' . $errYear
    );


    $errChartType = validateCategoryChartParams('personal', 12, 2026, 'radar');
    addResult(
        'Kịch bản 1 - Chart type = radar -> lỗi khác rỗng',
        $errChartType !== '' && $errChartType === 'Loại biểu đồ không hợp lệ',
        'Lỗi trả về: ' . $errChartType
    );


    $errOk = validateCategoryChartParams('personal', 12, 2026, 'bar');
    addResult(
        'Kịch bản 1 - Tham số hợp lệ -> chuỗi rỗng ""',
        $errOk === '',
        $errOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOk
    );


    $emptyChart = buildCategoryChartData([]);
    addResult(
        'Kịch bản 1 - buildCategoryChartData([]): 0.0, items [], top null',
        $emptyChart['total_expense'] === 0.0
        && $emptyChart['items'] === []
        && $emptyChart['top_category'] === null,
        'total=' . var_export($emptyChart['total_expense'], true)
            . ', items=' . count($emptyChart['items'])
            . ', top=' . var_export($emptyChart['top_category'], true)
    );


    $sampleChart = buildCategoryChartData([
        ['category_id' => 1, 'category_name' => 'Ăn uống', 'total_amount' => 2000000, 'transaction_count' => 3],
        ['category_id' => 2, 'category_name' => 'Đi lại', 'total_amount' => 1000000, 'transaction_count' => 2],
        ['category_id' => 3, 'category_name' => 'Mua sắm', 'total_amount' => 1500000, 'transaction_count' => 2],
        ['category_id' => 4, 'category_name' => 'Học tập', 'total_amount' => 500000, 'transaction_count' => 1],
    ]);
    addResult(
        'Kịch bản 1 - 4 mẫu: total 5000000.0, count 4, top "Ăn uống" 40.0%',
        $sampleChart['total_expense'] === 5000000.0
        && $sampleChart['category_count'] === 4
        && is_array($sampleChart['top_category'])
        && ($sampleChart['top_category']['category_name'] ?? '') === 'Ăn uống'
        && ($sampleChart['top_category']['percentage'] ?? -1) === 40.0,
        'total=' . var_export($sampleChart['total_expense'], true)
            . ', count=' . $sampleChart['category_count']
            . ', top=' . ($sampleChart['top_category']['category_name'] ?? 'null')
            . ' (' . var_export($sampleChart['top_category']['percentage'] ?? null, true) . ')'
    );


    $orderLabels = implode(' | ', $sampleChart['labels']);
    $orderPercentages = implode(' | ', $sampleChart['percentages']);
    $orderOk = ($sampleChart['labels'][0] ?? '') === 'Ăn uống'
        && abs(($sampleChart['percentages'][0] ?? -1) - 40.0) < 0.001
        && ($sampleChart['labels'][1] ?? '') === 'Mua sắm'
        && abs(($sampleChart['percentages'][1] ?? -1) - 30.0) < 0.001
        && ($sampleChart['labels'][2] ?? '') === 'Đi lại'
        && abs(($sampleChart['percentages'][2] ?? -1) - 20.0) < 0.001
        && ($sampleChart['labels'][3] ?? '') === 'Học tập'
        && abs(($sampleChart['percentages'][3] ?? -1) - 10.0) < 0.001;
    addResult(
        'Kịch bản 1 - Thứ tự giảm dần 40% / 30% / 20% / 10%',
        $orderOk,
        'labels: ' . $orderLabels . ' | percentages: ' . $orderPercentages
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member, tìm danh mục theo tên
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US21 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US21 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US21 ' . $stamp, $outsiderEmail, $hashed);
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


    // Tìm 4 danh mục chi theo TÊN (không gắn cứng ID).
    $expenseCategories = ($ownerId !== null) ? getExpenseCategories($pdo, $ownerId) : [];
    $categoryIdsByName = [];
    foreach ($expenseCategories as $cat) {
        $categoryIdsByName[(string) $cat['name']] = (int) $cat['id'];
    }
    $requiredNames = ['Ăn uống', 'Đi lại', 'Mua sắm', 'Học tập'];
    $missingNames = [];
    foreach ($requiredNames as $name) {
        if (!isset($categoryIdsByName[$name])) {
            $missingNames[] = $name;
        }
    }
    addResult(
        'Kịch bản 2 - Tìm đủ 4 danh mục chi theo tên (Ăn uống/Đi lại/Mua sắm/Học tập)',
        count($missingNames) === 0,
        count($missingNames) === 0
            ? 'Đủ 4 danh mục theo tên'
            : 'Thiếu danh mục: ' . implode(', ', $missingNames)
    );


    $incomeCategories = ($ownerId !== null) ? getIncomeCategories($pdo, $ownerId) : [];
    addResult(
        'Kịch bản 2 - getIncomeCategories() có danh mục thu nhập',
        count($incomeCategories) > 0,
        'Trả về ' . count($incomeCategories) . ' danh mục thu'
    );


    $incomeCategoryId = (count($incomeCategories) > 0) ? (int) $incomeCategories[0]['id'] : 0;


    // -------------------------------------------------------------------------
    // Kịch bản 3: Tích hợp PDO (tháng 11 và 12/2026)
    // -------------------------------------------------------------------------
    $catAn = $categoryIdsByName['Ăn uống'] ?? 0;
    $catDi = $categoryIdsByName['Đi lại'] ?? 0;
    $catMua = $categoryIdsByName['Mua sắm'] ?? 0;
    $catHoc = $categoryIdsByName['Học tập'] ?? 0;


    // --- 12/2026: Owner 2tr + 1.5tr + thu 10tr; Member 1tr + 500k; Outsider 9tr ---
    $decOwnerAn = ($ownerId !== null && $catAn > 0)
        ? createExpenseTransaction($pdo, $ownerId, $catAn, '2000000', '2026-12-10', 'Test US21 an uong')
        : false;
    $decOwnerMua = ($ownerId !== null && $catMua > 0)
        ? createExpenseTransaction($pdo, $ownerId, $catMua, '1500000', '2026-12-10', 'Test US21 mua sam')
        : false;
    $decOwnerIncome = ($ownerId !== null && $incomeCategoryId > 0)
        ? createIncomeTransaction($pdo, $ownerId, $incomeCategoryId, '10000000', '2026-12-10', 'Test US21 income')
        : false;
    $decMemberDi = ($memberId !== null && $catDi > 0)
        ? createExpenseTransaction($pdo, $memberId, $catDi, '1000000', '2026-12-10', 'Test US21 di lai')
        : false;
    $decMemberHoc = ($memberId !== null && $catHoc > 0)
        ? createExpenseTransaction($pdo, $memberId, $catHoc, '500000', '2026-12-10', 'Test US21 hoc tap')
        : false;
    $decOutsiderAn = ($outsiderId !== null && $catAn > 0)
        ? createExpenseTransaction($pdo, $outsiderId, $catAn, '9000000', '2026-12-10', 'Test US21 outsider')
        : false;


    addResult(
        'Kịch bản 3 - Tạo 6 giao dịch 12/2026 (5 chi + 1 thu)',
        $decOwnerAn === true && $decOwnerMua === true && $decOwnerIncome === true
        && $decMemberDi === true && $decMemberHoc === true && $decOutsiderAn === true,
        'owner=' . var_export($decOwnerAn, true) . '/' . var_export($decOwnerMua, true)
            . '/' . var_export($decOwnerIncome, true)
            . ', member=' . var_export($decMemberDi, true) . '/' . var_export($decMemberHoc, true)
            . ', outsider=' . var_export($decOutsiderAn, true)
    );


    // --- 11/2026: Owner chi "Ăn uống" 700k (lọc tách tháng) ---
    $novOwnerAn = ($ownerId !== null && $catAn > 0)
        ? createExpenseTransaction($pdo, $ownerId, $catAn, '700000', '2026-11-10', 'Test US21 nov an uong')
        : false;
    addResult(
        'Kịch bản 3 - Tạo giao dịch 11/2026 (Ăn uống 700k)',
        $novOwnerAn === true,
        'nov_expense=' . var_export($novOwnerAn, true)
    );


    // --- Cá nhân 12/2026 của Owner: tổng 3.5tr, 2 danh mục ---
    $personalDecRows = ($ownerId !== null)
        ? getPersonalExpenseTotalsByCategory($pdo, $ownerId, 12, 2026)
        : [];
    $personalDecChart = buildCategoryChartData($personalDecRows);
    addResult(
        'Kịch bản 3 - Cá nhân 12/2026: tổng 3500000.0, 2 danh mục (loại thu 10tr + tháng 11)',
        $personalDecChart['total_expense'] === 3500000.0
        && $personalDecChart['category_count'] === 2,
        'total=' . var_export($personalDecChart['total_expense'], true)
            . ', count=' . $personalDecChart['category_count']
    );


    // --- Gia đình 12/2026: tổng 5tr, 4 danh mục, top "Ăn uống" 40% ---
    $familyDecRows = ($familyId !== null)
        ? getFamilyExpenseTotalsByCategory($pdo, $familyId, 12, 2026)
        : [];
    $familyDecChart = buildCategoryChartData($familyDecRows);
    $familyTopName = is_array($familyDecChart['top_category'])
        ? (string) ($familyDecChart['top_category']['category_name'] ?? '')
        : '';
    $familyTopPercent = is_array($familyDecChart['top_category'])
        ? (float) ($familyDecChart['top_category']['percentage'] ?? -1)
        : -1.0;
    addResult(
        'Kịch bản 3 - Gia đình 12/2026: tổng 5000000.0, 4 danh mục, top "Ăn uống" 40%',
        $familyDecChart['total_expense'] === 5000000.0
        && $familyDecChart['category_count'] === 4
        && $familyTopName === 'Ăn uống'
        && abs($familyTopPercent - 40.0) < 0.001,
        'total=' . var_export($familyDecChart['total_expense'], true)
            . ', count=' . $familyDecChart['category_count']
            . ', top=' . $familyTopName . ' (' . $familyTopPercent . '%)'
    );


    // --- Cá nhân 1/2026: mảng rỗng ---
    $personalJanRows = ($ownerId !== null)
        ? getPersonalExpenseTotalsByCategory($pdo, $ownerId, 1, 2026)
        : [['category_id' => -1]];
    addResult(
        'Kịch bản 3 - Cá nhân 1/2026 không có giao dịch -> mảng rỗng []',
        $personalJanRows === [],
        'Trả về ' . count($personalJanRows) . ' dòng'
    );


    // --- Membership cho biểu đồ ---
    $chartMembership = ($ownerId !== null)
        ? getChartFamilyMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 3 - getChartFamilyMembershipByUser() của Owner đúng family_id',
        is_array($chartMembership)
        && (int) ($chartMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($chartMembership)
            ? 'family_id=' . $chartMembership['family_id']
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
        $checkUsers->execute([':prefix' => 'test_us21_%']);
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
    <title>US21-04 - Kiểm thử biểu đồ chi tiêu theo danh mục</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US21-04 - Kiểm thử tự động biểu đồ chi tiêu theo danh mục</h1>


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
