<?php
/**
 * @var array $pagination ['page' => int, 'pages' => int, 'parPage' => int, 'total' => int]
 * @var int[] $parPageChoix donné à toutes les vues par BaseController
 * @var ?string $ancre id du bloc où revenir
 * @var array $parametres filtre, tri, q… à garder dans les liens
 * @var ?string $pageVariable
 * @var ?string $parPageVariable
 * @var \app\utils\LangDispenser $lang
 */
['page' => $page, 'pages' => $pages, 'parPage' => $parPage, 'total' => $total] = $pagination;
if ($total <= min($parPageChoix))
    return; // 3 lignes ou moins : ni pages ni choix
$pageVariable ??= 'page';
$parPageVariable ??= 'parPage';
$ancre ??= null;
$fin = $ancre ? '#' . $ancre : '';
$lien = fn(int $n): string => '?' . http_build_query(array_merge($parametres, [$parPageVariable => $parPage, $pageVariable => $n])) . $fin;
$lienLignes = fn(int $choix): string => '?' . http_build_query(array_merge($parametres, [$parPageVariable => $choix, $pageVariable => 1])) . $fin;
$fenetre = 2; // nbr page a afficher
$numeros = array_unique([
    1,
    ...range(max(1, $page - $fenetre), min($pages, $page + $fenetre)),
    $pages,
]);
?>
<nav class="pagination" aria-label="<?php $this->e($lang->get('pagination.titre')) ?>">
    <?php if ($pages > 1): ?>
    <?php if ($page > 1): ?>
        <a class="pagination__lien" href="<?php $this->e($lien($page - 1)) ?>" rel="prev"><?php $this->e($lang->get('pagination.precedent')) ?></a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true"><?php $this->e($lang->get('pagination.precedent')) ?></span>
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
        <a class="pagination__lien" href="<?php $this->e($lien($page + 1)) ?>" rel="next"><?php $this->e($lang->get('pagination.suivant')) ?></a>
    <?php else: ?>
        <span class="pagination__lien" aria-disabled="true"><?php $this->e($lang->get('pagination.suivant')) ?></span>
    <?php endif ?>

    <span class="pagination__info capitales"><?php $this->e($lang->get('pagination.page', $page, $pages)) ?></span>
    <?php endif ?>

    <span class="pagination__lignes">
        <span class="capitales"><?php $this->e($lang->get('pagination.lignes')) ?></span>
        <?php foreach ($parPageChoix as $choix): ?>
            <?php if ($choix === $parPage): ?>
                <span class="pagination__numero" aria-current="true"><?= $choix ?></span>
            <?php else: ?>
                <a class="pagination__numero" href="<?php $this->e($lienLignes($choix)) ?>"><?= $choix ?></a>
            <?php endif ?>
        <?php endforeach ?>
    </span>
</nav>