<?php
$esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$statusLabels=['pending'=>'Chờ xử lý','success'=>'Thành công','failed'=>'Thất bại','refunded'=>'Đã ghi nhận hoàn tiền'];
?>
<div class="page-heading"><div><span class="eyebrow">Chi tiết giao dịch</span><h1 class="mono"><?= $esc($payment['transaction_code']?:'Giao dịch #'.$payment['id']) ?></h1><p class="muted">Chi tiết giao dịch và đơn đặt phòng liên quan.</p></div><a class="btn-reset" href="<?= BASE_URL ?>/admin/payments">← Quay lại danh sách</a></div>
<?php foreach(['success'=>'alert-success','error'=>'alert-error'] as $k=>$class):if(!empty($_SESSION['flash_'.$k])): ?><div class="<?= $class ?>"><?= $esc($_SESSION['flash_'.$k]) ?></div><?php unset($_SESSION['flash_'.$k]);endif;endforeach; ?>
<div class="booking-detail-grid"><div class="booking-detail-main">
<section class="panel detail-panel"><div class="panel-heading"><div><span class="eyebrow">Giao dịch</span><h2>Thông tin giao dịch</h2></div><span class="status <?= $payment['payment_status']==='success'?'status-confirmed':($payment['payment_status']==='pending'?'status-pending_payment':'status-cancelled') ?>"><?= $statusLabels[$payment['payment_status']]??$esc($payment['payment_status']) ?></span></div><div class="detail-grid">
<div><small>Mã giao dịch</small><strong class="mono"><?= $esc($payment['transaction_code']?:'GD-'.$payment['id']) ?></strong></div><div><small>Số tiền</small><strong class="amount"><?= number_format((float)$payment['amount'],0,',','.') ?> ₫</strong></div><div><small>Phương thức</small><strong><?= $payment['payment_method']==='online'?'Thanh toán online':'Thanh toán tại quầy' ?></strong></div><div><small>Cổng thanh toán</small><strong><?= $esc($payment['payment_gateway']?:'—') ?></strong></div><div><small>Thời gian tạo</small><strong><?= date('d/m/Y H:i',strtotime($payment['created_at'])) ?></strong></div><div><small>Thời gian thanh toán</small><strong><?= $payment['paid_at']?date('d/m/Y H:i',strtotime($payment['paid_at'])):'Chưa ghi nhận' ?></strong></div><div><small>Người xác nhận</small><strong><?= $esc($payment['confirmer_name']?:'—') ?></strong></div></div><?php if($payment['note']): ?><p class="request-note"><?= nl2br($esc($payment['note'])) ?></p><?php endif; ?></section>
<section class="panel detail-panel"><div class="panel-heading"><div><span class="eyebrow">Đơn liên quan</span><h2>Đơn đặt phòng liên quan</h2></div><a class="table-action" href="<?= BASE_URL ?>/admin/bookings/show?id=<?= (int)$payment['booking_id'] ?>">Mở đơn →</a></div><div class="detail-grid"><div><small>Mã đơn</small><strong class="mono"><?= $esc($payment['booking_code']) ?></strong></div><div><small>Khách hàng</small><strong><?= $esc($payment['guest_name']) ?></strong></div><div><small>Số điện thoại</small><strong><?php if(!empty($payment['guest_phone'])): ?><a href="tel:<?= $esc(preg_replace('/\s+/', '', (string)$payment['guest_phone'])) ?>"><?= $esc($payment['guest_phone']) ?></a><?php else: ?>—<?php endif; ?></strong></div><div><small>Email</small><strong><?php if(!empty($payment['guest_email'])): ?><a href="mailto:<?= $esc($payment['guest_email']) ?>?subject=<?= rawurlencode('Hỗ trợ đối soát thanh toán đơn ' . $payment['booking_code']) ?>"><?= $esc($payment['guest_email']) ?></a><?php else: ?>—<?php endif; ?></strong></div><div><small>Tổng giá trị đơn</small><strong><?= number_format((float)$payment['booking_total'],0,',','.') ?> ₫</strong></div><div><small>Trạng thái đơn</small><strong><?= $esc($payment['booking_status']) ?></strong></div><div><small>Trạng thái thanh toán đơn</small><strong><?= $esc($payment['booking_payment_status']) ?></strong></div></div></section>
<section class="panel detail-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Chứng từ chuyển khoản</span>
            <h2>Ảnh xác nhận thanh toán (Bill)</h2>
        </div>
        <?php if (!empty($payment['proof_image'])): ?>
            <a class="table-action" href="<?= asset_url($payment['proof_image']) ?>" target="_blank" rel="noopener">Mở ảnh gốc ↗</a>
        <?php endif; ?>
    </div>
    <?php if (!empty($payment['proof_image'])): ?>
        <div style="background: var(--bg); border: 1px solid var(--border); border-radius: 10px; padding: 14px; text-align: center;">
            <a href="<?= asset_url($payment['proof_image']) ?>" target="_blank" rel="noopener" style="display: inline-block; max-width: 100%;">
                <img src="<?= asset_url($payment['proof_image']) ?>" alt="Ảnh biên lai thanh toán <?= $esc($payment['booking_code']) ?>" style="max-width: 100%; max-height: 460px; object-fit: contain; border-radius: 6px; display: block; margin: 0 auto;">
            </a>
            <p class="muted" style="margin: 10px 0 0; font-size: 12px;">Nhấn vào ảnh để xem kích thước đầy đủ và đối chiếu mã giao dịch, số tiền, nội dung chuyển khoản.</p>
        </div>
    <?php else: ?>
        <div class="workflow-hint" style="margin-bottom: 0;">Khách hàng chưa tải lên ảnh biên lai chuyển khoản cho giao dịch này.</div>
    <?php endif; ?>
