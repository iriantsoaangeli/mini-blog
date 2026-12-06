<?php
namespace app\models;

use flight\database\PdoWrapper;

class UserModel
{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->runQuery('SELECT * FROM user WHERE id = ?', [$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function trouverParEmail(string $email): ?array
    {
        $stmt = $this->db->runQuery('SELECT * FROM user WHERE email = ?', [$email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function creer(string $username, string $email, string $hash, int $roleId = 2): array
    {
        $this->db->runQuery('INSERT INTO user (username, email, password, role_id) VALUES (?, ?, ?, ?)',
        [$username, $email, $hash, $roleId]);
        return $this->trouverParId($this->db->lastInsertId());
    }

    public function checkUser(string $email, string $password): ?array {
        $user = $this->trouverParEmail($email);
        if ($user === null || !password_verify($password, $user['password'])) {
            return null;
        }
        return $user;
    }

    public function modifierActivite(int $userId, int $activiteId): void {
        $this->db->runQuery('UPDATE user SET activite_id = ? WHERE id = ?', [$activiteId, $userId]);
    }
}