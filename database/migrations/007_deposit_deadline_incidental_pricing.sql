-- Migration 007: 24h deposit deadline, in-room incidental/damage charges, weekend & peak-season pricing
ALTER TABLE bookings
    ADD COLUMN deposit_deadline DATETIME NULL AFTER remaining_amount,
    ADD COLUMN incidental_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER service_amount;

ALTER TABLE room_types
    ADD COLUMN weekend_surcharge_percent DECIMAL(5,2) NOT NULL DEFAULT 20.00 AFTER base_price;

CREATE TABLE IF NOT EXISTS booking_incidental_charges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id BIGINT UNSIGNED NOT NULL,
    charge_type ENUM('in_room_service','damage_fee') NOT NULL DEFAULT 'in_room_service',
    description VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_incidental_booking (booking_id),
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seasonal_pricing_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    surcharge_percent DECIMAL(5,2) NOT NULL DEFAULT 25.00,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_season_dates (status, start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO seasonal_pricing_rules (id, name, start_date, end_date, surcharge_percent, status) VALUES
(1, 'Mùa cao điểm Hè 2026', '2026-06-01', '2026-08-31', 25.00, 'active'),
(2, 'Mùa cao điểm Giáng sinh & Năm mới', '2026-12-20', '2027-01-05', 35.00, 'active'),
(3, 'Kỳ nghỉ Lễ 30/04 - 01/05', '2027-04-29', '2027-05-03', 30.00, 'active')
ON DUPLICATE KEY UPDATE name = VALUES(name);
