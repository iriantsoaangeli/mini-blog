<?php
namespace app\controllers;

use app\utils\LangDispenser;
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

    /** Textes dans la langue de la page en cours */
    protected function lang(): LangDispenser
    {
        return $this->app->view()->get('lang');
    }

    /** On garde la clé, pas le texte : la page suivante peut être dans une autre langue (login, logout) */
    protected function flash(string $type, string $cle, string ...$valeurs): void
    {
        $_SESSION['flash'] = ['type' => $type, 'cle' => $cle, 'valeurs' => $valeurs];
    }

    protected function csrfValide(): bool
    {
        $recu = (string) ($this->app->request()->data['csrf'] ?? '');
        return hash_equals($_SESSION['csrf'] ?? '', $recu);
    }

    /** Valeur dans l'URL => clé du libellé dans app/lang/ */
    protected const PERIODES = [
        'periode-1' => 'filtre.24h',
        'periode-7' => 'filtre.7j',
        'periode-30' => 'filtre.30j',
        'periode-365' => 'filtre.12m',
    ];

    protected const PAR_PAGE_CHOIX = [3, 5, 10];
    protected const PAR_PAGE_DEFAUT = 5;

    /** ?parPage=… validé : hors des choix → 5 */
    protected function lireParPage(string $variable = 'parPage'): int
    {
        $parPage = (int) ($this->app->request()->query[$variable] ?? self::PAR_PAGE_DEFAUT);
        return in_array($parPage, self::PAR_PAGE_CHOIX, true) ? $parPage : self::PAR_PAGE_DEFAUT;
    }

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
            $filtre = '';   // inconnue pas de filtre
        }
        // limite a 100 chars pour pas cook la base
        $recherche = trim(mb_substr((string) ($query['q'] ?? ''), 0, 100));
        $dans = ($query['dans'] ?? '') === 'user' ? 'user' : 'contenu';
        $page = max(1, (int) ($query['page'] ?? 1));   // ?page=0 ou ?page=abc → 1

        return ['filtre' => $filtre, 'jours' => $jours, 'userId' => $userId, 'tri' => $tri,
                'q' => $recherche, 'dans' => $dans, 'page' => $page];
    }

    protected function paginer(int $total, int $pageDemandee, int $parPage): array
    {
        $pages = max(1, (int) ceil($total / $parPage));
        return ['page' => min($pageDemandee, $pages), 'pages' => $pages, 'parPage' => $parPage, 'total' => $total];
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

    /** $cle : texte de l'erreur dans app/lang/ */
    protected function afficherErreur(int $code, string $cle): void
    {
        $this->app->response()->status($code);
        $this->rendre('errors/erreur', ['code' => $code, 'message' => $this->lang()->get($cle)], (string) $code, [], [], 'erreur');
    }

    private function rendre(string $fichier, array $donnees, string $titre, array $css, array $ts, string $classePage): void
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

        $this->app->view()->set('userConnecte', $this->userConnecte());
        $this->app->view()->set('csrf', $_SESSION['csrf']);
        $this->app->view()->set('parPageChoix', self::PAR_PAGE_CHOIX);
        $this->app->view()->set('periodes', self::PERIODES);
        $this->app->view()->set('flash', $_SESSION['flash'] ?? null);
        unset($_SESSION['flash']);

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
        $this->afficher('landing', array_merge([
            'cote' => $cote,
            'erreur' => null,
            'email' => '',
            'erreurs' => [],
            'valeurs' => ['username' => '', 'email' => ''],
            'comptesTest' => (bool) $this->app->get('miniblog.comptes_test'),
        ], $donnees), 'miniblog', ['landing'], ['landing']);
    }

    /** $isJson : l'action renvoie ses données en JSON au lieu d'afficher la page ; 204 = statut seul, sans corps */
    protected function json(mixed $data, int $code = 200): void
    {
        if ($code === 204) {
            $this->app->response()->status(204);
            return;
        }
        $this->app->json($data, $code);
    }

    /** Un user ne sort jamais en JSON avec son hash de mot de passe */
    protected function sansSecrets(array $user): array
    {
        unset($user['password']);
        return $user;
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
