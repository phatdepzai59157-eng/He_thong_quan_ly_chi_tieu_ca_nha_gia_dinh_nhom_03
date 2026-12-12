<?php


/**
 * Validator cho điều kiện tìm kiếm/lọc giao dịch (US10-03)
 *
 * Quy ước:
 * - Trả về chuỗi lỗi tiếng Việt đầu tiên gặp phải, hoặc chuỗi rỗng "" nếu hợp lệ.
 * - Keyword tối đa 100 ký tự; type chỉ 'income'/'expense'; category_id số nguyên
 *   dương; ngày đúng YYYY-MM-DD, từ <= đến.
 *
 * File này chỉ chứa 2 hàm kiểm tra và chuẩn hóa, không có HTML
 * và không truy vấn database.
 */


/**
 * Kiểm tra mảng điều kiện tìm kiếm/lọc (kiểm tra theo thứ tự, trả lỗi đầu tiên).
 *
 * @param mixed $filters Mảng điều kiện (ví dụ: $_GET đã được nhận).
 * @return string Chuỗi lỗi tiếng Việt nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateTransactionFilter($filters): string
{
    if (!is_array($filters)) {
        return 'Điều kiện tìm kiếm không hợp lệ';
    }


    // 1. Từ khóa: tối đa 100 ký tự.
    $keyword = trim((string) ($filters['keyword'] ?? ''));
    if (mb_strlen($keyword, 'UTF-8') > 100) {
        return 'Từ khóa tìm kiếm không được vượt quá 100 ký tự';
    }


    // 2. Loại giao dịch: nếu khác rỗng thì phải là 'income' hoặc 'expense'.
    $type = trim((string) ($filters['type'] ?? ''));
    if ($type !== '' && $type !== 'income' && $type !== 'expense') {
        return 'Loại giao dịch lọc không hợp lệ';
    }


    // 3. Danh mục: nếu khác rỗng và khác '0' thì phải là số nguyên dương.
    $categoryId = $filters['category_id'] ?? '';
    if (trim((string) $categoryId) !== '' && trim((string) $categoryId) !== '0') {
        $categoryIdInt = filter_var($categoryId, FILTER_VALIDATE_INT);
        if ($categoryIdInt === false || $categoryIdInt <= 0) {
            return 'Danh mục lọc không hợp lệ';
        }
    }


    // 4. Khoảng thời gian: khác rỗng thì phải đúng YYYY-MM-DD (kiểm tra chặt).
    $dateFrom = trim((string) ($filters['date_from'] ?? ''));
    $dateTo = trim((string) ($filters['date_to'] ?? ''));


    if ($dateFrom !== '') {
        $fromObj = DateTime::createFromFormat('Y-m-d', $dateFrom);
        if ($fromObj === false || $fromObj->format('Y-m-d') !== $dateFrom) {
            return 'Khoảng thời gian lọc không đúng định dạng ngày';
        }
    }


    if ($dateTo !== '') {
        $toObj = DateTime::createFromFormat('Y-m-d', $dateTo);
        if ($toObj === false || $toObj->format('Y-m-d') !== $dateTo) {
            return 'Khoảng thời gian lọc không đúng định dạng ngày';
        }
    }


    // 5. Ngày bắt đầu không được lớn hơn ngày kết thúc.
    if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
        return 'Ngày bắt đầu không được lớn hơn ngày kết thúc';
    }


    return '';
}


/**
 * Chuẩn hóa mảng tham số thô (như $_GET) về mảng điều kiện chuẩn.
 *
 * Kết quả luôn có đủ 5 khóa:
 * - 'keyword'    : string đã trim (có thể rỗng).
 * - 'type'       : 'income', 'expense' hoặc '' (giá trị khác -> '').
 * - 'category_id': int >= 0 (không hợp lệ -> 0).
 * - 'date_from'  : chuỗi YYYY-MM-DD hợp lệ hoặc ''.
 * - 'date_to'    : chuỗi YYYY-MM-DD hợp lệ hoặc ''.
 *
 * @param mixed $rawParams Mảng tham số thô (vd: $_GET).
 * @return array Mảng điều kiện chuẩn.
 */
function normalizeTransactionFilter($rawParams): array
{
    $raw = is_array($rawParams) ? $rawParams : [];


    // Keyword: đã trim.
    $keyword = trim((string) ($raw['keyword'] ?? ''));


    // Type: chỉ giữ 'income'/'expense'.
    $type = trim((string) ($raw['type'] ?? ''));
    if ($type !== 'income' && $type !== 'expense') {
        $type = '';
    }


    // Category_id: số nguyên >= 0.
    $categoryId = trim((string) ($raw['category_id'] ?? ''));
    $categoryIdInt = ($categoryId === '') ? 0 : filter_var($categoryId, FILTER_VALIDATE_INT);
    if ($categoryIdInt === false || $categoryIdInt < 0) {
        $categoryIdInt = 0;
    }


    // Ngày: hợp lệ YYYY-MM-DD thì giữ, không thì rỗng.
    $dateFrom = trim((string) ($raw['date_from'] ?? ''));
    $fromObj = ($dateFrom === '') ? null : DateTime::createFromFormat('Y-m-d', $dateFrom);
    if ($dateFrom !== '' && ($fromObj === false || $fromObj->format('Y-m-d') !== $dateFrom)) {
        $dateFrom = '';
    }


    $dateTo = trim((string) ($raw['date_to'] ?? ''));
    $toObj = ($dateTo === '') ? null : DateTime::createFromFormat('Y-m-d', $dateTo);
    if ($dateTo !== '' && ($toObj === false || $toObj->format('Y-m-d') !== $dateTo)) {
        $dateTo = '';
    }


    return [
        'keyword' => $keyword,
        'type' => $type,
        'category_id' => (int) $categoryIdInt,
        'date_from' => $dateFrom,
        'date_to' => $dateTo,
    ];
}
