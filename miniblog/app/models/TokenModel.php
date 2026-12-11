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

    public function createToken(int $userId, string $token, string $expiration):void
    {
        $token =  hash('sha256', $token);
        $sql = "INSERT INTO tokens (user_id, token, expiration) VALUES (:user_id, :token, :expiration)";
        $params = [
            ':user_id' => $userId,
            ':token' => $token,
            ':expiration' => $expiration
        ];
        if( $this->db->runQuery($sql, $params)->rowCount() > 0)
        throw new \Exception("Erreur lors de la création du token");
    }

    public function getToken(string $token,int $id): ?array
    {
        $hashedToken = hash('sha256', $token);
        $sql = "SELECT * FROM tokens WHERE token = :token AND expiration > NOW() AND user_id = :user_id";
        $params = [':token' => $hashedToken, ':user_id' => $id];
        $result = $this->db->runQuery($sql, $params)->fetch();

        return $result ?: null;
    }
}
