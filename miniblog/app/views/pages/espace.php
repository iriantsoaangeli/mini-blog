<?php
use app\utils\Format;

/**
 * @var array $proprietaire
 * @var array $posts
 * @var array $options
 * @var array $pagination
 * @var array $parametres
 * @var bool  $estAdmin
 * @var array $historique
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

<?php if ($historique): ?>
    <section class="historique" aria-labelledby="titre-historique">
        <h2 class="section__titre" id="titre-historique">Historique du compte</h2>
        <ul class="historique__liste">
            <?php foreach ($historique as $ligne): ?>
                <li>
                    <time class="capitales"><?= Format::date($ligne['date_changement']) ?></time>
                    était <strong><?php $this->e($ligne['ancien']) ?></strong>
                    <?php if ($ligne['admin']): ?>— changé par <?php $this->e($ligne['admin']) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>

<?php $this->render('partials/filtres', [
    'options'  => $options,
    'filtre'   => $filtre,
    'tri'      => $tri,
    'ordreTri' => ['asc', 'desc'],
    'caches'   => ['parPage' => $parametres['parPage']],
]) ?>

<?php if ($posts): ?>
    <ul class="posts" id="publications">
        <?php foreach ($posts as $post): ?>
            <?php $this->render('partials/post', ['post' => $post, 'afficherAuteur' => false]) ?>
        <?php endforeach ?>
    </ul>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametres, 'ancre' => 'publications']) ?>
<?php else: ?>
    <p class="vide">Aucune publication</p>
<?php endif ?>
