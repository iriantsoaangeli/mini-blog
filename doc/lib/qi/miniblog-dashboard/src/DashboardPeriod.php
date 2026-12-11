<?php
declare(strict_types=1);

/**
 * Période affichée par le tableau de bord, lue dans l'URL :
 *   ?periode=jour|semaine|mois     durée (défaut : semaine)
 *   &mode=glissant|calendaire      glissant = « les N derniers jours jusqu'à maintenant »
 *                                  calendaire = « depuis minuit / lundi / le 1er du mois »
 *   &decalage=0|-1|-2…             0 = période actuelle, -1 = la précédente, etc.
 *                                  (jamais positif : le futur n'a pas de données)
 *
 * La période précédente (pour les variations) a toujours la même durée écoulée :
 * « ce mois-ci jusqu'au 11 » est comparé au « mois dernier jusqu'au 11 ».
 */
final class DashboardPeriod
{
    public const PERIODS = ['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois'];
    public const MODES = ['glissant', 'calendaire'];
    private const MAX_BACK = 520;   // garde-fou : 520 périodes en arrière au plus

    private const MOIS_COURT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const MOIS_LONG = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const JOURS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public readonly DateTimeImmutable $start;
    public readonly DateTimeImmutable $end;        // fin théorique (peut être dans le futur)
    public readonly DateTimeImmutable $effEnd;     // fin réelle = min(end, maintenant)
    public readonly DateTimeImmutable $prevStart;
    public readonly DateTimeImmutable $prevEnd;
    public readonly bool $ongoing;

    public function __construct(
        public readonly string $period = 'semaine',
        public readonly string $mode = 'glissant',
        public readonly int $offset = 0,
        public readonly DateTimeImmutable $now = new DateTimeImmutable(),
    ) {
        if ($this->mode === 'glissant') {
            $days = ['jour' => 1, 'semaine' => 7, 'mois' => 30][$this->period];
            $end = $this->now->modify(($this->offset * $days) . ' day');
            $start = $end->modify("-{$days} day");
            $prevStart = $start->modify("-{$days} day");
        } else {
            $midnight = $this->now->setTime(0, 0);
            switch ($this->period) {
                case 'jour':
                    $start = $midnight->modify("{$this->offset} day");
                    $end = $start->modify('+1 day');
                    $prevStart = $start->modify('-1 day');
                    break;
                case 'semaine':
                    $start = $midnight->modify('monday this week')->modify(($this->offset * 7) . ' day');
                    $end = $start->modify('+7 day');
                    $prevStart = $start->modify('-7 day');
                    break;
                default: // mois
                    $start = $midnight->modify('first day of this month')->modify("{$this->offset} month");
                    $end = $start->modify('+1 month');
                    $prevStart = $start->modify('-1 month');
            }
        }
        $this->start = $start;
        $this->end = $end;
        $this->effEnd = $end > $this->now ? $this->now : $end;
        $this->ongoing = $end > $this->now;
        $this->prevStart = $prevStart;
        $this->prevEnd = $prevStart->modify('+' . ($this->effEnd->getTimestamp() - $start->getTimestamp()) . ' second');
    }

    /** Lit et valide ?periode=…&mode=…&decalage=… */
    public static function fromQuery(array $q, ?DateTimeImmutable $now = null): self
    {
        $period = array_key_exists($q['periode'] ?? '', self::PERIODS) ? $q['periode'] : 'semaine';
        $mode = in_array($q['mode'] ?? '', self::MODES, true) ? $q['mode'] : 'glissant';
        $offset = max(-self::MAX_BACK, min(0, (int) ($q['decalage'] ?? 0)));
        return new self($period, $mode, $offset, $now ?? new DateTimeImmutable());
    }

    /** URL de la même page avec des paramètres changés */
    public function url(array $changes = []): string
    {
        $q = array_merge(['periode' => $this->period, 'mode' => $this->mode, 'decalage' => $this->offset], $changes);
        if ((int) $q['decalage'] === 0) unset($q['decalage']);
        return '?' . http_build_query($q);
    }

    /** Libellés du choix glissant / calendaire, selon la durée */
    public function modeLabels(): array
    {
        return [
            'jour'    => ['glissant' => '24 dernières heures', 'calendaire' => 'Depuis minuit'],
            'semaine' => ['glissant' => '7 derniers jours', 'calendaire' => 'Depuis lundi'],
            'mois'    => ['glissant' => '30 derniers jours', 'calendaire' => 'Depuis le 1er'],
        ][$this->period];
    }

    /** Libellé lisible de la période, ex. « Du 7 déc. au 11 déc. 2026 (en cours) » */
    public function label(): string
    {
        $last = $this->effEnd->modify('-1 second');
        if ($this->mode === 'glissant' && $this->period === 'jour') {
            return $this->dm($this->start) . ' ' . $this->start->format('H:i') . ' → ' . $this->dm($this->effEnd) . ' ' . $this->effEnd->format('H:i');
        }
        if ($this->mode === 'calendaire' && $this->period === 'jour') {
            if ($this->offset === 0) return "Aujourd'hui, " . $this->dm($this->start);
            if ($this->offset === -1) return 'Hier, ' . $this->dm($this->start);
            return self::JOURS[(int) $this->start->format('N') - 1] . ' ' . $this->dm($this->start) . ' ' . $this->start->format('Y');
        }
        if ($this->mode === 'calendaire' && $this->period === 'mois') {
            return ucfirst(self::MOIS_LONG[(int) $this->start->format('n') - 1]) . ' ' . $this->start->format('Y') . ($this->ongoing ? ' (en cours)' : '');
        }
        return 'Du ' . $this->dm($this->start) . ' au ' . $this->dm($last) . ' ' . $last->format('Y')
            . ($this->ongoing && $this->mode === 'calendaire' ? ' (en cours)' : '');
    }

    /** Version courte, pour les sous-titres */
    public function short(): string
    {
        $base = $this->mode === 'glissant'
            ? ['jour' => '24 dernières heures', 'semaine' => '7 jours', 'mois' => '30 jours'][$this->period]
            : ['jour' => 'journée', 'semaine' => 'semaine', 'mois' => 'mois'][$this->period];
        return $base . ($this->offset === 0 ? ' en cours' : ' sélectionnée');
    }

    /** Texte qui accompagne une variation */
    public function compareNote(): string
    {
        if ($this->mode === 'glissant') return 'vs période précédente';
        return ['jour' => 'vs veille, même heure', 'semaine' => 'vs semaine précédente, même moment', 'mois' => 'vs mois précédent, même date'][$this->period];
    }

    /** Découpage des mini-courbes : par heure pour un jour, par jour sinon */
    public function bucketUnit(): string
    {
        return $this->period === 'jour' ? 'hour' : 'day';
    }

    /** Clés des tranches, au format renvoyé par le SQL (« Y-m-d » ou « Y-m-d H ») */
    public function bucketKeys(): array
    {
        $keys = [];
        $step = $this->bucketUnit() === 'hour' ? '+1 hour' : '+1 day';
        $fmt = $this->bucketUnit() === 'hour' ? 'Y-m-d H' : 'Y-m-d';
        $t = $this->bucketUnit() === 'hour' ? $this->start->setTime((int) $this->start->format('H'), 0) : $this->start->setTime(0, 0);
        for (; $t < $this->effEnd; $t = $t->modify($step)) $keys[] = $t->format($fmt);
        return $keys;
    }

    private function dm(DateTimeImmutable $d): string
    {
        return $d->format('j') . ' ' . self::MOIS_COURT[(int) $d->format('n') - 1];
    }
}
