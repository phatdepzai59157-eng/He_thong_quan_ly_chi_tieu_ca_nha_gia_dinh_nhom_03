<?php


/**
 * Component hiển thị tình trạng sử dụng một ngân sách (US18-05)
 *
 * Chỉ xuất mã HTML/PHP của THẺ CARD dùng Bootstrap 5 cho một mục theo dõi
 * đơn lẻ từ biến mảng $trackingItem. Không chứa thẻ <html>, <head>, <body>.
 * Không thêm hệ thống cảnh báo vượt ngưỡng (thuộc US19 - không viết ở đây).
 *
 * Cách dùng (từ trang budgets/tracking.php, trong vòng lặp foreach):
 *   <?php foreach ($trackingItems as $trackingItem) { ?>
 *       <?php require __DIR__ . '/../includes/form_budget_tracking.php'; ?>
 *   <?php } ?>
 *   (dùng require, KHÔNG require_once, để hiển thị đầy đủ từng ngân sách)
 *
 * Biến trang gọi gán trước (trong vòng lặp):
 * - $trackingItem : mảng 1 mục theo dõi gồm category_name, month, year,
 *                   scope ('personal'|'family'), usage_percent, progress_percent,
 *                   budget_limit, spent_amount, remaining_amount.
 *
 * Không truy vấn database trong file này.
 */


// Không có dữ liệu -> không xuất gì ra màn hình.
if (!isset($trackingItem) || !is_array($trackingItem) || $trackingItem === []) {
    return;
}


// Phạm vi hiển thị huy hiệu.
$scope = (string) ($trackingItem['scope'] ?? 'personal');
if ($scope === 'family') {
    $scopeBadge = '<span class="badge bg-primary">Gia đình</span>';
} else {
    $scopeBadge = '<span class="badge bg-info text-dark">Cá nhân</span>';
}


$usagePercent = (float) ($trackingItem['usage_percent'] ?? 0);
$progressPercent = (float) ($trackingItem['progress_percent'] ?? 0);
?>
<div class="card shadow-sm mb-3">
    <div class="card-body p-4">


        <!-- Tiêu đề: danh mục + phạm vi + kỳ -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h3 class="h6 mb-0">
                <?= htmlspecialchars(
                    $trackingItem['category_name'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </h3>
            <div class="d-flex align-items-center gap-2">
                <?= $scopeBadge; ?>
                <span class="badge bg-light text-dark border">
                    <?= sprintf(
                        '%02d/%04d',
                        (int) ($trackingItem['month'] ?? 0),
                        (int) ($trackingItem['year'] ?? 0)
                    ); ?>
                </span>
            </div>
        </div>


        <!-- Thanh tiến độ sử dụng -->
        <div class="d-flex align-items-center gap-2 mb-3">
            <div class="progress flex-grow-1"
                 style="height: 20px; width: <?= $progressPercent; ?>%"
                 role="progressbar"
                 aria-valuenow="<?= $progressPercent; ?>"
                 aria-valuemin="0"
                 aria-valuemax="100">
                <div class="progress-bar bg-primary"
                     style="width: <?= $progressPercent; ?>%"
                     role="progressbar"
                     aria-valuenow="<?= $progressPercent; ?>"
                     aria-valuemin="0"
                     aria-valuemax="100">
                    <?= number_format($usagePercent, 1, ',', '.'); ?>%
                </div>
            </div>
        </div>


        <!-- 3 chỉ số: Ngân sách ban đầu / Đã chi tiêu / Còn lại -->
        <div class="row g-2 text-center">
            <div class="col-4">
                <div class="text-muted small">Ngân sách ban đầu</div>
                <div class="fw-semibold">
                    <?= number_format((float) ($trackingItem['budget_limit'] ?? 0), 0, ',', '.'); ?> VNĐ
                </div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Đã chi tiêu</div>
                <div class="fw-semibold text-primary">
                    <?= number_format((float) ($trackingItem['spent_amount'] ?? 0), 0, ',', '.'); ?> VNĐ
                </div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Còn lại</div>
                <div class="fw-semibold">
                    <?= number_format((float) ($trackingItem['remaining_amount'] ?? 0), 0, ',', '.'); ?> VNĐ
                </div>
            </div>
        </div>


    </div>
</div>
