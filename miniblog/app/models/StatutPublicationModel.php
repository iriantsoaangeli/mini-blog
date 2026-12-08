<?php

namespace app\models;

use flight\database\SimplePdo;

class StatutPublicationModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function ajouter(int $publicationId, int $statutId, ?int $adminId): void {
        $this->db->runQuery(
            'INSERT INTO statut_publication (publication_id, ancien_status, admin_id, date_changement)
            VALUES (?, ?, ?, datetime(\'now\'))',
            [$publicationId, $statutId, $adminId]
        );
    }

    public function listerParPublication(int $publicationId): array {
        return $this->db->runQuery(
            'SELECT sp.date_changement, s.libelle AS ancien, adm.username AS admin
            FROM statut_publication sp
            JOIN statut s ON s.id = sp.ancien_status
            LEFT JOIN user adm ON adm.id = sp.admin_id
            WHERE sp.publication_id = ?
            ORDER BY sp.date_changement DESC, sp.id DESC',
            [$publicationId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}