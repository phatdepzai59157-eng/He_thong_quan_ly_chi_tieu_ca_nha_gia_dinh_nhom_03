<?php


/**
 * Model: Báo cáo thu chi hàng tháng (US22-06)
 *
 * File này chỉ chứa 5 hàm truy vấn PDO tổng hợp dữ liệu giao dịch theo tháng:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không chức năng xuất Excel/PDF, không biểu đồ danh mục (US21),
 *   không tổng thu/chi/số dư dashboard (US20), không cảnh báo (US19).
 * - Dùng Prepared Statement; KHÔNG tái sử dụng trùng tên placeholder trong cùng
 *   một câu SQL (tương thích khi tắt emulate prepares).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date DATE, created_at
 * - categories: id, user_id, name, type
 * - users: id, full_name, email, password, created_at
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role, joined_at
 *
 * Không trùng tên hàm với:
 * - finance_summary_model.php : getSummaryFamilyMembershipByUser(),
 *                               getPersonalSummaryTotalsFromSql(), ...
 * - category_chart_model.php  : getChartFamilyMembershipByUser(),
 *                               getPersonalExpenseTotalsByCategory(), ...
 * - budget_alert_model.php    : getAlertFamilyMembershipByUser(), ...
 */


/**
 * Lấy thông tin nhóm gia đình hiện tại của người dùng (cho báo cáo tháng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['family_id','role','family_name','created_by'] nếu đã
 *         thuộc nhóm; false nếu chưa.
 */
function getMonthlyReportFamilyMembershipByUser($pdo, $userId)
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
 * Tổng hợp thu/chi CÁ NHÂN của một tháng (cho báo cáo tháng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @param int $month  Tháng (1-12).
 * @param int $year   Năm.
 * @return array{total_income: float, total_expense: float, income_count: int,
 *         expense_count: int, transaction_count: int}
 */
function getPersonalMonthlyReportTotals($pdo, $userId, $month, $year)
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
                   COALESCE(SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END), 0) AS income_count,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END), 0) AS expense_count,
                   COUNT(*) AS transaction_count
            FROM transactions
            WHERE user_id = :user_id
              AND family_id IS NULL
              AND MONTH(transaction_date) = :txn_month
              AND YEAR(transaction_date) = :txn_year";


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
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
 * Tổng hợp thu/chi của NHÓM GIA ĐÌNH trong một tháng (cho báo cáo tháng).
 *
 * Phạm vi nhóm gồm giao dịch family_id = :family_id + giao dịch cá nhân
 * (family_id IS NULL) của thành viên (user_id IN (... fm.family_id =
 * :member_family_id)). Dùng 2 placeholder riêng biệt để không trùng tên.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $month    Tháng (1-12).
 * @param int $year     Năm.
 * @return array{total_income: float, total_expense: float, income_count: int,
 *         expense_count: int, transaction_count: int}
 */
function getFamilyMonthlyReportTotals($pdo, $familyId, $month, $year)
{
    $sql = "SELECT COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense,
                   COALESCE(SUM(CASE WHEN type = 'income' THEN 1 ELSE 0 END), 0) AS income_count,
                   COALESCE(SUM(CASE WHEN type = 'expense' THEN 1 ELSE 0 END), 0) AS expense_count,
                   COUNT(*) AS transaction_count
            FROM transactions
            WHERE (family_id = :family_id
                   OR (family_id IS NULL
                       AND user_id IN (SELECT fm.user_id
                                       FROM family_members fm
                                       WHERE fm.family_id = :member_family_id)))
              AND MONTH(transaction_date) = :txn_month
              AND YEAR(transaction_date) = :txn_year";


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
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
 * Các khoản chi tiêu lớn nhất trong tháng CÁ NHÂN (cho báo cáo tháng).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @param int $month  Tháng (1-12).
 * @param int $year   Năm.
 * @param int $limit  Số dòng (giới hạn 1-50, mặc định 5).
 * @return array Mảng dòng chuẩn hóa: ['id' => int, 'category_id' => int,
 *         'category_name' => string, 'amount' => float, 'note' => string,
 *         'transaction_date' => string], giảm dần theo số tiền.
 */
function getPersonalTopExpensesByMonth($pdo, $userId, $month, $year, $limit = 5)
{
    $safeLimit = max(1, min(50, (int) $limit));


    $sql = 'SELECT t.id, t.category_id, c.name AS category_name,
                   t.amount, t.note, t.transaction_date
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :user_id
              AND t.family_id IS NULL
              AND t.type = \'expense\'
              AND MONTH(t.transaction_date) = :txn_month
              AND YEAR(t.transaction_date) = :txn_year
            ORDER BY t.amount DESC, t.transaction_date DESC, t.id DESC
            LIMIT :limit';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    $result = [];
    if ($rows === false) {
        return $result;
    }


    foreach ($rows as $row) {
        $result[] = [
            'id' => (int) ($row['id'] ?? 0),
            'category_id' => (int) ($row['category_id'] ?? 0),
            'category_name' => (string) ($row['category_name'] ?? ''),
            'amount' => (float) ($row['amount'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
            'transaction_date' => (string) ($row['transaction_date'] ?? ''),
        ];
    }


    return $result;
}


/**
 * Các khoản chi tiêu lớn nhất trong tháng của NHÓM GIA ĐÌNH (báo cáo tháng).
 *
 * JOIN thêm bảng users để lấy tên người chi (user_name).
 * Phạm vi nhóm: giao dịch family_id = :family_id + giao dịch cá nhân của
 * thành viên (user_id IN (... fm.family_id = :member_family_id)).
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $month    Tháng (1-12).
 * @param int $year     Năm.
 * @param int $limit    Số dòng (giới hạn 1-50, mặc định 5).
 * @return array Mảng dòng chuẩn hóa gồm cả 'user_name' (string),
 *               giảm dần theo số tiền.
 */
function getFamilyTopExpensesByMonth($pdo, $familyId, $month, $year, $limit = 5)
{
    $safeLimit = max(1, min(50, (int) $limit));


    $sql = 'SELECT t.id, t.category_id, c.name AS category_name,
                   t.amount, t.note, t.transaction_date, u.full_name AS user_name
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            INNER JOIN users u ON t.user_id = u.id
            WHERE (t.family_id = :family_id
                   OR (t.family_id IS NULL
                       AND t.user_id IN (SELECT fm.user_id
                                         FROM family_members fm
                                         WHERE fm.family_id = :member_family_id)))
              AND t.type = \'expense\'
              AND MONTH(t.transaction_date) = :txn_month
              AND YEAR(t.transaction_date) = :txn_year
            ORDER BY t.amount DESC, t.transaction_date DESC, t.id DESC
            LIMIT :limit';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    $result = [];
    if ($rows === false) {
        return $result;
    }


    foreach ($rows as $row) {
        $result[] = [
            'id' => (int) ($row['id'] ?? 0),
            'category_id' => (int) ($row['category_id'] ?? 0),
            'category_name' => (string) ($row['category_name'] ?? ''),
            'amount' => (float) ($row['amount'] ?? 0),
            'note' => (string) ($row['note'] ?? ''),
            'transaction_date' => (string) ($row['transaction_date'] ?? ''),
            'user_name' => (string) ($row['user_name'] ?? ''),
        ];
    }


    return $result;
}
