<?php

namespace app\services;

use PHPMailer\PHPMailer\PHPMailer;
use Exception\app\services\exceptions\SessionException;

class CertifierService{

    public function __construct(private PHPMailer $mailer){
        $this->mailer = $mailer;
    }
}