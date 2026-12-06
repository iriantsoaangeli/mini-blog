<?php

namespace app\controllers;

use app\models\CommentModel;
use app\models\PublicationModel;
use app\models\StatutPublicationModel;
use app\models\UserModel;
use app\services\PublicationService;

class PublicationController extends BaseController {
    public function accueil(): void {
        $this->afficherAccueil();
    }

    public function publier(): void {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }
        // recup le texte du formulaire
        $texte = trim ((string) ($this->app->request()->data['texte'] ?? ''));
        // Vérification de la longueur du texte
        $longueur = mb_strlen($texte);
        if ($longueur === 0 || $longueur > 1000) {
            // saisie conservée après l'erreur
            $this->afficherAccueil('Le texte doit contenir entre 1 et 1000 caractères.', $texte);
            return;
        }

        (new PublicationModel($this->app->db()))->creer((int) $user['id'], $texte);
        $this->app->redirect('/');
    }

    public function detail(string $id): void {
        $post = (new PublicationModel($this->app->db()))->trouverParId((int) $id);
        // Inexistante -> 404 ; supprimée ou auteur suspendu -> 404 sauf pour l'admin
        $masquee = $post !== null && ((int) $post['status_id'] === 2 || (int) $post['activite_id'] === 2);
        if ($post === null || ($masquee && !$this->estAdmin())) {
            $this->app->notFound();
            return;
        }

        $commentaires = (new CommentModel($this->app->db()))->listerParPublication((int) $id);
        $this->afficher('detail', [
            'post' => $post,
            'commentaires' => $commentaires,
        ], $post['username'] ?? 'Publication', ['detail']);
    }

    public function supprimer(string $id): void {
        $user = $this->userConnecte();
        if ($user === null) {
            $this->app->redirect('/login');
            return;
        }
        if (!$this->csrfValide()) {
            $this->afficherErreur(403, 'Formulaire expiré, rechargez la page.');
            return;
        }

        $post = (new PublicationModel($this->app->db()))->trouverParId((int) $id);
        if ($post === null || (int) $post['status_id'] === 2) {
            $this->app->notFound();
            return;
        }

        // Droit vérifié côté serveur : l'auteur ou l'admin, personne d'autre
        $estAuteur = (int) $post['user_id'] === (int) $user['id'];
        if (!$estAuteur && !$this->estAdmin()) {
            $this->afficherErreur(403, 'Vous ne pouvez pas supprimer cette publication.');
            return;
        }

        // Suppression logique (2 = supprimé) + ancien statut dans l'historique
        $service = new PublicationService(
            new PublicationModel($this->app->db()),
            new StatutPublicationModel($this->app->db())
        );
        $service->changerStatut((int) $id, 2, $estAuteur ? null : (int) $user['id']);

        $this->app->redirect('/');
    }

        private function afficherAccueil(?string $erreur = null, string $ancienTexte = ''): void {
        $f = $this->lireFiltres();
        $options = ['Période' => self::PERIODES];
        if ($f['userId'] !== null) {
            $auteur = (new UserModel($this->app->db()))->trouverParId($f['userId']);
            if ($auteur !== null) {
                $options['Utilisateur'] = ['user-' . $auteur['id'] => $auteur['username']];
            } else {
                // user inexistant : on fait comme s'il n'y avait pas de filtre
                $f['filtre'] = '';
                $f['userId'] = null;
            }
        }

        $posts = (new PublicationModel($this->app->db()))->lister($f['jours'], $f['userId'], $f['tri']);

        $this->afficher('accueil', [
            'posts'       => $posts,
            'options'     => $options,
            'filtre'      => $f['filtre'],
            'tri'         => $f['tri'],
            'erreur'      => $erreur,
            'ancienTexte' => $ancienTexte,
        ], 'Accueil', ['accueil'], ['accueil']);
    }
}