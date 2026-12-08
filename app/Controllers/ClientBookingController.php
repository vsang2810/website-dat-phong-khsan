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
        $roomQuantity = max(1, min(5, (int)$this->requestValue('room_quantity', 1)));

        $inDate = new DateTimeImmutable($checkIn);
        $outDate = new DateTimeImmutable($checkOut);
        $diff = $inDate->diff($outDate);
        $nights = max(1, (int)$diff->days);

        $availableCount = $this->roomTypeModel->checkAvailableRoomsCount($roomTypeId, $checkIn, $checkOut);
        $availableFloors = $this->roomTypeModel->getAvailableFloors($roomTypeId, $checkIn, $checkOut);
        $stayPricing = $this->roomTypeModel->calculateStayPricing($roomTypeId, $checkIn, $checkOut, $roomQuantity);
        $services = $this->serviceModel->allActive();
        $promotions = $this->promotionModel->allActive();

        $currentUser = Auth::user();
        $loyaltyTier = $currentUser ? (new Customer())->getLoyaltyTier((int)$currentUser['id']) : null;
        $sepay = require BASE_PATH . '/config/sepay.php';

        $this->view('client/booking/index', [
            'title' => 'Đặt phòng - ' . $room['name'],
            'room' => $room,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'guests' => $guests,
            'adults' => $adults,
            'children' => $children,
            'roomQuantity' => $roomQuantity,
            'nights' => $nights,
            'stayPricing' => $stayPricing,
            'availableCount' => $availableCount,
            'services' => $services,
            'promotions' => $promotions,
            'currentUser' => $currentUser,
            'loyaltyTier' => $loyaltyTier,
            'sepay' => $sepay,
            'activeNav' => 'rooms',
        ], 'client');
    }

    public function group(): void
    {
        [$checkIn, $checkOut] = $this->resolveBookingDates(
            (string)$this->requestValue('check_in', ''),
            (string)$this->requestValue('check_out', '')
        );
        $preselectedRoomTypeId = max(0, (int)$this->requestValue('room_type_id', 0));
        $adults = max(1, min(255, (int)$this->requestValue('adults', 6)));
        $children = max(0, min(254, (int)$this->requestValue('children', 0)));

        $inDate = new DateTimeImmutable($checkIn);
        $outDate = new DateTimeImmutable($checkOut);
        $nights = max(1, (int)$inDate->diff($outDate)->days);

        $roomTypes = $this->roomTypeModel->getActiveList([
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
        $services = $this->serviceModel->allActive();
        $promotions = $this->promotionModel->allActive();
        $currentUser = Auth::user();
        $loyaltyTier = $currentUser ? (new Customer())->getLoyaltyTier((int)$currentUser['id']) : null;
        $sepay = require BASE_PATH . '/config/sepay.php';

        $this->view('client/booking/group', [
            'title' => 'Đặt phòng theo đoàn số lượng lớn - LOTTE HOTEL HANOI',
            'roomTypes' => $roomTypes,
            'preselectedRoomTypeId' => $preselectedRoomTypeId,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'adults' => $adults,
            'children' => $children,
            'nights' => $nights,
            'services' => $services,
            'promotions' => $promotions,
            'currentUser' => $currentUser,
            'loyaltyTier' => $loyaltyTier,
            'sepay' => $sepay,
            'activeNav' => 'group-booking',
        ], 'client');
    }

    public function groupAvailability(): void
    {
        $checkIn = trim((string)($_GET['check_in'] ?? ''));
        $checkOut = trim((string)($_GET['check_out'] ?? ''));

        if (!$this->isValidDate($checkIn) || !$this->isValidDate($checkOut)
            || $checkIn < date('Y-m-d') || $checkOut <= $checkIn) {
            $this->json(['success' => false, 'message' => 'Ngày nhận và ngày trả phòng không hợp lệ.'], 400);
        }

        $roomTypes = $this->roomTypeModel->getActiveList([
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
        $availableByType = [];
        foreach ($roomTypes as $rt) {
            $availableByType[(string)$rt['id']] = (int)($rt['available_count'] ?? 0);
        }

        $this->json([
            'success' => true,
            'available_by_type' => $availableByType,
        ]);
    }

    public function store(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            $this->redirect('/rooms');
        }

        $roomTypeId = (int)($_POST['room_type_id'] ?? 0);
        $roomQuantity = max(1, min(5, (int)($_POST['room_quantity'] ?? 1)));
        $checkIn = trim((string)($_POST['check_in'] ?? ''));
        $checkOut = trim((string)($_POST['check_out'] ?? ''));

        if ($roomTypeId <= 0 || empty($checkIn) || empty($checkOut)) {
            $_SESSION['flash_error'] = 'Thông tin thời gian hoặc loại phòng không hợp lệ.';
            $this->redirect('/rooms');
        }

        $backUrl = '/booking?room_type_id=' . $roomTypeId . '&check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut);
        $payload = $this->validateCommonBookingPost($checkIn, $checkOut, 20, $backUrl, [
            $roomQuantity > 1 ? ('Số lượng: ' . $roomQuantity . ' phòng') : '',
        ]);
        $payload['room_type_id'] = $roomTypeId;
        $payload['room_quantity'] = $roomQuantity;

        try {
            $result = $this->bookingModel->createCustomerBooking($payload);
            $this->redirectAfterBookingCreated($result, $payload['payment_method']);
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect($backUrl);
        }
    }

    public function storeGroup(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            $this->redirect('/booking/group');
        }

        $checkIn = trim((string)($_POST['check_in'] ?? ''));
        $checkOut = trim((string)($_POST['check_out'] ?? ''));
        $groupName = trim((string)($_POST['group_name'] ?? ''));
        $rawQuantities = is_array($_POST['room_quantities'] ?? null) ? $_POST['room_quantities'] : [];
        $roomQuantities = [];
        $totalRooms = 0;

        foreach ($rawQuantities as $rtId => $qty) {
            $id = (int)$rtId;
            $count = (int)$qty;
            if ($id > 0 && $count > 0) {
                $roomQuantities[$id] = $count;
                $totalRooms += $count;
            }
        }

        $backUrl = '/booking/group?check_in=' . urlencode($checkIn) . '&check_out=' . urlencode($checkOut);
        if (empty($checkIn) || empty($checkOut) || $totalRooms < 1) {
            $_SESSION['flash_error'] = 'Vui lòng chọn ngày lưu trú và ít nhất 1 phòng cho đơn đặt phòng đoàn.';
            $this->redirect($backUrl);
        }

        $extraNotes = ['Đặt phòng đoàn (' . $totalRooms . ' phòng)'];
        if ($groupName !== '') {
            $extraNotes[] = 'Đoàn / Công ty: ' . $groupName;
        }

        $payload = $this->validateCommonBookingPost($checkIn, $checkOut, 255, $backUrl, $extraNotes);
        $payload['room_quantities'] = $roomQuantities;

        try {
            $result = $this->bookingModel->createGroupBooking($payload);
            $this->redirectAfterBookingCreated($result, $payload['payment_method']);
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect($backUrl);
        }
    }

    private function resolveBookingDates(string $rawIn, string $rawOut): array
    {
        $checkIn = trim($rawIn) !== '' ? trim($rawIn) : date('Y-m-d', strtotime('+1 day'));
        $checkOut = trim($rawOut) !== '' ? trim($rawOut) : date('Y-m-d', strtotime('+2 days'));
        if (!$this->isValidDate($checkIn) || $checkIn < date('Y-m-d')) {
            $checkIn = date('Y-m-d', strtotime('+1 day'));
        }
        if (!$this->isValidDate($checkOut) || $checkOut <= $checkIn) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }
        return [$checkIn, $checkOut];
    }

    private function validateCommonBookingPost(
        string $checkIn,
        string $checkOut,
        int $maxGuestsLimit,
        string $backUrl,
        array $prefixMetaNotes = []
    ): array {
        if (!$this->isValidDate($checkIn) || !$this->isValidDate($checkOut)
            || $checkIn < date('Y-m-d') || strtotime($checkOut) <= strtotime($checkIn)) {
            $_SESSION['flash_error'] = 'Ngày trả phòng phải sau ngày nhận phòng ít nhất 1 đêm và không ở quá khứ.';
            $this->redirect($backUrl);
        }

        $ratePlan = ($_POST['rate_plan'] ?? 'flexible') === 'non_refundable' ? 'non_refundable' : 'flexible';
        $totalAdults = max(1, (int)($_POST['total_adults'] ?? 1));
        $totalChildren = max(0, (int)($_POST['total_children'] ?? 0));
        $totalGuests = $totalAdults + $totalChildren;
        $childrenAges = is_array($_POST['children_ages'] ?? null)
            ? implode(',', array_map(static fn($age): string => trim((string)$age), $_POST['children_ages']))
            : '';
        $guestName = trim((string)($_POST['guest_name'] ?? ''));
        $guestEmail = trim((string)($_POST['guest_email'] ?? ''));
        $guestPhone = trim((string)($_POST['guest_phone'] ?? ''));
        $checkInTime = trim((string)($_POST['check_in_time'] ?? ''));
        $checkOutTime = trim((string)($_POST['check_out_time'] ?? ''));
        $specialRequest = trim((string)($_POST['special_request'] ?? ''));

        if ($totalAdults < 1 || $totalChildren < 0 || $totalGuests > $maxGuestsLimit) {
            $_SESSION['flash_error'] = 'Số lượng người lớn và trẻ em không hợp lệ (tối đa ' . $maxGuestsLimit . ' khách).';
            $this->redirect($backUrl);
        }

        if (mb_strlen($guestName) < 2 || mb_strlen($guestName) > 150
            || !filter_var($guestEmail, FILTER_VALIDATE_EMAIL)
            || mb_strlen($guestEmail) > 150
            || !preg_match('/^[0-9+\s().-]{8,20}$/', $guestPhone)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập họ tên, email và số điện thoại hợp lệ.';
            $this->redirect($backUrl);
        }

        $metaNotes = array_values(array_filter($prefixMetaNotes, static fn(string $n): bool => $n !== ''));
        if ($checkInTime !== '' || $checkOutTime !== '') {
            $metaNotes[] = 'Check-in dự kiến: ' . ($checkInTime !== '' ? $checkInTime : '14:00')
                . ' | Check-out dự kiến: ' . ($checkOutTime !== '' ? $checkOutTime : '12:00');
        }
        $metaNotes[] = $ratePlan === 'non_refundable'
            ? 'Gói không hoàn hủy (-5%)'
            : 'Gói linh hoạt: Miễn phí hủy trước ngày nhận phòng';
        if ($metaNotes) {
            $scheduleNote = implode(' | ', $metaNotes);
            $specialRequest = $specialRequest !== ''
                ? ($scheduleNote . "\n" . $specialRequest)
                : $scheduleNote;
        }

        $services = [];
        if (!empty($_POST['services']) && is_array($_POST['services'])) {
            foreach ($_POST['services'] as $srvId => $val) {
                if ($val) {
                    $services[(int)$srvId] = max(1, (int)($_POST['service_qty'][$srvId] ?? 1));
                }
            }
        }

        return [
            'rate_plan' => $ratePlan,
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
            'payment_method' => trim((string)($_POST['payment_method'] ?? 'pay_at_hotel')),
            'online_pay_mode' => ($_POST['online_pay_mode'] ?? 'deposit') === 'full' ? 'full' : 'deposit',
            'promotion_code' => trim((string)($_POST['promotion_code'] ?? '')),
            'services' => $services,
            'user_id' => Auth::id(),
        ];
    }

    private function redirectAfterBookingCreated(array $result, string $paymentMethod): never
    {
        if ($paymentMethod === 'pay_at_hotel') {
            $_SESSION['flash_warning'] = 'Đơn thanh toán tại quầy cần đặt cọc 30% qua SePay trong vòng 24 giờ để giữ phòng (nếu quá 24 giờ chưa cọc, hệ thống sẽ tự động hủy phòng).';
        }
        $this->redirect('/booking/pay?code=' . urlencode($result['booking_code']));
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

        if (!in_array($booking['payment_method'], ['online', 'pay_at_hotel'], true)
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

        $latestPayment = $booking['payments'][0] ?? null;

        $this->view('client/booking/pay', [
            'title' => 'Thanh toán cọc SePay - ' . $booking['booking_code'],
            'booking' => $booking,
            'latestPayment' => $latestPayment,
            'sepay' => $sepay,
            'depositAmount' => $depositAmount,
            'qrUrl' => $qrUrl,
            'activeNav' => 'lookup',
        ], 'client');
    }

    public function uploadProof(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            $this->redirect('/');
        }

        $code = trim((string)($_POST['booking_code'] ?? ''));
        if ($code === '') {
            $_SESSION['flash_error'] = 'Thiếu mã đơn đặt phòng.';
            $this->redirect('/');
        }

        $booking = $this->bookingModel->findByCode($code);
        if (!$booking) {
            $_SESSION['flash_error'] = 'Không tìm thấy đơn đặt phòng.';
            $this->redirect('/booking/lookup');
        }

        $redirectUrl = '/booking/pay?code=' . urlencode($booking['booking_code']);
        if (!in_array($booking['payment_method'], ['online', 'pay_at_hotel'], true) || $booking['booking_status'] === 'cancelled') {
            $_SESSION['flash_error'] = 'Đơn đặt phòng này không ở trạng thái hỗ trợ tải ảnh chuyển khoản.';
            $this->redirect('/booking/lookup?code=' . urlencode($booking['booking_code']));
        }

        if (empty($_FILES['proof_image']) || !is_array($_FILES['proof_image'])) {
            $_SESSION['flash_error'] = 'Vui lòng chọn ảnh xác nhận chuyển khoản.';
            $this->redirect($redirectUrl);
        }

        $file = $_FILES['proof_image'];
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $msg = $error === UPLOAD_ERR_NO_FILE
                ? 'Vui lòng chọn tệp ảnh biên lai chuyển khoản.'
                : 'Không thể tải tệp lên (mã lỗi ' . $error . '). Vui lòng thử lại.';
            $_SESSION['flash_error'] = $msg;
            $this->redirect($redirectUrl);
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 5 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'Dung lượng ảnh biên lai tối đa 5MB.';
            $this->redirect($redirectUrl);
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $_SESSION['flash_error'] = 'Tệp tải lên không hợp lệ.';
            $this->redirect($redirectUrl);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $mimeExtMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($mimeExtMap[$mime])) {
            $_SESSION['flash_error'] = 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.';
            $this->redirect($redirectUrl);
        }

        $ext = $mimeExtMap[$mime];
        $uploadDir = BASE_PATH . '/public/uploads/payment-proofs';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            $_SESSION['flash_error'] = 'Không thể khởi tạo thư mục lưu ảnh biên lai.';
            $this->redirect($redirectUrl);
        }

        $safeCode = preg_replace('/[^A-Z0-9_-]/', '', strtoupper($booking['booking_code']));
        $filename = $safeCode . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $targetPath)) {
            $_SESSION['flash_error'] = 'Lưu ảnh biên lai thất bại. Vui lòng thử lại.';
            $this->redirect($redirectUrl);
        }

        $relativePath = 'uploads/payment-proofs/' . $filename;
        $customerNote = trim((string)($_POST['customer_note'] ?? ''));

        try {
            $saved = $this->bookingModel->savePaymentProof($booking['booking_code'], $relativePath, $customerNote);
            if ($saved) {
                $_SESSION['flash_success'] = 'Đã tải lên ảnh xác nhận chuyển khoản thành công. Hệ thống vẫn tiếp tục tự động đối soát SePay và bộ phận kế toán có thể kiểm tra ngay.';
            } else {
                $_SESSION['flash_error'] = 'Không thể lưu thông tin ảnh biên lai cho đơn đặt phòng.';
            }
        } catch (Throwable $e) {
            error_log('Upload payment proof error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Đã xảy ra lỗi khi lưu ảnh biên lai.';
        }

        $this->redirect($redirectUrl);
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

        $sepay = require BASE_PATH . '/config/sepay.php';
        $apiConfigured = trim((string)($sepay['api_token'] ?? '')) !== '';

        $isPaid = in_array($booking['payment_status'], ['partially_paid', 'paid'], true)
            || in_array($booking['booking_status'], ['confirmed', 'checked_in', 'completed'], true);

        // Optional active check via SePay User API when running locally without public webhook
        if (!$isPaid && in_array($booking['booking_status'], ['pending_payment', 'pending_hotel_payment'], true)) {
            if ($apiConfigured) {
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
            'sepay_api_configured' => $apiConfigured,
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

        $raw = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 8,
                    CURLOPT_HTTPHEADER => [
                        'Authorization: Bearer ' . $token,
                        'Accept: application/json',
                    ],
                ]);
                $resp = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr = curl_error($ch);
                curl_close($ch);

                if (is_string($resp) && $httpCode >= 200 && $httpCode < 300) {
                    $raw = $resp;
                } else {
                    error_log('SePay API sync failed (HTTP ' . $httpCode . '): ' . $curlErr);
                }
            }
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => "Authorization: Bearer {$token}\r\nAccept: application/json\r\n",
                    'timeout' => 8,
                ],
            ]);
            $raw = @file_get_contents($url, false, $ctx);
        }

        if (!is_string($raw) || $raw === '') {
            return;
        }

        $data = json_decode($raw, true);
        $transactions = $data['transactions'] ?? [];
        if (!is_array($transactions)) {
            return;
        }

        $bookingCode = strtoupper((string)$booking['booking_code']);
        $normalizedCode = preg_replace('/[^A-Z0-9]/', '', $bookingCode) ?: $bookingCode;
        $expectedDeposit = (float)$booking['deposit_amount'] > 0
            ? (float)$booking['deposit_amount']
            : (float)$booking['total_amount'];

        foreach ($transactions as $tx) {
            $amountIn = (float)($tx['amount_in'] ?? 0);
            $rawContent = strtoupper((string)($tx['transaction_content'] ?? ''));
            $normalizedContent = preg_replace('/[^A-Z0-9]/', '', $rawContent) ?? '';
            if ($amountIn + 1 >= $expectedDeposit
                && (str_contains($rawContent, $bookingCode) || str_contains($normalizedContent, $normalizedCode))) {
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

    public function invoice(): void
    {
        $code = trim((string)($_GET['code'] ?? ''));
        if ($code === '') {
            $this->redirect('/');
        }

        $booking = $this->bookingModel->findByCode($code);
        if (!$booking) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy hóa đơn'], 'client');
            return;
        }

        $this->view('client/booking/invoice', [
            'title' => 'Hóa đơn điện tử - ' . $booking['booking_code'],
            'booking' => $booking,
        ], 'blank');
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

    public function extend(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect('/booking/lookup');
        }

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $extraNights = (int)($_POST['extra_nights'] ?? 1);
        $code = trim((string)($_POST['code'] ?? ''));
        $contact = trim((string)($_POST['contact'] ?? ''));
        $source = trim((string)($_POST['source'] ?? 'success'));

        $booking = null;
        $userId = null;

        if ($code !== '' && $contact !== '') {
            $booking = $this->bookingModel->findByCodeAndContact($code, $contact);
        } elseif ($code !== '') {
            $booking = $this->bookingModel->findByCode($code);
        } elseif ($bookingId > 0) {
            $booking = $this->bookingModel->find($bookingId);
        }

        if (!$booking || (int)$booking['id'] !== $bookingId) {
            $_SESSION['flash_error'] = 'Không tìm thấy đơn đặt phòng hợp lệ.';
            $this->redirect('/booking/lookup');
        }

        if (Auth::check()) {
            $userId = (int)Auth::id();
            if ((int)$booking['user_id'] !== $userId && !Auth::isAdmin()) {
                $_SESSION['flash_error'] = 'Bạn không có quyền gia hạn đơn đặt phòng này.';
                $this->redirect('/account');
            }
            if (Auth::isAdmin()) {
                $userId = null;
            }
        } else {
            if ($code === '' || $contact === '') {
                $_SESSION['flash_error'] = 'Vui lòng xác thực bằng mã đơn và Email/SĐT.';
                $this->redirect('/booking/lookup');
            }
        }

        try {
            $res = $this->bookingModel->extendStay($bookingId, $extraNights, $userId);
            $_SESSION['flash_success'] = 'Gia hạn lưu trú thành công thêm ' . $res['extra_nights']
                . ' đêm (trả phòng mới: ' . date('d/m/Y', strtotime($res['new_check_out']))
                . ' trước 12:00). Phụ thu thêm: +' . number_format($res['added_amount'], 0, ',', '.') . ' ₫.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        if ($source === 'lookup') {
            $this->redirect('/booking/lookup?code=' . urlencode($booking['booking_code']) . '&contact=' . urlencode($contact !== '' ? $contact : (string)$booking['guest_email']));
        }
        $this->redirect('/booking/success?code=' . urlencode($booking['booking_code']));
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

    public function calculatePrice(): void
    {
        $roomTypeId = (int)($_GET['room_type_id'] ?? 0);
        $checkIn = trim((string)($_GET['check_in'] ?? ''));
        $checkOut = trim((string)($_GET['check_out'] ?? ''));
        $roomQty = max(1, min(5, (int)($_GET['room_quantity'] ?? 1)));

        if ($roomTypeId <= 0 || !$this->isValidDate($checkIn) || !$this->isValidDate($checkOut) || $checkOut <= $checkIn) {
            $this->json(['success' => false], 400);
        }

        $pricing = $this->roomTypeModel->calculateStayPricing($roomTypeId, $checkIn, $checkOut, $roomQty);
        $this->json(['success' => true] + $pricing);
    }
}
