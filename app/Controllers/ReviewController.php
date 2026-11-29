<?php
declare(strict_types=1);

final class ReviewController extends Controller
{
    private Review $reviewModel;

    public function __construct()
    {
        $this->reviewModel = new Review();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $keyword = trim((string)$this->requestValue('q', ''));
        $status = trim((string)$this->requestValue('status', ''));

        $summary = $this->reviewModel->getSummary();
        $reviews = $this->reviewModel->all($keyword, $status);

        $this->view('admin/reviews/index', [
            'title' => 'Quản lý đánh giá phòng',
            'activeMenu' => 'reviews',
            'summary' => $summary,
            'reviews' => $reviews,
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    public function status(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/reviews');
        }

        $id = max(0, (int)($_POST['id'] ?? 0));
        $status = trim((string)($_POST['status'] ?? ''));

        try {
            $this->reviewModel->updateStatus($id, $status);
            $labels = [
                'approved' => 'Đã duyệt hiển thị đánh giá lên website.',
                'hidden' => 'Đã ẩn đánh giá khỏi website.',
                'pending' => 'Đã chuyển đánh giá về trạng thái chờ duyệt.',
            ];
            $_SESSION['flash_success'] = $labels[$status] ?? 'Đã cập nhật trạng thái đánh giá.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/admin/reviews');
    }

    public function delete(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/reviews');
        }

        $id = max(0, (int)($_POST['id'] ?? 0));
        if ($id > 0) {
            $this->reviewModel->delete($id);
            $_SESSION['flash_success'] = 'Đã xóa đánh giá vĩnh viễn.';
        }

        $this->redirect('/admin/reviews');
    }
}
