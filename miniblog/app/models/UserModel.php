<?php

namespace app\models;

use flight\database\SimplePdo;

class UserModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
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
        $this->db->runQuery(
            'INSERT INTO user (username, email, password, role_id) VALUES (?, ?, ?, ?)',
            [$username, $email, $hash, $roleId]
        );
        return $this->trouverParId($this->db->lastInsertId());
    }

    public function checkUser(string $email, string $password): ?array
    {
        $user = $this->trouverParEmail($email);
        if ($user === null || !password_verify($password, $user['password'])) {
            return null;
        }
        return $user;
    }

    public function modifierMotDePasse(int $id, string $hash): void
    {
        $this->db->runQuery('UPDATE user SET password = ? WHERE id = ?', [$hash, $id]);
    }

    public function modifierEmail(int $id, string $email): void
    {
        $this->db->runQuery('UPDATE user SET email = ? WHERE id = ?', [$email, $id]);
    }

    /* Tableau de bord : role_id = 2 partout, KPI et liste comptent les mêmes users */
    public function compter(): int
    {
        return (int) $this->db->runQuery('SELECT COUNT(*) FROM user WHERE role_id = 2')->fetchColumn();
    }

    public function compterParActivite(int $activiteId): int
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM user WHERE role_id = 2 AND activite_id = ?',
            [$activiteId]
        )->fetchColumn();
    }

    public function compterConnectesDepuis(int $heures): int
    {
        return (int) $this->db->runQuery(
            "SELECT COUNT(*) FROM user WHERE role_id = 2 AND date_derniere_connexion >= datetime('now', ?)",
            ["-{$heures} hours"]
        )->fetchColumn();
    }

    public function listerPourAdmin(): array
    {
        return $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.date_creation, u.activite_id, a.libelle AS activite,
                    COUNT(p.id) AS nb_publications
             FROM user u
             JOIN activite a ON a.id = u.activite_id
             LEFT JOIN publication p ON p.user_id = u.id AND p.status_id = 1
             WHERE u.role_id = 2
             GROUP BY u.id
             ORDER BY u.username'
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function majDerniereConnexion(int $id): void
    {
        $this->db->runQuery("UPDATE user SET date_derniere_connexion = datetime('now') WHERE id = ?", [$id]);
    }

    public function modifierActivite(int $userId, int $activiteId, ?int $adminId): void
    {
        $this->db->transaction(function () use ($userId, $activiteId, $adminId) {
            $ancienne = $this->getActiviteId($userId);
            if ($ancienne === $activiteId) {
                return;
            }
            $this->db->runQuery('UPDATE user SET activite_id = ? WHERE id = ?', [$activiteId, $userId]);
            $this->db->runQuery(
                'INSERT INTO user_activite (user_id, ancien_activite, admin_id) VALUES (?, ?, ?)',
                [$userId, $ancienne, $adminId]
            );
        });
    }

    function getActiviteId(int $userId): int
    {
        return (int) $this->db->runQuery('SELECT activite_id FROM user WHERE id = ?', [$userId])->fetchColumn();
    }

    function getAllUsers(): array
    {
        return $this->db->runQuery('SELECT * FROM user')->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function getByPage(int $numeroPage): array
    {
        return $this->db->runQuery('SELECT * FROM user LIMIT 10 OFFSET ?', [$numeroPage])->fetchAll(\PDO::FETCH_ASSOC);
    }
}
