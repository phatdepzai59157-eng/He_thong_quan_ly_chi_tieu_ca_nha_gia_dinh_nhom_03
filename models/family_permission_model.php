<?php


/**
 * Model: Phân quyền thành viên nhóm gia đình (US15-06)
 *
 * File này chỉ chứa 4 hàm truy vấn PDO cho việc LẤY và CẬP NHẬT vai trò:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không mời thành viên (US12), không rời nhóm (US14), không ngân sách (US16-US18).
 *
 * Cột đã đối chiếu database.sql:
 * - users: id, full_name, email, password, created_at
 * - families: id, name, invite_code, created_by, created_at
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 *   (UNIQUE KEY unique_family_user (family_id, user_id), FK ON DELETE CASCADE)
 *
 * Không trùng tên hàm với:
 * - family_member_list_model.php : getFamilyMembershipByUser(), getFamilyById(),
 *                                  getFamilyMembersByFamilyId()
 * - family_leave_model.php       : getCurrentFamilyMembership(), leaveFamilyByUser()
 * - family_invite_model.php      : getInviteFamilyByUser(), addMemberToFamily()
 * - family_create_model.php      : isUserInFamily(), createFamilyWithAdmin()
 */


/**
 * Lấy thông tin vai trò và nhóm gia đình hiện tại của người dùng.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['membership_id','family_id','user_id','role','joined_at',
 *         'family_name','created_by'] nếu đã thuộc nhóm; false nếu chưa.
 */
function getPermissionMembershipByUser($pdo, $userId)
{
    $sql = 'SELECT fm.id AS membership_id, fm.family_id, fm.user_id, fm.role, fm.joined_at,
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
 * Lấy danh sách thành viên trong nhóm (kèm thông tin users và created_by).
 *
 * Sắp xếp: chủ nhóm sáng lập lên đầu, sau đó admin, rồi theo ngày tham gia.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @return array Danh sách thành viên (fm.*, full_name, email, created_by).
 */
function getFamilyMembersForPermissions($pdo, $familyId)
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


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->execute();


    $rows = $stmt->fetchAll();
    return ($rows !== false) ? $rows : [];
}


/**
 * Lấy thông tin một thành viên mục tiêu trong nhóm.
 *
 * @param PDO $pdo          Kết nối PDO.
 * @param int $familyId     id nhóm gia đình.
 * @param int $targetUserId id người dùng cần tra cứu.
 * @return array|Mảng thông tin thành viên (kèm full_name, email, created_by);
 *         false nếu không tồn tại trong nhóm.
 */
function getTargetFamilyMember($pdo, $familyId, $targetUserId)
{
    $sql = 'SELECT fm.id, fm.family_id, fm.user_id, fm.role, fm.joined_at,
                   u.full_name, u.email, f.created_by
            FROM family_members fm
            INNER JOIN users u ON fm.user_id = u.id
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.family_id = :family_id AND fm.user_id = :user_id
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $targetUserId, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Cập nhật vai trò của một thành viên trong nhóm.
 *
 * @param PDO    $pdo          Kết nối PDO.
 * @param int    $familyId     id nhóm gia đình.
 * @param int    $targetUserId id người dùng cần đổi vai trò.
 * @param string $newRole      Vai trò mới, bắt buộc 'admin' hoặc 'member'.
 * @return bool true nếu có bản ghi được cập nhật; false nếu vai trò không hợp lệ
 *              hoặc không đổi được.
 */
function updateMemberRoleInFamily($pdo, $familyId, $targetUserId, $newRole)
{
    // Vai trò chỉ nhận 'admin' hoặc 'member' (strict - theo ENUM trong database.sql).
    if (!in_array($newRole, ['admin', 'member'], true)) {
        return false;
    }


    $sql = 'UPDATE family_members
            SET role = :role
            WHERE family_id = :family_id AND user_id = :user_id';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':role', $newRole, PDO::PARAM_STR);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->bindValue(':user_id', (int) $targetUserId, PDO::PARAM_INT);
    $stmt->execute();


    return $stmt->rowCount() > 0;
}
