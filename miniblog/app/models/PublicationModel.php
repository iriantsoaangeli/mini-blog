<?php

namespace app\models;

use app\utils\Periode;
use flight\database\SimplePdo;

class PublicationModel
{
    protected SimplePdo $db;
    public const PAR_PAGE = 10;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function trouverParId(int $id): ?array
    {
        $stmt = $this->db->runQuery(
            'SELECT p.*, u.username, u.activite_id
            FROM publication p
            JOIN user u ON u.id = p.user_id
            WHERE p.id = ?',
            [$id]
        );
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    private function filtresFil(?int $jours, ?int $userId, string $recherche, string $dans): array
    {
        $where  = ['p.status_id = 1', 'u.activite_id = 1'];
        $params = [];

        if ($jours !== null) {
            $where[]  = "p.date_publication >= datetime('now', ?)";
            $params[] = "-{$jours} days";
        }
        if ($userId !== null) {
            $where[]  = 'p.user_id = ?';
            $params[] = $userId;
        }
        if ($recherche !== '') {
            $where[]  = ($dans === 'user' ? 'u.username' : 'p.texte') . " LIKE ? ESCAPE '\\'";
            $params[] = '%' . addcslashes($recherche, '%_\\') . '%';
        }

        return [' FROM publication p JOIN user u ON u.id = p.user_id WHERE ' . implode(' AND ', $where), $params];
    }

    public function lister(?int $jours = null, ?int $userId = null, string $tri = 'desc',
                           string $recherche = '', string $dans = 'contenu', int $page = 1): array
    {
        [$from, $params] = $this->filtresFil($jours, $userId, $recherche, $dans);
        $ordre  = $tri === 'asc' ? 'ASC' : 'DESC';
        $offset = (max(1, $page) - 1) * self::PAR_PAGE;

        return $this->db->runQuery(
            "SELECT p.*, u.username{$from} ORDER BY p.date_publication {$ordre}, p.id {$ordre}
             LIMIT " . self::PAR_PAGE . ' OFFSET ' . $offset,
            $params
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function compter(?int $jours = null, ?int $userId = null, string $recherche = '', string $dans = 'contenu'): int
    {
        [$from, $params] = $this->filtresFil($jours, $userId, $recherche, $dans);
        return (int) $this->db->runQuery('SELECT COUNT(*)' . $from, $params)->fetchColumn();
    }

    private function filtresUser(int $userId, ?int $jours): array
    {
        $sql    = ' FROM publication WHERE user_id = ? AND status_id = 1';
        $params = [$userId];
        if ($jours !== null) {
            $sql     .= " AND date_publication >= datetime('now', ?)";
            $params[] = "-{$jours} days";
        }
        return [$sql, $params];
    }

    public function listerParUser(int $userId, ?int $jours = null, string $tri = 'desc', int $page = 1): array
    {
        [$from, $params] = $this->filtresUser($userId, $jours);
        $ordre  = $tri === 'asc' ? 'ASC' : 'DESC';
        $offset = (max(1, $page) - 1) * self::PAR_PAGE;

        return $this->db->runQuery(
            "SELECT *{$from} ORDER BY date_publication {$ordre}, id {$ordre}
             LIMIT " . self::PAR_PAGE . ' OFFSET ' . $offset,
            $params
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function compterParUser(int $userId, ?int $jours = null): int
    {
        [$from, $params] = $this->filtresUser($userId, $jours);
        return (int) $this->db->runQuery('SELECT COUNT(*)' . $from, $params)->fetchColumn();
    }

    public function creer(int $userId, string $texte, ?string $fichier = null): array
    {
        $this->db->runQuery(
            'INSERT INTO publication (user_id, texte, fichier) VALUES (?, ?, ?)',
            [$userId, $texte, $fichier]
        );
        return $this->trouverParId(($this->db->lastInsertId()));
    }

    public function modifierTexte(int $id, string $texte): void
    {
        $this->db->runQuery('UPDATE publication SET texte = ? WHERE id = ?', [$texte, $id]);
    }

    public function modifierStatut(int $id, int $statutId): void
    {
        $this->db->runQuery('UPDATE publication SET status_id = ? WHERE id = ?', [$statutId, $id]);
    }

    private function filtresAdmin(?int $jours): array
    {
        $from   = ' FROM publication p
                    JOIN user u ON u.id = p.user_id
                    JOIN statut s ON s.id = p.status_id';
        $params = [];
        if ($jours !== null) {
            $from    .= " WHERE p.date_publication >= datetime('now', ?)";
            $params[] = "-{$jours} days";
        }
        return [$from, $params];
    }

    public function listerPourAdmin(?int $jours, int $page = 1, string $tri = 'desc'): array
    {
        [$from, $params] = $this->filtresAdmin($jours);
        $ordre  = $tri === 'asc' ? 'ASC' : 'DESC';
        $offset = (max(1, $page) - 1) * self::PAR_PAGE;

        return $this->db->runQuery(
            'SELECT p.id, p.texte, p.date_publication, p.status_id, u.username, s.libelle AS statut'
            . $from
            . " ORDER BY p.date_publication {$ordre}, p.id {$ordre}
               LIMIT " . self::PAR_PAGE . ' OFFSET ' . $offset,
            $params
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function compterPourAdmin(?int $jours): int
    {
        [$from, $params] = $this->filtresAdmin($jours);
        return (int) $this->db->runQuery('SELECT COUNT(*)' . $from, $params)->fetchColumn();
    }

    public function compterParJour(int $jours, int $decalage): array
    {
        return $this->db->runQuery(
            "SELECT date(date_publication, ?) AS jour, COUNT(*) AS nb
             FROM publication
             WHERE status_id = 1 AND date(date_publication, ?) >= date('now', ?, ?)
             GROUP BY jour",
            ["{$decalage} seconds", "{$decalage} seconds", "{$decalage} seconds", '-' . ($jours - 1) . ' days']
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    /** Bornes en UTC (Periode::enUtc) */
    public function compterEntre(string $debut, string $fin): int
    {
        return (int) $this->db->runQuery(
            'SELECT COUNT(*) FROM publication
             WHERE status_id = 1 AND date_publication >= ? AND date_publication < ?',
            [$debut, $fin]
        )->fetchColumn();
    }

    /** Clés en heure locale, comme Periode::tranches() */
    public function compterParTranche(string $debut, string $fin, string $unite, int $decalage): array
    {
        return $this->db->runQuery(
            'SELECT strftime(?, date_publication, ?) AS tranche, COUNT(*) AS nb
             FROM publication
             WHERE status_id = 1 AND date_publication >= ? AND date_publication < ?
             GROUP BY tranche',
            [Periode::FORMATS_SQL[$unite], "{$decalage} seconds", $debut, $fin]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    /** [heure locale => nb], heures vides absentes */
    public function compterParHeure(string $debut, string $fin, int $decalage): array
    {
        return $this->db->runQuery(
            "SELECT CAST(strftime('%H', date_publication, ?) AS INTEGER) AS heure, COUNT(*) AS nb
             FROM publication
             WHERE status_id = 1 AND date_publication >= ? AND date_publication < ?
             GROUP BY heure",
            ["{$decalage} seconds", $debut, $fin]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function compteSupprimees(): int {
        return (int) $this->db->runQuery('SELECT COUNT(*) FROM publication WHERE status_id = 2')->fetchColumn();
    }

    public function listerSupprimees(int $page = 1): array
    {
        $offset = (max(1, $page) -1) * self::PAR_PAGE;
        return $this->db->runQuery(
            'SELECT p.id, p.texte, p.date_publication, u.username,
                    (SELECT MAX(sp.date_changement) FROM statut_publication sp WHERE sp.publication_id = p.id) AS supprimee_le
             FROM publication p
             JOIN user u ON u.id = p.user_id
             WHERE p.status_id = 2
             ORDER BY supprimee_le DESC, p.id DESC
             LIMIT ' . self::PAR_PAGE . ' OFFSET ' . $offset
        )->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function supprimerDefinitivement(int $id): ?string
    {
        $fichier = $this->db->runQuery(
            'SELECT fichier FROM publication WHERE id = ? AND status_id = 2',
            [$id]
        )->fetchColumn();
        $this->db->runQuery('DELETE FROM publication WHERE id = ? AND status_id = 2', [$id]);
        return $fichier ?: null;
    }
}
