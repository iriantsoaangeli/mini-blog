<?php
/**
 * Nouveau mot de passe, depuis le lien reçu par mail (/password/reset/<token>).
 *
 * @var string  $token   uuid du lien, renvoyé dans l'URL du formulaire
 * @var ?string $erreur  mot de passe refusé (trop court, confirmation différente)
 */
?>
<h1 class="page__titre">Nouveau mot de passe</h1>

<?php if ($erreur): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte"><?php $this->e($erreur) ?></p>
        <button class="message__fermer" type="button" aria-label="Fermer">×</button>
    </div>
<?php endif ?>

<form class="formulaire" method="post" action="/password/reset/<?php $this->e($token) ?>">
    <?php $this->render('partials/csrf') ?>
    <?php $this->render('partials/champ', ['champ' => [
        'id' => 'nouveau',
        'nom' => 'nouveau',
        'libelle' => 'Nouveau mot de passe',
        'type' => 'password',
        'min' => 8,
        'voir' => true,
        'autocomplete' => 'new-password',
    ]]) ?>
    <?php $this->render('partials/champ', ['champ' => [
        'id' => 'confirmation',
        'nom' => 'confirmation',
        'libelle' => 'Confirmation',
        'type' => 'password',
        'min' => 8,
        'voir' => true,
        'autocomplete' => 'new-password',
    ]]) ?>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Enregistrer</button>
    </div>
</form>
