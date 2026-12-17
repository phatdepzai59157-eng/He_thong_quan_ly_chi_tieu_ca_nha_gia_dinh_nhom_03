<?php


/**
 * Model: Gia đình - Rời nhóm (US14-06)
 *
 * File này chỉ chứa 3 hàm truy vấn PDO cho việc RỜI NHÓM:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST.
 * - Không tự ý sửa cấu trúc database.sql.
 * - Không phân quyền admin/member (thuộc US15).
 *
 * Cột đã đối chiếu database.sql:
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 *   (UNIQUE KEY unique_family_user (family_id, user_id))
 *
 * Lưu ý: DELETE FROM family_members chỉ gỡ dòng thành viên; dòng families
 * được giữ nguyên (xóa nhóm thuộc chức năng khác).
 */


/**
 * Lấy thông tin thành viên + nhóm gia đình hiện tại của một người dùng.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng thông tin (membership_id, family_id, user_id, role,
 *               joined_at, family_name, invite_code, created_by);
 *               false nếu chưa thuộc nhóm nào.
 */
function getCurrentFamilyMembership(PDO $pdo, int $userId)
{
    $sql = 'SELECT fm.id AS membership_id, fm.family_id, fm.user_id, fm.role, fm.joined_at,
                   f.name AS family_name, f.invite_code, f.created_by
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
        error_log('getCurrentFamilyMembership: ' . $e->getMessage());
        return false;
    }
}


/**
 * Đếm tổng số thành viên hiện có trong một nhóm gia đình.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @return int Số thành viên (0 nếu nhóm không có thành viên).
 */
function countFamilyMembers(PDO $pdo, int $familyId): int
{
    $sql = 'SELECT COUNT(*) FROM family_members WHERE family_id = :family_id';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':family_id', $familyId, PDO::PARAM_INT);
        $stmt->execute();


        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('countFamilyMembers: ' . $e->getMessage());
        return 0;
    }
}


/**
 * Gỡ người dùng khỏi nhóm gia đình (DELETE dòng thành viên).
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $userId   id người dùng rời nhóm.
 * @return bool true nếu xóa được dòng thành viên; false nếu không có dòng nào bị tác động.
 */
function leaveFamilyByUser(PDO $pdo, int $familyId, int $userId): bool
{
    $sql = 'DELETE FROM family_members
            WHERE family_id = :family_id AND user_id = :user_id';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':family_id', $familyId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('leaveFamilyByUser: ' . $e->getMessage());
        return false;
    }
}


