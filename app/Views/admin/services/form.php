<?php
$service = $service ?? null;
$v = static fn(string $key, string $default = ''): string => htmlspecialchars((string)($service[$key] ?? $default), ENT_QUOTES, 'UTF-8');
?>
<div class="page-heading">
    <div>
        <span class="eyebrow">Cấu hình dịch vụ</span>
        <h1><?= $service ? 'Cập nhật dịch vụ' : 'Thêm dịch vụ mới' ?></h1>
        <p class="muted">Dịch vụ ở trạng thái “Đang phục vụ” sẽ hiển thị tự động trên trang Dịch vụ và biểu mẫu Đặt phòng.</p>
    </div>
    <a class="btn-reset back-link" href="<?= BASE_URL ?>/admin/services">← Quay lại danh sách</a>
</div>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<form class="panel management-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <?php if ($service): ?><input type="hidden" name="id" value="<?= (int)$service['id'] ?>"><?php endif; ?>

    <div class="form-section-title">
        <h2>Thông tin dịch vụ</h2>
        <p>Nhập tên, đơn giá, mô tả và hình ảnh minh họa cho dịch vụ.</p>
    </div>

    <div class="form-grid">
        <label class="wide">
            <span>Tên dịch vụ *</span>
            <input required maxlength="150" name="name" value="<?= $v('name') ?>" placeholder="Ví dụ: Ăn sáng buffet, Đưa đón sân bay...">
        </label>

        <label>
            <span>Đơn giá (₫) *</span>
            <input required type="number" min="0" step="1000" name="price" value="<?= $v('price', '0') ?>" placeholder="350000">
        </label>

        <label>
            <span>Trạng thái</span>
            <select name="status">
                <option value="active" <?= ($service['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang phục vụ (Hiển thị trên web)</option>
                <option value="inactive" <?= ($service['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngừng (Ẩn khỏi web)</option>
            </select>
        </label>

        <div class="wide" style="border: 1px dashed var(--line); border-radius: 8px; padding: 18px; background: #fafafa;">
            <span style="font-weight: 700; font-size: 13px; display: block; margin-bottom: 10px;">Hình ảnh dịch vụ</span>
            <div style="display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap;">
                <?php if (!empty($service['image'])): ?>
                    <div>
                        <small style="display: block; color: var(--muted); margin-bottom: 6px;">Ảnh hiện tại:</small>
                        <img src="<?= htmlspecialchars(asset_url($service['image']), ENT_QUOTES, 'UTF-8') ?>" alt="Preview" style="width: 140px; height: 95px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line);">
                    </div>
                <?php endif; ?>
                <div style="flex: 1; min-width: 260px;">
                    <label style="margin-bottom: 10px; display: block;">
                        <span style="font-size: 12px; color: var(--ink);">Tải ảnh mới từ máy tính:</span>
                        <input type="file" name="image_file" accept="image/*" style="padding: 6px; border: 1px solid var(--line); border-radius: 4px; width: 100%; background: #fff;">
                    </label>
                    <label style="display: block;">
                        <span style="font-size: 12px; color: var(--muted);">Hoặc nhập đường dẫn / URL ảnh:</span>
                        <input name="image" value="<?= $v('image') ?>" placeholder="assets/images/services/buffet.jpg hoặc https://...">
                    </label>
                </div>
            </div>
        </div>

        <label class="wide">
            <span>Mô tả dịch vụ</span>
            <textarea name="description" rows="4" placeholder="Mô tả chi tiết quyền lợi, thời gian phục vụ..."><?= $v('description') ?></textarea>
        </label>
    </div>

    <div class="form-footer">
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/services">Hủy bỏ</a>
        <button class="btn-primary" type="submit"><?= $service ? 'Lưu thay đổi' : 'Tạo dịch vụ mới' ?></button>
    </div>
</form>
