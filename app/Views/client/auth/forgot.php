<div class="container-narrow" style="padding-top: 50px; padding-bottom: 80px; max-width: 480px;">
    <div class="checkout-card" style="box-shadow: var(--shadow-md); padding: 36px;">
        <div style="text-align: center; margin-bottom: 28px;">
            <div class="brand-mark" style="margin: 0 auto 14px; width: 44px; height: 44px; font-size: 18px;">L</div>
            <span class="section-eyebrow" style="margin-bottom: 6px;">Khôi phục truy cập</span>
            <h1 style="font-size: 26px; margin: 0 0 6px;">Quên mật khẩu</h1>
            <p style="color: var(--text-muted); font-size: 14px; margin: 0;">
                Nhập địa chỉ email đã đăng ký để nhận liên kết đặt lại mật khẩu mới.
            </p>
        </div>

        <?php if (!empty($devResetLink)): ?>
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 14px; border-radius: var(--radius-sm); font-size: 13px; margin-bottom: 20px;">
                <strong style="display: block; margin-bottom: 6px;">Chế độ Localhost (chưa cấu hình SMTP):</strong>
                <span>Nhấn vào liên kết dưới đây để đặt lại mật khẩu ngay:</span>
                <div style="margin-top: 8px; word-break: break-all;">
                    <a href="<?= htmlspecialchars($devResetLink, ENT_QUOTES, 'UTF-8') ?>" style="color: var(--primary); font-weight: 700; text-decoration: underline;">
                        Đặt lại mật khẩu ngay →
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/forgot-password" method="post">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">

            <div class="form-group" style="margin-bottom: 20px;">
                <label class="form-label" for="forgotEmail">Địa chỉ email *</label>
                <input type="email" name="email" id="forgotEmail" class="form-control" placeholder="name@example.com" required autocomplete="email">
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="height: 48px; margin-bottom: 16px;">
                Gửi liên kết đặt lại mật khẩu
            </button>
        </form>

        <div style="text-align: center; font-size: 13px; color: var(--text-muted); margin-top: 20px; border-top: 1px solid var(--border-light); padding-top: 18px;">
            Đã nhớ mật khẩu?
            <a href="<?= BASE_URL ?>/login" style="color: var(--primary); font-weight: 700; margin-left: 4px;">Quay lại đăng nhập</a>
        </div>
    </div>
</div>
