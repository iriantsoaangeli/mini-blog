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
}
