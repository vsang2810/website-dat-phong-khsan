<?php
declare(strict_types=1);

final class Review extends Model
{
    public function getByRoomType(int $roomTypeId, int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT rev.*, u.full_name AS guest_name, u.avatar
             FROM reviews rev
             INNER JOIN users u ON u.id = rev.user_id
             WHERE rev.room_type_id = :room_type_id AND rev.status = 'approved'
             ORDER BY rev.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':room_type_id', $roomTypeId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getFeaturedReviews(int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT rev.*, u.full_name AS guest_name, u.avatar, rt.name AS room_name
             FROM reviews rev
             INNER JOIN users u ON u.id = rev.user_id
             INNER JOIN room_types rt ON rt.id = rev.room_type_id
             WHERE rev.status = 'approved' AND rev.rating >= 4
             ORDER BY rev.rating DESC, rev.created_at DESC
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getEligibleBookingsForUserRoomType(int $userId, int $roomTypeId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT b.id, b.booking_code, b.check_in, b.check_out
             FROM bookings b
             INNER JOIN booking_rooms br ON br.booking_id = b.id
             INNER JOIN rooms r ON r.id = br.room_id
             WHERE b.user_id = :user_id
               AND r.room_type_id = :room_type_id
               AND b.booking_status IN ('completed', 'checked_in')
               AND NOT EXISTS (
                   SELECT 1 FROM reviews rev WHERE rev.booking_id = b.id
               )
             ORDER BY b.check_out DESC, b.id DESC"
        );
        $stmt->execute([
            'user_id' => $userId,
            'room_type_id' => $roomTypeId,
        ]);
        return $stmt->fetchAll();
    }

    public function create(int $bookingId, int $userId, int $roomTypeId, int $rating, string $comment): int
    {
        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Số sao đánh giá phải từ 1 đến 5.');
        }
        $comment = trim($comment);
        if ($comment === '') {
            throw new RuntimeException('Vui lòng nhập nội dung nhận xét.');
        }

        $check = $this->db->prepare(
            "SELECT b.id
             FROM bookings b
             INNER JOIN booking_rooms br ON br.booking_id = b.id
             INNER JOIN rooms r ON r.id = br.room_id
             WHERE b.id = :booking_id
               AND b.user_id = :user_id
               AND r.room_type_id = :room_type_id
               AND b.booking_status IN ('completed', 'checked_in')
               AND NOT EXISTS (SELECT 1 FROM reviews rev WHERE rev.booking_id = b.id)
             LIMIT 1"
        );
        $check->execute([
            'booking_id' => $bookingId,
            'user_id' => $userId,
            'room_type_id' => $roomTypeId,
        ]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Đơn đặt phòng không hợp lệ hoặc đã được đánh giá.');
        }

        $stmt = $this->db->prepare(
            "INSERT INTO reviews (booking_id, user_id, room_type_id, rating, comment, status)
             VALUES (:booking_id, :user_id, :room_type_id, :rating, :comment, 'pending')"
        );
        $stmt->execute([
            'booking_id' => $bookingId,
            'user_id' => $userId,
            'room_type_id' => $roomTypeId,
            'rating' => $rating,
            'comment' => $comment,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function getSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS hidden_count,
                COALESCE(ROUND(AVG(CASE WHEN status = 'approved' THEN rating ELSE NULL END), 1), 0) AS avg_rating
             FROM reviews"
        );
        return $stmt->fetch() ?: [
            'total' => 0,
            'pending_count' => 0,
            'approved_count' => 0,
            'hidden_count' => 0,
            'avg_rating' => 0,
        ];
    }

    public function all(string $keyword = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = "(u.full_name LIKE :q_user OR rt.name LIKE :q_room OR b.booking_code LIKE :q_code OR rev.comment LIKE :q_comment)";
            $like = '%' . $keyword . '%';
            $params['q_user'] = $like;
            $params['q_room'] = $like;
            $params['q_code'] = $like;
            $params['q_comment'] = $like;
        }
        if ($status !== '' && in_array($status, ['pending', 'approved', 'hidden'], true)) {
            $where[] = "rev.status = :status";
            $params['status'] = $status;
        }

        $sql = "SELECT rev.*, u.full_name AS guest_name, u.email AS guest_email,
                       rt.name AS room_type_name, b.booking_code
                FROM reviews rev
                INNER JOIN users u ON u.id = rev.user_id
                INNER JOIN room_types rt ON rt.id = rev.room_type_id
                INNER JOIN bookings b ON b.id = rev.booking_id";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY FIELD(rev.status, 'pending', 'approved', 'hidden'), rev.created_at DESC, rev.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): void
    {
        if (!in_array($status, ['pending', 'approved', 'hidden'], true)) {
            throw new RuntimeException('Trạng thái đánh giá không hợp lệ.');
        }
        $stmt = $this->db->prepare("UPDATE reviews SET status = :status WHERE id = :id");
        $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM reviews WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}
