<?php

namespace app\controllers;

use app\models\TokenModel;
use app\models\UserModel;
use app\services\CertifierService;
use app\services\MailService;
use app\services\exceptions\TokenInvalideException;

class CertifierController extends BaseController
{
    private const DUREE_TOKEN_MINUTES = 10;

    private CertifierService $certifierService;
    public function __construct($app)
    {
        parent::__construct($app);
        $this->certifierService = new CertifierService(new MailService(), new TokenModel($app->db()), new UserModel($app->db()));
    }

    public function certifierEmail(string $token): void
    {
        // utilisateur connecté garanti par le middleware (à brancher)
        $userId = (int) $this->userConnecte()['id'];

        try {
            $this->certifierService->certifier($token, $userId);
            $_SESSION['user']['email_certifie'] = 1;
            $this->flash('succes', 'Adresse email certifiée.');
        } catch (TokenInvalideException $e) {
            $this->flash('erreur', $e->getMessage());
        }

        // redirection pour afficher le message flash
        $this->app->redirect('/');
    }

    public function sendEmail(): void
    {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/');
            return;
        }

        $token = $this->certifierService->genToken();
        // une erreur (base ou SMTP) remonte au handler 'error' qui la journalise
        $this->certifierService->createToken((int) $user['id'], $token, self::DUREE_TOKEN_MINUTES);
        $this->certifierService->envoyerEmailCertification($user['email'], $token);

        $this->flash('succes', 'Un email de certification a été envoyé à ' . $user['email'] . '.');
        $this->app->redirect('/');
    }
}
