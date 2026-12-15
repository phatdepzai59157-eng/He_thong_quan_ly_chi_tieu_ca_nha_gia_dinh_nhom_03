<?php


/**
 * Validator điều kiện và quyền rời nhóm gia đình (US14-03)
 *
 * Quy ước:
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa 2 hàm kiểm tra điều kiện rời nhóm, không có HTML
 * và không truy vấn database.
 *
 * Phụ thuộc (chỉ về mặt kiểu dữ liệu, không require ở đây):
 * - $membership là kết quả của getCurrentFamilyMembership()
 *   (models/family_leave_model.php): mảng nếu đã thuộc nhóm, false nếu chưa.
 */


/**
 * Kiểm tra điều kiện và quyền rời nhóm gia đình.
 *
 * - Chưa có nhóm -> lỗi.
 * - Trưởng nhóm (Owner: created_by) hoặc vai trò admin -> không được rời trực tiếp.
 *
 * @param array|false $membership Kết quả getCurrentFamilyMembership()
 *                               (mảng nếu đã thuộc nhóm, false nếu chưa).
 * @param int         $userId     id người dùng đang đăng nhập.
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateFamilyLeaveCondition($membership, int $userId): string
{
    // 1. Người dùng phải thuộc một nhóm gia đình hợp lệ.
    if (!is_array($membership) || $membership === []
        || (int) ($membership['family_id'] ?? 0) < 1) {
        return 'Bạn hiện chưa tham gia nhóm gia đình nào';
    }


    // 2. Trưởng nhóm (Owner) hoặc admin không được rời nhóm trực tiếp.
    if ((int) ($membership['created_by'] ?? 0) === $userId
        || ($membership['role'] ?? '') === 'admin') {
        return 'Trưởng nhóm (Owner) không thể rời khỏi nhóm gia đình trực tiếp';
    }


    return '';
}


/**
 * Kiểm tra cờ xác nhận rời khỏi nhóm (confirm = '1').
 *
 * @param mixed $confirmFlag Giá trị xác nhận nhận từ POST.
 * @return string Chuỗi lỗi tiếng Việt nếu chưa xác nhận; chuỗi rỗng "" nếu hợp lệ.
 */
function validateLeaveConfirmation($confirmFlag): string
{
    if (trim((string) $confirmFlag) !== '1') {
        return 'Vui lòng xác nhận rời khỏi nhóm gia đình';
    }


    return '';
}
