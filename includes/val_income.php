<?php


/**
 * Validator cho biểu mẫu thêm khoản thu nhập (US05-03)
 *
 * Quy ước:
 * - amount > 0 (số hợp lệ).
 * - transaction_date không vượt quá ngày hiện tại, đúng định dạng YYYY-MM-DD.
 * - note tối đa 500 ký tự.
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa hàm kiểm tra dữ liệu, không có HTML và không truy vấn database.
 */


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu thêm thu nhập.
 *
 * @param string      $amount          Số tiền (chuỗi từ POST, ví dụ "1500000").
 * @param string|int  $categoryId      id danh mục (chuỗi số từ POST hoặc int).
 * @param string      $transactionDate Ngày giao dịch định dạng Y-m-d.
 * @param string      $note            Ghi chú (có thể rỗng, tối đa 500 ký tự).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateIncome(string $amount, $categoryId, string $transactionDate, string $note): string
{
    // 1. Danh mục phải là số nguyên lớn hơn 0.
    $categoryIdInt = filter_var($categoryId, FILTER_VALIDATE_INT);
    if ($categoryIdInt === false || $categoryIdInt <= 0) {
        return 'Vui lòng chọn danh mục thu nhập hợp lệ';
    }


    // 2. Số tiền phải là số và lớn hơn 0.
    $amount = trim($amount);
    if (!is_numeric($amount) || (float) $amount <= 0) {
        return 'Số tiền thu nhập phải lớn hơn 0';
    }


    // 3. Ngày giao dịch: không rỗng, đúng YYYY-MM-DD, không vượt quá ngày hiện tại.
    $transactionDate = trim($transactionDate);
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


    // 4. Ghi chú tối đa 500 ký tự (sau khi trim).
    $note = trim($note);
    if (mb_strlen($note, 'UTF-8') > 500) {
        return 'Ghi chú không được vượt quá 500 ký tự';
    }


    return '';
}
