<?php


/**
 * Model: Mời thành viên & Tham gia nhóm gia đình (US12-06)
 *
 * File này chỉ chứa 5 hàm truy vấn PDO cho việc LƯU MÃ MỜI và THÊM THÀNH VIÊN:
 * - Không có mã HTML giao diện.
 * - Không xử lý $_GET / $_POST.
 * - Không phân quyền chi tiết (US15), không xem danh sách thành viên (US13),
 *   không rời nhóm (US14).
 *
 * Cột đã đối chiếu database.sql:
 * - families: id, name, invite_code (UNIQUE, VARCHAR(20)), created_by, created_at
 *   (bảng hiện tại chưa có cột hạn dùng riêng -> validateInviteCodeExpiry(null) = '')
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 *   (UNIQUE KEY unique_family_user (family_id, user_id), FK ON DELETE CASCADE)
 *
 * Lưu ý tên hàm: generateNewInviteCode() khác với generateUniqueInviteCode()
 * đã có trong models/family_create_model.php (US11) - không trùng khai báo.
 */


/**
 * Lấy thông tin nhóm gia đình mà người dùng đang thuộc về (dùng cho mã mời).
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng ['family_id','role','family_name','invite_code','created_by','created_at']
 *         nếu đã thuộc nhóm; false nếu chưa thuộc nhóm nào.
 */
function getInviteFamilyByUser($pdo, $userId)
{
    $sql = 'SELECT fm.family_id, fm.role,
                   f.name AS family_name, f.invite_code, f.created_by, f.created_at
            FROM family_members fm
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.user_id = :user_id
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Tìm nhóm gia đình theo mã mời (không phân biệt hoa/thường).
 *
 * @param PDO    $pdo        Kết nối PDO.
 * @param string $inviteCode Mã mời cần tìm.
 * @return array|Mảng ['id','name','invite_code','created_by','created_at']
 *         nếu tìm thấy; false nếu mã mời không tồn tại.
 */
function findFamilyByInviteCode($pdo, $inviteCode)
{
    $sql = 'SELECT id, name, invite_code, created_by, created_at
            FROM families
            WHERE UPPER(invite_code) = UPPER(:invite_code)
            LIMIT 1';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':invite_code', (string) $inviteCode, PDO::PARAM_STR);
    $stmt->execute();


    $row = $stmt->fetch();
    return ($row !== false) ? $row : false;
}


/**
 * Sinh mã mời ngẫu nhiên mới (chữ in hoa + số) chưa tồn tại trong families.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $length Số ký tự mã mời (giới hạn 6..20 theo VARCHAR(20)).
 * @return string Chuỗi mã mời mới.
 */
function generateNewInviteCode($pdo, $length = 8)
{
    // Giới hạn độ dài theo quy ước mã mời 6-20 ký tự.
    if ($length < 6) {
        $length = 6;
    } elseif ($length > 20) {
        $length = 20;
    }


    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $maxIndex = strlen($characters) - 1;


    $sql = 'SELECT id FROM families WHERE UPPER(invite_code) = UPPER(:invite_code) LIMIT 1';


    // Sinh tối đa 20 lần để tránh lặp vô hạn trong trường hợp hiếm.
    $code = '';
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $code = '';
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, $maxIndex)];
        }


        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':invite_code', $code, PDO::PARAM_STR);
        $stmt->execute();


        if ($stmt->fetchColumn() === false) {
            return $code;
        }
    }


    // Không tìm được mã sau 20 lần (rất hiếm) -> trả về mã cuối cùng;
    // cột UNIQUE sẽ chặn trùng lặp ở tầng database.
    return $code;
}


/**
 * Lưu mã mời mới cho nhóm (vô hiệu hóa mã cũ).
 *
 * @param PDO    $pdo        Kết nối PDO.
 * @param int    $familyId   id nhóm gia đình.
 * @param string $inviteCode Mã mời mới cần lưu.
 * @return bool true nếu có bản ghi được cập nhật; false nếu không đổi được.
 */
function updateFamilyInviteCode($pdo, $familyId, $inviteCode)
{
    $sql = 'UPDATE families
            SET invite_code = :invite_code
            WHERE id = :family_id';


    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':invite_code', (string) $inviteCode, PDO::PARAM_STR);
    $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
    $stmt->execute();


    return $stmt->rowCount() > 0;
}


/**
 * Thêm người dùng vào nhóm gia đình với vai trò 'member'.
 *
 * Bắt lỗi trùng khóa unique_family_user (family_id, user_id) để người dùng
 * không thể tham gia cùng một nhóm 2 lần.
 *
 * @param PDO $pdo      Kết nối PDO.
 * @param int $familyId id nhóm gia đình.
 * @param int $userId   id người dùng được thêm.
 * @return bool true nếu thêm thành công; false nếu trùng thành viên hoặc lỗi SQL.
 */
function addMemberToFamily($pdo, $familyId, $userId)
{
    $sql = 'INSERT INTO family_members (family_id, user_id, role)
            VALUES (:family_id, :user_id, \'member\')';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':family_id', (int) $familyId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', (int) $userId, PDO::PARAM_INT);
        $stmt->execute();


        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        // Trùng unique_family_user (đã là thành viên) hoặc lỗi truy vấn khác.
        error_log('addMemberToFamily: ' . $e->getMessage());
        return false;
    }
}


