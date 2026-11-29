-- Bổ sung tách người lớn/trẻ em, tiền cọc và thời gian thực tế nhận/trả phòng.
-- Chạy trên database hiện hữu sau khi backup.
ALTER TABLE bookings
    ADD COLUMN total_adults TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER total_guests,
    ADD COLUMN total_children TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER total_adults,
    ADD COLUMN children_ages VARCHAR(100) DEFAULT NULL AFTER total_children,
    ADD COLUMN deposit_amount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER total_amount,
    ADD COLUMN remaining_amount DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER deposit_amount,
    ADD COLUMN actual_check_in DATETIME DEFAULT NULL AFTER confirmed_at,
    ADD COLUMN actual_check_out DATETIME DEFAULT NULL AFTER actual_check_in;

ALTER TABLE bookings
    MODIFY payment_status ENUM('unpaid','partially_paid','paid','failed','refunded') DEFAULT 'unpaid';

ALTER TABLE payments
    ADD COLUMN payment_type ENUM('deposit','balance','full') NOT NULL DEFAULT 'full' AFTER payment_method;

UPDATE bookings
SET total_adults = total_guests,
    total_children = 0,
    deposit_amount = CASE WHEN payment_status IN ('paid','partially_paid') THEN total_amount ELSE 0 END,
    remaining_amount = CASE WHEN payment_status = 'paid' THEN 0 ELSE total_amount END
WHERE total_adults = 1 AND total_children = 0;
