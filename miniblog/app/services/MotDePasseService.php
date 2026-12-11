<?php

namespace app\services;

use app\models\TokenModel;
use app\models\UserModel;
use app\services\exceptions\MotDePasseInvalideException;
use app\services\exceptions\TokenInvalideException;
use Exception;
use flight\database\SimplePdo;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use Ramsey\Uuid\Uuid;

/** Mot de passe oublié : envoi du lien par mail, puis choix d'un nouveau mot de passe via ce lien */
class MotDePasseService
{
    private const LONGUEUR_MIN = 8;   // même règle que l'inscription et le changement depuis le profil

    /**
     * $db      : pour la transaction « nouveau mot de passe + lien marqué utilisé »
     * $urlSite : 'miniblog.url' dans app/config/config.php (sert au lien du mail)
     */
    public function __construct(
        private MailService $mailService,
        private TokenModel $tokenModel,
        private UserModel $userModel,
        private SimplePdo $db,
        private string $urlSite
    ) {
    }

    /**
     * Envoie le lien si l'email correspond à un compte actif.
     * Sinon ne fait rien et ne lève rien : le contrôleur affiche le même message dans tous les cas,
     * pour ne pas révéler quels emails sont inscrits.
     */
    public function demanderReinitialisation(string $email, int $minutes): void
    {
        $user = $this->userModel->trouverParEmail($email);
        if ($user === null || (int) $user['activite_id'] === 2) {   // 2 = suspendu
            return;
        }

        $token = Uuid::uuid4()->toString();
        $expiration = new \DateTime('now', new \DateTimeZone('UTC'));
        $expiration->add(new \DateInterval('PT' . $minutes . 'M'));
        $this->tokenModel->createToken(
            (int) $user['id'], $token, $expiration->format('Y-m-d H:i:s'), null, TokenModel::TYPE_REINITIALISATION
        );
        $this->envoyerEmailReinitialisation($user['email'], $token);
    }

    /** Pour afficher le formulaire : lève TokenInvalideException si le lien est inconnu, expiré ou déjà utilisé */
    public function verifierLien(string $token): void
    {
        $this->trouverLien($token);
    }

    /**
     * Change le mot de passe et marque le lien utilisé, en une seule transaction.
     * Lien vérifié d'abord : un lien invalide renvoie vers la demande, quel que soit le mot de passe saisi.
     */
    public function reinitialiser(string $token, string $nouveau, string $confirmation): void
    {
        $lien = $this->trouverLien($token);

        if (mb_strlen($nouveau) < self::LONGUEUR_MIN) {
            throw new MotDePasseInvalideException('Le mot de passe doit faire au moins ' . self::LONGUEUR_MIN . ' caractères.');
        }
        if ($confirmation !== $nouveau) {
            throw new MotDePasseInvalideException('Les deux mots de passe ne sont pas identiques.');
        }

        $this->db->transaction(function () use ($lien, $nouveau) {
            $this->userModel->modifierMotDePasse((int) $lien['user_id'], password_hash($nouveau, PASSWORD_BCRYPT));
            $this->tokenModel->marquerUtilise((int) $lien['id']);
        });
    }

    private function trouverLien(string $token): array
    {
        $lien = $this->tokenModel->trouverReinitialisation($token);
        if ($lien === null) {
            throw new TokenInvalideException('Lien de réinitialisation invalide, expiré ou déjà utilisé.');
        }
        return $lien;
    }

    private function envoyerEmailReinitialisation(string $email, string $token): void
    {
        $html = $this->mailService->rendre('mails/mail', [
            'titre' => 'Réinitialisez votre mot de passe',
            'paragraphes' => [
                'Bonjour,',
                'Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe.',
            ],
            'bouton' => ['texte' => 'Choisir un mot de passe', 'url' => rtrim($this->urlSite, '/') . '/password/reset/' . $token],
            'note' => "Ce lien expire bientôt et ne sert qu'une fois. Si vous n'avez rien demandé, ignorez ce mail : votre mot de passe ne change pas.",
        ]);
        try {
            $this->mailService->setupMail(new PHPMailer(true), $email, 'Réinitialiser votre mot de passe', $html);
        } catch (PHPMailerException $e) {
            throw new Exception("Erreur lors de l'envoi de l'email : " . $e->getMessage() . ' au mail ' . $email);
        }
    }
}
