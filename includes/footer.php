<?php

/**
 * includes/footer.php – Chân trang dùng chung cho toàn bộ hệ thống.
 *
 * Thực hiện theo thứ tự:
 *   1. Đóng thẻ <main class="container py-4"> do includes/header.php mở ra.
 *   2. Dải chân trang thống nhất.
 *   3. Nạp Bootstrap 5.3.3 JS Bundle CDN (Navbar, Dropdown, Modal...).
 *   4. Đóng </body></html>.
 *
 * Chỉ dùng sau khi đã include includes/header.php.
 */
?>
</main>

<footer class="ff-footer border-top bg-white">
    <div class="container py-3 text-center text-muted small mb-0">
        Family Finance - Quản lý chi tiêu cá nhân &amp; gia đình
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
