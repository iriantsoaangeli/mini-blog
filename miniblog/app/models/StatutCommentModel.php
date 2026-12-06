<?php

namespace app\models;

use flight\database\PdoWrapper;

class StatutCommentModel {
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db) {
        $this->db = $db;
    }

    public function ajouter(int $commentId, int $statutId, ?int $adminId): void {
        $this->db->runQuery(
            'INSERT INTO comment_statut (comment_id, ancien_status, admin_id, date_changement)
            VALUES (?, ?, ?, datetime(\'now\'))',
            [$commentId, $statutId, $adminId]
        );
    }

    public function listerParComment(int $commentId): array {
        return $this->db->runQuery(
            'SELECT cs.*, s.libelle FROM comment_statut cs
            JOIN statut s ON s.id = cs.ancien_status
            WHERE cs.comment_id = ? ORDER BY cs.date_changement DESC',
            [$commentId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}