<?php

namespace app\services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Exception;
use flight\template\View;


class MailService
{
    /**
     * $expediteur, $smtpHost, $smtpPass : 'mail.expediteur', 'smtp.host', 'smtp.pass' dans app/config/config.php.
     * Gmail impose que l'expéditeur soit le compte authentifié, d'où son usage aussi comme Username SMTP.
     */
    public function __construct(
        private View $vues,
        private string $expediteur,
        private string $smtpHost,
        private string $smtpPass
    ) {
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
            $mail->Host       = $this->smtpHost;      // ex. smtp.gmail.com
            $mail->SMTPAuth   = true;
            $mail->Username   = $this->expediteur;
            $mail->Password   = $this->smtpPass;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->expediteur, 'Miniblog');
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
