<?php


/**
 * Validator quyền truy cập và tham số hiển thị danh sách giao dịch (US07-03)
 *
 * Quy ước:
 * - Trả về chuỗi lỗi tiếng Việt nếu tham số không hợp lệ, chuỗi rỗng "" nếu hợp lệ.
 * - Không HTML, không truy vấn SQL — chỉ kiểm tra và chuẩn hóa tham số.
 * - Phân trang an toàn: page >= 1, limit 1–100 (mặc định 20).
 */


/**
 * Kiểm tra quyền truy cập danh sách giao dịch theo id người dùng.
 *
 * @param mixed $userId id người dùng (từ $_SESSION['user_id']).
 * @return string Chuỗi lỗi nếu không hợp lệ; chuỗi rỗng "" nếu hợp lệ.
 */
function validateTransactionListAccess($userId): string
{
    $userIdInt = filter_var($userId, FILTER_VALIDATE_INT);
    if ($userIdInt === false || $userIdInt <= 0) {
        return 'Bạn không có quyền truy cập danh sách giao dịch';
    }


    return '';
}


/**
 * Kiểm tra tham số phân trang: page là số nguyên >= 1, limit là số nguyên 1–100.
 *
 * @param mixed $page  Trang hiện tại (thường từ $_GET['page']).
 * @param mixed $limit Số bản ghi mỗi trang (thường từ $_GET['limit']).
 * @return string Chuỗi lỗi tiếng Việt nếu vi phạm; chuỗi rỗng "" nếu hợp lệ.
 */
function validateTransactionListParams($page, $limit): string
{
    $pageInt = filter_var($page, FILTER_VALIDATE_INT);
    if ($pageInt === false || $pageInt < 1) {
        return 'Tham số trang không hợp lệ, trang phải là số nguyên lớn hơn hoặc bằng 1';
    }


    $limitInt = filter_var($limit, FILTER_VALIDATE_INT);
    if ($limitInt === false || $limitInt < 1 || $limitInt > 100) {
        return 'Tham số số lượng hiển thị không hợp lệ, phải là số nguyên từ 1 đến 100';
    }


    return '';
}


/**
 * Chuẩn hóa tham số phân trang về giá trị an toàn.
 *
 * - $safePage: tối thiểu là 1 (giá trị không hợp lệ -> 1).
 * - $safeLimit: mặc định 20; chỉ chấp nhận trong khoảng 1–100, ngoài ra -> 20.
 * - offset = (safePage - 1) * safeLimit.
 *
 * @param mixed $page  Trang hiện tại.
 * @param mixed $limit Số bản ghi mỗi trang.
 * @return array ['page' => int, 'limit' => int, 'offset' => int]
 */
function normalizeListPagination($page, $limit = 20): array
{
    $safePage = filter_var($page, FILTER_VALIDATE_INT);
    if ($safePage === false || $safePage < 1) {
        $safePage = 1;
    }


    $safeLimit = filter_var($limit, FILTER_VALIDATE_INT);
    if ($safeLimit === false || $safeLimit < 1 || $safeLimit > 100) {
        $safeLimit = 20;
    }


    return [
        'page' => $safePage,
        'limit' => $safeLimit,
        'offset' => ($safePage - 1) * $safeLimit,
    ];
}
