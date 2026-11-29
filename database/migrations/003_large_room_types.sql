-- Thêm các hạng phòng lớn cho gia đình/nhóm đông.
INSERT IGNORE INTO room_types
    (id, hotel_id, name, description, area, max_guests, bed_type, base_price, thumbnail, status)
VALUES
    (5, 1, 'Family Suite', 'Phòng gia đình rộng rãi, có khu vực sinh hoạt chung, phù hợp cho gia đình tối đa 5 khách.', 85, 5, '2 giường đôi + sofa bed', 6500000, 'assets/images/rooms/presidential.jpg', 'active'),
    (6, 1, 'Family Connecting Room', 'Hai không gian phòng kết nối riêng tư, phù hợp nhóm gia đình hoặc bạn bè tối đa 6 khách.', 95, 6, '2 giường đôi + 2 giường đơn', 7800000, 'assets/images/rooms/presidential.jpg', 'active'),
    (7, 1, 'Grand Family Suite', 'Suite gia đình cao cấp với phòng khách riêng, phù hợp đoàn đông tối đa 8 khách.', 150, 8, '3 giường đôi + sofa bed', 15000000, 'assets/images/rooms/presidential.jpg', 'active');

INSERT IGNORE INTO rooms (id, room_type_id, room_number, floor_number, status)
VALUES
    (9, 5, '2101', 21, 'available'),
    (10, 5, '2102', 21, 'available'),
    (11, 6, '2201', 22, 'available'),
    (12, 7, '2301', 23, 'available');

INSERT IGNORE INTO room_type_amenities (room_type_id, amenity_id) VALUES
    (5,1),(5,2),(5,3),(5,4),(5,5),(5,6),
    (6,1),(6,2),(6,3),(6,4),(6,6),
    (7,1),(7,2),(7,3),(7,4),(7,5),(7,6);
