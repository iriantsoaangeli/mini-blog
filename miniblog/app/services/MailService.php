<?php

namespace app\services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Exception;
use flight\template\View;


class MailService
{
    // Gmail impose que l'expéditeur soit le compte authentifié
    private const EXPEDITEUR = 'iriantsoaangeli@gmail.com';

    public function __construct(private View $vues)
    {
    }

    /** Rend un gabarit de app/views (ex. 'mails/mail') en HTML pour le corps d'un mail */
    public function rendre(string $vue, array $donnees): string
    {
        return $this->vues->fetch($vue, $donnees);
    }

    function setupMail(object $mail, string $destinataire, string $sujet, string $html)
    {
        try {
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST');      // ex. smtp.gmail.com
            $mail->SMTPAuth   = true;
            $mail->Username   = self::EXPEDITEUR;
            $mail->Password   = getenv('SMTP_PASS');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(self::EXPEDITEUR, 'Miniblog');
            $mail->addAddress($destinataire);

            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            $mail->AltBody = strip_tags($html);

            return $mail->send();
        } catch (PHPMailerException $e) {
            throw new Exception('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage().' au mail '.$destinataire);
        }
    }
}
