<?php


/**
 * US17-04 – Kiểm thử tự động chức năng tạo ngân sách gia đình.
 *
 * Cách chạy (trình duyệt):
 *   http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
/tests/test_us17.php
 *
 * Kịch bản:
 *  1. Kiểm tra validator: validateFamilyBudgetInput() với danh mục = 0,
 *     số tiền <= 0, tháng = 13, năm = 1999 (kỳ vọng chuỗi lỗi khác rỗng),
 *     dữ liệu hợp lệ (kỳ vọng ""); validateFamilyBudgetOwnerPermission()
 *     chặn người chưa thuộc nhóm (false) và vai trò Member, cho phép Owner.
 *  2. Tạo 3 tài khoản test (Owner, Member, Outsider) bằng createUser() ->
 *     lấy id qua findUserByEmail() -> Owner tạo nhóm bằng createFamilyWithAdmin()
 *     -> thêm Member vào family_members role='member' bằng Prepared Statement ->
 *     getFamilyBudgetMembershipByUser() đúng family_id với Owner/Member,
 *     false với Outsider.
 *  3. validateFamilyBudgetOwnerPermission() chặn Member và Outsider, cho phép
 *     Owner -> getFamilyBudgetExpenseCategories($pdo, $ownerId) ->
 *     createFamilyBudget() tháng 12/2026 hạn mức 10.000.000 (kỳ vọng true) ->
 *     findFamilyBudgetByCategoryPeriod() gắn đúng family_id ->
 *     getFamilyBudgetsByFamilyId() chứa bản ghi kèm category_name/created_by_name ->
 *     validateFamilyBudgetDuplicate() chặn trùng -> thêm 1 ngân sách cá nhân
 *     (family_id NULL) và xác nhận getFamilyBudgetsByFamilyId() KHÔNG trả về nó.
 *  4. finally: DELETE FROM budgets WHERE family_id = ? OR user_id IN (?, ?, ?)
 *     -> DELETE FROM families (family_members tự xóa theo FK CASCADE) ->
 *     DELETE FROM users id IN (?, ?, ?) bằng Prepared Statement.
 *
 * Phụ thuộc (đã tồn tại):
 * - config/db.php
 * - includes/val_family_budget.php (US17-03)
 * - models/family_budget_model.php (US17-06)
 * - models/family_create_model.php (US11-06)
 * - models/user_create_model.php (US01)
 * - models/user_auth_model.php (US02)
 *
 * Dữ liệu test được tự xóa ở kịch bản 4 (kể cả khi lỗi giữa chừng).
 */


require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/val_family_budget.php';
require_once __DIR__ . '/../models/family_budget_model.php';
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
$ownerEmail = 'test_us17_owner_' . $stamp . '@example.com';
$memberEmail = 'test_us17_member_' . $stamp . '@example.com';
$outsiderEmail = 'test_us17_outsider_' . $stamp . '@example.com';
$familyName = 'Nhom test US17 ' . $stamp;
$hashed = password_hash('secret123', PASSWORD_DEFAULT);


$ownerId = null;
$memberId = null;
$outsiderId = null;
$familyId = null;
$familyBudgetId = null;


