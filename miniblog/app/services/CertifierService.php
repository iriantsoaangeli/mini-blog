<?php

namespace app\services;

use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

use Exception\app\services\exceptions\SessionException;

class CertifierService
{

    public function __construct(private PHPMailer $mailer)
    {
        $this->mailer = $mailer;
    }

    public function sendCertifierEmail(string $email) {}
}
