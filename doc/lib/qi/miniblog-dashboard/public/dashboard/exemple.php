<?php
declare(strict_types=1);

/**
 * Démo du tableau de bord avec une base SQLite en mémoire remplie de données d'exemple
 * (dates relatives à maintenant). Le filtre fonctionne vraiment.
 * Lancer :  php -S localhost:8000 -t public   puis   http://localhost:8000/dashboard/exemple.php
 * Nécessite l'extension pdo_sqlite (présente dans la plupart des installations PHP).
 */

require __DIR__ . '/../../src/DashboardRepository.php';

$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec("CREATE TABLE users (id INTEGER PRIMARY KEY, created_at TEXT NOT NULL, last_login_at TEXT, status TEXT NOT NULL DEFAULT 'active')");
$pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, created_at TEXT NOT NULL)');

mt_srand(11);   // mêmes données à chaque chargement
$now = new DateTimeImmutable();
$fmt = 'Y-m-d H:i:s';
$profile = [1, 0, 0, 0, 0, 1, 3, 9, 12, 7, 5, 6, 8, 6, 4, 4, 5, 7, 9, 11, 14, 17, 12, 5];
$pickHour = static function (int $maxH) use ($profile): int {
    $w = array_slice($profile, 0, $maxH + 1);
    $r = mt_rand() / mt_getrandmax() * max(1, array_sum($w));
    foreach ($w as $h => $x) { $r -= $x; if ($r <= 0) return $h; }
    return $maxH;
};

$pdo->beginTransaction();
$insPost = $pdo->prepare('INSERT INTO posts (created_at) VALUES (?)');
$start = $now->setTime(0, 0)->modify('-364 day');
for ($i = 0; $i <= 364; $i++) {
    $d = $start->modify("+{$i} day");
    $isToday = $i === 364;
    $wd = (int) $d->format('N');
    $base = 0.6 + $i / 70 + (($wd === 2 || $wd === 7) ? 1.5 : 0);
    $n = max(0, (int) round($base + (mt_rand() / mt_getrandmax() - 0.45) * 6));
    if ($isToday) $n = min($n, (int) $now->format('G'));       // pas de publication dans le futur
    for ($k = 0; $k < $n; $k++) {
        $h = $pickHour($isToday ? max(0, (int) $now->format('G') - 1) : 23);
        $insPost->execute([$d->setTime($h, mt_rand(0, 59))->format($fmt)]);
    }
}
$insUser = $pdo->prepare('INSERT INTO users (created_at, last_login_at, status) VALUES (?, ?, ?)');
for ($u = 0; $u < 103; $u++) {
    $created = $now->modify('-' . (int) (420 * (1 - sqrt(mt_rand() / mt_getrandmax()))) . ' day')->setTime(mt_rand(0, 23), mt_rand(0, 59));
    if ($created > $now) $created = $now->modify('-1 hour');
    $login = $u < 18
        ? $now->modify('-' . mt_rand(1, 1439) . ' minute')
        : $now->modify('-' . mt_rand(1, 90) . ' day')->modify('-' . mt_rand(0, 23) . ' hour');
    if ($login < $created) $login = $created;
    $insUser->execute([$created->format($fmt), $login->format($fmt), $u % 9 === 4 ? 'suspended' : 'active']);
}
$pdo->commit();

$period = DashboardPeriod::fromQuery($_GET, $now);
$dashboard = (new DashboardRepository($pdo))->fetch($period);
$dashboard['generatedAt'] .= ' · données d\'exemple';
$dashboard['titleAlign'] = ($_GET['titre'] ?? '') === 'centre' ? 'center' : 'left';
$assetBase = '.';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord — exemple</title>
  <style>body{margin:0}</style>
</head>
<body>
  <?php require __DIR__ . '/../../views/dashboard.php'; ?>
</body>
</html>
