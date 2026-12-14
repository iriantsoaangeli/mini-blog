<?php
/**
 * Mot de passe oublié : demande du lien par email.
 * Le message après envoi est le même que l'email existe ou non (flash affiché sur /login).
 *
 * @var \app\utils\LangDispenser $lang
 */
?>
<h1 class="page__titre"><?php $this->e($lang->get('mdp.oublie_titre')) ?></h1>

<p><?php $this->e($lang->get('mdp.oublie_aide')) ?></p>

<form class="formulaire" method="post" action="/password/forgot">
    <?php $this->render('partials/csrf') ?>
    <?php $this->render('partials/champ', ['champ' => [
        'id' => 'email',
        'nom' => 'email',
        'libelle' => $lang->get('commun.email'),
        'type' => 'email',
        'autocomplete' => 'email',
    ]]) ?>

    <div class="formulaire__actions">
        <button class="bouton" type="submit"><?php $this->e($lang->get('mdp.envoyer_lien')) ?></button>
        <div class="formulaire__liens">
            <a href="/login"><?php $this->e($lang->get('mdp.retour_connexion')) ?></a>
        </div>
    </div>
</form>
