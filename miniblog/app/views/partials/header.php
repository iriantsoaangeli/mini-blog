<?php /** @var ?array $userConnecte */ ?>
<header class="entete">
    <a class="entete__logo" href="/">miniblog</a>

    <nav class="entete__nav" aria-label="Menu principal">
        <?php if ($userConnecte): ?>
            <form class="entete__form" method="post" action="/logout">
                <?php $this->render('partials/csrf') ?>
                <button class="entete__lien" type="submit">Logout</button>
            </form>
        <?php else: ?>
            <a class="entete__lien" href="/login">Login</a>
            <a class="entete__lien" href="/signup">Sign Up</a>
        <?php endif ?>
    </nav>
</header>
