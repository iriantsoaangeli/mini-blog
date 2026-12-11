<?php
declare(strict_types=1);

require_once __DIR__ . '/DashboardPeriod.php';

/**
 * Calcule les données du tableau de bord « Original » pour une période donnée.
 * Fonctionne avec MySQL/MariaDB, PostgreSQL et SQLite (détecté via PDO).
 *
 * ⚠ Adapte les constantes ci-dessous aux noms de TES tables et colonnes.
 */
final class DashboardRepository
{
    // ---- Schéma supposé : à adapter ---------------------------------------
    private const USERS        = 'users';
    private const U_CREATED    = 'created_at';     // date d'inscription
    private const U_LAST_LOGIN = 'last_login_at';  // dernière connexion (peut être NULL)
    private const U_STATUS     = 'status';         // statut du compte
    private const SUSPENDED    = 'suspended';      // valeur du statut « suspendu »
    private const U_SUSPENDED_AT = null;           // ex. 'suspended_at' si la colonne existe, sinon null

    private const POSTS     = 'posts';
    private const P_CREATED = 'created_at';        // date de publication
    // -------------------------------------------------------------------------

    private string $driver;

    public function __construct(private PDO $pdo, private int $weeks = 26)
    {
        $this->driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    public function fetch(DashboardPeriod $p): array
    {
        return [
            'today'       => $p->now->format('Y-m-d'),
            'generatedAt' => $p->now->format('d/m/Y H:i'),
            'titleAlign'  => 'left',
            'weeks'       => $this->weeks,
            'period'      => $p,
            'range'       => ['start' => $p->start->format('Y-m-d H:i:s'), 'end' => $p->effEnd->format('Y-m-d H:i:s')],
            'kpis'        => [
                $this->kpiUsers($p),
                $this->kpiConnected($p),
                $this->kpiPosts($p),
                $this->kpiSuspended($p),
            ],
            'calendar'    => $this->calendar($p),
            'hours'       => $this->hours($p),
        ];
    }

    // ---------------------------------------------------------------- KPI

    /** Utilisateurs inscrits à la fin de la période ; variation = inscrits pendant la période. */
    private function kpiUsers(DashboardPeriod $p): array
    {
        $before = $this->count(self::USERS, self::U_CREATED . ' < :d', [':d' => $this->ts($p->start)]);
        $per = $this->buckets(self::USERS, self::U_CREATED, $p);
        $series = $this->cumulative($before, $per);
        $new = array_sum($per);
        return [
            'label' => 'Utilisateurs', 'value' => (string) ($before + $new),
            'delta' => $this->signed($new), 'note' => $new > 1 ? 'inscrits sur la période' : 'inscrit sur la période',
            'trend' => $new > 0 ? 'up' : 'flat', 'series' => $series,
        ];
    }

    /**
     * Connectés : comptes dont la DERNIÈRE connexion tombe dans la période.
     * Exact pour la période en cours ; pour le passé, un compte revenu depuis
     * n'est plus compté (il faudrait une table d'historique des connexions).
     */
    private function kpiConnected(DashboardPeriod $p): array
    {
        $per = $this->buckets(self::USERS, self::U_LAST_LOGIN, $p);
        return [
            'label' => 'Connectés', 'value' => (string) array_sum($per),
            'note' => 'dernière connexion sur la période', 'series' => array_values($per),
        ];
    }

    /** Publications sur la période, comparées à la période précédente (même durée écoulée). */
    private function kpiPosts(DashboardPeriod $p): array
    {
        $per = $this->buckets(self::POSTS, self::P_CREATED, $p);
        $cur = array_sum($per);
        $prev = $this->count(self::POSTS, self::P_CREATED . ' >= :a AND ' . self::P_CREATED . ' < :b',
            [':a' => $this->ts($p->prevStart), ':b' => $this->ts($p->prevEnd)]);

        if ($prev > 0) {
            $pct = (int) round(($cur - $prev) / $prev * 100);
            $delta = $this->signed($pct) . ' %';
            $trend = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');
        } else {
            $delta = $cur > 0 ? 'nouveau' : '—';
            $trend = 'flat';
        }
        return [
            'label' => 'Publications', 'value' => (string) $cur,
            'delta' => $delta, 'note' => $p->compareNote(), 'trend' => $trend,
            'series' => array_values($per),
        ];
    }

    /** Suspendus : à la fin de la période si U_SUSPENDED_AT existe, sinon le total actuel. */
    private function kpiSuspended(DashboardPeriod $p): array
    {
        if (self::U_SUSPENDED_AT === null) {
            $n = $this->count(self::USERS, self::U_STATUS . ' = :s', [':s' => self::SUSPENDED]);
            return ['label' => 'Suspendus', 'value' => (string) $n, 'note' => 'au total, aujourd\'hui', 'series' => []];
        }
        $col = self::U_SUSPENDED_AT;
        $before = $this->count(self::USERS, self::U_STATUS . " = :s AND {$col} < :d",
            [':s' => self::SUSPENDED, ':d' => $this->ts($p->start)]);
        $per = $this->buckets(self::USERS, $col, $p, self::U_STATUS . ' = :s', [':s' => self::SUSPENDED]);
        $new = array_sum($per);
        return [
            'label' => 'Suspendus', 'value' => (string) ($before + $new),
            'delta' => $this->signed($new), 'note' => 'sur la période',
            'trend' => $new > 0 ? 'down' : 'flat',   // plus de suspensions = mauvais signe
            'series' => $this->cumulative($before, $per),
        ];
    }

    // ---------------------------------------------------------------- Graphiques

    /**
     * Publications par jour sur les 26 semaines qui se terminent avec la période.
     * Renvoie aussi le dernier jour affiché (calendarEnd) pour le TypeScript.
     */
    private function calendar(DashboardPeriod $p): array
    {
        $lastDay = $p->effEnd->modify('-1 second')->setTime(0, 0);
        $since = $lastDay->modify('monday this week')->modify('-' . ($this->weeks - 1) . ' week');
        $until = $lastDay->modify('sunday this week')->modify('+1 day');
        $day = $this->dayExpr(self::P_CREATED);
        $st = $this->pdo->prepare("SELECT {$day} AS d, COUNT(*) AS n FROM " . self::POSTS
            . ' WHERE ' . self::P_CREATED . ' >= :a AND ' . self::P_CREATED . " < :b GROUP BY {$day}");
        $st->execute([':a' => $this->ts($since), ':b' => $this->ts($until)]);

        $days = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $days[substr((string) $row['d'], 0, 10)] = (int) $row['n'];
        }
        return ['end' => $lastDay->format('Y-m-d'), 'days' => $days];
    }

