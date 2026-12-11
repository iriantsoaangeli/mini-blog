<?php

namespace app\controllers;

use app\models\TokenModel;
use app\services\CertifierService;
use app\services\MailService;
use Exception;

class CertifierController extends BaseController
{
    private CertifierService $certifierService;
    public function __construct($app)
    {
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

}
