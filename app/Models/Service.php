<?php
declare(strict_types=1);

final class Service extends Model
{
    public function allActive(): array
    {
        $stmt = $this->db->query("SELECT * FROM services WHERE status = 'active' ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = :id AND status = 'active' LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $validIds = array_filter(array_map('intval', $ids), fn($id) => $id > 0);
        if (empty($validIds)) {
            return [];
        }
        $in = implode(',', $validIds);
        $stmt = $this->db->query("SELECT * FROM services WHERE id IN ($in) AND status = 'active'");
        $items = $stmt->fetchAll();
        $indexed = [];
        foreach ($items as $item) {
            $indexed[(int)$item['id']] = $item;
        }
        return $indexed;
    }

    public function all(string $keyword = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = "(s.name LIKE :q_name OR s.description LIKE :q_desc)";
            $like = '%' . $keyword . '%';
            $params['q_name'] = $like;
            $params['q_desc'] = $like;
        }
        if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
            $where[] = "s.status = :status";
            $params['status'] = $status;
        }

        $sql = "SELECT s.*,
                       (SELECT COALESCE(SUM(bs.quantity), 0) FROM booking_services bs WHERE bs.service_id = s.id) AS total_booked
                FROM services s";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY s.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findAny(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function save(array $data, ?int $id = null): int
    {
        $payload = [
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'image' => $data['image'],
            'status' => $data['status'],
        ];

        if ($id) {
            $stmt = $this->db->prepare(
                "UPDATE services SET name = :name, description = :description, price = :price, image = :image, status = :status WHERE id = :id"
            );
            $stmt->execute($payload + ['id' => $id]);
            return $id;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO services (name, description, price, image, status)
             VALUES (:name, :description, :price, :image, :status)"
        );
        $stmt->execute($payload);
        return (int)$this->db->lastInsertId();
    }

    public function toggleStatus(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE services SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id"
        );
        $stmt->execute(['id' => $id]);
    }
}
