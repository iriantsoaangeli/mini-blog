<?php

namespace app\services;

use app\models\CommentModel;
use app\models\StatutCommentModel;
use flight\database\SimplePdo;

class CommentService
{
    private StatutCommentModel $statutCommentModel;
    private CommentModel $commentModel;
    private SimplePdo $db;

    public function __construct(StatutCommentModel $statutCommentModel, CommentModel $commentModel, SimplePdo $db)
    {
        $this->statutCommentModel = $statutCommentModel;
        $this->commentModel = $commentModel;
        $this->db = $db;
    }

    public function commenter(int $publicationId, int $userId, string $contenu)
    {
        return $this->commentModel->creer($publicationId, $userId, $contenu);
    }

    public function changerStatut(int $commentId, int $statutId, ?int $adminId = null): void
    {
        $this->db->transaction(function () use ($commentId, $statutId, $adminId) {
            $commentaire = $this->commentModel->trouverParId($commentId);
            if ($commentaire === null || (int) $commentaire['status_id'] === $statutId) {
                return;
            }
            $this->statutCommentModel->ajouter($commentId, (int) $commentaire['status_id'], $adminId);
            $this->commentModel->modifierStatut($commentId, $statutId);
        });
    }

    public function historiqueStatut(int $commentId): array
    {
        return $this->statutCommentModel->listerParComment($commentId);
    }
}
