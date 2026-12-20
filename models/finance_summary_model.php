<?php


/**
 * Model: Thống kê tổng quan tài chính (US20-06)
 *
 * File này chỉ chứa 5 hàm truy vấn PDO lấy giao dịch + tổng hợp
 * thu/chi/số dư cho Dashboard tổng quan:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không chức năng cảnh báo ngân sách (US19), không biểu đồ danh mục (US21),
 *   không báo cáo tháng chi tiết (US22).
 * - Dùng Prepared Statement; KHÔNG tái sử dụng trùng tên placeholder trong cùng
 *   một câu SQL (tương thích khi tắt emulate prepares).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date DATE, created_at
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role, joined_at
 *
 * Không trùng tên hàm với:
 * - budget_alert_model.php : getAlertFamilyMembershipByUser(),
 *                            getPersonalBudgetsForAlerts(), ...
 * - budget_tracking_model.php : getTrackingFamilyMembershipByUser(), ...
 * - transaction_list_model.php / transaction_search_model.php : hàm liệt kê giao dịch khác.
 * - income_model.php / expense_model.php : getIncomeCategories(), createIncomeTransaction(), ...
 */


/**
 * Lấy thông tin nhóm gia đình hiện tại của người dùng (cho thống kê).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['family_id','role','family_name','created_by'] nếu đã
 *         thuộc nhóm; false nếu chưa.
 */
function getSummaryFamilyMembershipByUser($pdo, $userId)
{
    $sql = 'SELECT fm.family_id, fm.role, f.name AS family_name, f.created_by
            FROM family_members fm
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.user_id = :user_id
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Lấy danh sách giao dịch CÁ NHÂN theo kỳ thời gian (cho thống kê).
 *
 * Kỳ thời gian:
 * - 'month' : theo tháng + năm ($month, $year).
 * - 'year'  : theo năm ($year).
 * - 'all'   : toàn bộ thời gian.
 *
 * @param PDO       $pdo    Kết nối PDO.
 * @param int       $userId id người dùng.
 * @param string    $period Kỳ thời gian: 'month' | 'year' | 'all'.
 * @param int|null  $month  Tháng (bắt buộc khi $period = 'month').
 * @param int|null  $year   Năm (bắt buộc khi $period = 'month' hoặc 'year').
 * @return array Danh sách giao dịch (id, type, amount, transaction_date),
 *               sắp xếp mới nhất trước.
 */
function getPersonalTransactionsForSummary($pdo, $userId, $period = 'month', $month = null, $year = null)
{
    $sql = 'SELECT id, type, amount, transaction_date
            FROM transactions
            WHERE user_id = :user_id
              AND family_id IS NULL';


    if ($period === 'month') {
        $sql .= ' AND MONTH(transaction_date) = :txn_month
                  AND YEAR(transaction_date) = :txn_year';
    } elseif ($period === 'year') {
        $sql .= ' AND YEAR(transaction_date) = :txn_year';
    }


    $sql .= ' ORDER BY transaction_date DESC, id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    if ($period === 'month') {
        $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    } elseif ($period === 'year') {
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    }
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Lấy danh sách giao dịch của NHÓM GIA ĐÌNH theo kỳ thời gian (cho thống kê).
 *
 * Phạm vi nhóm gồm:
 * - giao dịch gắn family_id = :family_id
 * - giao dịch cá nhân (family_id IS NULL) của các thành viên trong nhóm
 *   (user_id IN (SELECT ... fm.family_id = :member_family_id)).
 * Dùng 2 placeholder riêng biệt để không trùng tên trong cùng câu SQL.
 *
 * @param PDO      $pdo      Kết nối PDO.
 * @param int      $familyId id nhóm gia đình.
 * @param string   $period   Kỳ thời gian: 'month' | 'year' | 'all'.
 * @param int|null $month    Tháng (bắt buộc khi $period = 'month').
 * @param int|null $year     Năm (bắt buộc khi $period = 'month' hoặc 'year').
 * @return array Danh sách giao dịch, sắp xếp mới nhất trước.
 */
function getFamilyTransactionsForSummary($pdo, $familyId, $period = 'month', $month = null, $year = null)
{
    $sql = 'SELECT t.id, t.type, t.amount, t.transaction_date
            FROM transactions t
            WHERE (t.family_id = :family_id
                   OR (t.family_id IS NULL
                       AND t.user_id IN (SELECT fm.user_id
                                         FROM family_members fm
                                         WHERE fm.family_id = :member_family_id)))';


    if ($period === 'month') {
        $sql .= ' AND MONTH(t.transaction_date) = :txn_month
                  AND YEAR(t.transaction_date) = :txn_year';
    } elseif ($period === 'year') {
        $sql .= ' AND YEAR(t.transaction_date) = :txn_year';
    }


    $sql .= ' ORDER BY t.transaction_date DESC, t.id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    if ($period === 'month') {
        $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    } elseif ($period === 'year') {
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    }
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Tổng hợp thu/chi + số giao dịch CÁ NHÂN theo kỳ (tính trực tiếp bằng SQL).
 *
 * @param PDO      $pdo    Kết nối PDO.
 * @param int      $userId id người dùng.
 * @param string   $period Kỳ thời gian: 'month' | 'year' | 'all'.
 * @param int|null $month  Tháng (bắt buộc khi $period = 'month').
 * @param int|null $year   Năm (bắt buộc khi $period = 'month' hoặc 'year').
 * @return array{total_income: float, total_expense: float, income_count: int,
 *         expense_count: int, transaction_count: int}
 */
function getPersonalSummaryTotalsFromSql($pdo, $userId, $period = 'month', $month = null, $year = null)
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
                   COALESCE(SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END), 0) AS income_count,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END), 0) AS expense_count,
                   COUNT(*) AS transaction_count
            FROM transactions
            WHERE user_id = :user_id
              AND family_id IS NULL";


    if ($period === 'month') {
        $sql .= ' AND MONTH(transaction_date) = :txn_month
                  AND YEAR(transaction_date) = :txn_year';
    } elseif ($period === 'year') {
        $sql .= ' AND YEAR(transaction_date) = :txn_year';
    }


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    if ($period === 'month') {
        $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    } elseif ($period === 'year') {
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    }
    $stmt->execute();


    $row = $stmt->fetch();
    if ($row === false) {
        $row = [];
    }


    return [
        'total_income' => (float) ($row['total_income'] ?? 0),
        'total_expense' => (float) ($row['total_expense'] ?? 0),
        'income_count' => (int) ($row['income_count'] ?? 0),
        'expense_count' => (int) ($row['expense_count'] ?? 0),
        'transaction_count' => (int) ($row['transaction_count'] ?? 0),
    ];
}


