<?php

namespace app\services;

use app\models\PublicationModel;
use app\models\UserActiviteModel;
use app\models\UserModel;
use app\utils\LangDispenser;
use app\utils\Periode;

class DashboardService
{
    public function __construct(
        private UserModel $users,
        private PublicationModel $publications,
        private UserActiviteModel $activites,
    ) {}

    public function kpi(): array
    {
        return [
            'users' => $this->users->compter(),
            'suspendus' => $this->users->compterParActivite(2),
            'calcule_le' => date('d/m/Y H:i'),
        ];
    }

    public function alerteTousSuspendus(array $kpi): bool
    {
        return $kpi['users'] > 0 && $kpi['users'] === $kpi['suspendus'];
    }

    public function cartes(Periode $periode, LangDispenser $lang): array
    {
        return [
            $this->carteUtilisateurs($periode, $lang),
            $this->carteConnectes($periode, $lang),
            $this->cartePublications($periode, $lang),
            $this->carteSuspendus($periode, $lang),
        ];
    }

    /** ['fin' => dernier jour affiché, 'jours' => ['Y-m-d' => nb]], jours vides absents */
    public function calendrier(Periode $periode, int $semaines = 26): array
    {
        $dernierJour = $periode->finReelle->modify('-1 second')->setTime(0, 0);
        $depuis = $dernierJour->modify('monday this week')->modify('-' . ($semaines - 1) . ' week');
        $jusqua = $dernierJour->modify('sunday this week')->modify('+1 day');

        return [
            'fin' => $dernierJour->format('Y-m-d'),
            'semaines' => $semaines,
            'jours' => $this->publications->compterParTranche(
                Periode::enUtc($depuis), Periode::enUtc($jusqua), 'jour', $this->decalage()
            ),
        ];
    }

    /** 24 valeurs, index = heure locale */
    public function heures(Periode $periode): array
    {
        $parHeure = $this->publications->compterParHeure(
            Periode::enUtc($periode->debut), Periode::enUtc($periode->finReelle), $this->decalage()
        );
        $heures = array_fill(0, 24, 0);
        foreach ($parHeure as $heure => $nb) {
            $heures[(int) $heure] = (int) $nb;
        }
        return $heures;
    }

    private function carteUtilisateurs(Periode $periode, LangDispenser $lang): array
    {
        $avant = $this->users->compterInscritsAvant(Periode::enUtc($periode->debut));
        $parTranche = $this->tranches($periode, $this->users->compterInscritsParTranche(...$this->bornes($periode)));
        $nouveaux = array_sum($parTranche);

        return [
            'libelle' => $lang->get('admin.utilisateurs'),
            'valeur' => $avant + $nouveaux,
            'variation' => $this->signe($nouveaux),
            'note' => $lang->pluriel($nouveaux, 'admin.inscrits'),
            'tendance' => $nouveaux > 0 ? 'hausse' : 'stable',
            'serie' => $this->cumul($avant, $parTranche),
        ];
    }

    private function carteConnectes(Periode $periode, LangDispenser $lang): array
    {
        $parTranche = $this->tranches($periode, $this->users->compterConnectesParTranche(...$this->bornes($periode)));

        return [
            'libelle' => $lang->get('admin.connectes'),
            'valeur' => array_sum($parTranche),
            'variation' => '',
            'note' => $lang->get('admin.derniere_connexion'),
            'tendance' => 'stable',
            'serie' => array_values($parTranche),
        ];
    }

    private function cartePublications(Periode $periode, LangDispenser $lang): array
    {
        $parTranche = $this->tranches($periode, $this->publications->compterParTranche(...$this->bornes($periode)));
        $actuel = array_sum($parTranche);
        $precedent = $this->publications->compterEntre(
            Periode::enUtc($periode->debutPrecedent), Periode::enUtc($periode->finPrecedente)
        );

        if ($precedent > 0) {
            $pourcent = (int) round(($actuel - $precedent) / $precedent * 100);
            $variation = $this->signe($pourcent) . ' %';
            $tendance = $pourcent > 0 ? 'hausse' : ($pourcent < 0 ? 'baisse' : 'stable');
        } else {
            $variation = $actuel > 0 ? $lang->get('admin.nouveau') : '—';
            $tendance = 'stable';
        }

        return [
            'libelle' => $lang->get('admin.publications'),
            'valeur' => $actuel,
            'variation' => $variation,
            'note' => $periode->noteComparaison($lang),
            'tendance' => $tendance,
            'serie' => array_values($parTranche),
        ];
    }

    /** On part du total actuel et on remonte l'historique : actuel − suspensions depuis + réactivations depuis */
    private function carteSuspendus(Periode $periode, LangDispenser $lang): array
    {
        $actuel = $this->users->compterParActivite(2);
        $auDebut = $actuel
            - $this->activites->compterChangementsDepuis(1, Periode::enUtc($periode->debut))
            + $this->activites->compterChangementsDepuis(2, Periode::enUtc($periode->debut));

        $suspensions = $this->tranches($periode, $this->activites->compterChangementsParTranche(1, ...$this->bornes($periode)));
        $reactivations = $this->tranches($periode, $this->activites->compterChangementsParTranche(2, ...$this->bornes($periode)));
        $net = array_map(fn (int $s, int $r): int => $s - $r, $suspensions, $reactivations);
        $ecart = array_sum($net);

        return [
            'libelle' => $lang->get('admin.suspendus'),
            'valeur' => $auDebut + $ecart,
            'variation' => $this->signe($ecart),
            'note' => $lang->get('admin.sur_periode'),
            'tendance' => $ecart > 0 ? 'baisse' : ($ecart < 0 ? 'hausse' : 'stable'),   // plus de suspendus = mauvais signe
            'serie' => $this->cumul($auDebut, array_combine(array_keys($suspensions), $net)),
        ];
    }

    /** [debut UTC, fin UTC, unité, décalage] : les arguments communs des requêtes par tranche */
    private function bornes(Periode $periode): array
    {
        return [
            Periode::enUtc($periode->debut),
            Periode::enUtc($periode->finReelle),
            $periode->unite(),
            $this->decalage(),
        ];
    }

    /** Toutes les tranches de la période à 0, puis les comptes SQL par-dessus */
    private function tranches(Periode $periode, array $parTranche): array
    {
        $resultat = array_fill_keys($periode->tranches(), 0);
        foreach ($parTranche as $cle => $nb) {
            if (isset($resultat[$cle])) {
                $resultat[$cle] = (int) $nb;
            }
        }
        return $resultat;
    }

    private function cumul(int $base, array $parTranche): array
    {
        $serie = [];
        foreach ($parTranche as $nb) {
            $base += $nb;
            $serie[] = $base;
        }
        return $serie;
    }

    private function signe(int $n): string
    {
        return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . abs($n);
    }

    private function decalage(): int
    {
        return (int) date('Z');
    }
}
