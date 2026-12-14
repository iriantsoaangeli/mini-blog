<?php
/**
 * Bouton œil « afficher / masquer le mot de passe », à mettre dans un .formulaire__groupe.mdp
 * Appel : $this->render('partials/voir-mdp', ['cible' => 'id-du-champ'])
 * Le JS (landing.ts) bascule aria-pressed et aria-label ; la barre de l'œil suit aria-pressed.
 *
 * @var string $cible
 * @var \app\utils\LangDispenser $lang
 */
?>
<button class="mdp__voir" type="button" data-voir-mdp aria-controls="<?php $this->e($cible) ?>"
    aria-pressed="false" aria-label="<?php $this->e($lang->get('mdp.afficher')) ?>" title="<?php $this->e($lang->get('mdp.afficher')) ?>">
    <svg class="mdp__oeil" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"
        fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
        <circle cx="12" cy="12" r="3" />
        <path class="mdp__barre" d="M4 4l16 16" />
    </svg>
</button>
