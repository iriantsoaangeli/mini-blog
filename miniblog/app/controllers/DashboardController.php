<?php

namespace app\controllers;

use app\models\PublicationModel;
use app\models\StatutPublicationModel;
use app\models\UserActiviteModel;
use app\models\UserModel;
use app\services\DashboardService;
use app\services\PublicationService;
use app\utils\Periode;
use Tracy\Debugger;

class DashboardController extends BaseController
{
    public function index(): void
    {
        $db = $this->app->db();
        $users = new UserModel($db);
        $publications = new PublicationModel($db);
        $dashboard = new DashboardService($users, $publications, new UserActiviteModel($db));
        $f = $this->lireFiltres();
        $kpi = $dashboard->kpi();
        $periode = Periode::depuisRequete($this->app->request()->query->getData());
        $filtre = $f['jours'] !== null ? $f['filtre'] : '';   // seule une durée a du sens ici
        $depuis = $f['jours'] !== null ? Periode::enUtc(new \DateTimeImmutable("-{$f['jours']} days")) : null;

        $parPageUsers = $this->lireParPage();
        $parPagePublication = $this->lireParPage('parPagePublication');
        $paginationUsers = $this->paginer($users->compter(), $f['page'], $parPageUsers);
        $pagePublication = max(1, (int) ($this->app->request()->query['pagePublication'] ?? 1));
        $paginationPublication = $this->paginer(
            $publications->compterPourAdmin($depuis),
            $pagePublication,
            $parPagePublication
        );

        $this->afficher('admin', [
            'kpi' => $kpi,
            'alerte' => $dashboard->alerteTousSuspendus($kpi),
            'periode' => $periode,
            'cartes' => $dashboard->cartes($periode, $this->lang()),
            'calendrier' => $dashboard->calendrier($periode),
            'heures' => $dashboard->heures($periode),
            'users' => $users->listerPourAdmin($paginationUsers['page'], $parPageUsers),
            'publications' => $publications->listerPourAdmin($depuis, $paginationPublication['page'], $f['tri'], $parPagePublication),
            'filtre' => $filtre,
            'tri' => $f['tri'],
            'pagination' => $paginationUsers,
            'paginationPublication' => $paginationPublication,
            // Chaque pagination garde la page de l'autre liste et le filtre dans ses liens
            'parametresUsers' => array_filter([...$periode->parametres(), 'filtre' => $filtre, 'tri' => $f['tri'], 'pagePublication' => $paginationPublication['page'], 'parPagePublication' => $parPagePublication]),
            'parametresPublications' => array_filter([...$periode->parametres(), 'filtre' => $filtre, 'tri' => $f['tri'], 'page' => $paginationUsers['page'], 'parPage' => $parPageUsers]),
            // Valeurs par défaut (tri desc, page 1) retirées : l'URL reste courte
            'parametresPeriode' => array_filter([
                'filtre' => $filtre,
                'tri' => $f['tri'] === 'asc' ? 'asc' : '',
                'page' => $paginationUsers['page'] > 1 ? $paginationUsers['page'] : 0,
                'pagePublication' => $paginationPublication['page'] > 1 ? $paginationPublication['page'] : 0,
                'parPage' => $parPageUsers !== self::PAR_PAGE_DEFAUT ? $parPageUsers : 0,
                'parPagePublication' => $parPagePublication !== self::PAR_PAGE_DEFAUT ? $parPagePublication : 0,
            ]),
        ], $this->lang()->get('admin.titre'), ['admin'], ['admin']);
    }

    public function corbeille(): void
    {
        $publications = new PublicationModel($this->app->db());
        $parPage = $this->lireParPage();
        $pagination = $this->paginer(
            $publications->compteSupprimees(),
            max(1, (int) ($this->app->request()->query['page'] ?? 1)),
            $parPage);
        $this->afficher('corbeille', [
            'publications' => $publications->listerSupprimees($pagination['page'], $parPage),
            'pagination' => $pagination,
        ], $this->lang()->get('corbeille.titre'), ['admin']);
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
