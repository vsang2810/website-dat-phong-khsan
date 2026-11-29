<div class="page-heading">
    <div>
        <span class="eyebrow">Chi tiết liên hệ #<?= (int)$conversation['id'] ?></span>
        <h1><?= htmlspecialchars((string)$conversation['guest_name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="muted">
            Email: <a href="mailto:<?= htmlspecialchars((string)$conversation['guest_email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$conversation['guest_email'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php if (!empty($conversation['user_phone'])): ?>
                · SĐT: <a href="tel:<?= htmlspecialchars((string)$conversation['user_phone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$conversation['user_phone'], ENT_QUOTES, 'UTF-8') ?></a>
            <?php endif; ?>
        </p>
    </div>
    <div style="display: flex; gap: 10px; align-items: center;">
        <form method="post" action="<?= BASE_URL ?>/admin/contacts/status" style="margin: 0;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="id" value="<?= (int)$conversation['id'] ?>">
            <input type="hidden" name="redirect" value="/admin/contacts/show?id=<?= (int)$conversation['id'] ?>">
            <input type="hidden" name="status" value="<?= ($conversation['status'] ?? 'open') === 'open' ? 'closed' : 'open' ?>">
            <button type="submit" class="<?= ($conversation['status'] ?? 'open') === 'open' ? 'btn-primary' : 'btn-reset' ?>">
                <?= ($conversation['status'] ?? 'open') === 'open' ? 'Đánh dấu đã xử lý' : 'Mở lại hội thoại' ?>
            </button>
        </form>
        <a class="btn-reset back-link" href="<?= BASE_URL ?>/admin/contacts">← Quay lại hộp thư</a>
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

<div class="panel" style="margin-bottom: 20px;">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Lịch sử trao đổi</span>
            <h2>Nội dung tin nhắn</h2>
        </div>
        <span class="<?= ($conversation['status'] ?? 'open') === 'open' ? 'badge-warning' : 'badge-success' ?>">
            <?= ($conversation['status'] ?? 'open') === 'open' ? 'Đang mở' : 'Đã xử lý' ?>
        </span>
    </div>

    <div style="display: grid; gap: 14px; padding: 10px 0;">
        <?php foreach ($conversation['messages'] as $msg): ?>
            <?php $isAdmin = ($msg['sender_type'] ?? '') === 'admin'; ?>
            <div style="padding: 14px 16px; border-radius: 10px; border: 1px solid var(--line); background: <?= $isAdmin ? '#f8fafc' : '#fffdf8' ?>;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 12px;">
                    <strong>
                        <?= $isAdmin
                            ? 'Nhân viên (' . htmlspecialchars((string)($msg['sender_name'] ?? 'Admin'), ENT_QUOTES, 'UTF-8') . ')'
                            : htmlspecialchars((string)$conversation['guest_name'], ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                    <span class="muted tabular-nums"><?= date('d/m/Y H:i', strtotime($msg['created_at'])) ?></span>
                </div>
                <div style="font-size: 14px; line-height: 1.6; color: var(--ink); white-space: pre-line;">
                    <?= htmlspecialchars((string)$msg['message'], ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Ghi chú &amp; Phản hồi</span>
            <h2>Gửi phản hồi / Lưu ghi chú xử lý</h2>
        </div>
        <?php if (!empty($conversation['guest_email'])): ?>
            <a class="btn-outline-sm" href="mailto:<?= htmlspecialchars((string)$conversation['guest_email'], ENT_QUOTES, 'UTF-8') ?>?subject=<?= rawurlencode('Phản hồi từ LOTTE HOTEL HANOI') ?>">Mở ứng dụng Email gửi khách</a>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= BASE_URL ?>/admin/contacts/reply" class="management-form" style="padding: 0; border: 0; box-shadow: none;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="id" value="<?= (int)$conversation['id'] ?>">

        <label class="wide" style="display: block; margin-bottom: 14px;">
            <span style="display: block; margin-bottom: 6px; font-weight: 600;">Nội dung phản hồi *</span>
            <textarea name="message" rows="4" required placeholder="Nhập nội dung đã tư vấn / phản hồi cho khách hàng..."></textarea>
        </label>

        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px; cursor: pointer;">
            <input type="checkbox" name="close_after_reply" value="1" checked>
            <span>Tự động đánh dấu hội thoại “Đã xử lý” sau khi lưu</span>
        </label>

        <div class="form-footer" style="padding: 0; border-top: 0;">
            <button class="btn-primary" type="submit">Lưu phản hồi</button>
        </div>
    </form>
</div>
