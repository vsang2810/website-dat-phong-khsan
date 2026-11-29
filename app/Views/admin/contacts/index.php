<div class="page-heading">
    <div>
        <span class="eyebrow">Chăm sóc khách hàng</span>
        <h1>Hộp thư liên hệ khách hàng</h1>
        <p class="muted">Tiếp nhận, phản hồi và quản lý trạng thái các tin nhắn gửi từ trang Liên hệ trên website.</p>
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
        <div class="stat-top"><span>Tổng tin nhắn</span></div>
        <strong class="stat-value"><?= (int)($summary['total'] ?? 0) ?> <small>hội thoại</small></strong>
        <div class="stat-foot">Từ form Liên hệ</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Tin nhắn chưa đọc</span></div>
        <strong class="stat-value" style="color: var(--danger);"><?= (int)($summary['unread_count'] ?? 0) ?> <small>tin</small></strong>
        <div class="stat-foot">Cần nhân viên kiểm tra</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đang mở</span></div>
        <strong class="stat-value" style="color: var(--warning, #d97706);"><?= (int)($summary['open_count'] ?? 0) ?> <small>hội thoại</small></strong>
        <div class="stat-foot">Chưa đóng yêu cầu</div>
    </div>
    <div class="stat-card">
        <div class="stat-top"><span>Đã xử lý</span></div>
        <strong class="stat-value" style="color: var(--success);"><?= (int)($summary['closed_count'] ?? 0) ?> <small>hội thoại</small></strong>
        <div class="stat-foot">Đã hoàn tất phản hồi</div>
    </div>
</div>

<div class="panel booking-filter-panel">
    <form method="post" action="<?= BASE_URL ?>/admin/contacts" class="simple-filter">
        <input type="search" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Tìm theo tên khách, email hoặc nội dung...">
        <select name="status" aria-label="Lọc trạng thái">
            <option value="">Tất cả trạng thái</option>
            <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Đang mở</option>
            <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Đã xử lý</option>
        </select>
        <button class="btn-primary" type="submit">Lọc</button>
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/contacts">Đặt lại</a>
    </form>
</div>

<div class="panel booking-table-panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Danh sách liên hệ</span>
            <h2>Tin nhắn khách hàng gửi về</h2>
        </div>
        <span class="subtle-tag"><?= count($conversations) ?> hội thoại</span>
    </div>

    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>Khách hàng</th>
                <th>Nội dung mới nhất</th>
                <th>Số tin</th>
                <th>Cập nhật lúc</th>
                <th>Trạng thái</th>
                <th style="text-align: right;">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($conversations)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 36px; color: var(--muted);">
                        Chưa có tin nhắn liên hệ nào phù hợp.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($conversations as $c): ?>
                    <?php $unread = (int)($c['unread_count'] ?? 0); ?>
                    <tr>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <strong><?= htmlspecialchars((string)$c['guest_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <?php if ($unread > 0): ?>
                                    <span class="badge-danger" style="font-size: 10px; padding: 2px 6px;"><?= $unread ?> mới</span>
                                <?php endif; ?>
                            </div>
                            <div class="muted" style="font-size: 12px;">
                                <?= htmlspecialchars((string)$c['guest_email'], ENT_QUOTES, 'UTF-8') ?>
                                <?php if (!empty($c['user_phone'])): ?>
                                    · <?= htmlspecialchars((string)$c['user_phone'], ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td style="max-width: 340px;">
                            <div style="font-size: 13px; color: var(--ink); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars((string)($c['last_message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </td>
                        <td class="tabular-nums"><?= (int)($c['message_count'] ?? 0) ?></td>
                        <td class="tabular-nums" style="font-size: 12px; color: var(--muted);">
                            <?= !empty($c['last_message_at']) ? date('d/m/Y H:i', strtotime($c['last_message_at'])) : date('d/m/Y H:i', strtotime($c['created_at'])) ?>
                        </td>
                        <td>
                            <?php if (($c['status'] ?? 'open') === 'open'): ?>
                                <span class="badge-warning">Đang mở</span>
                            <?php else: ?>
                                <span class="badge-success">Đã xử lý</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="row-actions" style="justify-content: flex-end;">
                                <a class="btn-outline-sm" href="<?= BASE_URL ?>/admin/contacts/show?id=<?= (int)$c['id'] ?>">Xem &amp; Trả lời</a>
                                <form method="post" action="<?= BASE_URL ?>/admin/contacts/status" style="margin: 0;">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                    <input type="hidden" name="status" value="<?= ($c['status'] ?? 'open') === 'open' ? 'closed' : 'open' ?>">
                                    <button type="submit" class="btn-reset" style="padding: 6px 10px; font-size: 12px;">
                                        <?= ($c['status'] ?? 'open') === 'open' ? 'Đánh dấu xong' : 'Mở lại' ?>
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
