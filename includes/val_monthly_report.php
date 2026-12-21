<?php


/**
 * Validator + Logic tổng hợp báo cáo thu chi theo tháng (US22-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra tham số và tổng hợp dữ liệu báo cáo tháng:
 * - Không có mã HTML giao diện.
 * - Không truy vấn SQL.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_finance_summary.php : validateFinanceSummaryParams(),
 *                             normalizeFinanceSummaryParams(),
 *                             calculateBalanceFromTotals(),
 *                             calculateFinanceSummary()
 * - val_category_chart.php  : validateCategoryChartParams(),
 *                             normalizeCategoryChartParams(),
 *                             buildCategoryChartData()
 * - val_budget_alert.php / val_budget_tracking.php : các validate khác
 */


/**
 * Kiểm tra tham số báo cáo tháng (tháng, năm, phạm vi).
 *
 * @param mixed $month Tháng (1-12).
 * @param mixed $year  Năm (2000-2100).
 * @param mixed $scope Phạm vi: 'personal' | 'family'.
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateMonthlyReportParams($month, $year, $scope = 'personal'): string
{
    $scope = trim((string) $scope);


    if (!in_array($scope, ['personal', 'family'], true)) {
        return 'Phạm vi báo cáo tháng không hợp lệ';
    }


    if (filter_var($month, FILTER_VALIDATE_INT) === false
        || (int) $month < 1
        || (int) $month > 12
    ) {
        return 'Tháng báo cáo phải từ 1 đến 12';
    }


    if (filter_var($year, FILTER_VALIDATE_INT) === false
        || (int) $year < 2000
        || (int) $year > 2100
    ) {
        return 'Năm báo cáo phải từ 2000 đến 2100';
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng hợp lệ.
 *
 * @param mixed $rawParams Mảng tham số thô (scope/month/year).
 * @return array{scope: string, month: int, year: int}
 *         - 'scope' : 'personal' | 'family'   (mặc định 'personal')
 *         - 'month' : int 1-12                (mặc định tháng hiện tại)
 *         - 'year'  : int 2000-2100           (mặc định năm hiện tại)
 */
function normalizeMonthlyReportParams($rawParams): array
{
    $raw = is_array($rawParams) ? $rawParams : [];


    // Scope: chỉ nhận 2 giá trị hợp lệ, còn lại -> 'personal'.
    $scope = trim((string) ($raw['scope'] ?? 'personal'));
    if (!in_array($scope, ['personal', 'family'], true)) {
        $scope = 'personal';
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
 * Tổng hợp báo cáo thu chi của một kỳ (tháng) từ tổng thu/chi + số giao dịch.
 *
 * @param mixed $totalIncome      Tổng thu nhập.
 * @param mixed $totalExpense     Tổng chi tiêu.
 * @param mixed $incomeCount      Số giao dịch thu (mặc định 0).
 * @param mixed $expenseCount     Số giao dịch chi (mặc định 0).
 * @param mixed $transactionCount Tổng giao dịch (null = income_count + expense_count).
 * @return array{total_income: float, total_expense: float, balance: float,
 *         saving_rate: float, balance_status: string, income_count: int,
 *         expense_count: int, transaction_count: int}
 *         - 'balance_status': 'positive' | 'negative' | 'neutral'
 */
function buildMonthlyReportSummary(
    $totalIncome,
    $totalExpense,
    $incomeCount = 0,
    $expenseCount = 0,
    $transactionCount = null
): array {
    $income = max(0.0, round((float) $totalIncome, 2));
    $expense = max(0.0, round((float) $totalExpense, 2));
    $inCount = max(0, (int) $incomeCount);
    $exCount = max(0, (int) $expenseCount);
    $txCount = ($transactionCount === null)
        ? ($inCount + $exCount)
        : max(0, (int) $transactionCount);


    $balance = round($income - $expense, 2);


    $savingRate = ($income > 0) ? round(($balance / $income) * 100, 2) : 0.0;


    if ($balance > 0) {
        $balanceStatus = 'positive';
    } elseif ($balance < 0) {
        $balanceStatus = 'negative';
    } else {
        $balanceStatus = 'neutral';
    }


    return [
        'total_income' => $income,
        'total_expense' => $expense,
        'balance' => $balance,
        'saving_rate' => $savingRate,
        'balance_status' => $balanceStatus,
        'income_count' => $inCount,
        'expense_count' => $exCount,
        'transaction_count' => $txCount,
    ];
}


/**
 * So sánh chênh lệch báo cáo tháng hiện tại với tháng trước.
 *
 * @param mixed $currentReport  Mảng báo cáo kỳ hiện tại (buildMonthlyReportSummary).
 * @param mixed $previousReport Mảng báo cáo kỳ trước (buildMonthlyReportSummary).
 * @return array{income_diff: float, expense_diff: float, balance_diff: float}
 */
function calculateMonthlyBalanceChange($currentReport, $previousReport): array
{
    $current = is_array($currentReport) ? $currentReport : [];
    $previous = is_array($previousReport) ? $previousReport : [];


    return [
        'income_diff' => round(
            (float) ($current['total_income'] ?? 0) - (float) ($previous['total_income'] ?? 0),
            2
        ),
        'expense_diff' => round(
            (float) ($current['total_expense'] ?? 0) - (float) ($previous['total_expense'] ?? 0),
            2
        ),
        'balance_diff' => round(
            (float) ($current['balance'] ?? 0) - (float) ($previous['balance'] ?? 0),
            2
        ),
    ];
}
