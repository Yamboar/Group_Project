<?php
class AdminModel {
    private PDO $db;
    public function __construct() { $this->db = db(); }

    public function getByUsername(string $username): array|false {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM admins WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function updateLastLogin(int $id): void {
        $this->db->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$id]);
    }

    public function updatePassword(int $id, string $newHash): void {
        $this->db->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")->execute([$newHash, $id]);
    }

    public function updatePasswordAndClearFlag(int $id, string $newHash): void {
        $this->db->prepare(
            "UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?"
        )->execute([$newHash, $id]);
    }
}
