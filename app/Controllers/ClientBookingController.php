<?php
declare(strict_types=1);

final class ClientBookingController extends Controller
{
    private Booking $bookingModel;
    private RoomType $roomTypeModel;
    private Service $serviceModel;
    private Promotion $promotionModel;

    public function __construct()
    {
        $this->bookingModel = new Booking();
        $this->roomTypeModel = new RoomType();
        $this->serviceModel = new Service();
        $this->promotionModel = new Promotion();
    }

    public function index(): void
    {
        $roomTypeId = (int)$this->requestValue('room_type_id', 0);
        if ($roomTypeId <= 0) {
            $this->redirect('/rooms');
        }

        $room = $this->roomTypeModel->findWithDetails($roomTypeId);
        if (!$room) {
            $this->redirect('/rooms');
        }

        $checkIn = trim((string)$this->requestValue('check_in', date('Y-m-d', strtotime('+1 day'))));
        $checkOut = trim((string)$this->requestValue('check_out', date('Y-m-d', strtotime('+2 days'))));
        if (!$this->isValidDate($checkIn) || $checkIn < date('Y-m-d')) {
            $checkIn = date('Y-m-d', strtotime('+1 day'));
        }
        if (!$this->isValidDate($checkOut) || $checkOut <= $checkIn) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }
        $adults = max(1, (int)$this->requestValue('adults', $this->requestValue('guests', 2)));
        $children = max(0, (int)$this->requestValue('children', 0));
        $guests = $adults + $children;

        $inDate = new DateTimeImmutable($checkIn);
        $outDate = new DateTimeImmutable($checkOut);
        $diff = $inDate->diff($outDate);
        $nights = max(1, (int)$diff->days);

        $availableCount = $this->roomTypeModel->checkAvailableRoomsCount($roomTypeId, $checkIn, $checkOut);
        $services = $this->serviceModel->allActive();
        $promotions = $this->promotionModel->allActive();

        $currentUser = Auth::user();
        $sepay = require BASE_PATH . '/config/sepay.php';

