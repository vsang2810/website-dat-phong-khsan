<?php
declare(strict_types=1);

final class ClientRoomController extends Controller
{
    private RoomType $roomTypeModel;
    private Hotel $hotelModel;
    private Review $reviewModel;
    private Wishlist $wishlistModel;

    public function __construct()
    {
        $this->roomTypeModel = new RoomType();
        $this->hotelModel = new Hotel();
        $this->reviewModel = new Review();
        $this->wishlistModel = new Wishlist();
    }

    public function index(): void
    {
        $filters = [
            'hotel_id' => trim((string)$this->requestValue('hotel_id', '')),
            'guests' => trim((string)$this->requestValue('guests', '')),
            'check_in' => trim((string)$this->requestValue('check_in', '')),
            'check_out' => trim((string)$this->requestValue('check_out', '')),
            'keyword' => trim((string)$this->requestValue('q', '')),
            'min_price' => trim((string)$this->requestValue('min_price', '')),
            'max_price' => trim((string)$this->requestValue('max_price', '')),
            'bed_type' => trim((string)$this->requestValue('bed_type', '')),
            'floor' => trim((string)$this->requestValue('floor', '')),
            'amenity_id' => trim((string)$this->requestValue('amenity_id', '')),
            'only_available' => trim((string)$this->requestValue('only_available', '')),
            'sort' => trim((string)$this->requestValue('sort', 'price_asc')),
        ];

        if ($filters['check_in'] !== '' && (!$this->isValidDate($filters['check_in']) || $filters['check_in'] < date('Y-m-d'))) {
            $filters['check_in'] = '';
        }
        if ($filters['check_out'] !== '' && (!$this->isValidDate($filters['check_out']) || $filters['check_out'] <= date('Y-m-d'))) {
            $filters['check_out'] = '';
        }

        // Default check-in/out if only one is filled
        if (!empty($filters['check_in']) && empty($filters['check_out'])) {
            $filters['check_out'] = date('Y-m-d', strtotime($filters['check_in'] . ' +1 day'));
        }
        if (!empty($filters['check_in']) && !empty($filters['check_out']) && $filters['check_out'] <= $filters['check_in']) {
            $filters['check_out'] = date('Y-m-d', strtotime($filters['check_in'] . ' +1 day'));
        }

        $roomTypes = $this->roomTypeModel->getActiveList($filters);
        $hotels = $this->hotelModel->all();
        $floors = $this->roomTypeModel->getActiveFloors();
        $amenities = $this->roomTypeModel->allAmenities();

        // Mark wishlisted rooms if user logged in
        $userId = Auth::id();
        if ($userId) {
            foreach ($roomTypes as &$rt) {
                $rt['is_wishlisted'] = $this->wishlistModel->isWishlisted($userId, (int)$rt['id']);
            }
        }

        $this->view('client/rooms/index', [
            'title' => 'Danh sách phòng & Suites sang trọng',
            'roomTypes' => $roomTypes,
            'hotels' => $hotels,
            'floors' => $floors,
            'amenities' => $amenities,
            'filters' => $filters,
            'activeNav' => 'rooms',
        ], 'client');
    }

    public function detail(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            $this->redirect('/rooms');
        }

