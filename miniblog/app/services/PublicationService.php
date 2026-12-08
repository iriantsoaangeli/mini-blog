<?php

namespace app\services;

use app\models\PublicationModel;
use app\models\StatutPublicationModel;
use flight\database\SimplePdo;

class PublicationService
{
    private PublicationModel $publicationModel;
    private StatutPublicationModel $statutPublicationModel;
    private SimplePdo $db;

    public function __construct(PublicationModel $publicationModel, StatutPublicationModel $statutPublicationModel, SimplePdo $db)
    {
        $this->publicationModel = $publicationModel;
        $this->statutPublicationModel = $statutPublicationModel;
        $this->db = $db;
    }

    public function publier(int $userId, string $texte): array
    {
        return $this->publicationModel->creer($userId, $texte);
    }

    public function changerStatut(int $publicationId, int $nouveauStatutId, ?int $adminId): void
    {
        $this->db->transaction(function () use ($publicationId, $nouveauStatutId, $adminId) {
            $publication = $this->publicationModel->trouverParId($publicationId);
            if ($publication === null || (int) $publication['status_id'] === $nouveauStatutId) {
                return;
            }
            $this->statutPublicationModel->ajouter($publicationId, (int) $publication['status_id'], $adminId);
            $this->publicationModel->modifierStatut($publicationId, $nouveauStatutId);
        });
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
