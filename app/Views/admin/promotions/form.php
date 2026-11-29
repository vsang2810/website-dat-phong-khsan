<?php
$promotion = $promotion ?? null;
$value = static fn(string $key, string $default = ''): string => htmlspecialchars((string)($promotion[$key] ?? $default), ENT_QUOTES, 'UTF-8');
$dateValue = static function (string $key, string $default): string {
    $value = (string)($promotion[$key] ?? '');
    return $value !== '' ? date('Y-m-d\TH:i', strtotime($value)) : $default;
};
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">PROMOTION CONFIGURATION</span>
        <h1><?= $promotion ? 'Cập nhật mã khuyến mãi' : 'Thêm mã khuyến mãi' ?></h1>
        <p class="muted">Thiết lập mã, mức giảm, điều kiện áp dụng và thời gian chạy chương trình.</p>
    </div>
    <a class="btn-reset back-link" href="<?= BASE_URL ?>/admin/promotions">← Quay lại danh sách</a>
</div>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<form class="panel management-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($promotion): ?><input type="hidden" name="id" value="<?= (int)$promotion['id'] ?>"><?php endif; ?>

    <div class="form-section-title">
        <h2>Thông tin mã</h2>
        <p>Mã viết bằng chữ in hoa, số, dấu gạch ngang hoặc gạch dưới; dài từ 3 đến 50 ký tự.</p>
    </div>
    <div class="form-grid">
        <label>
            <span>Mã khuyến mãi *</span>
            <input required maxlength="50" pattern="[A-Za-z0-9_-]{3,50}" name="code" value="<?= $value('code') ?>" placeholder="WELCOME10" style="text-transform: uppercase;">
        </label>
        <label>
            <span>Tên chương trình *</span>
            <input required maxlength="150" name="name" value="<?= $value('name') ?>" placeholder="Ưu đãi khách hàng mới">
        </label>
        <label class="wide">
            <span>Mô tả</span>
            <textarea name="description" rows="3" placeholder="Mô tả ngắn hiển thị cho nhân viên và khách hàng..."><?= $value('description') ?></textarea>
        </label>
    </div>

    <div class="form-section-title">
        <h2>Giá trị và điều kiện</h2>
        <p>Giảm theo phần trăm sẽ được giới hạn bởi mức giảm tối đa nếu có.</p>
    </div>
    <div class="form-grid">
        <label>
            <span>Loại giảm *</span>
            <select name="discount_type">
                <option value="percentage" <?= ($promotion['discount_type'] ?? 'percentage') === 'percentage' ? 'selected' : '' ?>>Theo phần trăm (%)</option>
                <option value="fixed" <?= ($promotion['discount_type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Theo số tiền (₫)</option>
            </select>
        </label>
        <label>
            <span>Mức giảm *</span>
            <input required type="number" min="0.01" step="0.01" name="discount_value" value="<?= $value('discount_value') ?>" placeholder="10 hoặc 200000">
        </label>
        <label>
            <span>Đơn tối thiểu (₫)</span>
            <input type="number" min="0" step="1000" name="min_order_value" value="<?= $value('min_order_value', '0') ?>" placeholder="1000000">
        </label>
        <label>
            <span>Giảm tối đa (₫, không bắt buộc)</span>
            <input type="number" min="0" step="1000" name="max_discount" value="<?= $value('max_discount') ?>" placeholder="1000000">
        </label>
        <label>
            <span>Giới hạn lượt dùng</span>
            <input type="number" min="1" step="1" name="usage_limit" value="<?= $value('usage_limit') ?>" placeholder="Để trống nếu không giới hạn">
        </label>
        <label>
            <span>Trạng thái</span>
            <select name="status">
                <option value="active" <?= ($promotion['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                <option value="inactive" <?= ($promotion['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngừng</option>
            </select>
        </label>
    </div>

    <div class="form-section-title">
        <h2>Thời gian áp dụng</h2>
        <p>Ngày kết thúc phải sau ngày bắt đầu.</p>
    </div>
    <div class="form-grid">
        <label>
            <span>Bắt đầu *</span>
            <input required type="datetime-local" name="start_date" value="<?= $dateValue('start_date', date('Y-m-d\TH:i')) ?>">
        </label>
        <label>
            <span>Kết thúc *</span>
            <input required type="datetime-local" name="end_date" value="<?= $dateValue('end_date', date('Y-m-d\TH:i', strtotime('+30 days'))) ?>">
        </label>
    </div>

    <?php if ($promotion): ?>
        <div class="field-hint" style="margin-top: 16px;">Đã sử dụng: <strong><?= (int)$promotion['used_count'] ?></strong> lượt. Không thể hoàn tác lượt đã dùng.</div>
    <?php endif; ?>

    <div class="form-footer">
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/promotions">Hủy bỏ</a>
        <button class="btn-primary" type="submit"><?= $promotion ? 'Lưu thay đổi' : 'Tạo mã khuyến mãi' ?></button>
    </div>
</form>
