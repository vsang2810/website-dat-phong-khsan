<?php
declare(strict_types=1);

final class Promotion extends Model
{
    public function allForAdmin(string $keyword = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(code LIKE :keyword_code OR name LIKE :keyword_name OR description LIKE :keyword_description)';
            $like = '%' . $keyword . '%';
            $params['keyword_code'] = $like;
            $params['keyword_name'] = $like;
            $params['keyword_description'] = $like;
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }

        $sql = 'SELECT *,
                       CASE
                           WHEN status = "inactive" THEN "inactive"
                           WHEN NOW() < start_date THEN "scheduled"
                           WHEN NOW() > end_date THEN "expired"
                           WHEN usage_limit IS NOT NULL AND used_count >= usage_limit THEN "exhausted"
                           ELSE "active"
                       END AS campaign_status
                FROM promotions';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM promotions WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        if ($id !== null && $id > 0) {
            $stmt = $this->db->prepare(
                'UPDATE promotions SET code=:code,name=:name,description=:description,
                 discount_type=:discount_type,discount_value=:discount_value,
                 min_order_value=:min_order_value,max_discount=:max_discount,
                 usage_limit=:usage_limit,start_date=:start_date,end_date=:end_date,status=:status
                 WHERE id=:id'
            );
            $stmt->execute($data + ['id' => $id]);
            return $id;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO promotions
             (code,name,description,discount_type,discount_value,min_order_value,max_discount,
              usage_limit,used_count,start_date,end_date,status)
             VALUES (:code,:name,:description,:discount_type,:discount_value,:min_order_value,
                     :max_discount,:usage_limit,0,:start_date,:end_date,:status)'
        );
        $stmt->execute($data);
        return (int)$this->db->lastInsertId();
    }

    public function toggleStatus(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE promotions SET status = IF(status='active','inactive','active') WHERE id=:id"
        );
        $stmt->execute(['id' => $id]);
    }

    public function allActive(): array
    {
        $sql = "SELECT * FROM promotions
                WHERE status = 'active'
                  AND NOW() BETWEEN start_date AND end_date
                  AND (usage_limit IS NULL OR used_count < usage_limit)
                ORDER BY discount_value DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function findByCode(string $code): ?array
    {
        $sql = "SELECT * FROM promotions
                WHERE UPPER(code) = UPPER(:code)
                  AND status = 'active'
                  AND NOW() BETWEEN start_date AND end_date
                  AND (usage_limit IS NULL OR used_count < usage_limit)
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => trim($code)]);
        return $stmt->fetch() ?: null;
    }

    public function calculateDiscount(array $promo, float $orderSubtotal): array
    {
        if ($orderSubtotal < (float)$promo['min_order_value']) {
            return [
                'valid' => false,
                'discount' => 0.0,
                'message' => 'Đơn phòng chưa đạt giá trị tối thiểu ' . number_format((float)$promo['min_order_value'], 0, ',', '.') . ' VNĐ để áp dụng mã này.',
            ];
        }

        $discount = 0.0;
        if ($promo['discount_type'] === 'percentage') {
            $discount = ($orderSubtotal * (float)$promo['discount_value']) / 100;
            if ($promo['max_discount'] !== null && (float)$promo['max_discount'] > 0) {
                $discount = min($discount, (float)$promo['max_discount']);
            }
        } else {
            $discount = min((float)$promo['discount_value'], $orderSubtotal);
        }

        return [
            'valid' => true,
            'discount' => round($discount, 2),
            'promotion' => $promo,
            'message' => 'Áp dụng mã ưu đãi thành công!',
        ];
    }

    public function incrementUsage(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE promotions SET used_count = used_count + 1 WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
}
