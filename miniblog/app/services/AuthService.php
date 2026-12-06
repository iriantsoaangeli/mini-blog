<?php

namespace app\services;

use flight\database\PdoWrapper;
use app\models\UserModel;
use app\services\exceptions\CredentialsException;
use app\services\exceptions\SessionException;
use app\services\utils\ToucheurDeSession;
use Exception;
use PDOException;

class AuthService
{
    protected UserModel $userModel;

    public function __construct(UserModel $model)
    {
        $this->userModel = $model;
    }

    public  function login(string $email, string $password): void
    {
        $user =  $this->userModel->checkUser($email, $password);
        ToucheurDeSession::start();
        if ($user === null || isset($user['id']) === false)
            throw new CredentialsException('Identifiants invalides');
        $_SESSION['user'] = $user;
    }

    public function logout(): void
    {
        ToucheurDeSession::destroy();
    }

    public function signin(string $username, string $mail, string $mdp)
    {
        try {
            $this->userModel->creer($username, $mail, password_hash($mdp, PASSWORD_BCRYPT));
            $this->login($mail, $mdp);
        } catch (PDOException $e) {
            throw $e;
        } catch (CredentialsException $e) {
            throw new CredentialsException("Le compte n'a pas pu être créé. Veuillez vérifier vos informations.");
        }
    }
}
