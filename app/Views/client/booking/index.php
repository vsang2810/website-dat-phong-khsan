<div class="container" style="padding-top: 24px; padding-bottom: 70px;">
    <!-- BREADCRUMB -->
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span>
        <a href="<?= BASE_URL ?>/rooms">Phòng nghỉ</a> <span>/</span>
        <strong>Đặt phòng trực tuyến</strong>
    </div>

    <!-- STEPPER -->
    <div class="booking-stepper">
        <div class="step-item active">
            <span class="step-number">1</span>
            <span>Chọn phòng &amp; Ngày</span>
        </div>
        <div class="step-item active">
            <span class="step-number">2</span>
            <span>Dịch vụ &amp; Ưu đãi</span>
        </div>
        <div class="step-item active">
            <span class="step-number">3</span>
            <span>Thông tin &amp; Thanh toán</span>
        </div>
    </div>

    <form id="bookingForm" action="<?= BASE_URL ?>/booking/checkout" method="post">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token()) ?>">
        <input type="hidden" name="room_type_id" value="<?= (int)$room['id'] ?>">

        <div class="checkout-grid">
            <!-- LEFT COLUMN: FORM DETAILS -->
            <div>
                <!-- 1. ROOM & DATES CONFIRMATION -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>1. Hạng phòng &amp; Thời gian lưu trú</h3>
                    </div>

                    <div style="display: flex; gap: 20px; align-items: center; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid var(--border-light);">
                        <img src="<?= htmlspecialchars(asset_url($room['thumbnail'] ?? '')) ?>" alt="<?= htmlspecialchars($room['name']) ?>" style="width: 120px; height: 80px; object-fit: cover; border-radius: var(--radius-sm);" onerror="this.src='<?= htmlspecialchars(asset_url('assets/images/hotel-banner.png')) ?>'">
                        <div>
                            <span class="room-card-hotel"><?= htmlspecialchars($room['hotel_name']) ?></span>
                            <h4 style="margin: 0 0 6px; font-size: 18px;"><?= htmlspecialchars($room['name']) ?></h4>
                            <div class="room-specs tabular-nums" style="margin-bottom: 0;">
                                <span class="room-spec-item">
                                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                    <span><?= (float)$room['area'] ?> m²</span>
                                </span>
                                <span class="room-spec-item">
                                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
                                    <span><?= htmlspecialchars($room['bed_type']) ?></span>
                                </span>
                                <span class="room-spec-item">
                                    <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    <span>Tối đa <?= (int)$room['max_guests'] ?> khách</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div class="form-group">
                            <label class="form-label" for="bookingCheckIn">Ngày nhận phòng (Check-in)</label>
                            <input type="date" name="check_in" id="bookingCheckIn" class="form-control" value="<?= htmlspecialchars($checkIn) ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingCheckOut">Ngày trả phòng (Check-out)</label>
                            <input type="date" name="check_out" id="bookingCheckOut" class="form-control" value="<?= htmlspecialchars($checkOut) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingCheckInTime">Giờ nhận phòng dự kiến (Check-in)</label>
                            <select name="check_in_time" id="bookingCheckInTime" class="form-select">
                                <option value="Từ 14:00 (Tiêu chuẩn)" selected>Từ 14:00 (Giờ tiêu chuẩn)</option>
                                <option value="15:00">15:00</option>
                                <option value="16:00">16:00</option>
                                <option value="18:00">18:00</option>
                                <option value="20:00">20:00</option>
                                <option value="Sau 22:00 (Nhận muộn)">Sau 22:00 (Nhận phòng muộn)</option>
                                <option value="10:00 – 13:00 (Nhận sớm)">Nhận sớm 10:00 – 13:00 (Tùy tình trạng phòng)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingCheckOutTime">Giờ trả phòng dự kiến (Check-out)</label>
                            <select name="check_out_time" id="bookingCheckOutTime" class="form-select">
                                <option value="Trước 12:00 (Tiêu chuẩn)" selected>Trước 12:00 (Giờ tiêu chuẩn)</option>
                                <option value="10:00">10:00</option>
                                <option value="11:00">11:00</option>
                                <option value="14:00 (Trả muộn)">Trả phòng muộn 14:00 (Tùy tình trạng phòng)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingRoomQty">Số lượng phòng</label>
                            <?php $maxSelectableRooms = max(1, min(5, (int)$availableCount)); ?>
                            <select name="room_quantity" id="bookingRoomQty" class="form-select" data-max-guests-per-room="<?= (int)$room['max_guests'] ?>">
                                <?php for ($rq = 1; $rq <= $maxSelectableRooms; $rq++): ?>
                                    <option value="<?= $rq ?>" <?= (($roomQuantity ?? 1) == $rq) ? 'selected' : '' ?>><?= $rq ?> phòng</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingRatePlan">Chính sách hủy phòng</label>
                            <select name="rate_plan" id="bookingRatePlan" class="form-select">
                                <option value="flexible" selected>Gói Linh hoạt · Miễn phí hủy trước ngày nhận</option>
                                <option value="non_refundable">Gói Tiết kiệm (-5% tiền phòng) · Không hoàn hủy</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingAdults">Người lớn</label>
                            <?php $maxCap = (int)$room['max_guests'] * max(1, (int)($roomQuantity ?? 1)); ?>
                            <select name="total_adults" id="bookingAdults" class="form-select">
                                <?php for ($i = 1; $i <= $maxCap; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($adults == $i) ? 'selected' : '' ?>><?= $i ?> người lớn</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bookingChildren">Trẻ em <small style="font-weight:400;color:var(--text-muted);">(0–11 tuổi)</small></label>
                            <select name="total_children" id="bookingChildren" class="form-select">
                                <?php for ($i = 0; $i <= $maxCap - 1; $i++): ?>
                                    <option value="<?= $i ?>" <?= ($children == $i) ? 'selected' : '' ?>><?= $i ?> trẻ em</option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div id="bookingAvailabilityBox" data-room-type-id="<?= (int)$room['id'] ?>" style="margin-top: 14px; padding: 10px 14px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 500; border: 1px solid <?= $availableCount > 0 ? '#bbf7d0' : '#fecaca' ?>; background: <?= $availableCount > 0 ? 'var(--success-bg)' : 'var(--danger-bg)' ?>; color: <?= $availableCount > 0 ? 'var(--success)' : 'var(--danger)' ?>;">
                        <?= $availableCount > 0
                            ? "Còn {$availableCount} phòng trống cho ngày nhận/trả phòng đã chọn."
                            : 'Hết phòng trống trong khoảng ngày này. Vui lòng chọn ngày Check-in / Check-out khác.' ?>
                    </div>
                    <div id="childrenAges" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;margin-top:14px;"></div>
                    <input type="hidden" name="total_guests" id="bookingGuests" value="<?= (int)$guests ?>">
                    <p style="font-size:12px;color:var(--text-muted);margin:10px 0 0; line-height: 1.5;">
                        <strong>Tiêu chuẩn khách sạn:</strong> Nhận phòng từ <strong>14:00</strong> và trả phòng trước <strong>12:00</strong> trưa hôm sau (tính 1 đêm). Từ 12 tuổi được tính là người lớn; tổng số người không vượt quá <?= (int)$room['max_guests'] ?> khách/phòng.
                    </p>
                    <p style="font-size:12px;color:var(--text-muted);margin:6px 0 0; line-height: 1.5;">
                        Nếu quý khách đi theo đoàn vượt quá số lượng cho phép,
                        <a
                            id="groupBookMoreLink"
                            href="<?= BASE_URL ?>/booking/group?room_type_id=<?= (int)$room['id'] ?>&amp;check_in=<?= urlencode($checkIn) ?>&amp;check_out=<?= urlencode($checkOut) ?>"
                            data-room-type-id="<?= (int)$room['id'] ?>"
                            style="color: var(--primary); font-weight: 600; text-decoration: underline;"
                        >đặt thêm tại đây</a>.
                    </p>
                </div>

                <!-- 2. EXTRA SERVICES -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>2. Chọn thêm dịch vụ đặc quyền (Tùy chọn)</h3>
                    </div>

                    <?php foreach ($services as $srv): ?>
                        <div class="service-check-item">
                            <div class="service-check-info">
                                <input type="checkbox" name="services[<?= (int)$srv['id'] ?>]" id="srv_<?= (int)$srv['id'] ?>" value="<?= (int)$srv['id'] ?>" class="js-service-check" data-price="<?= (float)$srv['price'] ?>" style="width: 18px; height: 18px; cursor: pointer;">
                                <label for="srv_<?= (int)$srv['id'] ?>" style="cursor: pointer; margin: 0;">
                                    <strong><?= htmlspecialchars($srv['name']) ?></strong>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($srv['description']) ?></div>
                                </label>
                            </div>

                            <div style="display: flex; align-items: center; gap: 16px;">
                                <div id="qty_wrap_<?= (int)$srv['id'] ?>" style="display: none; align-items: center; gap: 6px;">
                                    <span style="font-size: 12px; color: var(--text-muted);">Số lượng:</span>
                                    <input type="number" name="service_qty[<?= (int)$srv['id'] ?>]" id="service_qty_<?= (int)$srv['id'] ?>" value="1" min="1" max="10" class="form-control js-service-qty" style="width: 60px; height: 34px; padding: 4px 8px; text-align: center;">
                                </div>
                                <span class="service-check-price">+<?= number_format((float)$srv['price'], 0, ',', '.') ?> ₫</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- 3. PROMOTIONS & VOUCHERS -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>3. Mã ưu đãi &amp; Khuyến mãi</h3>
                    </div>

                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <div style="flex: 1;">
                            <input type="text" name="promotion_code" id="voucherCodeInput" class="form-control" placeholder="Nhập mã ưu đãi (Ví dụ: WELCOME10)" style="text-transform: uppercase;">
                            <div id="voucherMessage" style="font-size: 12px; margin-top: 6px;"></div>
                        </div>
                        <button type="button" id="applyVoucherBtn" class="btn btn-outline" style="height: 48px; padding: 0 24px;">
                            Áp dụng
                        </button>
                    </div>

                    <?php if (!empty($promotions)): ?>
                        <div style="margin-top: 14px; font-size: 12px; color: var(--text-muted);">
                            Mã gợi ý hôm nay:
                            <?php foreach ($promotions as $p): ?>
                                <span style="display: inline-block; background: var(--primary-soft); color: var(--primary); padding: 2px 8px; border-radius: 4px; font-weight: 700; margin-left: 4px; cursor: pointer;" onclick="document.getElementById('voucherCodeInput').value='<?= htmlspecialchars($p['code']) ?>'; document.getElementById('applyVoucherBtn').click();">
                                    <?= htmlspecialchars($p['code']) ?> (-<?= (int)$p['discount_value'] ?><?= $p['discount_type'] === 'percentage' ? '%' : 'đ' ?>)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 4. GUEST INFORMATION -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>4. Thông tin người đặt phòng</h3>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label class="form-label" for="guestName">Họ và tên quý khách *</label>
                            <input type="text" name="guest_name" id="guestName" class="form-control" value="<?= htmlspecialchars($currentUser['full_name'] ?? '') ?>" placeholder="Nguyễn Văn A" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="guestEmail">Địa chỉ email nhận xác nhận *</label>
                            <input type="email" name="guest_email" id="guestEmail" class="form-control" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" placeholder="name@example.com" required>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr; gap: 16px; margin-bottom: 16px;">
                        <div class="form-group">
                            <label class="form-label" for="guestPhone">Số điện thoại liên hệ *</label>
                            <input type="tel" name="guest_phone" id="guestPhone" class="form-control" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" placeholder="0901234567" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="specialRequest">Yêu cầu đặc biệt (Không bắt buộc)</label>
                        <textarea name="special_request" id="specialRequest" class="form-control" rows="3" placeholder="Ví dụ: Phòng tầng cao, 2 giường đơn, yêu cầu nôi em bé, check-in muộn..."></textarea>
                    </div>
                </div>

                <!-- 5. PAYMENT METHODS -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>5. Phương thức thanh toán</h3>
                    </div>

                    <div class="payment-methods-grid">
                        <label class="payment-radio-card active">
                            <div class="payment-radio-title">
                                <input type="radio" name="payment_method" value="online" checked>
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                <span>Thanh toán trực tuyến (SePay QR)</span>
                            </div>
                            <div class="payment-radio-desc">
                                Quét mã QR VietQR (TPBank) để cọc 30% giữ phòng; 70% còn lại thanh toán khi nhận phòng.
                            </div>
                        </label>

                        <label class="payment-radio-card">
                            <div class="payment-radio-title">
                                <input type="radio" name="payment_method" value="pay_at_hotel">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                                <span>Thanh toán tại quầy (Cọc trước 30% qua SePay)</span>
                            </div>
                            <div class="payment-radio-desc">
                                Cần đặt cọc 30% qua SePay trong vòng 24 giờ để giữ phòng (quá 24h sẽ tự động hủy). 70% còn lại và phát sinh thanh toán khi Check-out.
                            </div>
                        </label>
                    </div>

                    <?php
                        $initialDeposit = (int)round((float)$room['base_price'] * $nights * 0.30);
                        $previewQrUrl = $sepay['qr_base_url'] . '?' . http_build_query([
                            'bank' => $sepay['bank'],
                            'acc' => $sepay['account_number'],
                            'template' => $sepay['template'],
                            'amount' => $initialDeposit,
                            'showinfo' => 'true',
                            'fullacc' => $sepay['fullacc'] ?? 'true',
                            'holder' => $sepay['account_name'],
                            'store' => $sepay['store'] ?? 'LOTTE HOTEL HANOI',
                        ], '', '&', PHP_QUERY_RFC3986);
                    ?>
                    <div id="sepayInlinePreview" style="margin-top: 16px; padding: 16px; background: var(--primary-soft); border: 1px solid var(--border); border-radius: var(--radius-sm); display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                        <div style="background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 8px; flex-shrink: 0;">
                            <img
                                id="sepayPreviewQr"
                                src="<?= htmlspecialchars($previewQrUrl, ENT_QUOTES, 'UTF-8') ?>"
                                data-base-url="<?= htmlspecialchars($sepay['qr_base_url'], ENT_QUOTES, 'UTF-8') ?>"
                                data-bank="<?= htmlspecialchars($sepay['bank'], ENT_QUOTES, 'UTF-8') ?>"
                                data-acc="<?= htmlspecialchars($sepay['account_number'], ENT_QUOTES, 'UTF-8') ?>"
                                data-holder="<?= htmlspecialchars($sepay['account_name'], ENT_QUOTES, 'UTF-8') ?>"
                                data-store="<?= htmlspecialchars($sepay['store'] ?? 'LOTTE HOTEL HANOI', ENT_QUOTES, 'UTF-8') ?>"
                                alt="Xem trước mã QR SePay TPBank"
                                style="width: 132px; height: auto; display: block;"
                            >
                        </div>
                        <div style="flex: 1; min-width: 220px; font-size: 13px; color: var(--text-muted); line-height: 1.6;">
                            <div style="font-weight: 600; color: var(--dark); margin-bottom: 6px;">Cổng thanh toán VietQR · SePay</div>
                            <div id="onlinePayModeRow" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 8px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: var(--dark); font-weight: 500;">
                                    <input type="radio" name="online_pay_mode" value="deposit" checked>
                                    <span>Cọc trước 30%</span>
                                </label>
                                <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer; color: var(--dark); font-weight: 500;">
                                    <input type="radio" name="online_pay_mode" value="full">
                                    <span>Thanh toán đủ 100% ngay</span>
                                </label>
                            </div>
                            <div>Ngân hàng: <strong style="color: var(--dark);"><?= htmlspecialchars($sepay['bank_name']) ?></strong></div>
                            <div>Số tài khoản: <strong class="tabular-nums" style="font-family: var(--font-mono); color: var(--dark);"><?= htmlspecialchars($sepay['account_number']) ?></strong> · <strong><?= htmlspecialchars($sepay['account_name']) ?></strong></div>
                            <div>Số tiền chuyển khoản (<span id="sepayModePct">30%</span>): <strong id="sepayPreviewDeposit" class="tabular-nums" style="color: var(--primary);"><?= number_format($initialDeposit, 0, ',', '.') ?> ₫</strong></div>
                            <div style="margin-top: 6px; font-size: 12px;">Nhấn <strong>Xác nhận đặt phòng</strong> để tạo mã đơn riêng và chuyển sang trang quét mã QR đối soát tự động.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: STICKY ORDER SUMMARY -->
            <div>
                <div class="sticky-booking-card">
                    <h3 style="font-size: 18px; margin: 0 0 16px; border-bottom: 1px solid var(--border-light); padding-bottom: 10px;">
                        Tóm tắt đơn đặt phòng
                    </h3>

                    <div style="margin-bottom: 16px;">
                        <strong style="display: block; font-size: 16px; color: var(--dark);"><?= htmlspecialchars($room['name']) ?></strong>
                        <span style="font-size: 12px; color: var(--primary);"><?= htmlspecialchars($room['hotel_name']) ?></span>
                    </div>

                    <div class="booking-calc-row">
                        <span>Giá phòng mỗi đêm:</span>
                        <strong id="calcBasePrice" data-price="<?= (float)$room['base_price'] ?>" data-loyalty-rate="<?= (int)($loyaltyTier['discount_rate'] ?? 0) ?>">
                            <?= number_format((float)$room['base_price'], 0, ',', '.') ?> ₫
                        </strong>
                    </div>
                    <?php if (!empty($loyaltyTier) && (int)($loyaltyTier['discount_rate'] ?? 0) > 0): ?>
                        <div class="booking-calc-row" style="font-size: 12px; color: var(--success);">
                            <span><?= htmlspecialchars($loyaltyTier['label']) ?>:</span>
                            <strong>Giảm tự động <?= (int)$loyaltyTier['discount_rate'] ?>% tiền phòng</strong>
                        </div>
                    <?php endif; ?>

                    <div class="booking-calc-row">
                        <span>Nhận phòng (Check-in):</span>
                        <strong id="summaryCheckIn" class="tabular-nums"><?= date('d/m/Y', strtotime($checkIn)) ?> · Từ 14:00 (Tiêu chuẩn)</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Trả phòng (Check-out):</span>
                        <strong id="summaryCheckOut" class="tabular-nums"><?= date('d/m/Y', strtotime($checkOut)) ?> · Trước 12:00 (Tiêu chuẩn)</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Thời gian lưu trú:</span>
                        <span><strong id="calcNights"><?= $nights ?></strong> đêm · <strong id="calcRoomQty"><?= (int)($roomQuantity ?? 1) ?></strong> phòng</span>
                    </div>

                    <?php $initRoomSub = (float)($stayPricing['room_subtotal'] ?? ((float)$room['base_price'] * $nights * max(1, (int)($roomQuantity ?? 1)))); ?>
                    <div id="nightPricingBreakdown" style="background: var(--primary-soft); padding: 8px 10px; border-radius: 6px; margin: 8px 0; font-size: 11px; color: var(--text-muted); display: grid; gap: 4px;">
                        <?php foreach (($stayPricing['breakdown'] ?? []) as $nb): ?>
                            <div style="display: flex; justify-content: space-between; gap: 8px;">
                                <span><?= htmlspecialchars($nb['display_date']) ?> (<?= htmlspecialchars($nb['label']) ?>)</span>
                                <strong class="tabular-nums" style="color: var(--dark);"><?= number_format((float)$nb['price'], 0, ',', '.') ?> ₫</strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="booking-calc-row">
                        <span>Tiền phòng tạm tính:</span>
                        <strong id="calcRoomSubtotal" data-dynamic-subtotal="<?= $initRoomSub ?>"><?= number_format($initRoomSub, 0, ',', '.') ?> ₫</strong>
                    </div>

                    <div class="booking-calc-row" style="font-size: 12px; color: var(--text-muted);">
                        <span>Trong đó (8% VAT &amp; 5% phí DV):</span>
                        <span id="calcIncludedTax" class="tabular-nums"><?= number_format(round($initRoomSub * (0.13 / 1.13)), 0, ',', '.') ?> ₫</span>
                    </div>

                    <div class="booking-calc-row">
                        <span>Dịch vụ gia tăng:</span>
                        <strong id="calcServiceSubtotal">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row" style="color: var(--success);">
                        <span>Ưu đãi &amp; Gói giá:</span>
                        <strong id="calcDiscount">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row total">
                        <span>Tổng thanh toán:</span>
                        <span class="tabular-nums" style="font-size: 20px; font-weight: 600; color: var(--primary);" id="calcGrandTotal">
                            <?= number_format((float)$room['base_price'] * $nights, 0, ',', '.') ?> ₫
                        </span>
                    </div>
                    <div class="booking-calc-row" style="color:var(--primary);">
                        <span id="calcDepositLabel">Tiền cọc online (30%):</span>
                        <strong id="calcDeposit">0 ₫</strong>
                    </div>
                    <div class="booking-calc-row">
                        <span>Còn lại khi Check-out:</span>
                        <strong id="calcRemaining">0 ₫</strong>
                    </div>

                    <div style="margin: 20px 0; font-size: 12px; color: var(--text-muted); line-height: 1.6; display: grid; gap: 6px;">
                        <div style="display:flex;align-items:center;gap:8px;"><svg class="ui-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Giá đã bao gồm thuế VAT &amp; phí phục vụ</span></div>
                        <div style="display:flex;align-items:center;gap:8px;"><svg class="ui-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Miễn phí WiFi tốc độ cao</span></div>
                        <div style="display:flex;align-items:center;gap:8px;"><svg class="ui-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><span>Hỗ trợ hủy phòng linh hoạt trước ngày nhận</span></div>
                    </div>

                    <button type="submit" id="bookingSubmitBtn" class="btn btn-primary btn-block btn-lg" style="height: 52px; font-size: 16px;" <?= $availableCount > 0 ? '' : 'disabled' ?>>
                        <?= $availableCount > 0 ? 'Xác nhận đặt phòng' : 'Hết phòng ngày đã chọn' ?>
                    </button>

                    <div style="margin-top: 14px; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 12px; color: var(--text-light);">
                        <svg class="ui-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Giao dịch được bảo mật</span>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
