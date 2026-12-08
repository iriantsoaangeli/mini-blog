<?php

namespace app\models;

use flight\database\SimplePdo;
// bloquer modifiable
class LoginTentativeModel
{
    private int $bloc = 1; // minutes
    public function __construct(protected SimplePdo $db) {}

    public function estBloque(string $email, string $ip): bool
    {
        return (bool) $this->db->runQuery(
            "SELECT 1 FROM login_tentative WHERE email = ? AND ip = ? AND bloque_jusqua > datetime('now')",
            [$email, $ip]
        )->fetchColumn();
    }

    public function getBloc(): int
    {
        return $this->bloc;
    }
    public function enregistrerEchec(string $email, string $ip): void
    {
        // première tentative il y a plus d'1 minute : on repart de 1
        $this->db->runQuery(
            "INSERT INTO login_tentative (email, ip) VALUES (?, ?)
             ON CONFLICT (email, ip) DO UPDATE SET
                nb_tentatives = CASE WHEN date_premiere_tentative < datetime('now', '-1 minute')
                                     THEN 1 ELSE nb_tentatives + 1 END,
                bloque_jusqua = CASE WHEN date_premiere_tentative < datetime('now', '-1 minute')
                                     THEN NULL ELSE bloque_jusqua END,
                date_premiere_tentative = CASE WHEN date_premiere_tentative < datetime('now', '-1 minute')
                                     THEN datetime('now') ELSE date_premiere_tentative END",
            [$email, $ip]
        );
        $this->db->runQuery(
            "UPDATE login_tentative SET bloque_jusqua = datetime('now', '+{$this->bloc} minutes')
             WHERE email = ? AND ip = ? AND nb_tentatives > 5",
            [$email, $ip]
        );
    }

    public function supprimer(string $email, string $ip): void
    {
        $this->db->runQuery('DELETE FROM login_tentative WHERE email = ? AND ip = ?', [$email, $ip]);
    }
}