        $this->view('client/booking/index', [
            'title' => 'Đặt phòng - ' . $room['name'],
            'room' => $room,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'guests' => $guests,
            'adults' => $adults,
            'children' => $children,
            'nights' => $nights,
            'availableCount' => $availableCount,
            'services' => $services,
            'promotions' => $promotions,
            'currentUser' => $currentUser,
            'sepay' => $sepay,
            'activeNav' => 'rooms',
        ], 'client');
    }

    public function store(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            $this->redirect('/rooms');
        }

        $roomTypeId = (int)($_POST['room_type_id'] ?? 0);
        $checkIn = trim((string)($_POST['check_in'] ?? ''));
        $checkOut = trim((string)($_POST['check_out'] ?? ''));
        $totalAdults = max(1, (int)($_POST['total_adults'] ?? 1));
        $totalChildren = max(0, (int)($_POST['total_children'] ?? 0));
        $totalGuests = $totalAdults + $totalChildren;
        $childrenAges = is_array($_POST['children_ages'] ?? null)
            ? implode(',', array_map(static fn($age): string => trim((string)$age), $_POST['children_ages']))
            : '';
        $guestName = trim((string)($_POST['guest_name'] ?? ''));
        $guestEmail = trim((string)($_POST['guest_email'] ?? ''));
        $guestPhone = trim((string)($_POST['guest_phone'] ?? ''));
        $specialRequest = trim((string)($_POST['special_request'] ?? ''));
        $paymentMethod = trim((string)($_POST['payment_method'] ?? 'pay_at_hotel'));
        $promotionCode = trim((string)($_POST['promotion_code'] ?? ''));

        // Validate
        if ($roomTypeId <= 0 || empty($checkIn) || empty($checkOut)) {
            $_SESSION['flash_error'] = 'Thông tin thời gian hoặc loại phòng không hợp lệ.';
            $this->redirect('/rooms');
        }

        if (strtotime($checkOut) <= strtotime($checkIn)) {
            $_SESSION['flash_error'] = 'Ngày trả phòng phải sau ngày nhận phòng ít nhất 1 đêm.';
            $this->redirect('/booking?room_type_id=' . $roomTypeId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
        }

        if ($totalAdults < 1 || $totalChildren < 0 || $totalGuests > 20) {
            $_SESSION['flash_error'] = 'Số lượng người lớn và trẻ em không hợp lệ.';
            $this->redirect('/booking?room_type_id=' . $roomTypeId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
        }

        if (mb_strlen($guestName) < 2 || mb_strlen($guestName) > 150
            || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)
            || mb_strlen($guestEmail) > 150
            || !preg_match('/^[0-9+\s().-]{8,20}$/', $guestPhone)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập họ tên, email và số điện thoại hợp lệ.';
            $this->redirect('/booking?room_type_id=' . $roomTypeId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
        }

        // Parse services selected
        $services = [];
        if (!empty($_POST['services']) && is_array($_POST['services'])) {
            foreach ($_POST['services'] as $srvId => $val) {
                if ($val) {
                    $qty = max(1, (int)($_POST['service_qty'][$srvId] ?? 1));
                    $services[(int)$srvId] = $qty;
                }
            }
        }

        $userId = Auth::id();

        try {
            $result = $this->bookingModel->createCustomerBooking([
                'room_type_id' => $roomTypeId,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'total_guests' => $totalGuests,
                'total_adults' => $totalAdults,
                'total_children' => $totalChildren,
                'children_ages' => $childrenAges,
                'guest_name' => $guestName,
                'guest_email' => $guestEmail,
                'guest_phone' => $guestPhone,
                'special_request' => $specialRequest,
                'payment_method' => $paymentMethod,
                'promotion_code' => $promotionCode,
                'services' => $services,
                'user_id' => $userId,
            ]);

            if ($paymentMethod === 'online') {
                $this->redirect('/booking/pay?code=' . urlencode($result['booking_code']));
            }

            $_SESSION['flash_success'] = 'Đặt phòng thành công. Mã đơn của bạn là: ' . $result['booking_code'];
            $this->redirect('/booking/success?code=' . urlencode($result['booking_code']));
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/booking?room_type_id=' . $roomTypeId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut));
        }
    }

    public function pay(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '') {
            $this->redirect('/');
        }

        $booking = $this->bookingModel->findByCode($code);
        if (!$booking) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy đơn đặt phòng'], 'client');
            return;
        }

        if ($booking['payment_method'] !== 'online'
            || in_array($booking['booking_status'], ['confirmed', 'checked_in', 'completed'], true)
            || in_array($booking['payment_status'], ['partially_paid', 'paid'], true)) {
            $this->redirect('/booking/success?code=' . urlencode($booking['booking_code']));
        }

        if ($booking['booking_status'] === 'cancelled') {
            $_SESSION['flash_error'] = 'Đơn đặt phòng này đã bị hủy.';
            $this->redirect('/booking/lookup?code=' . urlencode($booking['booking_code']));
        }

        $sepay = require BASE_PATH . '/config/sepay.php';
        $depositAmount = (int)round((float)($booking['deposit_amount'] > 0 ? $booking['deposit_amount'] : $booking['total_amount']));
        $qrUrl = $sepay['qr_base_url'] . '?' . http_build_query([
            'bank' => $sepay['bank'],
            'acc' => $sepay['account_number'],
            'template' => $sepay['template'],
            'amount' => $depositAmount,
            'des' => $booking['booking_code'],
            'showinfo' => 'true',
            'fullacc' => $sepay['fullacc'] ?? 'true',
            'holder' => $sepay['account_name'],
            'store' => $sepay['store'] ?? 'LOTTE HOTEL HANOI',
        ], '', '&', PHP_QUERY_RFC3986);

        $this->view('client/booking/pay', [
            'title' => 'Thanh toán cọc SePay - ' . $booking['booking_code'],
            'booking' => $booking,
            'sepay' => $sepay,
            'depositAmount' => $depositAmount,
            'qrUrl' => $qrUrl,
            'activeNav' => 'lookup',
        ], 'client');
    }

    public function paymentStatus(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '') {
            $this->json(['paid' => false, 'message' => 'Thiếu mã đơn đặt phòng.'], 400);
        }

        $booking = $this->bookingModel->findByCode($code);
        if (!$booking) {
            $this->json(['paid' => false, 'message' => 'Không tìm thấy đơn đặt phòng.'], 404);
        }

        $isPaid = in_array($booking['payment_status'], ['partially_paid', 'paid'], true)
            || in_array($booking['booking_status'], ['confirmed', 'checked_in', 'completed'], true);

        // Optional active check via SePay User API when running locally without public webhook
        if (!$isPaid && $booking['booking_status'] === 'pending_payment' && $booking['payment_method'] === 'online') {
            $sepay = require BASE_PATH . '/config/sepay.php';
            if (!empty($sepay['api_token'])) {
                $this->syncSepayTransactions($booking, $sepay);
                $booking = $this->bookingModel->findByCode($code) ?? $booking;
                $isPaid = in_array($booking['payment_status'], ['partially_paid', 'paid'], true)
                    || in_array($booking['booking_status'], ['confirmed', 'checked_in', 'completed'], true);
            }
        }

        $this->json([
            'paid' => $isPaid,
            'booking_status' => $booking['booking_status'],
            'payment_status' => $booking['payment_status'],
            'redirect_url' => BASE_URL . '/booking/success?code=' . urlencode($booking['booking_code']),
        ]);
    }

    public function sepayWebhook(): void
    {
        $sepay = require BASE_PATH . '/config/sepay.php';
        $expectedKey = trim((string)($sepay['webhook_api_key'] ?? ''));

        if ($expectedKey !== '') {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
            $providedKey = '';
            if (preg_match('/^(?:Apikey|Bearer)\s+(.+)$/i', trim($authHeader), $m)) {
                $providedKey = trim($m[1]);
            }
            if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
                $this->json(['success' => false, 'message' => 'Unauthorized'], 401);
            }
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode((string)$rawBody, true);
        if (!is_array($payload)) {
            $this->json(['success' => false, 'message' => 'Invalid JSON'], 400);
        }

        if (($payload['transferType'] ?? '') !== 'in') {
            $this->json(['success' => true, 'ignored' => true]);
        }

        $accountNumber = preg_replace('/\D+/', '', (string)($payload['accountNumber'] ?? ''));
        $expectedAcc = preg_replace('/\D+/', '', (string)($sepay['account_number'] ?? ''));
        if ($expectedAcc !== '' && $accountNumber !== '' && $accountNumber !== $expectedAcc) {
            $this->json(['success' => true, 'ignored' => 'account_mismatch']);
        }

        $searchText = strtoupper(trim((string)($payload['code'] ?? '') . ' ' . (string)($payload['content'] ?? '') . ' ' . (string)($payload['description'] ?? '')));
        if (!preg_match('/LOTTE\d{10}/', $searchText, $matches)) {
            $this->json(['success' => true, 'ignored' => 'no_booking_code']);
        }

        $bookingCode = $matches[0];
        $amount = (float)($payload['transferAmount'] ?? 0);
        $ref = trim((string)($payload['referenceCode'] ?? $payload['id'] ?? ''));
        $gateway = 'SePay · ' . trim((string)($payload['gateway'] ?? $sepay['bank']));

        try {
            $confirmed = $this->bookingModel->confirmSepayDepositByCode(
                $bookingCode,
                $amount,
                $ref !== '' ? ('SEPAY-' . $ref) : '',
                $gateway
            );
            $this->json(['success' => true, 'confirmed' => $confirmed]);
        } catch (Throwable $e) {
            error_log('SePay webhook error: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Internal error'], 500);
        }
    }

    private function syncSepayTransactions(array $booking, array $sepay): void
    {
        $token = trim((string)($sepay['api_token'] ?? ''));
        if ($token === '') {
            return;
        }

        $url = 'https://my.sepay.vn/userapi/transactions/list?account_number='
            . urlencode((string)$sepay['account_number'])
            . '&limit=20';

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Authorization: Bearer {$token}\r\nAccept: application/json\r\n",
                'timeout' => 5,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        if (!is_string($raw) || $raw === '') {
            return;
        }

        $data = json_decode($raw, true);
        $transactions = $data['transactions'] ?? [];
        if (!is_array($transactions)) {
            return;
        }

        $bookingCode = strtoupper((string)$booking['booking_code']);
        $expectedDeposit = (float)$booking['deposit_amount'] > 0
            ? (float)$booking['deposit_amount']
            : (float)$booking['total_amount'];

        foreach ($transactions as $tx) {
            $amountIn = (float)($tx['amount_in'] ?? 0);
            $content = strtoupper((string)($tx['transaction_content'] ?? ''));
            if ($amountIn + 1 >= $expectedDeposit && str_contains($content, $bookingCode)) {
                $ref = trim((string)($tx['reference_number'] ?? $tx['id'] ?? ''));
                $this->bookingModel->confirmSepayDepositByCode(
                    $bookingCode,
                    $amountIn,
                    $ref !== '' ? ('SEPAY-' . $ref) : '',
                    'SePay · ' . ($sepay['bank'] ?? 'TPBank')
                );
                break;
            }
        }
    }

    public function success(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '') {
            $this->redirect('/');
        }

        $booking = $this->bookingModel->findByCode($code);
        if (!$booking) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy đơn đặt phòng'], 'client');
            return;
        }

        $this->view('client/booking/success', [
            'title' => 'Xác nhận đặt phòng thành công - ' . $booking['booking_code'],
            'booking' => $booking,
            'activeNav' => 'lookup',
        ], 'client');
    }

    public function lookup(): void
    {
        $code = trim((string)$this->requestValue('code', ''));
        $contact = trim((string)$this->requestValue('contact', ''));
        $booking = null;
        $searched = false;

        if ($code !== '' && $contact !== '') {
            $searched = true;
            $booking = $this->bookingModel->findByCodeAndContact($code, $contact);
            if (!$booking) {
                $_SESSION['flash_error'] = 'Không tìm thấy đơn đặt phòng với thông tin đã cung cấp. Vui lòng kiểm tra lại mã đặt phòng và Email/SĐT.';
            }
        }

        $this->view('client/booking/lookup', [
            'title' => 'Tra cứu đơn đặt phòng',
            'code' => $code,
            'contact' => $contact,
            'booking' => $booking,
            'searched' => $searched,
            'activeNav' => 'lookup',
        ], 'client');
    }

    public function cancel(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/account');
        }

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $reason = trim((string)($_POST['reason'] ?? ''));
        $redirectUrl = trim((string)($_POST['redirect'] ?? '/account'));

        if (!Auth::check()) {
            // Cancel via lookup with code and contact verification
            $code = trim((string)($_POST['code'] ?? ''));
            $contact = trim((string)($_POST['contact'] ?? ''));
            $booking = $this->bookingModel->findByCodeAndContact($code, $contact);
            if (!$booking || (int)$booking['id'] !== $bookingId) {
                $_SESSION['flash_error'] = 'Xác thực đơn đặt phòng không hợp lệ.';
                $this->redirect('/booking/lookup');
            }

            try {
                $this->bookingModel->cancelByCustomer($bookingId, (int)$booking['user_id'], $reason);
                $_SESSION['flash_success'] = 'Hủy đơn đặt phòng thành công.';
            } catch (Throwable $e) {
                $_SESSION['flash_error'] = $e->getMessage();
            }
            $this->redirect('/booking/lookup?code=' . urlencode($code) . '&contact=' . urlencode($contact));
        }

        $userId = (int)Auth::id();
        try {
            $this->bookingModel->cancelByCustomer($bookingId, $userId, $reason);
            $_SESSION['flash_success'] = 'Hủy đơn đặt phòng thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect($redirectUrl);
    }

    public function checkPromotion(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $this->json([
                'valid' => false,
                'discount' => 0,
                'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.',
            ], 419);
        }

        $code = trim((string)($_POST['code'] ?? ''));
        $subtotal = (float)($_POST['subtotal'] ?? 0);

        if ($code === '' || $subtotal <= 0) {
            $this->json(['valid' => false, 'discount' => 0, 'message' => 'Vui lòng cung cấp mã hợp lệ và đơn giá.']);
        }

        $promo = $this->promotionModel->findByCode($code);
        if (!$promo) {
            $this->json(['valid' => false, 'discount' => 0, 'message' => 'Mã ưu đãi không tồn tại hoặc đã hết hạn.']);
        }

        $calc = $this->promotionModel->calculateDiscount($promo, $subtotal);
        $this->json($calc);
    }
}
