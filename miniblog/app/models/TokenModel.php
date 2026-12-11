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

    public const TYPE_CERTIFICATION = 'certification';
    public const TYPE_REINITIALISATION = 'reinitialisation';

    /**
     * $nouvelEmail : null = certifier l'email actuel ; sinon adresse à mettre en place au clic sur le lien
     * $type        : TYPE_CERTIFICATION (email) ou TYPE_REINITIALISATION (mot de passe oublié)
     */
    public function createToken(int $userId, string $token, string $expiration, ?string $nouvelEmail = null, string $type = self::TYPE_CERTIFICATION):void
    {
        $token =  hash('sha256', $token);
        $sql = "INSERT INTO tokens (user_id, token, expiration, nouvel_email) VALUES (?, ?, ?, ?)";
        $params = [$userId, $token, $expiration, $nouvelEmail];
        if ($this->db->runQuery($sql, $params)->rowCount() === 0)
        throw new \Exception("Erreur lors de la création du token");
    }

    public function getToken(string $token,int $id): ?array
    {
        $hashedToken = hash('sha256', $token);
        $sql = "SELECT * FROM tokens WHERE token = ? AND expiration > datetime('now') AND user_id = ?";
        $params = [$hashedToken, $id];
        $result = $this->db->runQuery($sql, $params)->fetch();

        return $result ?: null;
    }
}
