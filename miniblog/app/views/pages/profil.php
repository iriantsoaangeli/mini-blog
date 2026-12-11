<?php

use app\utils\Format;

/**
 * @var array $moi
 * @var array $erreurs
 * @var array $valeurs
 */
?>
<h1 class="page__titre">Profil</h1>

<dl class="profil__infos">
    <dt class="capitales">Username</dt>
    <dd>
        <?php $this->e($moi['username']) ?>
        <?php if ($moi['email_certifie']) { ?>
            <!-- Badge façon « compte vérifié » : rosette + coche ; role/aria-label pour les lecteurs d'écran -->
            <svg class="badge-certifie" viewBox="0 0 24 24" role="img" aria-label="Compte certifié">
                <title>Compte certifié</title>
                <path class="badge-certifie__fond" d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/>
                <path class="badge-certifie__coche" d="M9 12l2 2 4-4"/>
            </svg>
        <?php } ?>
    </dd>
    <dt class="capitales">Email</dt>
    <dd><?php $this->e($moi['email']) ?></dd>
    <dt class="capitales">Rôle</dt>
    <dd><?= (int) $moi['role_id'] === 1 ? 'admin' : 'user' ?></dd>
    <dt class="capitales">Membre depuis</dt>
    <dd><?= Format::date($moi['date_creation']) ?></dd>
</dl>

<?php if (!$moi['email_certifie']) { ?>
    <section class="profil__bloc" aria-labelledby="titre-email">
        <h2 class="section__titre" id="titre-email">Certifier mon compte</h2>
        <a href="/certifier/envoyer"><button class="bouton">CERTIFIER</button></a>
        </div>
    </section>
<?php } ?>
<section class="profil__bloc" aria-labelledby="titre-mdp">
    <h2 class="section__titre" id="titre-mdp">Changer de mot de passe</h2>
    <form class="formulaire" method="post" action="/profil/mot-de-passe">
        <?php $this->render('partials/csrf') ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'ancien',
            'nom' => 'ancien',
            'libelle' => 'Mot de passe actuel',
            'type' => 'password',
            'erreur' => $erreurs['ancien'] ?? null,
            'autocomplete' => 'current-password',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'nouveau',
            'nom' => 'nouveau',
            'libelle' => 'Nouveau mot de passe',
            'type' => 'password',
            'erreur' => $erreurs['nouveau'] ?? null,
            'min' => 8,
            'autocomplete' => 'new-password',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'confirmation',
            'nom' => 'confirmation',
            'libelle' => 'Confirmation',
            'type' => 'password',
            'erreur' => $erreurs['confirmation'] ?? null,
            'min' => 8,
            'autocomplete' => 'new-password',
        ]]) ?>
        <div class="profil__actions">
            <button class="bouton bouton--contour" type="reset">Annuler</button>
            <button class="bouton" type="submit">Enregistrer</button>
        </div>
    </form>
</section>

<section class="profil__bloc" aria-labelledby="titre-email">
    <h2 class="section__titre" id="titre-email">Changer d'adresse email</h2>
    <?php if (!$moi['email_certifie']) { ?>
        <p class="profil__alerte">Certifiez votre adresse email d'abord.</p>
    <?php } ?>
    <form class="formulaire" method="post" action="/profil/email">
        <?php $this->render('partials/csrf') ?>
        <!-- fieldset disabled : désactive d'un coup tous les champs et boutons du formulaire -->
        <fieldset class="profil__verrou" <?= $moi['email_certifie'] ? '' : 'disabled' ?>>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'email',
            'nom' => 'email',
            'libelle' => 'Nouvelle adresse',
            'type' => 'email',
            'valeur' => $valeurs['email'],
            'erreur' => $erreurs['email'] ?? null,
            'autocomplete' => 'email',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'password',
            'nom' => 'password',
            'libelle' => 'Mot de passe (confirmation)',
            'type' => 'password',
            'erreur' => $erreurs['password'] ?? null,
            'autocomplete' => 'current-password',
        ]]) ?>
        <div class="profil__actions">
            <button class="bouton bouton--contour" type="reset">Annuler</button>
            <button class="bouton" type="submit">Enregistrer</button>
        </div>
        </fieldset>
    </form>
</section>