<?php


/**
 * Component hiển thị từng thành viên gia đình - một dòng bảng <tr> (US13-05)
 *
 * Chỉ xuất 1 thẻ <tr> với 4 cột <td>. Không chứa <html>, <head>, <body>,
 * <table> và không có nút Xóa thành viên / Đổi quyền (thuộc US14/US15).
 *
 * Biến cần trang cha gán trước khi include:
 * - $member        : 1 dòng từ getFamilyMembersByFamilyId()
 *                    (id, family_id, user_id, role, joined_at, full_name, email, created_by).
 * - $currentUserId : (tùy chọn) id người dùng đang đăng nhập để gắn nhãn "(Bạn)".
 *
 * Cách dùng (trong vòng lặp của trang danh sách thành viên):
 *   <?php foreach ($members as $member): ?>
 *       <?php include __DIR__ . '/../includes/form_family_member.php'; ?>
 *   <?php endforeach; ?>
 *
 * Bootstrap 5 CDN được nạp ở trang cha.
 */


if (isset($member) && is_array($member)) {
    $userId = (int) ($member['user_id'] ?? 0);
    $createdBy = (int) ($member['created_by'] ?? 0);
    $role = (string) ($member['role'] ?? '');


    // Vai trò: người tạo nhóm (Owner) hoặc admin -> badge Owner; còn lại -> Member.
    if ($userId === $createdBy || $role === 'admin') {
        $roleBadge = '<span class="badge bg-warning text-dark">Owner</span>';
    } else {
        $roleBadge = '<span class="badge bg-secondary">Member</span>';
    }


    // Ngày tham gia định dạng d/m/Y H:i.
    $joinedRaw = (string) ($member['joined_at'] ?? '');
    $joinedObj = DateTime::createFromFormat('Y-m-d H:i:s', $joinedRaw);
    $joinedDisplay = ($joinedObj !== false)
        ? $joinedObj->format('d/m/Y H:i')
        : $joinedRaw;


    // Nhãn "(Bạn)" cho thành viên đang đăng nhập.
    $isCurrentUser = isset($currentUserId) && $userId === (int) $currentUserId;
    $youLabel = $isCurrentUser
        ? ' <span class="text-muted small">(Bạn)</span>'
        : '';
    ?>
<tr>
    <td><?php echo htmlspecialchars($member['full_name'] ?? '', ENT_QUOTES, 'UTF-8') . $youLabel; ?></td>
    <td><?php echo htmlspecialchars($member['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo $roleBadge; ?></td>
    <td><?php echo htmlspecialchars($joinedDisplay, ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
    <?php
}
