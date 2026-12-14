<?php

namespace app\models;

use flight\database\SimplePdo;

class ThemeModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        return $this->db->runQuery('SELECT id, nom FROM themes ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
    }
}
