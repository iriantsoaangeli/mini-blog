<?php
/**
 * @var ?array $userConnecte
 * @var array  $preference  ['theme' => 'clair', 'langue' => 'fr']
 * @var \app\utils\LangDispenser $lang
 * @var array  $themes   thèmes disponibles : [['id' => 1, 'nom' => 'clair'], …]
 * @var array  $langues  langues disponibles : [['id' => 1, 'code' => 'fr', 'nom' => 'Français'], …]
 */
$ici = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
// si page renvoie aria-current sinon rien
$actif = fn(string $chemin): string => $ici === $chemin ? ' aria-current="page"' : '';
// les deux <details> ont le même name : ouvrir un menu ferme l'autre
?>
<header class="entete">
    <a class="entete__logo" href="/">miniblog</a>

    <nav class="entete__nav" aria-label="<?php $this->e($lang->get('header.menu')) ?>">
        <?php if ($userConnecte): ?>
            <a class="entete__lien" href="/" <?= $actif('/') ?>><?php $this->e($lang->get('header.accueil')) ?></a>
            <a class="entete__lien" href="/user/<?= (int) $userConnecte['id'] ?>" <?= $actif('/user/' . (int) $userConnecte['id']) ?>><?php $this->e($lang->get('header.espace')) ?></a>
            <a class="entete__lien" href="/profil" <?= $actif('/profil') ?>><?php $this->e($lang->get('header.profil')) ?></a>
            <?php if ((int) $userConnecte['role_id'] === 1): ?>
                <a class="entete__lien" href="/admin" <?= $actif('/admin') ?>><?php $this->e($lang->get('header.tableau')) ?></a>
                <a class="entete__lien" href="/admin/corbeille" <?= $actif('/admin/corbeille') ?>><?php $this->e($lang->get('header.corbeille')) ?></a>
            <?php endif ?>
            <details class="entete__menu" name="entete-menu">
                <summary class="entete__lien"><?php $this->e($lang->get('header.theme')) ?></summary>
                <form class="entete__menu-liste" method="post">
                    <?php $this->render('partials/csrf') ?>
                    <?php foreach ($themes as $choix): ?>
                        <button class="entete__lien" type="submit" formaction="/changeTheme/<?= (int) $choix['id'] ?>"
                            <?= $choix['nom'] === $preference['theme'] ? 'aria-current="true"' : '' ?>><?php $this->e($lang->get('theme.' . $choix['nom'])) ?></button>
                    <?php endforeach ?>
                </form>
            </details>
            <details class="entete__menu" name="entete-menu">
                <summary class="entete__lien"><?php $this->e($lang->get('header.langue')) ?></summary>
                <form class="entete__menu-liste" method="post">
                    <?php $this->render('partials/csrf') ?>
                    <?php foreach ($langues as $choix): ?>
                        <button class="entete__lien" type="submit" formaction="/changeLangue/<?= (int) $choix['id'] ?>"
                            lang="<?php $this->e($choix['code']) ?>"
                            <?= $choix['code'] === $preference['langue'] ? 'aria-current="true"' : '' ?>><?php $this->e($choix['nom']) ?></button>
                    <?php endforeach ?>
                </form>
            </details>
            <form class="entete__form" method="post" action="/logout">
                <?php $this->render('partials/csrf') ?>
                <button class="entete__lien" type="submit"><?php $this->e($lang->get('header.logout')) ?></button>
            </form>
        <?php else: ?>
            <a class="entete__lien" href="/login" data-montrer="login" <?= $actif('/login') ?>><?php $this->e($lang->get('header.login')) ?></a>
            <a class="entete__lien" href="/signup" data-montrer="signup" <?= $actif('/signup') ?>><?php $this->e($lang->get('header.signup')) ?></a>
        <?php endif ?>
    </nav>
</header>