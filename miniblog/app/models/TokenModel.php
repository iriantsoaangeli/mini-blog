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
        $sql = "INSERT INTO tokens (user_id, token, expiration, nouvel_email, type) VALUES (?, ?, ?, ?, ?)";
        $params = [$userId, $token, $expiration, $nouvelEmail, $type];
        if ($this->db->runQuery($sql, $params)->rowCount() === 0)
        throw new \Exception("Erreur lors de la création du token");
    }

    /** Token de certification seulement : un lien de réinitialisation ne doit pas certifier un email */
    public function getToken(string $token,int $id): ?array
    {
        $hashedToken = hash('sha256', $token);
        $sql = "SELECT * FROM tokens WHERE token = ? AND expiration > datetime('now') AND user_id = ? AND type = ?";
        $params = [$hashedToken, $id, self::TYPE_CERTIFICATION];
        $result = $this->db->runQuery($sql, $params)->fetch();

        return $result ?: null;
    }

    /**
     * Lien « mot de passe oublié » : cherché par le token seul, le visiteur n'est pas connecté.
     * Renvoie null si le lien est inconnu, expiré ou déjà utilisé.
     */
    public function trouverReinitialisation(string $token): ?array
    {
        $hashedToken = hash('sha256', $token);
        $sql = "SELECT * FROM tokens WHERE token = ? AND type = ? AND expiration > datetime('now') AND date_utilisation IS NULL";
        $result = $this->db->runQuery($sql, [$hashedToken, self::TYPE_REINITIALISATION])->fetch();

        return $result ?: null;
    }

    /** Lien à usage unique : on note la date d'usage au lieu de supprimer (traçabilité) */
    public function marquerUtilise(int $id): void
    {
        $this->db->runQuery("UPDATE tokens SET date_utilisation = datetime('now') WHERE id = ?", [$id]);
    }
}
