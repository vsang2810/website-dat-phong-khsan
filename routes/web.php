<?php
declare(strict_types=1);

// Client / Public Routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/services', [HomeController::class, 'services']);
$router->get('/promotions', [HomeController::class, 'promotions']);
$router->get('/contact', [HomeController::class, 'contact']);
$router->post('/contact', [HomeController::class, 'submitContact']);

// Rooms & Availability
$router->get('/rooms', [ClientRoomController::class, 'index']);
$router->post('/rooms', [ClientRoomController::class, 'index']);
$router->get('/room-detail', [ClientRoomController::class, 'detail']);
$router->post('/reviews/store', [ClientRoomController::class, 'submitReview']);
$router->get('/api/check-availability', [ClientRoomController::class, 'checkAvailability']);
$router->post('/api/wishlist-toggle', [ClientRoomController::class, 'toggleWishlist']);

// Booking Flow & Lookup
$router->get('/booking', [ClientBookingController::class, 'index']);
$router->post('/booking', [ClientBookingController::class, 'index']);
$router->get('/booking/group', [ClientBookingController::class, 'group']);
$router->post('/booking/group', [ClientBookingController::class, 'group']);
$router->post('/booking/group/checkout', [ClientBookingController::class, 'storeGroup']);
$router->post('/booking/checkout', [ClientBookingController::class, 'store']);
$router->get('/booking/pay', [ClientBookingController::class, 'pay']);
$router->post('/booking/upload-proof', [ClientBookingController::class, 'uploadProof']);
$router->get('/booking/success', [ClientBookingController::class, 'success']);
$router->get('/booking/invoice', [ClientBookingController::class, 'invoice']);
$router->get('/booking/lookup', [ClientBookingController::class, 'lookup']);
$router->post('/booking/lookup', [ClientBookingController::class, 'lookup']);
$router->post('/booking/cancel', [ClientBookingController::class, 'cancel']);
$router->post('/booking/extend', [ClientBookingController::class, 'extend']);
$router->post('/api/check-promotion', [ClientBookingController::class, 'checkPromotion']);
$router->get('/api/group-availability', [ClientBookingController::class, 'groupAvailability']);
$router->get('/api/calculate-price', [ClientBookingController::class, 'calculatePrice']);
$router->get('/api/payment-status', [ClientBookingController::class, 'paymentStatus']);
$router->post('/api/sepay/webhook', [ClientBookingController::class, 'sepayWebhook']);

// Client Auth & Account
$router->get('/login', [ClientAuthController::class, 'showLogin']);
$router->post('/login', [ClientAuthController::class, 'login']);
$router->get('/forgot-password', [ClientAuthController::class, 'showForgotPassword']);
$router->post('/forgot-password', [ClientAuthController::class, 'sendResetLink']);
$router->get('/reset-password', [ClientAuthController::class, 'showResetPassword']);
$router->post('/reset-password', [ClientAuthController::class, 'resetPassword']);
$router->get('/register', [ClientAuthController::class, 'showRegister']);
$router->post('/register', [ClientAuthController::class, 'register']);
$router->post('/logout', [ClientAuthController::class, 'logout']);

$router->get('/account', [ClientAuthController::class, 'account']);
$router->post('/account/profile', [ClientAuthController::class, 'updateProfile']);
$router->post('/account/password', [ClientAuthController::class, 'updatePassword']);
$router->get('/my-bookings', [ClientAuthController::class, 'myBookings']);
$router->get('/wishlist', [ClientAuthController::class, 'wishlist']);

// Admin Management Portal
$router->get('/admin', [DashboardController::class, 'index']);
$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);

$router->get('/admin/bookings', [BookingController::class, 'index']);
$router->post('/admin/bookings', [BookingController::class, 'index']);
$router->get('/admin/bookings/show', [BookingController::class, 'show']);
$router->post('/admin/bookings/update', [BookingController::class, 'update']);
$router->post('/admin/bookings/add-charge', [BookingController::class, 'addCharge']);

$router->get('/admin/hotels', [HotelController::class, 'index']);
$router->post('/admin/hotels', [HotelController::class, 'index']);
$router->get('/admin/hotel-info', [HotelController::class, 'settings']);
$router->post('/admin/hotel-info', [HotelController::class, 'updateSettings']);
$router->get('/admin/hotels/create', [HotelController::class, 'create']);
$router->post('/admin/hotels/store', [HotelController::class, 'store']);
$router->get('/admin/hotels/edit', [HotelController::class, 'edit']);
$router->post('/admin/hotels/update', [HotelController::class, 'update']);
$router->post('/admin/hotels/toggle', [HotelController::class, 'toggle']);

