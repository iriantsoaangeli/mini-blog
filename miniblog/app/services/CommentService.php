<?php

namespace app\services;

use app\models\CommentModel;
use app\models\StatutCommentModel;

class CommentService
{
    private StatutCommentModel $statutCommentModel;
    private CommentModel $commentModel;

    public function __construct(StatutCommentModel $statutCommentModel, CommentModel $commentModel)
    {
        $this->statutCommentModel = $statutCommentModel;
        $this->commentModel = $commentModel;
    }

    public function commenter(int $publicationId, int $userId, string $contenu)
    {
        return $this->commentModel->creer($publicationId, $userId, $contenu);
    }

    /**
     * Change le statut d'un commentaire et garde l'ancien dans l'historique.
     * $adminId : id de l'admin qui agit, null si c'est l'auteur.
     */
    public function changerStatut(int $commentId, int $statutId, ?int $adminId = null): void
    {
        $commentaire = $this->commentModel->trouverParId($commentId);
        if ($commentaire === null) {
            return;
        }

        $this->statutCommentModel->ajouter($commentId, (int) $commentaire['status_id'], $adminId);
        $this->commentModel->modifierStatut($commentId, $statutId);
    }

    public function historiqueStatut(int $commentId): array
    {
        return $this->statutCommentModel->listerParComment($commentId);
    }
}
