<?php


/**
 * includes/header.php – Đầu trang và thanh Navbar dùng chung (Bootstrap 5.3.3 CDN).
 *
 * Cách dùng (trang cha đã xử lý auth_guard + nạp dữ liệu xong):
 *   <?php $pageTitle = 'Tên trang'; ?>
 *   <?php require_once __DIR__ . '/../includes/header.php'; ?>
 *   ... nội dung trang (nằm bên trong <main class="container py-4"> do file này mở ra) ...
 *   <?php require_once __DIR__ . '/../includes/footer.php'; ?>
 *
 * Biến trang cha có thể gán trước khi include (tùy chọn):
 *   - $pageTitle: tiêu đề cho thẻ <title> (mặc định 'Family Finance').
 *   - $baseUrl:   tiền tố thư mục dự án (mặc định tự xác định, xem bên dưới).
 *
 * Menu Navbar (Sprint 4 – 5 mục):
 *   - "Tổng quan"            -> dashboard/index.php
 *   - Dropdown "Giao dịch"   : Danh sách giao dịch, Thêm thu nhập, Thêm chi tiêu,
 *                              Tìm kiếm & Lọc, Phân loại danh mục
 *   - Dropdown "Gia đình"    : Tạo nhóm, Mời thành viên, Thành viên, Phân quyền, Rời nhóm
 *   - Dropdown "Ngân sách"   : Ngân sách cá nhân, Ngân sách gia đình,
 *                              Theo dõi sử dụng, Cảnh báo ngân sách (dashboard/budget_alerts.php)
 *   - Dropdown "Báo cáo"     : Biểu đồ theo danh mục, Báo cáo thu chi tháng
 *   - Bên phải: tên người dùng, Hồ sơ, nút Đăng xuất (nowrap – không cắt chữ).
 *
 * Quy ước active (Sprint 4): class "active" gắn vào thẻ <a>, KHÔNG gắn vào <li>.
 *
 * Quy ước phiên: $_SESSION['user_id'], $_SESSION['full_name'].
 * Bootstrap JS Bundle tải ở includes/footer.php.
 */


// Chỉ khởi tạo phiên khi chưa khởi tạo.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// ---------------------------------------------------------------- Tiêu đề trang.
if (!isset($pageTitle) || trim((string) $pageTitle) === '') {
    $pageTitle = 'Family Finance';
}


// ------------------------------------------------------------ Tiền tố thư mục.
// Ưu tiên: lấy theo vị trí thật của dự án trên máy chủ
//   DOCUMENT_ROOT = E:/xampp/htdocs  +  thư mục dự án = .../He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03
//   -> $baseUrl = '/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03'
// Fallback (khi không có DOCUMENT_ROOT, ví dụ chạy CLI): so sánh tên thư mục
// dự án với SCRIPT_NAME (vd: /He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03/transactions/list.php -> '/He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03').
// Nhờ vậy trang vẫn hoạt động đúng nếu thư mục dự án được đổi tên
// (vd: He_thong_quan_ly_chi_tieu_ca_nha_gia_dinh_nhom_03 theo README §4).
if (!isset($baseUrl)) {
    $projectRoot = str_replace('\\', '/', dirname(__DIR__)); // thư mục gốc dự án
    $docRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\'));


    $baseUrl = '';
    $resolved = false;


    if ($docRoot !== '' && stripos($projectRoot, $docRoot) === 0) {
        $rest = substr($projectRoot, strlen($docRoot));
        if ($rest === '' || $rest[0] === '/') {
            $baseUrl = $rest;
            $resolved = true;
        }
    }


    if (!$resolved) {
        $folder = basename($projectRoot);
        $scriptName = '/' . ltrim(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($folder !== '' && strpos($scriptName, '/' . $folder . '/') === 0) {
            $baseUrl = '/' . $folder;
        }
    }


    $baseUrl = rtrim($baseUrl, '/');
}


// ------------------------------------------------------------ Trang đang mở.
$currentScript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));


/** Đánh dấu menu đang mở (đối chiếu theo đuôi đường dẫn trang). */
$isActivePage = static function (string $path) use ($currentScript): bool {
    return $currentScript !== '' && str_ends_with($currentScript, $path);
};


