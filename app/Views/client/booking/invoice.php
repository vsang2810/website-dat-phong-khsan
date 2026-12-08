<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Hóa đơn điện tử', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #1f2937; background: #f3f4f6; margin: 0; padding: 24px; }
        .invoice-actions { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 6px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid #d1d5db; background: #fff; color: #111827; }
        .btn-primary { background: #78654e; border-color: #78654e; color: #fff; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #78654e; padding-bottom: 20px; margin-bottom: 24px; }
        .brand h1 { margin: 0 0 4px; font-size: 22px; color: #161513; letter-spacing: 0.04em; }
        .brand p { margin: 2px 0; font-size: 12px; color: #6b7280; }
        .inv-meta { text-align: right; }
        .inv-meta h2 { margin: 0 0 6px; font-size: 20px; color: #78654e; text-transform: uppercase; }
        .inv-meta div { font-size: 13px; color: #374151; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px; font-size: 13px; line-height: 1.6; }
        .box { background: #faf8f5; border: 1px solid #e5e7eb; border-radius: 6px; padding: 14px 16px; }
        .box h3 { margin: 0 0 8px; font-size: 12px; text-transform: uppercase; color: #78654e; letter-spacing: 0.04em; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 13px; }
        th, td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f9fafb; font-weight: 600; color: #374151; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .total-row td { font-weight: 700; font-size: 15px; background: #faf8f5; border-top: 2px solid #78654e; color: #161513; }
        .footer-note { margin-top: 28px; padding-top: 16px; border-top: 1px dashed #d1d5db; font-size: 12px; color: #6b7280; display: flex; justify-content: space-between; gap: 16px; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice-actions { display: none; }
            .sheet { box-shadow: none; padding: 20px; max-width: 100%; }
        }
    </style>
</head>
<body>
<div class="invoice-actions">
    <a href="<?= BASE_URL ?>/booking/success?code=<?= urlencode($booking['booking_code']) ?>" class="btn">← Quay lại phiếu đặt phòng</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">In hóa đơn / Lưu thành PDF</button>
</div>

<div class="sheet">
    <div class="header">
        <div class="brand">
            <h1><?= htmlspecialchars($booking['hotel_name'] ?? 'LOTTE HOTEL HANOI') ?></h1>
            <p><?= htmlspecialchars($booking['hotel_address'] ?? '54 Liễu Giai, Ba Đình, Hà Nội') ?></p>
            <p>Hotline: <?= htmlspecialchars($booking['hotel_phone'] ?? '024 3333 1000') ?> · Email: <?= htmlspecialchars($booking['hotel_email'] ?? 'info@lottehotel.vn') ?></p>
        </div>
        <div class="inv-meta">
            <h2>Hóa đơn đặt phòng</h2>
            <div>Mã đơn: <strong><?= htmlspecialchars($booking['booking_code']) ?></strong></div>
            <div>Ngày xuất: <?= date('d/m/Y H:i') ?></div>
        </div>
    </div>

    <div class="grid-2">
        <div class="box">
            <h3>Thông tin khách hàng</h3>
            <div><strong><?= htmlspecialchars($booking['guest_name']) ?></strong></div>
            <div>Email: <?= htmlspecialchars($booking['guest_email']) ?></div>
            <div>Điện thoại: <?= htmlspecialchars($booking['guest_phone']) ?></div>
        </div>
        <div class="box">
            <h3>Thông tin lưu trú</h3>
            <div>Nhận phòng: <strong><?= date('d/m/Y', strtotime($booking['check_in'])) ?></strong> (từ 14:00)</div>
            <div>Trả phòng: <strong><?= date('d/m/Y', strtotime($booking['check_out'])) ?></strong> (trước 12:00)</div>
            <div>Thời gian: <strong><?= (int)$booking['number_of_nights'] ?> đêm</strong> · <?= (int)$booking['total_guests'] ?> khách</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Hạng mục</th>
                <th class="num">Số lượng</th>
                <th class="num">Đơn giá</th>
                <th class="num">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($booking['rooms'] ?? []) as $r): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($r['room_name_snapshot'] ?: ($r['room_type_name'] ?? 'Phòng')) ?></strong>
                        <div style="font-size: 12px; color: #6b7280;">
                            <?= !empty($r['floor_number']) ? ('Tầng ' . (int)$r['floor_number'] . ' · ') : '' ?>Phòng <?= htmlspecialchars((string)($r['room_number_snapshot'] ?: ($r['room_number'] ?? '—'))) ?>
                        </div>
                    </td>
                    <td class="num"><?= (int)$booking['number_of_nights'] ?> đêm</td>
                    <td class="num"><?= number_format((float)$r['price_per_night'], 0, ',', '.') ?> ₫</td>
                    <td class="num"><?= number_format((float)$r['subtotal'], 0, ',', '.') ?> ₫</td>
                </tr>
            <?php endforeach; ?>
            <?php foreach (($booking['services'] ?? []) as $srv): ?>
                <tr>
                    <td><?= htmlspecialchars($srv['service_name']) ?></td>
                    <td class="num"><?= (int)$srv['quantity'] ?></td>
                    <td class="num"><?= number_format((float)$srv['unit_price'], 0, ',', '.') ?> ₫</td>
                    <td class="num"><?= number_format((float)$srv['subtotal'], 0, ',', '.') ?> ₫</td>
                </tr>
            <?php endforeach; ?>
            <?php foreach (($booking['incidental_charges'] ?? []) as $ic): ?>
                <tr>
                    <td>
                        <?= htmlspecialchars($ic['description']) ?>
                        <div style="font-size: 11px; color: #6b7280;"><?= $ic['charge_type'] === 'damage_fee' ? 'Phí đền bù hư hỏng phòng' : 'Dịch vụ dùng thêm trong phòng' ?></div>
                    </td>
                    <td class="num"><?= (int)$ic['quantity'] ?></td>
                    <td class="num"><?= number_format((float)$ic['unit_price'], 0, ',', '.') ?> ₫</td>
                    <td class="num"><?= number_format((float)$ic['subtotal'], 0, ',', '.') ?> ₫</td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3" class="num">Tiền phòng tạm tính (Đã gồm 8% VAT &amp; 5% phí phục vụ):</td>
                <td class="num"><?= number_format((float)$booking['subtotal'], 0, ',', '.') ?> ₫</td>
            </tr>
            <tr>
                <td colspan="3" class="num" style="color: #6b7280; font-size: 12px;">Trong đó thuế VAT (8%) &amp; phí phục vụ (5%):</td>
                <td class="num" style="color: #6b7280; font-size: 12px;"><?= number_format(round((float)$booking['subtotal'] * (0.13 / 1.13)), 0, ',', '.') ?> ₫</td>
            </tr>
            <?php if ((float)$booking['discount_amount'] > 0): ?>
                <tr>
                    <td colspan="3" class="num" style="color: #15803d;">Giảm giá ưu đãi / Gói giá / Thành viên:</td>
                    <td class="num" style="color: #15803d;">-<?= number_format((float)$booking['discount_amount'], 0, ',', '.') ?> ₫</td>
                </tr>
            <?php endif; ?>
            <tr class="total-row">
                <td colspan="3" class="num">TỔNG THANH TOÁN:</td>
                <td class="num"><?= number_format((float)$booking['total_amount'], 0, ',', '.') ?> ₫</td>
            </tr>
            <?php
                $paidAmt = $booking['payment_status'] === 'paid' ? (float)$booking['total_amount'] : (float)($booking['deposit_amount'] ?? 0);
                $remAmt = $booking['payment_status'] === 'paid' ? 0.0 : max(0.0, (float)($booking['remaining_amount'] ?? ((float)$booking['total_amount'] - $paidAmt)));
            ?>
            <tr>
                <td colspan="3" class="num" style="color: #15803d;">Đã thanh toán / Đã cọc:</td>
                <td class="num" style="color: #15803d;"><strong><?= number_format($paidAmt, 0, ',', '.') ?> ₫</strong></td>
            </tr>
            <tr>
                <td colspan="3" class="num">Còn lại thanh toán tại khách sạn:</td>
                <td class="num"><strong><?= number_format($remAmt, 0, ',', '.') ?> ₫</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        <div>
            <strong>Chính sách nhận &amp; trả phòng:</strong> Nhận phòng từ 14:00, trả phòng trước 12:00 trưa. Xuất trình CCCD/Hộ chiếu tại quầy lễ tân khi làm thủ tục.
        </div>
        <div style="text-align: right; white-space: nowrap;">
            Cảm ơn quý khách đã lưu trú!
        </div>
    </div>
</div>
</body>
</html>
