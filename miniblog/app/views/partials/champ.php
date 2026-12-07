<?php
/**
 * Un champ de formulaire : libellé + input + erreur sous le champ.
 * Appel : $this->render('partials/champ', ['champ' => [ ... ]])
 *
 * Clés :
 *   id, nom, libelle  obligatoires
 *   type              'text' par défaut
 *   valeur            saisie à réafficher (ignorée pour un mot de passe)
 *   erreur            message sous le champ, ou null
 *   autocomplete      'email', 'username', 'new-password', 'current-password'…
 *   min, max          minlength / maxlength (absents = pas de limite)
 *   voir              true = bouton « Afficher » (mot de passe seulement)
 *   requis            true par défaut ; false = champ facultatif
 *
 * Tout ce qui est affiché passe par e().
 *
 * @var array $champ
 */
$typeChamp   = $champ['type'] ?? 'text';
$erreurChamp = $champ['erreur'] ?? null;
$estMdp      = $typeChamp === 'password';
$voirMdp     = $estMdp && !empty($champ['voir']);
?>
<div class="formulaire__groupe<?= $voirMdp ? ' duel__mdp' : '' ?>">
    <label class="formulaire__libelle capitales" for="<?php $this->e($champ['id']) ?>"><?php $this->e($champ['libelle']) ?></label>
    <input class="champ<?= $erreurChamp ? ' champ--erreur' : '' ?>" type="<?php $this->e($typeChamp) ?>"
        id="<?php $this->e($champ['id']) ?>" name="<?php $this->e($champ['nom']) ?>"
        <?php if (!$estMdp): ?>value="<?php $this->e((string) ($champ['valeur'] ?? '')) ?>"<?php endif ?>
        <?php if (isset($champ['min'])): ?>minlength="<?= (int) $champ['min'] ?>"<?php endif ?>
        <?php if (isset($champ['max'])): ?>maxlength="<?= (int) $champ['max'] ?>"<?php endif ?>
        <?php if (isset($champ['autocomplete'])): ?>autocomplete="<?php $this->e($champ['autocomplete']) ?>"<?php endif ?>
        <?php if ($champ['requis'] ?? true): ?>required<?php endif ?>>
    <?php if ($voirMdp): ?>
        <button class="duel__voir" type="button" data-voir-mdp aria-controls="<?php $this->e($champ['id']) ?>"
            aria-pressed="false">Afficher</button>
    <?php endif ?>
    <?php if ($erreurChamp): ?>
        <p class="formulaire__erreur"><?php $this->e($erreurChamp) ?></p>
    <?php endif ?>
</div>
