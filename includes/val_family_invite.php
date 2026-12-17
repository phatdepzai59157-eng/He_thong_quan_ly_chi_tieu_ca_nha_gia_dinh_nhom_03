<?php


/**
 * Validator: Mời thành viên & Tham gia nhóm gia đình (US12-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra nghiệp vụ mời/tham gia nhóm:
 * - Không có mã HTML giao diện.
 * - Không truy vấn database.
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_family_create.php  : validateFamilyName(), validateFamilyCreateRule()
 * - val_family_access.php  : validateFamilyIdParam(), validateFamilyMemberAccess()
 * - val_family_leave.php   : validateFamilyLeaveCondition(), validateLeaveConfirmation()
 */


/**
 * Kiểm tra định dạng mã mời: không rỗng, 6-20 ký tự, chỉ chữ cái không dấu và số.
 *
 * @param mixed $inviteCode Mã mời cần kiểm tra.
 * @return string Chuỗi lỗi nếu không hợp lệ; "" nếu hợp lệ.
 */
function validateInviteCodeFormat($inviteCode): string
{
    $code = trim((string) $inviteCode);


    // Không được để trống.
    if ($code === '') {
        return 'Mã mời không hợp lệ, vui lòng nhập 6–20 ký tự chữ và số';
    }


    // Độ dài từ 6 đến 20 ký tự.
    if (strlen($code) < 6 || strlen($code) > 20) {
        return 'Mã mời không hợp lệ, vui lòng nhập 6–20 ký tự chữ và số';
    }


    // Chỉ chứa chữ cái không dấu (A-Z, a-z) và chữ số (0-9).
    if (!preg_match('/^[A-Za-z0-9]{6,20}$/', $code)) {
        return 'Mã mời không hợp lệ, vui lòng nhập 6–20 ký tự chữ và số';
    }


    return '';
}


/**
 * Kiểm tra thời hạn của mã mời (hết hạn hay chưa).
 *
 * Bảng families hiện tại chưa có cột hạn dùng riêng nên hầu hết trường hợp truyền
 * null -> luôn hợp lệ. Hàm vẫn kiểm tra đầy đủ để sẵn sàng cho giai đoạn sau.
 *
 * @param mixed $expiresAt Mốc thời hạn (null, '' hoặc chuỗi ngày giờ).
 * @return string Chuỗi lỗi nếu hết hạn/không hợp lệ; "" nếu còn hiệu lực.
 */
function validateInviteCodeExpiry($expiresAt = null): string
{
    // Chưa có hạn dùng (null hoặc chuỗi rỗng) -> không chặn.
    if ($expiresAt === null || $expiresAt === '') {
        return '';
    }


    $timestamp = strtotime((string) $expiresAt);


    // Không phân tích được mốc thời hạn.
    if ($timestamp === false) {
        return 'Thời hạn mã mời không hợp lệ';
    }


    // Đã qua thời điểm hết hạn.
    if ($timestamp < time()) {
        return 'Mã mời đã hết hạn, vui lòng yêu cầu chủ nhóm tạo mã mới';
    }


    return '';
}


/**
 * Kiểm tra quyền tạo lại mã mời (chỉ chủ nhóm Owner/Admin).
 *
 * @param mixed $membership Kết quả getInviteFamilyByUser() (mảng hoặc false).
 * @param mixed $userId     id người dùng hiện tại.
 * @return string Chuỗi lỗi nếu không có quyền; "" nếu có quyền.
 */
function validateGenerateInvitePermission($membership, $userId): string
{
    // Chưa thuộc nhóm gia đình nào.
    if (!is_array($membership) || (int) ($membership['family_id'] ?? 0) <= 0) {
        return 'Bạn chưa tham gia nhóm gia đình nào';
    }


    $isCreator = ((int) ($membership['created_by'] ?? 0) === (int) $userId);
    $isAdmin = (($membership['role'] ?? '') === 'admin');


    // Không phải chủ nhóm và cũng không phải admin.
    if (!$isCreator && !$isAdmin) {
        return 'Chỉ chủ nhóm (Owner/Admin) mới có quyền tạo lại mã mời';
    }


    return '';
}


/**
 * Kiểm tra điều kiện tham gia nhóm bằng mã mời.
 *
 * @param mixed $targetFamily     Kết quả findFamilyByInviteCode() (mảng hoặc false).
 * @param mixed $currentMembership Kết quả getInviteFamilyByUser() (mảng hoặc false).
 * @return string Chuỗi lỗi nếu không được tham gia; "" nếu hợp lệ.
 */
function validateJoinFamilyCondition($targetFamily, $currentMembership): string
{
    // Người dùng đã thuộc một nhóm gia đình -> phải rời nhóm trước.
    if ($currentMembership !== false) {
        return 'Bạn đã tham gia một nhóm gia đình, vui lòng rời nhóm hiện tại trước khi tham gia nhóm mới';
    }


    // Mã mời không tồn tại hoặc dữ liệu nhóm không hợp lệ.
    if (!is_array($targetFamily) || empty($targetFamily['id'])) {
        return 'Mã mời không tồn tại hoặc đã hết hiệu lực';
    }


    return '';
}