        $room = $this->roomTypeModel->findWithDetails($id);
        if (!$room) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Không tìm thấy phòng'], 'client');
            return;
        }

        $checkIn = trim((string)($_GET['check_in'] ?? date('Y-m-d', strtotime('+1 day'))));
        $checkOut = trim((string)($_GET['check_out'] ?? date('Y-m-d', strtotime('+2 days'))));
        $guests = max(1, (int)($_GET['guests'] ?? 2));

        if (!$this->isValidDate($checkIn) || $checkIn < date('Y-m-d')) {
            $checkIn = date('Y-m-d', strtotime('+1 day'));
        }
        if (!$this->isValidDate($checkOut) || $checkOut <= $checkIn) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }
        $guests = min($guests, max(1, (int)$room['max_guests']));

        $availableCount = $this->roomTypeModel->checkAvailableRoomsCount($id, $checkIn, $checkOut);
        $nextAvailableDates = $availableCount === 0
            ? $this->roomTypeModel->findNextAvailableDates($id, $checkIn)
            : null;
        $reviews = $this->reviewModel->getByRoomType($id);
        $similarRooms = $this->roomTypeModel->getFeatured(3);

        $userId = Auth::id();
        $isWishlisted = $userId ? $this->wishlistModel->isWishlisted($userId, $id) : false;
        $eligibleReviewBookings = $userId ? $this->reviewModel->getEligibleBookingsForUserRoomType((int)$userId, $id) : [];

        $this->view('client/rooms/detail', [
            'title' => $room['name'] . ' - LOTTE HOTEL HANOI',
            'room' => $room,
            'checkIn' => $checkIn,
            'checkOut' => $checkOut,
            'guests' => $guests,
            'availableCount' => $availableCount,
            'nextAvailableDates' => $nextAvailableDates,
            'reviews' => $reviews,
            'eligibleReviewBookings' => $eligibleReviewBookings,
            'similarRooms' => $similarRooms,
            'isWishlisted' => $isWishlisted,
            'activeNav' => 'rooms',
        ], 'client');
    }

    public function submitReview(): void
    {
        Auth::requireCustomer();
        $roomTypeId = max(0, (int)($_POST['room_type_id'] ?? 0));
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect($roomTypeId > 0 ? '/room-detail?id=' . $roomTypeId . '#reviews' : '/rooms');
        }

        $bookingId = max(0, (int)($_POST['booking_id'] ?? 0));
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim((string)($_POST['comment'] ?? ''));

        try {
            $this->reviewModel->create($bookingId, (int)Auth::id(), $roomTypeId, $rating, $comment);
            $_SESSION['flash_success'] = 'Cảm ơn quý khách! Đánh giá đã được gửi và đang chờ quản trị viên duyệt hiển thị.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/room-detail?id=' . $roomTypeId . '#reviews');
    }

    public function checkAvailability(): void
    {
        $roomTypeId = (int)($_GET['room_type_id'] ?? 0);
        $checkIn = trim((string)($_GET['check_in'] ?? ''));
        $checkOut = trim((string)($_GET['check_out'] ?? ''));

        if ($roomTypeId <= 0 || empty($checkIn) || empty($checkOut)) {
            $this->json(['success' => false, 'message' => 'Dữ liệu không hợp lệ.'], 400);
        }

        if (!$this->isValidDate($checkIn) || !$this->isValidDate($checkOut)
            || $checkIn < date('Y-m-d') || $checkOut <= $checkIn) {
            $this->json(['success' => false, 'message' => 'Ngày trả phòng phải sau ngày nhận phòng.'], 400);
        }

        $roomType = $this->roomTypeModel->find($roomTypeId);
        $allowPrebooking = !isset($roomType['allow_prebooking']) || (int)$roomType['allow_prebooking'] === 1;
        $count = $this->roomTypeModel->checkAvailableRoomsCount($roomTypeId, $checkIn, $checkOut);
        $floors = $this->roomTypeModel->getAvailableFloors($roomTypeId, $checkIn, $checkOut);
        $nextAvailable = ($count === 0 && $allowPrebooking)
            ? $this->roomTypeModel->findNextAvailableDates($roomTypeId, $checkIn)
            : null;
        $this->json([
            'success' => true,
            'available' => $count,
            'available_count' => $count,
            'is_available' => $count > 0,
            'allow_prebooking' => $allowPrebooking,
            'floors' => $floors,
            'next_available' => $nextAvailable,
        ]);
    }

    public function toggleWishlist(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $this->json(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], 419);
        }

        if (!Auth::check()) {
            $this->json(['success' => false, 'message' => 'Vui lòng đăng nhập để lưu phòng yêu thích.'], 401);
        }

        $roomTypeId = (int)($_POST['room_type_id'] ?? 0);
        if ($roomTypeId <= 0) {
            $this->json(['success' => false, 'message' => 'Loại phòng không hợp lệ.'], 400);
        }

        $userId = (int)Auth::id();
        $isAdded = $this->wishlistModel->toggle($userId, $roomTypeId);
        $count = $this->wishlistModel->countByUser($userId);

        $this->json([
            'success' => true,
            'is_wishlisted' => $isAdded,
            'count' => $count,
            'message' => $isAdded ? 'Đã thêm vào danh sách yêu thích.' : 'Đã xóa khỏi danh sách yêu thích.',
        ]);
    }
}
