<?php


/**
 * Component biểu mẫu tạo nhóm gia đình (US11-05)
 *
 * Chỉ xuất phần khung thông báo (Bootstrap Alert), thẻ thông tin nhóm hiện tại
 * và thẻ <form> tạo nhóm. Không chứa thẻ <html>, <head>, <body> — các thẻ này
 * nằm ở trang gia đình (US11-01).
 *
 * Cách dùng: từ trang tạo nhóm gọi
 *   include __DIR__ . '/../includes/form_family_create.php';
 *
 * Biến bắt buộc từ trang gọi:
 *   existingFamily—kếtquảcủaisUserInFamily(pdo, $_SESSION['user_id'])
 *                     (mảng thông tin nhóm nếu đã thuộc nhóm; false nếu chưa).
 *
 * Phụ thuộc: Bootstrap 5 CDN (đã nạp ở header trang gọi).
 * Không truy vấn database trong file này.
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($existingFamily)) {
    $existingFamily = false;
}


// Thông báo lỗi từ create_process.php (redirect ?error=...).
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


<?php if (is_array($existingFamily) && $existingFamily !== []): ?>
    <!-- Người dùng đã có nhóm gia đình: hiển thị thông tin nhóm hiện tại. -->
    <div class="card">
        <div class="card-header fw-bold">
            Nhóm gia đình hiện tại
        </div>
        <div class="card-body">
            <ul class="list-unstyled mb-0">
                <li class="mb-2">
                    <strong>Tên nhóm:</strong>
                    <?= htmlspecialchars($existingFamily['name'], ENT_QUOTES, 'UTF-8') ?>
                </li>
                <li class="mb-2">
                    <strong>Mã mời gia đình:</strong>
                    <span class="badge bg-secondary">
                        <?= htmlspecialchars($existingFamily['invite_code'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </li>
                <li>
                    <strong>Vai trò:</strong>
                    <?php $familyRole = (string) ($existingFamily['role'] ?? ''); ?>
                    <?php if ($familyRole === 'admin'): ?>
                        <span class="badge bg-warning text-dark">Chủ nhóm (Owner)</span>
                    <?php elseif ($familyRole === 'member'): ?>
                        <span class="badge bg-secondary">Thành viên (Member)</span>
                    <?php else: ?>
                        <?= htmlspecialchars($familyRole, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
<?php elseif ($existingFamily === false): ?>
    <!-- Người dùng chưa có nhóm: hiển thị biểu mẫu tạo nhóm. -->
    <form action="create_process.php" method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Tên nhóm gia đình</label>
            <div class="input-group">
                <input type="text" name="name" id="name" maxlength="100" class="form-control"
                       placeholder="Ví dụ: Gia đình Nguyễn Văn A" required>
                <!-- Nút gợi ý: chỉ điền sẵn giá trị mẫu vào ô nhập (không đổi logic POST). -->
                <button type="button" class="btn btn-outline-secondary"
                        onclick="ffSuggestFamilyName()">Gợi ý</button>
            </div>
            <div class="form-text">
                Bấm "Gợi ý" để tự điền tên nhóm mẫu, bạn vẫn có thể sửa lại trước khi tạo.
            </div>
        </div>


        <button type="submit" class="btn btn-primary w-100">Tạo nhóm gia đình</button>
    </form>


    <script>
    // Gợi ý tên nhóm bằng JavaScript thuần (chỉ cập nhật giao diện ô nhập).
    function ffSuggestFamilyName() {
        var input = document.getElementById('name');
        if (!input) {
            return;
        }
        var fullName = <?= json_encode(
            (string) ($_SESSION['full_name'] ?? ''),
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;
        input.value = (fullName !== '') ? ('Gia đình ' + fullName) : 'Gia đình tôi';
        input.focus();
    }
    </script>
<?php endif; ?>
