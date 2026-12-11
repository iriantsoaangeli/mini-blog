<?php

namespace app\models;

use app\utils\Periode;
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

    /** ancien_activite 1 = suspension, 2 = réactivation */
    public function compterChangementsDepuis(int $ancienActivite, string $depuis): int
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM user_activite ua
             JOIN user u ON u.id = ua.user_id
             WHERE u.role_id = 2 AND ua.ancien_activite = ? AND ua.date_changement >= ?',
            [$ancienActivite, $depuis]
        )->fetchColumn();
    }

    public function compterChangementsParTranche(int $ancienActivite, string $debut, string $fin, string $unite, int $decalage): array
    {
        return $this->db->runQuery(
            'SELECT strftime(?, ua.date_changement, ?) AS tranche, COUNT(*) AS nb
             FROM user_activite ua
             JOIN user u ON u.id = ua.user_id
             WHERE u.role_id = 2 AND ua.ancien_activite = ?
               AND ua.date_changement >= ? AND ua.date_changement < ?
             GROUP BY tranche',
            [Periode::FORMATS_SQL[$unite], "{$decalage} seconds", $ancienActivite, $debut, $fin]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
