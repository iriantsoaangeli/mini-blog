<?php

namespace app\models;

use flight\database\SimplePdo;

class PublicationModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT p.*, u.username, u.activite_id
            FROM publication p
            JOIN user u ON u.id = p.user_id
            WHERE p.id = ?',
            [$id]
        );
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function lister(?int $jours = null, ?int $userId = null, string $tri = 'desc'): array
    {
        $sql = 'SELECT p.*, u.username
            FROM publication p
            JOIN user u ON u.id = p.user_id
            WHERE p.status_id = 1 AND u.activite_id = 1';
        $params = [];

        if ($jours !== null) {
            $sql .= " AND p.date_publication >= datetime('now', ?)";
            $params[] = "-{$jours} days";
        }
        if ($userId !== null) {
            $sql .= ' AND p.user_id = ?';
            $params[] = $userId;
        }

        $sql .= ' ORDER BY p.date_publication ' . ($tri === 'asc' ? 'ASC' : 'DESC');

        return $this->db->runQuery($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function listerParUser(int $userId, ?int $jours = null, string $tri = 'desc'): array
    {
        $sql = 'SELECT * FROM publication WHERE user_id = ? AND status_id = 1';
        $params = [$userId];

        if ($jours !== null) {
            $sql .= " AND date_publication >= datetime('now', ?)";
            $params[] = "-{$jours} days";
        }

        $sql .= ' ORDER BY date_publication ' . ($tri === 'asc' ? 'ASC' : 'DESC');

        return $this->db->runQuery($sql, $params)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** $fichier : nom de l'image dans public/uploads/, ou null */
    public function creer(int $userId, string $texte, ?string $fichier = null): array
    {
        $this->db->runQuery(
            'INSERT INTO publication (user_id, texte, fichier) VALUES (?, ?, ?)',
            [$userId, $texte, $fichier]
        );
        return $this->trouverParId(($this->db->lastInsertId()));
    }

    public function modifierTexte(int $id, string $texte): void
    {
        $this->db->runQuery('UPDATE publication SET texte = ? WHERE id = ?', [$texte, $id]);
    }

    public function modifierStatut(int $id, int $statutId): void
    {
        $this->db->runQuery('UPDATE publication SET status_id = ? WHERE id = ?', [$statutId, $id]);
    }
}