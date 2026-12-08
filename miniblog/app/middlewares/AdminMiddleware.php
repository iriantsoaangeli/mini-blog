<?php

namespace app\middlewares;

/** Routes réservées à l'admin (connecté + role_id 1) */
class AdminMiddleware extends AuthMiddleware
{
    public function before(array $params): void
    {
        parent::before($params);
        if ((int) $_SESSION['user']['role_id'] !== 1) {
            $this->app->pageErreur(403, 'Réservé aux administrateurs.');
        }
    }
}
