<?php

namespace app\services;

use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

use Exception\app\services\exceptions\SessionException;
use Ramsey\Uuid\Uuid;


class CertifierService
{

    private PHPMailer $mailer;

    public function __construct(private MailService $mailService)
    {
        $this->mailer = new PHPMailer(true);
        $this->mailService = $mailService;
    }

    public function generateCertifierToken(): string
    {
        return Uuid::uuid4()->toString();
    }

    public function sendCertifierEmail(string $email)
    {
        $uid =
            $subject = "Certifier votre adresse email";
        $html = "<p>Bonjour,</p>
<p>Veuillez cliquer sur le lien ci-dessous pour certifier votre adresse email : <a href='http://localhost/certifier?token=" . $this->generateCertifierToken() . "'>Certifier</a></p>";

        try {
            $this->mailService->setupMail($this->mailer, $email, $subject, $html);
        } catch (PHPMailerException $e) {
            throw new Exception('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage());
        }
    }
}
