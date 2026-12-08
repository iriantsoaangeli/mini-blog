<?php

namespace app\controllers;

use app\models\PublicationModel;
use app\models\StatutPublicationModel;
use app\models\UserModel;
use app\services\DashboardService;
use app\services\PublicationService;
use Tracy\Debugger;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $pageNumber = (int) ($this->app->request()->query['page'] ?? 1);
        $db = $this->app->db();
        $dashboard = new DashboardService(new UserModel($db), new PublicationModel($db));
        $f = $this->lireFiltres();
        $kpi = $dashboard->kpi();
        $pagePublication = (int) ($this->app->request()->query['pagePublication'] ?? 1);

        $this->afficher('admin', [
            'kpi' => $kpi,
            'alerte' => $dashboard->alerteTousSuspendus($kpi),
            'parJour' => $dashboard->publicationsParJour(7),
            'users' => (new UserModel($db))->listerPourAdmin($pageNumber),
            'publications' => (new PublicationModel($db))->listerPourAdmin($f['jours'],$pagePublication = 1, 10, $f['tri']),
            'options' => ['Période' => self::PERIODES],
            'filtre' => $f['userId'] !== null ? '' : $f['filtre'],   // seule la période a du sens ici
            'tri' => $f['tri'],
            'pagination' => $this->paginer((new UserModel($db))->compter(), $pageNumber, 10),
            'paginationPublication' => $this->paginer((new PublicationModel($db))->compter($f['jours']), 1, 50),
        ], 'Tableau de bord', ['admin']);
    }

    public function corbeille(): void
    {
        $this->afficher('corbeille', [
            'publications' => (new PublicationModel($this->app->db()))->listerSupprimees(),
        ], 'Corbeille', ['admin']);
    }

    public function restaurer(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $db = $this->app->db();
        (new PublicationService(new PublicationModel($db), new StatutPublicationModel($db), $db))
            ->changerStatut((int) $id, 1, (int) $this->userConnecte()['id']);
        $this->flash('succes', 'Publication restaurée.');
        $this->app->redirect('/admin/corbeille');
    }

    public function supprimerDefinitivement(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        $fichier = (new PublicationModel($this->app->db()))->supprimerDefinitivement((int) $id);
        if ($fichier !== null) {
            // basename : jamais de chemin venant de la base
            @unlink(dirname(__DIR__, 2) . '/public/uploads/' . basename($fichier));
        }
        // l'historique en base part avec la publication : le journal est écrit dans app/log/corbeille.log
        Debugger::log(sprintf('Publication %d supprimée définitivement par %s', (int) $id, $this->userConnecte()['username']), 'corbeille');
        $this->flash('succes', 'Publication supprimée définitivement.');
        $this->app->redirect('/admin/corbeille');
    }
}
