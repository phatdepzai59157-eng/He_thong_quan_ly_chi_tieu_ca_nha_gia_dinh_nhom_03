<?php


/**
 * Validator: Dữ liệu và điều kiện nghiệp vụ ngân sách cá nhân (US16-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra dữ liệu/điều kiện:
 * - Không có mã HTML giao diện.
 * - Không truy vấn database.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_expense.php / val_income.php : validateExpense(), validateIncome()
 * - val_category.php                 : validateCategory()
 * - val_transaction_edit.php         : validateTransactionOwnership(), ...
 * - val_family_*.php                 : các validateFamily*
 */


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu ngân sách cá nhân.
 *
 * @param mixed $categoryId id danh mục chi tiêu.
 * @param mixed $amountLimit Số tiền hạn mức ngân sách.
 * @param mixed $month      Tháng áp dụng.
 * @param mixed $year       Năm áp dụng.
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validatePersonalBudgetInput($categoryId, $amountLimit, $month, $year): string
{
    // 1. Danh mục chi tiêu phải là số nguyên > 0.
    if (filter_var($categoryId, FILTER_VALIDATE_INT) === false
        || (int) $categoryId <= 0
    ) {
        return 'Vui lòng chọn danh mục chi tiêu hợp lệ';
    }


    // 2. Số tiền ngân sách phải là số > 0 và không vượt DECIMAL(15,2).
    if (!is_numeric($amountLimit) || (float) $amountLimit <= 0) {
        return 'Số tiền ngân sách phải lớn hơn 0';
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
 * Kiểm tra id ngân sách cá nhân.
 *
 * @param mixed $budgetId id ngân sách.
 * @return string Chuỗi lỗi nếu không hợp lệ; "" nếu hợp lệ.
 */
function validatePersonalBudgetId($budgetId): string
{
    if (filter_var($budgetId, FILTER_VALIDATE_INT) === false
        || (int) $budgetId <= 0
    ) {
        return 'ID ngân sách cá nhân không hợp lệ';
    }


    return '';
}


/**
 * Kiểm tra quyền sở hữu ngân sách cá nhân.
 *
 * @param mixed $budget  Thông tin ngân sách (mảng hoặc false/rỗng).
 * @param mixed $userId  id người dùng thực hiện thao tác.
 * @return string Chuỗi lỗi nếu vi phạm; "" nếu hợp lệ.
 */
function validatePersonalBudgetOwnership($budget, $userId): string
{
    $isValid = (is_array($budget)
        && (int) ($budget['id'] ?? 0) > 0
        && (int) ($budget['user_id'] ?? 0) === (int) $userId
        && (($budget['family_id'] ?? null) === null || $budget['family_id'] === '')
    );


    if ($isValid !== true) {
        return 'Ngân sách cá nhân không tồn tại hoặc bạn không có quyền thao tác';
    }


    return '';
}


/**
 * Kiểm tra điều kiện trùng lặp khi tạo/cập nhật ngân sách cá nhân.
 *
 * @param mixed $existingBudget  Ngân sách đã tồn tại cho danh mục/tháng/năm (mảng hoặc false).
 * @param bool  $isUpdate        true nếu đang kiểm tra cho thao tác cập nhật.
 * @param int   $editingBudgetId id ngân sách đang chỉnh sửa (chỉ dùng khi $isUpdate).
 * @return string Chuỗi lỗi nếu vi phạm; "" nếu hợp lệ.
 */
function validatePersonalBudgetRule($existingBudget, $isUpdate = false, $editingBudgetId = 0): string
{
    $exists = (is_array($existingBudget) && !empty($existingBudget['id']));


    // Tạo mới mà danh mục/tháng/năm đã có ngân sách -> chặn.
    if ($isUpdate !== true && $exists === true) {
        return 'Ngân sách cá nhân cho danh mục và tháng này đã tồn tại, vui lòng chọn Sửa để cập nhật';
    }


    // Cập nhật mà tồn tại ngân sách KHÁC cho cùng danh mục/tháng/năm -> chặn.
    if ($isUpdate === true && $exists === true
        && (int) $existingBudget['id'] !== (int) $editingBudgetId
    ) {
        return 'Đã tồn tại một ngân sách cá nhân khác cho danh mục và tháng này';
    }


    return '';
}
