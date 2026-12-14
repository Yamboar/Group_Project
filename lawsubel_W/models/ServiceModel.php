<?php
class ServiceModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getAll(bool $activeOnly = false): array {
        $sql = "SELECT * FROM services" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY display_order ASC, name ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function slugExists(string $slug, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM services WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getBySlug(string $slug): array|false {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE slug = ? AND is_active = 1");
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    public function getFeatured(): array {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE is_active = 1 AND is_featured = 1 ORDER BY display_order");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO services (name, slug, short_description, description, price_info, icon_class, is_featured, is_active, display_order, cta_text)
             VALUES (:name,:slug,:short_description,:description,:price_info,:icon_class,:is_featured,:is_active,:display_order,:cta_text)"
        );
        $stmt->execute([
            'name'              => $data['name'],
            'slug'              => $data['slug'],
            'short_description' => $data['short_description'] ?? null,
            'description'       => $data['description'] ?? null,
            'price_info'        => $data['price_info'] ?? null,
            'icon_class'        => $data['icon_class'] ?? null,
            'is_featured'       => $data['is_featured'] ?? 0,
            'is_active'         => $data['is_active'] ?? 1,
            'display_order'     => $data['display_order'] ?? 0,
            'cta_text'          => $data['cta_text'] ?? 'Request This Service',
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare(
            "UPDATE services SET name=:name, slug=:slug, short_description=:short_description,
             description=:description, price_info=:price_info, icon_class=:icon_class,
             is_featured=:is_featured, is_active=:is_active, display_order=:display_order,
             cta_text=:cta_text WHERE id=:id"
        );
        $stmt->execute([
            'id'                => $id,
            'name'              => $data['name'],
            'slug'              => $data['slug'],
            'short_description' => $data['short_description'] ?? null,
            'description'       => $data['description'] ?? null,
            'price_info'        => $data['price_info'] ?? null,
            'icon_class'        => $data['icon_class'] ?? null,
            'is_featured'       => $data['is_featured'] ?? 0,
            'is_active'         => $data['is_active'] ?? 1,
            'display_order'     => $data['display_order'] ?? 0,
            'cta_text'          => $data['cta_text'] ?? 'Request This Service',
        ]);
    }

    public function updateImage(int $id, string $path): void {
        $this->db->prepare("UPDATE services SET image_path = ? WHERE id = ?")->execute([$path, $id]);
    }

    public function delete(int $id): void {
        $this->db->prepare("DELETE FROM services WHERE id = ?")->execute([$id]);
    }
}
