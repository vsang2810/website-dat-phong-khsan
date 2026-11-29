<?php
$totalPromotions = count($promotions);
$activePromotions = count(array_filter($promotions, static fn(array $promotion): bool => $promotion['campaign_status'] === 'active'));
$inactivePromotions = count(array_filter($promotions, static fn(array $promotion): bool => $promotion['campaign_status'] === 'inactive'));
$expiredPromotions = count(array_filter($promotions, static fn(array $promotion): bool => in_array($promotion['campaign_status'], ['expired', 'exhausted'], true)));
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">PROMOTION MANAGEMENT</span>
        <h1>Quản lý khuyến mãi</h1>
        <p class="muted">Tạo mã giảm giá, theo dõi lượt sử dụng và bật/tắt chương trình trên website.</p>
    </div>
    <a class="btn-primary" href="<?= BASE_URL ?>/admin/promotions/create">+ Thêm mã khuyến mãi</a>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-top"><span>Tổng mã khuyến mãi</span><span class="stat-icon sand">◇</span></div>
        <strong class="stat-value"><?= $totalPromotions ?> <small>mã</small></strong>
        <div class="stat-foot">Đang được quản lý</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đang hoạt động</span><span class="stat-icon mint">✓</span></div>
        <strong class="stat-value" style="color: #23845b;"><?= $activePromotions ?> <small>mã</small></strong>
        <div class="stat-foot">Khách có thể áp dụng</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Tạm ngừng</span><span class="stat-icon peach">×</span></div>
        <strong class="stat-value" style="color: #b45f5f;"><?= $inactivePromotions ?> <small>mã</small></strong>
        <div class="stat-foot">Không hiển thị cho khách</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Hết hạn / hết lượt</span><span class="stat-icon lavender">!</span></div>
        <strong class="stat-value"><?= $expiredPromotions ?> <small>mã</small></strong>
        <div class="stat-foot">Cần kiểm tra lại chương trình</div>
    </div>
</div>

<div class="panel booking-filter-panel">
    <form method="post" action="<?= BASE_URL ?>/admin/promotions" class="simple-filter">
        <input type="search" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo mã, tên hoặc mô tả...">
        <select name="status" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang bật</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Đang tắt</option>
        </select>
        <button class="btn-primary" type="submit">Lọc</button>
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/promotions">Đặt lại</a>
    </form>
</div>

<div class="panel booking-table-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">VOUCHER LIST</span>
            <h2>Danh sách mã giảm giá</h2>
        </div>
        <span class="subtle-tag"><?= $totalPromotions ?> mã</span>
    </div>

    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>MÃ / TÊN CHƯƠNG TRÌNH</th>
                <th>MỨC GIẢM</th>
                <th>ĐIỀU KIỆN</th>
                <th>THỜI GIAN</th>
                <th>LƯỢT DÙNG</th>
                <th>TRẠNG THÁI</th>
                <th style="text-align: right;">THAO TÁC</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$promotions): ?>
                <tr><td colspan="7" class="empty-state">Chưa có mã khuyến mãi phù hợp với điều kiện tìm kiếm.</td></tr>
            <?php else: foreach ($promotions as $promotion): ?>
                <?php
                    $campaignStatus = $promotion['campaign_status'];
                    $statusLabel = [
                        'active' => 'Đang hoạt động',
                        'inactive' => 'Tạm ngừng',
                        'scheduled' => 'Chưa bắt đầu',
                        'expired' => 'Đã hết hạn',
                        'exhausted' => 'Hết lượt',
                    ][$campaignStatus] ?? 'Không xác định';
                    $statusClass = $campaignStatus === 'active'
                        ? 'status-confirmed'
                        : ($campaignStatus === 'inactive' ? 'status-cancelled' : 'status-pending_payment');
                ?>
                <tr>
                    <td>
                        <strong class="booking-code"><?= htmlspecialchars($promotion['code'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <small><?= htmlspecialchars($promotion['name'], ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td class="amount">
                        <?= $promotion['discount_type'] === 'percentage'
                            ? rtrim(rtrim(number_format((float)$promotion['discount_value'], 2, ',', '.'), '0'), ',') . '%'
                            : number_format((float)$promotion['discount_value'], 0, ',', '.') . ' ₫' ?>
                        <?php if ($promotion['max_discount'] !== null && (float)$promotion['max_discount'] > 0): ?>
                            <small>tối đa <?= number_format((float)$promotion['max_discount'], 0, ',', '.') ?> ₫</small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span>Từ <?= number_format((float)$promotion['min_order_value'], 0, ',', '.') ?> ₫</span>
                    </td>
                    <td>
                        <small><?= date('d/m/Y H:i', strtotime($promotion['start_date'])) ?></small>
                        <small>đến <?= date('d/m/Y H:i', strtotime($promotion['end_date'])) ?></small>
                    </td>
                    <td>
                        <?= (int)$promotion['used_count'] ?> /
                        <?= $promotion['usage_limit'] === null ? '∞' : (int)$promotion['usage_limit'] ?>
                    </td>
                    <td><span class="status <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                    <td style="text-align: right;">
                        <div class="row-actions" style="justify-content: flex-end;">
                            <a class="table-action" href="<?= BASE_URL ?>/admin/promotions/edit?id=<?= (int)$promotion['id'] ?>">Sửa</a>
                            <form method="post" action="<?= BASE_URL ?>/admin/promotions/toggle" onsubmit="return confirm('Bạn có chắc muốn thay đổi trạng thái mã này?')">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="id" value="<?= (int)$promotion['id'] ?>">
                                <button class="text-action" type="submit"><?= $promotion['status'] === 'active' ? 'Tạm ngừng' : 'Kích hoạt' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
