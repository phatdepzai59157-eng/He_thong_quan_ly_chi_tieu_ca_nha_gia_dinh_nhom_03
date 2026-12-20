<?php


/**
 * Component lưới 3 thẻ thống kê tài chính (US20-05)
 *
 * Chỉ xuất mã HTML/PHP của lưới 3 thẻ Card dùng Bootstrap 5 từ biến mảng
 * $summary. Không chứa thẻ <html>, <head>, <body>.
 * Không biểu đồ danh mục (US21), không bảng cảnh báo ngân sách (US19).
 *
 * Cách dùng (từ trang dashboard/index.php):
 *   <?php require_once __DIR__ . '/../includes/form_finance_summary.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $summary     : mảng calculateFinanceSummary() gồm total_income,
 *                  total_expense, balance, saving_rate, balance_status,
 *                  income_count, expense_count, transaction_count.
 *                  (Nếu chưa có -> khởi tạo mặc định 0 an toàn.)
 * - $periodLabel : nhãn kỳ thống kê, ví dụ "Tháng 12/2026" (tùy chọn).
 *
 * Không truy vấn database trong file này.
 * Không sửa file này khi US20 đã hoàn thành (theo yêu cầu kiểm tra trước).
 */


// Thiếu biến $summary -> khởi tạo giá trị mặc định 0 an toàn.
if (!isset($summary) || !is_array($summary)) {
    $summary = [
        'total_income' => 0.0,
        'total_expense' => 0.0,
        'balance' => 0.0,
        'saving_rate' => 0.0,
        'balance_status' => 'neutral',
        'income_count' => 0,
        'expense_count' => 0,
        'transaction_count' => 0,
    ];
}


$totalIncome = (float) ($summary['total_income'] ?? 0);
$totalExpense = (float) ($summary['total_expense'] ?? 0);
$balance = (float) ($summary['balance'] ?? 0);
$savingRate = (float) ($summary['saving_rate'] ?? 0);
$incomeCount = (int) ($summary['income_count'] ?? 0);
$expenseCount = (int) ($summary['expense_count'] ?? 0);


// Nhãn kỳ thống kê (nếu có).
$periodLabelText = '';
if (isset($periodLabel) && is_string($periodLabel) && $periodLabel !== '') {
    $periodLabelText = '<div class="text-muted small mb-2">'
        . htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8')
        . '</div>';
}


// Màu thẻ Số dư theo balance_status.
$balanceStatus = (string) ($summary['balance_status'] ?? 'neutral');
if ($balanceStatus === 'positive') {
    $balanceBorderClass = 'border-success';
    $balanceTextClass = 'text-success';
} elseif ($balanceStatus === 'negative') {
    $balanceBorderClass = 'border-danger';
    $balanceTextClass = 'text-danger';
} else {
    $balanceBorderClass = 'border-secondary';
    $balanceTextClass = 'text-secondary';
}


// Dấu +/- cho số dư.
$balancePrefix = ($balance > 0) ? '+' : '';
?>
<div class="row g-3">


    <!-- Thẻ 1: Tổng thu nhập -->
    <div class="col-12 col-md-4">
        <div class="card h-100 border-start border-4 border-success shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success">Thu</span>
                    <span class="fw-semibold">Tổng thu nhập</span>
                </div>
                <?= $periodLabelText; ?>
                <div class="fs-4 fw-bold text-success">
                    +<?= number_format($totalIncome, 0, ',', '.'); ?> VNĐ
                </div>
                <div class="text-muted small mt-1">
                    <?= $incomeCount; ?> giao dịch thu
                </div>
            </div>
        </div>
    </div>


    <!-- Thẻ 2: Tổng chi tiêu -->
    <div class="col-12 col-md-4">
        <div class="card h-100 border-start border-4 border-danger shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-danger">Chi</span>
                    <span class="fw-semibold">Tổng chi tiêu</span>
                </div>
                <?= $periodLabelText; ?>
                <div class="fs-4 fw-bold text-danger">
                    -<?= number_format($totalExpense, 0, ',', '.'); ?> VNĐ
                </div>
                <div class="text-muted small mt-1">
                    <?= $expenseCount; ?> giao dịch chi
                </div>
            </div>
        </div>
    </div>


    <!-- Thẻ 3: Số dư -->
    <div class="col-12 col-md-4">
        <div class="card h-100 border-start border-4 <?= $balanceBorderClass; ?> shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-secondary">Số dư</span>
                    <span class="fw-semibold">Số dư</span>
                </div>
                <?= $periodLabelText; ?>
                <div class="fs-4 fw-bold <?= $balanceTextClass; ?>">
                    <?= $balancePrefix; ?><?= number_format($balance, 0, ',', '.'); ?> VNĐ
                </div>
                <div class="text-muted small mt-1">
                    <?php if ($totalIncome > 0): ?>
                        Tỷ lệ tiết kiệm:
                        <?= number_format($savingRate, 1, ',', '.'); ?>% thu nhập
                    <?php else: ?>
                        Chưa có thu nhập
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>


</div>