/**
 * Tổng hợp thu/chi + số giao dịch của NHÓM GIA ĐÌNH theo kỳ (bằng SQL).
 *
 * Phạm vi nhóm giống getFamilyTransactionsForSummary():
 * giao dịch family_id = :family_id + giao dịch cá nhân của thành viên
 * (user_id IN (... fm.family_id = :member_family_id)).
 *
 * @param PDO      $pdo      Kết nối PDO.
 * @param int      $familyId id nhóm gia đình.
 * @param string   $period   Kỳ thời gian: 'month' | 'year' | 'all'.
 * @param int|null $month    Tháng (bắt buộc khi $period = 'month').
 * @param int|null $year     Năm (bắt buộc khi $period = 'month' hoặc 'year').
 * @return array{total_income: float, total_expense: float, income_count: int,
 *         expense_count: int, transaction_count: int}
 */
function getFamilySummaryTotalsFromSql($pdo, $familyId, $period = 'month', $month = null, $year = null)
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) AS total_income,
                   COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) AS total_expense,
                   COALESCE(SUM(CASE WHEN t.type = 'income' THEN 1 ELSE 0 END), 0) AS income_count,
                   COALESCE(SUM(CASE WHEN t.type = 'expense' THEN 1 ELSE 0 END), 0) AS expense_count,
                   COUNT(*) AS transaction_count
            FROM transactions t
            WHERE (t.family_id = :family_id
                   OR (t.family_id IS NULL
                       AND t.user_id IN (SELECT fm.user_id
                                         FROM family_members fm
                                         WHERE fm.family_id = :member_family_id)))";


    if ($period === 'month') {
        $sql .= ' AND MONTH(t.transaction_date) = :txn_month
                  AND YEAR(t.transaction_date) = :txn_year';
    } elseif ($period === 'year') {
        $sql .= ' AND YEAR(t.transaction_date) = :txn_year';
    }


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    if ($period === 'month') {
        $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    } elseif ($period === 'year') {
        $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    }
    $stmt->execute();


    $row = $stmt->fetch();
    if ($row === false) {
        $row = [];
    }


    return [
        'total_income' => (float) ($row['total_income'] ?? 0),
        'total_expense' => (float) ($row['total_expense'] ?? 0),
        'income_count' => (int) ($row['income_count'] ?? 0),
        'expense_count' => (int) ($row['expense_count'] ?? 0),
        'transaction_count' => (int) ($row['transaction_count'] ?? 0),
    ];
}
