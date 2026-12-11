<?php
declare(strict_types=1);

// Exemple de page d'administration qui affiche le tableau de bord.
// Adapte la connexion PDO et la vérification d'accès à ton projet.

require __DIR__ . '/../../src/DashboardRepository.php';

// session_start(); if (!($_SESSION['is_admin'] ?? false)) { http_response_code(403); exit; }

$pdo = new PDO(
    'mysql:host=localhost;dbname=miniblog;charset=utf8mb4',   // PostgreSQL : 'pgsql:host=localhost;dbname=miniblog'
    'utilisateur',
    'mot_de_passe',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Filtre lu dans l'URL : ?periode=jour|semaine|mois&mode=glissant|calendaire&decalage=-1
$period = DashboardPeriod::fromQuery($_GET);
$dashboard = (new DashboardRepository($pdo))->fetch($period);
$dashboard['titleAlign'] = 'left';   // ou 'center'
$assetBase = '/dashboard';           // dossier public qui contient dashboard.css et dashboard.js
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tableau de bord — Miniblog</title>
  <style>body{margin:0}</style>
</head>
<body>
  <?php require __DIR__ . '/../../views/dashboard.php'; ?>
</body>
</html>
