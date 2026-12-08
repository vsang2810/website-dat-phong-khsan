<div class="container confirmation-wrap">
    <div class="receipt-card">
        <!-- TOP HEADER -->
        <div class="receipt-top">
            <div class="receipt-badge-success">
                <svg class="ui-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h1 style="color: #fff; font-size: 28px; margin: 0 0 8px;">Đặt phòng thành công</h1>
            <p style="color: #c9cbcd; font-size: 14px; margin: 0;">
                Cảm ơn quý khách đã tin tưởng và lựa chọn LOTTE HOTEL HANOI. Chúng tôi đã gửi thông tin xác nhận qua email của quý khách.
            </p>
            <div class="receipt-code-highlight">
                Mã đặt phòng: <?= htmlspecialchars($booking['booking_code']) ?>
            </div>
        </div>

        <!-- RECEIPT BODY -->
        <div class="receipt-body">
            <?php
                $viDays = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
                $ciTs = strtotime($booking['check_in']);
                $coTs = strtotime($booking['check_out']);
                $ciDayName = $viDays[(int)date('w', $ciTs)];
                $coDayName = $viDays[(int)date('w', $coTs)];
                $statusTextMap = [
                    'pending_payment' => 'Chờ thanh toán cọc',
                    'pending_hotel_payment' => 'Chờ thanh toán tại quầy',
                    'confirmed' => 'Đã xác nhận giữ phòng',
                    'checked_in' => 'Đang lưu trú (Đã Check-in)',
                    'completed' => 'Đã hoàn tất (Đã Check-out)',
                    'cancelled' => 'Đã hủy đơn',
                ];
            ?>
            <!-- TRAVELOKA / BOOKING STYLE CHECK-IN / CHECK-OUT TIMELINE -->
            <div style="display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: center; background: #faf8f5; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 16px 20px; margin-bottom: 24px;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); display: block;">Nhận phòng (Check-in)</span>
                    <strong class="tabular-nums" style="font-size: 16px; color: var(--dark); display: block; margin-top: 2px;"><?= $ciDayName ?>, <?= date('d/m/Y', $ciTs) ?></strong>
                    <span style="font-size: 12px; color: var(--primary); font-weight: 600;">Từ 14:00 (Tiêu chuẩn)</span>
                </div>
                <div style="text-align: center; padding: 6px 14px; border-radius: 999px; background: #fff; border: 1px solid var(--border); font-size: 12px; font-weight: 600; color: var(--dark);">
                    <?= (int)$booking['number_of_nights'] ?> đêm
                    <div style="font-size: 11px; font-weight: 500; color: var(--text-muted); margin-top: 2px;"><?= htmlspecialchars($statusTextMap[$booking['booking_status']] ?? $booking['booking_status']) ?></div>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); display: block;">Trả phòng (Check-out)</span>
                    <strong class="tabular-nums" style="font-size: 16px; color: var(--dark); display: block; margin-top: 2px;"><?= $coDayName ?>, <?= date('d/m/Y', $coTs) ?></strong>
                    <span style="font-size: 12px; color: var(--primary); font-weight: 600;">Trước 12:00 trưa</span>
                </div>
            </div>

            <!-- 1. GUEST & STAY DETAILS -->
            <div class="receipt-section-title">Thông tin kỳ nghỉ &amp; Khách lưu trú</div>
            <div class="receipt-details-grid">
                <div class="receipt-item">
                    <label>Khách sạn:</label>
                    <strong><?= htmlspecialchars($booking['hotel_name']) ?></strong>
                    <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($booking['hotel_address'] ?? '54 Liễu Giai, Ba Đình, Hà Nội') ?></div>
                </div>
                <div class="receipt-item">
                    <label>Họ và tên khách hàng:</label>
                    <strong><?= htmlspecialchars($booking['guest_name']) ?></strong>
                </div>
                <div class="receipt-item">
                    <label>Ngày nhận phòng (Check-in):</label>
                    <strong><?= date('d/m/Y', strtotime($booking['check_in'])) ?></strong> (từ 14:00)
                </div>
                <div class="receipt-item">
                    <label>Ngày trả phòng (Check-out):</label>
                    <strong><?= date('d/m/Y', strtotime($booking['check_out'])) ?></strong> (trước 12:00)
                </div>
                <div class="receipt-item">
                    <label>Thời gian lưu trú:</label>
                    <strong><?= (int)$booking['number_of_nights'] ?> đêm</strong> · <?= (int)$booking['total_guests'] ?> khách
                </div>
                <div class="receipt-item">
                    <label>Thông tin liên lạc:</label>
                    <div><?= htmlspecialchars($booking['guest_phone']) ?></div>
                    <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($booking['guest_email']) ?></div>
                </div>
            </div>

            <!-- 2. ROOM & PRICING TABLE -->
            <div class="receipt-section-title">Chi tiết phòng &amp; Dịch vụ</div>
            <table class="receipt-table">
                <thead>
                    <tr>
                        <th>Hạng mục</th>
                        <th style="text-align: center;">Số lượng</th>
                        <th style="text-align: right;">Đơn giá</th>
                        <th style="text-align: right;">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($booking['rooms'])): ?>
                        <?php foreach ($booking['rooms'] as $r): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($r['room_name_snapshot'] ?: $r['room_type_name']) ?></strong>
                                    <div style="font-size: 12px; color: var(--primary); margin-top: 2px;">
                                        <?php if (!empty($r['floor_number'])): ?>
                                            Vị trí: <strong>Tầng <?= (int)$r['floor_number'] ?></strong> ·
                                        <?php endif; ?>
                                        <?php if (!empty($r['room_number_snapshot'])): ?>
                                            Phòng số: <strong><?= htmlspecialchars($r['room_number_snapshot']) ?></strong>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="text-align: center;"><?= (int)$booking['number_of_nights'] ?> đêm</td>
                                <td style="text-align: right;"><?= number_format((float)$r['price_per_night'], 0, ',', '.') ?> ₫</td>
                                <td style="text-align: right;"><strong><?= number_format((float)$r['subtotal'], 0, ',', '.') ?> ₫</strong></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($booking['services'])): ?>
                        <?php foreach ($booking['services'] as $srv): ?>
                            <tr>
                                <td><?= htmlspecialchars($srv['service_name']) ?></td>
                                <td style="text-align: center;"><?= (int)$srv['quantity'] ?></td>
                                <td style="text-align: right;"><?= number_format((float)$srv['unit_price'], 0, ',', '.') ?> ₫</td>
                                <td style="text-align: right;"><?= number_format((float)$srv['subtotal'], 0, ',', '.') ?> ₫</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($booking['incidental_charges'])): ?>
                        <?php foreach ($booking['incidental_charges'] as $ic): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($ic['description']) ?>
                                    <div style="font-size: 11px; color: <?= $ic['charge_type'] === 'damage_fee' ? 'var(--danger)' : 'var(--warning)' ?>;">
                                        <?= $ic['charge_type'] === 'damage_fee' ? 'Phí đền bù hư hỏng phòng' : 'Dịch vụ dùng thêm trong phòng' ?>
                                    </div>
                                </td>
                                <td style="text-align: center;"><?= (int)$ic['quantity'] ?></td>
                                <td style="text-align: right;"><?= number_format((float)$ic['unit_price'], 0, ',', '.') ?> ₫</td>
                                <td style="text-align: right;"><?= number_format((float)$ic['subtotal'], 0, ',', '.') ?> ₫</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <tr>
                        <td colspan="3" style="text-align: right; border-top: 1px solid var(--border);">Tiền phòng tạm tính (<?= count($booking['rooms'] ?? []) ?: 1 ?> phòng):</td>
                        <td style="text-align: right; border-top: 1px solid var(--border);"><?= number_format((float)$booking['subtotal'], 0, ',', '.') ?> ₫</td>
                    </tr>
                    <tr>
                        <td colspan="3" style="text-align: right; font-size: 12px; color: var(--text-muted);">Đã bao gồm thuế VAT (8%) &amp; phí phục vụ (5%):</td>
                        <td style="text-align: right; font-size: 12px; color: var(--text-muted);"><?= number_format(round((float)$booking['subtotal'] * (0.13 / 1.13)), 0, ',', '.') ?> ₫</td>
                    </tr>

                    <?php if ((float)$booking['service_amount'] > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right;">Dịch vụ kèm theo:</td>
                            <td style="text-align: right;">+<?= number_format((float)$booking['service_amount'], 0, ',', '.') ?> ₫</td>
                        </tr>
                    <?php endif; ?>

                    <?php if ((float)$booking['discount_amount'] > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right; color: var(--success);">
                                Giảm giá ưu đãi (<?= htmlspecialchars($booking['promotion_code'] ?? 'VOUCHER') ?>):
                            </td>
                            <td style="text-align: right; color: var(--success);">-<?= number_format((float)$booking['discount_amount'], 0, ',', '.') ?> ₫</td>
                        </tr>
                    <?php endif; ?>

                    <tr style="font-size: 16px; background: var(--primary-soft);">
                        <td colspan="3" style="text-align: right; font-weight: 600; color: var(--dark);">Tổng cộng:</td>
                        <td class="tabular-nums" style="text-align: right; font-weight: 600; color: var(--primary); font-size: 18px;">
                            <?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> ₫
                        </td>
                    </tr>
                    <?php
                        $isPaid = ($booking['payment_status'] ?? '') === 'paid';
                        $isPartial = ($booking['payment_status'] ?? '') === 'partially_paid';
                        $paidDisplay = $isPaid
                            ? (float)$booking['total_amount']
                            : ($isPartial ? (float)($booking['deposit_amount'] ?? 0) : 0.0);
                        $requiredDeposit = (!$isPaid && !$isPartial) ? (float)($booking['deposit_amount'] ?? 0) : 0.0;
                        $remDisplay = $isPaid
                            ? 0.0
                            : ($isPartial
                                ? max(0.0, (float)($booking['remaining_amount'] ?? ((float)$booking['total_amount'] - $paidDisplay)))
                                : max(0.0, (float)$booking['total_amount'] - $requiredDeposit));
                    ?>
                    <?php if ($paidDisplay > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right; font-size: 13px; color: var(--success);">Đã thanh toán / Đã cọc:</td>
                            <td class="tabular-nums" style="text-align: right; font-size: 13px; font-weight: 600; color: var(--success);"><?= number_format($paidDisplay, 0, ',', '.') ?> ₫</td>
                        </tr>
                    <?php elseif ($requiredDeposit > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right; font-size: 13px; color: var(--warning);">Cần cọc giữ phòng (30% qua SePay):</td>
                            <td class="tabular-nums" style="text-align: right; font-size: 13px; font-weight: 600; color: var(--warning);"><?= number_format($requiredDeposit, 0, ',', '.') ?> ₫</td>
                        </tr>
                    <?php endif; ?>
                    <?php if ($remDisplay > 0): ?>
                        <tr>
                            <td colspan="3" style="text-align: right; font-size: 13px; color: var(--dark);">Còn lại thanh toán khi trả phòng (Check-out):</td>
                            <td class="tabular-nums" style="text-align: right; font-size: 13px; font-weight: 600; color: var(--dark);"><?= number_format($remDisplay, 0, ',', '.') ?> ₫</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- 3. PAYMENT STATUS & INSTRUCTIONS -->
            <div class="receipt-section-title">Tình trạng thanh toán &amp; Hướng dẫn</div>
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; background: #faf8f5; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 16px 20px; margin-bottom: 24px;">
                <div style="flex: 1 1 260px; min-width: 0;">
                    <label style="font-size: 12px; color: var(--text-muted); display: block;">Hình thức &amp; Trạng thái:</label>
                    <div style="display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 14px; margin-top: 4px; color: var(--dark);">
                        <?php if ($booking['payment_method'] === 'online'): ?>
                            <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                            <span>Thanh toán trực tuyến (SePay)</span>
                        <?php else: ?>
                            <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                            <span>Thanh toán tại quầy</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($booking['payment_method'] !== 'online'): ?>
                        <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                            Cọc 30% qua SePay trong 24h · Phần còn lại thu khi Check-out
                        </div>
                    <?php endif; ?>
                </div>

                <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px; flex-shrink: 0;">
                    <?php if ($booking['payment_status'] === 'paid'): ?>
                        <span class="status-badge status-paid" style="font-size: 13px; padding: 6px 14px;">Đã thanh toán đủ</span>
                    <?php elseif ($booking['payment_status'] === 'partially_paid'): ?>
                        <span class="status-badge status-paid" style="font-size: 13px; padding: 6px 14px;">Đã cọc <?= number_format((float)($booking['deposit_amount'] ?? 0), 0, ',', '.') ?> ₫ · Còn <?= number_format((float)($booking['remaining_amount'] ?? 0), 0, ',', '.') ?> ₫ khi Check-out</span>
                    <?php else: ?>
                        <span class="status-badge status-pending" style="font-size: 13px; padding: 6px 14px;">
                            Chờ cọc 30% qua SePay<?= !empty($booking['deposit_deadline']) ? (' (trước ' . date('H:i d/m', strtotime($booking['deposit_deadline'])) . ')') : '' ?>
                        </span>
                        <?php if (in_array($booking['booking_status'], ['pending_payment', 'pending_hotel_payment'], true)): ?>
                            <a href="<?= BASE_URL ?>/booking/pay?code=<?= urlencode($booking['booking_code']) ?>" class="btn btn-primary btn-sm">Thanh toán cọc 30% ngay</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($booking['special_request'])): ?>
                <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 24px; padding: 12px; background: #fff; border: 1px solid var(--border-light); border-radius: var(--radius-sm); white-space: pre-line;">
                    <strong>Ghi chú yêu cầu đặc biệt:</strong> <?= htmlspecialchars($booking['special_request']) ?>
                </div>
            <?php endif; ?>

            <!-- 4. CHECK-IN / CHECK-OUT & ROOM LOCATION GUIDE -->
            <div class="receipt-section-title">Vị trí phòng &amp; Hướng dẫn Check-in / Check-out</div>
            <div style="background: #fffdf9; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 18px 20px; margin-bottom: 24px; font-size: 13px; line-height: 1.7;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 14px; padding-bottom: 14px; border-bottom: 1px dashed var(--border);">
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 12px;">Địa điểm lưu trú</span>
                        <strong><?= htmlspecialchars($booking['hotel_name']) ?></strong>
                        <div style="color: var(--text-muted);"><?= htmlspecialchars($booking['hotel_address'] ?? '54 Liễu Giai, Ba Đình, Hà Nội') ?></div>
                    </div>
                    <div>
                        <span style="color: var(--text-muted); display: block; font-size: 12px;">Vị trí phòng được xếp</span>
                        <?php if (!empty($booking['rooms'])): ?>
                            <?php foreach ($booking['rooms'] as $locR): ?>
                                <div>
                                    <strong><?= htmlspecialchars($locR['room_name_snapshot'] ?: $locR['room_type_name']) ?></strong> —
                                    <span style="color: var(--primary); font-weight: 700;">
                                        <?= !empty($locR['floor_number']) ? ('Tầng ' . (int)$locR['floor_number'] . ' · ') : '' ?>Phòng <?= htmlspecialchars((string)($locR['room_number_snapshot'] ?: $locR['room_number'] ?: 'Đang xếp')) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <ul style="margin: 0; padding-left: 18px; color: var(--text);">
                    <li>
                        <strong>Thủ tục Nhận phòng (Check-in từ 14:00 ngày <?= date('d/m/Y', strtotime($booking['check_in'])) ?>):</strong>
                        Quý khách mang theo <strong>CCCD/Hộ chiếu</strong> cùng mã đơn <strong><?= htmlspecialchars($booking['booking_code']) ?></strong> đến Quầy Lễ tân tại sảnh chính tầng 1 để nhận thẻ từ lên phòng.
                        <?php if (!empty($booking['actual_check_in'])): ?>
                            <span style="color: var(--success); font-weight: 600;">(Đã nhận phòng lúc <?= date('H:i d/m/Y', strtotime($booking['actual_check_in'])) ?>)</span>
                        <?php endif; ?>
                    </li>
                    <li>
                        <strong>Thủ tục Trả phòng (Check-out trước 12:00 trưa ngày <?= date('d/m/Y', strtotime($booking['check_out'])) ?>):</strong>
                        Quý khách kiểm tra kỹ hành lý cá nhân, mang thẻ từ xuống Quầy Lễ tân để làm thủ tục trả phòng, thanh toán phần tiền phòng còn lại hoặc dịch vụ phát sinh (nếu có) và nhận hóa đơn.
                        <?php if (!empty($booking['actual_check_out'])): ?>
                            <span style="color: var(--success); font-weight: 600;">(Đã trả phòng lúc <?= date('H:i d/m/Y', strtotime($booking['actual_check_out'])) ?>)</span>
                        <?php endif; ?>
                    </li>
                    <li>
                        <strong>Cần trả phòng muộn (Late Check-out sau 12:00):</strong>
                        Vui lòng báo trước với Lễ tân hoặc gọi hotline <a href="tel:02433331000" style="color: var(--primary); font-weight: 600;">024 3333 1000</a> trước 11:00 sáng ngày trả phòng để kiểm tra phòng trống và áp dụng mức phụ thu theo giờ (nếu có).
                    </li>
                </ul>
            </div>

            <!-- 5. EXTEND STAY (Ở THÊM ĐÊM) -->
            <?php if (in_array($booking['booking_status'], ['pending_payment', 'pending_hotel_payment', 'confirmed', 'checked_in'], true)): ?>
                <div style="background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 18px 20px; margin-bottom: 24px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <strong style="font-size: 15px; color: var(--dark); display: block;">Quý khách muốn ở thêm đêm (Gia hạn lưu trú)?</strong>
                            <span style="font-size: 13px; color: var(--text-muted);">Hệ thống sẽ kiểm tra phòng hiện tại còn trống trong những đêm kế tiếp và cập nhật ngay ngày trả phòng mới cho quý khách.</span>
                        </div>
                    </div>
                    <form action="<?= BASE_URL ?>/booking/extend" method="post" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
                        <input type="hidden" name="booking_id" value="<?= (int)$booking['id'] ?>">
                        <input type="hidden" name="code" value="<?= htmlspecialchars($booking['booking_code']) ?>">
                        <input type="hidden" name="contact" value="<?= htmlspecialchars($booking['guest_email']) ?>">
                        <input type="hidden" name="source" value="success">
                        <label for="extendNightsSelect" style="font-size: 13px; font-weight: 600;">Chọn số đêm ở thêm:</label>
                        <select name="extra_nights" id="extendNightsSelect" class="form-select" style="width: auto; min-width: 160px;">
                            <option value="1">+1 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +1 day')) ?>)</option>
                            <option value="2">+2 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +2 days')) ?>)</option>
                            <option value="3">+3 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +3 days')) ?>)</option>
                            <option value="4">+4 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +4 days')) ?>)</option>
                            <option value="5">+5 đêm (Trả <?= date('d/m/Y', strtotime($booking['check_out'] . ' +5 days')) ?>)</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('Xác nhận gia hạn thêm ngày lưu trú cho đơn này? Phần chi phí phát sinh sẽ được cộng vào tổng hóa đơn.');">
                            Xác nhận gia hạn lưu trú
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- ACTION BUTTONS -->
            <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                <button type="button" id="printReceiptBtn" class="btn btn-outline" style="padding: 12px 24px;">
                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect width="12" height="8" x="6" y="14"/></svg>
                    <span>In vé / Lưu phiếu xác nhận</span>
                </button>
                <a href="<?= BASE_URL ?>/booking/invoice?code=<?= urlencode($booking['booking_code']) ?>" target="_blank" class="btn btn-outline" style="padding: 12px 24px;">
                    <span>Xuất hóa đơn A4 / PDF</span>
                </a>
                <a href="<?= BASE_URL ?>/booking/lookup?code=<?= urlencode($booking['booking_code']) ?>&contact=<?= urlencode($booking['guest_email']) ?>" class="btn btn-outline" style="padding: 12px 24px;">
                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <span>Tra cứu đơn hàng này</span>
                </a>
                <a href="<?= BASE_URL ?>/" class="btn btn-primary" style="padding: 12px 24px;">
                    Về trang chủ
                </a>
            </div>
        </div>
    </div>
</div>
