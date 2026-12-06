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

    public function publier(int $userId, string $texte): array
    {
        return $this->publicationModel->creer($userId, $texte);
    }

    /**
     * Change le statut d'une publication et garde l'ancien dans l'historique.
     * $adminId : id de l'admin qui agit, null si c'est l'auteur.
     */
    public function changerStatut(int $publicationId, int $nouveauStatutId, ?int $adminId): void
    {
        $publication = $this->publicationModel->trouverParId($publicationId);
        if ($publication === null) {
            return;
        }

        $this->statutPublicationModel->ajouter($publicationId, (int) $publication['status_id'], $adminId);
        $this->publicationModel->modifierStatut($publicationId, $nouveauStatutId);
    }

    public function historiqueStatut(int $publicationId): array
    {
        return $this->statutPublicationModel->listerParPublication($publicationId);
    }

    public function getPublications()
    {
        return $this->publicationModel->lister();
    }
}
