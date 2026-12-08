<?php $isFullOnline = ((float)($booking['deposit_amount'] ?? 0) + 1 >= (float)($booking['total_amount'] ?? 0)); ?>
<div class="container confirmation-wrap" style="max-width: 880px;">
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span>
        <a href="<?= BASE_URL ?>/booking/lookup?code=<?= urlencode($booking['booking_code']) ?>">Tra cứu đơn</a> <span>/</span>
        <strong><?= $isFullOnline ? 'Thanh toán SePay 100%' : 'Thanh toán cọc SePay' ?></strong>
    </div>

    <div class="receipt-card" style="margin-top: 16px;">
        <div class="receipt-top" style="padding: 28px 32px; text-align: left; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <div style="font-size: 13px; color: var(--gold); font-weight: 500; margin-bottom: 6px;">Thanh toán trực tuyến · SePay VietQR</div>
                <h1 style="color: #fff; font-size: 28px; margin: 0;"><?= $isFullOnline ? 'Quét mã QR để thanh toán 100% đơn phòng' : 'Quét mã QR để đặt cọc giữ phòng' ?></h1>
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
                        <span id="sepayStatusText">
                            Đang chờ nhận chuyển khoản <?= $isFullOnline ? '100%' : 'cọc 30%' ?>.
                            <?php if (!empty($booking['deposit_deadline'])): ?>
                                Vui lòng hoàn tất trước <strong><?= date('H:i d/m/Y', strtotime($booking['deposit_deadline'])) ?></strong> (quá 24h đơn sẽ tự động hủy).
                            <?php endif; ?>
                        </span>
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
                                <div style="font-size: 12px; color: var(--text-muted);"><?= $isFullOnline ? 'Số tiền cần chuyển (100%)' : 'Số tiền cọc cần chuyển (30%)' ?></div>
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
                        <span>Còn lại thanh toán khi trả phòng (Check-out): <strong><?= number_format(max(0, (float)$booking['total_amount'] - $depositAmount), 0, ',', '.') ?> ₫</strong></span>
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

            <!-- TẢI ẢNH XÁC NHẬN CHUYỂN KHOẢN -->
            <?php $existingProof = !empty($latestPayment['proof_image']) ? (string)$latestPayment['proof_image'] : ''; ?>
            <div style="margin-top: 28px; padding-top: 24px; border-top: 1px solid var(--border-light);">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
                    <div>
                        <div class="receipt-section-title" style="margin-bottom: 4px;">Tải ảnh thanh toán lên (Biên lai chuyển khoản)</div>
                        <p style="margin: 0; font-size: 13px; color: var(--text-muted); line-height: 1.5;">
                            Hệ thống tự động đối soát SePay sau vài giây. Nếu đã chuyển khoản nhưng cần bộ phận kế toán kiểm tra nhanh hoặc gặp sự cố đối soát, quý khách có thể tải ảnh chụp màn hình giao dịch tại đây.
                        </p>
                    </div>
                    <?php if ($existingProof !== ''): ?>
                        <span class="badge-pill badge-success" style="font-size: 12px;">Đã gửi ảnh biên lai</span>
                    <?php endif; ?>
                </div>

                <div style="display: grid; grid-template-columns: <?= $existingProof !== '' ? 'minmax(220px, 280px) 1fr' : '1fr' ?>; gap: 24px; align-items: start;" class="contact-layout">
                    <?php if ($existingProof !== ''): ?>
                        <div style="background: var(--bg-main); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 12px;">
                            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 8px; font-weight: 500;">Ảnh biên lai đã tải lên</div>
                            <a href="<?= asset_url($existingProof) ?>" target="_blank" rel="noopener" style="display: block; border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border-light); background: #fff;">
                                <img src="<?= asset_url($existingProof) ?>" alt="Ảnh biên lai thanh toán đơn <?= htmlspecialchars($booking['booking_code']) ?>" style="width: 100%; max-height: 260px; object-fit: contain; display: block;">
                            </a>
                            <div style="margin-top: 8px; font-size: 12px;">
                                <a href="<?= asset_url($existingProof) ?>" target="_blank" rel="noopener" style="color: var(--primary); font-weight: 500;">Xem ảnh kích thước đầy đủ</a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="<?= BASE_URL ?>/booking/upload-proof" method="post" enctype="multipart/form-data" style="background: var(--bg-main); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 20px;">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="booking_code" value="<?= htmlspecialchars($booking['booking_code']) ?>">

                        <div class="form-group" style="margin-bottom: 14px;">
                            <label class="form-label" for="proofImageInput">Chọn ảnh chụp màn hình giao dịch (JPG, PNG, WEBP, tối đa 5MB) *</label>
                            <input type="file" id="proofImageInput" name="proof_image" accept="image/jpeg,image/png,image/webp" class="form-control" style="padding: 9px 12px; height: auto;" required>
                        </div>

                        <div id="proofPreviewWrap" style="display: none; margin-bottom: 14px; background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: 10px;">
                            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 6px;">Xem trước ảnh đã chọn:</div>
                            <img id="proofPreviewImg" src="" alt="Xem trước ảnh biên lai" style="max-width: 240px; max-height: 180px; object-fit: contain; display: block; border-radius: 4px;">
                        </div>

                        <div class="form-group" style="margin-bottom: 16px;">
                            <label class="form-label" for="customerNoteInput">Ghi chú thêm cho lễ tân / kế toán (không bắt buộc)</label>
                            <input type="text" id="customerNoteInput" name="customer_note" class="form-control" maxlength="250" placeholder="Ví dụ: Đã chuyển từ TPBank lúc 21:45, nội dung <?= htmlspecialchars($booking['booking_code']) ?>">
                        </div>

                        <button type="submit" class="btn btn-outline">
                            <?= $existingProof !== '' ? 'Cập nhật lại ảnh thanh toán' : 'Tải ảnh thanh toán lên' ?>
                        </button>
                    </form>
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
    const proofInput = document.getElementById('proofImageInput');
    const proofPreviewWrap = document.getElementById('proofPreviewWrap');
    const proofPreviewImg = document.getElementById('proofPreviewImg');

    if (proofInput && proofPreviewWrap && proofPreviewImg) {
        proofInput.addEventListener('change', () => {
            const file = proofInput.files && proofInput.files[0];
            if (!file) {
                proofPreviewWrap.style.display = 'none';
                proofPreviewImg.src = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                proofPreviewImg.src = String(e.target?.result || '');
                proofPreviewWrap.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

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
