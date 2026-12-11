<?php


/**
 * Validator cho tính năng sửa giao dịch (US08-03)
 *
 * Quy ước:
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 * - amount > 0 (số hợp lệ).
 * - transaction_date không vượt quá ngày hiện tại, đúng định dạng YYYY-MM-DD.
 * - note tối đa 500 ký tự (sau khi trim).
 *
 * File này chỉ chứa 2 hàm kiểm tra nghiệp vụ, không có HTML
 * và không truy vấn database (quyền sở hữu được truyền vào qua $transaction).
 */


/**
 * Kiểm tra quyền sở hữu giao dịch trước khi cho phép thao tác sửa/xóa.
 *
 * @param mixed $transaction Mảng thông tin giao dịch (từ getTransactionByIdAndUser()).
 * @param mixed $userId      id người dùng hiện tại (từ $_SESSION['user_id']).
 * @return string Chuỗi lỗi nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateTransactionOwnership($transaction, $userId): string
{
    if (!is_array($transaction) || $transaction === []) {
        return 'Giao dịch không tồn tại hoặc bạn không có quyền thao tác';
    }


    if ((int) ($transaction['user_id'] ?? 0) !== (int) $userId) {
        return 'Giao dịch không tồn tại hoặc bạn không có quyền thao tác';
    }


    return '';
}


/**
 * Kiểm tra dữ liệu biểu mẫu sửa giao dịch (kiểm tra theo thứ tự, trả lỗi đầu tiên).
 *
 * @param mixed $transactionId   id giao dịch (số nguyên > 0).
 * @param mixed $amount          Số tiền (chuỗi/number từ POST, phải > 0).
 * @param mixed $categoryId      id danh mục (số nguyên > 0).
 * @param mixed $transactionDate Ngày giao dịch định dạng Y-m-d, không quá ngày hiện tại.
 * @param mixed $note            Ghi chú (tối đa 500 ký tự sau trim, có thể rỗng).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateTransactionEdit($transactionId, $amount, $categoryId, $transactionDate, $note): string
{
    // 1. ID giao dịch phải là số nguyên lớn hơn 0.
    $transactionIdInt = filter_var($transactionId, FILTER_VALIDATE_INT);
    if ($transactionIdInt === false || $transactionIdInt <= 0) {
        return 'ID giao dịch không hợp lệ';
    }


    // 2. Danh mục phải là số nguyên lớn hơn 0.
    $categoryIdInt = filter_var($categoryId, FILTER_VALIDATE_INT);
    if ($categoryIdInt === false || $categoryIdInt <= 0) {
        return 'Vui lòng chọn danh mục hợp lệ';
    }


    // 3. Số tiền phải là số và lớn hơn 0.
    $amount = is_string($amount) ? trim($amount) : $amount;
    if (!is_numeric($amount) || (float) $amount <= 0) {
        return 'Số tiền giao dịch phải lớn hơn 0';
    }


    // 4. Ngày giao dịch: không rỗng, đúng YYYY-MM-DD, không vượt quá ngày hiện tại.
    $transactionDate = trim((string) ($transactionDate ?? ''));
    if ($transactionDate === '') {
        return 'Ngày giao dịch không hợp lệ hoặc vượt quá ngày hiện tại';
    }


    $dateObj = DateTime::createFromFormat('Y-m-d', $transactionDate);
    if ($dateObj === false || $dateObj->format('Y-m-d') !== $transactionDate) {
        return 'Ngày giao dịch không hợp lệ hoặc vượt quá ngày hiện tại';
    }


    if ($transactionDate > date('Y-m-d')) {
        return 'Ngày giao dịch không hợp lệ hoặc vượt quá ngày hiện tại';
    }


    // 5. Ghi chú tối đa 500 ký tự (sau khi trim).
    $note = trim((string) ($note ?? ''));
    if (mb_strlen($note, 'UTF-8') > 500) {
        return 'Ghi chú không được vượt quá 500 ký tự';
    }


    return '';
}
