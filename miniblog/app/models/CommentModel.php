<?php

namespace app\models;

use flight\database\SimplePdo;

class CommentModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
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
            'SELECT c.*, u.username
            FROM comment c
            JOIN user u ON u.id = c.user_id
            WHERE c.publication_id = ? AND c.status_id = 1 AND u.activite_id = 1
            ORDER BY c.date_commentaire, c.id',
            [$publicationId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function creer(int $publicationId, int $userId, string $contenu): array
    {
        $this->db->runQuery(
            'INSERT INTO comment (publication_id, user_id, content)
            VALUES (?, ?, ?)',
            [$publicationId, $userId, $contenu]
        );
        return $this->trouverParId($this->db->lastInsertId());
    }

    public function modifierStatut(int $id, int $statutid): void
    {
        // L'historique (comment_statut) est écrit par CommentService avec StatutCommentModel
        $this->db->runQuery('UPDATE comment SET status_id = ? WHERE id = ?', [$statutid, $id]);
    }
}
