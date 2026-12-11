<?php
/**
 * @var array  $options
 * @var string $filtre
 * @var string $tri       
 * @var array  $ordreTri
 * @var string $q         recherche en cours (gardée quand on change de filtre)
 * @var string $dans
 * @var array  $caches    autres paramètres de la page à garder (ex. la période du tableau de bord)
 */
?>
<form class="filtres" method="get" data-auto-submit>
    <?php if (($q ?? '') !== ''): ?>
        <input type="hidden" name="q" value="<?php $this->e($q) ?>">
        <input type="hidden" name="dans" value="<?php $this->e($dans ?? 'contenu') ?>">
    <?php endif ?>
    <?php foreach ($caches ?? [] as $nom => $valeur): ?>
        <input type="hidden" name="<?php $this->e($nom) ?>" value="<?php $this->e($valeur) ?>">
    <?php endforeach ?>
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
