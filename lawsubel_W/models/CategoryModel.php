<?php
class CategoryModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getAll(bool $activeOnly = false): array {
        $sql = "SELECT * FROM categories";
        if ($activeOnly) $sql .= " WHERE is_active = 1";
        $sql .= " ORDER BY parent_id IS NOT NULL ASC, display_order ASC, name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /** Top-level categories only (used by the public navigation and products page). */
    public function getTopLevel(bool $activeOnly = false): array {
        $sql = "SELECT * FROM categories WHERE parent_id IS NULL";
        if ($activeOnly) $sql .= " AND is_active = 1";
        $sql .= " ORDER BY display_order ASC, name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    /** Direct children of a category. */
    public function getChildren(int $parentId, bool $activeOnly = false): array {
        $sql = "SELECT * FROM categories WHERE parent_id = ?";
        if ($activeOnly) $sql .= " AND is_active = 1";
        $sql .= " ORDER BY display_order ASC, name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$parentId]);
        return $stmt->fetchAll();
    }

    /**
     * A category plus all of its child category IDs.
     * Used by the provisions store so a product assigned to any subcategory
     * still appears under the main Provisions & Beverages umbrella.
     */
    public function getTreeIds(int $categoryId): array {
        $ids = [$categoryId];
        $children = $this->getChildren($categoryId, false);
        foreach ($children as $child) {
            $ids = array_merge($ids, $this->getTreeIds((int)$child['id']));
        }
        return array_values(array_unique($ids));
    }

    public function hasChildren(int $id): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE parent_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function slugExists(string $slug, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM categories WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getBySlug(string $slug): array|false {
        $stmt = $this->db->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO categories (name, slug, description, parent_id, display_order, is_active)
             VALUES (:name, :slug, :description, :parent_id, :display_order, :is_active)"
        );
        $stmt->execute([
            'name'          => $data['name'],
            'slug'          => $data['slug'],
            'description'   => $data['description'] ?? null,
            'parent_id'     => !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
            'display_order' => $data['display_order'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare(
            "UPDATE categories SET name=:name, slug=:slug, description=:description,
             parent_id=:parent_id, display_order=:display_order, is_active=:is_active WHERE id=:id"
        );
        $stmt->execute([
            'id'            => $id,
            'name'          => $data['name'],
            'slug'          => $data['slug'],
            'description'   => $data['description'] ?? null,
            'parent_id'     => !empty($data['parent_id']) && (int)$data['parent_id'] !== $id ? (int)$data['parent_id'] : null,
            'display_order' => $data['display_order'] ?? 0,
            'is_active'     => $data['is_active'] ?? 1,
        ]);
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function getProductCount(int $id): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    /** Product count including all child categories. */
    public function getTreeProductCount(int $id): int {
        $ids = $this->getTreeIds($id);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products WHERE category_id IN ($placeholders)");
        $stmt->execute($ids);
        return (int)$stmt->fetchColumn();
    }
}
