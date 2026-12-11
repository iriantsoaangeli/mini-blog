<?php
/**
 * @var ?array  $userConnecte
 * @var array   $posts
 * @var array   $options
 * @var ?string $erreur
 * @var string  $ancienTexte
 * @var string  $filtre
 * @var string  $tri
 * @var string  $q
 * @var string  $dans
 * @var array   $pagination
 * @var array   $parametres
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

<form class="recherche" method="get" role="search">
    <?php if ($filtre !== ''): ?><input type="hidden" name="filtre" value="<?php $this->e($filtre) ?>"><?php endif ?>
    <input type="hidden" name="tri" value="<?php $this->e($tri) ?>">
    <input type="hidden" name="parPage" value="<?= $parametres['parPage'] ?>">
    <label class="visuellement-cache" for="q">Rechercher</label>
    <input class="champ recherche__champ" type="search" id="q" name="q" value="<?php $this->e($q) ?>"
        maxlength="100" placeholder="Rechercher…">
    <label class="visuellement-cache" for="dans">Chercher dans</label>
    <select class="pilule-select" id="dans" name="dans">
        <option value="contenu" <?= $dans === 'contenu' ? 'selected' : '' ?>>contenu</option>
        <option value="user" <?= $dans === 'user' ? 'selected' : '' ?>>utilisateur</option>
    </select>
    <button class="bouton" type="submit">Rechercher</button>
</form>

<?php $this->render('partials/filtres', [
    'options'  => $options,
    'filtre'   => $filtre,
    'tri'      => $tri,
    'ordreTri' => ['desc', 'asc'],
    'q'        => $q,
    'dans'     => $dans,
    'caches'   => ['parPage' => $parametres['parPage']],
]) ?>

<?php if ($posts): ?>
    <ul class="posts" id="fil">
        <?php foreach ($posts as $post): ?>
            <?php $this->render('partials/post', ['post' => $post]) ?>
        <?php endforeach ?>
    </ul>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametres, 'ancre' => 'fil']) ?>
<?php else: ?>
    <p class="vide">Aucune publication</p>
<?php endif ?>
