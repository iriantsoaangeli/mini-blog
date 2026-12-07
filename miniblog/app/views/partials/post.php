<?php
use app\utils\Format;

/**
 * @var array  $post
 * @var ?array $userConnecte
 * @var bool   $afficherAuteur
 */
$afficherAuteur = $afficherAuteur ?? true;
$estMoi = $userConnecte && (int) $userConnecte['id'] === (int) $post['user_id'];
$peutSupprimer = $estMoi || ($userConnecte && (int) $userConnecte['role_id'] === 1);
?>
<li class="post">
    <?php if ($afficherAuteur): ?>
        <a class="post__auteur capitales<?= $estMoi ? ' post__auteur--moi' : '' ?>"
            href="/?filtre=user-<?= (int) $post['user_id'] ?>"
            title="Voir les publications de <?php $this->e($post['username']) ?>">
            <?php if ($estMoi): ?>IT's YOU !!!<?php else: ?><?php $this->e($post['username']) ?><?php endif ?>
        </a>
    <?php endif ?>

    <a class="post__lien" href="/publication/<?= (int) $post['id'] ?>">
        <p class="post__texte"><?php $this->e($post['texte']) ?></p>
        <?php if (!empty($post['fichier'])): ?>
            <img class="post__image" src="/uploads/<?php $this->e($post['fichier']) ?>" alt="Image jointe" loading="lazy">
        <?php endif ?>
    </a>

    <div class="post__pied">
        <time class="post__date capitales" datetime="<?php $this->e($post['date_publication']) ?>">
            <?= Format::date($post['date_publication']) ?>
        </time>

        <?php if ($peutSupprimer): ?>
            <form class="form-supprimer" method="post" action="/publication/<?= (int) $post['id'] ?>/supprimer"
                data-confirm="Supprimer cette publication ?">
                <?php $this->render('partials/csrf') ?>
                <button class="lien-supprimer" type="submit">delete?</button>
            </form>
        <?php endif ?>
    </div>
</li>