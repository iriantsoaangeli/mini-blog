<?php

use app\utils\Format;

/**
 * @var array $moi
 * @var array $erreurs
 * @var array $valeurs
 * @var \app\utils\LangDispenser $lang
 */
?>
<h1 class="page__titre"><?php $this->e($lang->get('profil.titre')) ?></h1>

<dl class="profil__infos">
    <dt class="capitales"><?php $this->e($lang->get('profil.username')) ?></dt>
    <dd>
        <?php $this->e($moi['username']) ?>
        <?php if ($moi['email_certifie']) { ?>
            <!-- Badge façon « compte vérifié » : rosette + coche ; role/aria-label pour les lecteurs d'écran -->
            <svg class="badge-certifie" viewBox="0 0 24 24" role="img" aria-label="<?php $this->e($lang->get('profil.certifie')) ?>">
                <title><?php $this->e($lang->get('profil.certifie')) ?></title>
                <path class="badge-certifie__fond" d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/>
                <path class="badge-certifie__coche" d="M9 12l2 2 4-4"/>
            </svg>
        <?php } ?>
    </dd>
    <dt class="capitales"><?php $this->e($lang->get('commun.email')) ?></dt>
    <dd><?php $this->e($moi['email']) ?></dd>
    <dt class="capitales"><?php $this->e($lang->get('profil.role')) ?></dt>
    <dd><?php $this->e($lang->get((int) $moi['role_id'] === 1 ? 'profil.role_admin' : 'profil.role_user')) ?></dd>
    <dt class="capitales"><?php $this->e($lang->get('profil.membre')) ?></dt>
    <dd><?php $this->e(Format::date($moi['date_creation'], $lang)) ?></dd>
</dl>

<?php if (!$moi['email_certifie']) { ?>
    <section class="profil__bloc" aria-labelledby="titre-certifier">
        <h2 class="section__titre" id="titre-certifier"><?php $this->e($lang->get('profil.certifier_titre')) ?></h2>
        <a class="bouton" href="/certifier/envoyer"><?php $this->e($lang->get('profil.certifier')) ?></a>
    </section>
<?php } ?>
<section class="profil__bloc" aria-labelledby="titre-mdp">
    <h2 class="section__titre" id="titre-mdp"><?php $this->e($lang->get('profil.mdp_titre')) ?></h2>
    <form class="formulaire" method="post" action="/profil/mot-de-passe">
        <?php $this->render('partials/csrf') ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'ancien',
            'nom' => 'ancien',
            'libelle' => $lang->get('profil.mdp_actuel'),
            'type' => 'password',
            'erreur' => $erreurs['ancien'] ?? null,
            'autocomplete' => 'current-password',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'nouveau',
            'nom' => 'nouveau',
            'libelle' => $lang->get('mdp.nouveau'),
            'type' => 'password',
            'erreur' => $erreurs['nouveau'] ?? null,
            'min' => 8,
            'autocomplete' => 'new-password',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'confirmation',
            'nom' => 'confirmation',
            'libelle' => $lang->get('mdp.confirmation'),
            'type' => 'password',
            'erreur' => $erreurs['confirmation'] ?? null,
            'min' => 8,
            'autocomplete' => 'new-password',
        ]]) ?>
        <div class="profil__actions">
            <button class="bouton bouton--contour" type="reset"><?php $this->e($lang->get('commun.annuler')) ?></button>
            <button class="bouton" type="submit"><?php $this->e($lang->get('commun.enregistrer')) ?></button>
        </div>
    </form>
</section>

<section class="profil__bloc" aria-labelledby="titre-email">
    <h2 class="section__titre" id="titre-email"><?php $this->e($lang->get('profil.email_titre')) ?></h2>
    <?php if (!$moi['email_certifie']) { ?>
        <p class="profil__alerte"><?php $this->e($lang->get('profil.email_alerte')) ?></p>
    <?php } ?>
    <form class="formulaire" method="post" action="/profil/email">
        <?php $this->render('partials/csrf') ?>
        <!-- fieldset disabled : désactive d'un coup tous les champs et boutons du formulaire -->
        <fieldset class="profil__verrou" <?= $moi['email_certifie'] ? '' : 'disabled' ?>>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'email',
            'nom' => 'email',
            'libelle' => $lang->get('profil.email_nouveau'),
            'type' => 'email',
            'valeur' => $valeurs['email'],
            'erreur' => $erreurs['email'] ?? null,
            'autocomplete' => 'email',
        ]]) ?>
        <?php $this->render('partials/champ', ['champ' => [
            'id' => 'password',
            'nom' => 'password',
            'libelle' => $lang->get('profil.mdp_confirmation'),
            'type' => 'password',
            'erreur' => $erreurs['password'] ?? null,
            'autocomplete' => 'current-password',
        ]]) ?>
        <div class="profil__actions">
            <button class="bouton bouton--contour" type="reset"><?php $this->e($lang->get('commun.annuler')) ?></button>
            <button class="bouton" type="submit"><?php $this->e($lang->get('commun.enregistrer')) ?></button>
        </div>
        </fieldset>
    </form>
</section>