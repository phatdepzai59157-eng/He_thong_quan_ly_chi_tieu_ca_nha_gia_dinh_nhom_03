<?php

/**
 * Component hiển thị từng giao dịch - một dòng bảng <tr> (US07-05 + liên kết US08)
 *
 * Chỉ xuất 1 thẻ <tr> với 6 cột <td>: Ngày giao dịch, Danh mục, Loại giao dịch,
 * Số tiền (căn phải), Ghi chú, Thao tác. Cột Thao tác có nút "Sửa" (liên kết tới
 * edit.php) và form POST "Xóa" (tới edit_delete_process.php) thuộc US08.
 * Không chứa <html>, <head>, <body>, <table>.
 *
 * Biến $transaction (mảng 1 giao dịch từ getTransactionsByUser()) cần được
 * trang cha gán trước khi include file này.
 *
 * Cách dùng (trong vòng lặp của trang danh sách):
 *   <?php foreach ($transactions as $transaction): ?>
 *       <?php include __DIR__ . '/../includes/form_transaction_item.php'; ?>
 *   <?php endforeach; ?>
 */

if (isset($transaction) && is_array($transaction)) {
    // Ngày giao dịch định dạng d/m/Y.
    $dateObj = DateTime::createFromFormat('Y-m-d', $transaction['transaction_date'] ?? '');
    $dateDisplay = ($dateObj !== false)
        ? $dateObj->format('d/m/Y')
        : (string) ($transaction['transaction_date'] ?? '');

    $type = $transaction['type'] ?? '';
    $amount = (float) ($transaction['amount'] ?? 0);
    $amountText = number_format($amount, 0, ',', '.') . ' đ';

    // Trạng thái thu/chi.
    if ($type === 'income') {
        $typeBadge = '<span class="badge bg-success">Thu nhập</span>';
        $amountPrefix = '<span class="text-success fw-semibold">+</span>';
    } elseif ($type === 'expense') {
        $typeBadge = '<span class="badge bg-danger">Chi tiêu</span>';
        $amountPrefix = '<span class="text-danger fw-semibold">-</span>';
    } else {
        $typeBadge = '';
        $amountPrefix = '';
    }

    // Ghi chú: rỗng thì hiển thị dấu "-".
    $note = (string) ($transaction['note'] ?? '');
    $noteDisplay = ($note === '')
        ? '-'
        : htmlspecialchars($note, ENT_QUOTES, 'UTF-8');
    ?>
<tr>
    <td><?php echo htmlspecialchars($dateDisplay, ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo htmlspecialchars($transaction['category_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo $typeBadge; ?></td>
    <td class="text-end text-nowrap"><?php echo $amountPrefix . ' ' . htmlspecialchars($amountText, ENT_QUOTES, 'UTF-8'); ?></td>
    <td><?php echo $noteDisplay; ?></td>
    <td class="text-center text-nowrap">
        <a href="edit.php?id=<?= (int) $transaction['id']; ?>" class="btn btn-sm btn-outline-primary">Sửa</a>
        <form method="post" action="edit_delete_process.php" class="d-inline"
              onsubmit="return confirm('Bạn có chắc muốn xóa giao dịch này?');">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="transaction_id" value="<?= (int) $transaction['id']; ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
        </form>
    </td>
</tr>
    <?php
}
