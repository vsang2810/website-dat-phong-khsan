<?php
declare(strict_types=1);

final class Booking extends Model
{
    private const BOOKING_BLOCK_STATUSES = "('pending_payment','pending_hotel_payment','confirmed','checked_in')";

    public static function expireUnpaidDepositsStatic(): int
    {
        try {
            $stmt = Database::connection()->prepare(
                "UPDATE bookings
                 SET booking_status = 'cancelled',
                     cancellation_reason = COALESCE(NULLIF(cancellation_reason, ''), 'Tự động hủy do quá hạn 24 giờ chưa đặt cọc 30% qua SePay')
                 WHERE booking_status IN ('pending_payment', 'pending_hotel_payment')
                   AND payment_status = 'unpaid'
                   AND deposit_deadline IS NOT NULL
                   AND deposit_deadline < NOW()"
            );
            $stmt->execute();
            return $stmt->rowCount();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function expireUnpaidDeposits(): int
    {
        return self::expireUnpaidDepositsStatic();
    }

    public function paginate(array $f, int $page = 1, int $perPage = 12): array
    {
        $this->expireUnpaidDeposits();
        $where = [];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(b.booking_code LIKE :q1 OR b.guest_name LIKE :q2 OR b.guest_email LIKE :q3 OR b.guest_phone LIKE :q4)';
            $term = '%' . $f['q'] . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
            $params['q4'] = $term;
        }
        if ($f['status'] !== '') {
            $where[] = 'b.booking_status=:status';
            $params['status'] = $f['status'];
        }
        if ($f['method'] !== '') {
            $where[] = 'b.payment_method=:method';
            $params['method'] = $f['method'];
        }
        if ($f['from'] !== '') {
            $where[] = 'b.check_in>=:date_from';
            $params['date_from'] = $f['from'];
        }
        if ($f['to'] !== '') {
            $where[] = 'b.check_in<=:date_to';
            $params['date_to'] = $f['to'];
        }
        $clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $st = $this->db->prepare("SELECT COUNT(*) FROM bookings b $clause");
        $st->execute($params);
        $total = (int)$st->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT b.id,b.booking_code,b.guest_name,b.guest_email,b.guest_phone,b.check_in,b.check_out,b.total_guests,b.total_amount,b.payment_method,b.booking_status,b.payment_status,b.created_at,h.name hotel_name,EXISTS(SELECT 1 FROM payments p WHERE p.booking_id=b.id AND p.payment_status='success') has_success_payment FROM bookings b LEFT JOIN hotels h ON h.id=b.hotel_id $clause ORDER BY b.created_at DESC,b.id DESC LIMIT $perPage OFFSET $offset";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return ['items' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        $this->expireUnpaidDeposits();
        $st = $this->db->prepare(
            "SELECT b.*,h.name hotel_name,h.address hotel_address,h.phone hotel_phone,h.email hotel_email,
                    h.check_in_time, h.check_out_time,
                    EXISTS(SELECT 1 FROM payments p WHERE p.booking_id=b.id AND p.payment_status='success') has_success_payment,
                    COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id=b.id AND p.payment_status='success'), 0) paid_amount,
                    u.full_name confirmer_name, prm.name promotion_name, prm.code promotion_code
             FROM bookings b
             LEFT JOIN hotels h ON h.id=b.hotel_id
             LEFT JOIN users u ON u.id=b.confirmed_by
             LEFT JOIN promotions prm ON prm.id=b.promotion_id
             WHERE b.id=:id"
        );
        $st->execute(['id' => $id]);
        $b = $st->fetch();
        if (!$b) return null;

        $st = $this->db->prepare(
            'SELECT br.*,r.room_number,r.floor_number,rt.name room_type_name,rt.thumbnail room_thumbnail,rt.bed_type,rt.area
             FROM booking_rooms br
             LEFT JOIN rooms r ON r.id=br.room_id
             LEFT JOIN room_types rt ON rt.id=r.room_type_id
             WHERE br.booking_id=:id'
        );
        $st->execute(['id' => $id]);
        $b['rooms'] = $st->fetchAll();

        $st = $this->db->prepare(
            'SELECT bs.*,s.name service_name,s.image service_image
             FROM booking_services bs
             INNER JOIN services s ON s.id=bs.service_id
             WHERE bs.booking_id=:id'
        );
        $st->execute(['id' => $id]);
        $b['services'] = $st->fetchAll();

        $st = $this->db->prepare(
            'SELECT p.*,u.full_name confirmer_name
             FROM payments p
             LEFT JOIN users u ON u.id=p.confirmed_by
             WHERE p.booking_id=:id
             ORDER BY p.id DESC'
        );
        $st->execute(['id' => $id]);
        $b['payments'] = $st->fetchAll();

        $st = $this->db->prepare(
            'SELECT ic.*, u.full_name AS staff_name
             FROM booking_incidental_charges ic
             LEFT JOIN users u ON u.id = ic.created_by
             WHERE ic.booking_id = :id
             ORDER BY ic.id ASC'
        );
        $st->execute(['id' => $id]);
        $b['incidental_charges'] = $st->fetchAll();

