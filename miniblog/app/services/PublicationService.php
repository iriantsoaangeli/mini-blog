<?php

namespace app\services;

use app\models\PublicationModel;
use app\models\StatutPublicationModel;

class PublicationService
{
    private PublicationModel $publicationModel;
    private StatutPublicationModel $statutPublicationModel;

    public function __construct(PublicationModel $publicationModel, StatutPublicationModel $statutPublicationModel)
    {
        $this->publicationModel = $publicationModel;
        $this->statutPublicationModel = $statutPublicationModel;
    }

    public function publier(int $userId, string $texte)
    {
        $this->publicationModel->creer($userId, $texte);
    }

    public function changerStatut(int $userId)
    {
        $this->publicationModel->modiferStatut($userId, 2);
    }
    public function historiqueStatut(int $userId)
    {
        $this->publicationModel->listerParUser($userId);
    }

    public function getPublications()
    {
        return $this->publicationModel->lister();
    }
}
