<?php
/**
 * @var array $proprietaire  le user dont c'est l'espace
 * @var array $posts
 * @var array $options, $filtre, $tri
 */
?>
<h1 class="page__titre"><?php $this->e($proprietaire['username']) ?>'s space</h1>

<?php $this->render('partials/filtres', [
    'options'  => $options,
    'filtre'   => $filtre,
    'tri'      => $tri,
    'ordreTri' => ['asc', 'desc'],
]) ?>

<?php if ($posts): ?>
    <ul class="posts">
        <?php foreach ($posts as $post): ?>
            <?php $this->render('partials/post', ['post' => $post, 'afficherAuteur' => false]) ?>
        <?php endforeach ?>
    </ul>
<?php else: ?>
    <p class="vide">Aucune publication</p>
<?php endif ?>
