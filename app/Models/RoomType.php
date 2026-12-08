<?php
declare(strict_types=1);

final class RoomType extends Model
{
    private const BOOKING_BLOCK_STATUSES = "('pending_payment','pending_hotel_payment','confirmed','checked_in')";

    public function all(string $keyword = '', string $hotelId = '', string $status = ''): array
    {
        $where = [];
        $params = [];
        if ($keyword !== '') {
            $where[] = '(rt.name LIKE :q_name OR rt.bed_type LIKE :q_bed OR rt.description LIKE :q_desc)';
            $like = '%' . $keyword . '%';
            $params['q_name'] = $like;
            $params['q_bed'] = $like;
            $params['q_desc'] = $like;
        }
        if ($hotelId !== '' && ctype_digit($hotelId)) {
            $where[] = 'rt.hotel_id = :hotel_id';
            $params['hotel_id'] = (int) $hotelId;
        }
        if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'rt.status = :status';
            $params['status'] = $status;
        }
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT rt.*, h.name AS hotel_name,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id) AS room_count,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND r.status = 'available' AND {$floorRangeSql}) AS available_room_count,
                       (SELECT COUNT(*) FROM room_images ri WHERE ri.room_type_id = rt.id) AS image_count,
                       (SELECT COUNT(*) FROM room_type_amenities rta WHERE rta.room_type_id = rt.id) AS amenity_count
                FROM room_types rt INNER JOIN hotels h ON h.id = rt.hotel_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY rt.base_price ASC, rt.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $defaultCheckIn = date('Y-m-d', strtotime('+1 day'));
        $defaultCheckOut = date('Y-m-d', strtotime('+2 days'));
        foreach ($rows as &$row) {
            $freeCount = $this->checkAvailableRoomsCount((int)$row['id'], $defaultCheckIn, $defaultCheckOut);
            $row['free_available_count'] = $freeCount;
            $row['booked_room_count'] = max(0, (int)$row['available_room_count'] - $freeCount);
        }
        return $rows;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM room_types WHERE id=:id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        $allowPrebooking = isset($data['allow_prebooking']) ? (int)(bool)$data['allow_prebooking'] : 1;
        $weekendSurcharge = isset($data['weekend_surcharge_percent']) ? max(0.0, min(200.0, (float)$data['weekend_surcharge_percent'])) : 20.0;
        $payload = [
            'hotel_id' => $data['hotel_id'],
            'name' => $data['name'],
            'description' => $data['description'],
            'area' => $data['area'],
            'max_guests' => $data['max_guests'],
            'bed_type' => $data['bed_type'],
            'base_price' => $data['base_price'],
            'weekend_surcharge_percent' => $weekendSurcharge,
            'thumbnail' => $data['thumbnail'],
            'status' => $data['status'],
            'allow_prebooking' => $allowPrebooking,
        ];
        if ($id) {
            $stmt = $this->db->prepare(
                "UPDATE room_types SET hotel_id=:hotel_id,name=:name,description=:description,
                 area=:area,max_guests=:max_guests,bed_type=:bed_type,base_price=:base_price,
                 weekend_surcharge_percent=:weekend_surcharge_percent,
                 thumbnail=:thumbnail,status=:status,allow_prebooking=:allow_prebooking WHERE id=:id"
            );
            $stmt->execute($payload + ['id' => $id]);
            return $id;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO room_types (hotel_id,name,description,area,max_guests,bed_type,base_price,weekend_surcharge_percent,thumbnail,status,allow_prebooking)
             VALUES (:hotel_id,:name,:description,:area,:max_guests,:bed_type,:base_price,:weekend_surcharge_percent,:thumbnail,:status,:allow_prebooking)"
        );
        $stmt->execute($payload);
        return (int) $this->db->lastInsertId();
    }

    public function toggleStatus(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE room_types SET status = IF(status='active','inactive','active') WHERE id=:id"
        );
        $stmt->execute(['id' => $id]);
    }

    public function togglePrebooking(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE room_types SET allow_prebooking = IF(allow_prebooking=1,0,1) WHERE id=:id"
        );
        $stmt->execute(['id' => $id]);
    }

    // Client-facing methods
    public function getFeatured(int $limit = 6): array
    {
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT rt.*, h.name AS hotel_name, h.address AS hotel_address,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND r.status = 'available' AND {$floorRangeSql}) AS total_rooms,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND {$floorRangeSql}) AS total_physical_rooms,
                       (SELECT GROUP_CONCAT(DISTINCT r.floor_number ORDER BY r.floor_number ASC SEPARATOR ', ') FROM rooms r WHERE r.room_type_id = rt.id AND {$floorRangeSql} AND r.status = 'available') AS floor_list,
                       (SELECT AVG(rating) FROM reviews rev WHERE rev.room_type_id = rt.id AND rev.status = 'approved') AS avg_rating,
                       (SELECT COUNT(*) FROM reviews rev WHERE rev.room_type_id = rt.id AND rev.status = 'approved') AS review_count
                FROM room_types rt
                INNER JOIN hotels h ON h.id = rt.hotel_id
                WHERE rt.status = 'active' AND h.status = 'active'
                ORDER BY rt.base_price ASC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $roomTypes = $stmt->fetchAll();

        $defaultCheckIn = date('Y-m-d', strtotime('+1 day'));
        $defaultCheckOut = date('Y-m-d', strtotime('+2 days'));
        foreach ($roomTypes as &$rt) {
            $rt['amenities'] = $this->getAmenities((int)$rt['id']);
            $rt['available_count'] = $this->checkAvailableRoomsCount((int)$rt['id'], $defaultCheckIn, $defaultCheckOut);
            $rt['next_available'] = ($rt['available_count'] === 0 && !empty($rt['allow_prebooking']))
                ? $this->findNextAvailableDates((int)$rt['id'], $defaultCheckIn)
                : null;
        }
        return $roomTypes;
    }

    public function getActiveList(array $filters = []): array
    {
        $where = ["rt.status = 'active'", "h.status = 'active'"];
        $params = [];

        if (!empty($filters['hotel_id']) && ctype_digit((string)$filters['hotel_id'])) {
            $where[] = 'rt.hotel_id = :hotel_id';
            $params['hotel_id'] = (int)$filters['hotel_id'];
        }

        if (!empty($filters['guests']) && ctype_digit((string)$filters['guests'])) {
            $where[] = 'rt.max_guests >= :guests';
            $params['guests'] = (int)$filters['guests'];
        }

        if (!empty($filters['keyword'])) {
            $where[] = '(rt.name LIKE :kw_name OR rt.bed_type LIKE :kw_bed OR rt.description LIKE :kw_desc)';
            $term = '%' . $filters['keyword'] . '%';
            $params['kw_name'] = $term;
            $params['kw_bed'] = $term;
            $params['kw_desc'] = $term;
        }

        if (!empty($filters['min_price']) && is_numeric($filters['min_price'])) {
            $where[] = 'rt.base_price >= :min_price';
            $params['min_price'] = (float)$filters['min_price'];
        }

        if (!empty($filters['max_price']) && is_numeric($filters['max_price'])) {
            $where[] = 'rt.base_price <= :max_price';
            $params['max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['bed_type'])) {
            $where[] = 'rt.bed_type LIKE :bed_type';
            $params['bed_type'] = '%' . $filters['bed_type'] . '%';
        }

        if (!empty($filters['floor']) && ctype_digit((string)$filters['floor'])) {
            $where[] = "EXISTS (SELECT 1 FROM rooms rf WHERE rf.room_type_id = rt.id AND rf.floor_number = :floor AND rf.floor_number BETWEEN " . Room::MIN_FLOOR . " AND " . Room::MAX_FLOOR . " AND rf.status = 'available')";
            $params['floor'] = (int)$filters['floor'];
        }

        if (!empty($filters['amenity_id']) && ctype_digit((string)$filters['amenity_id'])) {
            $where[] = "EXISTS (SELECT 1 FROM room_type_amenities rta WHERE rta.room_type_id = rt.id AND rta.amenity_id = :amenity_id)";
            $params['amenity_id'] = (int)$filters['amenity_id'];
        }

        $sortMap = [
            'price_asc' => 'rt.base_price ASC, rt.id ASC',
            'price_desc' => 'rt.base_price DESC, rt.id ASC',
            'rating_desc' => 'COALESCE(avg_rating, 0) DESC, review_count DESC, rt.base_price ASC',
            'area_desc' => 'rt.area DESC, rt.base_price ASC',
        ];
        $sortKey = (string)($filters['sort'] ?? 'price_asc');
        $orderSql = $sortMap[$sortKey] ?? $sortMap['price_asc'];

        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT rt.*, h.name AS hotel_name, h.address AS hotel_address,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND r.status = 'available' AND {$floorRangeSql}) AS total_rooms,
                       (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND {$floorRangeSql}) AS total_physical_rooms,
                       (SELECT GROUP_CONCAT(DISTINCT r.floor_number ORDER BY r.floor_number ASC SEPARATOR ', ') FROM rooms r WHERE r.room_type_id = rt.id AND {$floorRangeSql} AND r.status = 'available') AS floor_list,
                       (SELECT AVG(rating) FROM reviews rev WHERE rev.room_type_id = rt.id AND rev.status = 'approved') AS avg_rating,
                       (SELECT COUNT(*) FROM reviews rev WHERE rev.room_type_id = rt.id AND rev.status = 'approved') AS review_count
                FROM room_types rt
                INNER JOIN hotels h ON h.id = rt.hotel_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY {$orderSql}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();

        $checkIn = $filters['check_in'] ?? null;
        $checkOut = $filters['check_out'] ?? null;
        $hasDateFilter = !empty($checkIn) && !empty($checkOut);
        $defaultCheckIn = date('Y-m-d', strtotime('+1 day'));
        $defaultCheckOut = date('Y-m-d', strtotime('+2 days'));

        foreach ($results as &$item) {
            $item['amenities'] = $this->getAmenities((int)$item['id']);
            if ($hasDateFilter) {
                $item['available_count'] = $this->checkAvailableRoomsCount((int)$item['id'], $checkIn, $checkOut);
            } else {
                $item['available_count'] = $this->checkAvailableRoomsCount((int)$item['id'], $defaultCheckIn, $defaultCheckOut);
            }
            $item['next_available'] = ($item['available_count'] === 0 && !empty($item['allow_prebooking']))
                ? $this->findNextAvailableDates((int)$item['id'], $hasDateFilter ? $checkIn : $defaultCheckIn)
                : null;
        }
        unset($item);

        if (!empty($filters['only_available'])) {
            $results = array_values(array_filter($results, static fn(array $r): bool => (int)($r['available_count'] ?? 0) > 0));
        }

        return $results;
    }

    public function findWithDetails(int $id): ?array
    {
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $stmt = $this->db->prepare(
            "SELECT rt.*, h.name AS hotel_name, h.address AS hotel_address, h.phone AS hotel_phone,
                    h.email AS hotel_email, h.star_rating AS hotel_stars, h.check_in_time, h.check_out_time,
                    (SELECT COUNT(*) FROM rooms r WHERE r.room_type_id = rt.id AND r.status = 'available' AND {$floorRangeSql}) AS total_rooms
             FROM room_types rt
             INNER JOIN hotels h ON h.id = rt.hotel_id
             WHERE rt.id = :id AND rt.status = 'active'
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $room = $stmt->fetch();
        if (!$room) {
            return null;
        }

        $room['amenities'] = $this->getAmenities($id);
        $room['images'] = $this->getImages($id);
        return $room;
    }

    public function getAmenities(int $roomTypeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT a.* FROM amenities a
             INNER JOIN room_type_amenities rta ON rta.amenity_id = a.id
             WHERE rta.room_type_id = :room_type_id
             ORDER BY a.id ASC"
        );
        $stmt->execute(['room_type_id' => $roomTypeId]);
        return $stmt->fetchAll();
    }

    public function getImages(int $roomTypeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM room_images WHERE room_type_id = :room_type_id ORDER BY is_thumbnail DESC, id ASC"
        );
        $stmt->execute(['room_type_id' => $roomTypeId]);
        return $stmt->fetchAll();
    }

    public function getGalleryImages(int $roomTypeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM room_images WHERE room_type_id = :room_type_id AND is_thumbnail = 0 ORDER BY id ASC"
        );
        $stmt->execute(['room_type_id' => $roomTypeId]);
        return $stmt->fetchAll();
    }

    public function addGalleryImage(int $roomTypeId, string $imageUrl): void
    {
        $imageUrl = trim($imageUrl);
        if ($imageUrl === '') {
            return;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO room_images (room_type_id, image_url, is_thumbnail) VALUES (:room_type_id, :image_url, 0)"
        );
        $stmt->execute([
            'room_type_id' => $roomTypeId,
            'image_url' => $imageUrl,
        ]);
    }

    public function deleteGalleryImages(int $roomTypeId, array $imageIds): void
    {
        $ids = array_values(array_filter(array_map('intval', $imageIds), fn(int $id): bool => $id > 0));
        if (empty($ids)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "DELETE FROM room_images WHERE room_type_id = ? AND is_thumbnail = 0 AND id IN ($placeholders)"
        );
        $stmt->execute(array_merge([$roomTypeId], $ids));
    }

    public function allAmenities(): array
    {
        $stmt = $this->db->query("SELECT * FROM amenities ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function getAmenityIds(int $roomTypeId): array
    {
        $stmt = $this->db->prepare("SELECT amenity_id FROM room_type_amenities WHERE room_type_id = :room_type_id");
        $stmt->execute(['room_type_id' => $roomTypeId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function syncAmenities(int $roomTypeId, array $amenityIds): void
    {
        $validIds = array_values(array_unique(array_filter(array_map('intval', $amenityIds), fn(int $id): bool => $id > 0)));
        $del = $this->db->prepare("DELETE FROM room_type_amenities WHERE room_type_id = :room_type_id");
        $del->execute(['room_type_id' => $roomTypeId]);

        if (!empty($validIds)) {
            $ins = $this->db->prepare(
                "INSERT IGNORE INTO room_type_amenities (room_type_id, amenity_id) VALUES (:room_type_id, :amenity_id)"
            );
            foreach ($validIds as $amenityId) {
                $ins->execute([
                    'room_type_id' => $roomTypeId,
                    'amenity_id' => $amenityId,
                ]);
            }
        }
    }

    public function checkAvailableRoomsCount(int $roomTypeId, string $checkIn, string $checkOut): int
    {
        Booking::expireUnpaidDepositsStatic();
        $blockStatuses = self::BOOKING_BLOCK_STATUSES;
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT COUNT(*) FROM rooms r
                WHERE r.room_type_id = :room_type_id
                  AND r.status = 'available'
                  AND {$floorRangeSql}
                  AND NOT EXISTS (
                      SELECT 1 FROM booking_rooms br
                      INNER JOIN bookings b ON b.id = br.booking_id
                      WHERE br.room_id = r.id
                        AND b.booking_status IN $blockStatuses
                        AND (b.check_in < :check_out AND b.check_out > :check_in)
                  )";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'room_type_id' => $roomTypeId,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
        return (int)$stmt->fetchColumn();
    }

    public function findAvailableRoom(int $roomTypeId, string $checkIn, string $checkOut): ?array
    {
        $blockStatuses = self::BOOKING_BLOCK_STATUSES;
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT r.* FROM rooms r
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
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'room_type_id' => $roomTypeId,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
        return $stmt->fetch() ?: null;
    }

    public function getActiveFloors(): array
    {
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $stmt = $this->db->query(
            "SELECT DISTINCT r.floor_number
             FROM rooms r
             INNER JOIN room_types rt ON rt.id = r.room_type_id
             WHERE {$floorRangeSql} AND r.status = 'available' AND rt.status = 'active'
             ORDER BY r.floor_number ASC"
        );
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getAvailableFloors(int $roomTypeId, string $checkIn, string $checkOut): array
    {
        $blockStatuses = self::BOOKING_BLOCK_STATUSES;
        $floorRangeSql = 'r.floor_number BETWEEN ' . Room::MIN_FLOOR . ' AND ' . Room::MAX_FLOOR;
        $sql = "SELECT r.floor_number, COUNT(*) AS available_count
                FROM rooms r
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
                GROUP BY r.floor_number
                ORDER BY r.floor_number ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'room_type_id' => $roomTypeId,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);
        return $stmt->fetchAll();
    }

    public function getAvailableRoomCount(int $roomTypeId): int
    {
        return $this->checkAvailableRoomsCount(
            $roomTypeId,
            date('Y-m-d', strtotime('+1 day')),
            date('Y-m-d', strtotime('+2 days'))
        );
    }

    public function findNextAvailableDates(int $roomTypeId, string $fromDate = '', int $nights = 1, int $maxLookaheadDays = 30): ?array
    {
        $nights = max(1, $nights);
        $start = $fromDate !== '' ? strtotime($fromDate) : strtotime('+1 day');
        if ($start === false) {
            $start = strtotime('+1 day');
        }

        for ($i = 0; $i <= $maxLookaheadDays; $i++) {
            $ci = date('Y-m-d', strtotime("+{$i} days", $start));
            $co = date('Y-m-d', strtotime("+{$nights} days", strtotime($ci)));
            if ($this->checkAvailableRoomsCount($roomTypeId, $ci, $co) > 0) {
                return ['check_in' => $ci, 'check_out' => $co];
            }
        }
        return null;
    }

    /**
     * Adjust the number of unbooked 'available' rooms for a room type safely inside a transaction.
     * Reactivates paused rooms or creates new physical rooms when increasing;
     * pauses unbooked available rooms ('maintenance') when decreasing.
     */
    public function adjustAvailableRooms(int $roomTypeId, int $targetAvailable): array
    {
        if ($targetAvailable < 0 || $targetAvailable > 100) {
            throw new RuntimeException('Số lượng phòng trống phải nằm trong khoảng từ 0 đến 100.');
        }

        $ownTx = !$this->db->inTransaction();
        if ($ownTx) {
            $this->db->beginTransaction();
        }

        try {
            $rtStmt = $this->db->prepare('SELECT id, name FROM room_types WHERE id = :id FOR UPDATE');
            $rtStmt->execute(['id' => $roomTypeId]);
            $roomType = $rtStmt->fetch();
            if (!$roomType) {
                throw new RuntimeException('Không tìm thấy hạng phòng.');
            }

            $roomsStmt = $this->db->prepare(
                "SELECT r.id, r.room_number, r.floor_number, r.status,
                        EXISTS(
                            SELECT 1 FROM booking_rooms br
                            INNER JOIN bookings b ON b.id = br.booking_id
                            WHERE br.room_id = r.id
                              AND b.booking_status IN " . self::BOOKING_BLOCK_STATUSES . "
                              AND b.check_out > CURDATE()
                        ) AS is_booked
                 FROM rooms r
                 WHERE r.room_type_id = :rtid
                 ORDER BY r.id ASC
                 FOR UPDATE"
            );
            $roomsStmt->execute(['rtid' => $roomTypeId]);
            $allRooms = $roomsStmt->fetchAll();

            $freeAvailable = [];
            $reusableRooms = [];
            $defaultFloor = Room::MIN_FLOOR;

            foreach ($allRooms as $r) {
                $floorVal = $r['floor_number'] !== null ? (int)$r['floor_number'] : null;
                if (!Room::isValidOperatingFloor($floorVal)) {
                    continue;
                }
                $defaultFloor = $floorVal;
                if ($r['status'] === 'available') {
                    if ((int)$r['is_booked'] === 0) {
                        $freeAvailable[] = $r;
                    }
                } else {
                    $reusableRooms[] = $r;
                }
            }

            $currentAvailable = count($freeAvailable);
            $reactivated = 0;
            $added = 0;
            $paused = 0;

            if ($targetAvailable > $currentAvailable) {
                $needed = $targetAvailable - $currentAvailable;

                if ($reusableRooms) {
                    $upd = $this->db->prepare("UPDATE rooms SET status = 'available' WHERE id = :id");
                    foreach ($reusableRooms as $rr) {
                        if ($needed <= 0) {
                            break;
                        }
                        $upd->execute(['id' => (int)$rr['id']]);
                        $reactivated++;
                        $needed--;
                    }
                }

                if ($needed > 0) {
                    $prefix = 'R' . $roomTypeId . '-';
                    $words = preg_split('/\s+/', trim((string)$roomType['name'])) ?: [];
                    $initials = '';
                    foreach ($words as $w) {
                        $ch = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $w) ?? '');
                        if ($ch !== '') {
                            $initials .= $ch[0];
                        }
                    }
                    if ($initials !== '') {
                        $prefix = substr($initials, 0, 4) . $roomTypeId . '-';
                    }

                    $checkNum = $this->db->prepare('SELECT 1 FROM rooms WHERE room_number = :num LIMIT 1');
                    $insRoom = $this->db->prepare(
                        "INSERT INTO rooms (room_type_id, room_number, floor_number, status, note)
                         VALUES (:rtid, :num, :floor, 'available', :note)"
                    );

                    $seq = 1;
                    while ($needed > 0) {
                        do {
                            $candidate = $prefix . str_pad((string)$seq, 2, '0', STR_PAD_LEFT);
                            $seq++;
                            $checkNum->execute(['num' => $candidate]);
                        } while ($checkNum->fetchColumn());

                        $insRoom->execute([
                            'rtid' => $roomTypeId,
                            'num' => $candidate,
                            'floor' => $defaultFloor,
                            'note' => 'Tạo từ điều chỉnh phòng trống trong Admin',
                        ]);
                        $added++;
                        $needed--;
                    }
                }
            } elseif ($targetAvailable < $currentAvailable) {
                $reduce = $currentAvailable - $targetAvailable;
                $toPause = array_slice(array_reverse($freeAvailable), 0, $reduce);
                $upd = $this->db->prepare("UPDATE rooms SET status = 'maintenance' WHERE id = :id");
                foreach ($toPause as $pr) {
                    $upd->execute(['id' => (int)$pr['id']]);
                    $paused++;
                }
            }

            if ($ownTx) {
                $this->db->commit();
            }

            return [
                'available' => $targetAvailable,
                'reactivated' => $reactivated,
                'added' => $added,
                'paused' => $paused,
            ];
        } catch (Throwable $e) {
            if ($ownTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getActiveSeasonalRules(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM seasonal_pricing_rules WHERE status = 'active' ORDER BY start_date ASC, id ASC"
        );
        return $stmt->fetchAll();
    }

    public function getAllSeasonalRules(): array
    {
        $stmt = $this->db->query("SELECT * FROM seasonal_pricing_rules ORDER BY start_date ASC, id ASC");
        return $stmt->fetchAll();
    }

    public function findSeasonalRule(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM seasonal_pricing_rules WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function saveSeasonalRule(array $data, ?int $id = null): int
    {
        $payload = [
            'name' => trim((string)$data['name']),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'surcharge_percent' => (float)$data['surcharge_percent'],
            'status' => in_array($data['status'] ?? '', ['active', 'inactive'], true) ? $data['status'] : 'active',
        ];
        if ($id) {
            $stmt = $this->db->prepare(
                "UPDATE seasonal_pricing_rules
                 SET name = :name, start_date = :start_date, end_date = :end_date,
                     surcharge_percent = :surcharge_percent, status = :status
                 WHERE id = :id"
            );
            $stmt->execute($payload + ['id' => $id]);
            return $id;
        }
        $stmt = $this->db->prepare(
            "INSERT INTO seasonal_pricing_rules (name, start_date, end_date, surcharge_percent, status)
             VALUES (:name, :start_date, :end_date, :surcharge_percent, :status)"
        );
        $stmt->execute($payload);
        return (int)$this->db->lastInsertId();
    }

    public function toggleSeasonalRule(int $id): void
    {
        $this->db->prepare("UPDATE seasonal_pricing_rules SET status = IF(status='active','inactive','active') WHERE id = :id")
            ->execute(['id' => $id]);
    }

    public function deleteSeasonalRule(int $id): void
    {
        $this->db->prepare("DELETE FROM seasonal_pricing_rules WHERE id = :id")->execute(['id' => $id]);
    }

    public function calculateStayPricing(int $roomTypeId, string $checkIn, string $checkOut, int $roomQuantity = 1): array
    {
        $rt = $this->find($roomTypeId);
        if (!$rt) {
            return [
                'nights' => 1,
                'single_room_subtotal' => 0.0,
                'room_subtotal' => 0.0,
                'avg_night_price' => 0.0,
                'weekend_surcharge_percent' => 20.0,
                'breakdown' => [],
            ];
        }

        $base = (float)$rt['base_price'];
        $weekendPctConfigured = (float)($rt['weekend_surcharge_percent'] ?? 20.0);
        $rules = $this->getActiveSeasonalRules();

        $inDt = new DateTimeImmutable($checkIn);
        $outDt = new DateTimeImmutable($checkOut);
        $nights = max(1, (int)$inDt->diff($outDt)->days);

        $viDays = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật'];
        $breakdown = [];
        $singleRoomSubtotal = 0.0;

        for ($i = 0; $i < $nights; $i++) {
            $cur = $inDt->modify("+{$i} days");
            $dateStr = $cur->format('Y-m-d');
            $dow = (int)$cur->format('N');
            $isWeekend = in_array($dow, [5, 6, 7], true);
            $weekendPct = $isWeekend ? $weekendPctConfigured : 0.0;

            $seasonPct = 0.0;
            $seasonName = null;
            foreach ($rules as $rule) {
                if ($dateStr >= $rule['start_date'] && $dateStr <= $rule['end_date']) {
                    if ((float)$rule['surcharge_percent'] > $seasonPct) {
                        $seasonPct = (float)$rule['surcharge_percent'];
                        $seasonName = $rule['name'];
                    }
                }
            }

            $nightPrice = (float)round($base * (1 + $weekendPct / 100) * (1 + $seasonPct / 100), 0);
            $singleRoomSubtotal += $nightPrice;

            $tags = [];
            if ($isWeekend && $weekendPct > 0) {
                $tags[] = 'Cuối tuần +' . rtrim(rtrim(number_format($weekendPct, 2, '.', ''), '0'), '.') . '%';
            } else {
                $tags[] = 'Ngày thường';
            }
            if ($seasonName !== null && $seasonPct > 0) {
                $tags[] = $seasonName . ' +' . rtrim(rtrim(number_format($seasonPct, 2, '.', ''), '0'), '.') . '%';
            }

            $breakdown[] = [
                'date' => $dateStr,
                'display_date' => $viDays[$dow] . ' ' . $cur->format('d/m'),
                'is_weekend' => $isWeekend,
                'weekend_percent' => $weekendPct,
                'season_name' => $seasonName,
                'season_percent' => $seasonPct,
                'label' => implode(' · ', $tags),
                'price' => $nightPrice,
            ];
        }

        $roomQuantity = max(1, $roomQuantity);
        return [
            'nights' => $nights,
            'single_room_subtotal' => $singleRoomSubtotal,
            'room_subtotal' => $singleRoomSubtotal * $roomQuantity,
            'avg_night_price' => round($singleRoomSubtotal / $nights, 0),
            'weekend_surcharge_percent' => $weekendPctConfigured,
            'breakdown' => $breakdown,
        ];
    }
}
