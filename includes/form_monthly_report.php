<?php


/**
 * Component form chọn kỳ + bảng báo cáo thu chi hàng tháng (US22-05)
 *
 * Chỉ xuất mã HTML/PHP dùng Bootstrap 5 cho:
 * - Form chọn phạm vi/tháng/năm.
 * - Bảng tổng hợp thu chi hàng tháng (kèm chênh lệch tháng trước).
 * - Bảng các khoản chi tiêu lớn nhất trong tháng.
 * Không chứa thẻ <html>, <head>, <body>.
 * Không nút xuất Excel/PDF, không biểu đồ (US21).
 *
 * Cách dùng (từ trang reports/monthly.php, trong thẻ Card):
 *   <?php require_once __DIR__ . '/../includes/form_monthly_report.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $filters              : normalizeMonthlyReportParams() (scope, month, year).
 * - $errorMessage         : validateMonthlyReportParams() (chuỗi rỗng nếu OK).
 * - $membership           : getMonthlyReportFamilyMembershipByUser() hoặc false.
 * - $report               : buildMonthlyReportSummary() kỳ hiện tại.
 * - $previousPeriodLabel  : nhãn kỳ trước, ví dụ "Tháng 11/2026".
 * - $monthComparison      : calculateMonthlyBalanceChange().
 * - $topExpenses          : mảng top chi tiêu trong tháng.
 *
 * Không truy vấn database trong file này.
 * Không sửa file này khi US22 đã hoàn thành (theo yêu cầu kiểm tra trước).
 */


// Giá trị mặc định an toàn.
$reportFilters = isset($filters) && is_array($filters) ? $filters : [];
$formScope = (string) ($reportFilters['scope'] ?? 'personal');
$formMonth = (int) ($reportFilters['month'] ?? date('n'));
$formYear = (int) ($reportFilters['year'] ?? date('Y'));


$reportData = (isset($report) && is_array($report)) ? $report : [
    'total_income' => 0.0,
    'total_expense' => 0.0,
    'balance' => 0.0,
    'saving_rate' => 0.0,
    'balance_status' => 'neutral',
    'income_count' => 0,
    'expense_count' => 0,
    'transaction_count' => 0,
];
$comparison = (isset($monthComparison) && is_array($monthComparison)) ? $monthComparison : [
    'income_diff' => 0.0,
    'expense_diff' => 0.0,
    'balance_diff' => 0.0,
];
$topList = (isset($topExpenses) && is_array($topExpenses)) ? $topExpenses : [];
$membershipData = (isset($membership)) ? $membership : null;
$previousLabel = (isset($previousPeriodLabel) && is_string($previousPeriodLabel))
    ? $previousPeriodLabel
    : '';


// Hiển thị chênh lệch: kèm '+' nếu > 0.
$formatDiff = function ($value): string {
    $num = (float) $value;
    $sign = ($num > 0) ? '+' : '';
    return $sign . number_format($num, 0, ',', '.') . ' VNĐ';
};
?>
<!-- Phần 1: Form chọn kỳ báo cáo -->
<form action="monthly.php" method="GET" class="row g-3 align-items-end mb-4">
    <div class="col-6 col-md-3">
        <label for="report_scope" class="form-label small">Phạm vi</label>
        <select name="scope" id="report_scope" class="form-select form-select-sm">
            <option value="personal" <?= ($formScope === 'personal') ? 'selected' : ''; ?>>
                Cá nhân
            </option>
            <option value="family" <?= ($formScope === 'family') ? 'selected' : ''; ?>>
                Gia đình
            </option>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label for="report_month" class="form-label small">Tháng</label>
        <select name="month" id="report_month" class="form-select form-select-sm">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m; ?>" <?= ($formMonth === $m) ? 'selected' : ''; ?>>
                    Tháng <?= $m; ?>
                </option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label for="report_year" class="form-label small">Năm</label>
        <input type="number" name="year" id="report_year" min="2000" max="2100"
               class="form-control form-control-sm" value="<?= $formYear; ?>">
    </div>
    <div class="col-6 col-md-3 d-grid">
        <button type="submit" class="btn btn-sm btn-primary">Xem báo cáo</button>
    </div>
</form>