    /** Publications par heure (0 → 23) sur la période. */
    private function hours(DashboardPeriod $p): array
    {
        $hour = match ($this->driver) {
            'pgsql'  => 'EXTRACT(HOUR FROM ' . self::P_CREATED . ')',
            'sqlite' => "CAST(strftime('%H', " . self::P_CREATED . ') AS INTEGER)',
            default  => 'HOUR(' . self::P_CREATED . ')',
        };
        $st = $this->pdo->prepare("SELECT {$hour} AS h, COUNT(*) AS n FROM " . self::POSTS
            . ' WHERE ' . self::P_CREATED . ' >= :a AND ' . self::P_CREATED . " < :b GROUP BY {$hour}");
        $st->execute([':a' => $this->ts($p->start), ':b' => $this->ts($p->effEnd)]);

        $out = array_fill(0, 24, 0);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[(int) $row['h']] = (int) $row['n'];
        }
        return $out;
    }

    // ---------------------------------------------------------------- Outils

    /** Compte les lignes par tranche (heure ou jour) de la période : ['2026-12-08' => 3, …] */
    private function buckets(string $table, string $col, DashboardPeriod $p, string $extraWhere = '1=1', array $params = []): array
    {
        $key = $p->bucketUnit() === 'hour' ? $this->hourKeyExpr($col) : $this->dayExpr($col);
        $st = $this->pdo->prepare("SELECT {$key} AS k, COUNT(*) AS n FROM {$table}"
            . " WHERE {$col} >= :a AND {$col} < :b AND ({$extraWhere}) GROUP BY {$key}");
        $st->execute([':a' => $this->ts($p->start), ':b' => $this->ts($p->effEnd)] + $params);

        $out = array_fill_keys($p->bucketKeys(), 0);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $k = $p->bucketUnit() === 'hour' ? substr((string) $row['k'], 0, 13) : substr((string) $row['k'], 0, 10);
            if (isset($out[$k])) $out[$k] = (int) $row['n'];
        }
        return $out;
    }

    private function cumulative(int $base, array $per): array
    {
        $run = $base;
        $out = [];
        foreach ($per as $n) { $run += $n; $out[] = $run; }
        return $out;
    }

    private function dayExpr(string $col): string
    {
        return match ($this->driver) {
            'pgsql'  => "{$col}::date",
            'sqlite' => "date({$col})",
            default  => "DATE({$col})",
        };
    }

    private function hourKeyExpr(string $col): string
    {
        return match ($this->driver) {
            'pgsql'  => "to_char({$col}, 'YYYY-MM-DD HH24')",
            'sqlite' => "strftime('%Y-%m-%d %H', {$col})",
            default  => "DATE_FORMAT({$col}, '%Y-%m-%d %H')",
        };
    }

    private function count(string $table, string $where = '1=1', array $params = []): int
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$where}");
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    private function ts(DateTimeImmutable $d): string
    {
        return $d->format('Y-m-d H:i:s');
    }

    private function signed(int $n): string
    {
        return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . abs($n);
    }
}
