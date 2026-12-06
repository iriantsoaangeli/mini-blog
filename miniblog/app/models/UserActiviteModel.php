<?php

namespace app\models;

use flight\database\PdoWrapper;

class UserActiviteModel{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function ajouter(int $userId, int $ancienneActiviteId): void {
        $this->db->runQuery(
            'INSERT INTO user_activite (user_id, ancien_activite, date_changement)
            VALUES (?, ?, datetime(\'now\'))',
            [$userId, $ancienneActiviteId]
        );
    }

    public function listerParUser(int $userId): array {
        return $this->db->runQuery(
            'SELECT ua.*, a.libelle FROM user_activite ua
            JOIN activite a ON a.id = ua.ancien_activite
            WHERE ua.user_id = ? ORDER BY ua.date_changement DESC',
            [$userId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}