<?php
declare(strict_types=1);

final class BookingController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();

        $filters = [
            'q' => trim((string)$this->requestValue('q', '')),
            'status' => (string)$this->requestValue('status', ''),
            'method' => (string)$this->requestValue('method', ''),
            'from' => (string)$this->requestValue('from', ''),
            'to' => (string)$this->requestValue('to', ''),
        ];

        if (!in_array($filters['status'], ['pending_payment', 'pending_hotel_payment', 'confirmed', 'checked_in', 'completed', 'cancelled'], true)) {
            $filters['status'] = '';
        }
        if (!in_array($filters['method'], ['online', 'pay_at_hotel'], true)) {
            $filters['method'] = '';
        }
        foreach (['from', 'to'] as $key) {
            if ($filters[$key] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$key])) {
                $filters[$key] = '';
            }
        }

        $page = max(1, (int)$this->requestValue('page', 1));
        $result = (new Booking())->paginate($filters, $page);

        $this->view('admin/bookings/index', [
            'title' => 'Quản lý đặt phòng',
            'activeMenu' => 'bookings',
            'filters' => $filters,
            'result' => $result,
        ]);
    }

    public function show(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_GET['id'] ?? 0));
        $booking = (new Booking())->find($id);

        if (!$booking) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy đơn']);
            return;
        }

        $this->view('admin/bookings/show', [
            'title' => 'Chi tiết đặt phòng',
            'activeMenu' => 'bookings',
            'booking' => $booking,
        ]);
    }

    public function update(): void
    {
        Auth::requireAdmin();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/bookings');
        }

        $id = max(0, (int)($_POST['booking_id'] ?? 0));
        try {
            (new Booking())->updateWorkflow($id, (string)($_POST['action'] ?? ''), (int)(Auth::adminId() ?? 0), (string)($_POST['actual_time'] ?? ''));
            $_SESSION['flash_success'] = 'Đã cập nhật trạng thái đơn đặt phòng.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Không thể cập nhật đơn. Hãy kiểm tra cấu hình database.';
            if (!$e instanceof RuntimeException) {
                error_log($e->getMessage());
            }
        }

        $this->redirect('/admin/bookings/show?id=' . $id);
    }

    public function addCharge(): void
    {
        Auth::requireAdmin();
        $id = max(0, (int)($_POST['booking_id'] ?? 0));
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/admin/bookings/show?id=' . $id);
        }

        $chargeType = trim((string)($_POST['charge_type'] ?? 'in_room_service'));
        $description = trim((string)($_POST['description'] ?? ''));
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $unitPrice = (float)($_POST['unit_price'] ?? 0);

        try {
            (new Booking())->addIncidentalCharge(
                $id,
                $chargeType,
                $description,
                $quantity,
                $unitPrice,
                (int)(Auth::adminId() ?? 0)
            );
            $_SESSION['flash_success'] = 'Đã ghi nhận khoản phát sinh trong phòng (sẽ thu khi Check-out).';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e instanceof RuntimeException ? $e->getMessage() : 'Không thể thêm khoản phát sinh.';
        }

        $this->redirect('/admin/bookings/show?id=' . $id);
    }
}
