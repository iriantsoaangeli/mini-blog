<?php

namespace app\controllers;
use app\models\PublicationModel;
use app\models\UserActiviteModel;
use app\models\UserModel;

class UserController extends BaseController
{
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
            $this->afficherErreur(403, "Vous n'avez pas acces a cet espace.");
            return;
        }

        $f = $this->lireFiltres();
        if ($f['userId'] !== null) {
            $f['filtre'] = '';
        }
        $publications = new PublicationModel($this->app->db());
        $total = $publications->compterParUser((int) $proprietaire['id'], $f['jours']);
        $pagination = $this->paginer($total, $f['page'], PublicationModel::PAR_PAGE);
        $posts = $publications->listerParUser((int) $proprietaire['id'], $f['jours'], $f['tri'], $pagination['page']);

        $this->afficher('espace', [
            'proprietaire' => $proprietaire,
            'posts' => $posts,
            'options' => [
                'Période' => self::PERIODES,
            ],
            'filtre' => $f['filtre'],
            'tri' => $f['tri'],
            'estAdmin' => $this->estAdmin(),
            'historique' => $this->estAdmin()
                ? (new UserActiviteModel($this->app->db()))->listerParUser((int) $proprietaire['id'])
                : [],
            'pagination' => $pagination,
            'parametres' => array_filter(['filtre' => $f['filtre'], 'tri' => $f['tri']]),
        ], "Espace de {$proprietaire['username']}", ['espace']); // pas de script propre
    }

    public function suspendre(string $id): void
    {
        $this->changerActivite((int) $id, 2, 'Compte suspendu.');
    }

    public function reactiver(string $id): void
    {
        $this->changerActivite((int) $id, 1, 'Compte réactivé.');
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
}
