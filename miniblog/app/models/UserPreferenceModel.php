<?php

namespace app\models;

use flight\database\SimplePdo;

class UserPreferenceModel
{
    protected SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** ['theme' => 'clair', 'langue' => 'fr'], ou null si le user n'a encore rien choisi */
    public function getPreferences(int $idUser): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT t.nom AS theme, l.code AS langue
             FROM user_preference p
             JOIN themes t ON t.id = p.theme_id
             JOIN langues l ON l.id = p.langue_id
             WHERE p.user_id = ?',
            [$idUser]
        );
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public function modifierTheme(int $idUser, int $themeId): void
    {
        $this->db->runQuery(
            'INSERT INTO user_preference (user_id, theme_id) VALUES (?, ?)
             ON CONFLICT (user_id) DO UPDATE SET theme_id = excluded.theme_id',
            [$idUser, $themeId]
        );
    }

    public function modifierLangue(int $idUser, int $langueId): void
    {
        $this->db->runQuery(
            'INSERT INTO user_preference (user_id, langue_id) VALUES (?, ?)
             ON CONFLICT (user_id) DO UPDATE SET langue_id = excluded.langue_id',
            [$idUser, $langueId]
        );
    }
}
