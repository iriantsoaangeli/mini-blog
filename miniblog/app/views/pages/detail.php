<?php
use app\utils\Format;

/**
 * @var array $post
 * @var array $commentaires
 * @var bool    $peutSupprimer
 * @var bool    $peutModifier
 * @var ?string $erreurCommentaire
 * @var string  $ancienCommentaire
 * @var array   $historique  changements de statut (admin seulement)
 * @var \app\utils\LangDispenser $lang
 */
?>
<a class="lien-discret detail__retour" href="/"><?php $this->e($lang->get('commun.retour')) ?></a>

<h1 class="page__titre"><?php $this->e($post['username']) ?></h1>

<?php if ((int) $post['status_id'] === 2 || (int) $post['activite_id'] === 2): ?>
    <p class="detail__mentions">
        <?php if ((int) $post['status_id'] === 2): ?>
            <span class="etat etat--danger"><?php $this->e($lang->get('detail.supprimee')) ?></span>
        <?php endif ?>
        <?php if ((int) $post['activite_id'] === 2): ?>
            <span class="etat etat--danger"><?php $this->e($lang->get('detail.auteur_suspendu')) ?></span>
        <?php endif ?>
    </p>
<?php endif ?>

<article class="post post--seul">
    <p class="post__texte"><?php $this->e($post['texte']) ?></p>
    <?php if (!empty($post['fichier'])): ?>
        <img class="post__image" src="/uploads/<?php $this->e($post['fichier']) ?>" alt="<?php $this->e($lang->get('commun.image_jointe')) ?>">
    <?php endif ?>
    <div class="post__pied">
        <time class="post__date capitales" datetime="<?php $this->e($post['date_publication']) ?>">
            <?php $this->e(Format::date($post['date_publication'], $lang)) ?>
        </time>
        <?php if ($peutModifier || $peutSupprimer): ?>
            <span class="actions">
                <?php if ($peutModifier): ?>
                    <a class="lien-modifier" href="/publication/<?= (int) $post['id'] ?>/modifier"><?php $this->e($lang->get('commun.modifier')) ?></a>
                <?php endif ?>
                <?php if ($peutSupprimer): ?>
                    <form class="form-supprimer" method="post" action="/publication/<?= (int) $post['id'] ?>/supprimer"
                        data-confirm="<?php $this->e($lang->get('commun.confirmer_suppression')) ?>">
                        <?php $this->render('partials/csrf') ?>
                        <button class="lien-supprimer" type="submit"><?php $this->e($lang->get('commun.supprimer')) ?></button>
                    </form>
                <?php endif ?>
            </span>
        <?php endif ?>
    </div>
</article>

<section class="commentaires" id="commentaires" aria-labelledby="titre-commentaires">
    <h2 class="commentaires__titre capitales" id="titre-commentaires"><?php $this->e($lang->get('detail.commentaires')) ?></h2>

    <ul class="commentaires__liste">
        <?php foreach ($commentaires as $commentaire): ?>
            <li class="commentaire">
                <span class="commentaire__auteur capitales"><?php $this->e($commentaire['username']) ?></span>
                <p class="commentaire__texte"><?php $this->e($commentaire['content']) ?></p>
                <div class="commentaire__pied">
                    <time class="commentaire__date capitales"
                        datetime="<?php $this->e($commentaire['date_commentaire']) ?>">
                        <?php $this->e(Format::date($commentaire['date_commentaire'], $lang)) ?>
                    </time>
                    <?php if ($commentaire['peutSupprimer']): ?>
                        <form class="form-supprimer" method="post"
                            action="/commentaire/<?= (int) $commentaire['id'] ?>/supprimer"
                            data-confirm="<?php $this->e($lang->get('detail.confirmer')) ?>">
                            <?php $this->render('partials/csrf') ?>
                            <button class="lien-supprimer" type="submit"><?php $this->e($lang->get('commun.supprimer')) ?></button>
                        </form>
                    <?php endif ?>
                </div>
            </li>
        <?php endforeach ?>
    </ul>

    <form class="commentaire-form" method="post" action="/publication/<?= (int) $post['id'] ?>/commentaire">
        <?php $this->render('partials/csrf') ?>
        <label class="visuellement-cache" for="commentaire"><?php $this->e($lang->get('detail.votre_commentaire')) ?></label>
        <textarea class="champ<?= $erreurCommentaire ? ' champ--erreur' : '' ?>" id="commentaire" name="contenu"
            placeholder="<?php $this->e($lang->get('detail.ecrire')) ?>" required maxlength="500"><?php $this->e($ancienCommentaire) ?></textarea>
        <?php if ($erreurCommentaire): ?>
            <p class="commentaire-form__erreur"><?php $this->e($erreurCommentaire) ?></p>
        <?php endif ?>
        <div class="commentaire-form__pied">
            <span></span>
            <button class="bouton" type="submit"><?php $this->e($lang->get('commun.envoyer')) ?></button>
        </div>
    </form>
</section>

<?php if ($historique): ?>
    <section class="historique" aria-labelledby="titre-historique">
        <h2 class="section__titre" id="titre-historique"><?php $this->e($lang->get('detail.historique')) ?></h2>
        <ul class="historique__liste">
            <?php foreach ($historique as $ligne): ?>
                <li>
                    <time class="capitales"><?php $this->e(Format::date($ligne['date_changement'], $lang)) ?></time>
                    <?php $this->e($lang->get('historique.etait')) ?> <strong><?php $this->e($lang->get('statut.' . $ligne['ancien'])) ?></strong>
                    <?php if ($ligne['admin']): ?><?php $this->e($lang->get('historique.par', $ligne['admin'])) ?>
                    <?php else: ?><?php $this->e($lang->get('historique.par_auteur')) ?><?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
