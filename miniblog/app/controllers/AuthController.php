<?php
namespace app\controllers;

use app\models\UserModel;
use app\services\AuthService;
use app\services\exceptions\CompteSuspenduException;
use app\services\exceptions\CredentialsException;
use app\services\exceptions\TropDeTentativesException;
use app\utils\ToucheurDeSession;
use flight\Engine;
use PDOException;

class AuthController extends BaseController
{
    private UserModel $users;
    private AuthService $auth;

    public function __construct(Engine $app, UserModel $users, AuthService $auth)
    {
        parent::__construct($app);
        $this->users = $users;
        $this->auth = $auth;
    }
    // connexion
    public function formLogin(): void
    {
        if ($this->userConnecte()) {
            $this->app->redirect('/');
            return;
        }
        $this->afficherLanding('login');
    }

    public function login(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }

        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        try {
            $this->auth->login($email, $password, $this->app->request()->ip);
        } catch (TropDeTentativesException | CompteSuspenduException $e) {
            $this->afficherLogin($e->getMessage(), $email);
            return;
        } catch (CredentialsException) {
            $this->afficherLogin('Email ou mot de passe incorrect.', $email);
            return;
        }

        session_regenerate_id(true);   // garde le contenu : le flash survit
        $this->flash('succes', 'Connecté.');
        $this->app->redirect('/');
    }

    public function formInscription(): void
    {
        if ($this->userConnecte()) {
            $this->app->redirect('/');
            return;
        }
        $this->afficherLanding('signup');
    }

    public function inscrire(): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }

        $data = $this->app->request()->data;
        $valeurs = [
            'username' => trim((string) ($data['username'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
        ];
        $password = (string) ($data['password'] ?? '');
        $confirmation = (string) ($data['confirmation'] ?? '');

        $erreurs = [];
        if ($valeurs['username'] === '' || mb_strlen($valeurs['username']) > 50) {
            $erreurs['username'] = 'Le username doit faire entre 1 et 50 caractères.';
        }
        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'adresse email n'est pas valide.";
        } elseif ($this->users->trouverParEmail($valeurs['email']) !== null) {
            $erreurs['email'] = 'Cette adresse email est déjà utilisée.';
        }
        if (mb_strlen($password) < 8) {
            $erreurs['password'] = 'Le mot de passe doit faire au moins 8 caractères.';
        }
        if ($confirmation !== $password) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if ($erreurs) {
            $this->afficherInscription($erreurs, $valeurs);
            return;
        }

        try {
            $this->auth->signin($valeurs['username'], $valeurs['email'], $password, $this->app->request()->ip);
        } catch (PDOException) {
            $this->afficherInscription(['username' => 'Ce username est déjà pris.'], $valeurs);
            return;
        } catch (CredentialsException) {
            $this->afficherErreur(500, "Le compte n'a pas pu être créé. Veuillez vérifier vos informations.");
            return;
        }

        session_regenerate_id(true);
        $this->flash('succes', 'Compte créé. Bienvenue !');
        $this->app->redirect('/');
    }

    // deconnexion
    public function logout(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $this->auth->logout();
        ToucheurDeSession::start();   // logout() a détruit la session : on la rouvre pour le message
        $this->flash('succes', 'Déconnecté.');
        $this->app->redirect('/');
    }

    public function motDePasseOublie(): void
    {
        $this->afficher('forgot', [], "Mot de passe oublié", ['auth']);
    }

    // affichage
    public function afficherLogin(?string $erreur, string $email): void
    {
        $this->afficherLanding('login', [
            'erreur' => $erreur,
            'email' => $email
        ]);
    }

    public function afficherInscription(array $erreurs, array $valeurs): void
    {
        $this->afficherLanding('signup', [
            'erreurs' => $erreurs,
            'valeurs' => $valeurs
        ]);
    }
}