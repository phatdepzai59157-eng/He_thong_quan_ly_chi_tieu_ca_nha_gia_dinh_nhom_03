<?php


/**
 * US13-01 – Trang hiển thị danh sách thành viên gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/family/members.php
 *
 * - require members_process.php (US13-02): xác thực đăng nhập, kiểm tra quyền
 *   thuộc nhóm và nạp sẵn $family, $members, $membership, $currentUserId,
 *   $errorMessage.
 * - Nếu có lỗi: Alert + nút chuyển tới create.php.
 * - Nếu hợp lệ: Card thông tin nhóm + bảng 4 cột, từng dòng xuất bằng
 *   includes/form_family_member.php (US13-05, dùng require trong vòng lặp).
 *
 * Không có: mời thành viên (US12), rời nhóm (US14), đổi vai trò (US15).
 * Không sửa đổi file US11.
 *
 * Phụ thuộc (đã tồn tại):
 * - family/members_process.php (US13-02)
 * - includes/form_family_member.php (US13-05)
 * - create.php, ../transactions/list.php, ../auth/profile.php, ../auth/logout.php
 */


require_once __DIR__ . '/members_process.php';


// Lỗi truy cập (hoặc chưa có nhóm) -> hiển thị Alert thay vì bảng.
$hasError = ($errorMessage !== '' || $family === false);
?>
<?php $pageTitle = 'Danh sách thành viên gia đình'; ?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
    <h1 class="h4 mb-2">Danh sách thành viên gia đình</h1>


    <nav class="nav nav-pills ff-subnav mb-4" aria-label="Điều hướng nhóm trang Gia đình">
        <a class="nav-link" href="create.php">Nhóm của tôi</a>
        <a class="nav-link" href="invite.php">Mời &amp; Tham gia</a>
        <a class="nav-link active" href="members.php">Thành viên</a>
        <a class="nav-link" href="permissions.php">Phân quyền</a>
        <a class="nav-link" href="leave.php">Rời nhóm</a>
    </nav>
    <p class="text-muted small mb-4">
        Xem danh sách thành viên, vai trò và ngày tham gia của nhóm gia đình.
    </p>


    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">


            <?php if ($hasError): ?>
                <!-- Lỗi truy cập / chưa có nhóm gia đình. -->
                <div class="alert alert-warning d-flex flex-column align-items-start gap-2" role="alert">
                    <span><?php echo htmlspecialchars(
                        $errorMessage !== '' ? $errorMessage : 'Không thể tải danh sách thành viên gia đình',
                        ENT_QUOTES, 'UTF-8'
                    ); ?></span>
                    <a href="create.php" class="btn btn-sm btn-primary w-auto">Tạo nhóm gia đình</a>
                </div>
            <?php else: ?>
                <!-- Thông tin nhóm gia đình. -->
                <div class="card shadow-sm mb-3">
                    <div class="card-header bg-white"><strong>Thông tin nhóm gia đình</strong></div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <strong>Tên nhóm:</strong>
                                <?php echo htmlspecialchars($family['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </li>
                            <li class="mb-2">
                                <strong>Mã mời gia đình:</strong>
                                <span class="badge bg-secondary">
                                    <?php echo htmlspecialchars($family['invite_code'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </li>
                            <li>
                                <strong>Tổng số thành viên:</strong>
                                <?php echo (int) count($members); ?>
                            </li>
                        </ul>
                    </div>
                </div>


                <!-- Bảng danh sách thành viên. -->
                <div class="card shadow-sm mb-3">
                    <div class="card-body p-0">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Họ và tên</th>
                                    <th>Email</th>
                                    <th>Vai trò</th>
                                    <th>Ngày tham gia</th>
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
                                        <?php require __DIR__ . '/../includes/form_family_member.php'; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>


        </div>
    </div>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>


