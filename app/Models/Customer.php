<?php
declare(strict_types=1);

final class Customer extends Model
{
    public function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        $where = ["u.role = 'customer'"];
        $params = [];
        if ($filters['q'] !== '') {
            $where[] = "(u.full_name LIKE :q_name OR u.email LIKE :q_email OR u.phone LIKE :q_phone)";
            $like = '%' . $filters['q'] . '%';
            $params += ['q_name' => $like, 'q_email' => $like, 'q_phone' => $like];
        }
        if ($filters['status'] !== '') {
            $where[] = 'u.status = :status';
            $params['status'] = $filters['status'];
        }
        $clause = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users u $clause");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT u.id,u.full_name,u.email,u.phone,u.gender,u.status,u.created_at,
                       COUNT(DISTINCT b.id) booking_count,
                       COALESCE(SUM(CASE WHEN b.booking_status <> 'cancelled' THEN b.total_amount ELSE 0 END),0) booking_value,
                       MAX(b.created_at) last_booking_at
                FROM users u
                LEFT JOIN bookings b ON b.user_id=u.id
                $clause
                GROUP BY u.id
                ORDER BY u.created_at DESC,u.id DESC
                LIMIT $perPage OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id,u.full_name,u.email,u.phone,u.gender,u.role,u.status,u.password_hash,u.created_at,u.updated_at,
                    COUNT(DISTINCT b.id) booking_count,
                    COALESCE(SUM(CASE WHEN b.booking_status <> 'cancelled' THEN b.total_amount ELSE 0 END),0) booking_value
             FROM users u LEFT JOIN bookings b ON b.user_id=u.id
             WHERE u.id=:id AND u.role='customer'
             GROUP BY u.id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $customer = $stmt->fetch();
        if (!$customer) return null;

