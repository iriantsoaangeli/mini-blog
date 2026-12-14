<?php

namespace app\controllers;

use app\models\TokenModel;
use app\models\UserModel;
use app\services\MailService;
use app\services\MotDePasseService;
use app\services\exceptions\MotDePasseInvalideException;
use app\services\exceptions\TokenInvalideException;
use flight\Engine;
use flight\template\View;

/** Mot de passe oublié : routes publiques, le visiteur n'est pas connecté */
class MotDePasseController extends BaseController
{
    private const DUREE_TOKEN_MINUTES = 10;

    private MotDePasseService $motDePasseService;

    public function __construct(Engine $app)
    {
        parent::__construct($app);
        $this->motDePasseService = new MotDePasseService(
            new MailService(
                new View($app->get('flight.views.path')),
                $app->get('mail.expediteur'),
                $app->get('smtp.host'),
                $app->get('smtp.pass')
            ),
            new TokenModel($app->db()),
            new UserModel($app->db()),
            $app->db(),
            $app->get('miniblog.url')
        );
    }

    /** GET /password/forgot */
    public function formOubli(): void
    {
        $this->afficher('forgot', [], $this->lang()->get('mdp.oublie_titre'), ['auth']);
    }

    /** POST /password/forgot */
    public function envoyerLien(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $email = trim((string) ($this->app->request()->data['email'] ?? ''));

        // une erreur (base ou SMTP) remonte au handler 'error' qui la journalise
        $this->motDePasseService->demanderReinitialisation($email, self::DUREE_TOKEN_MINUTES);

        // même message que l'email existe ou non : on ne révèle pas quels emails sont inscrits
        $this->flash('succes', 'Si un compte existe avec cette adresse, un email a été envoyé.');
        $this->app->redirect('/login');
    }

    /** GET /password/reset/@token */
    public function formReinitialisation(string $token): void
    {
        try {
            $this->motDePasseService->verifierLien($token);
        } catch (TokenInvalideException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->app->redirect('/password/forgot');
            return;
        }
        $this->afficherReinitialisation($token, null);
    }

    /** POST /password/reset/@token */
    public function reinitialiser(string $token): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $data = $this->app->request()->data;

        try {
            $this->motDePasseService->reinitialiser(
                $token,
                (string) ($data['nouveau'] ?? ''),
                (string) ($data['confirmation'] ?? '')
            );
        } catch (MotDePasseInvalideException $e) {
            // le lien reste valable : on réaffiche le formulaire avec l'erreur
            $this->afficherReinitialisation($token, $e->getMessage());
            return;
        } catch (TokenInvalideException $e) {
            $this->flash('erreur', $e->getMessage());
            $this->app->redirect('/password/forgot');
            return;
        }

        $this->flash('succes', 'Mot de passe modifié, connectez-vous.');
        $this->app->redirect('/login');
    }

    private function afficherReinitialisation(string $token, ?string $erreur): void
    {
        $this->afficher('reset', ['token' => $token, 'erreur' => $erreur], 'Nouveau mot de passe', ['auth']);
    }
}
