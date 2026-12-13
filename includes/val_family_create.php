<?php


/**
 * Validator cho biểu mẫu tạo nhóm gia đình (US11-03)
 *
 * Quy ước:
 * - Tên nhóm gia đình từ 2 đến 100 ký tự.
 * - Người dùng chỉ được tạo nhóm khi chưa thuộc nhóm gia đình nào
 *   (kiểm tra bằng kết quả của isUserInFamily() trong models/family_create_model.php).
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 *
 * File này chỉ chứa 2 hàm kiểm tra nghiệp vụ, không có HTML và không truy vấn database.
 */


/**
 * Kiểm tra tên nhóm gia đình.
 *
 * @param string $name Tên nhóm gia đình (sẽ được trim bên trong).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateFamilyName(string $name): string
{
    $name = trim($name);


    // Không để trống và độ dài từ 2 đến 100 ký tự.
    $nameLength = mb_strlen($name, 'UTF-8');
    if ($nameLength < 2 || $nameLength > 100) {
        return 'Tên nhóm gia đình phải từ 2 đến 100 ký tự';
    }


    return '';
}


/**
 * Kiểm tra quy tắc: mỗi người dùng chỉ thuộc một nhóm gia đình.
 *
 * @param array|false existingFamilyKếtquảcủaisUserInFamily(pdo, $userId)
 *                                    (mảng thông tin nhóm nếu đã thuộc nhóm, false nếu chưa).
 * @return string Chuỗi lỗi tiếng Việt nếu vi phạm; chuỗi rỗng "" nếu hợp lệ.
 */
function validateFamilyCreateRule($existingFamily): string
{
    if ($existingFamily !== false) {
        return 'Bạn đã tham gia một nhóm gia đình, vui lòng rời nhóm hiện tại trước khi tạo nhóm mới';
    }


    return '';
}
