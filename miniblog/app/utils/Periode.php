<?php
namespace app\utils;

/**
 * Période affichée par le tableau de bord, lue dans l'URL (guide §16.2) :
 *   ?periode=jour|semaine|mois      durée (défaut : semaine)
 *   &mode=glissant|calendaire       glissant   = « les N derniers jours jusqu'à maintenant »
 *                                   calendaire = « depuis minuit / lundi / le 1er du mois »
 *   &decalage=0|-1|-2…              0 = période actuelle, -1 = la précédente…
 *                                   (jamais positif : pas de données dans le futur)
 *
 * Toutes les dates sont en heure locale (Madagascar). La conversion en UTC
 * pour la base se fait dans les modèles (§16.3).
 *
 * La période précédente (pour les variations) a la même durée écoulée :
 * « ce mois-ci jusqu'au 11 » est comparé au « mois dernier jusqu'au 11 ».
 */
class Periode
{
    public const DUREES = ['jour', 'semaine', 'mois'];   // libellés : periode.<durée> dans app/lang/
    public const MODES = ['glissant', 'calendaire'];
    private const MAX_RECUL = 520;   // garde-fou : 520 périodes en arrière au plus

    /** Format strftime() de SQLite pour chaque unité : mêmes clés que tranches() */
    public const FORMATS_SQL = ['jour' => '%Y-%m-%d', 'heure' => '%Y-%m-%d %H'];

