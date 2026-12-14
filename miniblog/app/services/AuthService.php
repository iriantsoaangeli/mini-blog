<?php

namespace app\services;

use flight\database\PdoWrapper;
use app\models\LoginTentativeModel;
use app\models\UserModel;
use app\services\exceptions\CompteSuspenduException;
use app\services\exceptions\CredentialsException;
use app\services\exceptions\TropDeTentativesException;
use app\services\exceptions\SessionException;
use app\utils\ToucheurDeSession;
use Exception;
use PDOException;

class AuthService
{
    protected UserModel $userModel;
    private LoginTentativeModel $tentatives;
    private UserService $userService;

    public function __construct(UserModel $model, LoginTentativeModel $tentatives, UserService $userService)
    {
        $this->userModel = $model;
        $this->tentatives = $tentatives;
        $this->userService = $userService;
    }

    public function login(string $email, string $password, string $ip): void
    {
        if ($this->tentatives->estBloque($email, $ip)) {
            throw new TropDeTentativesException('Trop de tentatives, réessayez dans ' . $this->tentatives->getBloc() . ' minutes.');
        }

        $user = $this->userModel->checkUser($email, $password);
        if ($user === null) {
            $this->tentatives->enregistrerEchec($email, $ip);
            throw new CredentialsException('Identifiants invalides');
        }
        if ((int) $user['activite_id'] === 2) {
            throw new CompteSuspenduException('Ce compte est suspendu.');
        }

        $this->tentatives->supprimer($email, $ip);
        $this->userModel->majDerniereConnexion((int) $user['id']);
        unset($user['password']);
        ToucheurDeSession::start();
        $_SESSION['user'] = $user;
        $this->userService->setPreferences($this->userService->getPreferences((int) $user['id']));
    }

    public function logout(): void
    {
        ToucheurDeSession::destroy();
    }

    public function signin(string $username, string $mail, string $mdp, string $ip)
    {
        try {
            $this->userModel->creer($username, $mail, password_hash($mdp, PASSWORD_BCRYPT));
            $this->login($mail, $mdp, $ip);
        } catch (PDOException $e) {
            throw $e;
        } catch (CredentialsException $e) {
            throw new CredentialsException("Le compte n'a pas pu être créé. Veuillez vérifier vos informations.");
        }
    }
}
