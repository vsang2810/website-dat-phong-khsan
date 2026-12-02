<?php
declare(strict_types=1);

final class ContactController extends Controller
{
    private Chat $chatModel;

    public function __construct()
    {
        $this->chatModel = new Chat();
    }

    public function index(): void
    {
        Auth::requireAdmin();
        $keyword = trim((string)$this->requestValue('q', ''));
        $status = trim((string)$this->requestValue('status', ''));

        $summary = $this->chatModel->getSummary();
        $conversations = $this->chatModel->getConversations($keyword, $status);

        $this->view('admin/contacts/index', [
            'title' => 'Hộp thư liên hệ khách hàng',
            'activeMenu' => 'contacts',
            'summary' => $summary,
            'conversations' => $conversations,
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    public function show(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_GET['id'] ?? 0));
        $conversation = $this->chatModel->findConversation($id, true);

        if (!$conversation) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy tin nhắn liên hệ']);
            return;
        }

        $this->view('admin/contacts/show', [
            'title' => 'Chi tiết liên hệ #' . $id,
            'activeMenu' => 'contacts',
            'conversation' => $conversation,
        ]);
    }

    public function reply(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_POST['id'] ?? 0));
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/contacts/show?id=' . $id);
        }

        $message = trim((string)($_POST['message'] ?? ''));
        if ($id <= 0 || $message === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập nội dung phản hồi.';
            $this->redirect('/admin/contacts/show?id=' . $id);
        }

        try {
            $adminId = (int)(Auth::adminId() ?? 0);
            $this->chatModel->reply($id, $adminId, $message);
            if (!empty($_POST['close_after_reply'])) {
                $this->chatModel->updateStatus($id, 'closed');
            }
            $_SESSION['flash_success'] = 'Đã lưu phản hồi vào lịch sử liên hệ.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $_SESSION['flash_error'] = 'Không thể lưu phản hồi. Vui lòng thử lại.';
        }

        $this->redirect('/admin/contacts/show?id=' . $id);
    }

    public function status(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_POST['id'] ?? 0));
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/contacts');
        }

        $status = trim((string)($_POST['status'] ?? 'closed'));
        try {
            $this->chatModel->updateStatus($id, $status);
            $_SESSION['flash_success'] = $status === 'closed'
                ? 'Đã đánh dấu hội thoại đã xử lý.'
                : 'Đã mở lại hội thoại.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $back = trim((string)($_POST['redirect'] ?? '/admin/contacts'));
        $this->redirect($back !== '' ? $back : '/admin/contacts');
    }
}
