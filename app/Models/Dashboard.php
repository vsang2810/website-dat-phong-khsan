<?php
declare(strict_types=1);

class Dashboard extends Model
{
    public function statistics(): array
    {
        return [
            'bookings' => (int)$this->db->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
            'customers' => (int)$this->db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
            'rooms' => (int)$this->db->query("SELECT COUNT(*) FROM rooms WHERE status <> 'inactive'")->fetchColumn(),
            'revenue' => (float)$this->db->query(
                "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'success'"
            )->fetchColumn(),
        ];
    }

    public function recentBookings(int $limit = 8): array
    {
        $limit = max(1, min($limit, 30));
        return $this->db->query(
            "SELECT b.id, b.booking_code, b.guest_name, b.guest_phone, b.guest_email, b.check_in, b.check_out, b.total_amount,
                    b.booking_status, b.payment_status, b.payment_method,
                    EXISTS(SELECT 1 FROM payments p WHERE p.booking_id = b.id AND p.proof_image IS NOT NULL AND p.proof_image <> '') AS has_proof
             FROM bookings b ORDER BY b.created_at DESC LIMIT {$limit}"
        )->fetchAll();
    }

    public function pendingProofPayments(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));
        return $this->db->query(
            "SELECT p.id, p.booking_id, p.transaction_code, p.amount, p.payment_method, p.payment_status,
                    p.proof_image, p.note, p.created_at,
                    b.booking_code, b.guest_name, b.guest_phone, b.guest_email, b.booking_status
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             WHERE (p.proof_image IS NOT NULL AND p.proof_image <> '')
                OR (p.payment_method = 'online' AND p.payment_status = 'pending')
             ORDER BY (p.payment_status = 'pending') DESC, p.id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    public function bookingStatuses(): array
    {
        return $this->db->query(
            "SELECT booking_status, COUNT(*) AS total
             FROM bookings GROUP BY booking_status ORDER BY total DESC"
        )->fetchAll();
    }
}
