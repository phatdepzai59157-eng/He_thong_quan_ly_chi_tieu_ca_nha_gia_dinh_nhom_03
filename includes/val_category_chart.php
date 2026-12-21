<?php


/**
 * Validator + Logic tổng hợp chi tiêu theo danh mục (US21-03)
 *
 * File này chỉ chứa 3 hàm kiểm tra tham số và tổng hợp dữ liệu biểu đồ:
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
 * - val_budget_alert.php    : validateBudgetAlertParams(), ...
 * - val_budget_tracking.php : validateBudgetTrackingParams(), ...
 * - val_category.php        : validate các thao tác danh mục (US09).
 */


/**
 * Bảng màu HEX cố định cho các danh mục trong biểu đồ.
 */
const CATEGORY_CHART_COLORS = [
    '#4e79a7',
    '#f28e2b',
    '#e15759',
    '#76b7b2',
    '#59a14f',
    '#edc948',
    '#b07aa1',
    '#ff9da7',
    '#9c755f',
    '#bab0ac',
];


/**
 * Kiểm tra tham số biểu đồ chi tiêu theo danh mục.
 *
 * @param mixed $scope     Phạm vi: 'personal' | 'family'.
 * @param mixed $month     Tháng (1-12).
 * @param mixed $year      Năm (2000-2100).
 * @param mixed $chartType Loại biểu đồ: 'doughnut' | 'pie' | 'bar'.
 * @return string Chuỗi lỗi tiếng Việt đầu tiên gặp phải; "" nếu hợp lệ.
 */
function validateCategoryChartParams($scope, $month, $year, $chartType = 'doughnut'): string
{
    $scope = trim((string) $scope);


    if (!in_array($scope, ['personal', 'family'], true)) {
        return 'Phạm vi thống kê biểu đồ không hợp lệ';
    }


    if (filter_var($month, FILTER_VALIDATE_INT) === false
        || (int) $month < 1
        || (int) $month > 12
    ) {
        return 'Tháng thống kê biểu đồ phải từ 1 đến 12';
    }


    if (filter_var($year, FILTER_VALIDATE_INT) === false
        || (int) $year < 2000
        || (int) $year > 2100
    ) {
        return 'Năm thống kê biểu đồ phải từ 2000 đến 2100';
    }


    $chartType = trim((string) $chartType);


    if (!in_array($chartType, ['doughnut', 'pie', 'bar'], true)) {
        return 'Loại biểu đồ không hợp lệ';
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng hợp lệ.
 *
 * @param mixed $rawParams Mảng tham số thô (scope/month/year/chart_type).
 * @return array{scope: string, month: int, year: int, chart_type: string}
 *         - 'scope'      : 'personal' | 'family'         (mặc định 'personal')
 *         - 'month'      : int 1-12                      (mặc định tháng hiện tại)
 *         - 'year'       : int 2000-2100                 (mặc định năm hiện tại)
 *         - 'chart_type' : 'doughnut' | 'pie' | 'bar'    (mặc định 'doughnut')
 */
function normalizeCategoryChartParams($rawParams): array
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


    // Kiểu biểu đồ: chỉ nhận 3 giá trị hợp lệ, còn lại -> 'doughnut'.
    $chartType = trim((string) ($raw['chart_type'] ?? 'doughnut'));
    if (!in_array($chartType, ['doughnut', 'pie', 'bar'], true)) {
        $chartType = 'doughnut';
    }


    return [
        'scope' => $scope,
        'month' => $month,
        'year' => $year,
        'chart_type' => $chartType,
    ];
}


/**
 * Tổng hợp dữ liệu biểu đồ chi tiêu theo danh mục từ mảng dòng thô.
 *
 * Quy tắc:
 * - Bỏ qua dòng total_amount <= 0 hoặc loại giao dịch khác 'expense'
 *   (nếu dòng có khóa 'type').
 * - Gộp dòng trùng category_id (hoặc trùng category_name khi không có
 *   category_id): cộng tổng tiền và số giao dịch.
 * - Sắp xếp giảm dần theo total_amount; bằng nhau thì tăng dần theo
 *   category_name (strcmp).
 * - Gán màu theo thứ tự bảng màu HEX cố định (lặp lại bằng chia lấy dư).
 * - percentage = round((amount / totalExpense) * 100, 2).
 *
 * @param mixed $rows Mảng dòng dữ liệu (category_id, category_name,
 *                    total_amount, transaction_count; khóa 'type' tùy chọn).
 * @return array{total_expense: float, total_transactions: int,
 *         category_count: int, top_category: array|null,
 *         items: array, labels: array, values: array, colors: array,
 *         percentages: array}
 */
function buildCategoryChartData($rows): array
{
    $palette = CATEGORY_CHART_COLORS;


    // Gộp theo category_id (hoặc category_name khi thiếu category_id).
    $merged = [];
    if (is_array($rows)) {
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }


            // Chỉ thống kê giao dịch chi tiêu.
            if (isset($row['type']) && (string) $row['type'] !== 'expense') {
                continue;
            }


            $amount = filter_var($row['total_amount'] ?? null, FILTER_VALIDATE_FLOAT);
            if ($amount === false || $amount <= 0) {
                continue;
            }


            $categoryId = isset($row['category_id']) ? (int) $row['category_id'] : 0;
            $categoryName = trim((string) ($row['category_name'] ?? ''));
            $txnCount = (int) ($row['transaction_count'] ?? 0);


            $key = ($categoryId > 0)
                ? 'id:' . $categoryId
                : 'name:' . $categoryName;


            if (isset($merged[$key])) {
                $merged[$key]['total_amount'] += (float) $amount;
                $merged[$key]['transaction_count'] += $txnCount;
            } else {
                $merged[$key] = [
                    'category_id' => $categoryId,
                    'category_name' => $categoryName,
                    'total_amount' => (float) $amount,
                    'transaction_count' => $txnCount,
                ];
            }
        }
    }


    // Sắp xếp: giảm dần theo tổng tiền, bằng nhau thì tăng dần theo tên.
    $items = array_values($merged);
    usort($items, function ($a, $b) {
        $cmp = $b['total_amount'] <=> $a['total_amount'];
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp($a['category_name'], $b['category_name']);
    });


    // Tổng hợp + gán màu theo bảng màu (lặp lại bằng chia lấy dư).
    $totalExpense = 0.0;
    $totalTransactions = 0;
    foreach ($items as $i => $item) {
        $totalExpense += $item['total_amount'];
        $totalTransactions += $item['transaction_count'];


        $items[$i]['percentage'] = 0.0; // Tính lại sau khi có tổng.
        $items[$i]['color'] = $palette[$i % count($palette)];
    }
    $totalExpense = round($totalExpense, 2);


    // Tính percentage sau khi biết tổng.
    $labels = [];
    $values = [];
    $colors = [];
    $percentages = [];
    foreach ($items as $i => $item) {
        $percentage = ($totalExpense > 0)
            ? round(($item['total_amount'] / $totalExpense) * 100, 2)
            : 0.0;


        $items[$i]['percentage'] = $percentage;


        $labels[] = $item['category_name'];
        $values[] = (float) $item['total_amount'];
        $colors[] = $item['color'];
        $percentages[] = $percentage;
    }


    $topCategory = (count($items) > 0) ? $items[0] : null;


    return [
        'total_expense' => $totalExpense,
        'total_transactions' => $totalTransactions,
        'category_count' => count($items),
        'top_category' => $topCategory,
        'items' => $items,
        'labels' => $labels,
        'values' => $values,
        'colors' => $colors,
        'percentages' => $percentages,
    ];
}
