<?php

namespace app\services;

use app\models\CommentModel;
use app\models\StatutPublicationModel;

class CommentService
{
    private StatutPublicationModel $statutPublicationModel;
    private CommentModel $commentModel;

    public function __construct(StatutPublicationModel $statutPublicationModel, CommentModel $commentModel)
    {
        $this->statutPublicationModel = $statutPublicationModel;
        $this->commentModel = $commentModel;
    }

    public function commenter(int $publicationId, int $userId, string $contenu)
    {
        return $this->commentModel->creer($publicationId, $userId, $contenu);
    }

    public function changerStatut(int $commentId, int $statutId)
    {
        $this->commentModel->modifierStatut($commentId, $statutId);
    }

    public function historiqueStatut(int $commentId)
    {
        return $this->statutPublicationModel->listerParPublication($commentId);
    }
}
