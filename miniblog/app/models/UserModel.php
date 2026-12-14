<?php

namespace app\models;

use app\utils\Periode;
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

    /** Nom du thème choisi (table themes), null si le user n'en a pas */
    public function getTheme(int $id): ?string
    {
        $nom = $this->db->runQuery(
            'SELECT t.nom FROM user u JOIN themes t ON t.id = u.theme_id WHERE u.id = ?',
            [$id]
        )->fetchColumn();
        return $nom === false ? null : $nom;
    }

    public function modifierTheme(int $id, int $themeId): void
    {
        $this->db->runQuery('UPDATE user SET theme_id = ? WHERE id = ?', [$themeId, $id]);
    }

    public function marquerEmailCertifie(int $id): void
    {
        $this->db->runQuery('UPDATE user SET email_certifie = 1 WHERE id = ?', [$id]);
    }

    /**
     * Remplace l'email par une adresse confirmée par lien (donc certifiée)
     * et garde l'ancienne dans historique_mail, en une seule transaction.
     */
    public function remplacerEmailCertifie(int $id, string $nouvelEmail): void
    {
        $this->db->transaction(function () use ($id, $nouvelEmail) {
            $ancien = $this->trouverParId($id)['email'];
            $this->db->runQuery('UPDATE user SET email = ?, email_certifie = 1 WHERE id = ?', [$nouvelEmail, $id]);
            $this->db->runQuery(
                'INSERT INTO historique_mail (user_id, ancien_email, nouvel_email) VALUES (?, ?, ?)',
                [$id, $ancien, $nouvelEmail]
            );
        });
    }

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
    // Compter les utilisateurs inscrits avant une date
    public function compterInscritsAvant(string $avant): int
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM user WHERE role_id = 2 AND date_creation < ?',
            [$avant]
        )->fetchColumn();
    }

    /** Bornes en UTC, clés en heure locale */
    public function compterInscritsParTranche(string $debut, string $fin, string $unite, int $decalage): array
    {
        return $this->compterParTranche('date_creation', $debut, $fin, $unite, $decalage);
    }

    public function compterConnectesParTranche(string $debut, string $fin, string $unite, int $decalage): array
    {
        return $this->compterParTranche('date_derniere_connexion', $debut, $fin, $unite, $decalage);
    }

    /** $colonne vient du code ci-dessus, jamais de l'URL */
    private function compterParTranche(string $colonne, string $debut, string $fin, string $unite, int $decalage): array
    {
        return $this->db->runQuery(
            "SELECT strftime(?, {$colonne}, ?) AS tranche, COUNT(*) AS nb
             FROM user
             WHERE role_id = 2 AND {$colonne} >= ? AND {$colonne} < ?
             GROUP BY tranche",
            [Periode::FORMATS_SQL[$unite], "{$decalage} seconds", $debut, $fin]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function listerPourAdmin(int $page, int $parPage): array
    {
        $offset = (max(1, $page) - 1) * $parPage;
        return $this->db->runQuery(
            'SELECT u.id, u.username, u.email, u.date_creation, u.activite_id, a.libelle AS activite,
                    COUNT(p.id) AS nb_publications
             FROM user u
             JOIN activite a ON a.id = u.activite_id
             LEFT JOIN publication p ON p.user_id = u.id AND p.status_id = 1
             WHERE u.role_id = 2
             GROUP BY u.id
             ORDER BY u.username
             LIMIT ' . $parPage . ' OFFSET ' . $offset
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

}
