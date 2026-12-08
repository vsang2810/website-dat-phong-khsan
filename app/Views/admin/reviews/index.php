<div class="page-heading">
    <div>
        <span class="eyebrow">Phản hồi khách hàng</span>
        <h1>Quản lý &amp; Duyệt đánh giá phòng</h1>
        <p class="muted">Kiểm duyệt đánh giá từ khách đã lưu trú trước khi hiển thị công khai trên trang Chi tiết phòng.</p>
    </div>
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
        <div class="stat-top"><span>Tổng đánh giá</span></div>
        <strong class="stat-value"><?= (int)($summary['total'] ?? 0) ?> <small>lượt</small></strong>
        <div class="stat-foot">Điểm TB duyệt: <?= htmlspecialchars((string)($summary['avg_rating'] ?? '0'), ENT_QUOTES, 'UTF-8') ?>/5</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Chờ duyệt</span></div>
        <strong class="stat-value" style="color: var(--warning, #d97706);"><?= (int)($summary['pending_count'] ?? 0) ?> <small>đánh giá</small></strong>
        <div class="stat-foot">Cần admin phê duyệt</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đang hiển thị</span></div>
        <strong class="stat-value" style="color: var(--success);"><?= (int)($summary['approved_count'] ?? 0) ?> <small>đánh giá</small></strong>
        <div class="stat-foot">Hiển thị tại /room-detail</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đã ẩn</span></div>
        <strong class="stat-value" style="color: var(--danger);"><?= (int)($summary['hidden_count'] ?? 0) ?> <small>đánh giá</small></strong>
        <div class="stat-foot">Không hiển thị công khai</div>
    </div>
</div>

<div class="panel booking-filter-panel">
    <form method="post" action="<?= BASE_URL ?>/admin/reviews" class="simple-filter">
        <input type="search" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo tên khách, mã đơn, hạng phòng hoặc nội dung...">
        <select name="status" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
            <option value="hidden" <?= $status === 'hidden' ? 'selected' : '' ?>>Đã ẩn</option>
        </select>
        <button class="btn-primary" type="submit">Lọc</button>
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/reviews">Đặt lại</a>
    </form>
</div>

<div class="panel booking-table-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Danh sách đánh giá</span>
            <h2>Đánh giá từ khách lưu trú</h2>
        </div>
        <span class="subtle-tag"><?= count($reviews) ?> đánh giá</span>
    </div>

    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>Khách hàng / Mã đơn</th>
                <th>Hạng phòng</th>
                <th>Số sao</th>
                <th>Nội dung nhận xét</th>
                <th>Trạng thái</th>
                <th style="text-align: right;">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($reviews)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 36px; color: var(--muted);">
                        Chưa có đánh giá nào phù hợp.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars((string)$rev['guest_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <div class="muted" style="font-size: 12px;">
                                Mã đơn: <?= htmlspecialchars((string)$rev['booking_code'], ENT_QUOTES, 'UTF-8') ?> · <?= date('d/m/Y', strtotime($rev['created_at'])) ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars((string)$rev['room_type_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="tabular-nums"><strong><?= (int)$rev['rating'] ?>/5 ★</strong></td>
                        <td class="td-wrap" style="min-width: 220px; max-width: 340px;">
                            <div style="font-size: 13px; line-height: 1.5; color: var(--ink);">
                                <?= htmlspecialchars((string)$rev['comment'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </td>
                        <td>
                            <?php if (($rev['status'] ?? '') === 'approved'): ?>
                                <span class="badge-success">Đã duyệt</span>
                            <?php elseif (($rev['status'] ?? '') === 'pending'): ?>
                                <span class="badge-warning">Chờ duyệt</span>
                            <?php else: ?>
                                <span class="badge-danger">Đã ẩn</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="row-actions" style="justify-content: flex-end;">
                                <?php if (($rev['status'] ?? '') !== 'approved'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/reviews/status" style="margin: 0;">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$rev['id'] ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-outline-sm">Duyệt</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (($rev['status'] ?? '') !== 'hidden'): ?>
                                    <form method="post" action="<?= BASE_URL ?>/admin/reviews/status" style="margin: 0;">
                                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int)$rev['id'] ?>">
                                        <input type="hidden" name="status" value="hidden">
                                        <button type="submit" class="btn-reset" style="padding: 6px 10px; font-size: 12px;">Ẩn</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= BASE_URL ?>/admin/reviews/delete" onsubmit="return confirm('Xóa vĩnh viễn đánh giá này?');" style="margin: 0;">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$rev['id'] ?>">
                                    <button type="submit" class="btn-reset" style="padding: 6px 10px; font-size: 12px; color: var(--danger);">Xóa</button>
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
