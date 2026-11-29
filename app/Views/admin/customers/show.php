<?php
$esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$labels = [
    'pending_payment' => 'Chờ thanh toán online',
    'pending_hotel_payment' => 'Chờ thanh toán tại quầy',
    'confirmed' => 'Đã xác nhận',
    'checked_in' => 'Đã nhận phòng',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
];
$statusLabels = [
    'active' => 'Đang hoạt động',
    'inactive' => 'Ngừng hoạt động',
    'blocked' => 'Đã khóa',
];
$hasPassword = !empty($customer['password_hash']);
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">Hồ sơ khách hàng</span>
        <h1><?= $esc($customer['full_name']) ?></h1>
        <p class="muted">Hồ sơ khách hàng, thông tin bảo mật tài khoản và toàn bộ đơn đặt phòng liên kết.</p>
    </div>
    <div class="row-actions">
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/customers">← Danh sách</a>
        <a class="btn-primary" href="<?= BASE_URL ?>/admin/customers/edit?id=<?= (int)$customer['id'] ?>">Chỉnh sửa</a>
    </div>
</div>

<?php foreach (['success' => 'alert-success', 'error' => 'alert-error'] as $k => $class): ?>
    <?php if (!empty($_SESSION['flash_' . $k])): ?>
        <div class="<?= $class ?>"><?= $esc($_SESSION['flash_' . $k]) ?></div>
        <?php unset($_SESSION['flash_' . $k]); ?>
    <?php endif; ?>
<?php endforeach; ?>

