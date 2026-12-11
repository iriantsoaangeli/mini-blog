<?php

namespace app\services;

use app\models\TokenModel;
use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

use app\services\exceptions\SessionException;
use Ramsey\Uuid\Uuid;


class CertifierService
{

    private PHPMailer $mailer;

    public function __construct(private MailService $mailService, private TokenModel $tokenModel)
    {
        $this->mailer = new PHPMailer(true);
        $this->mailService = $mailService;
        $this->tokenModel = $tokenModel;
    }

    public function genToken(): string
    {
        return Uuid::uuid4()->toString();
    }

    public function envoyerEmailCertification(string $email,string $token): void
    {
        $uid =
            $subject = "Certifier votre adresse email";
        $html = "<p>Bonjour,</p>
<p>Veuillez cliquer sur le lien ci-dessous pour certifier votre adresse email : <a href='http://localhost/certifier/" . $token . "'>Certifier</a></p>";
        try {
            $this->mailService->setupMail($this->mailer, $email, $subject, $html);
        } catch (PHPMailerException $e) {
            throw new Exception('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage());
        }
    }

    public function verify(string $token,int $id): bool
    {
        $result = $this->tokenModel->getToken($token, $id);

        return ($result == null || !$result || !$this->checkDate($result)) ? false : true;
    }

    public function checkDate(array $tokenData): bool
    {
        // expiration stockée en UTC, comme datetime('now') de SQLite
        $utc = new \DateTimeZone('UTC');
        $expiration = new \DateTime($tokenData['expiration'], $utc);
        $now = new \DateTime('now', $utc);

        return $now < $expiration;
    }

    public function createToken(int $userId, string $token, int $minutes): void
    {
        $expiration = new \DateTime('now', new \DateTimeZone('UTC'));
        $expiration->add(new \DateInterval("PT" . $minutes . "M"));
        $this->tokenModel->createToken($userId, $token, $expiration->format('Y-m-d H:i:s'));
    }
}
