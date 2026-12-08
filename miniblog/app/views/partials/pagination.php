<?php
/**
 * @var array $pagination ['page' => int, 'pages' => int]
 * @var ?string $ancre 
 * @var array $parametres filtre, tri, q… à garder dans les liens
 * @var ?string pageVariable
 */
['page' => $page, 'pages' => $pages] = $pagination;
if ($pages <= 1) return;
$pageVariable ??= 'page';
$lien = fn (int $n): string => '?' . http_build_query($parametres + [$pageVariable => $n]);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a class="pagination__lien" href="<?php $this->e($lien($page - 1)) ?>" rel="prev">Précédent</a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true">Précédent</span>
    <?php endif ?>

    <?php for ($n = 1; $n <= $pages; $n++): ?>
        <?php if ($n === $page): ?>
            <span class="pagination__numero" aria-current="page"><?= $n ?></span>
        <?php else: ?>
            <a class="pagination__numero" href="<?php $this->e($lien($n)) ?>"><?= $n ?></a>
        <?php endif ?>
    <?php endfor ?>

    <?php if ($page < $pages): ?>
        <a class="pagination__lien" href="<?php $this->e($lien($page + 1)) ?>" rel="next">Suivant</a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true">Suivant</span>
    <?php endif ?>

    <span class="pagination__info capitales">page <?= $page ?> sur <?= $pages ?></span>
</nav>
