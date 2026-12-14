<?php
class FaqModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getAll(bool $activeOnly = false): array {
        $sql = "SELECT * FROM faqs" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY display_order ASC, id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM faqs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO faqs (question, answer, category, display_order, is_active)
             VALUES (:question,:answer,:category,:display_order,:is_active)"
        );
        $stmt->execute([
            'question'      => $data['question'],
            'answer'        => $data['answer'],
            'category'      => $data['category'] ?? 'General',
            'display_order' => $data['display_order'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare(
            "UPDATE faqs SET question=:question, answer=:answer, category=:category,
             display_order=:display_order, is_active=:is_active WHERE id=:id"
        );
        $stmt->execute([
            'id'            => $id,
            'question'      => $data['question'],
            'answer'        => $data['answer'],
            'category'      => $data['category'] ?? 'General',
            'display_order' => $data['display_order'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
        ]);
    }

    public function delete(int $id): void {
        $this->db->prepare("DELETE FROM faqs WHERE id = ?")->execute([$id]);
    }
}
