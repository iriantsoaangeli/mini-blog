<?php

namespace app\services;

use app\models\PublicationModel;
use app\models\UserModel;

class DashboardService
{
    public function __construct(private UserModel $users, private PublicationModel $publications) {}

    public function kpi(): array
    {
        return [
            'users' => $this->users->compter(),
            'connectes' => $this->users->compterConnectesDepuis(24),
            'suspendus' => $this->users->compterParActivite(2),
            'calcule_le' => date('d/m/Y H:i'),
        ];
    }

    public function alerteTousSuspendus(array $kpi): bool
    {
        return $kpi['users'] > 0 && $kpi['users'] === $kpi['suspendus'];
    }

    public function publicationsParJour(int $jours = 7): array
    {
        $parJour = $this->publications->compterParJour($jours, (int) date('Z'));
        $serie = [];
        for ($i = $jours - 1; $i >= 0; $i--) {
            $jour = date('Y-m-d', strtotime("-{$i} days"));
            $serie[$jour] = (int) ($parJour[$jour] ?? 0);
        }
        return $serie;
    }
}
