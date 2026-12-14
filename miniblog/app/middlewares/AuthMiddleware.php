<?php

namespace app\middlewares;

use app\models\UserModel;
use flight\Engine;

/**
 * Routes réservées aux connectés. Le user est relu en base à chaque page :
 * un compte suspendu est déconnecté tout de suite, le rôle ne vient jamais du client.
 */
class AuthMiddleware
{
    public function __construct(protected Engine $app) {}

    public function before(array $params): void
    {
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        $user = $id ? (new UserModel($this->app->db()))->trouverParId($id) : null;

        if ($user === null || (int) $user['activite_id'] === 2) {
            unset($_SESSION['user'], $_SESSION['preference']);
            $this->app->redirect('/login');
            exit;
        }

        unset($user['password']);
        $_SESSION['user'] = $user;
    }
}
