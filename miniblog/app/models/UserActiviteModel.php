<?php

namespace app\models;

use flight\database\SimplePdo;

class UserActiviteModel{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function listerParUser(int $userId): array
    {
        return $this->db->runQuery(
            'SELECT ua.date_changement, a.libelle AS ancien, adm.username AS admin
             FROM user_activite ua
             JOIN activite a ON a.id = ua.ancien_activite
             LEFT JOIN user adm ON adm.id = ua.admin_id
             WHERE ua.user_id = ?
             ORDER BY ua.date_changement DESC, ua.id DESC',
            [$userId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}
