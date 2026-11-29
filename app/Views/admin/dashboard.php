<?php
$statusLabels = [
    'pending_payment' => 'Chờ thanh toán',
    'pending_hotel_payment' => 'Chờ thanh toán tại quầy',
    'confirmed' => 'Đã xác nhận',
    'checked_in' => 'Đã nhận phòng',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">Báo cáo vận hành</span>
        <h1>Tổng quan</h1>
        <p class="muted">Tổng hợp đơn đặt phòng, phòng hoạt động và doanh thu ghi nhận trong hệ thống.</p>
    </div>
    <div class="heading-date"><span>Hôm nay</span><strong><?= date('d/m/Y') ?></strong></div>
</div>

<div class="stats-grid">
    <article class="stat-card">
        <div class="stat-top"><span>Tổng đơn đặt phòng</span></div>
        <strong class="stat-value"><?= number_format($stats['bookings']) ?></strong>
        <span class="stat-foot">Tất cả đơn trong hệ thống</span>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Khách hàng</span></div>
        <strong class="stat-value"><?= number_format($stats['customers']) ?></strong>
        <span class="stat-foot">Tài khoản khách hàng</span>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Phòng đang quản lý</span></div>
        <strong class="stat-value"><?= number_format($stats['rooms']) ?></strong>
        <span class="stat-foot">Không tính phòng ngừng hoạt động</span>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Doanh thu đã thanh toán</span></div>
        <strong class="stat-value"><?= number_format($stats['revenue'], 0, ',', '.') ?><small>₫</small></strong>
        <span class="stat-foot">Tổng giao dịch thành công</span>
    </article>
</div>

<div class="content-grid">
    <section class="panel booking-panel">
        <div class="panel-heading">
            <div><span class="eyebrow">Hoạt động gần đây</span><h2>Đặt phòng mới nhất</h2></div>
            <span class="subtle-tag">8 đơn gần nhất</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Thời gian</th><th style="text-align: right;">Tổng tiền</th><th>Trạng thái</th></tr></thead>
                <tbody>
                <?php if (!$recentBookings): ?>
                    <tr><td colspan="5" class="empty-state">Chưa có đơn đặt phòng.</td></tr>
                <?php else: foreach ($recentBookings as $booking): ?>
                    <tr>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/bookings/show?id=<?= (int)$booking['id'] ?>" class="booking-code"><?= htmlspecialchars($booking['booking_code'], ENT_QUOTES, 'UTF-8') ?></a>
                            <small><?= $booking['payment_method'] === 'online' ? 'Online' : 'Tại khách sạn' ?><?php if (!empty($booking['has_proof'])): ?> · <span style="color: var(--success); font-weight: 600;">Có ảnh bill</span><?php endif; ?></small>
                        </td>
                        <td><?= htmlspecialchars($booking['guest_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="tabular-nums"><?= date('d/m/Y', strtotime($booking['check_in'])) ?><small>đến <?= date('d/m/Y', strtotime($booking['check_out'])) ?></small></td>
                        <td class="amount" style="text-align: right;"><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> ₫</td>
                        <td><span class="status status-<?= htmlspecialchars($booking['booking_status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$booking['booking_status']] ?? $booking['booking_status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel status-panel">
        <div class="panel-heading"><div><span class="eyebrow">Phân bổ đơn</span><h2>Trạng thái đặt phòng</h2></div></div>
        <?php $statusTotal = array_sum(array_column($statusCounts, 'total')); ?>
        <div class="status-total"><strong><?= number_format($statusTotal) ?></strong><span>Tổng đơn đặt phòng</span></div>
        <div class="status-list">
            <?php foreach ($statusCounts as $item): ?>
                <div class="status-row"><span class="status-bullet"></span><span><?= htmlspecialchars($statusLabels[$item['booking_status']] ?? $item['booking_status'], ENT_QUOTES, 'UTF-8') ?></span><strong><?= number_format((int)$item['total']) ?></strong></div>
            <?php endforeach; ?>
            <?php if (!$statusCounts): ?><p class="muted">Chưa có dữ liệu trạng thái.</p><?php endif; ?>
        </div>
    </section>
</div>

<?php $pendingProofPayments = $pendingProofPayments ?? []; ?>
<section class="panel" style="margin-top: 20px;">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Đối soát chuyển khoản</span>
            <h2>Thanh toán SePay &amp; Ảnh biên lai khách tải lên</h2>
        </div>
        <a class="table-action" href="<?= BASE_URL ?>/admin/payments?method=online">Xem tất cả giao dịch →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn / Giao dịch</th>
                    <th>Khách hàng &amp; Liên hệ</th>
                    <th>Ảnh biên lai</th>
                    <th style="text-align: right;">Số tiền cọc</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$pendingProofPayments): ?>
                    <tr><td colspan="6" class="empty-state">Chưa có giao dịch online cần đối soát hoặc ảnh biên lai mới.</td></tr>
                <?php else: foreach ($pendingProofPayments as $pp): ?>
                    <tr>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/payments/show?id=<?= (int)$pp['id'] ?>" class="booking-code"><?= htmlspecialchars($pp['booking_code'], ENT_QUOTES, 'UTF-8') ?></a>
                            <small class="mono"><?= htmlspecialchars((string)($pp['transaction_code'] ?: ('GD-' . $pp['id'])), ENT_QUOTES, 'UTF-8') ?></small>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($pp['guest_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <small style="display: block; margin-top: 2px;">
                                <?php if (!empty($pp['guest_phone'])): ?>
                                    <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string)$pp['guest_phone']), ENT_QUOTES, 'UTF-8') ?>" style="color: var(--primary); font-weight: 500;"><?= htmlspecialchars((string)$pp['guest_phone'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php endif; ?>
                                <?php if (!empty($pp['guest_email'])): ?>
                                    · <a href="mailto:<?= htmlspecialchars((string)$pp['guest_email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Hỗ trợ đối soát thanh toán đơn ' . $pp['booking_code']) ?>" style="color: var(--text-muted);"><?= htmlspecialchars((string)$pp['guest_email'], ENT_QUOTES, 'UTF-8') ?></a>
                                <?php endif; ?>
                            </small>
                        </td>
                        <td>
                            <?php if (!empty($pp['proof_image'])): ?>
                                <a href="<?= asset_url($pp['proof_image']) ?>" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                                    <img src="<?= asset_url($pp['proof_image']) ?>" alt="Biên lai <?= htmlspecialchars($pp['booking_code'], ENT_QUOTES, 'UTF-8') ?>" style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px; border: 1px solid var(--border);">
                                    <span style="font-size: 12px; font-weight: 600; color: var(--primary);">Xem ảnh</span>
                                </a>
                            <?php else: ?>
                                <span class="muted" style="font-size: 12px;">Chưa tải ảnh</span>
                            <?php endif; ?>
                        </td>
                        <td class="amount" style="text-align: right;"><?= number_format((float)$pp['amount'], 0, ',', '.') ?> ₫</td>
                        <td>
                            <span class="status <?= $pp['payment_status'] === 'success' ? 'status-confirmed' : ($pp['payment_status'] === 'pending' ? 'status-pending_payment' : 'status-cancelled') ?>">
                                <?= $pp['payment_status'] === 'success' ? 'Thành công' : ($pp['payment_status'] === 'pending' ? 'Chờ đối soát' : htmlspecialchars($pp['payment_status'], ENT_QUOTES, 'UTF-8')) ?>
                            </span>
                        </td>
                        <td><a class="table-action" href="<?= BASE_URL ?>/admin/payments/show?id=<?= (int)$pp['id'] ?>">Kiểm tra →</a></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="dashboard-note"><span class="note-icon">i</span><div><strong>Dữ liệu đồng bộ trực tiếp với MySQL</strong><p>Số liệu được tổng hợp theo thời gian thực từ các bảng đặt phòng, khách hàng, phòng và giao dịch thanh toán.</p></div></div>