        return $b;
    }

    public function findByCode(string $code): ?array
    {
        $st = $this->db->prepare('SELECT id FROM bookings WHERE booking_code = :code LIMIT 1');
        $st->execute(['code' => trim($code)]);
        $id = $st->fetchColumn();
        return $id ? $this->find((int)$id) : null;
    }

    public function findByCodeAndContact(string $code, string $contact): ?array
    {
        $contact = trim($contact);
        $st = $this->db->prepare(
            "SELECT id FROM bookings
             WHERE booking_code = :code
               AND (guest_email = :contact1 OR guest_phone = :contact2)
             LIMIT 1"
        );
        $st->execute([
            'code' => trim($code),
            'contact1' => $contact,
            'contact2' => $contact,
        ]);
        $id = $st->fetchColumn();
        return $id ? $this->find((int)$id) : null;
    }

    public function getByUser(int $userId): array
    {
        $this->expireUnpaidDeposits();
        $sql = "SELECT b.id, b.booking_code, b.check_in, b.check_out, b.number_of_nights,
                       b.total_guests, b.total_amount, b.payment_method, b.booking_status,
                       b.payment_status, b.created_at, h.name AS hotel_name,
                       (SELECT br.room_name_snapshot FROM booking_rooms br WHERE br.booking_id = b.id LIMIT 1) AS room_name,
                       (SELECT br.room_number_snapshot FROM booking_rooms br WHERE br.booking_id = b.id LIMIT 1) AS room_number,
                       (SELECT r.floor_number FROM booking_rooms br
                        INNER JOIN rooms r ON r.id = br.room_id
                        WHERE br.booking_id = b.id LIMIT 1) AS floor_number,
                       (SELECT rt.thumbnail FROM booking_rooms br
                        INNER JOIN rooms r ON r.id = br.room_id
                        INNER JOIN room_types rt ON rt.id = r.room_type_id
                        WHERE br.booking_id = b.id LIMIT 1) AS room_thumbnail
                FROM bookings b
                LEFT JOIN hotels h ON h.id = b.hotel_id
                WHERE b.user_id = :user_id
                ORDER BY b.id DESC";
        $st = $this->db->prepare($sql);
        $st->execute(['user_id' => $userId]);
        return $st->fetchAll();
    }

    public function createCustomerBooking(array $data): array
    {
        $roomTypeId = (int)($data['room_type_id'] ?? 0);
        $roomQuantity = max(1, min(5, (int)($data['room_quantity'] ?? 1)));

        return $this->createBookingWithRoomRequests($data, [
            $roomTypeId => $roomQuantity,
        ]);
    }

    public function createGroupBooking(array $data): array
    {
        $rawQuantities = $data['room_quantities'] ?? [];
        $roomRequests = [];
        if (is_array($rawQuantities)) {
            foreach ($rawQuantities as $rtId => $qty) {
                $id = (int)$rtId;
                $count = (int)$qty;
                if ($id > 0 && $count > 0) {
                    $roomRequests[$id] = ($roomRequests[$id] ?? 0) + $count;
                }
            }
        }

        if (empty($roomRequests)) {
            throw new RuntimeException('Vui lòng chọn ít nhất 1 phòng cho đơn đặt phòng đoàn.');
        }

        return $this->createBookingWithRoomRequests($data, $roomRequests);
    }

    private function createBookingWithRoomRequests(array $data, array $roomRequests): array
    {
        $this->db->beginTransaction();
        try {
            $ratePlan = ($data['rate_plan'] ?? 'flexible') === 'non_refundable' ? 'non_refundable' : 'flexible';
            $onlinePayMode = ($data['online_pay_mode'] ?? 'deposit') === 'full' ? 'full' : 'deposit';
            $checkIn = $data['check_in'];
            $checkOut = $data['check_out'];
            $totalAdults = max(1, (int)($data['total_adults'] ?? 1));
            $totalChildren = max(0, (int)($data['total_children'] ?? 0));
            $totalGuests = $totalAdults + $totalChildren;
            $childrenAges = trim((string)($data['children_ages'] ?? ''));
            $guestName = trim($data['guest_name']);
            $guestEmail = trim($data['guest_email']);
            $guestPhone = trim($data['guest_phone']);
            $specialRequest = trim($data['special_request'] ?? '');
            $paymentMethod = $data['payment_method'] === 'online' ? 'online' : 'pay_at_hotel';
            $userId = !empty($data['user_id']) ? (int)$data['user_id'] : null;

            if ($totalGuests > 255) {
                throw new RuntimeException('Tổng số khách trong một đơn trực tuyến tối đa 255 khách. Với đoàn lớn hơn, vui lòng liên hệ trực tiếp bộ phận Khách đoàn.');
            }

            // If user is guest (not logged in), check if user exists by email, or create customer
            if ($userId === null) {
                $userStmt = $this->db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
                $userStmt->execute(['email' => $guestEmail]);
                $existingUserId = $userStmt->fetchColumn();
                if ($existingUserId) {
                    $userId = (int)$existingUserId;
                } else {
                    $insertUser = $this->db->prepare(
                        "INSERT INTO users (full_name, email, phone, role, status)
                         VALUES (:name, :email, :phone, 'customer', 'active')"
                    );
                    $insertUser->execute([
                        'name' => $guestName,
                        'email' => $guestEmail,
                        'phone' => $guestPhone,
                    ]);
                    $userId = (int)$this->db->lastInsertId();
                }
            }

            $checkInDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$checkIn);
            $checkOutDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$checkOut);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($checkInDate === false || $checkOutDate === false
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $checkInDate->format('Y-m-d') !== $checkIn
                || $checkOutDate->format('Y-m-d') !== $checkOut
                || $checkInDate->format('Y-m-d') < date('Y-m-d')
                || $checkOutDate <= $checkInDate) {
                throw new RuntimeException('Ngày nhận và ngày trả phòng không hợp lệ. Ngày nhận không được ở quá khứ và ngày trả phải sau ngày nhận.');
            }

            $diff = $checkInDate->diff($checkOutDate);
            $numberOfNights = max(1, (int)$diff->days);

            $rtStmt = $this->db->prepare("SELECT * FROM room_types WHERE id = :id AND status = 'active' LIMIT 1");
            $blockStatuses = self::BOOKING_BLOCK_STATUSES;
            $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;

            $hotelId = null;
            $totalRoomsRequested = 0;
            $totalMaxCapacity = 0;
            $roomSubtotal = 0.0;
            $assignedItems = [];

            foreach ($roomRequests as $reqRoomTypeId => $reqQty) {
                $rtStmt->execute(['id' => (int)$reqRoomTypeId]);
                $roomType = $rtStmt->fetch();
                if (!$roomType) {
                    throw new RuntimeException('Một trong các hạng phòng được chọn hiện không khả dụng.');
                }

                if ($hotelId === null) {
                    $hotelId = (int)$roomType['hotel_id'];
                }

                $qty = (int)$reqQty;
                $totalRoomsRequested += $qty;
                $totalMaxCapacity += (int)$roomType['max_guests'] * $qty;

                $findRoomSql = "SELECT r.* FROM rooms r
                                WHERE r.room_type_id = :room_type_id
                                  AND r.status = 'available'
                                  AND {$floorRangeSql}
                                  AND NOT EXISTS (
                                      SELECT 1 FROM booking_rooms br
                                      INNER JOIN bookings b ON b.id = br.booking_id
                                      WHERE br.room_id = r.id
                                        AND b.booking_status IN $blockStatuses
                                        AND (b.check_in < :check_out AND b.check_out > :check_in)
                                  )
                                ORDER BY r.floor_number ASC, r.room_number ASC
                                LIMIT $qty
                                FOR UPDATE";
                $findRoomStmt = $this->db->prepare($findRoomSql);
                $findRoomStmt->execute([
                    'room_type_id' => (int)$reqRoomTypeId,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                ]);
                $foundRooms = $findRoomStmt->fetchAll();

                if (count($foundRooms) < $qty) {
                    $availNow = count($foundRooms);
                    throw new RuntimeException(
                        $availNow > 0
                            ? 'Rất tiếc! Hạng phòng ' . $roomType['name'] . ' chỉ còn ' . $availNow . ' phòng trống trong khoảng thời gian quý khách chọn (bạn đang chọn ' . $qty . ' phòng).'
                            : 'Rất tiếc! Hạng phòng ' . $roomType['name'] . ' hiện đã hết phòng trống trong khoảng thời gian quý khách chọn.'
                    );
                }

                $rtPricing = (new RoomType())->calculateStayPricing((int)$reqRoomTypeId, $checkIn, $checkOut, 1);
                $unitPrice = (float)$rtPricing['avg_night_price'];
                $singleSub = (float)$rtPricing['single_room_subtotal'];
                $roomSubtotal += $singleSub * $qty;

                foreach ($foundRooms as $fr) {
                    $assignedItems[] = [
                        'room_id' => (int)$fr['id'],
                        'room_number' => $fr['room_number'],
                        'room_name' => $roomType['name'],
                        'price' => $unitPrice,
                        'subtotal' => $singleSub,
                    ];
                }
            }

            if ($hotelId === null || empty($assignedItems)) {
                throw new RuntimeException('Không có phòng hợp lệ nào được chọn.');
            }

            if ($totalGuests > $totalMaxCapacity) {
                throw new RuntimeException('Số lượng khách vượt quá sức chứa tối đa (' . $totalMaxCapacity . ' khách cho ' . $totalRoomsRequested . ' phòng đã chọn).');
            }
            if ($totalChildren > 0) {
                $ages = array_values(array_filter(array_map('trim', explode(',', $childrenAges)), static fn(string $age): bool => $age !== ''));
                if (count($ages) !== $totalChildren || count(array_filter($ages, static fn(string $age): bool => !ctype_digit($age) || (int)$age < 0 || (int)$age > 11)) > 0) {
                    throw new RuntimeException('Trẻ em được tính từ 0 đến 11 tuổi. Vui lòng nhập đủ tuổi của từng trẻ.');
                }
                $childrenAges = implode(',', array_map('intval', $ages));
            } else {
                $childrenAges = null;
            }

            $assignedRoom = $assignedItems[0];

            // Additional services
            $serviceAmount = 0.0;
            $selectedServices = $data['services'] ?? [];
            $validServices = [];

            if (!empty($selectedServices) && is_array($selectedServices)) {
                $serviceIds = array_keys($selectedServices);
                $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
                $srvStmt = $this->db->prepare("SELECT * FROM services WHERE id IN ($placeholders) AND status = 'active'");
                $srvStmt->execute(array_values($serviceIds));
                $allServices = $srvStmt->fetchAll();

                foreach ($allServices as $srv) {
                    $srvId = (int)$srv['id'];
                    $qty = max(1, (int)($selectedServices[$srvId] ?? 1));
                    $srvUnitPrice = (float)$srv['price'];
                    $srvSub = $srvUnitPrice * $qty;
                    $serviceAmount += $srvSub;
                    $validServices[] = [
                        'service_id' => $srvId,
                        'quantity' => $qty,
                        'unit_price' => $srvUnitPrice,
                        'subtotal' => $srvSub,
                    ];
                }
            }

            // Promotion discount
            $discountAmount = 0.0;
            $promotionId = null;
            if (!empty($data['promotion_code'])) {
                $promoCode = trim($data['promotion_code']);
                // Lock the promotion row while creating the booking so the usage limit
                // cannot be exceeded by two bookings at the same time.
                $promoStmt = $this->db->prepare(
                    "SELECT * FROM promotions
                     WHERE UPPER(code) = UPPER(:code)
                       AND status = 'active'
                       AND NOW() BETWEEN start_date AND end_date
                       AND (usage_limit IS NULL OR used_count < usage_limit)
                     LIMIT 1
                     FOR UPDATE"
                );
                $promoStmt->execute(['code' => $promoCode]);
                $promo = $promoStmt->fetch();

                if (!$promo) {
                    throw new RuntimeException('Mã ưu đãi không tồn tại, đã hết hạn hoặc đã hết lượt sử dụng.');
                }

                if ($roomSubtotal < (float)$promo['min_order_value']) {
                    throw new RuntimeException(
                        'Đơn phòng chưa đạt giá trị tối thiểu '
                        . number_format((float)$promo['min_order_value'], 0, ',', '.')
                        . ' VNĐ để áp dụng mã này.'
                    );
                }

                $promotionId = (int)$promo['id'];
                if ($promo['discount_type'] === 'percentage') {
                    $discountAmount = ($roomSubtotal * (float)$promo['discount_value']) / 100;
                    if ($promo['max_discount'] !== null && (float)$promo['max_discount'] > 0) {
                        $discountAmount = min($discountAmount, (float)$promo['max_discount']);
                    }
                } else {
                    $discountAmount = min((float)$promo['discount_value'], $roomSubtotal);
                }
            }

            // Rate plan discount (Non-refundable 5% off room subtotal)
            $ratePlanDiscount = $ratePlan === 'non_refundable' ? round($roomSubtotal * 0.05, 0) : 0.0;

            // Loyalty tier discount (for logged-in customer with completed stays)
            $loyaltyDiscount = 0.0;
            if ($userId !== null && $userId > 0) {
                $loyalty = (new Customer())->getLoyaltyTier($userId);
                if (($loyalty['discount_rate'] ?? 0) > 0) {
                    $loyaltyDiscount = round($roomSubtotal * ((float)$loyalty['discount_rate'] / 100), 0);
                }
            }

            $discountAmount = min($roomSubtotal, $discountAmount + $ratePlanDiscount + $loyaltyDiscount);

            // Total amount & mandatory 30% SePay deposit within 24h (even for pay_at_hotel)
            $totalAmount = max(0.0, $roomSubtotal - $discountAmount + $serviceAmount);
            $depositAmount = ($paymentMethod === 'online' && $onlinePayMode === 'full')
                ? $totalAmount
                : (float)round($totalAmount * 0.30, 0);
            $remainingAmount = $totalAmount;
            $depositDeadline = date('Y-m-d H:i:s', time() + 86400);

            // Generate unique booking code
            do {
                $bookingCode = 'LOTTE' . date('Ym') . rand(1000, 9999);
                $checkCode = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE booking_code = :c');
                $checkCode->execute(['c' => $bookingCode]);
            } while ((int)$checkCode->fetchColumn() > 0);

            // Determine initial status based on payment method
            if ($paymentMethod === 'online') {
                $bookingStatus = 'pending_payment';
                $paymentStatus = 'unpaid';
            } else {
                $bookingStatus = 'pending_hotel_payment';
                $paymentStatus = 'unpaid';
            }

            // Insert into bookings
            $insBooking = $this->db->prepare(
                "INSERT INTO bookings (
                    booking_code, user_id, hotel_id, promotion_id, guest_name, guest_email,
                    guest_phone, check_in, check_out, total_guests, total_adults, total_children, children_ages, number_of_nights,
                    subtotal, discount_amount, service_amount, total_amount, deposit_amount, remaining_amount, deposit_deadline,
                    payment_method, booking_status, payment_status, special_request, confirmed_at
                ) VALUES (
                    :booking_code, :user_id, :hotel_id, :promotion_id, :guest_name, :guest_email,
                    :guest_phone, :check_in, :check_out, :total_guests, :total_adults, :total_children, :children_ages, :number_of_nights,
                    :subtotal, :discount_amount, :service_amount, :total_amount, :deposit_amount, :remaining_amount, :deposit_deadline,
                    :payment_method, :booking_status, :payment_status, :special_request, :confirmed_at
                )"
            );
            $insBooking->execute([
                'booking_code' => $bookingCode,
                'user_id' => $userId,
                'hotel_id' => $hotelId,
                'promotion_id' => $promotionId,
                'guest_name' => $guestName,
                'guest_email' => $guestEmail,
                'guest_phone' => $guestPhone,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'total_guests' => $totalGuests,
                'total_adults' => $totalAdults,
                'total_children' => $totalChildren,
                'children_ages' => $childrenAges,
                'number_of_nights' => $numberOfNights,
                'subtotal' => $roomSubtotal,
                'discount_amount' => $discountAmount,
                'service_amount' => $serviceAmount,
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'remaining_amount' => $remainingAmount,
                'deposit_deadline' => $depositDeadline,
                'payment_method' => $paymentMethod,
                'booking_status' => $bookingStatus,
                'payment_status' => $paymentStatus,
                'special_request' => $specialRequest,
                'confirmed_at' => null,
            ]);
            $bookingId = (int)$this->db->lastInsertId();

            // Insert into booking_rooms (1 row per assigned physical room)
            $insRoom = $this->db->prepare(
                "INSERT INTO booking_rooms (
                    booking_id, room_id, room_name_snapshot, room_number_snapshot,
                    price_per_night, quantity, guests, subtotal
                ) VALUES (
                    :booking_id, :room_id, :room_name, :room_number,
                    :price, 1, :guests, :subtotal
                )"
            );
            $guestsPerRoom = max(1, (int)ceil($totalGuests / $totalRoomsRequested));
            foreach ($assignedItems as $ar) {
                $insRoom->execute([
                    'booking_id' => $bookingId,
                    'room_id' => $ar['room_id'],
                    'room_name' => $ar['room_name'],
                    'room_number' => $ar['room_number'],
                    'price' => $ar['price'],
                    'guests' => $guestsPerRoom,
                    'subtotal' => $ar['subtotal'],
                ]);
            }

            // Insert into booking_services
            if (!empty($validServices)) {
                $insService = $this->db->prepare(
                    "INSERT INTO booking_services (booking_id, service_id, quantity, unit_price, subtotal)
                     VALUES (:booking_id, :service_id, :quantity, :unit_price, :subtotal)"
                );
                foreach ($validServices as $vs) {
                    $insService->execute([
                        'booking_id' => $bookingId,
                        'service_id' => $vs['service_id'],
                        'quantity' => $vs['quantity'],
                        'unit_price' => $vs['unit_price'],
                        'subtotal' => $vs['subtotal'],
                    ]);
                }
            }

            // Insert payment record
            $insPayment = $this->db->prepare(
                "INSERT INTO payments (
                    booking_id, transaction_code, payment_method, payment_type, amount,
                    payment_status, payment_gateway, paid_at, note
                ) VALUES (
                    :booking_id, :txn_code, :method, :payment_type, :amount,
                    :status, :gateway, :paid_at, :note
                )"
            );
            $txnCode = 'SEPAY-' . $bookingCode;
            if ($paymentMethod === 'online') {
                $insPayment->execute([
                    'booking_id' => $bookingId,
                    'txn_code' => $txnCode,
                    'method' => 'online',
                    'payment_type' => $onlinePayMode === 'full' ? 'full' : 'deposit',
                    'amount' => $depositAmount,
                    'status' => 'pending',
                    'gateway' => 'SePay · TPBank',
                    'paid_at' => null,
                    'note' => $onlinePayMode === 'full'
                        ? ('Chờ thanh toán đủ 100% qua mã QR SePay (' . $bookingCode . ').')
                        : ('Chờ thanh toán tiền cọc 30% qua mã QR SePay (' . $bookingCode . ').'),
                ]);
            } else {
                $insPayment->execute([
                    'booking_id' => $bookingId,
                    'txn_code' => $txnCode,
                    'method' => 'pay_at_hotel',
                    'payment_type' => 'deposit',
                    'amount' => $depositAmount,
                    'status' => 'pending',
                    'gateway' => 'SePay · TPBank',
                    'paid_at' => null,
                    'note' => 'Thanh toán tại quầy: Cọc 30% qua SePay trong vòng 24 giờ để giữ phòng, 70% còn lại thanh toán khi Check-out.',
                ]);
            }

            // If promotion used, update count
            if ($promotionId !== null) {
                $this->db->prepare("UPDATE promotions SET used_count = used_count + 1 WHERE id = :pid")
                    ->execute(['pid' => $promotionId]);
            }

            $this->db->commit();
            return [
                'booking_id' => $bookingId,
                'booking_code' => $bookingCode,
                'room_number' => $assignedRoom['room_number'],
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'payment_method' => $paymentMethod,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelByCustomer(int $bookingId, int $userId, string $reason): void
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                "SELECT * FROM bookings WHERE id = :id AND user_id = :user_id FOR UPDATE"
            );
            $st->execute(['id' => $bookingId, 'user_id' => $userId]);
            $b = $st->fetch();

            if (!$b) {
                throw new RuntimeException('Không tìm thấy đơn đặt phòng hoặc bạn không có quyền thao tác.');
            }

            if (!in_array($b['booking_status'], ['pending_payment', 'pending_hotel_payment', 'confirmed'], true)) {
                throw new RuntimeException('Đơn đặt phòng này không thể hủy ở trạng thái hiện tại.');
            }

            $today = date('Y-m-d');
            if ($b['check_in'] <= $today) {
                throw new RuntimeException('Không thể hủy đơn đặt phòng vào hoặc sau ngày nhận phòng theo chính sách khách sạn.');
            }
            if (str_contains((string)($b['special_request'] ?? ''), 'Gói không hoàn hủy')) {
                throw new RuntimeException('Đơn đặt phòng này áp dụng Gói không hoàn hủy (-5%) nên không thể tự hủy. Vui lòng liên hệ Lễ tân 024 3333 1000 nếu cần hỗ trợ.');
            }

            $upd = $this->db->prepare(
                "UPDATE bookings
                 SET booking_status = 'cancelled', cancellation_reason = :reason
                 WHERE id = :id"
            );
            $upd->execute([
                'id' => $bookingId,
                'reason' => 'Khách hàng tự hủy: ' . ($reason !== '' ? $reason : 'Không có lý do cụ thể'),
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateWorkflow(int $id, string $action, int $staff, string $actualTime = ''): void
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM bookings WHERE id=:id FOR UPDATE');
            $st->execute(['id' => $id]);
            $b = $st->fetch();
            if (!$b) throw new RuntimeException('Không tìm thấy đơn đặt phòng.');
            $status = $b['booking_status'];
            $method = $b['payment_method'];

            if ($action === 'confirm_online') {
                if ($method !== 'online' || $status !== 'pending_payment') {
                    throw new RuntimeException('Đơn không ở trạng thái chờ thanh toán online.');
                }
                $depositAmount = (float)($b['deposit_amount'] ?? 0);
                $totalAmount = (float)($b['total_amount'] ?? 0);
                $remaining = max(0.0, $totalAmount - $depositAmount);
                $newPaymentStatus = $remaining > 0 ? 'partially_paid' : 'paid';

                $st = $this->db->prepare("SELECT id FROM payments WHERE booking_id=:id AND payment_method='online' ORDER BY id DESC LIMIT 1");
                $st->execute(['id' => $id]);
                $pid = $st->fetchColumn();
                if ($pid) {
                    $this->db->prepare("UPDATE payments SET payment_status='success',paid_at=COALESCE(paid_at,NOW()),confirmed_by=:staff,note=CONCAT(COALESCE(note,''),' | Admin xác nhận đã nhận chuyển khoản SePay') WHERE id=:pid")
                        ->execute(['staff' => $staff, 'pid' => $pid]);
                } else {
                    $this->db->prepare("INSERT INTO payments(booking_id,transaction_code,payment_method,payment_type,amount,payment_status,payment_gateway,paid_at,confirmed_by,note) VALUES(:id,:txn,'online','deposit',:amount,'success','SePay · TPBank',NOW(),:staff,'Admin xác nhận đã nhận chuyển khoản SePay')")
                        ->execute(['id' => $id, 'txn' => 'SEPAY-' . $b['booking_code'], 'amount' => $depositAmount > 0 ? $depositAmount : $totalAmount, 'staff' => $staff]);
                }

                $this->db->prepare("UPDATE bookings SET payment_status=:ps,remaining_amount=:rem,booking_status='confirmed',confirmed_by=:staff,confirmed_at=NOW() WHERE id=:id")
                    ->execute(['ps' => $newPaymentStatus, 'rem' => $remaining, 'staff' => $staff, 'id' => $id]);
            } elseif ($action === 'confirm_hotel_payment') {
                if ($method !== 'pay_at_hotel' || $status !== 'pending_hotel_payment') {
                    throw new RuntimeException('Đơn không ở trạng thái chờ cọc / thanh toán tại khách sạn.');
                }
                $depositAmount = (float)($b['deposit_amount'] ?? 0);
                $totalAmount = (float)($b['total_amount'] ?? 0);
                $paidNow = $depositAmount > 0 ? $depositAmount : $totalAmount;
                $remaining = max(0.0, $totalAmount - $paidNow);
                $newPaymentStatus = $remaining > 0 ? 'partially_paid' : 'paid';

                $st = $this->db->prepare("SELECT id FROM payments WHERE booking_id=:id ORDER BY id DESC LIMIT 1");
                $st->execute(['id' => $id]);
                $pid = $st->fetchColumn();
                if ($pid) {
                    $this->db->prepare("UPDATE payments SET payment_status='success',paid_at=NOW(),confirmed_by=:staff,note=CONCAT(COALESCE(note,''),' | Admin xác nhận đã nhận tiền cọc 30%') WHERE id=:pid")
                        ->execute(['staff' => $staff, 'pid' => $pid]);
                } else {
                    $this->db->prepare("INSERT INTO payments(booking_id,payment_method,payment_type,amount,payment_status,paid_at,confirmed_by,note) VALUES(:id,'pay_at_hotel','deposit',:amount,'success',NOW(),:staff,'Admin xác nhận đã nhận tiền cọc 30%')")
                        ->execute(['id' => $id, 'amount' => $paidNow, 'staff' => $staff]);
                }
                $this->db->prepare("UPDATE bookings SET payment_status=:ps,remaining_amount=:rem,booking_status='confirmed',confirmed_by=:staff,confirmed_at=NOW() WHERE id=:id")
                    ->execute(['ps' => $newPaymentStatus, 'rem' => $remaining, 'staff' => $staff, 'id' => $id]);
            } elseif ($action === 'check_in' && $status === 'confirmed') {
                $checkInTimestamp = $actualTime !== '' ? strtotime($actualTime) : time();
                if ($checkInTimestamp === false) {
                    throw new RuntimeException('Thời gian nhận phòng không hợp lệ.');
                }
                $checkInAt = date('Y-m-d H:i:s', $checkInTimestamp);
                $this->db->prepare("UPDATE bookings SET booking_status='checked_in',actual_check_in=:actual_time,confirmed_by=:staff,confirmed_at=COALESCE(confirmed_at,NOW()) WHERE id=:id")
                    ->execute(['actual_time' => $checkInAt, 'staff' => $staff, 'id' => $id]);
            } elseif ($action === 'complete' && $status === 'checked_in') {
                $checkOutTimestamp = $actualTime !== '' ? strtotime($actualTime) : time();
                if ($checkOutTimestamp === false) {
                    throw new RuntimeException('Thời gian trả phòng không hợp lệ.');
                }
                $checkOutAt = date('Y-m-d H:i:s', $checkOutTimestamp);
                if (!empty($b['actual_check_in']) && $checkOutAt <= $b['actual_check_in']) {
                    throw new RuntimeException('Giờ trả phòng phải sau giờ nhận phòng thực tế.');
                }
                if ((float)($b['remaining_amount'] ?? 0) > 0) {
                    $this->db->prepare("INSERT INTO payments(booking_id,payment_method,payment_type,amount,payment_status,paid_at,confirmed_by,note) VALUES(:id,'pay_at_hotel','balance',:amount,'success',NOW(),:staff,'Thu nốt tiền phòng, dịch vụ phát sinh & đền bù khi Check-out')")
                        ->execute(['id' => $id, 'amount' => (float)$b['remaining_amount'], 'staff' => $staff]);
                }
                $this->db->prepare("UPDATE bookings SET payment_status='paid',remaining_amount=0,booking_status='completed',actual_check_out=:actual_time WHERE id=:id")
                    ->execute(['actual_time' => $checkOutAt, 'id' => $id]);
            } elseif ($action === 'cancel' && in_array($status, ['pending_payment', 'pending_hotel_payment', 'confirmed'], true)) {
                $this->setStatus($id, 'cancelled');
            } else {
                throw new RuntimeException('Thao tác không hợp lệ với trạng thái đơn hiện tại.');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function confirmSepayDepositByCode(
        string $bookingCode,
        float $receivedAmount,
        string $referenceCode = '',
        string $gateway = 'SePay · TPBank'
    ): bool {
        $this->expireUnpaidDeposits();
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM bookings WHERE booking_code = :code FOR UPDATE');
            $st->execute(['code' => trim($bookingCode)]);
            $b = $st->fetch();
            if (!$b) {
                $this->db->rollBack();
                return false;
            }

            if ($b['booking_status'] === 'confirmed' || in_array($b['payment_status'], ['partially_paid', 'paid'], true)) {
                $this->db->commit();
                return true;
            }

            if (!in_array($b['booking_status'], ['pending_payment', 'pending_hotel_payment'], true)) {
                $this->db->rollBack();
                return false;
            }

            $totalAmount = (float)$b['total_amount'];
            $expectedDeposit = (float)$b['deposit_amount'] > 0 ? (float)$b['deposit_amount'] : $totalAmount;
            if ($receivedAmount + 1 < $expectedDeposit) {
                $this->db->rollBack();
                return false;
            }

            $actualPaid = min($totalAmount, max($expectedDeposit, $receivedAmount));
            $remaining = max(0.0, $totalAmount - $actualPaid);
            $newPaymentStatus = $remaining > 0 ? 'partially_paid' : 'paid';
            $txnCode = $referenceCode !== '' ? $referenceCode : ('SEPAY-' . $b['booking_code']);

            $payStmt = $this->db->prepare(
                "SELECT id FROM payments WHERE booking_id = :id AND payment_method = 'online' ORDER BY id DESC LIMIT 1"
            );
            $payStmt->execute(['id' => (int)$b['id']]);
            $pid = $payStmt->fetchColumn();

            if ($pid) {
                $this->db->prepare(
                    "UPDATE payments
                     SET payment_status = 'success',
                         transaction_code = :txn,
                         payment_gateway = :gateway,
                         amount = :amount,
                         paid_at = NOW(),
                         note = CONCAT(COALESCE(note, ''), ' | Đã đối soát tự động qua SePay')
                     WHERE id = :pid"
                )->execute([
                    'txn' => $txnCode,
                    'gateway' => $gateway,
                    'amount' => $actualPaid,
                    'pid' => (int)$pid,
                ]);
            } else {
                $this->db->prepare(
                    "INSERT INTO payments (
                        booking_id, transaction_code, payment_method, payment_type,
                        amount, payment_status, payment_gateway, paid_at, note
                     ) VALUES (
                        :id, :txn, 'online', :ptype, :amount, 'success', :gateway, NOW(),
                        'Đã đối soát tự động qua SePay'
                     )"
                )->execute([
                    'id' => (int)$b['id'],
                    'txn' => $txnCode,
                    'ptype' => $remaining > 0 ? 'deposit' : 'full',
                    'amount' => $actualPaid,
                    'gateway' => $gateway,
                ]);
            }

            $this->db->prepare(
                "UPDATE bookings
                 SET booking_status = 'confirmed',
                     payment_status = :ps,
                     deposit_amount = :dep,
                     remaining_amount = :rem,
                     confirmed_at = NOW()
                 WHERE id = :id"
            )->execute([
                'ps' => $newPaymentStatus,
                'dep' => $actualPaid,
                'rem' => $remaining,
                'id' => (int)$b['id'],
            ]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function savePaymentProof(string $bookingCode, string $proofPath, string $customerNote = ''): bool
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM bookings WHERE booking_code = :code FOR UPDATE');
            $st->execute(['code' => trim($bookingCode)]);
            $b = $st->fetch();
            if (!$b) {
                $this->db->rollBack();
                return false;
            }

            $payStmt = $this->db->prepare(
                "SELECT id FROM payments WHERE booking_id = :id ORDER BY id DESC LIMIT 1"
            );
            $payStmt->execute(['id' => (int)$b['id']]);
            $pid = $payStmt->fetchColumn();

            $noteSuffix = $customerNote !== '' ? (' | Khách ghi chú: ' . $customerNote) : ' | Khách đã tải lên ảnh xác nhận thanh toán';
            if ($pid) {
                $this->db->prepare(
                    "UPDATE payments
                     SET proof_image = :proof,
                         note = CONCAT(COALESCE(note, ''), :note_suffix)
                     WHERE id = :pid"
                )->execute([
                    'proof' => $proofPath,
                    'note_suffix' => $noteSuffix,
                    'pid' => (int)$pid,
                ]);
            } else {
                $amount = (float)$b['deposit_amount'] > 0 ? (float)$b['deposit_amount'] : (float)$b['total_amount'];
                $this->db->prepare(
                    "INSERT INTO payments (
                        booking_id, transaction_code, payment_method, payment_type,
                        amount, payment_status, payment_gateway, note, proof_image
                     ) VALUES (
                        :id, :txn, :method, 'deposit', :amount, 'pending', 'SePay · TPBank', :note, :proof
                     )"
                )->execute([
                    'id' => (int)$b['id'],
                    'txn' => 'SEPAY-' . $b['booking_code'],
                    'method' => $b['payment_method'],
                    'amount' => $amount,
                    'note' => ltrim($noteSuffix, ' |'),
                    'proof' => $proofPath,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function addIncidentalCharge(
        int $bookingId,
        string $chargeType,
        string $description,
        int $quantity,
        float $unitPrice,
        int $adminId
    ): void {
        if (!in_array($chargeType, ['in_room_service', 'damage_fee'], true)) {
            throw new RuntimeException('Loại phí phát sinh không hợp lệ.');
        }
        $description = trim($description);
        if ($description === '' || $quantity < 1 || $unitPrice <= 0) {
            throw new RuntimeException('Vui lòng nhập mô tả, số lượng và đơn giá hợp lệ.');
        }
        $subtotal = round($quantity * $unitPrice, 0);

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM bookings WHERE id = :id FOR UPDATE');
            $st->execute(['id' => $bookingId]);
            $b = $st->fetch();
            if (!$b) {
                throw new RuntimeException('Không tìm thấy đơn đặt phòng.');
            }
            if (!in_array($b['booking_status'], ['confirmed', 'checked_in'], true)) {
                throw new RuntimeException('Chỉ có thể thêm dịch vụ/đền bù trong phòng cho đơn đã xác nhận hoặc đang lưu trú.');
            }

            $ins = $this->db->prepare(
                "INSERT INTO booking_incidental_charges (booking_id, charge_type, description, quantity, unit_price, subtotal, created_by)
                 VALUES (:bid, :type, :desc, :qty, :price, :sub, :uid)"
            );
            $ins->execute([
                'bid' => $bookingId,
                'type' => $chargeType,
                'desc' => $description,
                'qty' => $quantity,
                'price' => $unitPrice,
                'sub' => $subtotal,
                'uid' => $adminId > 0 ? $adminId : null,
            ]);

            $newPaymentStatus = $b['payment_status'] === 'paid' ? 'partially_paid' : $b['payment_status'];
            $upd = $this->db->prepare(
                "UPDATE bookings
                 SET incidental_amount = incidental_amount + :sub1,
                     total_amount = total_amount + :sub2,
                     remaining_amount = remaining_amount + :sub3,
                     payment_status = :ps
                 WHERE id = :id"
            );
            $upd->execute([
                'sub1' => $subtotal,
                'sub2' => $subtotal,
                'sub3' => $subtotal,
                'ps' => $newPaymentStatus,
                'id' => $bookingId,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function extendStay(int $bookingId, int $extraNights, ?int $userId = null): array
    {
        if ($extraNights < 1 || $extraNights > 30) {
            throw new RuntimeException('Số đêm gia hạn phải từ 1 đến 30 đêm.');
        }

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare('SELECT * FROM bookings WHERE id = :id FOR UPDATE');
            $st->execute(['id' => $bookingId]);
            $b = $st->fetch();
            if (!$b) {
                throw new RuntimeException('Không tìm thấy đơn đặt phòng.');
            }
            if ($userId !== null && (int)$b['user_id'] !== $userId) {
                throw new RuntimeException('Bạn không có quyền thao tác trên đơn đặt phòng này.');
            }

            if (!in_array($b['booking_status'], ['pending_payment', 'pending_hotel_payment', 'confirmed', 'checked_in'], true)) {
                throw new RuntimeException('Chỉ có thể gia hạn lưu trú cho đơn chưa hoàn tất hoặc chưa hủy.');
            }

            $oldCheckOut = (string)$b['check_out'];
            $newCheckOut = date('Y-m-d', strtotime($oldCheckOut . " +{$extraNights} days"));

            $roomsStmt = $this->db->prepare(
                "SELECT br.*, r.room_number, r.floor_number, r.room_type_id, r.status AS room_status
                 FROM booking_rooms br
                 INNER JOIN rooms r ON r.id = br.room_id
                 WHERE br.booking_id = :id
                 FOR UPDATE"
            );
            $roomsStmt->execute(['id' => $bookingId]);
            $rooms = $roomsStmt->fetchAll();
            if (empty($rooms)) {
                throw new RuntimeException('Đơn đặt phòng chưa được gán phòng cụ thể.');
            }

            $blockStatuses = self::BOOKING_BLOCK_STATUSES;
            $conflictStmt = $this->db->prepare(
                "SELECT b.check_in, b.check_out
                 FROM booking_rooms br
                 INNER JOIN bookings b ON b.id = br.booking_id
                 WHERE br.room_id = :room_id
                   AND br.booking_id <> :booking_id
                   AND b.booking_status IN $blockStatuses
                   AND (b.check_in < :new_check_out AND b.check_out > :old_check_out)
                 LIMIT 1"
            );

            $addedAmount = 0.0;
            foreach ($rooms as $r) {
                if (($r['room_status'] ?? 'available') !== 'available') {
                    throw new RuntimeException(
                        'Phòng ' . ($r['room_number'] ?? '') . ' hiện đang bảo trì/tạm khóa. Vui lòng liên hệ Lễ tân 024 3333 1000 để được hỗ trợ chuyển phòng.'
                    );
                }
                $conflictStmt->execute([
                    'room_id' => (int)$r['room_id'],
                    'booking_id' => $bookingId,
                    'old_check_out' => $oldCheckOut,
                    'new_check_out' => $newCheckOut,
                ]);
                if ($conflictStmt->fetch()) {
                    throw new RuntimeException(
                        'Phòng ' . ($r['room_number'] ?? '') . ' đã có khách đặt trong khoảng thời gian gia hạn ('
                        . date('d/m/Y', strtotime($oldCheckOut)) . ' – ' . date('d/m/Y', strtotime($newCheckOut))
                        . '). Quý khách có thể đặt đơn mới cho hạng phòng còn trống hoặc liên hệ Lễ tân 024 3333 1000 để được sắp xếp đổi phòng.'
                    );
                }

                $qty = max(1, (int)($r['quantity'] ?? 1));
                $extPricing = (new RoomType())->calculateStayPricing((int)$r['room_type_id'], $oldCheckOut, $newCheckOut, $qty);
                $roomAdded = (float)$extPricing['room_subtotal'];
                if ($roomAdded <= 0) {
                    $roomAdded = (float)$r['price_per_night'] * $qty * $extraNights;
                }
                $addedAmount += $roomAdded;

                $updRoom = $this->db->prepare('UPDATE booking_rooms SET subtotal = subtotal + :added WHERE id = :id');
                $updRoom->execute(['added' => $roomAdded, 'id' => (int)$r['id']]);
            }

            $oldTotal = (float)$b['total_amount'];
            $newTotal = $oldTotal + $addedAmount;
            $newNights = (int)$b['number_of_nights'] + $extraNights;
            $newSubtotal = (float)$b['subtotal'] + $addedAmount;

            $paymentStatus = (string)$b['payment_status'];
            $depositAmount = (float)($b['deposit_amount'] ?? 0);
            $remainingAmount = (float)($b['remaining_amount'] ?? 0);

            if ($paymentStatus === 'paid') {
                $depositAmount = $oldTotal;
                $remainingAmount = $addedAmount;
                $paymentStatus = 'partially_paid';
            } elseif ($paymentStatus === 'partially_paid') {
                $remainingAmount = max(0.0, $remainingAmount + $addedAmount);
            } else {
                $remainingAmount = $newTotal;
            }

            $extendNote = '[Gia hạn lưu trú: +' . $extraNights . ' đêm đến ' . date('d/m/Y', strtotime($newCheckOut)) . ' (+' . number_format($addedAmount, 0, ',', '.') . ' ₫)]';
            $existingReq = trim((string)($b['special_request'] ?? ''));
            $newSpecialReq = $existingReq !== '' ? ($existingReq . "\n" . $extendNote) : $extendNote;

            $updBooking = $this->db->prepare(
                "UPDATE bookings
                 SET check_out = :check_out,
                     number_of_nights = :nights,
                     subtotal = :subtotal,
                     total_amount = :total_amount,
                     deposit_amount = :deposit_amount,
                     remaining_amount = :remaining_amount,
                     payment_status = :payment_status,
                     special_request = :special_request
                 WHERE id = :id"
            );
            $updBooking->execute([
                'check_out' => $newCheckOut,
                'nights' => $newNights,
                'subtotal' => $newSubtotal,
                'total_amount' => $newTotal,
                'deposit_amount' => $depositAmount,
                'remaining_amount' => $remainingAmount,
                'payment_status' => $paymentStatus,
                'special_request' => $newSpecialReq,
                'id' => $bookingId,
            ]);

            $this->db->commit();
            return [
                'extra_nights' => $extraNights,
                'new_check_out' => $newCheckOut,
                'added_amount' => $addedAmount,
                'new_total' => $newTotal,
                'remaining_amount' => $remainingAmount,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function setStatus(int $id, string $status): void
    {
        $this->db->prepare('UPDATE bookings SET booking_status=:status WHERE id=:id')
            ->execute(['status' => $status, 'id' => $id]);
    }
}
