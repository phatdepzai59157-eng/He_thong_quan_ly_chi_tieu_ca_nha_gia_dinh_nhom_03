<?php


/**
 * Model: Gia đình - Truy vấn danh sách thành viên (US13-06)
 *
 * File này chỉ chứa 3 hàm truy vấn PDO:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST.
 * - Không mời thành viên (US12), không rời nhóm (US14), không đổi quyền (US15).
 *
 * Cột đã đối chiếu database.sql:
 * - users: id, full_name, email, password, created_at
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 *   (UNIQUE KEY unique_family_user (family_id, user_id))
 */


/**
 * Lấy thông tin thành viên + nhóm gia đình hiện tại của một người dùng.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng thông tin thành viên và nhóm (membership_id, family_id,
 *               user_id, role, joined_at, family_name, invite_code,
 *               created_by, created_at); false nếu chưa thuộc nhóm nào.
 */
function getFamilyMembershipByUser(PDO $pdo, int $userId)
{
    $sql = 'SELECT fm.id AS membership_id, fm.family_id, fm.user_id, fm.role, fm.joined_at,
                   f.name AS family_name, f.invite_code, f.created_by, f.created_at
            FROM family_members fm
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.user_id = :user_id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        $row = $stmt->fetch();
        return ($row !== false) ? $row : false;
    } catch (PDOException $e) {
        error_log('getFamilyMembershipByUser: ' . $e->getMessage());
        return false;
    }
}


/**
 * Lấy thông tin một nhóm gia đình theo id.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @return array|Mảng thông tin nhóm (id, name, invite_code, created_by,
 *               created_at); false nếu không tồn tại.
 */
function getFamilyById(PDO $pdo, int $familyId)
{
    $sql = 'SELECT id, name, invite_code, created_by, created_at
            FROM families
            WHERE id = :family_id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':family_id', $familyId, PDO::PARAM_INT);
        $stmt->execute();


        $row = $stmt->fetch();
        return ($row !== false) ? $row : false;
    } catch (PDOException $e) {
        error_log('getFamilyById: ' . $e->getMessage());
        return false;
    }
}


/**
 * Lấy danh sách thành viên trong một nhóm gia đình (Owner xếp lên đầu).
 *
 * Thứ tự: người tạo nhóm (created_by) trước, rồi vai trò admin,
 * rồi theo thời điểm joined_at tăng dần, cuối cùng là id tăng dần.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @return array Danh sách thành viên (id, family_id, user_id, role, joined_at,
 *               full_name, email, created_by); mảng rỗng nếu không có thành viên.
 */
function getFamilyMembersByFamilyId(PDO $pdo, int $familyId): array
{
    $sql = 'SELECT fm.id, fm.family_id, fm.user_id, fm.role, fm.joined_at,
                   u.full_name, u.email, f.created_by
            FROM family_members fm
            INNER JOIN users u ON fm.user_id = u.id
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.family_id = :family_id
            ORDER BY (fm.user_id = f.created_by) DESC,
                     (fm.role = \'admin\') DESC,
                     fm.joined_at ASC,
                     fm.id ASC';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':family_id', $familyId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('getFamilyMembersByFamilyId: ' . $e->getMessage());
        return [];
    }
}
