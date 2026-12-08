<?php

namespace app\services;

use flight\database\SimplePdo;
use app\models\UserActiviteModel;
use app\models\UserModel;

class UserService
{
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

    public function getUsersPage(int $numeroPage): array
    {
        return $this->userModel->getByPage($numeroPage);
    }

   public function historiqueActivite(int $userId): array
    {
        return $this->activiteModel->listerParUser($userId);
    }
}
