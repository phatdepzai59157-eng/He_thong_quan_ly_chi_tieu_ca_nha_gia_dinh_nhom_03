<?php


/**
 * Validator + Logic tính tổng thu, chi và số dư (US20-03)
 *
 * File này chỉ chứa 4 hàm kiểm tra tham số và tính toán thống kê tài chính:
 * - Không có mã HTML giao diện.
 * - Không truy vấn SQL.
 * - Chuỗi lỗi trả về bằng tiếng Việt; hàm trả về "" nếu hợp lệ
 *   (quy ước validator của dự án).
 *
 * Không trùng tên với:
 * - val_budget_tracking.php : validateBudgetTrackingParams(),
 *                             normalizeBudgetTrackingParams(), ...
 * - val_budget_alert.php    : validateBudgetAlertParams(),
 *                             normalizeBudgetAlertParams(),
 *                             determineBudgetAlertStatus(),
 *                             summarizeBudgetAlerts()
 * - val_transaction_filter.php / val_transaction_list.php : các validate khác
 */


/**
 * Kiểm tra tham số thống kê tài chính (scope, kỳ, tháng, năm).
 *
 * @param mixed $scope  Phạm vi: 'personal' | 'family'.
 * @param mixed $period Kỳ thời gian: 'month' | 'year' | 'all'.
 * @param mixed $month  Tháng (kiểm tra khi $period = 'month').
 * @param mixed $year   Năm (kiểm tra khi $period = 'month' hoặc 'year').
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateFinanceSummaryParams($scope, $period, $month, $year): string
{
    $scope = trim((string) $scope);


    if (!in_array($scope, ['personal', 'family'], true)) {
        return 'Phạm vi thống kê không hợp lệ';
    }


    $period = trim((string) $period);


    if (!in_array($period, ['month', 'year', 'all'], true)) {
        return 'Kỳ thời gian thống kê không hợp lệ';
    }


    if ($period === 'month') {
        if (filter_var($month, FILTER_VALIDATE_INT) === false
            || (int) $month < 1
            || (int) $month > 12
        ) {
            return 'Tháng thống kê phải từ 1 đến 12';
        }


        if (filter_var($year, FILTER_VALIDATE_INT) === false
            || (int) $year < 2000
            || (int) $year > 2100
        ) {
            return 'Năm thống kê phải từ 2000 đến 2100';
        }
    }


    if ($period === 'year') {
        if (filter_var($year, FILTER_VALIDATE_INT) === false
            || (int) $year < 2000
            || (int) $year > 2100
        ) {
            return 'Năm thống kê phải từ 2000 đến 2100';
        }
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng hợp lệ.
 *
 * @param mixed $rawParams Mảng tham số thô (scope/period/month/year).
 * @return array{scope: string, period: string, month: int, year: int}
 *         - 'scope'  : 'personal' | 'family'         (mặc định 'personal')
 *         - 'period' : 'month' | 'year' | 'all'      (mặc định 'month')
 *         - 'month'  : int 1-12                      (mặc định tháng hiện tại)
 *         - 'year'   : int 2000-2100                 (mặc định năm hiện tại)
 */
function normalizeFinanceSummaryParams($rawParams): array
{
    $raw = is_array($rawParams) ? $rawParams : [];


    // Scope: chỉ nhận 2 giá trị hợp lệ, còn lại -> 'personal'.
    $scope = trim((string) ($raw['scope'] ?? 'personal'));
    if (!in_array($scope, ['personal', 'family'], true)) {
        $scope = 'personal';
    }


    // Kỳ: chỉ nhận 3 giá trị hợp lệ, còn lại -> 'month'.
    $period = trim((string) ($raw['period'] ?? 'month'));
    if (!in_array($period, ['month', 'year', 'all'], true)) {
        $period = 'month';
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
        'period' => $period,
        'month' => $month,
        'year' => $year,
    ];
}


/**
 * Tính số dư và tỷ lệ tiết kiệm từ tổng thu/chi.
 *
 * @param mixed $totalIncome Tổng thu nhập.
 * @param mixed $totalExpense Tổng chi tiêu.
 * @return array{total_income: float, total_expense: float, balance: float,
 *         saving_rate: float, balance_status: string}
 *         - 'balance_status': 'positive' | 'negative' | 'neutral'
 */
function calculateBalanceFromTotals($totalIncome, $totalExpense): array
{
    $income = max(0.0, round((float) $totalIncome, 2));
    $expense = max(0.0, round((float) $totalExpense, 2));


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
    ];
}


/**
 * Tính thống kê tài chính đầy đủ từ danh sách giao dịch.
 *
 * Duyệt mảng $transactions (mỗi phần tử có 'type' và 'amount'), bỏ qua dòng
 * không hợp lệ hoặc amount <= 0, cộng tổng và đếm cho 'income' / 'expense',
 * rồi tái sử dụng calculateBalanceFromTotals().
 *
 * @param mixed $transactions Mảng giao dịch (hoặc mảng rỗng []).
 * @return array{total_income: float, total_expense: float, balance: float,
 *         saving_rate: float, balance_status: string, income_count: int,
 *         expense_count: int, transaction_count: int}
 */
function calculateFinanceSummary($transactions): array
{
    $totalIncome = 0.0;
    $totalExpense = 0.0;
    $incomeCount = 0;
    $expenseCount = 0;


    if (is_array($transactions)) {
        foreach ($transactions as $txn) {
            if (!is_array($txn)) {
                continue;
            }


            $type = (string) ($txn['type'] ?? '');
            if ($type !== 'income' && $type !== 'expense') {
                continue;
            }


            $amount = filter_var($txn['amount'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($amount === false || $amount <= 0) {
                continue;
            }


            if ($type === 'income') {
                $totalIncome += (float) $amount;
                $incomeCount++;
            } else {
                $totalExpense += (float) $amount;
                $expenseCount++;
            }
        }
    }


    $summary = calculateBalanceFromTotals($totalIncome, $totalExpense);
    $summary['income_count'] = $incomeCount;
    $summary['expense_count'] = $expenseCount;
    $summary['transaction_count'] = $incomeCount + $expenseCount;


    return $summary;
}