</section>
</div><aside class="booking-detail-side"><section class="panel workflow-panel"><span class="eyebrow">Xử lý thanh toán</span><h2>Xử lý thanh toán</h2>
<?php if($payment['payment_method']==='pay_at_hotel' && $payment['payment_status']==='pending' && $payment['booking_status']==='pending_hotel_payment'): ?><div class="workflow-hint hint-warn">Chỉ thao tác sau khi khách đã đến quầy và nhân viên đã thực thu đủ số tiền của đơn.</div><form method="post" action="<?= BASE_URL ?>/admin/payments/confirm-hotel" onsubmit="return confirm('Xác nhận đã nhận đủ tiền mặt/thanh toán tại quầy từ khách?')"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$payment['booking_id'] ?>"><button class="btn-primary workflow-button">Xác nhận đã thu tiền tại quầy</button></form>
<?php elseif($payment['payment_method']==='online' && $payment['payment_status']==='pending'): ?><div class="workflow-hint hint-warn">Giao dịch SePay đang chờ đối soát tự động. Nếu đã kiểm tra tài khoản TPBank hoặc ảnh biên lai khớp số tiền cọc, bạn có thể xác nhận ngay bên dưới.</div><form method="post" action="<?= BASE_URL ?>/admin/payments/confirm-online" onsubmit="return confirm('Xác nhận đã nhận đủ tiền cọc chuyển khoản cho đơn <?= $esc($payment['booking_code']) ?>?')"><input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>"><input type="hidden" name="booking_id" value="<?= (int)$payment['booking_id'] ?>"><input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>"><button class="btn-primary workflow-button">Xác nhận đã nhận tiền cọc SePay</button></form><a class="btn-reset workflow-button" style="text-align:center; margin-top:8px;" href="<?= BASE_URL ?>/admin/bookings/show?id=<?= (int)$payment['booking_id'] ?>">Mở chi tiết đơn đặt phòng</a>
<?php elseif($payment['payment_method']==='online'): ?><div class="workflow-hint">Giao dịch online được đối soát qua SePay.</div>
<?php elseif($payment['payment_status']==='success'): ?><div class="workflow-hint hint-good">Giao dịch đã được ghi nhận thành công. Không thể chỉnh sửa trạng thái tại đây.</div>
<?php else: ?><div class="workflow-hint">Không có thao tác phù hợp với trạng thái giao dịch hiện tại.</div><?php endif; ?></section>
<section class="panel workflow-panel" style="margin-top: 16px;">
    <span class="eyebrow">Hỗ trợ sự cố</span>
    <h2>Liên hệ khách hàng</h2>
    <p class="muted" style="margin-top: 4px;">Liên hệ trực tiếp với khách nếu chuyển khoản sai nội dung, thiếu tiền cọc hoặc ảnh biên lai bị mờ.</p>
    <div style="display: grid; gap: 10px; margin-top: 12px; font-size: 13px;">
        <div style="padding: 10px 12px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px;">
            <div class="muted" style="font-size: 11px;">Khách hàng</div>
            <strong><?= $esc($payment['guest_name']) ?></strong>
        </div>
        <?php if (!empty($payment['guest_phone'])): ?>
            <div style="padding: 10px 12px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <div>
                    <div class="muted" style="font-size: 11px;">Số điện thoại</div>
                    <strong class="mono"><?= $esc($payment['guest_phone']) ?></strong>
                </div>
                <a class="btn-primary" style="padding: 6px 12px; font-size: 12px; text-decoration: none;" href="tel:<?= $esc(preg_replace('/\s+/', '', (string)$payment['guest_phone'])) ?>">Gọi ngay</a>
            </div>
        <?php endif; ?>
        <?php if (!empty($payment['guest_email'])): ?>
            <div style="padding: 10px 12px; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                <div style="min-width: 0;">
                    <div class="muted" style="font-size: 11px;">Email</div>
                    <strong style="word-break: break-all;"><?= $esc($payment['guest_email']) ?></strong>
                </div>
                <a class="btn-reset" style="padding: 6px 12px; font-size: 12px; white-space: nowrap;" href="mailto:<?= $esc($payment['guest_email']) ?>?subject=<?= rawurlencode('Hỗ trợ đối soát thanh toán đơn ' . $payment['booking_code']) ?>&body=<?= rawurlencode('Xin chào ' . $payment['guest_name'] . ",\n\nLotte Hotel Hà Nội liên hệ về giao dịch thanh toán cho đơn đặt phòng " . $payment['booking_code'] . ".\n") ?>">Gửi email</a>
            </div>
        <?php endif; ?>
    </div>
</section>
</aside></div>