<?php
// Phần 2: Thông báo lỗi / chưa có nhóm -> dừng hiển thị phần bảng.
if (!empty($errorMessage)) {
    ?>
    <div class="alert alert-danger" role="alert">
        <?= htmlspecialchars((string) $errorMessage, ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <?php
    return;
}


if ($formScope === 'family' && empty($membershipData)) {
    ?>
    <div class="alert alert-info" role="alert">
        Bạn chưa tham gia nhóm gia đình nào nên chưa có báo cáo chi tiêu gia đình.
        <a href="../family/create.php" class="alert-link fw-semibold">Tạo nhóm gia đình</a> hoặc
        <a href="../family/invite.php" class="alert-link fw-semibold">Tham gia bằng mã mời</a>.
    </div>
    <?php
    return;
}
?>


<!-- Phần 3: Bảng báo cáo thu chi hàng tháng -->
<div class="table-responsive">
    <table class="table table-bordered align-middle mb-3">
        <thead class="table-light">
            <tr>
                <th>Nội dung</th>
                <th class="text-end">Số tiền</th>
                <th class="text-center">Số giao dịch</th>
                <th class="text-end text-nowrap">
                    So với <?= htmlspecialchars($previousLabel, ENT_QUOTES, 'UTF-8'); ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-semibold text-success">Tổng thu nhập</td>
                <td class="text-end text-nowrap fw-semibold text-success">
                    <?= number_format((float) ($reportData['total_income'] ?? 0), 0, ',', '.'); ?> VNĐ
                </td>
                <td class="text-center"><?= (int) ($reportData['income_count'] ?? 0); ?></td>
                <td class="text-end text-nowrap">
                    <?= htmlspecialchars(
                        $formatDiff($comparison['income_diff'] ?? 0),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>
            </tr>
            <tr>
                <td class="fw-semibold text-danger">Tổng chi tiêu</td>
                <td class="text-end text-nowrap fw-semibold text-danger">
                    <?= number_format((float) ($reportData['total_expense'] ?? 0), 0, ',', '.'); ?> VNĐ
                </td>
                <td class="text-center"><?= (int) ($reportData['expense_count'] ?? 0); ?></td>
                <td class="text-end text-nowrap">
                    <?= htmlspecialchars(
                        $formatDiff($comparison['expense_diff'] ?? 0),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>
            </tr>
            <?php
            $balanceStatusClass = 'text-secondary';
            if (($reportData['balance_status'] ?? 'neutral') === 'positive') {
                $balanceStatusClass = 'text-success';
            } elseif (($reportData['balance_status'] ?? 'neutral') === 'negative') {
                $balanceStatusClass = 'text-danger';
            }
            ?>
            <tr>
                <td class="fw-semibold">Số dư</td>
                <td class="text-end text-nowrap fw-semibold <?= $balanceStatusClass; ?>">
                    <?= number_format((float) ($reportData['balance'] ?? 0), 0, ',', '.'); ?> VNĐ
                </td>
                <td class="text-center"><?= (int) ($reportData['transaction_count'] ?? 0); ?></td>
                <td class="text-end text-nowrap">
                    <?= htmlspecialchars(
                        $formatDiff($comparison['balance_diff'] ?? 0),
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>


<?php if ((int) ($reportData['transaction_count'] ?? 0) === 0): ?>
    <div class="alert alert-light border" role="alert">
        Chưa có giao dịch nào trong kỳ báo cáo này.
    </div>
<?php endif; ?>


<div class="text-muted small mb-4">
    Tỷ lệ tiết kiệm:
    <?php if ((float) ($reportData['total_income'] ?? 0) > 0): ?>
        <?= number_format((float) ($reportData['saving_rate'] ?? 0), 1, ',', '.'); ?>% thu nhập
    <?php else: ?>
        Chưa có thu nhập
    <?php endif; ?>
</div>


<!-- Phần 4: Các khoản chi tiêu lớn nhất trong tháng -->
<h2 class="h6 fw-semibold mb-3">Các khoản chi tiêu lớn trong tháng</h2>


<?php if (count($topList) === 0): ?>
    <p class="text-muted small mb-0">Chưa có khoản chi tiêu nào trong tháng này.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Ngày giao dịch</th>
                    <th>Danh mục</th>
                    <?php if ($formScope === 'family'): ?>
                        <th>Người chi</th>
                    <?php endif; ?>
                    <th>Ghi chú</th>
                    <th class="text-end">Số tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topList as $item): ?>
                    <tr>
                        <td class="text-nowrap">
                            <?php
                            $dateStr = (string) ($item['transaction_date'] ?? '');
                            $dateOutput = '-';
                            if ($dateStr !== '' && strtotime($dateStr) !== false) {
                                $dateOutput = date('d/m/Y', strtotime($dateStr));
                            }
                            echo htmlspecialchars($dateOutput, ENT_QUOTES, 'UTF-8');
                            ?>
                        </td>
                        <td>
                            <?= htmlspecialchars(
                                (string) ($item['category_name'] ?? ''),
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </td>
                        <?php if ($formScope === 'family'): ?>
                            <td>
                                <?= htmlspecialchars(
                                    (string) ($item['user_name'] ?? ''),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <?php
                            $note = trim((string) ($item['note'] ?? ''));
                            echo ($note !== '')
                                ? htmlspecialchars($note, ENT_QUOTES, 'UTF-8')
                                : '-';
                            ?>
                        </td>
                        <td class="text-end text-danger fw-semibold text-nowrap">
                            <?= number_format((float) ($item['amount'] ?? 0), 0, ',', '.'); ?> VNĐ
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
