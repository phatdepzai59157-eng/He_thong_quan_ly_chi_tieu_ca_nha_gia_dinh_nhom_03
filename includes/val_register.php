<?php


/**
 * Validator cho biểu mẫu đăng ký (US01-03)
 *
 * Quy ước:
 * - Họ tên từ 2 đến 100 ký tự.
 * - Email đúng định dạng FILTER_VALIDATE_EMAIL.
 * - Mật khẩu tối thiểu 6 ký tự.
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa hàm kiểm tra dữ liệu, không có HTML và không truy vấn database.
 */


/**
 * Kiểm tra dữ liệu đầu vào của biểu mẫu đăng ký.
 *
 * @param string $full_name        Họ tên (đã trim).
 * @param string $email            Email (đã trim).
 * @param string $password         Mật khẩu.
 * @param string $confirm_password Mật khẩu xác nhận.
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateRegister(string $full_name, string $email, string $password, string $confirm_password): string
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


    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Email không hợp lệ.';
    }


    if (trim($password) === '') {
        return 'Vui lòng nhập mật khẩu.';
    }


    if (strlen($password) < 6) {
        return 'Mật khẩu phải có ít nhất 6 ký tự.';
    }


    if (trim($confirm_password) === '') {
        return 'Vui lòng nhập mật khẩu xác nhận.';
    }


    if ($password !== $confirm_password) {
        return 'Mật khẩu xác nhận không khớp.';
    }


    return '';
}