<div class="booking-detail-grid">
    <div class="booking-detail-main">
        <section class="panel detail-panel">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">Thông tin tài khoản</span>
                    <h2>Thông tin cá nhân</h2>
                </div>
                <span class="status <?= $customer['status'] === 'active' ? 'status-confirmed' : ($customer['status'] === 'blocked' ? 'status-cancelled' : 'status-pending_payment') ?>">
                    <?= $statusLabels[$customer['status']] ?? $customer['status'] ?>
                </span>
            </div>
            <div class="detail-grid">
                <div><small>ID tài khoản</small><strong>#<?= (int)$customer['id'] ?></strong></div>
                <div><small>Vai trò</small><strong><?= $esc($customer['role'] ?? 'customer') ?></strong></div>
                <div><small>Họ và tên</small><strong><?= $esc($customer['full_name']) ?></strong></div>
                <div><small>Email đăng nhập</small><strong><?= $esc($customer['email']) ?></strong></div>
                <div><small>Số điện thoại</small><strong><?= $esc($customer['phone'] ?: 'Chưa cập nhật') ?></strong></div>
                <div><small>Giới tính</small><strong><?= ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'][$customer['gender']] ?? 'Khác' ?></strong></div>
                <div><small>Ngày tạo tài khoản</small><strong><?= date('d/m/Y H:i', strtotime($customer['created_at'])) ?></strong></div>
                <div><small>Cập nhật gần nhất</small><strong><?= date('d/m/Y H:i', strtotime($customer['updated_at'])) ?></strong></div>
            </div>
        </section>

        <section class="panel detail-panel">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">Bảo mật &amp; Đăng nhập</span>
                    <h2>Mật khẩu tài khoản khách hàng</h2>
                </div>
                <span class="<?= $hasPassword ? 'badge-success' : 'badge-warning' ?>">
                    <?= $hasPassword ? 'Đã thiết lập mật khẩu' : 'Chưa có mật khẩu' ?>
                </span>
            </div>

            <div class="detail-grid" style="margin-bottom: 16px;">
                <div style="grid-column: 1 / -1;">
                    <small>Mã băm mật khẩu lưu trong CSDL (Bcrypt 1 chiều)</small>
                    <?php if ($hasPassword): ?>
                        <code style="display: block; margin-top: 4px; padding: 8px 10px; background: #f8fafc; border: 1px solid var(--line); border-radius: 6px; font-size: 12px; word-break: break-all;"><?= $esc($customer['password_hash']) ?></code>
                    <?php else: ?>
                        <strong class="muted">Chưa thiết lập</strong>
                    <?php endif; ?>
                </div>
            </div>

            <div class="workflow-hint" style="margin-bottom: 16px;">
                Vì lý do bảo mật (<code>password_hash</code> mã hóa 1 chiều Bcrypt), hệ thống không lưu mật khẩu dạng chữ thô nên không thể giải mã ngược mật khẩu cũ. Nếu khách quên hoặc cần hỗ trợ, Admin có thể cấp mật khẩu mới trực tiếp bên dưới.
            </div>

            <form method="post" action="<?= BASE_URL ?>/admin/customers/reset-password" class="simple-filter" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                <input type="hidden" name="_csrf" value="<?= $esc(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= (int)$customer['id'] ?>">
                <input type="text" id="adminNewCustomerPassword" name="new_password" minlength="6" required placeholder="Nhập mật khẩu mới (tối thiểu 6 ký tự)..." style="flex: 1; min-width: 240px;">
                <button type="button" class="btn-reset" onclick="const c='ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';let p='';for(let i=0;i<8;i++)p+=c[Math.floor(Math.random()*c.length)];document.getElementById('adminNewCustomerPassword').value=p;">Tạo ngẫu nhiên</button>
                <button type="submit" class="btn-primary">Cấp mật khẩu mới</button>
            </form>
        </section>

        <section class="panel detail-panel">
            <div class="panel-heading">
                <div>
                    <span class="eyebrow">Lịch sử giao dịch</span>
                    <h2>Lịch sử đặt phòng</h2>
                </div>
                <span class="subtle-tag"><?= count($customer['bookings']) ?> đơn</span>
            </div>
            <?php if (!$customer['bookings']): ?>
                <p class="muted">Khách hàng chưa có đơn đặt phòng nào liên kết với tài khoản này.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="booking-management-table">
                        <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách sạn</th>
                            <th>Thời gian</th>
                            <th>Thanh toán</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($customer['bookings'] as $b): ?>
                            <tr>
                                <td>
                                    <strong class="booking-code"><?= $esc($b['booking_code']) ?></strong>
                                    <small><?= date('d/m/Y', strtotime($b['created_at'])) ?></small>
                                </td>
                                <td><?= $esc($b['hotel_name'] ?? '—') ?></td>
                                <td><?= date('d/m/Y', strtotime($b['check_in'])) ?> – <?= date('d/m/Y', strtotime($b['check_out'])) ?></td>
                                <td>
                                    <?= $b['payment_method'] === 'online' ? 'Online' : 'Tại khách sạn' ?>
                                    <small><?= $b['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' ?></small>
                                </td>
                                <td class="amount"><?= number_format((float)$b['total_amount'], 0, ',', '.') ?> ₫</td>
                                <td><span class="status status-<?= $esc($b['booking_status']) ?>"><?= $esc($labels[$b['booking_status']] ?? $b['booking_status']) ?></span></td>
                                <td><a class="table-action" href="<?= BASE_URL ?>/admin/bookings/show?id=<?= (int)$b['id'] ?>">Xem đơn</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="booking-detail-side">
        <section class="panel payment-summary-panel">
            <span class="eyebrow">Tóm tắt khách hàng</span>
            <h2>Tổng quan</h2>
            <div class="side-info"><small>Tổng số đơn</small><strong><?= (int)$customer['booking_count'] ?> đơn</strong></div>
            <div class="side-info"><small>Giá trị đơn không bị hủy</small><strong><?= number_format((float)$customer['booking_value'], 0, ',', '.') ?> ₫</strong></div>
            <div class="workflow-hint">Khách hàng được liên kết bằng <code>user_id</code>. Thông tin khách trên từng đơn vẫn được lưu riêng để bảo toàn lịch sử giao dịch.</div>
        </section>
    </aside>
</div>
