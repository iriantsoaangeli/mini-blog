<?php

namespace app\controllers;

use app\models\CommentModel;
use app\models\PublicationModel;
use app\models\StatutPublicationModel;
use app\models\UserModel;
use app\services\PublicationService;
use app\utils\Upload;

class PublicationController extends BaseController
{
    public function accueil(): void
    {
        if ($this->userConnecte() === null) {
            $this->afficherLanding('login');
            return;
        }
        $this->afficherAccueil();
    }

    public function publier(): void
    {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'erreur.formulaire_expire');
            return;
        }
        // recup le texte du formulaire
        $texte = trim((string) ($this->app->request()->data['texte'] ?? ''));
        // Vérification de la longueur du texte
        $longueur = mb_strlen($texte);
        if ($longueur === 0 || $longueur > 1000) {
            // saisie conservée après l'erreur
            $this->afficherAccueil($this->lang()->get('erreur.texte_longueur'), $texte);
            return;
        }

        // image jointe (optionnelle), vérifiée après le texte : rien n'est enregistré si le texte est refusé
        try {
            $fichier = Upload::image(
                $this->app->request()->files['fichier'] ?? null,
                dirname(__DIR__, 2) . '/public/uploads'
            );
        } catch (\RuntimeException $e) {
            $this->afficherAccueil($this->lang()->get($e->getMessage()), $texte);
            return;
        }

        (new PublicationModel($this->app->db()))->creer((int) $user['id'], $texte, $fichier);
        $this->flash('succes', 'message.publication_envoyee');
        $this->app->redirect('/');
    }

    public function detail(string $id): void
    {
        // si par hasard pas connecte
        if ($this->userConnecte() === null) {
            $this->afficherLanding('login');
            return;
        }
        $post = (new PublicationModel($this->app->db()))->trouverParId((int) $id);
        // regarde si c'est admin
        $masquee = $post !== null && ((int) $post['status_id'] === 2 || (int) $post['activite_id'] === 2);
        if ($post === null || ($masquee && !$this->estAdmin())) {
            $this->app->notFound();
            return;
        }
        $this->afficherDetail($post);
    }

    public function afficherDetail(array $post, ?string $erreurCom = null, string $ancienCom = ''): void
    {
        $commentaires = (new CommentModel($this->app->db()))->listerParPublication((int) $post['id']);
        foreach ($commentaires as &$com) {
            $com['peutSupprimer'] = $this->estAuteurOuAdmin((int) $com['user_id']);
        }
        unset($com);

        $this->afficher('detail', [
            'post' => $post,
            'commentaires' => $commentaires,
            'peutSupprimer' => $this->estAuteurOuAdmin((int) $post['user_id']),
            'peutModifier' => (int) $post['user_id'] === (int) ($this->userConnecte()['id'] ?? 0),
            'erreurCommentaire' => $erreurCom,
            'ancienCommentaire' => $ancienCom,
            'historique' => $this->estAdmin()
                ? (new StatutPublicationModel($this->app->db()))->listerParPublication((int) $post['id'])
                : [],
        ], $this->lang()->get('detail.titre', $post['username']), ['detail']);
    }

    public function supprimer(string $id): void
    {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'erreur.formulaire_expire');
            return;
        }

        $post = (new PublicationModel($this->app->db()))->trouverParId((int) $id);
        if ($post === null || (int) $post['status_id'] === 2) {
            $this->app->notFound();
            return;
        }
        // verification server du role
        $estAuteur = (int) $post['user_id'] === (int) $user['id'];
        if (!$this->estAuteurOuAdmin((int) $post['user_id'])) {
            $this->afficherErreur(403, 'erreur.supprimer_publication');
            return;
        }
        // logique suppression
        $service = new PublicationService(
            new PublicationModel($this->app->db()),
            new StatutPublicationModel($this->app->db()),
            $this->app->db()
        );
        $service->changerStatut((int) $id, 2, $estAuteur ? null : (int) $user['id']);

        $this->flash('succes', 'message.publication_supprimee');
        // retour sur la page du clic (fil, espace, tableau de bord)
        $this->app->redirect($this->app->request()->referrer ?: '/');
    }

    public function formModifier(string $id): void
    {
        $post = $this->publicationModifiable((int) $id);
        if ($post !== null) {
            $this->afficherModifier($post, null, $post['texte']);
        }
    }

    public function modifier(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'erreur.formulaire_expire');
            return;
        }
        $post = $this->publicationModifiable((int) $id);
        if ($post === null) {
            return;
        }

        $texte = trim((string) ($this->app->request()->data['texte'] ?? ''));
        $longueur = mb_strlen($texte);
        if ($longueur === 0 || $longueur > 1000) {
            $this->afficherModifier($post, $this->lang()->get('erreur.texte_longueur'), $texte);
            return;
        }

        (new PublicationModel($this->app->db()))->modifierTexte((int) $id, $texte);
        $this->app->redirect('/publication/' . (int) $id);
    }

    private function publicationModifiable(int $id): ?array
    {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return null;
        }
        $post = (new PublicationModel($this->app->db()))->trouverParId($id);
        if ($post === null || (int) $post['status_id'] === 2) {
            $this->app->notFound();
            return null;
        }
        if ((int) $post['user_id'] !== (int) $user['id']) {
            $this->afficherErreur(403, 'erreur.modifier_publication');
            return null;
        }
        return $post;
    }

    private function afficherModifier(array $post, ?string $erreur, string $texte): void
    {
        $this->afficher('modifier', [
            'post' => $post,
            'erreur' => $erreur,
            'texte' => $texte,
        ], $this->lang()->get('modifier.titre'), ['accueil'], ['accueil']);
    }

    private function afficherAccueil(?string $erreur = null, string $ancienTexte = ''): void
    {
        $f = $this->lireFiltres();
        $auteur = null;
        if ($f['userId'] !== null) {
            $trouve = (new UserModel($this->app->db()))->trouverParId($f['userId']);
            if ($trouve !== null) {
                $auteur = ['valeur' => 'user-' . $trouve['id'], 'libelle' => $trouve['username']];
            } else {
                // pas d'user pas de filtre
                $f['filtre'] = '';
                $f['userId'] = null;
            }
        }

        $publications = new PublicationModel($this->app->db());
        $total = $publications->compter($f['jours'], $f['userId'], $f['q'], $f['dans']);
        $parPage = $this->lireParPage();
        $pagination = $this->paginer($total, $f['page'], $parPage);
        $posts = $publications->lister($f['jours'], $f['userId'], $f['tri'], $f['q'], $f['dans'], $pagination['page'], $parPage);

        $this->afficher('accueil', [
            'posts' => $posts,
            'auteur' => $auteur,
            'total' => $total,
            'filtre' => $f['filtre'],
            'tri' => $f['tri'],
            'erreur' => $erreur,
            'ancienTexte' => $ancienTexte,
            'q' => $f['q'],
            'dans' => $f['dans'],
            'pagination' => $pagination,
            // gardés dans les liens de pagination (vides retirés)
            'parametres' => array_filter([
                'filtre' => $f['filtre'],
                'tri' => $f['tri'],
                'q' => $f['q'],
                'dans' => $f['q'] !== '' ? $f['dans'] : '',
                'parPage' => $parPage,
            ]),
        ], $this->lang()->get('header.accueil'), ['accueil'], ['accueil']);
    }

    /** Fil filtré et paginé selon l'URL (?filtre, ?tri, ?q, ?dans, ?page, ?parPage) : page d'accueil et JSON */
    private function lireFil(): array
    {
        $f = $this->lireFiltres();
        $auteur = null;
        if ($f['userId'] !== null) {
            $trouve = (new UserModel($this->app->db()))->trouverParId($f['userId']);
            if ($trouve !== null) {
                $auteur = ['valeur' => 'user-' . $trouve['id'], 'libelle' => $trouve['username']];
            } else {
                // pas d'user pas de filtre
                $f['filtre'] = '';
                $f['userId'] = null;
            }
        }

        $publications = new PublicationModel($this->app->db());
        $total = $publications->compter($f['jours'], $f['userId'], $f['q'], $f['dans']);
        $parPage = $this->lireParPage();
        $pagination = $this->paginer($total, $f['page'], $parPage);
        $posts = $publications->lister($f['jours'], $f['userId'], $f['tri'], $f['q'], $f['dans'], $pagination['page'], $parPage);

        return ['f' => $f, 'auteur' => $auteur, 'total' => $total, 'parPage' => $parPage,
                'pagination' => $pagination, 'posts' => $posts];
    }
}