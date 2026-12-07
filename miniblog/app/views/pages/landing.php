<?php
/**
 * @var string  $cote
 * @var ?string $erreur
 * @var string  $email
 * @var array   $erreurs
 * @var array   $valeurs
 * @var bool    $comptesTest
 */
?>
<header class="landing__hero">
    <p class="capitales landing__surtitre">miniblog</p>
    <h1 class="page__titre">Écrire peu, lire mieux.</h1>
    <p class="landing__intro">Des textes courts, publiés par les membres. Connecte-toi pour lire le fil et publier.</p>
    <div class="landing__actions">
        <a class="bouton" href="/login" data-montrer="login">Se connecter</a>
        <a class="lien-discret" href="/signup" data-montrer="signup">Créer un compte</a>
        <?php if ($comptesTest): ?>
            <a class="lien-discret" href="#comptes-test" data-ouvrir-tests>Compte de test</a>
        <?php endif ?>
    </div>
</header>

<div class="duel" data-duel data-cote="<?php $this->e($cote) ?>" data-url-login="/login" data-url-signup="/signup">

    <!-- Face gauche : Connexion (rouge) -->
    <section class="duel__face palette-demon" data-face="login" aria-labelledby="titre-login">
        <span class="ds-badge"><ds-icon name="demon-crown"></ds-icon></span>
        <h2 class="duel__titre" id="titre-login">Connexion</h2>

        <?php if ($erreur): ?>
            <div class="message message--erreur" role="alert">
                <span aria-hidden="true">✕</span>
                <p class="message__texte"><?php $this->e($erreur) ?></p>
            </div>
        <?php endif ?>

        <form class="formulaire" method="post" action="/login">
            <?php $this->render('partials/csrf') ?>
            <div class="formulaire__groupe">
                <label class="formulaire__libelle capitales" for="login-email">Email</label>
                <input class="champ" type="email" id="login-email" name="email" value="<?php $this->e($email) ?>"
                    required autocomplete="email">
            </div>
            <div class="formulaire__groupe duel__mdp">
                <label class="formulaire__libelle capitales" for="login-password">Mot de passe</label>
                <input class="champ" type="password" id="login-password" name="password" required
                    autocomplete="current-password">
                <button class="duel__voir" type="button" data-voir-mdp aria-controls="login-password"
                    aria-pressed="false">Afficher</button>
            </div>
            <button class="ds-btn ds-btn--primary" type="submit">Se connecter <ds-icon name="arrow"></ds-icon></button>
            <a class="duel__aide" href="/password/forgot">Mot de passe oublié ?</a>
        </form>
    </section>
    <!-- Face droite : Inscription (bleu nuit) -->
    <section class="duel__face palette-sword" data-face="signup" aria-labelledby="titre-signup">
        <span class="ds-badge"><ds-icon name="sword"></ds-icon></span>
        <h2 class="duel__titre" id="titre-signup">Inscription</h2>
        <!-- champ username -->
        <form class="formulaire" method="post" action="/signup">
            <?php $this->render('partials/csrf') ?>
            <?php $this->render('partials/champ', [
                'champ' => [
                    'id' => 'signup-username',
                    'nom' => 'username',
                    'libelle' => 'Username',
                    'valeur' => $valeurs['username'],
                    'erreur' => $erreurs['username'] ?? null,
                    'max' => 50,
                    'autocomplete' => 'username',
                ]
            ]) ?>
            <!-- champ email -->
            <?php $this->render('partials/champ', [
                'champ' => [
                    'id' => 'signup-email',
                    'nom' => 'email',
                    'libelle' => 'Email',
                    'type' => 'email',
                    'valeur' => $valeurs['email'],
                    'erreur' => $erreurs['email'] ?? null,
                    'autocomplete' => 'email',
                ]
            ]) ?>
            <!-- champ mot de passe et confirmation -->
            <?php $this->render('partials/champ', [
                'champ' => [
                    'id' => 'signup-password',
                    'nom' => 'password',
                    'libelle' => 'Mot de passe',
                    'type' => 'password',
                    'erreur' => $erreurs['password'] ?? null,
                    'min' => 8,
                    'autocomplete' => 'new-password',
                    'voir' => true,
                ]
            ]) ?>
            <!-- champ confirmation -->
            <?php $this->render('partials/champ', [
                'champ' => [
                    'id' => 'signup-confirmation',
                    'nom' => 'confirmation',
                    'libelle' => 'Confirmation',
                    'type' => 'password',
                    'erreur' => $erreurs['confirmation'] ?? null,
                    'min' => 8,
                    'autocomplete' => 'new-password',
                ]
            ]) ?>

            <button class="ds-btn ds-btn--primary" type="submit">Créer mon compte <ds-icon
                    name="arrow"></ds-icon></button>
        </form>
    </section>

    <div class="duel__volet" aria-hidden="false">
        <div class="duel__panneau palette-sword" data-panneau="vers-signup">
            <p class="duel__panneau-titre">Pas encore de compte ?</p>
            <p>Choisis un username, ton email et un mot de passe d'au moins 8 caractères.</p>
            <a class="ds-btn ds-btn--ghost" href="/signup" data-montrer="signup"><ds-icon name="sword"></ds-icon> Créer
                un compte</a>
        </div>
        <div class="duel__panneau palette-demon" data-panneau="vers-login">
            <p class="duel__panneau-titre">Déjà membre ?</p>
            <p>Connecte-toi avec ton email et ton mot de passe.</p>
            <a class="ds-btn ds-btn--ghost" href="/login" data-montrer="login"><ds-icon name="demon-crown"></ds-icon> Se
                connecter</a>
        </div>
    </div>
</div>

<?php if ($comptesTest):
    $espacesTest = [
        'Espace user' => [
            ['nom' => 'rakoto', 'email' => 'rakoto@miniblog.local', 'mdp' => 'user123'],
            ['nom' => 'Jared67', 'email' => 'jared@miniblog.local', 'mdp' => 'user123'],
            ['nom' => 'Juuan69', 'email' => 'juan@miniblog.local', 'mdp' => 'user123', 'note' => 'suspendu'],
        ],
        'Espace manager' => [
            ['nom' => 'admin', 'email' => 'admin@miniblog.local', 'mdp' => 'admin123'],
        ],
    ];
    ?>
    <details class="comptes-test" id="comptes-test">
        <summary class="comptes-test__declencheur capitales">Entrer avec un compte de test</summary>
        <div class="comptes-test__contenu">
            <?php foreach ($espacesTest as $espace => $comptes): ?>
                <div class="comptes-test__groupe">
                    <h2 class="comptes-test__titre"><?php $this->e($espace) ?></h2>
                    <ul class="comptes-test__liste">
                        <?php foreach ($comptes as $c): ?>
                            <li>
                                <button class="compte-test" type="button" data-remplir data-email="<?php $this->e($c['email']) ?>"
                                    data-password="<?php $this->e($c['mdp']) ?>">
                                    <strong><?php $this->e($c['nom']) ?></strong>
                                    <span><?php $this->e($c['note'] ?? $c['email']) ?></span>
                                </button>
                            </li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endforeach ?>
        </div>
    </details>
<?php endif ?>