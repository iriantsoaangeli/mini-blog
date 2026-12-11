<?php

namespace app\controllers;

use app\models\TokenModel;
use app\services\CertifierService;
use app\services\MailService;
use Exception;

class CertifierController extends BaseController
{
    private const DUREE_TOKEN_MINUTES = 10;

    private CertifierService $certifierService;
    public function __construct($app)
    {
        parent::__construct($app);
        $this->certifierService = new CertifierService(new MailService(),new TokenModel($app->db()));
    }

    public function certifierEmail(string $token)
    {

        try {
            $this->certifierService->verify($token, $this->userConnecte()['id']);
            
        } catch (Exception $e) {
            throw $e;
        }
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
