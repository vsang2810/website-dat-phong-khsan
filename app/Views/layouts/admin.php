<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Quản trị', ENT_QUOTES, 'UTF-8') ?> | Lotte Hotel Hanoi</title>
    <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(asset_url('favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= BASE_URL ?>/admin">
            <span class="brand-mark">L</span>
            <span><strong>Lotte Hotel</strong><small>Hà Nội · Quản trị</small></span>
        </a>
        <div class="sidebar-label">Điều hành</div>
        <nav class="nav-menu">
            <a class="nav-link" href="<?= BASE_URL ?>/" target="_blank" rel="noopener">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></span>
                <span>Xem trang đặt phòng</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg></span>
                <span>Tổng quan</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'bookings' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/bookings">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/></svg></span>
                <span>Đặt phòng</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'room-types' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/room-types">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg></span>
                <span>Hạng phòng</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'rooms' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/rooms">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 4h3a2 2 0 0 1 2 2v14"/><path d="M2 20h3"/><path d="M13 20h9"/><path d="M10 12v.01"/><path d="M13 4.562v16.157a1 1 0 0 1-1.242.97L5 20V5.562a2 2 0 0 1 1.515-1.94l4-1A2 2 0 0 1 13 4.561Z"/></svg></span>
                <span>Phòng thực tế</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'customers' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/customers">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                <span>Khách hàng</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'payments' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/payments">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></span>
                <span>Thanh toán</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'promotions' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/promotions">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></span>
                <span>Khuyến mãi</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'pricing' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/pricing">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></span>
                <span>Giá mùa &amp; Cuối tuần</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'services' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/services">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11h18"/><path d="M5 11V7a7 7 0 0 1 14 0v4"/><path d="M12 4v3"/><path d="M3 15h18"/><path d="M7 15v4"/><path d="M17 15v4"/></svg></span>
                <span>Dịch vụ</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'reviews' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/reviews">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>
                <span>Đánh giá</span>
            </a>
            <a class="nav-link <?= ($activeMenu ?? '') === 'contacts' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/contacts">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                <span>Hộp thư liên hệ</span>
            </a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-label">Hệ thống</div>
            <a class="nav-link <?= ($activeMenu ?? '') === 'hotel-info' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/hotel-info">
                <span class="nav-icon"><svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg></span>
                <span>Thông tin khách sạn</span>
            </a>
            <?php $adminUser = Auth::adminUser(); ?>
            <div class="sidebar-profile">
                <div class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($adminUser['full_name'] ?? 'A', 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="profile-info">
                    <strong><?= htmlspecialchars($adminUser['full_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($adminUser['role'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <form method="post" action="<?= BASE_URL ?>/admin/logout">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="logout-button" title="Đăng xuất" aria-label="Đăng xuất">
                        <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <button class="mobile-menu" id="menuToggle" aria-label="Mở menu">
                <svg class="ui-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
            </button>
            <div class="breadcrumb">Điều hành <span>/</span> <strong><?= htmlspecialchars($title ?? '', ENT_QUOTES, 'UTF-8') ?></strong></div>
            <div class="topbar-right">
                <span class="live-dot" aria-hidden="true"></span><span class="system-status">Hệ thống đang hoạt động</span>
                <div class="topbar-date"><?= date('d/m/Y') ?></div>
            </div>
        </header>
        <section class="page-content"><?= $content ?></section>
        <footer class="footer">© <?= date('Y') ?> Lotte Hotel Hanoi · Hệ thống quản trị</footer>
    </main>
</div>
<script src="<?= htmlspecialchars(asset_url('assets/js/admin.js')) ?>"></script>
</body>
</html>
