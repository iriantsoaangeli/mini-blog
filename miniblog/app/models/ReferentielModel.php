<?php

namespace app\models;

use flight\database\PdoWrapper;

class ReferentielModel
{
    protected PdoWrapper $db;

    public function __construct(PdoWrapper $db)
    {
        $this->db = $db;
    }

    public function listerRoles(): array
    {
        return $this->db->runQuery('SELECT * FROM role ORDER BY label')->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function listerActivites(): array
    {
        return $this->db->runQuery('SELECT * FROM activite ORDER BY libelle')->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function listerStatuts(): array
    {
        return $this->db->runQuery('SELECT * FROM statut ORDER BY libelle')->fetchAll(\PDO::FETCH_ASSOC);
    }
}