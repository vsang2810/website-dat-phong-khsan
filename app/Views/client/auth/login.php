<?php
    $isRegisterTab = ($authTab ?? 'login') === 'register';
    $old = $registerOld ?? [];
    $oldGender = (string)($old['gender'] ?? 'male');
?>
<div class="container-narrow" style="padding-top: 50px; padding-bottom: 80px; max-width: 520px;">
    <div class="checkout-card auth-card">
        <div style="text-align: center; margin-bottom: 24px;">
            <div class="brand-mark" style="margin: 0 auto 14px; width: 44px; height: 44px; font-size: 18px;">L</div>
            <span class="section-eyebrow" style="margin-bottom: 6px;">Tài khoản thành viên</span>
            <h1 id="authCardTitle" style="font-size: 28px; margin: 0 0 6px;">
                <?= $isRegisterTab ? 'Đăng ký tài khoản' : 'Đăng nhập tài khoản' ?>
            </h1>
            <p id="authCardSubtitle" style="color: var(--text-muted); font-size: 14px; margin: 0;">
                <?= $isRegisterTab
                    ? 'Tạo tài khoản để theo dõi lịch sử đặt phòng và lưu hạng phòng yêu thích.'
                    : 'Truy cập để quản lý đơn đặt phòng và danh sách phòng đã lưu.' ?>
            </p>
        </div>

        <div class="auth-tabs js-auth-tabs" role="tablist" aria-label="Chuyển đổi Đăng nhập và Đăng ký">
            <button
                type="button"
                id="authTabLoginBtn"
                class="auth-tab-btn <?= !$isRegisterTab ? 'active' : '' ?>"
                role="tab"
                aria-selected="<?= !$isRegisterTab ? 'true' : 'false' ?>"
                aria-controls="authPanelLogin"
                data-auth-tab="login"
            >
                Đăng nhập
            </button>
            <button
                type="button"
                id="authTabRegisterBtn"
                class="auth-tab-btn <?= $isRegisterTab ? 'active' : '' ?>"
                role="tab"
                aria-selected="<?= $isRegisterTab ? 'true' : 'false' ?>"
                aria-controls="authPanelRegister"
                data-auth-tab="register"
            >
                Đăng ký
            </button>
        </div>

        <!-- PANEL: LOGIN -->
        <div
            id="authPanelLogin"
            class="auth-panel"
            role="tabpanel"
            aria-labelledby="authTabLoginBtn"
            <?= $isRegisterTab ? 'hidden' : '' ?>
        >
            <form action="<?= BASE_URL ?>/login" method="post">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" for="loginEmail">Địa chỉ email</label>
                    <input type="email" name="email" id="loginEmail" class="form-control" placeholder="name@example.com" required autocomplete="username">
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label class="form-label" for="loginPassword" style="margin-bottom: 0;">Mật khẩu</label>
                        <a href="<?= BASE_URL ?>/forgot-password" style="font-size: 12px; color: var(--primary); font-weight: 600;">Quên mật khẩu?</a>
                    </div>
                    <input type="password" name="password" id="loginPassword" class="form-control" placeholder="Nhập mật khẩu" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="height: 48px; margin-bottom: 16px;">
                    Đăng nhập
                </button>
            </form>

            <div class="auth-switch-footer">
                Chưa có tài khoản thành viên?
                <button type="button" class="auth-switch-btn" data-auth-switch="register">Đăng ký ngay</button>
            </div>

            <div style="margin-top: 20px; background: var(--primary-soft); padding: 12px; border-radius: var(--radius-sm); font-size: 12px; color: var(--text-muted); text-align: center;">
                Quản trị viên hoặc nhân viên khách sạn có thể đăng nhập bằng tài khoản Admin để chuyển hướng trực tiếp vào Hệ thống Quản trị.
            </div>
        </div>

        <!-- PANEL: REGISTER -->
        <div
            id="authPanelRegister"
            class="auth-panel"
            role="tabpanel"
            aria-labelledby="authTabRegisterBtn"
            <?= !$isRegisterTab ? 'hidden' : '' ?>
        >
            <form action="<?= BASE_URL ?>/register" method="post">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" for="regFullName">Họ và tên quý khách *</label>
                    <input type="text" name="full_name" id="regFullName" class="form-control" value="<?= htmlspecialchars((string)($old['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Nguyễn Văn A" required autocomplete="name">
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" for="regEmail">Địa chỉ email *</label>
                    <input type="email" name="email" id="regEmail" class="form-control" value="<?= htmlspecialchars((string)($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="name@example.com" required autocomplete="email">
                </div>

                <div class="auth-form-row">
                    <div class="form-group">
                        <label class="form-label" for="regPhone">Số điện thoại *</label>
                        <input type="tel" name="phone" id="regPhone" class="form-control" value="<?= htmlspecialchars((string)($old['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="0901234567" required autocomplete="tel">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regGender">Giới tính</label>
                        <select name="gender" id="regGender" class="form-select">
                            <option value="male" <?= $oldGender === 'male' ? 'selected' : '' ?>>Nam</option>
                            <option value="female" <?= $oldGender === 'female' ? 'selected' : '' ?>>Nữ</option>
                            <option value="other" <?= $oldGender === 'other' ? 'selected' : '' ?>>Khác</option>
                        </select>
                    </div>
                </div>

                <div class="auth-form-row" style="margin-bottom: 24px;">
                    <div class="form-group">
                        <label class="form-label" for="regPassword">Mật khẩu *</label>
                        <input type="password" name="password" id="regPassword" class="form-control" placeholder="Tối thiểu 6 ký tự" minlength="6" required autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="regPasswordConfirm">Xác nhận mật khẩu *</label>
                        <input type="password" name="password_confirmation" id="regPasswordConfirm" class="form-control" placeholder="Nhập lại mật khẩu" minlength="6" required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" style="height: 48px; margin-bottom: 16px;">
                    Hoàn tất đăng ký
                </button>
            </form>

            <div class="auth-switch-footer">
                Đã có tài khoản?
                <button type="button" class="auth-switch-btn" data-auth-switch="login">Đăng nhập ngay</button>
            </div>
        </div>
    </div>
</div>
