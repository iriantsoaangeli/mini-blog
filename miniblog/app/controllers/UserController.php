<?php

namespace app\controllers;
use app\models\PublicationModel;
use app\models\UserActiviteModel;
use app\models\UserModel;
use app\services\UserService;
use flight\Engine;

class UserController extends BaseController
{
    private UserService $userService;

    public function __construct(Engine $app, UserService $userService)
    {
        parent::__construct($app);
        $this->userService = $userService;
    }

    public function espace(string $id): void
    {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }

        $proprietaire = (new UserModel($this->app->db()))->trouverParId((int) $id);
        if ($proprietaire === null) {
            $this->app->notFound();
            return;
        }
        // Accès : le propriétaire ou l'admin (changer l'id dans l'URL ne suffit pas)
        if ((int) $user['id'] !== (int) $proprietaire['id'] && !$this->estAdmin()) {
            $this->afficherErreur(403, 'erreur.acces_espace');
            return;
        }

        $f = $this->lireFiltres();
        if ($f['userId'] !== null) {
            $f['filtre'] = '';
        }
        $publications = new PublicationModel($this->app->db());
        $total = $publications->compterParUser((int) $proprietaire['id'], $f['jours']);
        $parPage = $this->lireParPage();
        $pagination = $this->paginer($total, $f['page'], $parPage);
        $posts = $publications->listerParUser((int) $proprietaire['id'], $f['jours'], $f['tri'], $pagination['page'], $parPage);

        $this->afficher('espace', [
            'proprietaire' => $proprietaire,
            'posts' => $posts,
            'total' => $total,
            'filtre' => $f['filtre'],
            'tri' => $f['tri'],
            'estAdmin' => $this->estAdmin(),
            'historique' => $this->estAdmin()
                ? (new UserActiviteModel($this->app->db()))->listerParUser((int) $proprietaire['id'])
                : [],
            'pagination' => $pagination,
            'parametres' => array_filter(['filtre' => $f['filtre'], 'tri' => $f['tri'], 'parPage' => $parPage]),
        ], $this->lang()->get('espace.titre', $proprietaire['username']), ['espace']); // pas de script propre
    }

    public function suspendre(string $id): void
    {
        $this->changerActivite((int) $id, 2, 'message.compte_suspendu');
    }

    public function reactiver(string $id): void
    {
        $this->changerActivite((int) $id, 1, 'message.compte_reactive');
    }

    private function changerActivite(int $id, int $activite, string $message): void
    {
        // AdminMiddleware a déjà filtré : ce test est une double sécurité
        if (!$this->csrfValide() || !$this->estAdmin()) {
            $this->afficherErreur(403, 'Action refusée.');
            return;
        }
        $admin = $this->userConnecte();
        if ($id === (int) $admin['id']) {
            $this->afficherErreur(403, 'Tu ne peux pas suspendre ton propre compte.');
            return;
        }
        $users = new UserModel($this->app->db());
        if ($users->trouverParId($id) === null) {
            $this->app->notFound();
            return;
        }

        $users->modifierActivite($id, $activite, (int) $admin['id']);
        $this->flash('succes', $message);
        // retour sur la page du clic : espace ou tableau de bord
        $this->app->redirect($this->app->request()->referrer ?: '/user/' . $id);
    }

    /** POST /changeTheme/@id */
    public function changeTheme(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        if (!$this->userService->changeTheme((int) $this->userConnecte()['id'], (int) $id)) {
            $this->app->notFound();
            return;
        }
        $this->app->redirect('/');
    }

    /** POST /changeLangue/@id */
    public function changeLangue(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'erreur.formulaire_expire');
            return;
        }
        if (!$this->userService->changeLangue((int) $this->userConnecte()['id'], (int) $id)) {
            $this->app->notFound();
            return;
        }
        $this->app->redirect('/');
    }

    public function profil(): void
    {
        $this->afficherProfil();
    }

    public function changerMotDePasse(): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $data = $this->app->request()->data;
        $ancien = (string) ($data['ancien'] ?? '');
        $nouveau = (string) ($data['nouveau'] ?? '');
        $confirmation = (string) ($data['confirmation'] ?? '');

        $users = new UserModel($this->app->db());
        $moi = $users->trouverParId((int) $this->userConnecte()['id']);

        $erreurs = [];
        if (!password_verify($ancien, $moi['password'])) {
            $erreurs['ancien'] = "L'ancien mot de passe est incorrect.";
        }
        if (mb_strlen($nouveau) < 8) {
            $erreurs['nouveau'] = 'Le mot de passe doit faire au moins 8 caractères.';
        }
        if ($confirmation !== $nouveau) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if ($erreurs) {
            $this->afficherProfil($erreurs);
            return;
        }

        $users->modifierMotDePasse((int) $moi['id'], password_hash($nouveau, PASSWORD_BCRYPT));
        session_regenerate_id(true);
        $this->flash('succes', 'Mot de passe modifié.');
        $this->app->redirect('/profil');
    }

    public function changerEmail(): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $mdp = (string) ($data['password'] ?? '');

        $users = new UserModel($this->app->db());
        $moi = $users->trouverParId((int) $this->userConnecte()['id']);

        $erreurs = [];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = "L'adresse email n'est pas valide.";
        } elseif (($autre = $users->trouverParEmail($email)) !== null && (int) $autre['id'] !== (int) $moi['id']) {
            $erreurs['email'] = 'Cette adresse email est déjà utilisée.';
        }
        if (!password_verify($mdp, $moi['password'])) {
            $erreurs['password'] = 'Mot de passe incorrect.';
        }
        if ($erreurs) {
            $this->afficherProfil($erreurs, ['email' => $email]);
            return;
        }

        $users->modifierEmail((int) $moi['id'], $email);
        $_SESSION['user']['email'] = $email;
        $this->flash('succes', 'Adresse email modifiée.');
        $this->app->redirect('/profil');
    }

    /** Le rôle n'est jamais lu dans un formulaire : aucun champ ne permet de le changer */
    private function afficherProfil(array $erreurs = [], array $valeurs = []): void
    {
        $moi = $this->userConnecte();
        $this->afficher('profil', [
            'moi' => $moi,
            'erreurs' => $erreurs,
            'valeurs' => $valeurs + ['email' => $moi['email']],
        ], 'Profil', ['auth', 'profil']);
    }
}
