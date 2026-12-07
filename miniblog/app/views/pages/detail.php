<?php
use app\utils\Format;

/**
 * @var array $post
 * @var array $commentaires
 * @var bool  $peutSupprimer
 */
?>
<a class="lien-discret detail__retour" href="/">← Retour</a>

<h1 class="page__titre"><?php $this->e($post['username']) ?></h1>

<article class="post post--seul">
    <p class="post__texte"><?php $this->e($post['texte']) ?></p>
    <div class="post__pied">
        <time class="post__date capitales" datetime="<?php $this->e($post['date_publication']) ?>">
            <?= Format::date($post['date_publication']) ?>
        </time>
        <?php if ($peutSupprimer): ?>
            <span class="actions">
                <form class="form-supprimer" method="post" action="/publication/<?= (int) $post['id'] ?>/supprimer"
                    data-confirm="Supprimer cette publication ?">
                    <?php $this->render('partials/csrf') ?>
                    <button class="lien-supprimer" type="submit">delete?</button>
                </form>
            </span>
        <?php endif ?>
    </div>
</article>