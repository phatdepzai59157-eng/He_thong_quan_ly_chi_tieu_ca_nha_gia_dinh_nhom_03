<?php


/**
 * Model: Gia đình - Tạo nhóm và thêm thành viên admin (US11-06)
 *
 * File này chỉ chứa 3 hàm truy vấn PDO cho việc TẠO nhóm gia đình:
 * - Không có HTML giao diện.
 * - Không xử lý $_GET/$_POST.
 * - Không mời thành viên (US12), không xem danh sách (US13),
 *   không rời nhóm (US14), không phân quyền (US15).
 *
 * Cột đã đối chiếu database.sql:
 * - families: id, name, invite_code (UNIQUE, VARCHAR(20)), created_by, created_at
 * - family_members: id, family_id, user_id, role ENUM('admin','member'), joined_at
 *   (UNIQUE KEY unique_family_user (family_id, user_id))
 */


/**
 * Sinh mã mời ngẫu nhiên (chữ in hoa + số) đảm bảo chưa tồn tại trong families.
 *
 * @param PDO $pdo   Kết nối PDO.
 * @param int $length Số ký tự mã mời (mặc định 8, tối đa 20).
 * @return string Chuỗi mã mời gồm chữ in hoa và số.
 */
function generateUniqueInviteCode(PDO $pdo, int $length = 8): string
{
    // Giới hạn độ dài theo cột invite_code VARCHAR(20).
    if ($length < 1) {
        $length = 1;
    } elseif ($length > 20) {
        $length = 20;
    }


    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $maxIndex = strlen($characters) - 1;


    $sql = 'SELECT id FROM families WHERE invite_code = :invite_code LIMIT 1';


    // Sinh tối đa 20 lần để tránh lặp vô hạn trong trường hợp hiếm.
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


    // Không tìm được mã sau 20 lần (rất hiếm) -> vẫn trả về mã cuối cùng;
    // cột UNIQUE sẽ chặn trùng lặp ở tầng database.
    return $code;
}


/**
 * Kiểm tra người dùng đã thuộc một nhóm gia đình nào chưa.
 *
 * @param PDO $pdo    Kết nối PDO.
 * @param int $userId id người dùng.
 * @return array|Mảng thông tin nhóm nếu đã thuộc nhóm; false nếu chưa.
 */
function isUserInFamily(PDO $pdo, int $userId)
{
    $sql = 'SELECT fm.family_id, f.name, f.invite_code, fm.role, f.created_at
            FROM family_members fm
            INNER JOIN families f ON fm.family_id = f.id
            WHERE fm.user_id = :user_id
            LIMIT 1';


    try {
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();


        $row = $stmt->fetch();
        return ($row !== false) ? $row : false;
    } catch (PDOException $e) {
        error_log('isUserInFamily: ' . $e->getMessage());
        return false;
    }
}


/**
 * Tạo nhóm gia đình và thêm người tạo vào vai trò admin (trong 1 transaction).
 *
 * @param PDO    $pdo        Kết nối PDO.
 * @param int    $userId     id người tạo nhóm.
 * @param string $familyName Tên nhóm gia đình (2–100 ký tự - đã validate ở tầng gọi).
 * @return array|false ['family_id', 'name', 'invite_code'] nếu thành công; false nếu lỗi.
 */
function createFamilyWithAdmin(PDO $pdo, int $userId, string $familyName)
{
    try {
        $pdo->beginTransaction();


        // 1. Sinh mã mời chưa tồn tại.
        $inviteCode = generateUniqueInviteCode($pdo);


        // 2. Tạo nhóm gia đình.
        $sqlFamily = 'INSERT INTO families (name, invite_code, created_by)
                      VALUES (:name, :invite_code, :created_by)';
        $stmtFamily = $pdo->prepare($sqlFamily);
        $stmtFamily->execute([
            ':name' => $familyName,
            ':invite_code' => $inviteCode,
            ':created_by' => $userId,
        ]);
        $familyId = (int) $pdo->lastInsertId();


        // 3. Thêm người tạo vào danh sách thành viên với vai trò admin.
        $sqlMember = 'INSERT INTO family_members (family_id, user_id, role)
                      VALUES (:family_id, :user_id, \'admin\')';
        $stmtMember = $pdo->prepare($sqlMember);
        $stmtMember->execute([
            ':family_id' => $familyId,
            ':user_id' => $userId,
        ]);


        $pdo->commit();


        return [
            'family_id' => $familyId,
            'name' => $familyName,
            'invite_code' => $inviteCode,
        ];
    } catch (PDOException $e) {
        error_log('createFamilyWithAdmin: ' . $e->getMessage());


        // Chỉ rollBack khi transaction đang mở.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }


        return false;
    }
}
