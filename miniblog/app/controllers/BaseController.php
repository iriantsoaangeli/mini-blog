<?php
namespace app\controllers;

use flight\Engine;

abstract class BaseController
{
    public function __construct(protected Engine $app)
    {
    }

    protected function userConnecte(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    protected function estAdmin(): bool
    {
        return (int) ($this->userConnecte()['role_id'] ?? 0) === 1;
    }

    /**
     * Vrai si le jeton CSRF envoyé par le formulaire est celui de la session.
     * À appeler au début de chaque méthode qui reçoit un POST.
     */
    protected function csrfValide(): bool
    {
        $recu = (string) ($this->app->request()->data['csrf'] ?? '');
        return hash_equals($_SESSION['csrf'] ?? '', $recu);
    }

    /** Choix « Période » du filtre : valeur dans l'URL => libellé */
    protected const PERIODES = [
        'periode-1' => 'Dernières 24 h',
        'periode-7' => '7 derniers jours',
        'periode-30' => '30 derniers jours',
        'periode-365' => '12 derniers mois',
    ];

    /**
     * Lit ?filtre=...&tri=... dans l'URL.
     * filtre : 'periode-N' (N jours) ou 'user-N' (id du user) ; toute autre valeur est ignorée.
     * Renvoie ['filtre' => string, 'jours' => ?int, 'userId' => ?int, 'tri' => 'asc'|'desc']
     */
    protected function lireFiltres(): array
    {
        $query = $this->app->request()->query;
        $filtre = (string) ($query['filtre'] ?? '');
        $tri = ($query['tri'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $jours = null;
        $userId = null;

        if (isset(self::PERIODES[$filtre])) {
            $jours = (int) substr($filtre, strlen('periode-'));
        } elseif (preg_match('/^user-(\d+)$/', $filtre, $m)) {
            $userId = (int) $m[1];
        } else {
            $filtre = '';   // valeur inconnue : pas de filtre
        }

        return ['filtre' => $filtre, 'jours' => $jours, 'userId' => $userId, 'tri' => $tri];
    }

    /**
     * Affiche pages/<vue>.php dans common/layout.php.
     * $css : fichiers de public/assets/css/pages/ à charger en plus de global.css
     * $ts  : fichiers de public/assets/ts/pages/ (on charge leur .js compilé) à charger en plus de global
     */
    protected function afficher(string $vue, array $donnees, string $titre, array $css = [], array $ts = []): void
    {
        $this->rendre('pages/' . $vue, $donnees, $titre, $css, $ts, $vue);
    }

    /** Affiche errors/erreur.php avec le bon code HTTP (403, 404…) */
    protected function afficherErreur(int $code, string $message): void
    {
        $this->app->response()->status($code);
        $this->rendre('errors/erreur', ['code' => $code, 'message' => $message], (string) $code, [], [], 'erreur');
    }

    private function rendre(string $fichier, array $donnees, string $titre, array $css, array $ts, string $classePage): void
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

        $this->app->view()->set('userConnecte', $this->userConnecte());
        $this->app->view()->set('csrf', $_SESSION['csrf']);

        $this->app->render($fichier, $donnees, 'contenu');
        $this->app->render('common/layout', [
            'titre' => $titre,
            'css' => $css,
            'ts' => $ts,
            'classePage' => $classePage,
        ]);
    }

    public function afficherLanding(string $cote, array $donnees = []): void
    {
        $this->afficher('landing/', array_merge([
            'cote' => $cote,
            'erreur' => null,
            'email' => '',
            'erreurs' => [],
            'valeurs' => ['username' => '', 'email' => ''],
            'comptesTest' => (bool) $this->app->get('miniblog.comptes_test'),
        ], $donnees), 'miniblog', ['landing'], ['landing']);
    }

    protected function estAuteurOuAdmin(int $auteurId): bool
    {
        $user = $this->userConnecte();
        if ($user === null) {
            return false;
        }
        return (int) $user['id'] === $auteurId || $this->estAdmin();
    }

}
