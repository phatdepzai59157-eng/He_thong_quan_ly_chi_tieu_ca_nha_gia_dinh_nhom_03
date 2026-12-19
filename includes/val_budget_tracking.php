<?php


/**
 * Validator + Logic tính toán theo dõi ngân sách (US18-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra tham số và tính toán:
 * - Không có mã HTML giao diện.
 * - Không truy vấn SQL.
 * - Không logic ngưỡng cảnh báo (thuộc US19 - không viết ở đây).
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_personal_budget.php : validatePersonalBudgetInput(), ...
 * - val_family_budget.php   : validateFamilyBudgetOwnerPermission(), ...
 * - val_family_permission.php / val_family_*.php : các hàm khác
 */


/**
 * Kiểm tra tham số theo dõi ngân sách (scope, tháng, năm).
 *
 * @param mixed $scope Phạm vi: 'all' | 'personal' | 'family'.
 * @param mixed $month Tháng (1-12).
 * @param mixed $year  Năm (2000-2100).
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateBudgetTrackingParams($scope, $month, $year): string
{
    $scope = trim((string) $scope);


    if (!in_array($scope, ['all', 'personal', 'family'], true)) {
        return 'Phạm vi theo dõi ngân sách không hợp lệ';
    }


    if (filter_var($month, FILTER_VALIDATE_INT) === false
        || (int) $month < 1
        || (int) $month > 12
    ) {
        return 'Tháng theo dõi phải từ 1 đến 12';
    }


    if (filter_var($year, FILTER_VALIDATE_INT) === false
        || (int) $year < 2000
        || (int) $year > 2100
    ) {
        return 'Năm theo dõi phải từ 2000 đến 2100';
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng hợp lệ.
 *
 * @param mixed $rawParams Mảng tham số thô (scope/month/year).
 * @return array{scope: string, month: int, year: int}
 *         - 'scope' : 'all' | 'personal' | 'family' (mặc định 'all')
 *         - 'month' : int 1-12 (mặc định tháng hiện tại)
 *         - 'year'  : int 2000-2100 (mặc định năm hiện tại)
 */
function normalizeBudgetTrackingParams($rawParams): array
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


    return [
        'scope' => $scope,
        'month' => $month,
        'year' => $year,
    ];
}


/**
 * Tính tình trạng sử dụng của một ngân sách.
 *
 * @param mixed $budgetLimit Hạn mức ngân sách.
 * @param mixed $spentAmount Số tiền đã chi tiêu.
 * @return array{budget_limit: float, spent_amount: float, remaining_amount: float,
 *         usage_percent: float, progress_percent: float}
 *         - remaining_amount : âm nếu chi vượt hạn mức (phản ánh đúng thực tế)
 *         - usage_percent    : phần trăm thực (có thể > 100)
 *         - progress_percent : giới hạn 0-100 cho độ rộng thanh tiến độ
 */
function calculateBudgetUsage($budgetLimit, $spentAmount): array
{
    $limit = max(0.0, round((float) $budgetLimit, 2));
    $spent = max(0.0, round((float) $spentAmount, 2));


    $remaining = round($limit - $spent, 2);


    $usagePercent = ($limit > 0) ? round(($spent / $limit) * 100, 2) : 0.0;
    $progressPercent = min(100.0, max(0.0, $usagePercent));


    return [
        'budget_limit' => $limit,
        'spent_amount' => $spent,
        'remaining_amount' => $remaining,
        'usage_percent' => $usagePercent,
        'progress_percent' => $progressPercent,
    ];
}


/**
 * Tính tổng hợp danh sách các mục theo dõi ngân sách.
 *
 * @param mixed $trackingItems Mảng các mục theo dõi (mỗi mục có
 *                             budget_limit + spent_amount).
 * @return array{total_budget: float, total_spent: float, total_remaining: float,
 *         overall_percent: float, progress_percent: float}
 */
function calculateBudgetTrackingSummary($trackingItems): array
{
    $totalBudget = 0.0;
    $totalSpent = 0.0;


    if (is_array($trackingItems)) {
        foreach ($trackingItems as $item) {
            if (!is_array($item)) {
                continue;
            }
            $totalBudget += (float) ($item['budget_limit'] ?? 0);
            $totalSpent += (float) ($item['spent_amount'] ?? 0);
        }
    }


    $totalRemaining = round($totalBudget - $totalSpent, 2);
    $overallPercent = ($totalBudget > 0)
        ? round(($totalSpent / $totalBudget) * 100, 2)
        : 0.0;
    $progressPercent = min(100.0, max(0.0, $overallPercent));


    return [
        'total_budget' => round($totalBudget, 2),
        'total_spent' => round($totalSpent, 2),
        'total_remaining' => $totalRemaining,
        'overall_percent' => $overallPercent,
        'progress_percent' => $progressPercent,
    ];
}
