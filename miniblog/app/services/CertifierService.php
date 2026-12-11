<?php

namespace app\services;

use app\models\TokenModel;
use app\models\UserModel;
use Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

use app\services\exceptions\SessionException;
use app\services\exceptions\EmailDejaCertifieException;
use app\services\exceptions\TokenInvalideException;
use Ramsey\Uuid\Uuid;


class CertifierService
{

    private PHPMailer $mailer;

    /** $urlSite : 'miniblog.url' dans app/config/config.php, ex. http://localhost:8000 (sert au lien du mail) */
    public function __construct(private MailService $mailService, private TokenModel $tokenModel, private UserModel $userModel, private string $urlSite)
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
        $subject = "Certifier votre adresse email";
        $html = $this->mailService->rendre('mails/mail', [
            'titre' => 'Certifiez votre adresse email',
            'paragraphes' => [
                'Bonjour,',
                'Cliquez sur le bouton ci-dessous pour certifier votre adresse email.',
            ],
            'bouton' => ['texte' => 'Certifier mon email', 'url' => rtrim($this->urlSite, '/') . '/certifier/' . $token],
            'note' => "Ce lien expire bientôt. Si vous n'avez rien demandé, ignorez ce mail.",
        ]);
        try {
            $this->mailService->setupMail($this->mailer, $email, $subject, $html);
        } catch (PHPMailerException $e) {
            throw new Exception('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage().'au mail '.$email);
        }
    }

    public function verify(string $token,int $id): bool
    {
        // getToken ne renvoie que les tokens non expirés (filtre SQL)
        return $this->tokenModel->getToken($token, $id) !== null;
    }

    /** Lu en base, pas en session : la session peut être périmée */
    public function verifierPasDejaCertifie(int $id): void
    {
        $user = $this->userModel->trouverParId($id);
        if ($user !== null && (int) $user['email_certifie'] === 1) {
            throw new EmailDejaCertifieException('Votre adresse email est déjà certifiée.');
        }
    }

    /** Passe email_certifie à 1 si le token est valide pour cet utilisateur */
    public function certifier(string $token, int $id): void
    {
        $this->verifierPasDejaCertifie($id);
        if (!$this->verify($token, $id)) {
            throw new TokenInvalideException('Lien de certification invalide ou expiré.');
        }
        $this->userModel->marquerEmailCertifie($id);
    }

    public function createToken(int $userId, string $token, int $minutes, ?string $nouvelEmail = null): void
    {
        $expiration = new \DateTime('now', new \DateTimeZone('UTC'));
        $expiration->add(new \DateInterval("PT" . $minutes . "M"));
        $this->tokenModel->createToken($userId, $token, $expiration->format('Y-m-d H:i:s'), $nouvelEmail);
    }
}
