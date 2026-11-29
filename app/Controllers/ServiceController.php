<?php
declare(strict_types=1);

final class ServiceController extends Controller
{
    private Service $serviceModel;

    public function __construct()
    {
        $this->serviceModel = new Service();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $keyword = trim((string)$this->requestValue('q', ''));
        $status = trim((string)$this->requestValue('status', ''));

        $services = $this->serviceModel->all($keyword, $status);

        $this->view('admin/services/index', [
            'title' => 'Quản lý dịch vụ gia tăng',
            'activeMenu' => 'services',
            'services' => $services,
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    public function create(): void
    {
        Auth::requireAdmin();
        $this->view('admin/services/form', [
            'title' => 'Thêm dịch vụ mới',
            'activeMenu' => 'services',
            'service' => null,
            'formAction' => BASE_URL . '/admin/services/store',
        ]);
    }

    public function edit(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_GET['id'] ?? 0));
        $service = $this->serviceModel->findAny($id);

        if (!$service) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy dịch vụ']);
            return;
        }

        $this->view('admin/services/form', [
            'title' => 'Cập nhật dịch vụ',
            'activeMenu' => 'services',
            'service' => $service,
            'formAction' => BASE_URL . '/admin/services/update',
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
            $this->redirect('/admin/services');
        }

        $image = trim((string)($_POST['image'] ?? ''));
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['image_file']['tmp_name'];
            $origName = $_FILES['image_file']['name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (in_array($ext, $allowed, true)) {
                $targetDir = BASE_PATH . '/public/assets/images/services';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }
                $safeName = 'service_' . ($id ?: time()) . '_' . uniqid() . '.' . $ext;
                if (move_uploaded_file($tmpName, $targetDir . '/' . $safeName)) {
                    $image = 'assets/images/services/' . $safeName;
                }
            }
        }

        $data = [
            'name' => trim((string)($_POST['name'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'price' => (float)($_POST['price'] ?? 0),
            'image' => $image,
            'status' => in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active',
        ];

        if ($data['name'] === '' || $data['price'] < 0) {
            $_SESSION['flash_error'] = 'Vui lòng nhập tên dịch vụ và đơn giá hợp lệ.';
            $this->redirect($id ? '/admin/services/edit?id=' . $id : '/admin/services/create');
        }

        try {
            $this->serviceModel->save($data, $id);
            $_SESSION['flash_success'] = $id ? 'Đã cập nhật dịch vụ thành công.' : 'Đã thêm dịch vụ mới thành công.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $_SESSION['flash_error'] = 'Không thể lưu dịch vụ. Vui lòng thử lại.';
        }

        $this->redirect('/admin/services');
    }

    public function toggle(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/services');
        }

        $this->serviceModel->toggleStatus(max(0, (int)($_POST['id'] ?? 0)));
        $_SESSION['flash_success'] = 'Đã cập nhật trạng thái dịch vụ.';
        $this->redirect('/admin/services');
    }
}
