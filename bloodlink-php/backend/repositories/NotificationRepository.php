<?php

/** SQL access for user and institution notifications. */
final class NotificationRepository
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    private function execute(string $sql, string $types, array $params): int
    {
        $statement = $this->db->prepare($sql);
        $statement->bind_param($types, ...$params);
        $statement->execute();
        $affected = $statement->affected_rows;
        $statement->close();
        return $affected;
    }

    private function all(string $sql, string $types, array $params): array
    {
        $statement = $this->db->prepare($sql);
        $statement->bind_param($types, ...$params);
        $statement->execute();
        $result = $statement->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
        $statement->close();
        return $rows;
    }

    public function createForUser(int $userId, int $requestId, string $type, string $message): void
    {
        $this->execute(
            'INSERT INTO user_notification (user_id, request_id, notification_type, notification_message) VALUES (?, ?, ?, ?)',
            'iiss', [$userId, $requestId, $type, $message]
        );
    }

    public function createForInstitution(int $institutionId, int $requestId, string $type, string $message): void
    {
        $this->execute(
            'INSERT INTO notification (institution_id, request_id, notification_type, notification_message) VALUES (?, ?, ?, ?)',
            'iiss', [$institutionId, $requestId, $type, $message]
        );
    }

    public function listForUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        return $this->all(
            'SELECT * FROM user_notification WHERE user_id = ? ORDER BY created_at DESC LIMIT ' . $limit,
            'i', [$userId]
        );
    }

    public function unreadCountForUser(int $userId): int
    {
        return $this->count('SELECT COUNT(*) AS total FROM user_notification WHERE user_id = ? AND is_read = 0', 'i', [$userId]);
    }

    public function markForUser(int $notificationId, int $userId): void
    {
        $this->execute('UPDATE user_notification SET is_read = 1 WHERE notification_id = ? AND user_id = ?', 'ii', [$notificationId, $userId]);
    }

    public function markAllForUser(int $userId): void
    {
        $this->execute('UPDATE user_notification SET is_read = 1 WHERE user_id = ?', 'i', [$userId]);
    }

    public function listForInstitution(int $institutionId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        return $this->all(
            'SELECT * FROM notification WHERE institution_id = ? ORDER BY created_at DESC LIMIT ' . $limit,
            'i', [$institutionId]
        );
    }

    public function unreadCountForInstitution(int $institutionId): int
    {
        return $this->count('SELECT COUNT(*) AS total FROM notification WHERE institution_id = ? AND is_read = 0', 'i', [$institutionId]);
    }

    public function markForInstitution(int $notificationId, int $institutionId): void
    {
        $this->execute('UPDATE notification SET is_read = 1 WHERE notification_id = ? AND institution_id = ?', 'ii', [$notificationId, $institutionId]);
    }

    private function count(string $sql, string $types, array $params): int
    {
        $statement = $this->db->prepare($sql);
        $statement->bind_param($types, ...$params);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();
        return (int) ($row['total'] ?? 0);
    }
}
