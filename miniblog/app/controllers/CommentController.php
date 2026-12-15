<?php
namespace app\controllers;

use app\controllers\BaseController;
use app\controllers\PublicationController;
use app\models\CommentModel;
use app\models\PublicationModel;
use app\models\StatutCommentModel;
use app\services\CommentService;

class CommentController extends BaseController
{
    public function commenter(string $id, bool $isJson = false): void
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
        if ($post === null || (int) $post['status_id'] === 2 || (int) $post['activite_id'] === 2) {
            $this->app->notFound();
            return;
        }

        $contenu = trim((string) ($this->app->request()->data['contenu'] ?? ''));
        $longueur = mb_strlen($contenu);
        if ($longueur === 0 || $longueur > 500) {
            (new PublicationController($this->app))->afficherDetail($post, $this->lang()->get('erreur.commentaire_longueur'), $contenu);
            return;
        }

        $commentaire = $this->service()->commenter((int) $id, (int) $user['id'], $contenu);
        if ($isJson) {
            $this->json($commentaire, 201);
            return;
        }
        $this->app->redirect('/publication/' . (int) $id . '#commentaires');
    }

    public function supprimer(string $id, bool $isJson = false): void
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
        $commentaire = (new CommentModel($this->app->db()))->trouverParId((int) $id);
        if ($commentaire === null || (int) $commentaire['status_id'] === 2) {
            $this->app->notFound();
            return;
        }

        $estAuteur = (int) $commentaire['user_id'] === (int) $user['id'];
        if (!$this->estAuteurOuAdmin((int) $commentaire['user_id'])) {
            $this->afficherErreur(403, 'erreur.supprimer_commentaire');
            return;
        }

        $this->service()->changerStatut((int) $id, 2, $estAuteur ? null : (int) $user['id']);
        if ($isJson) {
            $this->json(null, 204);
            return;
        }
        $this->app->redirect('/publication/' . (int) $commentaire['publication_id'] . '#commentaires');
    }

    public function service(): CommentService
    {
        return new CommentService(
            new StatutCommentModel($this->app->db()),
            new CommentModel($this->app->db()),
            $this->app->db()
        );
    }
}