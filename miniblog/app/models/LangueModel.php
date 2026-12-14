<?php

namespace app\models;

use flight\database\SimplePdo;

class LangueModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        return $this->db->runQuery('SELECT id, code, nom FROM langues ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
    }
}
