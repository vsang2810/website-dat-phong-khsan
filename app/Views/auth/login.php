<div class="login-page">
    <div class="login-visual">
        <div class="login-visual-overlay"></div>
        <div class="login-brand"><span class="brand-mark">L</span><span><strong>Lotte Hotel</strong><small>Hà Nội · Quản trị</small></span></div>
        <div class="login-quote">
            <span class="eyebrow">Cổng điều hành nội bộ</span>
            <h1>Quản lý đặt phòng và lưu trú</h1>
            <p>Theo dõi đơn đặt phòng, phòng thực tế, thanh toán tại quầy và chương trình ưu đãi của Lotte Hotel Hanoi.</p>
        </div>
        <span class="visual-caption">Lotte Hotel Hanoi · 54 Liễu Giai, Ba Đình</span>
    </div>
    <div class="login-panel">
        <div class="login-form-wrap">
            <div class="login-mobile-brand"><span class="brand-mark">L</span><strong>Lotte Hotel Hanoi</strong></div>
            <span class="eyebrow">Hệ thống quản trị</span>
            <h2>Đăng nhập</h2>
            <p class="muted">Đăng nhập bằng tài khoản quản trị hoặc nhân viên lễ tân.</p>

            <?php if (!empty($_SESSION['flash_error'])): ?>
                <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php unset($_SESSION['flash_error']); ?>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/admin/login" class="login-form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="email">Địa chỉ email</label>
                <input id="email" type="email" name="email" placeholder="admin@lottehotel.vn" autocomplete="username" required>
                <label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                <button class="btn-primary btn-login" type="submit">
                    <span>Đăng nhập</span>
                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </button>
            </form>
            <div class="login-note">Chỉ tài khoản có quyền Admin hoặc Staff mới được truy cập hệ thống quản trị.</div>
        </div>
        <div class="login-footer">© <?= date('Y') ?> Lotte Hotel Hanoi</div>
    </div>
</div>
