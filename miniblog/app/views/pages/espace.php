<?php
/**
 * @var array $proprietaire
 * @var array $posts
 * @var array $options
 * @var array $pagination
 * @var array $parametres
 */
?>
<h1 class="page__titre"><?php $this->e($proprietaire['username']) ?>'s space</h1>

<?php if ($estAdmin && (int) $proprietaire['id'] !== (int) $userConnecte['id']): ?>
    <div class="espace__admin">
        <?php if ((int) $proprietaire['activite_id'] === 2): ?>
            <span class="etat etat--danger">suspendu</span>
            <form method="post" action="/user/<?= (int) $proprietaire['id'] ?>/reactiver">
                <?php $this->render('partials/csrf') ?>
                <button class="bouton bouton--contour" type="submit">Réactiver</button>
            </form>
        <?php else: ?>
            <span class="etat">actif</span>
            <form method="post" action="/user/<?= (int) $proprietaire['id'] ?>/suspendre"
                  data-confirm="Suspendre ce compte ? Ses publications seront masquées.">
                <?php $this->render('partials/csrf') ?>
                <button class="bouton bouton--danger" type="submit">Suspendre</button>
            </form>
        <?php endif ?>
    </div>
<?php endif ?>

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
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametres]) ?>
<?php else: ?>
    <p class="vide">Aucune publication</p>
<?php endif ?>
