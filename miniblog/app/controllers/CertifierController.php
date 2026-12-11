<?php

namespace app\controllers;

use app\models\TokenModel;
use app\models\UserModel;
use app\services\CertifierService;
use app\services\MailService;
use app\services\exceptions\EmailDejaCertifieException;
use app\services\exceptions\EmailDejaUtiliseException;
use app\services\exceptions\TokenInvalideException;
use app\utils\ToucheurDeSession;
use flight\template\View;

class CertifierController extends BaseController
{
    private const DUREE_TOKEN_MINUTES = 10;

    private CertifierService $certifierService;
    public function __construct($app)
    {
        parent::__construct($app);
        $this->certifierService = new CertifierService(
            new MailService(
                new View($app->get('flight.views.path')),
                $app->get('mail.expediteur'),
                $app->get('smtp.host'),
                $app->get('smtp.pass')
            ),
            new TokenModel($app->db()),
            new UserModel($app->db()),
            $app->get('miniblog.url')
        );
    }

    public function certifierEmail(string $token): void
    {
        // utilisateur connecté garanti par le middleware (à brancher)
        $userId = (int) $this->userConnecte()['id'];

        try {
            $nouvelEmail = $this->certifierService->certifier($token, $userId);
            if ($nouvelEmail !== null) {
                ToucheurDeSession::destroy();
                ToucheurDeSession::start();   // session détruite : on la rouvre pour le message
                $this->flash('succes', 'Adresse email modifiée. Reconnectez-vous avec ' . $nouvelEmail . '.');
                $this->app->redirect('/');
                return;
            }
            $_SESSION['user']['email_certifie'] = 1;
            $this->flash('succes', 'Adresse email certifiée.');
        } catch (TokenInvalideException | EmailDejaCertifieException | EmailDejaUtiliseException $e) {
            $this->flash('erreur', $e->getMessage());
        }

        // redirection pour afficher le message flash
        $this->app->redirect('/');
    }

    public function sendEmail(string $nouvelEmail = null): void
    {
        if (!$nouvelEmail || $nouvelEmail == null) 
            $this->sendCertificationEmail();
        else
            $this->sendCertificationNouvelEmail($nouvelEmail);

        $this->app->redirect('/');
    }

    public function sendCertificationNouvelEmail(string $nouvelEmail){
        // utilisateur connecté garanti par le middleware (à brancher)
        $user = $this->userConnecte();
        
        // le mail part à la nouvelle adresse, et le token la garde pour le clic sur le lien
        $this->sendCertification((int) $user['id'], $nouvelEmail, $nouvelEmail);
    }

    public function sendCertificationEmail()
    {

        // utilisateur connecté garanti par le middleware (à brancher)
        $user = $this->userConnecte();

        try {
            $this->certifierService->verifierPasDejaCertifie((int) $user['id']);
            $this->sendCertification((int) $user['id'], $user['email']);
        } catch (EmailDejaCertifieException $e) {
            $this->flash('erreur', $e->getMessage());
        }
    }

    /**
     * Partie commune : crée un token pour $userId et envoie le lien de certification à $email.
     * $nouvelEmail : null = certifier l'email actuel ; sinon adresse à mettre en place au clic sur le lien
     */
    private function sendCertification(int $userId, string $email, ?string $nouvelEmail = null): void
    {
        $token = $this->certifierService->genToken();
        // une erreur (base ou SMTP) remonte au handler 'error' qui la journalise
        $this->certifierService->createToken($userId, $token, self::DUREE_TOKEN_MINUTES, $nouvelEmail);
        $this->certifierService->envoyerEmailCertification($email, $token);
        $this->flash('succes', 'Un email de certification a été envoyé à ' . $email . '.');
    }
}
