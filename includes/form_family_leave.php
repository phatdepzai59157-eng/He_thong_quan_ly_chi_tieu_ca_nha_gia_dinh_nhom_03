<?php


/**
 * Component rời nhóm gia đình - thông tin nhóm + nút + Modal xác nhận (US14-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert), thông tin nhóm, nút rời nhóm
 * và hộp thoại Modal xác nhận. Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng: từ trang rời nhóm gọi
 *   include __DIR__ . '/../includes/form_family_leave.php';
 *
 * Biến cần trang gọi gán trước:
 * - $membership     : kết quả getCurrentFamilyMembership() (mảng nếu có nhóm,
 *                     false nếu chưa).
 * - $leaveRuleError : kết quả validateFamilyLeaveCondition()
 *                     ('' = thành viên thường được rời; khác '' = Owner/Admin).
 *
 * Phụ thuộc: Bootstrap 5 CSS + JS bundle (CDN đã nạp ở trang gọi).
 * Không truy vấn database trong file này.
 *
 * Lưu ý POST: hidden field tên confirm_leave (value=1) -> leave_process.php
 * truyền $_POST['confirm_leave'] vào validateLeaveConfirmation().
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($membership)) {
    $membership = false;
}
if (!isset($leaveRuleError)) {
    $leaveRuleError = '';
}


// Thông báo lỗi từ leave_process.php (redirect ?error=...).
if (isset($_GET['error']) && $_GET['error'] !== '') {
    echo '<div class="alert alert-danger" role="alert">'
        . htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}


// Thông báo thành công (redirect ?success=...).
if (isset($_GET['success']) && $_GET['success'] !== '') {
    echo '<div class="alert alert-success" role="alert">'
        . htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8')
        . '</div>';
}
?>


<?php if (is_array($membership) && $membership !== []): ?>
    <!-- Thông tin nhóm hiện tại. -->
    <ul class="list-unstyled mb-3">
        <li class="mb-2">
            <strong>Tên nhóm:</strong>
            <?php echo htmlspecialchars($membership['family_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </li>
        <li class="mb-2">
            <strong>Vai trò:</strong>
            <?php $memberRole = (string) ($membership['role'] ?? ''); ?>
            <?php if ($memberRole === 'admin'): ?>
                <span class="badge bg-warning text-dark">Chủ nhóm (Owner)</span>
            <?php elseif ($memberRole === 'member'): ?>
                <span class="badge bg-secondary">Thành viên (Member)</span>
            <?php else: ?>
                <?php echo htmlspecialchars($memberRole, ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
        </li>
        <li>
            <strong>Ngày tham gia:</strong>
            <?php echo htmlspecialchars($membership['joined_at'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </li>
    </ul>


    <?php if ($leaveRuleError !== ''): ?>
        <!-- Owner/Admin: cảnh báo, không hiển thị nút rời nhóm. -->
        <div class="alert alert-warning mb-0" role="alert">
            <?php echo htmlspecialchars($leaveRuleError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php else: ?>
        <!-- Thành viên thường: nút mở Modal xác nhận. -->
        <button type="button" class="btn btn-danger"
                data-bs-toggle="modal" data-bs-target="#confirmLeaveFamilyModal">
            Rời khỏi nhóm
        </button>


        <!-- Hộp thoại xác nhận rời nhóm. -->
        <div class="modal fade" id="confirmLeaveFamilyModal" tabindex="-1"
             aria-labelledby="confirmLeaveFamilyModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmLeaveFamilyModalLabel">
                            Xác nhận rời khỏi nhóm
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        Bạn có chắc chắn muốn rời khỏi nhóm gia đình
                        <strong>
                            <?php echo htmlspecialchars($membership['family_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        </strong>?
                        <br>
                        Sau khi rời, bạn sẽ <strong>không còn tham gia quản lý chi tiêu chung
                        của nhóm</strong> và cần được mời lại mới có thể tham gia.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">Hủy</button>
                        <form action="leave_process.php" method="POST" class="d-inline">
                            <input type="hidden" name="confirm_leave" value="1">
                            <button type="submit" class="btn btn-danger">Xác nhận rời nhóm</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php else: ?>
    <!-- Chưa thuộc nhóm gia đình nào. -->
    <div class="alert alert-info mb-0" role="alert">
        Bạn hiện không thuộc nhóm gia đình nào.
        <a href="create.php" class="alert-link fw-semibold">Tạo nhóm gia đình mới</a>.
    </div>
<?php endif; ?>
