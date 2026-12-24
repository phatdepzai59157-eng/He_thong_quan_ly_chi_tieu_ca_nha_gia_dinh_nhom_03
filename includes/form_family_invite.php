<?php


/**
 * Component mời thành viên & tham gia nhóm gia đình (US12-05)
 *
 * Chỉ xuất mã HTML/PHP của: khung thông báo (Alert), khu vực mã mời hiện tại
 * và form nhập mã mời để tham gia nhóm. Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng (từ trang family/invite.php):
 *   <?php require_once __DIR__ . '/../includes/form_family_invite.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $currentMembership : kết quả getInviteFamilyByUser()
 *                        (mảng nếu đã thuộc nhóm, false nếu chưa).
 * - $canRegenerate     : true nếu được quyền tạo lại mã (Owner/Admin).
 *
 * POST tới invite_process.php với 2 hành động:
 *   - action=regenerate (tạo lại mã mời)      - action=join (tham gia bằng mã mời)
 *
 * Lưu ý: bảng families hiện tại chưa có cột hạn dùng riêng nên invite_process.php
 * gọi validateInviteCodeExpiry(null) -> luôn cho phép (xem val_family_invite.php).
 *
 * Không truy vấn database trong file này.
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($currentMembership)) {
    $currentMembership = false;
}
if (!isset($canRegenerate)) {
    $canRegenerate = false;
}


// Thông báo lỗi từ invite_process.php (redirect ?error=...).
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


<?php if (is_array($currentMembership) && $currentMembership !== []): ?>
    <!-- Người dùng đã thuộc nhóm gia đình: hiển thị mã mời hiện tại. -->
    <ul class="list-unstyled mb-3">
        <li class="mb-2">
            <strong>Tên nhóm:</strong>
            <?php echo htmlspecialchars($currentMembership['family_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
        </li>
        <li>
            <strong>Vai trò:</strong>
            <?php $inviteRole = (string) ($currentMembership['role'] ?? ''); ?>
            <?php if ($inviteRole === 'admin'): ?>
                <span class="badge bg-warning text-dark">Chủ nhóm (Owner)</span>
            <?php elseif ($inviteRole === 'member'): ?>
                <span class="badge bg-secondary">Thành viên (Member)</span>
            <?php else: ?>
                <?php echo htmlspecialchars($inviteRole, ENT_QUOTES, 'UTF-8'); ?>
            <?php endif; ?>
        </li>
    </ul>


    <div class="mb-3">
        <label class="form-label text-muted small mb-1" for="inviteCodeInput">Mã mời gia đình</label>
        <div class="input-group">
            <input type="text" class="form-control text-uppercase" id="inviteCodeInput" readonly
                   value="<?php echo htmlspecialchars($currentMembership['invite_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <button type="button" class="btn btn-outline-secondary" id="copyInviteBtn"
                    onclick="copyInviteCode()">Sao chép mã</button>
        </div>
        <div class="form-text">Chia sẻ mã này cho người thân để họ tham gia nhóm.</div>
    </div>


    <?php if ($canRegenerate === true): ?>
        <!-- Owner/Admin: tạo lại mã mời (mã cũ hết hiệu lực ngay). -->
        <form action="invite_process.php" method="POST"
              onsubmit="return confirm('Mã mời cũ sẽ hết hiệu lực ngay khi tạo mã mới. Bạn có chắc muốn tạo lại?');">
            <input type="hidden" name="action" value="regenerate">
            <button type="submit" class="btn btn-outline-primary">Tạo mã mời mới</button>
        </form>
    <?php else: ?>
        <!-- Thành viên thường: không có quyền tạo lại mã. -->
        <p class="text-muted small mb-0">Chỉ chủ nhóm mới có quyền tạo lại mã mời.</p>
    <?php endif; ?>


<?php else: ?>
    <!-- Người dùng chưa thuộc nhóm nào: nhập mã mời để tham gia. -->
    <div class="alert alert-info" role="alert">
        Bạn chưa thuộc nhóm gia đình nào. Nhập mã mời bên dưới để tham gia,
        hoặc tạo nhóm mới để nhận mã mời riêng.
    </div>


    <form action="invite_process.php" method="POST" class="mb-3">
        <input type="hidden" name="action" value="join">


        <div class="mb-3">
            <label class="form-label" for="inviteCode">Mã mời gia đình</label>
            <input type="text" name="invite_code" id="inviteCode"
                   minlength="6" maxlength="20"
                   class="form-control text-uppercase"
                   placeholder="Nhập mã mời (6–20 ký tự chữ và số)" required>
        </div>


        <button type="submit" class="btn btn-primary">Tham gia nhóm gia đình</button>
    </form>


    <p class="small mb-0">
        <a href="create.php" class="text-decoration-none">Chưa có mã mời? Tạo nhóm gia đình mới</a>
    </p>
<?php endif; ?>


<script>
// Sao chép mã mời bằng JavaScript thuần (navigator.clipboard).
function copyInviteCode() {
    var input = document.getElementById('inviteCodeInput');
    var button = document.getElementById('copyInviteBtn');
    if (!input || !button) {
        return;
    }


    var feedback = function () {
        var original = button.textContent;
        button.textContent = 'Đã sao chép!';
        window.setTimeout(function () {
            button.textContent = original;
        }, 1500);
    };


    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(feedback).catch(function () {
            input.select();
            document.execCommand('copy');
            feedback();
        });
    } else {
        // Trình duyệt cũ: chọn nội dung rồi sao chép thủ công.
        input.select();
        document.execCommand('copy');
        feedback();
    }
}
</script>
