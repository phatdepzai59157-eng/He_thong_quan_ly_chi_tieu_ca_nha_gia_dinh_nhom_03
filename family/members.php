<?php


/**
 * US13-01 – Trang hiển thị danh sách thành viên gia đình.
 * http://localhost/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 /family/members.php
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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Danh sách thành viên gia đình - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">


<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-9 col-xl-8">


            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <h1 class="h4 mb-0">Danh sách thành viên gia đình</h1>
                <nav class="d-flex flex-wrap gap-2">
                    <a href="create.php" class="btn btn-sm btn-outline-primary">Tạo nhóm gia đình</a>
                    <a href="../transactions/list.php" class="btn btn-sm btn-outline-success">Danh sách giao dịch</a>
                    <a href="../auth/profile.php" class="btn btn-sm btn-outline-secondary">Hồ sơ cá nhân</a>
                    <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Đăng xuất</a>
                </nav>
            </div>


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


            <p class="text-center text-muted small">
                Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
            </p>


        </div>
    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


