<div class="container-narrow" style="padding-top: 30px; padding-bottom: 70px;">
    <!-- BREADCRUMB -->
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span> <strong>Tra cứu đơn đặt phòng</strong>
    </div>

    <div class="section-header" style="margin-bottom: 30px; text-align: left;">
        <span class="section-eyebrow">Tra cứu đặt phòng</span>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Tra cứu đơn đặt phòng</h1>
        <p class="section-desc" style="margin: 0;">
            Quý khách có thể kiểm tra trạng thái phòng, thời gian nhận phòng hoặc yêu cầu hủy phòng bằng mã đặt phòng và Email/SĐT đăng ký.
        </p>
    </div>

    <!-- SEARCH FORM -->
    <div class="checkout-card" style="box-shadow: var(--shadow-sm); margin-bottom: 30px;">
        <form action="<?= BASE_URL ?>/booking/lookup" method="post">
            <div style="display: grid; grid-template-columns: 1fr 1fr auto; gap: 16px; align-items: end;">
                <div class="form-group">
                    <label class="form-label" for="lookupCode">Mã đặt phòng *</label>
                    <input type="text" name="code" id="lookupCode" class="form-control" placeholder="Ví dụ: LOTTE202611001" value="<?= htmlspecialchars($code ?? '') ?>" style="text-transform: uppercase;" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="lookupContact">Email hoặc Số điện thoại *</label>
                    <input type="text" name="contact" id="lookupContact" class="form-control" placeholder="Email hoặc SĐT đặt phòng" value="<?= htmlspecialchars($contact ?? '') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary" style="height: 48px; padding: 0 28px;">
                    Tra cứu ngay
                </button>
            </div>
        </form>
    </div>

    <!-- SEARCH RESULT -->
    <?php if ($booking): ?>
        <div class="receipt-card" style="margin-top: 20px;">
            <div class="receipt-top" style="padding: 24px; text-align: left; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                <div>
                    <span style="font-size: 12px; color: var(--gold); font-weight: 500;">Chi tiết đơn đặt</span>
                    <h2 class="tabular-nums" style="color: #fff; font-size: 22px; margin: 4px 0 0;"><?= htmlspecialchars($booking['booking_code']) ?></h2>
                </div>

                <div>
                    <?php if ($booking['booking_status'] === 'confirmed'): ?>
                        <span class="status-badge status-confirmed">Đã xác nhận</span>
                    <?php elseif ($booking['booking_status'] === 'pending_payment'): ?>
                        <span class="status-badge status-pending_payment">Chờ thanh toán cọc SePay</span>
                    <?php elseif ($booking['booking_status'] === 'pending_hotel_payment'): ?>
                        <span class="status-badge status-pending_hotel_payment">Chờ thanh toán tại khách sạn</span>
                    <?php elseif ($booking['booking_status'] === 'checked_in'): ?>
                        <span class="status-badge status-checked_in">Đã nhận phòng</span>
                    <?php elseif ($booking['booking_status'] === 'completed'): ?>
                        <span class="status-badge status-completed">Hoàn tất kỳ nghỉ</span>
                    <?php elseif ($booking['booking_status'] === 'cancelled'): ?>
                        <span class="status-badge status-cancelled">Đã hủy đơn</span>
                    <?php else: ?>
                        <span class="status-badge status-pending"><?= htmlspecialchars($booking['booking_status']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="receipt-body">
                <div class="receipt-details-grid">
                    <div class="receipt-item">
                        <label>Khách hàng:</label>
                        <strong><?= htmlspecialchars($booking['guest_name']) ?></strong>
                    </div>
                    <div class="receipt-item">
                        <label>Khách sạn:</label>
                        <strong><?= htmlspecialchars($booking['hotel_name']) ?></strong>
                        <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($booking['hotel_address'] ?? '54 Liễu Giai, Ba Đình, Hà Nội') ?></div>
                    </div>
                    <div class="receipt-item">
                        <label>Ngày nhận phòng:</label>
                        <strong><?= date('d/m/Y', strtotime($booking['check_in'])) ?> (14:00)</strong>
                    </div>
                    <div class="receipt-item">
                        <label>Ngày trả phòng:</label>
                        <strong><?= date('d/m/Y', strtotime($booking['check_out'])) ?> (12:00)</strong>
                    </div>
                    <div class="receipt-item">
                        <label>Thời gian lưu trú:</label>
                        <strong><?= (int)$booking['number_of_nights'] ?> đêm</strong> · <?= (int)$booking['total_guests'] ?> khách
                    </div>
                    <div class="receipt-item">
                        <label>Tổng thanh toán:</label>
                        <strong style="color: var(--primary); font-size: 16px;"><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> ₫</strong>
                    </div>
                </div>

                <!-- ROOMS & SERVICES TABLE -->
                <table class="receipt-table" style="margin-bottom: 24px;">
                    <thead>
                        <tr>
                            <th>Phòng &amp; Dịch vụ</th>
                            <th style="text-align: right;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($booking['rooms'])): ?>
                            <?php foreach ($booking['rooms'] as $r): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($r['room_name_snapshot'] ?: $r['room_type_name']) ?></strong>
                                        <span style="color: var(--primary); font-size: 12px; margin-left: 8px;">
                                            (<?= !empty($r['floor_number']) ? ('Tầng ' . (int)$r['floor_number'] . ' · ') : '' ?>Phòng <?= htmlspecialchars((string)($r['room_number_snapshot'] ?: $r['room_number'] ?: 'Đang xếp')) ?>)
                                        </span>
                                    </td>
                                    <td style="text-align: right;"><?= number_format((float)$r['subtotal'], 0, ',', '.') ?> ₫</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($booking['services'])): ?>
                            <?php foreach ($booking['services'] as $srv): ?>
                                <tr>
                                    <td><?= htmlspecialchars($srv['service_name']) ?> (x<?= (int)$srv['quantity'] ?>)</td>
                                    <td style="text-align: right;"><?= number_format((float)$srv['subtotal'], 0, ',', '.') ?> ₫</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($booking['incidental_charges'])): ?>
                            <?php foreach ($booking['incidental_charges'] as $ic): ?>
                                <tr>
                                    <td>
                                        <?= htmlspecialchars($ic['description']) ?> (x<?= (int)$ic['quantity'] ?>)
                                        <small style="color: <?= $ic['charge_type'] === 'damage_fee' ? 'var(--danger)' : 'var(--warning)' ?>; margin-left: 6px;">
                                            [<?= $ic['charge_type'] === 'damage_fee' ? 'Đền bù hư hỏng' : 'Dịch vụ phòng' ?>]
                                        </small>
                                    </td>
                                    <td style="text-align: right;"><?= number_format((float)$ic['subtotal'], 0, ',', '.') ?> ₫</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <!-- CHECK-IN / CHECK-OUT GUIDE & EXTEND STAY -->
                <div style="background: #fffdf9; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 14px 16px; margin-bottom: 18px; font-size: 13px; line-height: 1.6;">
                    <strong style="display: block; margin-bottom: 6px;">Hướng dẫn nhận &amp; trả phòng:</strong>
                    <div>• <strong>Nhận phòng (Check-in):</strong> Từ 14:00 ngày <?= date('d/m/Y', strtotime($booking['check_in'])) ?> tại Quầy Lễ tân tầng 1 (mang CCCD/Hộ chiếu + Mã đơn).<?php if (!empty($booking['actual_check_in'])): ?> <span style="color: var(--success); font-weight: 600;">[Đã nhận: <?= date('H:i d/m/Y', strtotime($booking['actual_check_in'])) ?>]</span><?php endif; ?></div>
                    <div>• <strong>Trả phòng (Check-out):</strong> Trước 12:00 trưa ngày <?= date('d/m/Y', strtotime($booking['check_out'])) ?> — trả thẻ từ tại Quầy Lễ tân và thanh toán phần còn lại/phát sinh (nếu có).<?php if (!empty($booking['actual_check_out'])): ?> <span style="color: var(--success); font-weight: 600;">[Đã trả: <?= date('H:i d/m/Y', strtotime($booking['actual_check_out'])) ?>]</span><?php endif; ?></div>
                </div>

                <?php if (in_array($booking['booking_status'], ['pending_payment', 'pending_hotel_payment', 'confirmed', 'checked_in'], true)): ?>
                    <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 14px 16px; margin-bottom: 20px;">
                        <strong style="display: block; font-size: 14px; margin-bottom: 4px;">Muốn ở thêm đêm hoặc trả phòng muộn?</strong>
                        <p style="font-size: 12px; color: var(--text-muted); margin: 0 0 10px;">Chọn số đêm muốn ở thêm bên dưới (hoặc gọi Lễ tân <a href="tel:02433331000" style="color: var(--primary); font-weight: 600;">024 3333 1000</a> nếu muốn trả phòng muộn sau 12:00).</p>
                        <form action="<?= BASE_URL ?>/booking/extend" method="post" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
                            <input type="hidden" name="code" value="<?= htmlspecialchars($booking['booking_code']) ?>">
                            <input type="hidden" name="contact" value="<?= htmlspecialchars($contact) ?>">
                            <input type="hidden" name="source" value="lookup">
                            <select name="extra_nights" class="form-select" style="width: auto; min-width: 170px;">
                                <option value="1">+1 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +1 day')) ?>)</option>
                                <option value="2">+2 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +2 days')) ?>)</option>
                                <option value="3">+3 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +3 days')) ?>)</option>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Xác nhận gia hạn thêm ngày lưu trú cho đơn này?');">Gia hạn ở thêm</button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- CANCELLATION OPTION -->
                <?php
                    $isNonRefundable = str_contains((string)($booking['special_request'] ?? ''), 'Gói không hoàn hủy');
                    $isCancellable = !$isNonRefundable
                        && in_array($booking['booking_status'], ['pending_payment', 'pending_hotel_payment', 'confirmed'], true)
                        && strtotime($booking['check_in']) > strtotime(date('Y-m-d'));
                ?>

                <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-light); padding-top: 20px; flex-wrap: wrap; gap: 14px;">
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php if ($booking['booking_status'] === 'pending_payment' && $booking['payment_method'] === 'online'): ?>
                            <a href="<?= BASE_URL ?>/booking/pay?code=<?= urlencode($booking['booking_code']) ?>" class="btn btn-primary">
                                Thanh toán QR SePay
                            </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/booking/success?code=<?= urlencode($booking['booking_code']) ?>" class="btn btn-outline">
                            <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                            <span>Xem phiếu đặt phòng</span>
                        </a>
                        <a href="<?= BASE_URL ?>/booking/invoice?code=<?= urlencode($booking['booking_code']) ?>" target="_blank" class="btn btn-outline">
                            <span>Xuất hóa đơn A4 / PDF</span>
                        </a>
                    </div>

                    <?php if ($isCancellable): ?>
                        <form action="<?= BASE_URL ?>/booking/cancel" method="post" onsubmit="return confirm('Quý khách có chắc chắn muốn hủy đơn đặt phòng này không? Thao tác này không thể hoàn tác.');">
                            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
                            <input type="hidden" name="code" value="<?= htmlspecialchars($booking['booking_code']) ?>">
                            <input type="hidden" name="contact" value="<?= htmlspecialchars($contact) ?>">
                            <input type="hidden" name="reason" value="Khách hủy từ trang tra cứu">
                            <button type="submit" class="btn btn-danger-outline">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                <span>Yêu cầu hủy đơn</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php elseif ($searched): ?>
        <!-- Handled by flash error, can show support box -->
        <div style="background: #fff; border: 1px solid var(--border); border-radius: var(--radius-md); padding: 30px; text-align: center;">
            <p style="color: var(--text-muted); margin-bottom: 14px;">Quý khách cần hỗ trợ kiểm tra lại thông tin đơn hàng? Vui lòng gọi trực tiếp hotline lễ tân:</p>
            <a href="tel:02433331000" class="btn btn-primary tabular-nums">
                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <span>024 3333 1000</span>
            </a>
        </div>
    <?php endif; ?>
</div>
