<?php
/**
 * @var ?array $userConnecte
 * @var string $theme   nom du thème affiché
 * @var array  $themes  thèmes disponibles : [['id' => 1, 'nom' => 'clair'], …]
 */
$ici = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
// si page renvoie aria-current sinon rien
$actif = fn(string $chemin): string => $ici === $chemin ? ' aria-current="page"' : '';
?>
<header class="entete">
    <a class="entete__logo" href="/">miniblog</a>

    <nav class="entete__nav" aria-label="Menu principal">
        <?php if ($userConnecte): ?>
            <a class="entete__lien" href="/" <?= $actif('/') ?>>Accueil</a>
            <a class="entete__lien" href="/user/<?= (int) $userConnecte['id'] ?>" <?= $actif('/user/' . (int) $userConnecte['id']) ?>>Mon espace</a>
            <a class="entete__lien" href="/profil" <?= $actif('/profil') ?>>Profil</a>
            <?php if ((int) $userConnecte['role_id'] === 1): ?>
                <a class="entete__lien" href="/admin" <?= $actif('/admin') ?>>Tableau de bord</a>
                <a class="entete__lien" href="/admin/corbeille" <?= $actif('/admin/corbeille') ?>>Corbeille</a>
            <?php endif ?>
            <details class="entete__theme">
                <summary class="entete__lien">Thème</summary>
                <form class="entete__theme-menu" method="post">
                    <?php $this->render('partials/csrf') ?>
                    <?php foreach ($themes as $choix): ?>
                        <button class="entete__lien" type="submit" formaction="/changeTheme/<?= (int) $choix['id'] ?>"
                            <?= $choix['nom'] === $theme ? 'aria-current="true"' : '' ?>><?php $this->e($choix['nom']) ?></button>
                    <?php endforeach ?>
                </form>
            </details>
            <form class="entete__form" method="post" action="/logout">
                <?php $this->render('partials/csrf') ?>
                <button class="entete__lien" type="submit">Logout</button>
            </form>
        <?php else: ?>
            <a class="entete__lien" href="/login" data-montrer="login" <?= $actif('/login') ?>>Login</a>
            <a class="entete__lien" href="/signup" data-montrer="signup" <?= $actif('/signup') ?>>Sign Up</a>
        <?php endif ?>
    </nav>
</header>