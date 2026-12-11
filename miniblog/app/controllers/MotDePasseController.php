<?php

namespace app\controllers;

use app\models\TokenModel;
use app\models\UserModel;
use app\services\MailService;
use app\services\MotDePasseService;
use app\services\exceptions\MotDePasseInvalideException;
use app\services\exceptions\TokenInvalideException;
use flight\Engine;
use flight\template\View;

/** Mot de passe oublié : routes publiques, le visiteur n'est pas connecté */
class MotDePasseController extends BaseController
{
    private const DUREE_TOKEN_MINUTES = 10;

    private MotDePasseService $motDePasseService;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->motDePasseService = new MotDePasseService(
            new MailService(
                new View($app->get('flight.views.path')),
                $app->get('mail.expediteur'),
                $app->get('smtp.host'),
                $app->get('smtp.pass')
            ),
            new TokenModel($app->db()),
            new UserModel($app->db()),
            $app->db(),
            $app->get('miniblog.url')
        );
    }

    /** GET /password/forgot */
    public function formOubli(): void
    {
        $this->afficher('forgot', [], 'Mot de passe oublié', ['auth']);
    }
}
