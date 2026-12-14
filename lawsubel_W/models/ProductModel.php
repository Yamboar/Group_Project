<?php
class ProductModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    private function buildWhere(array $filters, bool $aliased = false): array {
        $p = $aliased ? 'p.' : '';
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['active_only'])) { $where[] = $p . 'is_active = 1'; }
        if (!empty($filters['featured'])) { $where[] = $p . 'is_featured = 1'; }
        if (!empty($filters['availability'])) {
            $where[] = $p . 'availability = ?';
            $params[] = $filters['availability'];
        }

        if (!empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['category_ids'])));
            if ($ids) {
                $where[] = $p . 'category_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                $params = array_merge($params, $ids);
            }
        } elseif (!empty($filters['category_id'])) {
            $where[] = $p . 'category_id = ?';
            $params[] = (int)$filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(' . $p . 'name LIKE ? OR ' . $p . 'short_description LIKE ? OR ' . $p . 'description LIKE ?)';
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
            $params[] = '%' . $filters['search'] . '%';
        }
        return [$where, $params];
    }

    public function getAll(array $filters = [], int $limit = 0, int $offset = 0): array {
        [$where, $params] = $this->buildWhere($filters, true);

        $sort = $filters['sort'] ?? '';
        $order = match ($sort) {
            'price_asc'  => 'COALESCE(p.sale_price, p.price) IS NULL ASC, COALESCE(p.sale_price, p.price) ASC, p.name ASC',
            'price_desc' => 'COALESCE(p.sale_price, p.price) IS NULL ASC, COALESCE(p.sale_price, p.price) DESC, p.name ASC',
            'newest'     => 'p.created_at DESC, p.id DESC',
            'name_desc'  => 'p.name DESC',
            default      => 'c.display_order ASC, p.display_order ASC, p.name ASC',
        };

        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY " . $order;
        if ($limit > 0) $sql .= " LIMIT ? OFFSET ?";
        $stmt = $this->db->prepare($sql);
        if ($limit > 0) { $params[] = $limit; $params[] = $offset; }
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function count(array $filters = []): int {
        [$where, $params] = $this->buildWhere($filters, false);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products WHERE " . implode(' AND ', $where));
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function slugExists(string $slug, int $excludeId = 0): bool {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $excludeId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getBySlug(string $slug): array|false {
        $stmt = $this->db->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.is_active = 1"
        );
        $stmt->execute([$slug]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare(
            "INSERT INTO products (category_id, name, slug, description, short_description,
             price, sale_price, unit, currency, availability, image_path, is_featured, is_active, display_order)
             VALUES (:category_id,:name,:slug,:description,:short_description,
             :price,:sale_price,:unit,:currency,:availability,:image_path,:is_featured,:is_active,:display_order)"
        );
        $stmt->execute([
            'category_id'       => $data['category_id'] ?: null,
            'name'              => $data['name'],
            'slug'              => $data['slug'],
            'description'       => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'price'             => isset($data['price']) && $data['price'] !== '' ? (float)$data['price'] : null,
            'sale_price'        => isset($data['sale_price']) && $data['sale_price'] !== '' ? (float)$data['sale_price'] : null,
            'unit'              => !empty($data['unit']) ? $data['unit'] : null,
            'currency'          => $data['currency'] ?? 'GHS',
            'availability'      => $data['availability'] ?? 'in_stock',
            'image_path'        => $data['image_path'] ?? null,
            'is_featured'       => $data['is_featured'] ?? 0,
            'is_active'         => $data['is_active'] ?? 1,
            'display_order'     => $data['display_order'] ?? 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void {
        $stmt = $this->db->prepare(
            "UPDATE products SET category_id=:category_id, name=:name, slug=:slug,
             description=:description, short_description=:short_description,
             price=:price, sale_price=:sale_price, unit=:unit, currency=:currency,
             availability=:availability, is_featured=:is_featured, is_active=:is_active,
             display_order=:display_order WHERE id=:id"
        );
        $stmt->execute([
            'id'                => $id,
            'category_id'       => $data['category_id'] ?: null,
            'name'              => $data['name'],
            'slug'              => $data['slug'],
            'description'       => $data['description'] ?? null,
            'short_description' => $data['short_description'] ?? null,
            'price'             => isset($data['price']) && $data['price'] !== '' ? (float)$data['price'] : null,
            'sale_price'        => isset($data['sale_price']) && $data['sale_price'] !== '' ? (float)$data['sale_price'] : null,
            'unit'              => !empty($data['unit']) ? $data['unit'] : null,
            'currency'          => $data['currency'] ?? 'GHS',
            'availability'      => $data['availability'] ?? 'in_stock',
            'is_featured'       => $data['is_featured'] ?? 0,
            'is_active'         => $data['is_active'] ?? 1,
            'display_order'     => $data['display_order'] ?? 0,
        ]);
    }

    public function updateImage(int $id, string $imagePath): void {
        $stmt = $this->db->prepare("UPDATE products SET image_path = ? WHERE id = ?");
        $stmt->execute([$imagePath, $id]);
    }

    public function delete(int $id): void {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function getImages(int $productId): array {
        $stmt = $this->db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY display_order");
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public function addImage(int $productId, string $imagePath, string $altText = '', int $order = 0): void {
        $stmt = $this->db->prepare(
            "INSERT INTO product_images (product_id, image_path, alt_text, display_order) VALUES (?,?,?,?)"
        );
        $stmt->execute([$productId, $imagePath, $altText, $order]);
    }

    public function deleteImage(int $imageId): array|false {
        $stmt = $this->db->prepare("SELECT image_path FROM product_images WHERE id = ?");
        $stmt->execute([$imageId]);
        $img = $stmt->fetch();
        if ($img) {
            $this->db->prepare("DELETE FROM product_images WHERE id = ?")->execute([$imageId]);
        }
        return $img;
    }

    public function getRelated(int $productId, int $categoryId, int $limit = 4): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1
             ORDER BY display_order ASC LIMIT ?"
        );
        $stmt->execute([$categoryId, $productId, $limit]);
        return $stmt->fetchAll();
    }
}
