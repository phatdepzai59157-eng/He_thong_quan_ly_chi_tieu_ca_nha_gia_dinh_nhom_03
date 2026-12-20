<?php


/**
 * Validator + Logic xác định mức cảnh báo ngân sách (US19-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra tham số và xác định mức cảnh báo:
 * - Không có mã HTML giao diện.
 * - Không truy vấn SQL.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_budget_tracking.php : validateBudgetTrackingParams(),
 *                             normalizeBudgetTrackingParams(),
 *                             calculateBudgetUsage(),
 *                             calculateBudgetTrackingSummary()
 * - val_personal_budget.php / val_family_budget.php : các validate khác
 */


/**
 * Kiểm tra tham số cảnh báo ngân sách (scope, tháng, năm, mức độ).
 *
 * @param mixed $scope Phạm vi: 'all' | 'personal' | 'family'.
 * @param mixed $month Tháng (1-12).
 * @param mixed $year  Năm (2000-2100).
 * @param mixed $level Mức cảnh báo: 'all' | 'safe' | 'warning' | 'exceeded'.
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateBudgetAlertParams($scope, $month, $year, $level = 'all'): string
{
    $scope = trim((string) $scope);


    if (!in_array($scope, ['all', 'personal', 'family'], true)) {
        return 'Phạm vi cảnh báo ngân sách không hợp lệ';
    }


    if (filter_var($month, FILTER_VALIDATE_INT) === false
        || (int) $month < 1
        || (int) $month > 12
    ) {
        return 'Tháng xem cảnh báo phải từ 1 đến 12';
    }


    if (filter_var($year, FILTER_VALIDATE_INT) === false
        || (int) $year < 2000
        || (int) $year > 2100
    ) {
        return 'Năm xem cảnh báo phải từ 2000 đến 2100';
    }


    $level = trim((string) $level);


    if (!in_array($level, ['all', 'safe', 'warning', 'exceeded'], true)) {
        return 'Mức độ cảnh báo không hợp lệ';
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng hợp lệ.
 *
 * @param mixed $rawParams Mảng tham số thô (scope/month/year/level).
 * @return array{scope: string, month: int, year: int, level: string}
 *         - 'scope' : 'all' | 'personal' | 'family'   (mặc định 'all')
 *         - 'month' : int 1-12                        (mặc định tháng hiện tại)
 *         - 'year'  : int 2000-2100                   (mặc định năm hiện tại)
 *         - 'level' : 'all' | 'safe' | 'warning' | 'exceeded' (mặc định 'all')
 */
function normalizeBudgetAlertParams($rawParams): array
{
    $raw = is_array($rawParams) ? $rawParams : [];


    // Scope: chỉ nhận 3 giá trị hợp lệ, còn lại -> 'all'.
    $scope = trim((string) ($raw['scope'] ?? 'all'));
    if (!in_array($scope, ['all', 'personal', 'family'], true)) {
        $scope = 'all';
    }


    // Tháng: ép int, gộp ngoài 1-12 -> tháng hiện tại.
    $month = filter_var($raw['month'] ?? null, FILTER_VALIDATE_INT);
    if ($month === false || $month < 1 || $month > 12) {
        $month = (int) date('n');
    } else {
        $month = (int) $month;
    }


    // Năm: ép int, gộp ngoài 2000-2100 -> năm hiện tại.
    $year = filter_var($raw['year'] ?? null, FILTER_VALIDATE_INT);
    if ($year === false || $year < 2000 || $year > 2100) {
        $year = (int) date('Y');
    } else {
        $year = (int) $year;
    }


    // Level: chỉ nhận 4 giá trị hợp lệ, còn lại -> 'all'.
    $level = trim((string) ($raw['level'] ?? 'all'));
    if (!in_array($level, ['all', 'safe', 'warning', 'exceeded'], true)) {
        $level = 'all';
    }


    return [
        'scope' => $scope,
        'month' => $month,
        'year' => $year,
        'level' => $level,
    ];
}


/**
 * Xác định mức cảnh báo của một ngân sách theo tỷ lệ sử dụng.
 *
 * Ngưỡng mặc định 80% (có thể thay qua $warningThreshold).
 * Phân loại (so sánh trực tiếp $spent > $limit cho mức vượt để tránh sai số):
 * - 'exceeded' : chi vượt hạn mức (spent > limit)
 * - 'warning'  : limit > 0 và usage_percent >= threshold
 * - 'safe'     : còn lại các trường hợp
 *
 * @param mixed $budgetLimit      Hạn mức ngân sách.
 * @param mixed $spentAmount      Số tiền đã chi tiêu.
 * @param float $warningThreshold Ngưỡng cảnh báo (1.0 - 99.99), mặc định 80.0.
 * @return array{budget_limit: float, spent_amount: float, remaining_amount: float,
 *         exceeded_amount: float, usage_percent: float, progress_percent: float,
 *         alert_level: string, alert_label: string, alert_message: string,
 *         badge_class: string, alert_class: string, progress_class: string}
 */
