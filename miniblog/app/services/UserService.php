<?php

namespace app\services;

use Flight;
use flight\database\SimplePdo;
use app\models\UserActiviteModel;
use app\models\UserModel;

class UserService
{
    public const THEME_DEFAUT = 'clair';
    private const DOSSIER_THEMES = __DIR__ . '/../../public/assets/css/theme/';

    private UserModel $userModel;
    private UserActiviteModel $activiteModel;

    public function  __construct(UserModel $model, UserActiviteModel $activite)
    {
        $this->userModel = $model;
        $this->activiteModel = $activite;
    }

    public function changerActivite(int $user_id, int $nouvelle_activite_id, $admin_id): void
    {
        $this->userModel->modifierActivite($user_id, $nouvelle_activite_id, $admin_id);
    }

    public function creerUser(string $username, string $email, string $password)
    {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $this->userModel->creer($username, $email, $hash);
    }

    public function getUsers(): array
    {
        return $this->userModel->getAllUsers();
    }


   public function historiqueActivite(int $userId): array
    {
        return $this->activiteModel->listerParUser($userId);
    }

    /** Thème du user ; THEME_DEFAUT s'il n'en a pas ou si le fichier <nom>.css n'existe pas */
    public function getTheme(int $id): string
    {
        $theme = $this->userModel->getTheme($id);
        if ($theme === null || !is_file(self::DOSSIER_THEMES . $theme . '.css')) {
            return self::THEME_DEFAUT;
        }
        return $theme;
    }

    /** La session garde le thème pour les pages suivantes, la vue l'applique à la page en cours */
    public function setTheme(string $theme): void
    {
        $_SESSION['theme'] = $theme;
        Flight::view()->set('theme', $theme);
    }
}
