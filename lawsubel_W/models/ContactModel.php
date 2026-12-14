<?php
class ContactModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO contact_messages (name, phone, email, subject, message, ip_address)
             VALUES (:name,:phone,:email,:subject,:message,:ip)"
        );
        $stmt->execute([
            'name'    => $data['name'],
            'phone'   => $data['phone'] ?? null,
            'email'   => $data['email'] ?? null,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip'      => $data['ip_address'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function getAll(string $status = '', int $limit = 50, int $offset = 0): array {
        $sql = "SELECT * FROM contact_messages";
        $params = [];
        if ($status) { $sql .= " WHERE status = ?"; $params[] = $status; }
        $sql .= " ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit; $params[] = $offset;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(string $status = ''): int {
        $sql = "SELECT COUNT(*) FROM contact_messages";
        if ($status) {
            $sql .= " WHERE status = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$status]);
        } else {
            $stmt = $this->db->query($sql);
        }
        return (int)$stmt->fetchColumn();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM contact_messages WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateStatus(int $id, string $status): void {
        $allowed = ['unread', 'read', 'replied', 'spam'];
        if (!in_array($status, $allowed, true)) return;
        $stmt = $this->db->prepare("UPDATE contact_messages SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }

    public function delete(int $id): void {
        $this->db->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
    }

    public function countUnread(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM contact_messages WHERE status = 'unread'")->fetchColumn();
    }

    public function checkRateLimit(string $ip, int $minutes = 10, int $maxPerWindow = 3): bool {
        $window = date('Y-m-d H:i:s', time() - $minutes * 60);
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at > ?"
        );
        $stmt->execute([$ip, $window]);
        return (int)$stmt->fetchColumn() >= $maxPerWindow;
    }
}