function determineBudgetAlertStatus($budgetLimit, $spentAmount, $warningThreshold = 80.0): array
{
    $limit = max(0.0, round((float) $budgetLimit, 2));
    $spent = max(0.0, round((float) $spentAmount, 2));
    $threshold = max(1.0, min(99.99, (float) $warningThreshold));


    $remaining = round($limit - $spent, 2);


    // Giá trị THÔ (chưa làm tròn) để so sánh ngưỡng cảnh báo, tránh sai số
    // làm tròn đẩy 79.99999% lên 80.0% khiến chỉ báo 'warning' sai lệch.
    $usagePercentRaw = ($limit > 0) ? (($spent / $limit) * 100) : 0.0;
    $usagePercent = round($usagePercentRaw, 2);
    $progressPercent = min(100.0, max(0.0, $usagePercent));
    $exceededAmount = ($limit > 0 && $spent > $limit) ? round($spent - $limit, 2) : 0.0;


    if ($limit > 0 && $spent > $limit) {
        // Vượt hạn mức.
        $alertLevel = 'exceeded';
        $alertLabel = 'Vượt ngân sách';
        $alertMessage = 'Cảnh báo: Chi tiêu đã vượt ngân sách '
            . number_format($exceededAmount, 0, ',', '.') . ' VNĐ.';
        $badgeClass = 'bg-danger';
        $alertClass = 'alert-danger';
        $progressClass = 'bg-danger';
    } elseif ($limit > 0 && $usagePercentRaw >= $threshold) {
        // Sắp đạt giới hạn.
        $alertLevel = 'warning';
        $alertLabel = 'Sắp đạt giới hạn';
        $alertMessage = 'Cảnh báo: Chi tiêu đã đạt '
            . number_format($usagePercent, 1, ',', '.') . '% hạn mức, còn lại '
            . number_format(max(0.0, $remaining), 0, ',', '.') . ' VNĐ.';
        $badgeClass = 'bg-warning text-dark';
        $alertClass = 'alert-warning';
        $progressClass = 'bg-warning';
    } else {
        // An toàn.
        $alertLevel = 'safe';
        $alertLabel = 'An toàn';
        $alertMessage = ($limit > 0)
            ? 'Chi tiêu trong mức an toàn, còn lại '
                . number_format($remaining, 0, ',', '.') . ' VNĐ.'
            : 'Ngân sách hiện chưa đặt hạn mức lớn hơn 0.';
        $badgeClass = 'bg-success';
        $alertClass = 'alert-success';
        $progressClass = 'bg-success';
    }


    return [
        'budget_limit' => $limit,
        'spent_amount' => $spent,
        'remaining_amount' => $remaining,
        'exceeded_amount' => $exceededAmount,
        'usage_percent' => $usagePercent,
        'progress_percent' => $progressPercent,
        'alert_level' => $alertLevel,
        'alert_label' => $alertLabel,
        'alert_message' => $alertMessage,
        'badge_class' => $badgeClass,
        'alert_class' => $alertClass,
        'progress_class' => $progressClass,
    ];
}


/**
 * Thống kê số lượng theo mức cảnh báo của danh sách mục.
 *
 * @param mixed $alertItems Mảng các mục cảnh báo (mỗi mục có 'alert_level').
 * @return array{total_budgets: int, safe_count: int, warning_count: int,
 *         exceeded_count: int, active_alert_count: int}
 */
function summarizeBudgetAlerts($alertItems): array
{
    $totalBudgets = 0;
    $safeCount = 0;
    $warningCount = 0;
    $exceededCount = 0;


    if (is_array($alertItems)) {
        foreach ($alertItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $totalBudgets++;


            $level = (string) ($item['alert_level'] ?? '');
            if ($level === 'exceeded') {
                $exceededCount++;
            } elseif ($level === 'warning') {
                $warningCount++;
            } elseif ($level === 'safe') {
                $safeCount++;
            }
        }
    }


    return [
        'total_budgets' => $totalBudgets,
        'safe_count' => $safeCount,
        'warning_count' => $warningCount,
        'exceeded_count' => $exceededCount,
        'active_alert_count' => $warningCount + $exceededCount,
    ];
}
