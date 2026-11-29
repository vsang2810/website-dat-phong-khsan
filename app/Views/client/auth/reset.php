<div class="container-narrow" style="padding-top: 50px; padding-bottom: 80px; max-width: 480px;">
    <div class="checkout-card" style="box-shadow: var(--shadow-md); padding: 36px;">
        <div style="text-align: center; margin-bottom: 28px;">
            <div class="brand-mark" style="margin: 0 auto 14px; width: 44px; height: 44px; font-size: 18px;">L</div>
            <span class="section-eyebrow" style="margin-bottom: 6px;">Bảo mật tài khoản</span>
            <h1 style="font-size: 26px; margin: 0 0 6px;">Đặt lại mật khẩu mới</h1>
        </div>

        <?php if (empty($isValidToken)): ?>
            <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 16px; border-radius: var(--radius-sm); font-size: 14px; text-align: center; margin-bottom: 20px;">
                Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu liên kết mới.
            </div>
            <a href="<?= BASE_URL ?>/forgot-password" class="btn btn-primary btn-block">Yêu cầu liên kết mới</a>
        <?php else: ?>
            <form action="<?= BASE_URL ?>/reset-password" method="post">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" for="resetPassword">Mật khẩu mới *</label>
                    <input type="password" name="password" id="resetPassword" class="form-control" minlength="6" placeholder="Tối thiểu 6 ký tự" required autocomplete="new-password">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label" for="resetPasswordConfirm">Xác nhận mật khẩu mới *</label>
                    <input type="password" name="password_confirmation" id="resetPasswordConfirm" class="form-control" minlength="6" placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="height: 48px;">
                    Cập nhật mật khẩu
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
