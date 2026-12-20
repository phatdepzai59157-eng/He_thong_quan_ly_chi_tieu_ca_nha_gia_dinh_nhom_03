<?php


/**
 * US19-04 – Kiểm thử tự động các trường hợp cảnh báo ngân sách.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/tests/test_us19.php
 *
 * Kịch bản:
 *  1. Validator + ngưỡng cảnh báo:
 *     - validateBudgetAlertParams() với tham số sai (scope='invalid',
 *       month=13, year=1999, level='critical' -> lỗi khác rỗng) và hợp lệ
 *       ('all', 12, 2026, 'warning' -> "").
 *     - determineBudgetAlertStatus(): (10tr, 5tr) safe 50% còn 5tr;
 *       (10tr, 7999999) safe; (10tr, 8tr) warning 80%;
 *       (10tr, 10tr) warning 100%; (10tr, 10000001) exceeded +1đ;
 *       (10tr, 12.5tr) exceeded còn -2.5tr progress 100%; (0, 0) safe 0%.
 *  2. Tạo 3 tài khoản (Owner, Member, Outsider) bằng createUser() -> id qua
 *     findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin() ->
 *     thêm Member role='member' bằng Prepared Statement ->
 *     lấy danh mục đầu qua getPersonalBudgetExpenseCategories().
 *  3. Tích hợp PDO + cảnh báo thực tế (3 kỳ tách biệt 10, 11, 12/2026):
 *     - 10/2026: ngân sách cá nhân 10tr + chi 5tr '2026-10-10' ->
 *       getPersonalSpentForAlert() = 5000000.0, status 'safe'.
 *     - 11/2026: ngân sách cá nhân 10tr + chi 8.5tr '2026-11-10' ->
 *       = 8500000.0, status 'warning'.
 *     - 12/2026: ngân sách gia đình 10tr + chi Owner 7tr, Member 5tr,
 *       Outsider 4tr '2026-12-10' -> getFamilySpentForAlert() = 12000000.0
 *       (loại 4tr Outsider), status 'exceeded' exceeded_amount = 2000000.0.
 *     - summarizeBudgetAlerts() 3 mục: total 3, safe 1, warning 1,
 *       exceeded 1, active 2.
 *  4. finally: DELETE transactions (user_id IN) -> DELETE budgets
 *     (family_id = ? OR user_id IN) -> DELETE families -> DELETE users
 *     bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_budget_alert.php (US19-03)
 * - models/budget_alert_model.php (US19-06)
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
require_once __DIR__ . '/../includes/val_budget_alert.php';
require_once __DIR__ . '/../models/budget_alert_model.php';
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
$ownerEmail = 'test_us19_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us19_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us19_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US19 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Validator + ngưỡng cảnh báo
    // -------------------------------------------------------------------------
    $errScope = validateBudgetAlertParams('invalid', 12, 2026, 'all');
    addResult(
        'Kịch bản 1 - Scope invalid -> lỗi khác rỗng',
        $errScope !== '' && $errScope === 'Phạm vi cảnh báo ngân sách không hợp lệ',
        'Lỗi trả về: ' . $errScope
    );


    $errMonth = validateBudgetAlertParams('all', 13, 2026, 'all');
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth !== '' && $errMonth === 'Tháng xem cảnh báo phải từ 1 đến 12',
        'Lỗi trả về: ' . $errMonth
    );


    $errYear = validateBudgetAlertParams('all', 12, 1999, 'all');
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '' && $errYear === 'Năm xem cảnh báo phải từ 2000 đến 2100',
        'Lỗi trả về: ' . $errYear
    );


    $errLevel = validateBudgetAlertParams('all', 12, 2026, 'critical');
    addResult(
        'Kịch bản 1 - Level = critical -> lỗi khác rỗng',
        $errLevel !== '' && $errLevel === 'Mức độ cảnh báo không hợp lệ',
        'Lỗi trả về: ' . $errLevel
    );


    $errOk = validateBudgetAlertParams('all', 12, 2026, 'warning');
    addResult(
        'Kịch bản 1 - Tham số hợp lệ -> chuỗi rỗng ""',
        $errOk === '',
        $errOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOk
    );


    $st1 = determineBudgetAlertStatus(10000000, 5000000);
    addResult(
        'Kịch bản 1 - (10tr, 5tr): safe, 50%, còn 5.000.000',
        $st1['alert_level'] === 'safe'
        && $st1['usage_percent'] === 50.0
        && $st1['remaining_amount'] === 5000000.0,
        'level=' . $st1['alert_level'] . ', usage=' . var_export($st1['usage_percent'], true)
            . ', remaining=' . var_export($st1['remaining_amount'], true)
    );


    $st2 = determineBudgetAlertStatus(10000000, 7999999);
    addResult(
        'Kịch bản 1 - (10tr, 7.999.999): safe (duoi nguong 80%)',
        $st2['alert_level'] === 'safe',
        'level=' . $st2['alert_level'] . ', usage=' . var_export($st2['usage_percent'], true)
    );


    $st3 = determineBudgetAlertStatus(10000000, 8000000);
    addResult(
        'Kịch bản 1 - (10tr, 8tr): warning, 80.0%',
        $st3['alert_level'] === 'warning' && $st3['usage_percent'] === 80.0,
        'level=' . $st3['alert_level'] . ', usage=' . var_export($st3['usage_percent'], true)
    );


    $st4 = determineBudgetAlertStatus(10000000, 10000000);
    addResult(
        'Kịch bản 1 - (10tr, 10tr): warning, 100.0%',
        $st4['alert_level'] === 'warning' && $st4['usage_percent'] === 100.0,
        'level=' . $st4['alert_level'] . ', usage=' . var_export($st4['usage_percent'], true)
    );


    $st5 = determineBudgetAlertStatus(10000000, 10000001);
    addResult(
        'Kịch bản 1 - (10tr, 10.000.001): exceeded, exceeded_amount = 1.0',
        $st5['alert_level'] === 'exceeded' && $st5['exceeded_amount'] === 1.0,
        'level=' . $st5['alert_level'] . ', exceeded=' . var_export($st5['exceeded_amount'], true)
    );


    $st6 = determineBudgetAlertStatus(10000000, 12500000);
    addResult(
        'Kịch bản 1 - (10tr, 12.5tr): exceeded, còn -2.500.000, progress 100%',
        $st6['alert_level'] === 'exceeded'
        && $st6['remaining_amount'] === -2500000.0
        && $st6['progress_percent'] === 100.0,
        'level=' . $st6['alert_level']
            . ', remaining=' . var_export($st6['remaining_amount'], true)
            . ', progress=' . var_export($st6['progress_percent'], true)
    );


    $st7 = determineBudgetAlertStatus(0, 0);
    addResult(
        'Kịch bản 1 - (0, 0): safe, usage 0.0',
        $st7['alert_level'] === 'safe' && $st7['usage_percent'] === 0.0,
        'level=' . $st7['alert_level'] . ', usage=' . var_export($st7['usage_percent'], true)
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US19 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US19 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US19 ' . $stamp, $outsiderEmail, $hashed);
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
    // Kịch bản 3: Tích hợp PDO + cảnh báo thực tế (3 kỳ: 10, 11, 12/2026)
    // -------------------------------------------------------------------------
    $alertResults = [];


    // --- Tháng 10/2026: An toàn (5tr / 10tr = 50%) ---
    $octBudget = ($ownerId !== null && $categoryId > 0)
        ? createPersonalBudget($pdo, $ownerId, $categoryId, 10000000, 10, 2026)
        : false;
    $octTxn = ($ownerId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $categoryId, '5000000', '2026-10-10', 'Test US19 oct')
        : false;


    $octSpent = ($ownerId !== null && $categoryId > 0)
        ? getPersonalSpentForAlert($pdo, $ownerId, $categoryId, 10, 2026)
        : -1;
    $octStatus = determineBudgetAlertStatus(10000000, $octSpent);
    $alertResults[] = $octStatus;


    addResult(
        'Kịch bản 3 - 10/2026: ngân sách + chi 5tr, spent = 5.000.000.0, safe',
        $octBudget === true && $octTxn === true
        && abs($octSpent - 5000000.0) < 0.005
        && $octStatus['alert_level'] === 'safe',
        'budget=' . var_export($octBudget, true)
            . ', spent=' . var_export($octSpent, true)
            . ', level=' . $octStatus['alert_level']
    );


    // --- Tháng 11/2026: Sắp đạt giới hạn (8.5tr / 10tr = 85%) ---
    $novBudget = ($ownerId !== null && $categoryId > 0)
        ? createPersonalBudget($pdo, $ownerId, $categoryId, 10000000, 11, 2026)
        : false;
    $novTxn = ($ownerId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $categoryId, '8500000', '2026-11-10', 'Test US19 nov')
        : false;


    $novSpent = ($ownerId !== null && $categoryId > 0)
        ? getPersonalSpentForAlert($pdo, $ownerId, $categoryId, 11, 2026)
        : -1;
    $novStatus = determineBudgetAlertStatus(10000000, $novSpent);
    $alertResults[] = $novStatus;


    addResult(
        'Kịch bản 3 - 11/2026: chi 8.5tr, spent = 8.500.000.0, warning',
        $novBudget === true && $novTxn === true
        && abs($novSpent - 8500000.0) < 0.005
        && $novStatus['alert_level'] === 'warning',
        'budget=' . var_export($novBudget, true)
            . ', spent=' . var_export($novSpent, true)
            . ', level=' . $novStatus['alert_level']
    );


    // --- Tháng 12/2026: Vượt ngân sách gia đình (12tr / 10tr) ---
    $decFamilyBudget = ($ownerId !== null && $familyId !== null && $categoryId > 0)
        ? createFamilyBudget($pdo, $ownerId, $familyId, $categoryId, 10000000, 12, 2026)
        : false;


    $decTxnOwner = ($ownerId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $ownerId, $categoryId, '7000000', '2026-12-10', 'Test US19 dec owner')
        : false;
    $decTxnMember = ($memberId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $memberId, $categoryId, '5000000', '2026-12-10', 'Test US19 dec member')
        : false;
    $decTxnOutsider = ($outsiderId !== null && $categoryId > 0)
        ? createExpenseTransaction($pdo, $outsiderId, $categoryId, '4000000', '2026-12-10', 'Test US19 dec outsider')
        : false;


    $decSpent = ($familyId !== null && $categoryId > 0)
        ? getFamilySpentForAlert($pdo, $familyId, $categoryId, 12, 2026)
        : -1;
    $decStatus = determineBudgetAlertStatus(10000000, $decSpent);
    $alertResults[] = $decStatus;


    addResult(
        'Kịch bản 3 - 12/2026: chi 7tr+5tr+4tr, spent = 12.000.000.0 (loại 4tr Outsider)',
        $decFamilyBudget === true
        && $decTxnOwner === true && $decTxnMember === true && $decTxnOutsider === true
        && abs($decSpent - 12000000.0) < 0.005,
        'family_budget=' . var_export($decFamilyBudget, true)
            . ', spent=' . var_export($decSpent, true)
    );


    addResult(
        'Kịch bản 3 - 12/2026: exceeded với exceeded_amount = 2.000.000.0',
        $decStatus['alert_level'] === 'exceeded'
        && $decStatus['exceeded_amount'] === 2000000.0,
        'level=' . $decStatus['alert_level']
            . ', exceeded=' . var_export($decStatus['exceeded_amount'], true)
    );


    // --- Tổng hợp 3 mức cảnh báo ---
    $summary = summarizeBudgetAlerts($alertResults);
    addResult(
        'Kịch bản 3 - summarizeBudgetAlerts(): 3/1/1/1, active = 2',
        $summary['total_budgets'] === 3
        && $summary['safe_count'] === 1
        && $summary['warning_count'] === 1
        && $summary['exceeded_count'] === 1
        && $summary['active_alert_count'] === 2,
        'total=' . $summary['total_budgets']
            . ', safe=' . $summary['safe_count']
            . ', warning=' . $summary['warning_count']
            . ', exceeded=' . $summary['exceeded_count']
            . ', active=' . $summary['active_alert_count']
    );


    // --- Model membership cho cảnh báo ---
    $alertMembership = ($ownerId !== null)
        ? getAlertFamilyMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 3 - getAlertFamilyMembershipByUser() của Owner đúng family_id',
        is_array($alertMembership)
        && (int) ($alertMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($alertMembership)
            ? 'family_id=' . $alertMembership['family_id']
            : 'Không lấy được membership'
    );


    // --- Danh sách ngân sách theo kỳ cho cảnh báo ---
    $personalAlertBudgets = ($ownerId !== null)
        ? getPersonalBudgetsForAlerts($pdo, $ownerId, 11, 2026)
        : [];
    $familyAlertBudgets = ($familyId !== null)
        ? getFamilyBudgetsForAlerts($pdo, $familyId, 12, 2026)
        : [];
    addResult(
        'Kịch bản 3 - getPersonalBudgetsForAlerts(11) + getFamilyBudgetsForAlerts(12) có dữ liệu',
        count($personalAlertBudgets) >= 1 && count($familyAlertBudgets) >= 1,
        'personal=' . count($personalAlertBudgets) . ' bản ghi, family=' . count($familyAlertBudgets) . ' bản ghi'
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
        $checkUsers->execute([':prefix' => 'test_us19_%']);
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
    <title>US19-04 - Kiểm thử cảnh báo ngân sách</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US19-04 - Kiểm thử tự động các trường hợp cảnh báo ngân sách</h1>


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
