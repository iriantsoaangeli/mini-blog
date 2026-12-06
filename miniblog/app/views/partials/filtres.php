<?php
/**
 * @var array  $options   ['Période' => ['periode-1' => 'Dernières 24 h', ...], 'Utilisateur' => [...]]
 * @var string $filtre    valeur choisie ('' = aucune)
 * @var string $tri       'asc' ou 'desc'
 * @var array  $ordreTri  ['desc', 'asc'] (accueil) ou ['asc', 'desc'] (espace)
 */
?>
<form class="filtres" method="get" data-auto-submit>
    <label class="filtres__libelle" for="filtre">Filtre :</label>
    <select class="pilule-select" id="filtre" name="filtre">
        <option value="">Choisir…</option>
        <?php foreach ($options as $groupe => $choix): ?>
            <optgroup label="<?php $this->e($groupe) ?>">
                <?php foreach ($choix as $valeur => $libelle): ?>
                    <option value="<?php $this->e($valeur) ?>" <?= $valeur === $filtre ? 'selected' : '' ?>>
                        <?php $this->e($libelle) ?>
                    </option>
                <?php endforeach ?>
            </optgroup>
        <?php endforeach ?>
    </select>

    <?php foreach ($ordreTri as $sens): ?>
        <label class="pilule">
            <input class="pilule__radio" type="radio" name="tri" value="<?= $sens ?>" <?= $tri === $sens ? 'checked' : '' ?>>
            <span class="pilule__texte"><?= $sens ?></span>
        </label>
    <?php endforeach ?>

    <noscript><button class="bouton" type="submit">OK</button></noscript>
</form>
