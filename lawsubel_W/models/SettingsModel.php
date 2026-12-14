<?php
class SettingsModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM site_settings ORDER BY setting_group, id");
        return $stmt->fetchAll();
    }

    public function getByGroup(string $group): array {
        $stmt = $this->db->prepare("SELECT * FROM site_settings WHERE setting_group = ? ORDER BY id");
        $stmt->execute([$group]);
        return $stmt->fetchAll();
    }

    public function get(string $key, string $default = ''): string {
        $stmt = $this->db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false && $val !== null) ? $val : $default;
    }

    public function set(string $key, string $value): void {
        $stmt = $this->db->prepare(
            "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()"
        );
        $stmt->execute([$key, $value]);
    }

    public function updateMultiple(array $data): void {
        $stmt = $this->db->prepare(
            "INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()"
        );
        foreach ($data as $key => $value) {
            $stmt->execute([$key, $value]);
        }
    }
}
