<?php


/**
 * Validator cho biểu mẫu danh mục phân loại giao dịch (US09-03)
 *
 * Quy ước:
 * - Tên danh mục từ 2 đến 100 ký tự.
 * - type bắt buộc là 'income' hoặc 'expense' (đúng ENUM trong bảng categories).
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa hàm kiểm tra dữ liệu, không có HTML và không truy vấn database.
 */


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu danh mục.
 *
 * @param string $name Tên danh mục (sẽ được trim bên trong).
 * @param string $type Loại phân loại: 'income' hoặc 'expense' (sẽ được trim bên trong).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateCategory(string $name, string $type): string
{
    $name = trim($name);
    $type = trim($type);


    // Tên danh mục: không rỗng và độ dài từ 2 đến 100 ký tự.
    $nameLength = mb_strlen($name, 'UTF-8');
    if ($nameLength < 2 || $nameLength > 100) {
        return 'Tên danh mục phải từ 2 đến 100 ký tự';
    }


    // Loại phân loại: chỉ nhận 'income' hoặc 'expense'.
    if (!in_array($type, ['income', 'expense'], true)) {
        return 'Loại phân loại giao dịch phải là Thu nhập hoặc Chi tiêu';
    }


    return '';
}
