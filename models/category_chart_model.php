<?php


/**
 * Model: Thống kê chi tiêu theo danh mục cho biểu đồ (US21-06)
 *
 * File này chỉ chứa 3 hàm truy vấn PDO thống kê giao dịch CHI TIÊU
 * (type = 'expense') theo danh mục:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không chức năng báo cáo tháng (US22), không tổng thu/chi/số dư (US20).
 * - Dùng Prepared Statement; KHÔNG tái sử dụng trùng tên placeholder trong cùng
 *   một câu SQL (tương thích khi tắt emulate prepares).
 *
 * Cột đã đối chiếu database.sql:
 * - transactions: id, user_id, family_id, category_id, type, amount, note,
 *                 transaction_date DATE, created_at
 * - categories: id, user_id, name, type
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role, joined_at
 *
 * Không trùng tên hàm với:
 * - finance_summary_model.php : getSummaryFamilyMembershipByUser(),
 *                               getPersonalTransactionsForSummary(), ...
 * - budget_alert_model.php    : getAlertFamilyMembershipByUser(), ...
 * - budget_tracking_model.php : getTrackingFamilyMembershipByUser(), ...
 * - category_model.php        : các hàm quản lý danh mục (CRUD).
 */


/**
 * Lấy thông tin nhóm gia đình hiện tại của người dùng (cho biểu đồ).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['family_id','role','family_name','created_by'] nếu đã
 *         thuộc nhóm; false nếu chưa.
 */
function getChartFamilyMembershipByUser($pdo, $userId)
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
 * Tổng chi tiêu CÁ NHÂN theo từng danh mục trong kỳ tháng/năm (cho biểu đồ).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @param int $month  Tháng giao dịch (1-12).
 * @param int $year   Năm giao dịch.
 * @return array Mảng dòng chuẩn hóa: ['category_id' => int,
 *         'category_name' => string, 'total_amount' => float,
 *         'transaction_count' => int], sắp xếp giảm dần theo tổng tiền.
 */
function getPersonalExpenseTotalsByCategory($pdo, $userId, $month, $year)
{
    $sql = 'SELECT t.category_id, c.name AS category_name,
                   COALESCE(SUM(t.amount), 0) AS total_amount,
                   COUNT(t.id) AS transaction_count
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.user_id = :user_id
              AND t.family_id IS NULL
              AND t.type = \'expense\'
              AND MONTH(t.transaction_date) = :txn_month
              AND YEAR(t.transaction_date) = :txn_year
            GROUP BY t.category_id, c.name
            ORDER BY total_amount DESC, c.name ASC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    $result = [];
    if ($rows === false) {
        return $result;
    }


    foreach ($rows as $row) {
        $result[] = [
            'category_id' => (int) ($row['category_id'] ?? 0),
            'category_name' => (string) ($row['category_name'] ?? ''),
            'total_amount' => (float) ($row['total_amount'] ?? 0),
            'transaction_count' => (int) ($row['transaction_count'] ?? 0),
        ];
    }


    return $result;
}


/**
 * Tổng chi tiêu của NHÓM GIA ĐÌNH theo từng danh mục trong kỳ (cho biểu đồ).
 *
 * Phạm vi nhóm gồm:
 * - giao dịch gắn family_id = :family_id
 * - giao dịch cá nhân (family_id IS NULL) của các thành viên trong nhóm
 *   (user_id IN (SELECT ... fm.family_id = :member_family_id)).
 * Dùng 2 placeholder riêng biệt để không trùng tên trong cùng câu SQL.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $month    Tháng giao dịch (1-12).
 * @param int $year     Năm giao dịch.
 * @return array Mảng dòng chuẩn hóa (giống hàm cá nhân), sắp xếp giảm dần
 *               theo tổng tiền.
 */
function getFamilyExpenseTotalsByCategory($pdo, $familyId, $month, $year)
{
    $sql = 'SELECT t.category_id, c.name AS category_name,
                   COALESCE(SUM(t.amount), 0) AS total_amount,
                   COUNT(t.id) AS transaction_count
            FROM transactions t
            INNER JOIN categories c ON t.category_id = c.id
            WHERE t.type = \'expense\'
              AND MONTH(t.transaction_date) = :txn_month
              AND YEAR(t.transaction_date) = :txn_year
              AND (t.family_id = :family_id
                   OR (t.family_id IS NULL
                       AND t.user_id IN (SELECT fm.user_id
                                         FROM family_members fm
                                         WHERE fm.family_id = :member_family_id)))
            GROUP BY t.category_id, c.name
            ORDER BY total_amount DESC, c.name ASC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':member_family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':txn_month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':txn_year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    $result = [];
    if ($rows === false) {
        return $result;
    }


    foreach ($rows as $row) {
        $result[] = [
            'category_id' => (int) ($row['category_id'] ?? 0),
            'category_name' => (string) ($row['category_name'] ?? ''),
            'total_amount' => (float) ($row['total_amount'] ?? 0),
            'transaction_count' => (int) ($row['transaction_count'] ?? 0),
        ];
    }


    return $result;
}