    private const JOURS_GLISSANTS = ['jour' => 1, 'semaine' => 7, 'mois' => 30];
    private const MOIS_COURT = [1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const MOIS_LONG = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const JOURS = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    public readonly \DateTimeImmutable $debut;
    public readonly \DateTimeImmutable $fin;             // fin théorique (peut être dans le futur)
    public readonly \DateTimeImmutable $finReelle;       // min(fin, maintenant)
    public readonly \DateTimeImmutable $debutPrecedent;
    public readonly \DateTimeImmutable $finPrecedente;   // même durée écoulée que la période
    public readonly bool $enCours;

    public function __construct(
        public readonly string $duree = 'semaine',
        public readonly string $mode = 'glissant',
        public readonly int $decalage = 0,
        public readonly \DateTimeImmutable $maintenant = new \DateTimeImmutable(),
    ) {
        if ($mode === 'glissant') {
            $jours = self::JOURS_GLISSANTS[$duree];
            $fin = $maintenant->modify(($decalage * $jours) . ' day');
            $debut = $fin->modify("-{$jours} day");
            $debutPrecedent = $debut->modify("-{$jours} day");
        } else {
            $minuit = $maintenant->setTime(0, 0);
            switch ($duree) {
                case 'jour':
                    $debut = $minuit->modify("{$decalage} day");
                    $fin = $debut->modify('+1 day');
                    $debutPrecedent = $debut->modify('-1 day');
                    break;
                case 'semaine':
                    $debut = $minuit->modify('monday this week')->modify(($decalage * 7) . ' day');
                    $fin = $debut->modify('+7 day');
                    $debutPrecedent = $debut->modify('-7 day');
                    break;
                default: // mois
                    $debut = $minuit->modify('first day of this month')->modify("{$decalage} month");
                    $fin = $debut->modify('+1 month');
                    $debutPrecedent = $debut->modify('-1 month');
            }
        }

        $this->debut = $debut;
        $this->fin = $fin;
        $this->finReelle = $fin > $maintenant ? $maintenant : $fin;
        $this->enCours = $fin > $maintenant;
        $this->debutPrecedent = $debutPrecedent;
        $ecoule = $this->finReelle->getTimestamp() - $debut->getTimestamp();
        $this->finPrecedente = $debutPrecedent->modify("+{$ecoule} second");
    }

    /** Lit et valide ?periode=…&mode=…&decalage=… : valeur inconnue → valeur par défaut */
    public static function depuisRequete(array $query, ?\DateTimeImmutable $maintenant = null): self
    {
        $duree = in_array($query['periode'] ?? '', self::DUREES, true) ? $query['periode'] : 'semaine';
        $mode = in_array($query['mode'] ?? '', self::MODES, true) ? $query['mode'] : 'glissant';
        $decalage = max(-self::MAX_RECUL, min(0, (int) ($query['decalage'] ?? 0)));

        return new self($duree, $mode, $decalage, $maintenant ?? new \DateTimeImmutable());
    }

    /** periode, mode et decalage pour un lien (decalage=0 retiré) */
    public function parametres(): array
    {
        $parametres = ['periode' => $this->duree, 'mode' => $this->mode, 'decalage' => $this->decalage];
        if ($this->decalage === 0) {
            unset($parametres['decalage']);
        }
        return $parametres;
    }

    /** $autres : paramètres du reste de la page à garder (pages, filtre, tri) */
    public function url(array $changements = [], array $autres = []): string
    {
        $query = array_merge($autres, $this->parametres(), $changements);
        if ((int) ($query['decalage'] ?? 0) === 0) {
            unset($query['decalage']);
        }
        return '?' . http_build_query($query);
    }

    /** Libellés du choix glissant / calendaire, selon la durée */
    public function libellesModes(): array
    {
        return [
            'jour'    => ['glissant' => '24 dernières heures', 'calendaire' => 'Depuis minuit'],
            'semaine' => ['glissant' => '7 derniers jours', 'calendaire' => 'Depuis lundi'],
            'mois'    => ['glissant' => '30 derniers jours', 'calendaire' => 'Depuis le 1er'],
        ][$this->duree];
    }

    /** Ex. « Du 5 déc. au 11 déc. 2026 », « Hier, 10 déc. », « Décembre 2026 (en cours) » */
    public function libelle(): string
    {
        $dernier = $this->finReelle->modify('-1 second');

        if ($this->duree === 'jour' && $this->mode === 'glissant') {
            return $this->jourMois($this->debut) . ' ' . $this->debut->format('H:i')
                . ' → ' . $this->jourMois($this->finReelle) . ' ' . $this->finReelle->format('H:i');
        }
        if ($this->duree === 'jour') {
            return match ($this->decalage) {
                0 => "Aujourd'hui, " . $this->jourMois($this->debut),
                -1 => 'Hier, ' . $this->jourMois($this->debut),
                default => self::JOURS[(int) $this->debut->format('N')] . ' ' . $this->jourMois($this->debut) . ' ' . $this->debut->format('Y'),
            };
        }
        if ($this->duree === 'mois' && $this->mode === 'calendaire') {
            return ucfirst(self::MOIS_LONG[(int) $this->debut->format('n')]) . ' ' . $this->debut->format('Y')
                . ($this->enCours ? ' (en cours)' : '');
        }
        return 'Du ' . $this->jourMois($this->debut) . ' au ' . $this->jourMois($dernier) . ' ' . $dernier->format('Y')
            . ($this->enCours && $this->mode === 'calendaire' ? ' (en cours)' : '');
    }

    /** Version courte, pour les sous-titres : « 7 jours en cours », « mois sélectionné »… */
    public function libelleCourt(): string
    {
        $base = $this->mode === 'glissant'
            ? ['jour' => '24 dernières heures', 'semaine' => '7 jours', 'mois' => '30 jours'][$this->duree]
            : ['jour' => 'journée', 'semaine' => 'semaine', 'mois' => 'mois'][$this->duree];
        return $base . ($this->decalage === 0 ? ' en cours' : ' sélectionnée');
    }

    /** Texte qui accompagne une variation */
    public function noteComparaison(): string
    {
        if ($this->mode === 'glissant') {
            return 'vs période précédente';
        }
        return [
            'jour'    => 'vs veille, même heure',
            'semaine' => 'vs semaine précédente, même moment',
            'mois'    => 'vs mois précédent, même date',
        ][$this->duree];
    }

    /** Découpage des mini-courbes : par heure pour un jour, par jour sinon */
    public function unite(): string
    {
        return $this->duree === 'jour' ? 'heure' : 'jour';
    }

    /**
     * Clés des tranches de la période, au format que renverra le SQL (§16.3) :
     * « Y-m-d H » par heure, « Y-m-d » par jour, toutes en heure locale.
     */
    public function tranches(): array
    {
        $parHeure = $this->unite() === 'heure';
        $pas = $parHeure ? '+1 hour' : '+1 day';
        $format = $parHeure ? 'Y-m-d H' : 'Y-m-d';
        $t = $parHeure ? $this->debut->setTime((int) $this->debut->format('H'), 0) : $this->debut->setTime(0, 0);

        $cles = [];
        for (; $t < $this->finReelle; $t = $t->modify($pas)) {
            $cles[] = $t->format($format);
        }
        return $cles;
    }

    /**
     * Date locale → chaîne UTC pour un WHERE (la base stocke en UTC).
     * Inverse de Format::date(), qui passe de l'UTC à l'heure locale.
     */
    public static function enUtc(\DateTimeImmutable $date): string
    {
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function jourMois(\DateTimeImmutable $d): string
    {
        return $d->format('j') . ' ' . self::MOIS_COURT[(int) $d->format('n')];
    }
}
