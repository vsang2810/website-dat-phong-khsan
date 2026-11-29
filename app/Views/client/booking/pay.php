<div class="container confirmation-wrap" style="max-width: 880px;">
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span>
        <a href="<?= BASE_URL ?>/booking/lookup?code=<?= urlencode($booking['booking_code']) ?>">Tra cứu đơn</a> <span>/</span>
        <strong>Thanh toán cọc SePay</strong>
    </div>

    <div class="receipt-card" style="margin-top: 16px;">
        <div class="receipt-top" style="padding: 28px 32px; text-align: left; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="font-size: 13px; color: var(--gold); font-weight: 500; margin-bottom: 6px;">Thanh toán trực tuyến · SePay VietQR</div>
                <h1 style="color: #fff; font-size: 28px; margin: 0;">Quét mã QR để đặt cọc giữ phòng</h1>
            </div>
            <div class="receipt-code-highlight" style="margin-top: 0;">
                <?= htmlspecialchars($booking['booking_code']) ?>
            </div>
        </div>

        <div class="receipt-body" style="padding: 32px;">
            <div style="display: grid; grid-template-columns: minmax(260px, 320px) 1fr; gap: 32px; align-items: start;" class="contact-layout">
                <!-- CỘT TRÁI: MÃ QR SEPAY -->
                <div style="background: var(--primary-soft); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 20px; text-align: center;">
                    <div style="background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 12px; display: inline-block; margin-bottom: 14px;">
                        <img
                            src="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Mã QR SePay thanh toán đơn <?= htmlspecialchars($booking['booking_code']) ?>"
                            style="width: 240px; max-width: 100%; height: auto; display: block; margin: 0 auto;"
                        >
                    </div>
                    <div style="font-size: 13px; color: var(--text-muted); line-height: 1.5;">
                        Mở ứng dụng ngân hàng bất kỳ, chọn <strong>Quét mã QR</strong>. Số tiền và nội dung chuyển khoản sẽ được điền tự động.
                    </div>
                </div>

                <!-- CỘT PHẢI: THÔNG TIN CHUYỂN KHOẢN & TRẠNG THÁI -->
                <div>
                    <div id="sepayStatusBox" style="background: var(--warning-bg); border: 1px solid #f0d7a8; color: var(--warning); padding: 14px 16px; border-radius: var(--radius-sm); font-size: 14px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <svg class="ui-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span id="sepayStatusText">Đang chờ nhận chuyển khoản cọc 30%. Trang sẽ tự động cập nhật sau khi đối soát.</span>
                    </div>

                    <div class="receipt-section-title">Thông tin chuyển khoản ngân hàng</div>
                    <div style="display: grid; gap: 12px; margin-bottom: 24px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: var(--bg-main); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                            <div>
                                <div style="font-size: 12px; color: var(--text-muted);">Ngân hàng thụ hưởng</div>
                                <strong><?= htmlspecialchars($sepay['bank_name']) ?></strong>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 14px; background: var(--bg-main); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                            <div>
                                <div style="font-size: 12px; color: var(--text-muted);">Số tài khoản</div>
                                <strong class="tabular-nums" style="font-family: var(--font-mono); font-size: 16px;"><?= htmlspecialchars($sepay['account_number']) ?></strong>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm js-copy-btn" data-copy="<?= htmlspecialchars($sepay['account_number']) ?>">Sao chép</button>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; background: var(--bg-main); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                            <div>
                                <div style="font-size: 12px; color: var(--text-muted);">Chủ tài khoản</div>
                                <strong><?= htmlspecialchars($sepay['account_name']) ?></strong>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 14px; background: var(--bg-main); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                            <div>
                                <div style="font-size: 12px; color: var(--text-muted);">Số tiền cọc cần chuyển (30%)</div>
                                <strong class="tabular-nums" style="font-size: 18px; color: var(--primary);"><?= number_format($depositAmount, 0, ',', '.') ?> ₫</strong>
                            </div>
                            <button type="button" class="btn btn-outline btn-sm js-copy-btn" data-copy="<?= $depositAmount ?>">Sao chép</button>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 14px; background: var(--primary-soft); border-radius: var(--radius-sm); border: 1px solid var(--primary);">
                            <div>
                                <div style="font-size: 12px; color: var(--text-muted);">Nội dung chuyển khoản (bắt buộc đúng)</div>
                                <strong class="tabular-nums" style="font-family: var(--font-mono); font-size: 16px; color: var(--dark);"><?= htmlspecialchars($booking['booking_code']) ?></strong>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm js-copy-btn" data-copy="<?= htmlspecialchars($booking['booking_code']) ?>">Sao chép</button>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; font-size: 13px; color: var(--text-muted); padding: 12px 0; border-top: 1px solid var(--border-light); margin-bottom: 16px;" class="tabular-nums">
                        <span>Tổng giá trị đơn: <strong><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> ₫</strong></span>
                        <span>Thanh toán tại quầy khi nhận phòng: <strong><?= number_format(max(0, (float)$booking['total_amount'] - $depositAmount), 0, ',', '.') ?> ₫</strong></span>
                    </div>

                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <button type="button" id="checkSepayNowBtn" class="btn btn-primary">
                            Kiểm tra trạng thái thanh toán
                        </button>
                        <a href="<?= BASE_URL ?>/booking/lookup?code=<?= urlencode($booking['booking_code']) ?>&contact=<?= urlencode($booking['guest_email']) ?>" class="btn btn-outline">
                            Xem lại sau ở Tra cứu đơn
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const bookingCode = <?= json_encode($booking['booking_code']) ?>;
    const statusBox = document.getElementById('sepayStatusBox');
    const statusText = document.getElementById('sepayStatusText');
    const checkBtn = document.getElementById('checkSepayNowBtn');

    document.querySelectorAll('.js-copy-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const val = btn.dataset.copy || '';
            try {
                await navigator.clipboard.writeText(val);
                const old = btn.textContent;
                btn.textContent = 'Đã chép';
                setTimeout(() => { btn.textContent = old; }, 1500);
            } catch (e) {
                if (typeof showToast === 'function') showToast('Không thể tự sao chép, vui lòng copy thủ công.', 'error');
            }
        });
    });

    let polling = true;
    async function pollPaymentStatus(manual = false) {
        if (!polling) return;
        try {
            if (manual && checkBtn) {
                checkBtn.disabled = true;
                checkBtn.textContent = 'Đang kiểm tra...';
            }
            const res = await fetch(`${window.BASE_URL || ''}/api/payment-status?code=${encodeURIComponent(bookingCode)}`, {
                cache: 'no-store'
            });
            const data = await res.json();
            if (data.paid) {
                polling = false;
                if (statusBox) {
                    statusBox.style.background = 'var(--success-bg)';
                    statusBox.style.borderColor = '#bbf7d0';
                    statusBox.style.color = 'var(--success)';
                }
                if (statusText) {
                    statusText.textContent = 'Đã nhận tiền cọc thành công. Đang chuyển đến phiếu xác nhận...';
                }
                setTimeout(() => {
                    window.location.href = data.redirect_url || `${window.BASE_URL || ''}/booking/success?code=${encodeURIComponent(bookingCode)}`;
                }, 900);
                return;
            }
            if (manual && typeof showToast === 'function') {
                showToast('Hệ thống chưa ghi nhận giao dịch mới. Vui lòng đợi vài giây nếu bạn vừa chuyển khoản.');
            }
        } catch (err) {
            if (manual && typeof showToast === 'function') {
                showToast('Không thể kiểm tra lúc này. Vui lòng thử lại.', 'error');
            }
        } finally {
            if (manual && checkBtn) {
                checkBtn.disabled = false;
                checkBtn.textContent = 'Kiểm tra trạng thái thanh toán';
            }
        }
    }

    if (checkBtn) {
        checkBtn.addEventListener('click', () => pollPaymentStatus(true));
    }

    setInterval(() => pollPaymentStatus(false), 3500);
});
</script>
