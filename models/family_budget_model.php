<?php


/**
 * Model: Ngân sách gia đình (US17-06)
 *
 * File này chỉ chứa 6 hàm truy vấn PDO cho việc LƯU và LỌC ngân sách gia đình:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Luôn gắn và lọc theo family_id (NOT NULL) để tách biệt hoàn toàn với
 *   ngân sách cá nhân (US16 - family_id IS NULL).
 *   (Theo dõi tiến độ chi tiêu US18 và cảnh báo vượt ngân sách US19
 *    KHÔNG được viết trong file này.)
 *
 * Cột đã đối chiếu database.sql:
 * - budgets: id, user_id, family_id, category_id, amount_limit DECIMAL(15,2),
 *            month, year, created_at (bảng KHÔNG có cột name/note)
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 * - categories: id, user_id (NULL = danh mục hệ thống), name, type ENUM(...)
 * - users: id, full_name, email, password, created_at
 *
 * Không trùng tên hàm với:
 * - personal_budget_model.php : getPersonalBudgetExpenseCategories(),
 *                               isValidPersonalBudgetCategory(),
 *                               getPersonalBudgetsByUser(), ...
 * - family_permission_model.php: getPermissionMembershipByUser(),
 *                               getFamilyMembersForPermissions(), ...
 * - family_create_model.php    : isUserInFamily(), createFamilyWithAdmin()
 * - expense_model.php          : getExpenseCategories(), isValidExpenseCategory()
 */


/**
 * Lấy thông tin nhóm gia đình và vai trò của người dùng.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['membership_id','family_id','user_id','role',
 *         'family_name','created_by'] nếu đã thuộc nhóm; false nếu chưa.
 */
function getFamilyBudgetMembershipByUser($pdo, $userId)
{
    $sql = 'SELECT fm.id AS membership_id, fm.family_id, fm.user_id, fm.role,
                   f.name AS family_name, f.created_by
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
 * Lấy danh mục chi tiêu hợp lệ để chọn làm danh mục ngân sách gia đình.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng (danh mục cá nhân của người này + hệ thống).
 * @return array Danh mục chi tiêu (id, name) sắp xếp theo id ASC.
 */
function getFamilyBudgetExpenseCategories($pdo, $userId)
{
    $sql = 'SELECT id, name
            FROM categories
            WHERE type = \'expense\'
              AND (user_id IS NULL OR user_id = :user_id)
            ORDER BY id ASC';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Kiểm tra một danh mục có hợp lệ làm danh mục ngân sách gia đình không.
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $categoryId id danh mục cần kiểm tra.
 * @param int $userId     id người dùng.
 * @return bool true nếu danh mục tồn tại và là danh mục chi tiêu hợp lệ.
 */
function isValidFamilyBudgetCategory($pdo, $categoryId, $userId)
{
    $sql = 'SELECT id
            FROM categories
            WHERE id = :category_id
              AND type = \'expense\'
              AND (user_id IS NULL OR user_id = :user_id)
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    return ($stmt->fetch() !== false);
}


/**
 * Lấy danh sách ngân sách của một nhóm gia đình (kèm tên danh mục + người tạo).
 *
 * @param PDO      $pdo      Kết nối PDO.
 * @param int      $familyId id nhóm gia đình.
 * @param int|null $month    Tháng lọc (bỏ qua nếu null hoặc <= 0).
 * @param int|null $year     Năm lọc (bỏ qua nếu null hoặc <= 0).
 * @return array Danh sách ngân sách gia đình.
 */
function getFamilyBudgetsByFamilyId($pdo, $familyId, $month = null, $year = null)
{
    $sql = 'SELECT b.id, b.user_id, b.family_id, b.category_id, b.amount_limit,
                   b.month, b.year, b.created_at,
                   c.name AS category_name, u.full_name AS created_by_name
            FROM budgets b
            INNER JOIN categories c ON b.category_id = c.id
            INNER JOIN users u ON b.user_id = u.id
            WHERE b.family_id = :family_id';


    $params = [':family_id' => (int) $familyId];


    if ($month !== null && (int) $month > 0) {
        $sql .= ' AND b.month = :month';
        $params[':month'] = (int) $month;
    }


    if ($year !== null && (int) $year > 0) {
        $sql .= ' AND b.year = :year';
        $params[':year'] = (int) $year;
    }


    $sql .= ' ORDER BY b.year DESC, b.month DESC, c.name ASC, b.id DESC';


    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Tìm ngân sách gia đình theo danh mục + tháng + năm (chống trùng).
 *
 * @param PDO $pdo        Kết nối PDO.
 * @param int $familyId   id nhóm gia đình.
 * @param int $categoryId id danh mục chi tiêu.
 * @param int $month      Tháng áp dụng.
 * @param int $year       Năm áp dụng.
 * @return array|Mảng thông tin ngân sách nếu tồn tại; false nếu chưa có.
 */
function findFamilyBudgetByCategoryPeriod($pdo, $familyId, $categoryId, $month, $year)
{
    $sql = 'SELECT id, user_id, family_id, category_id, amount_limit, month, year, created_at
            FROM budgets
            WHERE family_id = :family_id
              AND category_id = :category_id
              AND month = :month
              AND year = :year
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Tạo mới một ngân sách gia đình (family_id NOT NULL).
 *
 * @param PDO   $pdo         Kết nối PDO.
 * @param int   $userId      id người dùng tạo (thành viên trong nhóm).
 * @param int   $familyId    id nhóm gia đình.
 * @param int   $categoryId  id danh mục chi tiêu.
 * @param float $amountLimit Hạn mức ngân sách (> 0).
 * @param int   $month       Tháng áp dụng (1-12).
 * @param int   $year        Năm áp dụng.
 * @return bool true nếu thêm thành công; ngược lại false.
 */
function createFamilyBudget($pdo, $userId, $familyId, $categoryId, $amountLimit, $month, $year)
{
    $sql = 'INSERT INTO budgets (user_id, family_id, category_id, amount_limit, month, year)
            VALUES (:user_id, :family_id, :category_id, :amount_limit, :month, :year)';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':category_id', (int) $categoryId, PDO::PARAM_INT);
    $stmt->bindValue(':amount_limit', (float) $amountLimit, PDO::PARAM_STR);
    $stmt->bindValue(':month', (int) $month, PDO::PARAM_INT);
    $stmt->bindValue(':year', (int) $year, PDO::PARAM_INT);


<<<<<<< Updated upstream
    return $stmt->execute();
}
=======
    return $stmt->execute();}
>>>>>>> Stashed changes
