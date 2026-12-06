<?php


/**
 * Validator cho biểu mẫu cập nhật thông tin cá nhân (US03-03)
 *
 * Quy ước:
 * - Họ tên từ 2 đến 100 ký tự.
 * - Email đúng định dạng FILTER_VALIDATE_EMAIL, tối đa 100 ký tự (đúng cột VARCHAR(100)).
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa hàm kiểm tra dữ liệu, không có HTML và không truy vấn database.
 * Không kiểm tra mật khẩu — đổi mật khẩu thuộc US04 (Backlog).
 */


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu cập nhật thông tin cá nhân.
 *
 * @param string $full_name Họ tên (sẽ được trim bên trong).
 * @param string $email     Email (sẽ được trim bên trong).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateProfile(string $full_name, string $email): string
{
    $full_name = trim($full_name);
    $email = trim($email);


    if ($full_name === '') {
        return 'Vui lòng nhập họ tên.';
    }


    $name_length = mb_strlen($full_name, 'UTF-8');
    if ($name_length < 2 || $name_length > 100) {
        return 'Họ tên phải từ 2 đến 100 ký tự.';
    }


    if ($email === '') {
        return 'Vui lòng nhập email.';
    }


    if (mb_strlen($email, 'UTF-8') > 100) {
        return 'Email không được dài quá 100 ký tự.';
    }


    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Email không hợp lệ.';
    }


    return '';
}
