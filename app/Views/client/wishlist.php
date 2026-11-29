<div class="container" style="padding-top: 30px; padding-bottom: 70px;">
    <div class="breadcrumb">
        <a href="<?= BASE_URL ?>/">Trang chủ</a> <span>/</span> <strong>Phòng yêu thích</strong>
    </div>

    <div class="section-header" style="text-align: left; margin-left: 0; margin-bottom: 32px; max-width: 100%; display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px;">
        <div>
            <span class="section-eyebrow">Danh sách đã lưu</span>
            <h1 style="font-size: 34px; margin: 0 0 8px;">Phòng yêu thích (<span id="wishlistPageCount" class="tabular-nums"><?= count($wishlist) ?></span>)</h1>
            <p class="section-desc" style="margin: 0;">Các hạng phòng bạn đã đánh dấu để tiện so sánh và đặt phòng nhanh.</p>
        </div>
        <a href="<?= BASE_URL ?>/rooms" class="btn btn-outline">Khám phá thêm phòng</a>
    </div>

    <?php if (empty($wishlist)): ?>
        <div class="checkout-card" style="text-align: center; padding: 56px 24px;">
            <div style="width: 48px; height: 48px; border-radius: 50%; background: var(--primary-soft); color: var(--primary); display: inline-grid; place-items: center; margin-bottom: 14px;">
                <svg class="ui-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </div>
            <h3 style="margin-bottom: 8px;">Chưa có phòng nào trong danh sách yêu thích</h3>
            <p style="color: var(--text-muted); margin-bottom: 24px;">Nhấn vào biểu tượng trái tim trên các hạng phòng để lưu lại tại đây.</p>
            <a href="<?= BASE_URL ?>/rooms" class="btn btn-primary">Xem danh sách phòng</a>
        </div>
    <?php else: ?>
        <div class="rooms-grid js-wishlist-page-grid">
            <?php foreach ($wishlist as $room): ?>
                <div class="room-card js-wishlist-card" data-room-type-id="<?= (int)$room['id'] ?>">
                    <div class="room-image-wrap">
                        <img src="<?= htmlspecialchars(asset_url($room['thumbnail'] ?? '')) ?>" alt="<?= htmlspecialchars($room['name']) ?>" class="room-image" onerror="this.src='<?= htmlspecialchars(asset_url('assets/images/hotel-banner.png')) ?>'">
                        <button type="button" class="room-wishlist-btn js-wishlist-btn active" data-room-type-id="<?= (int)$room['id'] ?>" title="Xóa khỏi yêu thích" aria-label="Xóa khỏi yêu thích">
                            <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                        </button>
                        <div class="room-price-badge">
                            Từ <strong class="tabular-nums"><?= number_format((float)$room['base_price'], 0, ',', '.') ?> ₫</strong> / đêm
                        </div>
                    </div>

                    <div class="room-card-body">
                        <span class="room-card-hotel"><?= htmlspecialchars($room['hotel_name'] ?? 'Lotte Hotel Hanoi') ?></span>
                        <h3 class="room-card-title">
                            <a href="<?= BASE_URL ?>/room-detail?id=<?= (int)$room['id'] ?>"><?= htmlspecialchars($room['name']) ?></a>
                        </h3>
                        <div class="room-specs tabular-nums">
                            <div class="room-spec-item">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                <span><?= (float)$room['area'] ?> m²</span>
                            </div>
                            <div class="room-spec-item">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>
                                <span><?= htmlspecialchars($room['bed_type']) ?></span>
                            </div>
                            <div class="room-spec-item">
                                <svg class="ui-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>Tối đa <?= (int)$room['max_guests'] ?> khách</span>
                            </div>
                        </div>

                        <div class="room-card-footer">
                            <a href="<?= BASE_URL ?>/room-detail?id=<?= (int)$room['id'] ?>" class="btn btn-outline btn-block">Chi tiết</a>
                            <a href="<?= BASE_URL ?>/booking?room_type_id=<?= (int)$room['id'] ?>" class="btn btn-primary btn-block">Đặt ngay</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
