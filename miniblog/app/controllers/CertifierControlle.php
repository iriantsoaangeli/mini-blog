<?php

namespace app\controllers;

use app\services\CertifierService;

class CertifierController{
    public function __construct(private CertifierService $certifierService)
    {
        $this->certifierService = $certifierService;
    }
}