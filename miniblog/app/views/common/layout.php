<?php
/**
 * @var string $titre
 * @var array  $preference  ['theme' => fichier de public/assets/css/theme/ sans .css, 'langue' => code]
 * @var \app\utils\LangDispenser $lang
 * @var array  $css
 * @var array  $ts
 * @var string $classePage
 * @var string $contenu
 * @var ?array $flash
 */
?>
<!DOCTYPE html>
<html lang="<?php $this->e($preference['langue']) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php $this->e($titre) ?> · miniblog</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap">

    <link rel="stylesheet" href="/assets/css/theme/<?php $this->e($preference['theme']) ?>.css">
    <link rel="stylesheet" href="/assets/css/global.css">
    <?php foreach ($css as $fichier): ?>
        <link rel="stylesheet" href="/assets/css/pages/<?= $fichier ?>.css">
    <?php endforeach ?>
</head>
<body>
    <?php $this->render('partials/header') ?>

    <?php // data-fil-* : textes du fil d'Ariane (modules/fil-ariane.ts) ?>
    <main class="page <?= $classePage ?>" data-fil-titre="<?php $this->e($lang->get('header.fil')) ?>" data-fil-accueil="<?php $this->e($lang->get('header.accueil')) ?>" data-fil-publication="<?php $this->e($lang->get('detail.titre')) ?>">
        <?php $flash ??= null ?>
        <?php if ($flash): ?>
            <div class="message message--<?= $flash['type'] === 'succes' ? 'succes' : 'erreur' ?>" role="status">
                <span aria-hidden="true"><?= $flash['type'] === 'succes' ? '✓' : '✕' ?></span>
                <p class="message__texte"><?php $this->e($lang->get($flash['cle'], ...$flash['valeurs'])) ?></p>
                <button class="message__fermer" type="button" aria-label="<?php $this->e($lang->get('commun.fermer')) ?>">×</button>
            </div>
        <?php endif ?>
        <?= $contenu ?>
    </main>

    <script type="module" src="/assets/js/global.js"></script>
    <?php foreach ($ts as $fichier): ?>
        <script type="module" src="/assets/js/pages/<?= $fichier ?>.js"></script>
    <?php endforeach ?>
</body>
</html>
