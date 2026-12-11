<?php

namespace app\controllers;

use app\services\CertifierService;
use Exception;

class CertifierController extends BaseController
{
    public function __construct(private CertifierService $certifierService)
    {
        $this->certifierService = $certifierService;
    }

    public function certifierEmail($token)
    {

        try {
            $this->certifierService->verify($token, $this->userConnecte()['id']);
            
        } catch (Exception $e) {
            throw $e;
        }
    }
}