$router->get('/admin/room-types', [RoomTypeController::class, 'index']);
$router->post('/admin/room-types', [RoomTypeController::class, 'index']);
$router->get('/admin/room-types/create', [RoomTypeController::class, 'create']);
$router->post('/admin/room-types/store', [RoomTypeController::class, 'store']);
$router->get('/admin/room-types/edit', [RoomTypeController::class, 'edit']);
$router->post('/admin/room-types/update', [RoomTypeController::class, 'update']);
$router->post('/admin/room-types/toggle', [RoomTypeController::class, 'toggle']);
$router->post('/admin/room-types/toggle-prebooking', [RoomTypeController::class, 'togglePrebooking']);
$router->post('/admin/room-types/adjust-availability', [RoomTypeController::class, 'adjustAvailability']);

$router->get('/admin/rooms', [RoomController::class, 'index']);
$router->post('/admin/rooms', [RoomController::class, 'index']);
$router->get('/admin/rooms/create', [RoomController::class, 'create']);
$router->post('/admin/rooms/store', [RoomController::class, 'store']);
$router->get('/admin/rooms/edit', [RoomController::class, 'edit']);
$router->post('/admin/rooms/update', [RoomController::class, 'update']);
$router->post('/admin/rooms/status', [RoomController::class, 'status']);

$router->get('/admin/customers', [CustomerController::class, 'index']);
$router->post('/admin/customers', [CustomerController::class, 'index']);
$router->get('/admin/customers/show', [CustomerController::class, 'show']);
$router->get('/admin/customers/edit', [CustomerController::class, 'edit']);
$router->post('/admin/customers/update', [CustomerController::class, 'update']);
$router->post('/admin/customers/status', [CustomerController::class, 'status']);
$router->post('/admin/customers/reset-password', [CustomerController::class, 'resetPassword']);

$router->get('/admin/payments', [PaymentController::class, 'index']);
$router->post('/admin/payments', [PaymentController::class, 'index']);
$router->get('/admin/payments/show', [PaymentController::class, 'show']);
$router->post('/admin/payments/confirm-hotel', [PaymentController::class, 'confirmHotelPayment']);
$router->post('/admin/payments/confirm-online', [PaymentController::class, 'confirmOnlinePayment']);

$router->get('/admin/promotions', [PromotionController::class, 'index']);
$router->post('/admin/promotions', [PromotionController::class, 'index']);
$router->get('/admin/promotions/create', [PromotionController::class, 'create']);
$router->post('/admin/promotions/store', [PromotionController::class, 'store']);
$router->get('/admin/promotions/edit', [PromotionController::class, 'edit']);
$router->post('/admin/promotions/update', [PromotionController::class, 'update']);
$router->post('/admin/promotions/toggle', [PromotionController::class, 'toggle']);

$router->get('/admin/services', [ServiceController::class, 'index']);
$router->post('/admin/services', [ServiceController::class, 'index']);
$router->get('/admin/services/create', [ServiceController::class, 'create']);
$router->post('/admin/services/store', [ServiceController::class, 'store']);
$router->get('/admin/services/edit', [ServiceController::class, 'edit']);
$router->post('/admin/services/update', [ServiceController::class, 'update']);
$router->post('/admin/services/toggle', [ServiceController::class, 'toggle']);

$router->get('/admin/reviews', [ReviewController::class, 'index']);
$router->post('/admin/reviews', [ReviewController::class, 'index']);
$router->post('/admin/reviews/status', [ReviewController::class, 'status']);
$router->post('/admin/reviews/delete', [ReviewController::class, 'delete']);

$router->get('/admin/contacts', [ContactController::class, 'index']);
$router->post('/admin/contacts', [ContactController::class, 'index']);
$router->get('/admin/contacts/show', [ContactController::class, 'show']);
$router->post('/admin/contacts/reply', [ContactController::class, 'reply']);
$router->post('/admin/contacts/status', [ContactController::class, 'status']);

$router->get('/admin/pricing', [PricingController::class, 'index']);
$router->post('/admin/pricing/store', [PricingController::class, 'store']);
$router->post('/admin/pricing/toggle', [PricingController::class, 'toggle']);
$router->post('/admin/pricing/delete', [PricingController::class, 'delete']);
