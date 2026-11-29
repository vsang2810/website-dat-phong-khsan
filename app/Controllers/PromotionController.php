<?php
declare(strict_types=1);

final class PromotionController extends Controller
{
    private Promotion $promotionModel;

    public function __construct()
    {
        $this->promotionModel = new Promotion();
    }

    public function index(): void
    {
        Auth::requireAdmin();

        $keyword = trim((string)$this->requestValue('q', ''));
        $status = (string)$this->requestValue('status', '');
        if (!in_array($status, ['', 'active', 'inactive'], true)) {
            $status = '';
        }

        $promotions = $this->promotionModel->allForAdmin($keyword, $status);
        $this->view('admin/promotions/index', [
            'title' => 'Quản lý khuyến mãi',
            'activeMenu' => 'promotions',
            'promotions' => $promotions,
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();
        $this->view('admin/promotions/form', [
            'title' => 'Thêm mã khuyến mãi',
            'activeMenu' => 'promotions',
            'promotion' => null,
            'formAction' => BASE_URL . '/admin/promotions/store',
        ]);
    }

    public function edit(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_GET['id'] ?? 0));
        $promotion = $this->promotionModel->find($id);

        if (!$promotion) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy mã khuyến mãi']);
            return;
        }

        $this->view('admin/promotions/form', [
            'title' => 'Cập nhật mã khuyến mãi',
            'activeMenu' => 'promotions',
            'promotion' => $promotion,
            'formAction' => BASE_URL . '/admin/promotions/update',
        ]);
    }

    public function store(): void
    {
        $this->persist(null);
    }

    public function update(): void
    {
        $this->persist(max(0, (int)($_POST['id'] ?? 0)));
    }

    private function persist(?int $id): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/promotions');
        }

        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $discountType = (string)($_POST['discount_type'] ?? 'percentage');
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $minOrderValue = (float)($_POST['min_order_value'] ?? 0);
        $maxDiscountInput = trim((string)($_POST['max_discount'] ?? ''));
        $usageLimitInput = trim((string)($_POST['usage_limit'] ?? ''));
        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $endDate = trim((string)($_POST['end_date'] ?? ''));
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true)
            ? (string)$_POST['status']
            : 'active';

        $maxDiscount = $maxDiscountInput === '' ? null : (float)$maxDiscountInput;
        $usageLimit = $usageLimitInput === '' ? null : (int)$usageLimitInput;
        $redirectBack = $id ? '/admin/promotions/edit?id=' . $id : '/admin/promotions/create';

        $existingPromotion = $id ? $this->promotionModel->find($id) : null;
        if ($id && !$existingPromotion) {
            $_SESSION['flash_error'] = 'Không tìm thấy mã khuyến mãi cần cập nhật.';
            $this->redirect('/admin/promotions');
        }

        $startTimestamp = strtotime($startDate);
        $endTimestamp = strtotime($endDate);
        $valid = preg_match('/^[A-Z0-9_-]{3,50}$/', $code)
            && $name !== ''
            && in_array($discountType, ['percentage', 'fixed'], true)
            && $discountValue > 0
            && ($discountType !== 'percentage' || $discountValue <= 100)
            && $minOrderValue >= 0
            && ($maxDiscount === null || $maxDiscount > 0)
            && ($usageLimit === null || $usageLimit > 0)
            && ($usageLimit === null || !$existingPromotion || $usageLimit >= (int)$existingPromotion['used_count'])
            && $startTimestamp !== false
            && $endTimestamp !== false
            && $endTimestamp > $startTimestamp;

        if (!$valid) {
            $_SESSION['flash_error'] = 'Vui lòng kiểm tra mã, mức giảm, điều kiện áp dụng và thời gian khuyến mãi.';
            $this->redirect($redirectBack);
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'description' => $description,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'min_order_value' => $minOrderValue,
            'max_discount' => $maxDiscount,
            'usage_limit' => $usageLimit,
            'start_date' => date('Y-m-d H:i:s', $startTimestamp),
            'end_date' => date('Y-m-d H:i:s', $endTimestamp),
            'status' => $status,
        ];

        try {
            $this->promotionModel->save($data, $id);
            $_SESSION['flash_success'] = $id
                ? 'Đã cập nhật mã khuyến mãi thành công.'
                : 'Đã tạo mã khuyến mãi thành công.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $_SESSION['flash_error'] = str_contains($e->getMessage(), 'Duplicate')
                ? 'Mã khuyến mãi đã tồn tại. Vui lòng dùng mã khác.'
                : 'Không thể lưu mã khuyến mãi. Vui lòng kiểm tra dữ liệu.';
        }

        $this->redirect('/admin/promotions');
    }

    public function toggle(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/promotions');
        }

        $this->promotionModel->toggleStatus(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã cập nhật trạng thái mã khuyến mãi.';
        $this->redirect('/admin/promotions');
    }
}
