<?php


/**
 * Validator quyền truy cập danh sách thành viên gia đình (US13-03)
 *
 * Quy ước:
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa 2 hàm kiểm tra quyền truy cập, không có HTML
 * và không truy vấn database.
 *
 * Phụ thuộc (chỉ về mặt kiểu dữ liệu, không require ở đây):
 * - $membership là kết quả của getFamilyMembershipByUser()
 *   (models/family_member_list_model.php): mảng nếu đã thuộc nhóm, false nếu chưa.
 */


/**
 * Kiểm tra tham số id nhóm gia đình nhận từ URL (GET).
 *
 * - null hoặc chuỗi rỗng '' -> không kiểm tra (trả về "").
 * - Còn lại phải là số nguyên dương > 0.
 *
 * @param mixed $familyId Giá trị id nhóm (chuỗi GET, số hoặc null).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateFamilyIdParam($familyId): string
{
    if ($familyId === null || $familyId === '') {
        return '';
    }


    $intId = filter_var($familyId, FILTER_VALIDATE_INT);
    if ($intId === false || $intId < 1) {
        return 'ID nhóm gia đình không hợp lệ';
    }


    return '';
}


/**
 * Kiểm tra quyền xem danh sách thành viên của một nhóm gia đình.
 *
 * @param array|false $membership        Kết quả getFamilyMembershipByUser()
 *                                       (mảng nếu đã thuộc nhóm, false nếu chưa).
 * @param int         $requestedFamilyId id nhóm muốn xem (0 = không kiểm tra id).
 * @return string Chuỗi lỗi tiếng Việt nếu không có quyền; chuỗi rỗng "" nếu hợp lệ.
 */
function validateFamilyMemberAccess($membership, int $requestedFamilyId = 0): string
{
    // 1. Người dùng phải thuộc một nhóm gia đình hợp lệ.
    if (!is_array($membership) || $membership === []
        || (int) ($membership['family_id'] ?? 0) < 1) {
        return 'Bạn chưa tham gia nhóm gia đình nào nên không thể xem danh sách thành viên';
    }


    // 2. Nếu có id nhóm yêu cầu -> phải trùng với nhóm của người dùng.
    if ($requestedFamilyId > 0
        && (int) $membership['family_id'] !== $requestedFamilyId) {
        return 'Bạn không thuộc nhóm gia đình này nên không có quyền xem danh sách thành viên';
    }


    return '';
}
