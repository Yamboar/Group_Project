<?php
class GalleryModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getAll(bool $activeOnly = false, int $limit = 0, int $offset = 0): array {
        $sql = "SELECT * FROM gallery" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY display_order ASC, id DESC";
        if ($limit > 0) $sql .= " LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        if ($limit > 0) $stmt->execute([$limit, $offset]);
        else $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(bool $activeOnly = false): int {
        $sql = "SELECT COUNT(*) FROM gallery" . ($activeOnly ? " WHERE is_active = 1" : "");
        return (int)$this->db->query($sql)->fetchColumn();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getFeatured(int $limit = 6): array {
        $stmt = $this->db->prepare("SELECT * FROM gallery WHERE is_active = 1 AND is_featured = 1 ORDER BY display_order LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getCategories(): array {
        $stmt = $this->db->query("SELECT DISTINCT category FROM gallery WHERE category IS NOT NULL AND category != '' ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getByCategory(string $category, bool $activeOnly = true): array {
        $sql = "SELECT * FROM gallery WHERE category = ?" . ($activeOnly ? " AND is_active = 1" : "") . " ORDER BY display_order ASC, id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO gallery (title, caption, image_path, category, is_featured, is_active, display_order)
             VALUES (:title,:caption,:image_path,:category,:is_featured,:is_active,:display_order)"
        );
        $stmt->execute([
            'title'         => $data['title'] ?? null,
            'caption'       => $data['caption'] ?? null,
            'image_path'    => $data['image_path'],
            'category'      => $data['category'] ?? null,
            'is_featured'   => $data['is_featured'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
            'display_order' => $data['display_order'] ?? 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare(
            "UPDATE gallery SET title=:title, caption=:caption, category=:category,
             is_featured=:is_featured, is_active=:is_active, display_order=:display_order WHERE id=:id"
        );
        $stmt->execute([
            'id'            => $id,
            'title'         => $data['title'] ?? null,
            'caption'       => $data['caption'] ?? null,
            'category'      => $data['category'] ?? null,
            'is_featured'   => $data['is_featured'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
            'display_order' => $data['display_order'] ?? 0,
        ]);
    }

    public function delete(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if ($item) {
            $this->db->prepare("DELETE FROM gallery WHERE id = ?")->execute([$id]);
        }
        return $item;
    }
}
