<?php
/**
 * @var ?string $erreur  « Email ou mot de passe incorrect » ou « Trop de tentatives… »
 * @var string  $email   conservé après une erreur (jamais le mot de passe)
 */
?>
<h1 class="page__titre">Login</h1>

<?php if ($erreur): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">✕</span>
        <p class="message__texte"><?php $this->e($erreur) ?></p>
        <button class="message__fermer" type="button" aria-label="Fermer">×</button>
    </div>
<?php endif ?>

<form class="formulaire" method="post" action="/login">
    <?php $this->render('partials/csrf') ?>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="email">Email</label>
        <input class="champ" type="email" id="email" name="email" value="<?php $this->e($email) ?>" required autocomplete="email">
    </div>

    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="password">Mot de passe</label>
        <input class="champ" type="password" id="password" name="password" required autocomplete="current-password">
    </div>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">Se connecter</button>
        <div class="formulaire__liens">
            <a href="/signup">Créer un compte</a>
            <a href="/password/forgot">Mot de passe oublié ?</a>
        </div>
    </div>
</form>
