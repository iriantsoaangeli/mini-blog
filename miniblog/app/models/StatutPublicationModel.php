<?php

namespace app\models;

use flight\database\PdoWrapper;

class StatutPublicationModel
{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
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
            'SELECT sp.*, s.libelle FROM statut_publication sp
            JOIN statut s ON s.id = sp.ancien_status
            WHERE sp.publication_id = ?
            ORDER BY sp.date_changement DESC',
            [$publicationId]
        )->fetchAll(\PDO::FETCH_ASSOC);
    }
}