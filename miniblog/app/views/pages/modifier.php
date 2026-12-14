<?php
/**
 * @var array   $post
 * @var ?string $erreur
 * @var string  $texte
 * @var \app\utils\LangDispenser $lang
 */
?>
<a class="lien-discret detail__retour" href="/publication/<?= (int) $post['id'] ?>"><?php $this->e($lang->get('commun.retour')) ?></a>

<h1 class="page__titre"><?php $this->e($lang->get('modifier.titre')) ?></h1>

<form class="partage" method="post" action="/publication/<?= (int) $post['id'] ?>/modifier">
    <?php $this->render('partials/csrf') ?>
    <label class="visuellement-cache" for="texte"><?php $this->e($lang->get('modifier.texte')) ?></label>
    <textarea class="champ<?= $erreur ? ' champ--erreur' : '' ?>" id="texte" name="texte" required
              maxlength="1000"><?php $this->e($texte) ?></textarea>
    <?php if ($erreur): ?>
        <p class="partage__erreur"><?php $this->e($erreur) ?></p>
    <?php endif ?>
    <div class="partage__pied">
        <span></span>
        <div class="partage__actions">
            <a class="bouton bouton--contour" href="/publication/<?= (int) $post['id'] ?>"><?php $this->e($lang->get('commun.annuler')) ?></a>
            <button class="bouton" type="submit"><?php $this->e($lang->get('commun.enregistrer')) ?></button>
        </div>
    </div>
</form>
