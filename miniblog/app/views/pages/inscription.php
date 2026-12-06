<?php
/**
 * @var array $erreurs  ['username' => '...', 'email' => '...', 'password' => '...', 'confirmation' => '...']
 * @var array $valeurs  ['username' => '...', 'email' => '...']
 */
$champ = function (string $nom, string $libelle, string $type, string $autocomplete) use ($erreurs, $valeurs) { ?>
    <div class="formulaire__groupe">
        <label class="formulaire__libelle capitales" for="<?= $nom ?>"><?= $libelle ?></label>
        <input class="champ<?= isset($erreurs[$nom]) ? ' champ--erreur' : '' ?>"
               type="<?= $type ?>" id="<?= $nom ?>" name="<?= $nom ?>" required
               autocomplete="<?= $autocomplete ?>"
               <?php if ($type !== 'password'): ?>value="<?= htmlspecialchars($valeurs[$nom] ?? '') ?>"<?php endif ?>
               <?php if (isset($erreurs[$nom])): ?>aria-describedby="erreur-<?= $nom ?>"<?php endif ?>>
        <?php if (isset($erreurs[$nom])): ?>
            <p class="formulaire__erreur" id="erreur-<?= $nom ?>"><?= htmlspecialchars($erreurs[$nom]) ?></p>
        <?php endif ?>
    </div>
<?php };
?>
<h1 class="page__titre">Sign Up</h1>

<form class="formulaire" method="post" action="/signup">
    <?php $this->render('partials/csrf') ?>

    <?php $champ('username', 'Username', 'text', 'username') ?>
    <?php $champ('email', 'Email', 'email', 'email') ?>
    <?php $champ('password', 'Mot de passe', 'password', 'new-password') ?>
    <?php $champ('confirmation', 'Confirmation', 'password', 'new-password') ?>

    <div class="formulaire__actions">
        <button class="bouton" type="submit">S'inscrire</button>
        <a href="/login">Déjà un compte ? Login</a>
    </div>
</form>
