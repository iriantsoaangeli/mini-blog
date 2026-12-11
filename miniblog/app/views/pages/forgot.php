<?php
/**
 * Mot de passe oublié : demande du lien par email.
 * Le message après envoi est le même que l'email existe ou non (flash affiché sur /login).
 */
?>
<h1 class="page__titre">Mot de passe oublié</h1>

<p>Saisissez l'adresse email de votre compte : vous recevrez un lien pour choisir un nouveau mot de passe.</p>

<form class="formulaire" method="post" action="/password/forgot">
    <?php $this->render('partials/csrf') ?>
    <?php $this->render('partials/champ', ['champ' => [
        'id' => 'email',
        'nom' => 'email',
        'libelle' => 'Email',
        'type' => 'email',
        'autocomplete' => 'email',
    ]]) ?>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Envoyer le lien</button>
        <div class="formulaire__liens">
            <a href="/login">Retour à la connexion</a>
        </div>
    </div>
</form>
