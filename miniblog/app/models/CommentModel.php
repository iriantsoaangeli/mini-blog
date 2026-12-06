<?php

namespace app\models;

use flight\database\PdoWrapper;

class CommentModel
{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->runQuery('SELECT * FROM comment WHERE id = ?', [$id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function listerParPublication(int $publicationId): array
    {
        return $this->db->runQuery(
            'SELECT * FROM comment WHERE publication_id = ?
            ORDER BY id',
            [$publicationId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function creer(int $publicationId, int $userId, string $contenu, int $statutId): array
    {
        $this->db->runQuery(
            'INSERT INTO comment (publication_id, user_id, content, status_id)
            VALUES (?, ?, ?, ?)',
            [$publicationId, $userId, $contenu, $statutId]
        );
        return $this->trouverParId($this->db->lastInsertId());
    }

    public function modifierStatut(int $id, int $statutid): void
    {
        $this->db->runQuery('UPDATE comment SET status_id = ? WHERE id = ?', [$statutid, $id]);
    }
}