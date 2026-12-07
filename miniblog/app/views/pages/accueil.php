<?php
/**
 * @var ?array  $userConnecte
 * @var array   $posts
 * @var array   $options
 * @var ?string $erreur
 * @var string  $ancienTexte
 */
?>
<h1 class="page__titre">Share your thoughts</h1>

<?php if ($userConnecte): ?>
    <form class="partage" method="post" action="/publication" enctype="multipart/form-data">
        <?php $this->render('partials/csrf') ?>

        <label class="visuellement-cache" for="texte">Votre publication</label>
        <textarea class="champ<?= $erreur ? ' champ--erreur' : '' ?>" id="texte" name="texte"
                  placeholder="Write here..." required maxlength="1000"><?php $this->e($ancienTexte) ?></textarea>

        <?php if ($erreur): ?>
            <p class="partage__erreur"><?php $this->e($erreur) ?></p>
        <?php endif ?>

        <div class="partage__pied">
            <div class="partage__joindre-groupe">
                <label class="lien-discret partage__joindre partage__joindre--actif">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5l-8.5 8.5a5 5 0 0 1-7-7L14 4.5a3.5 3.5 0 0 1 5 5L10.5 18a2 2 0 0 1-3-3L15 7.5"/></svg>
                    Joindre une image
                    <input class="partage__fichier" type="file" name="fichier" accept="image/png,image/jpeg,image/webp">
                </label>
                <span class="partage__fichier-nom" data-fichier-nom aria-live="polite"></span>
            </div>
            <button class="bouton" type="submit">send</button>
        </div>
    </form>
<?php endif ?>

<?php $this->render('partials/filtres', [
    'options'  => $options,
    'filtre'   => $filtre,
    'tri'      => $tri,
    'ordreTri' => ['desc', 'asc'],
]) ?>

<?php if ($posts): ?>
    <ul class="posts">
        <?php foreach ($posts as $post): ?>
            <?php $this->render('partials/post', ['post' => $post]) ?>
        <?php endforeach ?>
    </ul>
<?php else: ?>
    <p class="vide">Aucune publication</p>
<?php endif ?>
