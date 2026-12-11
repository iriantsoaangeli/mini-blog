<?php
/**
 * Filtre en une ligne : Tout · 24 h · 7 jours · … et un tri qui s'inverse (guide §23)
 * @var array   $periodes     donné à toutes les vues par BaseController
 * @var string  $filtre       '', 'periode-N' ou 'user-N'
 * @var string  $tri          'asc' | 'desc'
 * @var array   $parametres   autres paramètres de la page à garder
 * @var ?string $pageVariable
 * @var ?string $ancre
 * @var ?array  $auteur       ['valeur' => 'user-3', 'libelle' => 'rakoto']
 * @var ?int    $total
 * @var ?string $unite
 */
$pageVariable ??= 'page';
$ancre ??= null;
$auteur ??= null;
$total ??= null;
$unite ??= 'publication';
$base = array_diff_key($parametres, ['filtre' => 0, 'tri' => 0, $pageVariable => 0]);
$triAsc = $tri === 'asc' ? 'asc' : '';
$lien = fn(string $f, string $t): string => '?' . http_build_query(array_filter($base + ['filtre' => $f, 'tri' => $t])) . ($ancre ? '#' . $ancre : '');
$enCours = $periodes[$filtre] ?? ($auteur['libelle'] ?? null);
?>
<nav class="filtre-pilules" aria-label="Filtrer et trier">
    <a class="pilule__texte" href="<?php $this->e($lien('', $triAsc)) ?>" <?= $filtre === '' ? 'aria-current="true"' : '' ?>>Tout</a>
    <?php foreach ($periodes as $valeur => $libelle): ?>
        <a class="pilule__texte" href="<?php $this->e($lien($valeur, $triAsc)) ?>" <?= $filtre === $valeur ? 'aria-current="true"' : '' ?>><?php $this->e($libelle) ?></a>
    <?php endforeach ?>
    <?php if ($auteur): ?>
        <a class="pilule__texte" href="<?php $this->e($lien('', $triAsc)) ?>" aria-current="true" title="Retirer le filtre auteur"><?php $this->e($auteur['libelle']) ?> ✕</a>
    <?php endif ?>
    <a class="pilule__texte filtre-pilules__tri" href="<?php $this->e($lien($filtre, $triAsc ? '' : 'asc')) ?>"
        title="Inverser l'ordre"><?= $triAsc ? '↑ Anciennes' : '↓ Récentes' ?></a>
</nav>
<?php if ($total !== null): ?>
    <p class="filtre-pilules__note">
        <?php $this->e($enCours ?? 'Toutes les dates') ?> · <?= $total ?> <?php $this->e($unite) ?><?= $total > 1 ? 's' : '' ?>
    </p>
<?php endif ?>
