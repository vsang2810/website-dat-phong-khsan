<div class="page-heading">
    <div>
        <span class="eyebrow">Chính sách giá động</span>
        <h1>Giá mùa cao điểm &amp; Cuối tuần</h1>
        <p class="muted">Cấu hình phụ thu theo mùa cao điểm (lễ, Tết, mùa hè). Phụ thu cuối tuần (T6–CN) được cấu hình theo từng hạng phòng.</p>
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
            <span class="eyebrow">Thêm mùa cao điểm</span>
            <h2>Tạo khung thời gian tăng giá</h2>
        </div>
    </div>
    <form method="post" action="<?= BASE_URL ?>/admin/pricing/store" class="form-grid" style="align-items: end;">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
        <label>
            <span>Tên mùa cao điểm *</span>
            <input required name="name" maxlength="150" placeholder="Ví dụ: Tết Nguyên Đán 2027">
        </label>
        <label>
            <span>Từ ngày *</span>
            <input required type="date" name="start_date">
        </label>
        <label>
            <span>Đến ngày *</span>
            <input required type="date" name="end_date">
        </label>
        <label>
            <span>Phụ thu (%) *</span>
            <input required type="number" name="surcharge_percent" min="0" max="200" step="1" value="25">
        </label>
        <div>
            <button type="submit" class="btn-primary">Thêm quy tắc</button>
        </div>
    </form>
</div>

<div class="panel" style="margin-bottom: 20px;">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Quy tắc đang quản lý</span>
            <h2>Danh sách mùa cao điểm</h2>
        </div>
        <span class="subtle-tag"><?= count($rules) ?> quy tắc</span>
    </div>
    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>Tên mùa cao điểm</th>
                <th>Thời gian áp dụng</th>
                <th>Phụ thu</th>
                <th>Trạng thái</th>
                <th style="text-align: right;">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($rules)): ?>
                <tr><td colspan="5" class="empty-state">Chưa có quy tắc mùa cao điểm nào.</td></tr>
            <?php else: ?>
                <?php foreach ($rules as $rule): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($rule['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td class="tabular-nums"><?= date('d/m/Y', strtotime($rule['start_date'])) ?> – <?= date('d/m/Y', strtotime($rule['end_date'])) ?></td>
                        <td class="tabular-nums"><strong>+<?= rtrim(rtrim(number_format((float)$rule['surcharge_percent'], 2, '.', ''), '0'), '.') ?>%</strong></td>
                        <td>
                            <?php if ($rule['status'] === 'active'): ?>
                                <span class="badge-success">Đang áp dụng</span>
                            <?php else: ?>
                                <span class="badge-danger">Tạm tắt</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div class="row-actions" style="justify-content: flex-end;">
                                <form method="post" action="<?= BASE_URL ?>/admin/pricing/toggle" style="margin: 0;">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$rule['id'] ?>">
                                    <button type="submit" class="btn-reset" style="padding: 6px 10px; font-size: 12px;">
                                        <?= $rule['status'] === 'active' ? 'Tắt' : 'Bật' ?>
                                    </button>
                                </form>
                                <form method="post" action="<?= BASE_URL ?>/admin/pricing/delete" onsubmit="return confirm('Xóa quy tắc mùa cao điểm này?');" style="margin: 0;">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="id" value="<?= (int)$rule['id'] ?>">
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

<div class="panel">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Theo từng hạng phòng</span>
            <h2>Bảng giá Ngày thường (T2–T5) &amp; Cuối tuần (T6–CN)</h2>
        </div>
        <a class="btn-outline-sm" href="<?= BASE_URL ?>/admin/room-types">Chỉnh sửa trong Hạng phòng →</a>
    </div>
    <div class="table-wrap">
        <table class="booking-management-table">
            <thead>
            <tr>
                <th>Hạng phòng</th>
                <th>Giá ngày thường (T2–T5)</th>
                <th>Phụ thu cuối tuần (T6–CN)</th>
                <th>Giá cuối tuần</th>
                <th style="text-align: right;">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($roomTypes as $rt): ?>
                <?php
                    $base = (float)$rt['base_price'];
                    $wkPct = (float)($rt['weekend_surcharge_percent'] ?? 20);
                    $wkPrice = round($base * (1 + $wkPct / 100), 0);
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($rt['name'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td class="tabular-nums"><?= number_format($base, 0, ',', '.') ?> ₫</td>
                    <td class="tabular-nums">+<?= rtrim(rtrim(number_format($wkPct, 2, '.', ''), '0'), '.') ?>%</td>
                    <td class="tabular-nums"><strong><?= number_format($wkPrice, 0, ',', '.') ?> ₫</strong></td>
                    <td style="text-align: right;"><a class="btn-outline-sm" href="<?= BASE_URL ?>/admin/room-types/edit?id=<?= (int)$rt['id'] ?>">Sửa % cuối tuần</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
