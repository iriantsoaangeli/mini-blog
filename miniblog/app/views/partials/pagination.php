<?php
/**
 * @var array $pagination ['page' => int, 'pages' => int]
 * @var ?string $ancre id du bloc où revenir
 * @var array $parametres filtre, tri, q… à garder dans les liens
 * @var ?string pageVariable
 */
['page' => $page, 'pages' => $pages] = $pagination;
if ($pages <= 1)
    return;
$pageVariable ??= 'page';
$ancre ??= null;
$lien = fn(int $n): string => '?' . http_build_query($parametres + [$pageVariable => $n]) . ($ancre ? '#' . $ancre : '');
$fenetre = 2; // nbr page a afficher
$numeros = array_unique([
    1,
    ...range(max(1, $page - $fenetre), min($pages, $page + $fenetre)),
    $pages,
]);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a class="pagination__lien" href="<?php $this->e($lien($page - 1)) ?>" rel="prev">Précédent</a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true">Précédent</span>
    <?php endif ?>
    <?php $precedent = 0; ?>
    <?php foreach ($numeros as $n): ?>
        <?php if ($n - $precedent === 2): ?>
            <?php // un seul numéro caché : on l'affiche plutôt que « … » ?>
            <a class="pagination__numero" href="<?php $this->e($lien($n - 1)) ?>"><?= $n - 1 ?></a>
        <?php elseif ($n - $precedent > 2): ?>
            <span class="pagination__ellipse" aria-hidden="true">…</span>
        <?php endif ?>

        <?php if ($n === $page): ?>
            <span class="pagination__numero" aria-current="page"><?= $n ?></span>
        <?php else: ?>
            <a class="pagination__numero" href="<?php $this->e($lien($n)) ?>"><?= $n ?></a>
        <?php endif ?>
        <?php $precedent = $n; ?>
    <?php endforeach ?>

    <?php if ($page < $pages): ?>
        <a class="pagination__lien" href="<?php $this->e($lien($page + 1)) ?>" rel="next">Suivant</a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true">Suivant</span>
    <?php endif ?>

    <span class="pagination__info capitales">page <?= $page ?> sur <?= $pages ?></span>
</nav>