<?php
/**
 * @var string $titre
 * @var array  $css         fichiers de public/assets/css/pages/
 * @var array  $ts          fichiers de public/assets/ts/pages/ (on charge leur .js compilé)
 * @var string $classePage
 * @var string $contenu      HTML de la page (rendu avant)
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php $this->e($titre) ?> · miniblog</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap">

    <link rel="stylesheet" href="/assets/css/global.css">
    <?php foreach ($css as $fichier): ?>
        <link rel="stylesheet" href="/assets/css/pages/<?= $fichier ?>.css">
    <?php endforeach ?>
</head>
<body>
    <?php $this->render('partials/header') ?>

    <main class="page <?= $classePage ?>">
        <?= $contenu ?>
    </main>

    <script type="module" src="/assets/js/global.js"></script>
    <?php foreach ($ts as $fichier): ?>
        <script type="module" src="/assets/js/pages/<?= $fichier ?>.js"></script>
    <?php endforeach ?>
</body>
</html>
