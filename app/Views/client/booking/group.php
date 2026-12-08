<div class="container" style="padding-top: 24px; padding-bottom: 70px;">
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span>
        <a href="<?= BASE_URL ?>/rooms">Phòng nghỉ</a> <span>/</span>
        <strong>Đặt phòng theo đoàn</strong>
    </div>

    <div class="section-header" style="text-align: left; margin: 0 0 24px; max-width: 100%; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
        <div>
            <span class="section-eyebrow">Khách đoàn &amp; Doanh nghiệp</span>
            <h1 style="font-size: 34px; margin: 0 0 8px;">Đặt phòng cho đoàn số lượng lớn</h1>
            <p class="section-desc" style="margin: 0; max-width: 720px;">
                Chọn linh hoạt nhiều phòng và kết hợp nhiều hạng phòng trong một đơn duy nhất. Hệ thống tự động sắp xếp phòng trống liên tiếp trong khu vực tầng 33 – 64.
            </p>
        </div>
        <a href="<?= BASE_URL ?>/contact" class="btn btn-outline btn-sm">
            Cần tư vấn sự kiện / đoàn rất lớn?
        </a>
    </div>

    <form id="groupBookingForm" action="<?= BASE_URL ?>/booking/group/checkout" method="post">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="checkout-grid">
            <!-- LEFT COLUMN -->
            <div>
                <!-- 1. DATES & GROUP SIZE -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>1. Thời gian lưu trú &amp; Quy mô đoàn</h3>
                    </div>

                    <div class="group-form-grid">
                        <div class="form-group">
                            <label class="form-label" for="groupCheckIn">Ngày nhận phòng (Check-in)</label>
                            <input type="date" name="check_in" id="groupCheckIn" class="form-control" value="<?= htmlspecialchars($checkIn) ?>" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="groupCheckOut">Ngày trả phòng (Check-out)</label>
                            <input type="date" name="check_out" id="groupCheckOut" class="form-control" value="<?= htmlspecialchars($checkOut) ?>" min="<?= date('Y-m-d', strtotime($checkIn . ' +1 day')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="groupCheckInTime">Giờ nhận phòng dự kiến</label>
                            <select name="check_in_time" id="groupCheckInTime" class="form-select">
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
                            <label class="form-label" for="groupCheckOutTime">Giờ trả phòng dự kiến</label>
                            <select name="check_out_time" id="groupCheckOutTime" class="form-select">
                                <option value="Trước 12:00 (Tiêu chuẩn)" selected>Trước 12:00 (Giờ tiêu chuẩn)</option>
                                <option value="10:00">10:00</option>
                                <option value="11:00">11:00</option>
                                <option value="14:00 (Trả muộn)">Trả phòng muộn 14:00 (Tùy tình trạng phòng)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="groupAdults">Tổng số người lớn *</label>
                            <input type="number" name="total_adults" id="groupAdults" class="form-control tabular-nums" min="1" max="255" value="<?= (int)$adults ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="groupChildren">Tổng số trẻ em <small style="font-weight:400;color:var(--text-muted);">(0–11 tuổi)</small></label>
                            <input type="number" name="total_children" id="groupChildren" class="form-control tabular-nums" min="0" max="254" value="<?= (int)$children ?>">
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label" for="groupRatePlan">Chính sách hủy phòng</label>
                            <select name="rate_plan" id="groupRatePlan" class="form-select">
                                <option value="flexible" selected>Gói Linh hoạt · Miễn phí hủy trước ngày nhận</option>
                                <option value="non_refundable">Gói Tiết kiệm (-5% tiền phòng) · Không hoàn hủy</option>
                            </select>
                        </div>
                    </div>

                    <div id="groupChildrenAges" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:12px;margin-top:14px;"></div>

                    <div id="groupCapacityHint" style="margin-top: 14px; padding: 10px 14px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 500; border: 1px solid var(--border); background: var(--primary-soft); color: var(--dark);">
                        Vui lòng chọn số lượng phòng bên dưới tương ứng với tổng số khách của đoàn.
                    </div>
                </div>

                <!-- 2. SELECT MULTIPLE ROOM TYPES & QUANTITIES -->
                <div class="checkout-card">
                    <div class="checkout-card-header" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <h3 style="margin: 0;">2. Chọn số lượng phòng theo hạng phòng</h3>
                        <span style="font-size: 12px; color: var(--text-muted);">Tự động xếp phòng trống từ tầng 33 – 64</span>
                    </div>

                    <?php if (empty($roomTypes)): ?>
                        <p style="color: var(--text-muted); margin: 0;">Hiện chưa có hạng phòng khả dụng.</p>
                    <?php else: ?>
                        <div class="group-room-list">
                            <?php foreach ($roomTypes as $rt): ?>
                                <?php
                                    $rtId = (int)$rt['id'];
                                    $avail = (int)($rt['available_count'] ?? 0);
                                    $isPreselected = ($preselectedRoomTypeId > 0 && $preselectedRoomTypeId === $rtId && $avail > 0);
                                    $initQty = $isPreselected ? min(2, $avail) : 0;
                                ?>
                                <div
                                    class="group-room-row <?= $isPreselected ? 'is-highlighted' : '' ?>"
                                    data-room-type-id="<?= $rtId ?>"
                                    data-name="<?= htmlspecialchars($rt['name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-price="<?= (float)$rt['base_price'] ?>"
                                    data-max-guests="<?= (int)$rt['max_guests'] ?>"
                                    data-available="<?= $avail ?>"
                                >
                                    <img
                                        src="<?= htmlspecialchars(asset_url($rt['thumbnail'] ?? '')) ?>"
                                        alt="<?= htmlspecialchars($rt['name']) ?>"
                                        class="group-room-thumb"
                                        onerror="this.src='<?= htmlspecialchars(asset_url('assets/images/hotel-banner.png')) ?>'"
                                    >

                                    <div class="group-room-info">
                                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                                            <strong style="font-size: 16px; color: var(--dark);"><?= htmlspecialchars($rt['name']) ?></strong>
                                            <span
                                                class="status-badge js-group-avail-badge <?= $avail > 0 ? 'status-confirmed' : 'status-cancelled' ?>"
                                                data-room-type-id="<?= $rtId ?>"
                                            >
                                                <?= $avail > 0 ? "Còn {$avail} phòng trống" : 'Hết phòng' ?>
                                            </span>
                                        </div>
                                        <div style="font-size: 12px; color: var(--text-muted); display: flex; gap: 12px; flex-wrap: wrap;" class="tabular-nums">
                                            <span><?= (float)$rt['area'] ?> m²</span>
                                            <span>· <?= htmlspecialchars($rt['bed_type']) ?></span>
                                            <span>· Tối đa <?= (int)$rt['max_guests'] ?> khách/phòng</span>
                                        </div>
                                        <div class="tabular-nums" style="margin-top: 6px; font-size: 14px; font-weight: 600; color: var(--primary);">
                                            <?= number_format((float)$rt['base_price'], 0, ',', '.') ?> ₫ <span style="font-size: 12px; font-weight: 400; color: var(--text-muted);">/ đêm</span>
                                        </div>
                                    </div>

                                    <div class="group-room-stepper">
                                        <button type="button" class="group-qty-btn js-group-qty-minus" aria-label="Giảm số lượng <?= htmlspecialchars($rt['name']) ?>" <?= $avail <= 0 ? 'disabled' : '' ?>>−</button>
                                        <input
                                            type="number"
                                            name="room_quantities[<?= $rtId ?>]"
                                            class="form-control tabular-nums js-group-room-qty"
                                            min="0"
                                            max="<?= $avail ?>"
                                            value="<?= $initQty ?>"
                                            aria-label="Số lượng phòng <?= htmlspecialchars($rt['name']) ?>"
                                            <?= $avail <= 0 ? 'disabled' : '' ?>
                                        >
                                        <button type="button" class="group-qty-btn js-group-qty-plus" aria-label="Tăng số lượng <?= htmlspecialchars($rt['name']) ?>" <?= $avail <= 0 ? 'disabled' : '' ?>>+</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 3. EXTRA SERVICES -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>3. Dịch vụ đặc quyền cho đoàn (Tùy chọn)</h3>
                    </div>

                    <?php foreach ($services as $srv): ?>
                        <div class="service-check-item">
                            <div class="service-check-info">
                                <input type="checkbox" name="services[<?= (int)$srv['id'] ?>]" id="grp_srv_<?= (int)$srv['id'] ?>" value="<?= (int)$srv['id'] ?>" class="js-group-service-check" data-price="<?= (float)$srv['price'] ?>" style="width: 18px; height: 18px; cursor: pointer;">
                                <label for="grp_srv_<?= (int)$srv['id'] ?>" style="cursor: pointer; margin: 0;">
                                    <strong><?= htmlspecialchars($srv['name']) ?></strong>
                                    <div style="font-size: 12px; color: var(--text-muted);"><?= htmlspecialchars($srv['description']) ?></div>
                                </label>
                            </div>

                            <div style="display: flex; align-items: center; gap: 16px;">
                                <div id="grp_qty_wrap_<?= (int)$srv['id'] ?>" style="display: none; align-items: center; gap: 6px;">
                                    <span style="font-size: 12px; color: var(--text-muted);">Số lượng:</span>
                                    <input type="number" name="service_qty[<?= (int)$srv['id'] ?>]" id="grp_service_qty_<?= (int)$srv['id'] ?>" value="1" min="1" max="200" class="form-control js-group-service-qty" style="width: 72px; height: 34px; padding: 4px 8px; text-align: center;">
                                </div>
                                <span class="service-check-price">+<?= number_format((float)$srv['price'], 0, ',', '.') ?> ₫</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- 4. PROMOTIONS & VOUCHERS -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>4. Mã ưu đãi &amp; Khuyến mãi</h3>
                    </div>

                    <div style="display: flex; gap: 12px; align-items: flex-start;">
                        <div style="flex: 1;">
                            <input type="text" name="promotion_code" id="groupVoucherInput" class="form-control" placeholder="Nhập mã ưu đãi (Ví dụ: WELCOME10)" style="text-transform: uppercase;">
                            <div id="groupVoucherMessage" style="font-size: 12px; margin-top: 6px;"></div>
                        </div>
                        <button type="button" id="applyGroupVoucherBtn" class="btn btn-outline" style="height: 48px; padding: 0 24px;">
                            Áp dụng
                        </button>
                    </div>

                    <?php if (!empty($promotions)): ?>
                        <div style="margin-top: 14px; font-size: 12px; color: var(--text-muted);">
                            Mã gợi ý hôm nay:
                            <?php foreach ($promotions as $p): ?>
                                <span style="display: inline-block; background: var(--primary-soft); color: var(--primary); padding: 2px 8px; border-radius: 4px; font-weight: 700; margin-left: 4px; cursor: pointer;" onclick="document.getElementById('groupVoucherInput').value='<?= htmlspecialchars($p['code']) ?>'; document.getElementById('applyGroupVoucherBtn').click();">
                                    <?= htmlspecialchars($p['code']) ?> (-<?= (int)$p['discount_value'] ?><?= $p['discount_type'] === 'percentage' ? '%' : 'đ' ?>)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 5. GROUP LEADER / CONTACT INFORMATION -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>5. Thông tin trưởng đoàn / Người đại diện</h3>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label class="form-label" for="groupOrgName">Tên đoàn / Công ty / Tổ chức (Không bắt buộc)</label>
                        <input type="text" name="group_name" id="groupOrgName" class="form-control" placeholder="Ví dụ: Đoàn công tác ABC / Gia đình anh Minh">
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;" class="contact-name-phone-grid">
                        <div class="form-group">
                            <label class="form-label" for="groupGuestName">Họ và tên người đại diện *</label>
                            <input type="text" name="guest_name" id="groupGuestName" class="form-control" value="<?= htmlspecialchars($currentUser['full_name'] ?? '') ?>" placeholder="Nguyễn Văn A" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="groupGuestPhone">Số điện thoại liên hệ *</label>
                            <input type="tel" name="guest_phone" id="groupGuestPhone" class="form-control" value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" placeholder="0901234567" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 16px;">
                        <label class="form-label" for="groupGuestEmail">Địa chỉ email nhận xác nhận &amp; danh sách phòng *</label>
                        <input type="email" name="guest_email" id="groupGuestEmail" class="form-control" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" placeholder="name@example.com" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="groupSpecialRequest">Ghi chú đoàn &amp; Yêu cầu đặc biệt (Không bắt buộc)</label>
                        <textarea name="special_request" id="groupSpecialRequest" class="form-control" rows="3" placeholder="Ví dụ: Sắp xếp các phòng gần nhau, hỗ trợ check-in theo đoàn, xuất hóa đơn VAT công ty..."></textarea>
                    </div>
                </div>

                <!-- 6. PAYMENT METHODS -->
                <div class="checkout-card">
                    <div class="checkout-card-header">
                        <h3>6. Phương thức thanh toán</h3>
                    </div>

                    <div class="payment-methods-grid">
                        <label class="payment-radio-card active">
                            <div class="payment-radio-title">
                                <input type="radio" name="payment_method" value="online" checked>
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                                <span>Thanh toán trực tuyến (SePay QR)</span>
                            </div>
                            <div class="payment-radio-desc">
                                Quét mã QR VietQR (TPBank) để cọc 30% giữ toàn bộ số phòng cho đoàn hoặc thanh toán đủ 100%.
                            </div>
                        </label>

                        <label class="payment-radio-card">
                            <div class="payment-radio-title">
                                <input type="radio" name="payment_method" value="pay_at_hotel">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/></svg>
                                <span>Thanh toán tại quầy</span>
                            </div>
                            <div class="payment-radio-desc">
                                Thanh toán tập trung cho cả đoàn tại quầy lễ tân khi làm thủ tục nhận phòng.
                            </div>
                        </label>
                    </div>

                    <?php
                        $previewQrUrl = $sepay['qr_base_url'] . '?' . http_build_query([
                            'bank' => $sepay['bank'],
                            'acc' => $sepay['account_number'],
                            'template' => $sepay['template'],
                            'amount' => 0,
                            'showinfo' => 'true',
                            'fullacc' => $sepay['fullacc'] ?? 'true',
                            'holder' => $sepay['account_name'],
                            'store' => $sepay['store'] ?? 'LOTTE HOTEL HANOI',
                        ], '', '&', PHP_QUERY_RFC3986);
                    ?>
                    <div id="groupSepayInlinePreview" style="margin-top: 16px; padding: 16px; background: var(--primary-soft); border: 1px solid var(--border); border-radius: var(--radius-sm); display: flex; gap: 20px; align-items: center; flex-wrap: wrap;">
                        <div style="background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 8px; flex-shrink: 0;">
                            <img
                                id="groupSepayPreviewQr"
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
                            <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 8px;">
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
                            <div>Số tiền chuyển khoản (<span id="groupSepayModePct">30%</span>): <strong id="groupSepayPreviewDeposit" class="tabular-nums" style="color: var(--primary);">0 ₫</strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: STICKY GROUP SUMMARY -->
            <div>
                <div class="sticky-booking-card">
                    <h3 style="font-size: 18px; margin: 0 0 16px; border-bottom: 1px solid var(--border-light); padding-bottom: 10px;">
                        Tóm tắt đơn đặt phòng đoàn
                    </h3>

                    <div id="groupSummaryRoomsList" style="margin-bottom: 14px; font-size: 13px; color: var(--text-muted);">
                        Chưa chọn phòng nào.
                    </div>

                    <div class="booking-calc-row">
                        <span>Nhận phòng (Check-in):</span>
                        <strong id="groupSummaryCheckIn" class="tabular-nums"><?= date('d/m/Y', strtotime($checkIn)) ?> · Từ 14:00 (Tiêu chuẩn)</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Trả phòng (Check-out):</span>
                        <strong id="groupSummaryCheckOut" class="tabular-nums"><?= date('d/m/Y', strtotime($checkOut)) ?> · Trước 12:00 (Tiêu chuẩn)</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Thời gian &amp; Quy mô:</span>
                        <span class="tabular-nums"><strong id="groupCalcNights"><?= $nights ?></strong> đêm · <strong id="groupSummaryTotalRooms">0</strong> phòng</span>
                    </div>

                    <div class="booking-calc-row">
                        <span>Sức chứa tối đa:</span>
                        <strong id="groupSummaryCapacity" class="tabular-nums">0 khách</strong>
                    </div>

                    <div class="booking-calc-row" id="groupLoyaltyRow" data-loyalty-rate="<?= (int)($loyaltyTier['discount_rate'] ?? 0) ?>" <?= !empty($loyaltyTier) && (int)($loyaltyTier['discount_rate'] ?? 0) > 0 ? '' : 'style="display:none;"' ?>>
                        <span><?= htmlspecialchars($loyaltyTier['label'] ?? 'Thành viên') ?>:</span>
                        <strong style="color: var(--success);">Giảm <?= (int)($loyaltyTier['discount_rate'] ?? 0) ?>% tiền phòng</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Tiền phòng tạm tính:</span>
                        <strong id="groupCalcRoomSubtotal" class="tabular-nums">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row" style="font-size: 12px; color: var(--text-muted);">
                        <span>Trong đó (8% VAT &amp; 5% phí DV):</span>
                        <span id="groupCalcIncludedTax" class="tabular-nums">0 ₫</span>
                    </div>

                    <div class="booking-calc-row">
                        <span>Dịch vụ gia tăng:</span>
                        <strong id="groupCalcServiceSubtotal" class="tabular-nums">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row" style="color: var(--success);">
                        <span>Ưu đãi &amp; Gói giá:</span>
                        <strong id="groupCalcDiscount" class="tabular-nums">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row total">
                        <span>Tổng thanh toán:</span>
                        <span class="tabular-nums" style="font-size: 20px; font-weight: 600; color: var(--primary);" id="groupCalcGrandTotal">0 ₫</span>
                    </div>

                    <div class="booking-calc-row" style="color: var(--primary);">
                        <span id="groupCalcDepositLabel">Tiền cọc online (30%):</span>
                        <strong id="groupCalcDeposit" class="tabular-nums">0 ₫</strong>
                    </div>

                    <div class="booking-calc-row">
                        <span>Còn lại khi nhận phòng:</span>
                        <strong id="groupCalcRemaining" class="tabular-nums">0 ₫</strong>
                    </div>

                    <button type="submit" id="groupBookingSubmitBtn" class="btn btn-primary btn-block btn-lg" style="height: 52px; font-size: 16px; margin-top: 18px;" disabled>
                        Chọn phòng để đặt đoàn
                    </button>

                    <div style="margin-top: 14px; font-size: 12px; color: var(--text-muted); line-height: 1.5; text-align: center;">
                        Cần đặt vượt quá số lượng phòng trống hiển thị hoặc thuê hội trường? Gọi <strong class="tabular-nums">024 3333 1000</strong> hoặc <a href="<?= BASE_URL ?>/contact" style="color: var(--primary); font-weight: 600; text-decoration: underline;">gửi yêu cầu khách đoàn</a>.
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