try {
    // -------------------------------------------------------------------------
    // Kịch bản 1: Kiểm tra validator
    // -------------------------------------------------------------------------
    $errCategory = validateFamilyBudgetInput(0, 10000000, 12, 2026);
    addResult(
        'Kịch bản 1 - Danh mục = 0 -> lỗi khác rỗng',
        $errCategory !== '',
        'Lỗi trả về: ' . $errCategory
    );


    $errAmount = validateFamilyBudgetInput(1, 0, 12, 2026);
    addResult(
        'Kịch bản 1 - Số tiền <= 0 -> lỗi khác rỗng',
        $errAmount !== '',
        'Lỗi trả về: ' . $errAmount
    );


    $errMonth = validateFamilyBudgetInput(1, 10000000, 13, 2026);
    addResult(
        'Kịch bản 1 - Tháng = 13 -> lỗi khác rỗng',
        $errMonth !== '',
        'Lỗi trả về: ' . $errMonth
    );


    $errYear = validateFamilyBudgetInput(1, 10000000, 12, 1999);
    addResult(
        'Kịch bản 1 - Năm = 1999 -> lỗi khác rỗng',
        $errYear !== '',
        'Lỗi trả về: ' . $errYear
    );


    $errValid = validateFamilyBudgetInput(1, 10000000, 12, 2026);
    addResult(
        'Kịch bản 1 - Dữ liệu hợp lệ -> chuỗi rỗng ""',
        $errValid === '',
        $errValid === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errValid
    );


    $errNoGroup = validateFamilyBudgetOwnerPermission(false, 1);
    addResult(
        'Kịch bản 1 - OwnerPermission chặn người chưa thuộc nhóm (false)',
        $errNoGroup !== '' && $errNoGroup === 'Bạn chưa tham gia nhóm gia đình nào',
        'Lỗi trả về: ' . $errNoGroup
    );


    $memberSample = [
        'family_id' => 10,
        'user_id' => 6,
        'created_by' => 5,
        'role' => 'member',
    ];
    $errMemberRole = validateFamilyBudgetOwnerPermission($memberSample, 6);
    addResult(
        'Kịch bản 1 - OwnerPermission chặn vai trò Member',
        $errMemberRole !== ''
        && $errMemberRole === 'Chỉ chủ nhóm (Owner/Admin) mới có quyền tạo ngân sách gia đình',
        'Lỗi trả về: ' . $errMemberRole
    );


    $ownerSample = [
        'family_id' => 10,
        'user_id' => 5,
        'created_by' => 5,
        'role' => 'admin',
    ];
    $errOwnerOk = validateFamilyBudgetOwnerPermission($ownerSample, 5);
    addResult(
        'Kịch bản 1 - OwnerPermission cho phép chủ nhóm ("" )',
        $errOwnerOk === '',
        $errOwnerOk === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOwnerOk
    );


    // -------------------------------------------------------------------------
    // Kịch bản 2: Tạo 3 tài khoản, tạo nhóm, thêm Member
    // -------------------------------------------------------------------------
    $createdOwner = createUser($pdo, 'Owner Test US17 ' . $stamp, $ownerEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Owner',
        $createdOwner === true,
        $createdOwner ? 'Đã tạo tài khoản Owner' : 'Không tạo được tài khoản Owner'
    );


    $createdMember = createUser($pdo, 'Member Test US17 ' . $stamp, $memberEmail, $hashed);
    addResult(
        'Kịch bản 2 - Tạo tài khoản User Member',
        $createdMember === true,
        $createdMember ? 'Đã tạo tài khoản Member' : 'Không tạo được tài khoản Member'
    );


    $createdOutsider = createUser($pdo, 'Outsider Test US17 ' . $stamp, $outsiderEmail, $hashed);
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


    // Thêm User Member vào nhóm với role='member' bằng Prepared Statement.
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


    $ownerMembership = ($ownerId !== null)
        ? getFamilyBudgetMembershipByUser($pdo, $ownerId)
        : false;
    addResult(
        'Kịch bản 2 - Membership của Owner đúng family_id',
        is_array($ownerMembership)
        && (int) ($ownerMembership['family_id'] ?? 0) === (int) $familyId,
        is_array($ownerMembership)
            ? 'family_id=' . $ownerMembership['family_id']
            : 'Không lấy được membership của Owner'
    );


    $memberMembership = ($memberId !== null)
        ? getFamilyBudgetMembershipByUser($pdo, $memberId)
        : false;
    addResult(
        'Kịch bản 2 - Membership của Member đúng family_id',
        is_array($memberMembership)
        && (int) ($memberMembership['family_id'] ?? 0) === (int) $familyId
        && ($memberMembership['role'] ?? '') === 'member',
        is_array($memberMembership)
            ? 'family_id=' . $memberMembership['family_id'] . ', role=' . $memberMembership['role']
            : 'Không lấy được membership của Member'
    );


    $outsiderMembership = ($outsiderId !== null)
        ? getFamilyBudgetMembershipByUser($pdo, $outsiderId)
        : false;
    addResult(
        'Kịch bản 2 - Membership của Outsider trả về false',
        $outsiderMembership === false,
        $outsiderMembership === false ? 'false (đúng)' : 'Vẫn trả về dữ liệu (sai)'
    );


    // -------------------------------------------------------------------------
    // Kịch bản 3: Quyền Owner + tạo ngân sách gia đình
    // -------------------------------------------------------------------------
    $errMemberPerm = validateFamilyBudgetOwnerPermission($memberMembership, $memberId ?? 0);
    addResult(
        'Kịch bản 3 - OwnerPermission chặn User Member (thật)',
        $errMemberPerm !== ''
        && $errMemberPerm === 'Chỉ chủ nhóm (Owner/Admin) mới có quyền tạo ngân sách gia đình',
        'Lỗi trả về: ' . $errMemberPerm
    );


    $errOutsiderPerm = validateFamilyBudgetOwnerPermission($outsiderMembership, $outsiderId ?? 0);
    addResult(
        'Kịch bản 3 - OwnerPermission chặn User Outsider (thật)',
        $errOutsiderPerm !== ''
        && $errOutsiderPerm === 'Bạn chưa tham gia nhóm gia đình nào',
        'Lỗi trả về: ' . $errOutsiderPerm
    );


    $errOwnerPerm = validateFamilyBudgetOwnerPermission($ownerMembership, $ownerId ?? 0);
    addResult(
        'Kịch bản 3 - OwnerPermission cho phép User Owner (thật)',
        $errOwnerPerm === '',
        $errOwnerPerm === '' ? 'Trả về "" (đúng)' : 'Trả về: ' . $errOwnerPerm
    );


    $expenseCategories = ($ownerId !== null)
        ? getFamilyBudgetExpenseCategories($pdo, $ownerId)
        : [];
    addResult(
        'Kịch bản 3 - getFamilyBudgetExpenseCategories() có danh mục',
        count($expenseCategories) > 0,
        'Trả về ' . count($expenseCategories) . ' danh mục chi tiêu'
    );


    $categoryId = (count($expenseCategories) > 0) ? (int) $expenseCategories[0]['id'] : 0;


    $budgetCreated = ($ownerId !== null && $familyId !== null && $categoryId > 0)
        ? createFamilyBudget($pdo, $ownerId, $familyId, $categoryId, 10000000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - createFamilyBudget() tháng 12/2026 hạn mức 10.000.000 = true',
        $budgetCreated === true,
        $budgetCreated ? 'Đã tạo ngân sách gia đình' : 'Không tạo được ngân sách'
    );


    $foundFamilyBudget = ($familyId !== null && $categoryId > 0)
        ? findFamilyBudgetByCategoryPeriod($pdo, $familyId, $categoryId, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - findFamilyBudgetByCategoryPeriod() gắn đúng family_id',
        is_array($foundFamilyBudget)
        && (int) ($foundFamilyBudget['family_id'] ?? 0) === (int) $familyId,
        is_array($foundFamilyBudget)
            ? 'id=' . $foundFamilyBudget['id']
                . ', family_id=' . $foundFamilyBudget['family_id']
            : 'Không tìm thấy ngân sách gia đình'
    );


    if (is_array($foundFamilyBudget)) {
        $familyBudgetId = (int) $foundFamilyBudget['id'];
    }


    $familyBudgetList = ($familyId !== null)
        ? getFamilyBudgetsByFamilyId($pdo, $familyId, 12, 2026)
        : [];
    $listContains = false;
    $hasCategoryName = false;
    $hasCreatedByName = false;
    foreach ($familyBudgetList as $row) {
        if ((int) ($row['id'] ?? 0) === $familyBudgetId) {
            $listContains = true;
            $hasCategoryName = (!empty($row['category_name']));
            $hasCreatedByName = (!empty($row['created_by_name']));
            break;
        }
    }
    addResult(
        'Kịch bản 3 - getFamilyBudgetsByFamilyId() chứa bản ghi + category_name + created_by_name',
        $listContains && $hasCategoryName && $hasCreatedByName,
        'Trả về ' . count($familyBudgetList) . ' bản ghi; chứa='
            . ($listContains ? 'có' : 'không')
            . ', category_name=' . ($hasCategoryName ? 'có' : 'không')
            . ', created_by_name=' . ($hasCreatedByName ? 'có' : 'không')
    );


    $errDuplicate = validateFamilyBudgetDuplicate($foundFamilyBudget);
    addResult(
        'Kịch bản 3 - validateFamilyBudgetDuplicate() chặn tạo trùng',
        $errDuplicate !== ''
        && $errDuplicate === 'Ngân sách gia đình cho danh mục và tháng này đã tồn tại',
        'Lỗi trả về: ' . $errDuplicate
    );


    // Thêm 1 ngân sách cá nhân (family_id NULL) của Owner để kiểm tra tách biệt.
    $personalCreated = ($ownerId !== null && $categoryId > 0)
        ? createPersonalBudgetForTest($pdo, $ownerId, $categoryId, 5000000, 12, 2026)
        : false;
    addResult(
        'Kịch bản 3 - Tạo 1 ngân sách cá nhân test (family_id NULL)',
        $personalCreated === true,
        $personalCreated ? 'Đã tạo ngân sách cá nhân test' : 'Không tạo được ngân sách cá nhân'
    );


    $listAfterPersonal = ($familyId !== null)
        ? getFamilyBudgetsByFamilyId($pdo, $familyId, 12, 2026)
        : [];
    $containsPersonal = false;
    foreach ($listAfterPersonal as $row) {
        if ((int) ($row['id'] ?? 0) === $familyBudgetId) {
            continue; // Bỏ qua ngân sách gia đình hợp lệ.
        }
        if (($row['family_id'] ?? null) === null) {
            $containsPersonal = true;
            break;
        }
    }
    // Kiểm tra chặt hơn: toàn bộ dòng trả về phải có family_id = $familyId.
    $onlyFamilyRows = true;
    foreach ($listAfterPersonal as $row) {
        if ((int) ($row['family_id'] ?? 0) !== (int) $familyId) {
            $onlyFamilyRows = false;
            break;
        }
    }
    addResult(
        'Kịch bản 3 - getFamilyBudgetsByFamilyId() KHÔNG trả về ngân sách cá nhân',
        $onlyFamilyRows && !$containsPersonal,
        'Trả về ' . count($listAfterPersonal) . ' bản ghi, tất cả family_id đúng nhóm: '
            . ($onlyFamilyRows ? 'có' : 'không')
    );
} catch (Throwable $e) {
    addResult('Kịch bản 1-3 - Exception', false, 'Lỗi thực thi: ' . $e->getMessage());
} finally {
    // -------------------------------------------------------------------------
    // Kịch bản 4: Dọn toàn bộ dữ liệu test (kể cả khi lỗi giữa chừng).
    // -------------------------------------------------------------------------
    try {
        // 1) Xóa toàn bộ bản ghi ngân sách test:
        //    - ngân sách của nhóm test (family_id = ?)
        //    - ngân sách cá nhân của 3 tài khoản test (user_id IN (?, ?, ?))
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
        $checkUsers->execute([':prefix' => 'test_us17_%']);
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


        $leftover = $leftoverUsers + $leftoverFamilies + $leftoverBudgets;


        addResult(
            'Kịch bản 4 - Dữ liệu test đã được xóa sạch',
            $leftover === 0,
            $leftover === 0
                ? 'Đã xóa ' . $budgetsDeleted . ' ngân sách, ' . $familiesDeleted
                    . ' nhóm, ' . $usersDeleted . ' tài khoản; không còn bản ghi test'
                : 'Còn ' . $leftoverUsers . ' users / ' . $leftoverFamilies
                    . ' families / ' . $leftoverBudgets . ' budgets test'
        );
    } catch (Throwable $e) {
        addResult('Kịch bản 4 - Dọn dữ liệu test', false, 'Không xóa được dữ liệu test: ' . $e->getMessage());
    }
}


/**
 * Tạo một ngân sách cá nhân test (family_id NULL) bằng PreparedStatement.
 *
 * Hàm riêng của test (không thuộc model US16 - chỉ dùng để kiểm tra tách biệt
 * dữ liệu cá nhân / gia đình trong kịch bản 3).
 *
 * @param PDO   $pdo        Kết nối PDO.
 * @param int   $userId     id người dùng sở hữu.
 * @param int   $categoryId id danh mục chi tiêu.
 * @param float $amountLimit Hạn mức.
 * @param int   $month      Tháng.
 * @param int   $year       Năm.
 * @return bool true nếu tạo thành công.
 */
function createPersonalBudgetForTest($pdo, $userId, $categoryId, $amountLimit, $month, $year): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO budgets (user_id, family_id, category_id, amount_limit, month, year)
         VALUES (:user_id, NULL, :category_id, :amount_limit, :month, :year)'
    );
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':amount_limit', (float) $amountLimit, PDO::PARAM_STR);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);


    return $stmt->execute();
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
    <title>US17-04 - Kiểm thử ngân sách gia đình</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <h1 class="h4 mb-3">US17-04 - Kiểm thử tự động chức năng tạo ngân sách gia đình</h1>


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
