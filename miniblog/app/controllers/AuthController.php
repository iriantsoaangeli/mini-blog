<?php
namespace app\controllers;

use app\models\UserModel;
use app\services\AuthService;
use app\services\exceptions\CredentialsException;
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

    public function formLogin(): void
    {
        if ($this->userConnecte()) {
            $this->app->redirect('/');
            return;
        }
        $this->afficherLogin(null, '');
    }

    public function login(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }

        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');   // pas de trim : un espace fait partie du mot de passe

        try {
            $this->auth->login($email, $password);
        } catch (CredentialsException) {
            $this->afficherLogin('Email ou mot de passe incorrect.', $email);
            return;
        }

        session_regenerate_id(true);
        $this->app->redirect('/');
    }

    public function formInscription(): void
    {
        if ($this->userConnecte()) {
            $this->app->redirect('/');
            return;
        }
        $this->afficherInscription([], [
            'username' => '',
            'email' => '',
        ]);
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

        // Validation serveur, une erreur précise par champ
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
            $this->auth->signin($valeurs['username'], $valeurs['email'], $password);            
        } catch (PDOException) {
            $this->afficherInscription(['username' => 'Ce username est déjà pris.'], $valeurs);
            return;
        } catch (CredentialsException) {
            $this->afficherErreur(500, "Le compte n'a pas pu être créé. Veuillez vérifier vos informations.");
            return;
        }

        session_regenerate_id(true);
        $this->app->redirect('/');
    }

    // deconnexion
    public function logout(): void {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $this->auth->logout();
        $this->app->redirect('/');
    }

    public function motDePasseOublie(): void {
        $this->afficher('forgot', [] , "Mot de passe oublié", ['auth']);
    }

    // affichage
    public function afficherLogin (?string $erreur, string $email): void {
        $this->afficher('login', [
            'erreur' => $erreur,
            'email' => $email,
        ], "Login", ['auth']);
    }

    public function afficherinscription(array $erreurs, array $valeurs): void {
        $this->afficher('inscription', [
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
        ], "Sign Up", ['auth']);
    }
}