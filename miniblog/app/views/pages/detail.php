<?php
use app\utils\Format;

/**
 * @var array $post          id, username, texte, date_publication
 * @var array $commentaires  username, content
 */
?>
<h1 class="page__titre"><?php $this->e($post['username']) ?></h1>

<article class="post post--seul">
    <p class="post__texte"><?php $this->e($post['texte']) ?></p>
    <div class="post__pied">
        <time class="post__date capitales" datetime="<?php $this->e($post['date_publication']) ?>">
            <?= Format::date($post['date_publication']) ?>
        </time>
    </div>
</article>

<section class="commentaires" aria-labelledby="titre-commentaires">
    <h2 class="commentaires__titre capitales" id="titre-commentaires">Commentaires</h2>

    <ul class="commentaires__liste">
        <?php foreach ($commentaires as $commentaire): ?>
            <li class="commentaire">
                <span class="commentaire__auteur capitales"><?php $this->e($commentaire['username']) ?></span>
                <p class="commentaire__texte"><?php $this->e($commentaire['content']) ?></p>
            </li>
        <?php endforeach ?>
    </ul>
</section>
