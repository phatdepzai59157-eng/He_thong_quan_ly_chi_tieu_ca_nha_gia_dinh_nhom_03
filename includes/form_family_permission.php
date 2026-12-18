<?php


/**
 * Component phân quyền thành viên nhóm gia đình (US15-05)
 *
 * Chỉ xuất mã HTML/PHP của: khung thông báo (Alert), thẻ tóm tắt vai trò +
 * danh sách thao tác được phép, và bảng quản lý vai trò dùng Bootstrap 5.
 * Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng (từ trang family/permissions.php):
 *   <?php require_once __DIR__ . '/../includes/form_family_permission.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $actorMembership      : kết quả getPermissionMembershipByUser()
 *                           (mảng nếu đã thuộc nhóm, false nếu chưa).
 * - $members              : kết quả getFamilyMembersForPermissions() ([] nếu chưa có nhóm).
 * - $allowedActions       : kết quả getAllowedActionsByRole() (mảng key => nhãn).
 * - $canManagePermissions : true nếu được quyền 'manage_permissions' (Owner).
 *
 * POST tới permissions_process.php với action=update_role.
 *
 * Không truy vấn database trong file này.
 */


// Phòng trường hợp trang gọi chưa truyền biến.
if (!isset($actorMembership)) {
    $actorMembership = false;
}
if (!isset($members) || !is_array($members)) {
    $members = [];
}
if (!isset($allowedActions) || !is_array($allowedActions)) {
    $allowedActions = [];
}
if (!isset($canManagePermissions)) {
    $canManagePermissions = false;
}


// Thông báo lỗi từ permissions_process.php (redirect ?error=...).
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


<?php if (!is_array($actorMembership) || $actorMembership === []): ?>
    <!-- Người dùng chưa thuộc nhóm gia đình nào. -->
    <div class="alert alert-warning mb-0" role="alert">
        Bạn chưa tham gia nhóm gia đình nào.
        <a href="create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
        <a href="invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
    </div>
<?php else: ?>
    <!-- Thẻ tóm tắt vai trò và thao tác được phép. -->
    <div class="card shadow-sm mb-3">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="h5 mb-0">Vai trò của bạn trong nhóm</h2>
                <span class="badge <?php echo $canManagePermissions === true ? 'bg-warning text-dark' : 'bg-secondary'; ?>">
                    <?php echo $canManagePermissions === true ? 'Owner' : 'Member'; ?>
                </span>
            </div>


            <p class="text-muted small mb-2">Các thao tác bạn được phép:</p>
            <ul class="mb-0">
                <?php if (count($allowedActions) === 0): ?>
                    <li class="text-muted small">Không có thao tác nào.</li>
                <?php else: ?>
                    <?php foreach ($allowedActions as $actionLabel): ?>
                        <li><?php echo htmlspecialchars((string) $actionLabel, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>


    <?php if ($canManagePermissions !== true): ?>
        <!-- Thành viên thường: không có quyền phân quyền. -->
        <div class="alert alert-warning" role="alert">
            Bạn đang ở vai trò Member — chỉ chủ nhóm (Owner) mới có quyền thay đổi vai trò thành viên.
        </div>
    <?php endif; ?>


    <!-- Bảng quản lý vai trò thành viên. -->
    <div class="card shadow-sm mb-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Họ và tên</th>
                            <th>Email</th>
                            <th>Vai trò hiện tại</th>
                            <th class="text-center">Thao tác phân quyền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($members) === 0): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">
                                    Chưa có thành viên nào trong nhóm.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($members as $member): ?>
                                <?php
                                $isCreator = ((int) ($member['user_id'] ?? 0) === (int) ($member['created_by'] ?? -1));
                                $isSelf = ((int) ($member['user_id'] ?? 0) === (int) ($actorMembership['user_id'] ?? 0));


                                // Badge vai trò hiển thị.
                                if ($isCreator) {
                                    $roleBadge = '<span class="badge bg-warning text-dark">Owner (Sáng lập)</span>';
                                } elseif (($member['role'] ?? '') === 'admin') {
                                    $roleBadge = '<span class="badge bg-primary">Owner (Quản trị)</span>';
                                } else {
                                    $roleBadge = '<span class="badge bg-secondary">Member</span>';
                                }
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($member['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo $roleBadge; ?></td>
                                    <td class="text-center">
                                        <?php if ($canManagePermissions === true && !$isCreator && !$isSelf): ?>
                                            <form action="permissions_process.php" method="POST"
                                                  class="d-flex gap-2 align-items-center">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="target_user_id"
                                                       value="<?= (int) ($member['user_id'] ?? 0); ?>">
                                                <select name="role" class="form-select form-select-sm">
                                                    <option value="member"
                                                        <?php echo (($member['role'] ?? '') === 'member') ? 'selected' : ''; ?>>
                                                        Member
                                                    </option>
                                                    <option value="admin"
                                                        <?php echo (($member['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>
                                                        Owner (Quản trị)
                                                    </option>
                                                </select>
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-primary text-nowrap">Lưu</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted small">
                                                <?php
                                                if ($isCreator) {
                                                    echo 'Chủ nhóm sáng lập';
                                                } elseif ($isSelf) {
                                                    echo 'Tài khoản của bạn';
                                                } else {
                                                    echo 'Chỉ xem';
                                                }
                                                ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
