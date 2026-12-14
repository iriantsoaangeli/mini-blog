<?php
use app\utils\Format;

/**
 * @var array $proprietaire
 * @var array $posts
 * @var int $total
 * @var array $pagination
 * @var array $parametres
 * @var bool  $estAdmin
 * @var array $historique
 * @var \app\utils\LangDispenser $lang
 */
?>
<h1 class="page__titre"><?php $this->e($lang->get('espace.titre', $proprietaire['username'])) ?></h1>

<?php if ($estAdmin && (int) $proprietaire['id'] !== (int) $userConnecte['id']): ?>
    <div class="espace__admin">
        <?php if ((int) $proprietaire['activite_id'] === 2): ?>
            <span class="etat etat--danger"><?php $this->e($lang->get('statut.suspendu')) ?></span>
            <form method="post" action="/user/<?= (int) $proprietaire['id'] ?>/reactiver">
                <?php $this->render('partials/csrf') ?>
                <button class="bouton bouton--contour" type="submit"><?php $this->e($lang->get('commun.reactiver')) ?></button>
            </form>
        <?php else: ?>
            <span class="etat"><?php $this->e($lang->get('statut.actif')) ?></span>
            <form method="post" action="/user/<?= (int) $proprietaire['id'] ?>/suspendre"
                  data-confirm="<?php $this->e($lang->get('espace.confirmer')) ?>">
                <?php $this->render('partials/csrf') ?>
                <button class="bouton bouton--danger" type="submit"><?php $this->e($lang->get('commun.suspendre')) ?></button>
            </form>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if ($historique): ?>
    <section class="historique" aria-labelledby="titre-historique">
        <h2 class="section__titre" id="titre-historique"><?php $this->e($lang->get('espace.historique')) ?></h2>
        <ul class="historique__liste">
            <?php foreach ($historique as $ligne): ?>
                <li>
                    <time class="capitales"><?php $this->e(Format::date($ligne['date_changement'], $lang)) ?></time>
                    <?php $this->e($lang->get('historique.etait')) ?> <strong><?php $this->e($lang->get('statut.' . $ligne['ancien'])) ?></strong>
                    <?php if ($ligne['admin']): ?><?php $this->e($lang->get('historique.par', $ligne['admin'])) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>

<?php $this->render('partials/filtre-pilules', [
    'filtre'     => $filtre,
    'tri'        => $tri,
    'parametres' => $parametres,
    'ancre'      => 'publications',
    'total'      => $total,
]) ?>

<?php if ($posts): ?>
    <ul class="posts" id="publications">
        <?php foreach ($posts as $post): ?>
            <?php $this->render('partials/post', ['post' => $post, 'afficherAuteur' => false]) ?>
        <?php endforeach ?>
    </ul>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametres, 'ancre' => 'publications']) ?>
<?php else: ?>
    <p class="vide"><?php $this->e($lang->get('publication.aucune')) ?></p>
<?php endif ?>
