<?php
declare(strict_types=1);

final class ClientAuthController extends Controller
{
    private Customer $customerModel;
    private Booking $bookingModel;
    private Wishlist $wishlistModel;

    public function __construct()
    {
        $this->customerModel = new Customer();
        $this->bookingModel = new Booking();
        $this->wishlistModel = new Wishlist();
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/account');
        }

        $initialTab = ($_GET['tab'] ?? '') === 'register' ? 'register' : 'login';
        $registerOld = $_SESSION['register_old'] ?? [];
        unset($_SESSION['register_old']);

        $this->view('client/auth/login', [
            'title' => ($initialTab === 'register' ? 'Đăng ký tài khoản' : 'Đăng nhập tài khoản') . ' - LOTTE HOTEL HANOI',
            'activeNav' => 'auth',
            'authTab' => $initialTab,
            'registerOld' => $registerOld,
        ], 'client');
    }

    public function login(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect('/login');
        }

        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập đầy đủ email và mật khẩu.';
            $this->redirect('/login');
        }

        try {
            if (Auth::attempt($email, $password)) {
                $stmt = Database::connection()->prepare("SELECT role, full_name FROM users WHERE email = :email LIMIT 1");
                $stmt->execute(['email' => $email]);
                $logged = $stmt->fetch();

                if ($logged && in_array($logged['role'] ?? '', ['admin', 'staff'], true)) {
                    $this->redirect('/admin');
                }

                $user = Auth::user();
                $intended = $_SESSION['intended_url'] ?? '/account';
                unset($_SESSION['intended_url']);
                $_SESSION['flash_success'] = 'Chào mừng ' . htmlspecialchars($user['full_name'] ?? '') . ' đã quay trở lại!';
                $this->redirect($intended);
            }
        } catch (Throwable $e) {
            error_log('Auth error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Lỗi kết nối hệ thống. Vui lòng thử lại.';
            $this->redirect('/login');
        }

        $_SESSION['flash_error'] = 'Địa chỉ email hoặc mật khẩu không chính xác.';
        $this->redirect('/login');
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect('/account');
        }

        $registerOld = $_SESSION['register_old'] ?? [];
        unset($_SESSION['register_old']);

        $this->view('client/auth/login', [
            'title' => 'Đăng ký tài khoản - LOTTE HOTEL HANOI',
            'activeNav' => 'auth',
            'authTab' => 'register',
            'registerOld' => $registerOld,
        ], 'client');
    }

    public function register(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect('/login?tab=register');
        }

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirmation'] ?? '');
        $gender = trim((string)($_POST['gender'] ?? 'other'));

        $oldInput = [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'gender' => $gender,
        ];

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            $_SESSION['register_old'] = $oldInput;
            $_SESSION['flash_error'] = 'Vui lòng điền họ tên, email hợp lệ và mật khẩu tối thiểu 6 ký tự.';
            $this->redirect('/login?tab=register');
        }

        if ($password !== $passwordConfirm) {
            $_SESSION['register_old'] = $oldInput;
            $_SESSION['flash_error'] = 'Xác nhận mật khẩu không khớp.';
            $this->redirect('/login?tab=register');
        }

        try {
            $userId = $this->customerModel->register($fullName, $email, $phone, $password, $gender);
            $user = $this->customerModel->find($userId);

            Auth::loginUser($user);
            $_SESSION['flash_success'] = 'Đăng ký tài khoản thành công! Chào mừng quý khách đến với LOTTE HOTEL.';
            $this->redirect('/account');
        } catch (Throwable $e) {
            $_SESSION['register_old'] = $oldInput;
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/login?tab=register');
        }
    }

    public function account(): void
    {
        Auth::requireCustomer();
        $user = Auth::user();
        $customer = $this->customerModel->find((int)$user['id']);
        $bookings = $this->bookingModel->getByUser((int)$user['id']);
        $wishlist = $this->wishlistModel->getByUser((int)$user['id']);
        $loyaltyTier = $this->customerModel->getLoyaltyTier((int)$user['id']);

        $this->view('client/account/index', [
            'title' => 'Tài khoản của tôi - ' . $user['full_name'],
            'customer' => $customer,
            'bookings' => $bookings,
            'wishlist' => $wishlist,
            'loyaltyTier' => $loyaltyTier,
            'activeTab' => $_GET['tab'] ?? 'bookings',
            'activeNav' => 'account',
        ], 'client');
    }

    public function updateProfile(): void
    {
        Auth::requireCustomer();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/account?tab=profile');
        }

        $userId = (int)Auth::id();
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $gender = trim((string)($_POST['gender'] ?? 'other'));

        if ($fullName === '') {
            $_SESSION['flash_error'] = 'Vui lòng nhập họ và tên.';
            $this->redirect('/account?tab=profile');
        }

        try {
            $this->customerModel->updateCustomerProfile($userId, $fullName, $phone, $gender);
            $_SESSION['customer_user']['full_name'] = $fullName;
            $_SESSION['customer_user']['phone'] = $phone;
            $_SESSION['customer_user']['gender'] = $gender;
            $_SESSION['flash_success'] = 'Cập nhật thông tin cá nhân thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/account?tab=profile');
    }

    public function updatePassword(): void
    {
        Auth::requireCustomer();
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ.';
            $this->redirect('/account?tab=password');
        }

        $userId = (int)Auth::id();
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $newPasswordConfirm = (string)($_POST['new_password_confirmation'] ?? '');

        if (strlen($newPassword) < 6) {
            $_SESSION['flash_error'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            $this->redirect('/account?tab=password');
        }

        if ($newPassword !== $newPasswordConfirm) {
            $_SESSION['flash_error'] = 'Xác nhận mật khẩu mới không khớp.';
            $this->redirect('/account?tab=password');
        }

        try {
            $this->customerModel->updatePassword($userId, $currentPassword, $newPassword);
            $_SESSION['flash_success'] = 'Đổi mật khẩu thành công.';
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        $this->redirect('/account?tab=password');
    }

    public function myBookings(): void
    {
        Auth::requireCustomer();
        $this->redirect('/account?tab=bookings');
    }

    public function wishlist(): void
    {
        if (!Auth::check()) {
            $_SESSION['intended_url'] = '/wishlist';
            $this->redirect('/login');
        }

        $userId = (int)Auth::id();
        $wishlist = $this->wishlistModel->getByUser($userId);

        $this->view('client/wishlist', [
            'title' => 'Phòng yêu thích - Lotte Hotel Hanoi',
            'wishlist' => $wishlist,
            'activeNav' => 'wishlist',
        ], 'client');
    }

    public function logout(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('CSRF token không hợp lệ.');
        }

        Auth::logoutCustomer();
        $this->redirect('/');
    }

    public function showForgotPassword(): void
    {
        if (Auth::check()) {
            $this->redirect('/account');
        }

        $devResetLink = $_SESSION['dev_reset_link'] ?? null;
        unset($_SESSION['dev_reset_link']);

        $this->view('client/auth/forgot', [
            'title' => 'Quên mật khẩu - LOTTE HOTEL HANOI',
            'activeNav' => 'auth',
            'devResetLink' => $devResetLink,
        ], 'client');
    }

    public function sendResetLink(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect('/forgot-password');
        }

        $email = trim((string)($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Vui lòng nhập địa chỉ email hợp lệ.';
            $this->redirect('/forgot-password');
        }

        try {
            $rawToken = $this->customerModel->createPasswordResetToken($email);
            if ($rawToken !== null) {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $resetUrl = $scheme . '://' . $host . BASE_URL . '/reset-password?token=' . urlencode($rawToken);

                $isLocal = str_contains($host, 'localhost') || str_contains($host, '127.0.0.1');
                if ($isLocal) {
                    $_SESSION['dev_reset_link'] = $resetUrl;
                } else {
                    @mail(
                        $email,
                        'Đặt lại mật khẩu - LOTTE HOTEL HANOI',
                        "Nhấn vào liên kết sau để đặt lại mật khẩu (hết hạn sau 30 phút):\n\n" . $resetUrl
                    );
                }
            }

            $_SESSION['flash_success'] = 'Nếu email tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được tạo (hiệu lực 30 phút).';
        } catch (Throwable $e) {
            error_log('Forgot password error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Không thể xử lý yêu cầu lúc này. Vui lòng thử lại.';
        }

        $this->redirect('/forgot-password');
    }

    public function showResetPassword(): void
    {
        $token = trim((string)($_GET['token'] ?? ''));
        $record = $this->customerModel->verifyPasswordResetToken($token);

        $this->view('client/auth/reset', [
            'title' => 'Đặt lại mật khẩu - LOTTE HOTEL HANOI',
            'activeNav' => 'auth',
            'token' => $token,
            'isValidToken' => $record !== null,
        ], 'client');
    }

    public function resetPassword(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['flash_error'] = 'Phiên làm việc không hợp lệ. Vui lòng thử lại.';
            $this->redirect('/forgot-password');
        }

        $token = trim((string)($_POST['token'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirmation'] ?? '');

        if (strlen($password) < 6) {
            $_SESSION['flash_error'] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
            $this->redirect('/reset-password?token=' . urlencode($token));
        }

        if ($password !== $confirm) {
            $_SESSION['flash_error'] = 'Xác nhận mật khẩu mới không khớp.';
            $this->redirect('/reset-password?token=' . urlencode($token));
        }

        try {
            $this->customerModel->resetPasswordWithToken($token, $password);
            $_SESSION['flash_success'] = 'Đặt lại mật khẩu thành công! Quý khách có thể đăng nhập bằng mật khẩu mới.';
            $this->redirect('/login');
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect('/reset-password?token=' . urlencode($token));
        }
    }
}
