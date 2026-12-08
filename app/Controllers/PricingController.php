<?php
declare(strict_types=1);

final class PricingController extends Controller
{
    private RoomType $roomTypeModel;

    public function __construct()
    {
        $this->roomTypeModel = new RoomType();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $rules = $this->roomTypeModel->getAllSeasonalRules();
        $roomTypes = $this->roomTypeModel->all();

        $this->view('admin/pricing/index', [
            'title' => 'Giá mùa cao điểm & Cuối tuần',
            'activeMenu' => 'pricing',
            'rules' => $rules,
            'roomTypes' => $roomTypes,
        ]);
    }

    public function store(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/pricing');
        }

        $name = trim((string)($_POST['name'] ?? ''));
        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $endDate = trim((string)($_POST['end_date'] ?? ''));
        $surcharge = (float)($_POST['surcharge_percent'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';

        if ($name === '' || !$this->isValidDate($startDate) || !$this->isValidDate($endDate) || $endDate < $startDate || $surcharge < 0 || $surcharge > 200) {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên mùa, ngày bắt đầu/kết thúc hợp lệ và % phụ thu (0–200%).';
            $this->redirect('/admin/pricing');
        }

        $id = max(0, (int)($_POST['id'] ?? 0)) ?: null;
        $this->roomTypeModel->saveSeasonalRule([
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'surcharge_percent' => $surcharge,
            'status' => $status,
        ], $id);

        $_SESSION['flash_success'] = $id ? 'Đã cập nhật quy tắc mùa cao điểm.' : 'Đã thêm mùa cao điểm mới.';
        $this->redirect('/admin/pricing');
    }

    public function toggle(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/pricing');
        }
        $this->roomTypeModel->toggleSeasonalRule(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã cập nhật trạng thái quy tắc giá.';
        $this->redirect('/admin/pricing');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/pricing');
        }
        $this->roomTypeModel->deleteSeasonalRule(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã xóa quy tắc mùa cao điểm.';
        $this->redirect('/admin/pricing');
    }
}
