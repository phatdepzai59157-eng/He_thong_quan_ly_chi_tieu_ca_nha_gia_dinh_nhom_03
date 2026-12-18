<?php


/**
 * Validator: Logic phân quyền Owner và Member (US15-03)
 *
 * File này chỉ chứa 4 hàm xử lý logic phân quyền:
 * - Không có mã HTML giao diện.
 * - Không truy vấn database.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_family_create.php : validateFamilyName(), validateFamilyCreateRule()
 * - val_family_access.php : validateFamilyIdParam(), validateFamilyMemberAccess()
 * - val_family_leave.php  : validateFamilyLeaveCondition(), validateLeaveConfirmation()
 * - val_family_invite.php : validateInviteCodeFormat(), validateInviteCodeExpiry(),
 *                           validateGenerateInvitePermission(), validateJoinFamilyCondition()
 */


/**
 * Kiểm tra người dùng có phải chủ nhóm (Owner) hay không.
 *
 * Owner = người sáng lập (user_id === created_by) hoặc có vai trò admin.
 *
 * @param mixed $membership Thông tin nhóm hiện tại (mảng hoặc false/rỗng).
 * @return bool true nếu là chủ nhóm; ngược lại false.
 */
function isFamilyOwnerRole($membership): bool
{
    if (!is_array($membership) || (int) ($membership['family_id'] ?? 0) <= 0) {
        return false;
    }


    $isCreator = ((int) ($membership['user_id'] ?? 0) === (int) ($membership['created_by'] ?? -1));
    $isAdmin = (($membership['role'] ?? '') === 'admin');


    return ($isCreator || $isAdmin);
}


/**
 * Liệt kê các thao tác được phép theo vai trò.
 *
 * @param mixed $membership Thông tin nhóm hiện tại (mảng hoặc false/rỗng).
 * @return array<string,string> Mảng [key => nhãn hiển thị]; rỗng nếu chưa có nhóm.
 */
function getAllowedActionsByRole($membership): array
{
    // Chưa thuộc nhóm gia đình nào -> không có thao tác nào.
    if (!is_array($membership) || empty($membership['family_id'])) {
        return [];
    }


    if (isFamilyOwnerRole($membership) === true) {
        return [
            'view_members' => 'Xem danh sách thành viên',
            'manage_invite' => 'Quản lý và tạo lại mã mời',
            'manage_permissions' => 'Phân quyền vai trò thành viên',
            'manage_family_budget' => 'Quản lý ngân sách gia đình',
        ];
    }


    // Thành viên thường.
    return [
        'view_members' => 'Xem danh sách thành viên',
        'leave_family' => 'Rời khỏi nhóm gia đình',
    ];
}


/**
 * Kiểm tra một chức năng có nằm trong danh sách được phép của vai trò không.
 *
 * @param mixed  $membership Thông tin nhóm hiện tại (mảng hoặc false/rỗng).
 * @param string $action     Khóa chức năng (vd: 'manage_permissions').
 * @return bool true nếu được phép; ngược lại false.
 */
function canUserPerformFamilyAction($membership, $action): bool
{
    $allowedActions = getAllowedActionsByRole($membership);


    return array_key_exists((string) $action, $allowedActions);
}


/**
 * Kiểm tra điều kiện cập nhật vai trò của một thành viên.
 *
 * @param mixed $actorMembership Thông tin người thực hiện (mảng hoặc false).
 * @param mixed $targetMember    Thông tin thành viên mục tiêu (mảng hoặc false).
 * @param string $newRole        Vai trò mới cần áp dụng.
 * @return string Chuỗi lỗi nếu không hợp lệ; "" nếu hợp lệ hoàn toàn.
 */
function validateMemberRoleUpdate($actorMembership, $targetMember, $newRole): string
{
    // Người thực hiện chưa thuộc nhóm gia đình nào.
    if (!is_array($actorMembership) || empty($actorMembership['family_id'])) {
        return 'Bạn chưa tham gia nhóm gia đình nào';
    }


    // Chỉ chủ nhóm (Owner) mới được phân quyền.
    if (!isFamilyOwnerRole($actorMembership)) {
        return 'Chỉ chủ nhóm (Owner) mới có quyền phân quyền thành viên';
    }


    // Thành viên mục tiêu phải tồn tại và thuộc đúng nhóm của người thực hiện.
    if (!is_array($targetMember)
        || empty($targetMember['user_id'])
        || (int) ($targetMember['family_id'] ?? 0) !== (int) $actorMembership['family_id']
    ) {
        return 'Thành viên không tồn tại trong nhóm gia đình của bạn';
    }


    // Không hạ quyền người sáng lập nhóm.
    if ((int) $targetMember['user_id'] === (int) ($targetMember['created_by'] ?? -1)) {
        return 'Không thể thay đổi vai trò của chủ nhóm sáng lập (Owner)';
    }


    // Không tự đổi vai trò của chính mình.
    if ((int) $targetMember['user_id'] === (int) ($actorMembership['user_id'] ?? 0)) {
        return 'Bạn không thể tự thay đổi vai trò của chính mình';
    }


    // Vai trò chỉ nhận 'admin' hoặc 'member'.
    if (!in_array($newRole, ['admin', 'member'], true)) {
        return 'Vai trò được chọn không hợp lệ';
    }


    // Đã ở vai trò này rồi thì không cần cập nhật.
    if (($targetMember['role'] ?? '') === $newRole) {
        return 'Thành viên hiện đã ở vai trò này';
    }


    return '';
}
