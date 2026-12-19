<?php


/**
 * Validator: Quyền Owner và dữ liệu nghiệp vụ ngân sách gia đình (US17-03)
 *
 * File này chỉ chứa 3 hàm kiểm tra quyền/dữ liệu:
 * - Không có mã HTML giao diện.
 * - Không truy vấn database.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_personal_budget.php : validatePersonalBudgetInput(), validatePersonalBudgetId(),
 *                             validatePersonalBudgetOwnership(), validatePersonalBudgetRule()
 * - val_family_permission.php: isFamilyOwnerRole(), getAllowedActionsByRole(),
 *                             canUserPerformFamilyAction(), validateMemberRoleUpdate()
 * - val_family_create.php / val_family_access.php / val_family_leave.php /
 *   val_family_invite.php    : các validateFamily* khác
 */


/**
 * Kiểm tra quyền Owner (tạo ngân sách gia đình) của người dùng.
 *
 * @param mixed $membership Thông tin nhóm hiện tại (mảng hoặc false/rỗng).
 * @param mixed $userId     id người dùng thực hiện thao tác.
 * @return string Chuỗi lỗi nếu không có quyền; "" nếu hợp lệ.
 */
function validateFamilyBudgetOwnerPermission($membership, $userId): string
{
    // Người dùng chưa thuộc nhóm gia đình nào.
    if (!is_array($membership) || empty($membership['family_id'])) {
        return 'Bạn chưa tham gia nhóm gia đình nào';
    }


    // Thông tin thành viên phải khớp với người dùng đang thao tác.
    if ((int) ($membership['user_id'] ?? 0) !== (int) $userId) {
        return 'Thông tin thành viên nhóm gia đình không hợp lệ';
    }


    // Chỉ chủ nhóm sáng lập (created_by) hoặc admin mới được tạo ngân sách.
    if ((int) ($membership['created_by'] ?? -1) !== (int) $userId
        && ($membership['role'] ?? '') !== 'admin'
    ) {
        return 'Chỉ chủ nhóm (Owner/Admin) mới có quyền tạo ngân sách gia đình';
    }


    return '';
}


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu ngân sách gia đình.
 *
 * @param mixed $categoryId id danh mục chi tiêu.
 * @param mixed $amountLimit Số tiền hạn mức ngân sách.
 * @param mixed $month      Tháng áp dụng.
 * @param mixed $year       Năm áp dụng.
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateFamilyBudgetInput($categoryId, $amountLimit, $month, $year): string
{
    // 1. Danh mục chi tiêu phải là số nguyên > 0.
    if (filter_var($categoryId, FILTER_VALIDATE_INT) === false
        || (int) $categoryId <= 0
    ) {
        return 'Vui lòng chọn danh mục chi tiêu hợp lệ';
    }


    // 2. Số tiền ngân sách phải là số > 0 và không vượt DECIMAL(15,2).
    if (!is_numeric($amountLimit) || (float) $amountLimit <= 0) {
        return 'Số tiền ngân sách gia đình phải lớn hơn 0';
    }
    if ((float) $amountLimit > 9999999999999.99) {
        return 'Số tiền ngân sách vượt quá giới hạn cho phép';
    }


    // 3. Tháng phải từ 1 đến 12.
    if (filter_var($month, FILTER_VALIDATE_INT) === false
        || (int) $month < 1
        || (int) $month > 12
    ) {
        return 'Tháng áp dụng phải từ 1 đến 12';
    }


    // 4. Năm phải từ 2000 đến 2100.
    if (filter_var($year, FILTER_VALIDATE_INT) === false
        || (int) $year < 2000
        || (int) $year > 2100
    ) {
        return 'Năm áp dụng phải từ 2000 đến 2100';
    }


    return '';
}


/**
 * Kiểm tra điều kiện trùng lặp khi tạo ngân sách gia đình.
 *
 * @param mixed $existingBudget Ngân sách đã tồn tại cho danh mục/tháng/năm
 *                              (mảng hoặc false/rỗng).
 * @return string Chuỗi lỗi nếu đã tồn tại; "" nếu hợp lệ.
 */
function validateFamilyBudgetDuplicate($existingBudget): string
{
    if (is_array($existingBudget) && !empty($existingBudget['id'])) {
        return 'Ngân sách gia đình cho danh mục và tháng này đã tồn tại';
    }


    return '';
}
