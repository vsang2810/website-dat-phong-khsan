-- Lưu đường dẫn ảnh biên lai/xác nhận chuyển khoản do khách tải lên.
ALTER TABLE payments
    ADD COLUMN proof_image VARCHAR(500) DEFAULT NULL AFTER note;
