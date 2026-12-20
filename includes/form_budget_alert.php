<?php


/**
 * Component hiển thị cảnh báo một ngân sách (US19-05)
 *
 * Chỉ xuất mã HTML/PHP của THẺ CARD dùng Bootstrap 5 cho một mục cảnh báo
 * đơn lẻ từ biến mảng $alertItem. Không chứa thẻ <html>, <head>, <body>.
 *
 * Cách dùng (từ trang dashboard/budget_alerts.php, trong vòng lặp foreach):
 *   <?php foreach ($alertItems as $alertItem) { ?>
 *       <?php require __DIR__ . '/../includes/form_budget_alert.php'; ?>
 *   <?php } ?>
 *   (dùng require, KHÔNG require_once, để hiển thị đầy đủ từng cảnh báo)
 *
 * Biến trang gọi gán trước (trong vòng lặp):
 * - $alertItem : mảng 1 mục cảnh báo gồm category_name, month, year,
 *                scope ('personal'|'family'), badge_class, alert_label,
 *                alert_message, alert_class, progress_class, progress_percent,
 *                usage_percent, budget_limit, spent_amount, remaining_amount,
 *                exceeded_amount, alert_level.
 *
 * Không truy vấn database trong file này.
 * Không sửa file này khi US19 đã hoàn thành (theo yêu cầu kiểm tra trước).
 */


// Không có dữ liệu -> không xuất gì ra màn hình.
if (!isset($alertItem) || !is_array($alertItem) || $alertItem === []) {
    return;
}


// Phạm vi hiển thị huy hiệu.
$scope = (string) ($alertItem['scope'] ?? 'personal');
if ($scope === 'family') {
    $scopeBadge = '<span class="badge bg-primary">Gia đình</span>';
} else {
    $scopeBadge = '<span class="badge bg-info text-dark">Cá nhân</span>';
}


$alertLevel = (string) ($alertItem['alert_level'] ?? 'safe');
$budgetLimit = (float) ($alertItem['budget_limit'] ?? 0);
$spentAmount = (float) ($alertItem['spent_amount'] ?? 0);
$remainingAmount = (float) ($alertItem['remaining_amount'] ?? 0);
$exceededAmount = (float) ($alertItem['exceeded_amount'] ?? 0);
?>
<div class="card shadow-sm mb-3">
    <div class="card-body p-4">


        <!-- Tiêu đề: danh mục + kỳ + phạm vi + mức cảnh báo -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h3 class="h6 mb-0">
                <?= htmlspecialchars(
                    $alertItem['category_name'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </h3>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-light text-dark border">
                    <?= sprintf(
                        '%02d/%04d',
                        (int) ($alertItem['month'] ?? 0),
                        (int) ($alertItem['year'] ?? 0)
                    ); ?>
                </span>
                <?= $scopeBadge; ?>
                <span class="badge <?= htmlspecialchars(
                    $alertItem['badge_class'] ?? 'bg-secondary',
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>">
                    <?= htmlspecialchars(
                        $alertItem['alert_label'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </span>
            </div>
        </div>


        <!-- Hộp thông báo cảnh báo -->
        <div class="alert <?= htmlspecialchars(
            $alertItem['alert_class'] ?? 'alert-secondary',
            ENT_QUOTES,
            'UTF-8'
        ); ?> py-2 mb-3" role="alert">
            <?= htmlspecialchars(
                $alertItem['alert_message'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            ); ?>
        </div>


        <!-- Thanh tiến độ sử dụng -->
        <div class="progress mb-3"
             style="height: 20px; width: <?= (float) ($alertItem['progress_percent'] ?? 0); ?>%"
             role="progressbar"
             aria-valuenow="<?= (float) ($alertItem['progress_percent'] ?? 0); ?>"
             aria-valuemin="0"
             aria-valuemax="100">
            <div class="progress-bar <?= htmlspecialchars(
                $alertItem['progress_class'] ?? 'bg-success',
                ENT_QUOTES,
                'UTF-8'
            ); ?>"
                 style="width: <?= (float) ($alertItem['progress_percent'] ?? 0); ?>%"
                 role="progressbar"
                 aria-valuenow="<?= (float) ($alertItem['progress_percent'] ?? 0); ?>"
                 aria-valuemin="0"
                 aria-valuemax="100">
                <?= number_format((float) ($alertItem['usage_percent'] ?? 0), 1, ',', '.'); ?>%
            </div>
        </div>


        <!-- 3 chỉ số: Ngân sách ban đầu / Đã chi tiêu / Còn lại -->
        <div class="row g-2 text-center">
            <div class="col-4">
                <div class="text-muted small">Ngân sách ban đầu</div>
                <div class="fw-semibold">
                    <?= number_format($budgetLimit, 0, ',', '.'); ?> VNĐ
                </div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Đã chi tiêu</div>
                <div class="fw-semibold text-primary">
                    <?= number_format($spentAmount, 0, ',', '.'); ?> VNĐ
                </div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Còn lại</div>
                <div class="fw-semibold <?= ($alertLevel === 'exceeded') ? 'text-danger' : ''; ?>">
                    <?= number_format($remainingAmount, 0, ',', '.'); ?> VNĐ
                    <?php if ($alertLevel === 'exceeded' && $exceededAmount > 0): ?>
                        <div class="small text-danger">
                            Vượt <?= number_format($exceededAmount, 0, ',', '.'); ?> VNĐ
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>


    </div>
</div>