/** Đánh dấu nhóm menu (dropdown) đang mở theo thư mục trang. */
$isActiveGroup = static function (string $folder) use ($currentScript): bool {
    return $currentScript !== '' && str_contains($currentScript, '/' . trim($folder, '/') . '/');
};


$fullName = (string) ($_SESSION['full_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> - Family Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">


<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand fw-semibold" href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/dashboard/index.php">
            Family Finance
        </a>


        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ffMainNav"
                aria-controls="ffMainNav" aria-expanded="false" aria-label="Mở menu điều hướng">
            <span class="navbar-toggler-icon"></span>
        </button>


        <div class="collapse navbar-collapse" id="ffMainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <!-- Mục 1: Tổng quan -->
                <li class="nav-item">
                    <a class="nav-link<?php echo $isActivePage('/dashboard/index.php') ? ' active' : ''; ?>"
                       href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/dashboard/index.php">Tổng quan</a>
                </li>


                <!-- Mục 2: Dropdown Giao dịch -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?php echo $isActiveGroup('transactions') ? ' active' : ''; ?>"
                       href="#" role="button" data-bs-toggle="dropdown"
                       aria-expanded="false">Giao dịch</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item<?php echo $isActivePage('/transactions/list.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/transactions/list.php">Danh sách giao dịch</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/transactions/add_income.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/transactions/add_income.php">Thêm thu nhập</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/transactions/add_expense.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/transactions/add_expense.php">Thêm chi tiêu</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/transactions/search.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/transactions/search.php">Tìm kiếm &amp; Lọc</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/transactions/categories.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/transactions/categories.php">Phân loại danh mục</a></li>
                    </ul>
                </li>


                <!-- Mục 3: Dropdown Gia đình -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?php echo $isActiveGroup('family') ? ' active' : ''; ?>"
                       href="#" role="button" data-bs-toggle="dropdown"
                       aria-expanded="false">Gia đình</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item<?php echo $isActivePage('/family/create.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/family/create.php">Tạo nhóm</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/family/invite.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/family/invite.php">Mời thành viên</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/family/members.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/family/members.php">Thành viên</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/family/permissions.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/family/permissions.php">Phân quyền</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/family/leave.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/family/leave.php">Rời nhóm</a></li>
                    </ul>
                </li>


                <!-- Mục 4: Dropdown Ngân sách (gồm cả Cảnh báo ngân sách ở dashboard/) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?php echo ($isActiveGroup('budgets')
                        || $isActivePage('/dashboard/budget_alerts.php')) ? ' active' : ''; ?>"
                       href="#" role="button" data-bs-toggle="dropdown"
                       aria-expanded="false">Ngân sách</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item<?php echo $isActivePage('/budgets/personal.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/budgets/personal.php">Ngân sách cá nhân</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/budgets/family.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/budgets/family.php">Ngân sách gia đình</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/budgets/tracking.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/budgets/tracking.php">Theo dõi sử dụng</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/dashboard/budget_alerts.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/dashboard/budget_alerts.php">Cảnh báo ngân sách</a></li>
                    </ul>
                </li>


                <!-- Mục 5: Dropdown Báo cáo -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?php echo $isActiveGroup('reports') ? ' active' : ''; ?>"
                       href="#" role="button" data-bs-toggle="dropdown"
                       aria-expanded="false">Báo cáo</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item<?php echo $isActivePage('/reports/category_chart.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/reports/category_chart.php">Biểu đồ theo danh mục</a></li>
                        <li><a class="dropdown-item<?php echo $isActivePage('/reports/monthly.php') ? ' active' : ''; ?>"
                               href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/reports/monthly.php">Báo cáo thu chi tháng</a></li>
                    </ul>
                </li>
            </ul>


            <!-- Bên phải: tên người dùng, Hồ sơ, Đăng xuất -->
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if ($fullName !== ''): ?>
                <li class="nav-item">
                    <span class="navbar-text ff-user-name">
                        Xin chào, <strong><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></strong>
                    </span>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link<?php echo $isActivePage('/auth/profile.php') ? ' active' : ''; ?>"
                       href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/auth/profile.php">Hồ sơ</a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-outline-light btn-sm ff-logout ms-lg-2"
                       href="<?php echo htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8'); ?>/auth/logout.php">Đăng xuất</a>
                </li>
            </ul>
        </div>
    </div>
</nav>


<main class="container py-4">


