<?php
declare(strict_types=1);

final class Chat extends Model
{
    public function createInquiry(string $guestName, string $guestEmail, string $message, ?int $userId = null): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO chat_conversations (user_id, guest_name, guest_email, status)
                 VALUES (:user_id, :guest_name, :guest_email, 'open')"
            );
            $stmt->execute([
                'user_id' => $userId,
                'guest_name' => $guestName,
                'guest_email' => $guestEmail,
            ]);
            $convId = (int)$this->db->lastInsertId();

            $msgStmt = $this->db->prepare(
                "INSERT INTO chat_messages (conversation_id, sender_id, sender_type, message, is_read)
                 VALUES (:conv_id, :sender_id, 'customer', :message, 0)"
            );
            $msgStmt->execute([
                'conv_id' => $convId,
                'sender_id' => $userId,
                'message' => $message,
            ]);

            $this->db->commit();
            return $convId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getSummary(): array
    {
        $stmt = $this->db->query(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_count,
                (SELECT COUNT(*) FROM chat_messages WHERE sender_type = 'customer' AND is_read = 0) AS unread_count
             FROM chat_conversations"
        );
        return $stmt->fetch() ?: ['total' => 0, 'open_count' => 0, 'closed_count' => 0, 'unread_count' => 0];
    }

    public function getConversations(string $keyword = '', string $status = ''): array
    {
        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = "(c.guest_name LIKE :q_name OR c.guest_email LIKE :q_email OR EXISTS (SELECT 1 FROM chat_messages m2 WHERE m2.conversation_id = c.id AND m2.message LIKE :q_msg))";
            $like = '%' . $keyword . '%';
            $params['q_name'] = $like;
            $params['q_email'] = $like;
            $params['q_msg'] = $like;
        }

        if ($status !== '' && in_array($status, ['open', 'closed'], true)) {
            $where[] = "c.status = :status";
            $params['status'] = $status;
        }

        $sql = "SELECT c.*,
                       u.phone AS user_phone,
                       a.full_name AS assigned_admin_name,
                       (SELECT COUNT(*) FROM chat_messages m WHERE m.conversation_id = c.id) AS message_count,
                       (SELECT COUNT(*) FROM chat_messages m WHERE m.conversation_id = c.id AND m.sender_type = 'customer' AND m.is_read = 0) AS unread_count,
                       (SELECT m.message FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                       (SELECT m.created_at FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message_at
                FROM chat_conversations c
                LEFT JOIN users u ON u.id = c.user_id
                LEFT JOIN users a ON a.id = c.assigned_admin_id";

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY unread_count DESC, c.updated_at DESC, c.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findConversation(int $id, bool $markRead = true): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT c.*, u.phone AS user_phone, a.full_name AS assigned_admin_name
             FROM chat_conversations c
             LEFT JOIN users u ON u.id = c.user_id
             LEFT JOIN users a ON a.id = c.assigned_admin_id
             WHERE c.id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $conv = $stmt->fetch();
        if (!$conv) {
            return null;
        }

        if ($markRead) {
            $upd = $this->db->prepare(
                "UPDATE chat_messages SET is_read = 1 WHERE conversation_id = :id AND sender_type = 'customer' AND is_read = 0"
            );
            $upd->execute(['id' => $id]);
        }

        $msgStmt = $this->db->prepare(
            "SELECT m.*, u.full_name AS sender_name
             FROM chat_messages m
             LEFT JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = :id
             ORDER BY m.created_at ASC, m.id ASC"
        );
        $msgStmt->execute(['id' => $id]);
        $conv['messages'] = $msgStmt->fetchAll();
        return $conv;
    }

    public function reply(int $conversationId, int $adminId, string $message): void
    {
        $this->db->beginTransaction();
        try {
            $ins = $this->db->prepare(
                "INSERT INTO chat_messages (conversation_id, sender_id, sender_type, message, is_read)
                 VALUES (:conv_id, :sender_id, 'admin', :message, 1)"
            );
            $ins->execute([
                'conv_id' => $conversationId,
                'sender_id' => $adminId,
                'message' => $message,
            ]);

            $upd = $this->db->prepare(
                "UPDATE chat_conversations SET assigned_admin_id = :admin_id, updated_at = NOW() WHERE id = :id"
            );
            $upd->execute([
                'admin_id' => $adminId,
                'id' => $conversationId,
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(int $conversationId, string $status): void
    {
        if (!in_array($status, ['open', 'closed'], true)) {
            throw new RuntimeException('Trạng thái hội thoại không hợp lệ.');
        }
        $stmt = $this->db->prepare("UPDATE chat_conversations SET status = :status, updated_at = NOW() WHERE id = :id");
        $stmt->execute(['status' => $status, 'id' => $conversationId]);
    }
}
