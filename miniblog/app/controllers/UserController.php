<?php

namespace app\controllers;
use app\models\PublicationModel;
use app\models\UserModel;

class UserController extends BaseController {
    public function espace(string $id): void {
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

        // Sur l'espace, seul le filtre « Période » a du sens (on est déjà chez un user)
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
            'options'     => [
                'Période' => self::PERIODES,
            ],
            'filtre' => $f['filtre'],
            'tri'    => $f['tri'],
            'estAdmin' => $this->estAdmin(),   // boutons Suspendre / Réactiver (§9.4)
            'pagination' => $pagination,
            'parametres' => array_filter(['filtre' => $f['filtre'], 'tri' => $f['tri']]),
        ], "Espace de {$proprietaire['username']}", ['espace']); // pas de script propre
    }
}