<?php

namespace app\models;

use flight\database\PdoWrapper;

class PublicationModel
{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->runQuery('SELECT * FROM publication WHERE id = ?', [$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function lister(): array
    {
        return $this->db->runQuery(
            'SELECT p.*, u.username
            FROM publication p
            JOIN user u ON u.id = p.user_id
            ORDER BY p.date_publication DESC'
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function listerParUser(int $userId): array
    {
        return $this->db->runQuery(
            'SELECT * FROM publication WHERE user_id = ?
            ORDER BY date_publication DESC',
            [$userId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function creer(int $userId, string $texte, int $statutId): array
    {
        $this->db->runQuery(
            "INSERT INTO publication (user_id, texte, date_publication, status_id)
            VALUES (?, ?, datetime('now'), ?)",
            [$userId, $texte, $statutId]
        );
        return $this->trouverParId(($this->db->lastInsertId()));
    }

    public function modiferStatut(int $id, int $statutId): void
    {
        $this->db->runQuery('UPDATE publication SET status_id = ? WHERE id = ?', [$statutId, $id]);
    }
}