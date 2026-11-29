<?php
$totalServices = count($services);
$activeServices = count(array_filter($services, static fn(array $s): bool => ($s['status'] ?? '') === 'active'));
$inactiveServices = $totalServices - $activeServices;
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">Dịch vụ gia tăng</span>
        <h1>Quản lý dịch vụ khách sạn</h1>
        <p class="muted">Thêm, chỉnh sửa, tạm ngừng các dịch vụ hiển thị trên trang Dịch vụ &amp; bước đặt phòng (Ăn sáng buffet, Đưa đón sân bay, Spa...).</p>
    </div>
    <a class="btn-primary" href="<?= BASE_URL ?>/admin/services/create">+ Thêm dịch vụ mới</a>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert-success"><?= htmlspecialchars($_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<div class="stats-grid" style="margin-bottom: 20px;">
    <div class="stat-card">
        <div class="stat-top"><span>Tổng dịch vụ</span></div>
        <strong class="stat-value"><?= $totalServices ?> <small>dịch vụ</small></strong>
        <div class="stat-foot">Đang quản lý</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đang phục vụ</span></div>
        <strong class="stat-value" style="color: var(--success);"><?= $activeServices ?> <small>dịch vụ</small></strong>
        <div class="stat-foot">Hiển thị ở /services &amp; /booking</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Tạm ngừng</span></div>
        <strong class="stat-value" style="color: var(--danger);"><?= $inactiveServices ?> <small>dịch vụ</small></strong>
        <div class="stat-foot">Ẩn khỏi form đặt phòng</div>
    </div>
</div>

<div class="panel booking-filter-panel">
    <form method="post" action="<?= BASE_URL ?>/admin/services" class="simple-filter">
        <input type="search" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo tên hoặc mô tả dịch vụ...">
        <select name="status" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang phục vụ</option>
            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Tạm ngừng</option>
        </select>
        <button class="btn-primary" type="submit">Lọc</button>
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/services">Đặt lại</a>
    </form>
</div>

<div class="panel booking-table-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Danh sách dịch vụ</span>
            <h2>Các dịch vụ đang cung cấp</h2>
        </div>
        <span class="subtle-tag"><?= $totalServices ?> dịch vụ</span>
    </div>

    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>Ảnh</th>
                <th>Tên dịch vụ</th>
                <th>Đơn giá</th>
                <th>Lượt đặt kèm</th>
                <th>Trạng thái</th>
                <th style="text-align: right;">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($services)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 36px; color: var(--muted);">
                        Chưa có dịch vụ nào phù hợp.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($services as $s): ?>
                    <tr>
                        <td>
                            <?php if (!empty($s['image'])): ?>
                                <img src="<?= htmlspecialchars(asset_url($s['image']), ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($s['name'], ENT_QUOTES, 'UTF-8') ?>" style="width: 56px; height: 42px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line);" onerror="this.style.display='none'">
                            <?php else: ?>
                                <span class="muted" style="font-size: 12px;">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars((string)$s['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($s['description'])): ?>
                                <div class="muted" style="font-size: 12px; max-width: 360px;"><?= htmlspecialchars((string)$s['description'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="tabular-nums"><strong><?= number_format((float)$s['price'], 0, ',', '.') ?> ₫</strong></td>
                        <td class="tabular-nums"><?= (int)($s['total_booked'] ?? 0) ?> lượt</td>
                        <td>
                            <?php if (($s['status'] ?? 'active') === 'active'): ?>
                                <span class="badge-success">Đang phục vụ</span>
                            <?php else: ?>
                                <span class="badge-danger">Tạm ngừng</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="row-actions" style="justify-content: flex-end;">
                                <a class="btn-outline-sm" href="<?= BASE_URL ?>/admin/services/edit?id=<?= (int)$s['id'] ?>">Sửa</a>
                                <form method="post" action="<?= BASE_URL ?>/admin/services/toggle" style="margin: 0;">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="btn-reset" style="padding: 6px 10px; font-size: 12px;">
                                        <?= ($s['status'] ?? 'active') === 'active' ? 'Tạm ngừng' : 'Kích hoạt' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
