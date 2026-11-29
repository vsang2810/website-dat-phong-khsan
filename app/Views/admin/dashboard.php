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
                            <small><?= $booking['payment_method'] === 'online' ? 'Online' : 'Tại khách sạn' ?></small>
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
<div class="dashboard-note"><span class="note-icon">i</span><div><strong>Dữ liệu đồng bộ trực tiếp với MySQL</strong><p>Số liệu được tổng hợp theo thời gian thực từ các bảng đặt phòng, khách hàng, phòng và giao dịch thanh toán.</p></div></div>
