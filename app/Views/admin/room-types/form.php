<?php $v = static fn(string $key, string $default = ''): string => htmlspecialchars((string)($roomType[$key] ?? $default), ENT_QUOTES, 'UTF-8'); ?>
<div class="page-heading">
    <div>
        <span class="eyebrow">Cấu hình hạng phòng</span>
        <h1><?= $roomType ? 'Cập nhật hạng phòng' : 'Thêm hạng phòng mới' ?></h1>
        <p class="muted">
            Thiết lập tên hạng phòng, sức chứa, diện tích, loại giường và giá niêm yết cho khách sạn <?= htmlspecialchars($hotel['name'] ?? 'LOTTE HOTEL HANOI') ?>.
        </p>
    </div>
    <a class="btn-reset back-link" href="<?= BASE_URL ?>/admin/room-types">← Quay lại danh sách</a>
</div>

<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert-error"><?= htmlspecialchars($_SESSION['flash_error'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<form class="panel management-form" method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="hotel_id" value="<?= (int)($hotel['id'] ?? 1) ?>">
    <?php if ($roomType): ?>
        <input type="hidden" name="id" value="<?= (int)$roomType['id'] ?>">
    <?php endif; ?>

    <div class="form-section-title">
        <h2>Cấu hình hạng phòng</h2>
        <p>Áp dụng cho khách sạn: <strong><?= htmlspecialchars($hotel['name'] ?? 'LOTTE HOTEL HANOI') ?></strong> (Đơn vị vận hành duy nhất)</p>
    </div>

    <div class="form-grid">
        <label class="wide">
            <span>Tên hạng phòng *</span>
            <input required maxlength="150" name="name" value="<?= $v('name') ?>" placeholder="Ví dụ: Deluxe Room, Executive Suite...">
        </label>

        <label>
            <span>Diện tích phòng (m²)</span>
            <input type="number" min="1" step="0.1" name="area" value="<?= $v('area') ?>" placeholder="Ví dụ: 42">
        </label>

        <label>
            <span>Sức chứa tối đa (Khách) *</span>
            <input required type="number" min="1" max="20" name="max_guests" value="<?= $v('max_guests', '2') ?>" placeholder="2">
        </label>

        <label>
            <span>Loại giường</span>
            <input maxlength="100" name="bed_type" value="<?= $v('bed_type') ?>" placeholder="Ví dụ: 1 giường đôi lớn (King)">
        </label>

        <label>
            <span>Giá niêm yết / đêm (Ngày thường T2–T5) (₫) *</span>
            <input required type="number" min="1000" step="1000" name="base_price" value="<?= $v('base_price') ?>" placeholder="2500000">
        </label>

        <label>
            <span>Phụ thu cuối tuần T6–CN (%)</span>
            <input type="number" min="0" max="200" step="1" name="weekend_surcharge_percent" value="<?= $v('weekend_surcharge_percent', '20') ?>" placeholder="20">
            <small style="display: block; color: var(--muted); margin-top: 4px; font-size: 12px;">Áp dụng tự động cho đêm Thứ 6, Thứ 7, Chủ nhật (cộng dồn với mùa cao điểm nếu có).</small>
        </label>

        <label>
            <span>Trạng thái kinh doanh</span>
            <select name="status">
                <option value="active" <?= ($roomType['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Đang bán (Hiển thị cho khách đặt)</option>
                <option value="inactive" <?= ($roomType['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Tạm ngừng (Ẩn khỏi trang đặt phòng)</option>
            </select>
        </label>

        <label>
            <span>Số lượng phòng trống (Sẵn sàng)</span>
            <input type="number" min="0" max="100" name="available_rooms" value="<?= (int)($availableRoomCount ?? 1) ?>" placeholder="1">
            <small style="display: block; color: var(--muted); margin-top: 4px; font-size: 12px;">Hệ thống tự động mở lại / thêm phòng hoặc tạm bảo trì phòng trống cho khớp số lượng này.</small>
        </label>

        <label class="wide" style="display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 8px; background: #fafafa; cursor: pointer;">
            <?php $prebookChecked = !isset($roomType['allow_prebooking']) || (int)$roomType['allow_prebooking'] === 1; ?>
            <input type="checkbox" name="allow_prebooking" value="1" <?= $prebookChecked ? 'checked' : '' ?> style="width: 18px; height: 18px;">
            <div>
                <strong style="display: block; font-size: 13px; color: var(--ink);">Cho phép đặt phòng trước khi hết phòng trong ngày</strong>
                <small style="color: var(--muted); font-size: 12px;">Khi bật, nếu hạng phòng hết chỗ vào ngày hiện tại, khách vẫn có thể bấm “Đặt trước” để chọn ngày trống tiếp theo trên website.</small>
            </div>
        </label>

        <div class="wide" style="border: 1px dashed var(--line); border-radius: 8px; padding: 18px; background: #fafafa; margin-bottom: 12px;">
            <span style="font-weight: 700; font-size: 13px; display: block; margin-bottom: 10px;">Hình ảnh đại diện (Thumbnail)</span>
            <div style="display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap;">
                <?php if (!empty($roomType['thumbnail'])): ?>
                    <div>
                        <small style="display: block; color: var(--muted); margin-bottom: 6px;">Ảnh hiện tại:</small>
                        <img src="<?= htmlspecialchars(asset_url($roomType['thumbnail'])) ?>" alt="Preview" style="width: 140px; height: 95px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line);">
                    </div>
                <?php endif; ?>

                <div style="flex: 1; min-width: 260px;">
                    <label style="margin-bottom: 10px; display: block;">
                        <span style="font-size: 12px; color: var(--ink);">Tải lên ảnh mới từ máy tính:</span>
                        <input type="file" name="thumbnail_file" accept="image/*" style="padding: 6px; border: 1px solid var(--line); border-radius: 4px; width: 100%; background: #fff;">
                    </label>

                    <label style="display: block;">
                        <span style="font-size: 12px; color: var(--muted);">Hoặc nhập đường dẫn / URL ảnh:</span>
                        <input name="thumbnail" value="<?= $v('thumbnail') ?>" placeholder="assets/images/rooms/deluxe.jpg hoặc https://..." style="padding: 8px 12px; border: 1px solid var(--line); border-radius: 4px; width: 100%;">
                    </label>
                </div>
            </div>
        </div>

        <div class="wide" style="border: 1px dashed var(--line); border-radius: 8px; padding: 18px; background: #fafafa; margin-bottom: 12px;">
            <span style="font-weight: 700; font-size: 13px; display: block; margin-bottom: 10px;">Thư viện nhiều ảnh phụ (Gallery hiển thị ở Chi tiết phòng)</span>

            <?php if (!empty($galleryImages)): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 12px; margin-bottom: 14px;">
                    <?php foreach ($galleryImages as $gImg): ?>
                        <label style="border: 1px solid var(--line); border-radius: 6px; padding: 6px; background: #fff; display: flex; flex-direction: column; gap: 6px; cursor: pointer;">
                            <img src="<?= htmlspecialchars(asset_url($gImg['image_url']), ENT_QUOTES, 'UTF-8') ?>" alt="Gallery" style="width: 100%; height: 80px; object-fit: cover; border-radius: 4px;">
                            <span style="display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--danger);">
                                <input type="checkbox" name="delete_image_ids[]" value="<?= (int)$gImg['id'] ?>">
                                Xóa ảnh này
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <label style="display: block;">
                    <span style="font-size: 12px; color: var(--ink);">Tải lên nhiều ảnh phụ cùng lúc:</span>
                    <input type="file" name="gallery_files[]" accept="image/*" multiple style="padding: 6px; border: 1px solid var(--line); border-radius: 4px; width: 100%; background: #fff;">
                </label>
                <label style="display: block;">
                    <span style="font-size: 12px; color: var(--muted);">Hoặc dán danh sách URL/đường dẫn ảnh (mỗi dòng 1 ảnh):</span>
                    <textarea name="gallery_urls" rows="2" placeholder="assets/images/rooms/deluxe-2.jpg&#10;https://..." style="width: 100%;"></textarea>
                </label>
            </div>
        </div>

        <div class="wide" style="border: 1px solid var(--line); border-radius: 8px; padding: 18px; background: #fafafa; margin-bottom: 12px;">
            <span style="font-weight: 700; font-size: 13px; display: block; margin-bottom: 10px;">Tiện ích của hạng phòng</span>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px;">
                <?php
                $selectedSet = array_flip(array_map('intval', $selectedAmenityIds ?? []));
                foreach (($allAmenities ?? []) as $am):
                    $checked = isset($selectedSet[(int)$am['id']]);
                ?>
                    <label style="display: flex; align-items: flex-start; gap: 8px; padding: 10px; border: 1px solid var(--line); border-radius: 6px; background: #fff; cursor: pointer;">
                        <input type="checkbox" name="amenity_ids[]" value="<?= (int)$am['id'] ?>" <?= $checked ? 'checked' : '' ?> style="margin-top: 2px;">
                        <div>
                            <strong style="display: block; font-size: 13px;"><?= htmlspecialchars((string)$am['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($am['description'])): ?>
                                <small style="color: var(--muted); font-size: 11px;"><?= htmlspecialchars((string)$am['description'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <label class="wide">
            <span>Mô tả chi tiết hạng phòng</span>
            <textarea name="description" rows="4" placeholder="Mô tả phong cách kiến trúc, không gian phòng, tầm nhìn và các tiện ích nổi bật..."><?= $v('description') ?></textarea>
        </label>
    </div>

    <div class="form-footer">
        <a class="btn-reset" href="<?= BASE_URL ?>/admin/room-types">Hủy bỏ</a>
        <button class="btn-primary" type="submit"><?= $roomType ? 'Lưu thay đổi hạng phòng' : 'Tạo hạng phòng mới' ?></button>
    </div>
</form>
