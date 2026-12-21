<?php


/**
 * Component biểu đồ chi tiêu theo danh mục (US21-05)
 *
 * Chỉ xuất mã HTML/PHP của khu vực biểu đồ + bảng chi tiết dùng Bootstrap 5
 * và Chart.js CDN từ biến mảng $chartData và $filters.
 * Không chứa thẻ <html>, <head>, <body>.
 * Không báo cáo tháng (US22), không bảng cảnh báo ngân sách (US19).
 *
 * Cách dùng (từ trang reports/category_chart.php, trong thẻ Card):
 *   <?php require_once __DIR__ . '/../includes/form_category_chart.php'; ?>
 *
 * Biến trang gọi gán trước:
 * - $chartData : mảng buildCategoryChartData() (total_expense, top_category,
 *                items, labels, values, colors, percentages, ...).
 * - $filters   : mảng normalizeCategoryChartParams() (scope, month, year,
 *                chart_type).
 *
 * Không truy vấn database trong file này.
 * Không sửa file này khi US21 đã hoàn thành (theo yêu cầu kiểm tra trước).
 */


// Không có dữ liệu -> thông báo, không vẽ canvas rỗng.
if (!isset($chartData) || !is_array($chartData)
    || empty($chartData['items']) || !is_array($chartData['items'])
) {
    ?>
    <div class="alert alert-light border" role="alert">
        Chưa có khoản chi tiêu nào trong kỳ này để vẽ biểu đồ.
        <a href="../transactions/add_expense.php" class="alert-link fw-semibold">
            + Thêm chi tiêu
        </a>
    </div>
    <?php
    return;
}


// Kiểu biểu đồ hợp lệ.
$chartType = in_array(($filters['chart_type'] ?? 'doughnut'), ['doughnut', 'pie', 'bar'], true)
    ? $filters['chart_type']
    : 'doughnut';


$totalExpense = (float) ($chartData['total_expense'] ?? 0);
$topCategory = isset($chartData['top_category']) && is_array($chartData['top_category'])
    ? $chartData['top_category']
    : null;
?>
<!-- Thẻ tóm tắt 2 chỉ số -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-6">
        <div class="card border">
            <div class="card-body py-3">
                <div class="text-muted small">Tổng chi tiêu kỳ này</div>
                <div class="fs-5 fw-bold text-danger">
                    <?= number_format($totalExpense, 0, ',', '.'); ?> VNĐ
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <div class="card border">
            <div class="card-body py-3">
                <div class="text-muted small">Danh mục chi nhiều nhất</div>
                <?php if ($topCategory !== null): ?>
                    <div class="fs-5 fw-bold">
                        <?= htmlspecialchars(
                            (string) ($topCategory['category_name'] ?? ''),
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </div>
                    <div class="text-muted small">
                        <?= number_format(
                            (float) ($topCategory['total_amount'] ?? 0),
                            0,
                            ',',
                            '.'
                        ); ?> VNĐ &mdash;
                        <?= number_format(
                            (float) ($topCategory['percentage'] ?? 0),
                            1,
                            ',',
                            '.'
                        ); ?>%
                    </div>
                <?php else: ?>
                    <div class="fs-5 fw-bold">&mdash;</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>


<!-- Biểu đồ + bảng chi tiết -->
<div class="row g-4 align-items-center">
    <div class="col-12 col-lg-6">
        <div style="position: relative; height: 320px;">
            <canvas id="categoryExpenseChart"></canvas>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Danh mục</th>
                        <th class="text-center">Số GD</th>
                        <th class="text-end">Số tiền</th>
                        <th class="text-end">Tỷ trọng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chartData['items'] as $item): ?>
                        <tr>
                            <td>
                                <span class="d-inline-block rounded-circle align-middle me-2"
                                      style="width: 12px; height: 12px; background-color:
                                          <?= htmlspecialchars(
                                              (string) ($item['color'] ?? '#adb5bd'),
                                              ENT_QUOTES,
                                              'UTF-8'
                                          ); ?>;">
                                </span>
                                <?= htmlspecialchars(
                                    (string) ($item['category_name'] ?? ''),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </td>
                            <td class="text-center">
                                <?= (int) ($item['transaction_count'] ?? 0); ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <?= number_format(
                                    (float) ($item['total_amount'] ?? 0),
                                    0,
                                    ',',
                                    '.'
                                ); ?> VNĐ
                            </td>
                            <td class="text-end text-nowrap">
                                <?= number_format(
                                    (float) ($item['percentage'] ?? 0),
                                    1,
                                    ',',
                                    '.'
                                ); ?>%
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<!-- Chart.js + khởi tạo biểu đồ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    'use strict';


    var chartType = <?= json_encode(
        $chartType,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    ); ?>;
    var labels = <?= json_encode(
        $chartData['labels'] ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    ); ?>;
    var values = <?= json_encode(
        $chartData['values'] ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    ); ?>;
    var colors = <?= json_encode(
        $chartData['colors'] ?? [],
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
    ); ?>;


    var totalExpense = <?= json_encode($totalExpense); ?>;
    var canvas = document.getElementById('categoryExpenseChart');
    if (!canvas) {
        return;
    }


    function formatVnd(value) {
        return Number(value).toLocaleString('vi-VN') + ' VNĐ';
    }


    // Tooltip: tiền VNĐ + tỷ trọng phần trăm.
    function makeTooltipCallbacks() {
        return {
            label: function (context) {
                var value = context.parsed;
                if (typeof value === 'object' && value !== null) {
                    value = (chartType === 'bar') ? value.y : value;
                }
                var percent = (totalExpense > 0)
                    ? ((Number(value) / totalExpense) * 100)
                    : 0;
                return ' ' + formatVnd(value) + ' (' + percent.toFixed(1) + '%)';
            }
        };
    }


    var isBar = (chartType === 'bar');


    var dataset = {
        data: values,
        backgroundColor: isBar ? colors : colors,
        borderColor: isBar ? '#ffffff' : '#ffffff',
        borderWidth: isBar ? 0 : 1
    };


    var chartConfig = {
        type: (isBar ? 'bar' : chartType),
        data: {
            labels: labels,
            datasets: [dataset]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: !isBar,
                    position: (isBar ? 'top' : 'right')
                },
                tooltip: {
                    callbacks: makeTooltipCallbacks()
                }
            },
            scales: isBar ? {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function (value) {
                            return Number(value).toLocaleString('vi-VN');
                        }
                    }
                }
            } : {}
        }
    };


    new Chart(canvas.getContext('2d'), chartConfig);
})();
</script>