        $stmt = $this->db->prepare(
            "SELECT b.id,b.booking_code,b.hotel_id,b.check_in,b.check_out,b.total_amount,
                    b.payment_method,b.payment_status,b.booking_status,b.created_at,h.name hotel_name
             FROM bookings b LEFT JOIN hotels h ON h.id=b.hotel_id
             WHERE b.user_id=:id ORDER BY b.created_at DESC,b.id DESC"
        );
        $stmt->execute(['id' => $id]);
        $customer['bookings'] = $stmt->fetchAll();
        return $customer;
    }

    public function getLoyaltyTier(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM bookings WHERE user_id = :user_id AND booking_status = 'completed'"
        );
        $stmt->execute(['user_id' => $userId]);
        $completed = (int)$stmt->fetchColumn();

        if ($completed >= 5) {
            return [
                'tier' => 'gold',
                'label' => 'Thành viên Vàng (Gold)',
                'discount_rate' => 5,
                'completed_count' => $completed,
                'next_target' => null,
            ];
        }
        if ($completed >= 2) {
            return [
                'tier' => 'silver',
                'label' => 'Thành viên Bạc (Silver)',
                'discount_rate' => 3,
                'completed_count' => $completed,
                'next_target' => 5,
            ];
        }
        return [
            'tier' => 'member',
            'label' => 'Khách hàng thành viên',
            'discount_rate' => 0,
            'completed_count' => $completed,
            'next_target' => 2,
        ];
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => trim($email)]);
        return $stmt->fetch() ?: null;
    }

    public function register(string $fullName, string $email, string $phone, string $password, string $gender = 'other'): int
    {
        $email = trim($email);
        $phone = trim($phone);

        $check = $this->db->prepare("SELECT id, password_hash FROM users WHERE email = :email LIMIT 1");
        $check->execute(['email' => $email]);
        $existing = $check->fetch();
        if ($existing && !empty($existing['password_hash'])) {
            throw new RuntimeException('Địa chỉ email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng Quên mật khẩu.');
        }

        if ($phone !== '') {
            $checkPhoneSql = $existing
                ? "SELECT id FROM users WHERE phone = :phone AND id <> :eid LIMIT 1"
                : "SELECT id FROM users WHERE phone = :phone LIMIT 1";
            $checkPhone = $this->db->prepare($checkPhoneSql);
            $params = ['phone' => $phone];
            if ($existing) {
                $params['eid'] = (int)$existing['id'];
            }
            $checkPhone->execute($params);
            if ($checkPhone->fetchColumn()) {
                throw new RuntimeException('Số điện thoại này đã được sử dụng.');
            }
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $genderVal = in_array($gender, ['male', 'female', 'other'], true) ? $gender : 'other';

        if ($existing) {
            $upd = $this->db->prepare(
                "UPDATE users SET full_name = :name, phone = :phone, password_hash = :hash, gender = :gender, status = 'active' WHERE id = :id"
            );
            $upd->execute([
                'id' => (int)$existing['id'],
                'name' => trim($fullName),
                'phone' => $phone !== '' ? $phone : null,
                'hash' => $hash,
                'gender' => $genderVal,
            ]);
            return (int)$existing['id'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO users (full_name, email, phone, password_hash, gender, role, status)
             VALUES (:name, :email, :phone, :hash, :gender, 'customer', 'active')"
        );
        $stmt->execute([
            'name' => trim($fullName),
            'email' => $email,
            'phone' => $phone !== '' ? $phone : null,
            'hash' => $hash,
            'gender' => $genderVal,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function updateCustomerProfile(int $id, string $fullName, string $phone, string $gender): void
    {
        if ($phone !== '') {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE phone = :phone AND id <> :id LIMIT 1');
            $stmt->execute(['phone' => $phone, 'id' => $id]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException('Số điện thoại này đã được tài khoản khác sử dụng.');
            }
        }

        $stmt = $this->db->prepare(
            "UPDATE users SET full_name = :full_name, phone = :phone, gender = :gender WHERE id = :id"
        );
        $stmt->execute([
            'id' => $id,
            'full_name' => trim($fullName),
            'phone' => $phone !== '' ? $phone : null,
            'gender' => in_array($gender, ['male', 'female', 'other'], true) ? $gender : 'other',
        ]);
    }

    public function updatePassword(int $userId, string $oldPassword, string $newPassword): void
    {
        $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        $currentHash = $stmt->fetchColumn();

        if ($currentHash && !password_verify($oldPassword, $currentHash)) {
            throw new RuntimeException('Mật khẩu hiện tại không chính xác.');
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $this->db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
        $upd->execute(['hash' => $newHash, 'id' => $userId]);
    }

    public function updateProfile(int $id, array $data): void
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id=:id AND role='customer'");
        $stmt->execute(['id' => $id]);
        if (!$stmt->fetchColumn()) throw new RuntimeException('Không tìm thấy khách hàng.');

        $stmt = $this->db->prepare('SELECT id FROM users WHERE email=:email AND id<>:id LIMIT 1');
        $stmt->execute(['email' => $data['email'], 'id' => $id]);
        if ($stmt->fetchColumn()) throw new RuntimeException('Email này đã được tài khoản khác sử dụng.');

        if ($data['phone'] !== '') {
            $stmt = $this->db->prepare('SELECT id FROM users WHERE phone=:phone AND id<>:id LIMIT 1');
            $stmt->execute(['phone' => $data['phone'], 'id' => $id]);
            if ($stmt->fetchColumn()) throw new RuntimeException('Số điện thoại này đã được tài khoản khác sử dụng.');
        }

        $stmt = $this->db->prepare(
            "UPDATE users SET full_name=:full_name,email=:email,phone=:phone,gender=:gender WHERE id=:id AND role='customer'"
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['active','inactive','blocked'], true)) {
            throw new RuntimeException('Trạng thái tài khoản không hợp lệ.');
        }
        $stmt = $this->db->prepare("UPDATE users SET status=:status WHERE id=:id AND role='customer'");
        $stmt->execute(['status' => $status, 'id' => $id]);
        if ($stmt->rowCount() === 0) {
            $check = $this->db->prepare("SELECT id FROM users WHERE id=:id AND role='customer'");
            $check->execute(['id' => $id]);
            if (!$check->fetchColumn()) throw new RuntimeException('Không tìm thấy khách hàng.');
        }
    }

    public function adminResetPassword(int $id, string $newPassword): void
    {
        if (strlen($newPassword) < 6) {
            throw new RuntimeException('Mật khẩu mới phải có ít nhất 6 ký tự.');
        }
        $check = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'customer' LIMIT 1");
        $check->execute(['id' => $id]);
        if (!$check->fetchColumn()) {
            throw new RuntimeException('Không tìm thấy khách hàng.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id AND role = 'customer'");
        $stmt->execute(['hash' => $hash, 'id' => $id]);
    }

    public function createPasswordResetToken(string $email): ?string
    {
        $email = trim($email);
        $stmt = $this->db->prepare("SELECT id FROM users WHERE email = :email AND status = 'active' LIMIT 1");
        $stmt->execute(['email' => $email]);
        if (!$stmt->fetchColumn()) {
            return null;
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $del = $this->db->prepare("DELETE FROM password_resets WHERE email = :email AND used_at IS NULL");
        $del->execute(['email' => $email]);

        $ins = $this->db->prepare(
            "INSERT INTO password_resets (email, token_hash, expires_at) VALUES (:email, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))"
        );
        $ins->execute([
            'email' => $email,
            'token_hash' => $tokenHash,
        ]);

        return $rawToken;
    }

    public function verifyPasswordResetToken(string $rawToken): ?array
    {
        if ($rawToken === '') {
            return null;
        }
        $tokenHash = hash('sha256', $rawToken);
        $stmt = $this->db->prepare(
            "SELECT * FROM password_resets WHERE token_hash = :token_hash AND used_at IS NULL AND expires_at > NOW() LIMIT 1"
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        return $stmt->fetch() ?: null;
    }

    public function resetPasswordWithToken(string $rawToken, string $newPassword): void
    {
        $row = $this->verifyPasswordResetToken($rawToken);
        if (!$row) {
            throw new RuntimeException('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->beginTransaction();
        try {
            $updUser = $this->db->prepare("UPDATE users SET password_hash = :hash WHERE email = :email");
            $updUser->execute([
                'hash' => $hash,
                'email' => $row['email'],
            ]);

            $updToken = $this->db->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = :id");
            $updToken->execute(['id' => (int)$row['id']]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
