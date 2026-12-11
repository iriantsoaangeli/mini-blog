<?php

namespace app\models;
use flight\database\SimplePdo;

class TokenModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }
}
