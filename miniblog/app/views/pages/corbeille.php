<?php
use app\utils\Format;

/**
 * @var array $publications
 * @var \app\utils\LangDispenser $lang
 */
?>
<h1 class="page__titre"><?php $this->e($lang->get('corbeille.titre')) ?></h1>

<?php if ($publications): ?>
    <div class="tableau-cadre">
        <table class="tableau" id="corbeille">
            <thead>
                <tr>
                    <th><?php $this->e($lang->get('commun.auteur')) ?></th>
                    <th><?php $this->e($lang->get('commun.extrait')) ?></th>
                    <th><?php $this->e($lang->get('corbeille.supprimee_le')) ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($publications as $p): ?>
                    <tr>
                        <td><?php $this->e($p['username']) ?></td>
                        <td><a
                                href="/publication/<?= (int) $p['id'] ?>"><?php $this->e(mb_strimwidth($p['texte'], 0, 60, '…')) ?></a>
                        </td>
                        <td><?php $this->e(Format::date($p['supprimee_le'], $lang)) ?></td>
                        <td>
                            <div class="corbeille__actions">
                                <form method="post" action="/admin/corbeille/<?= (int) $p['id'] ?>/restaurer">
                                    <?php $this->render('partials/csrf') ?>
                                    <button class="lien-discret" type="submit"><?php $this->e($lang->get('corbeille.restaurer')) ?></button>
                                </form>
                                <form method="post" action="/admin/corbeille/<?= (int) $p['id'] ?>/supprimer"
                                    data-confirm="<?php $this->e($lang->get('corbeille.confirmer')) ?>">
                                    <?php $this->render('partials/csrf') ?>
                                    <button class="lien-supprimer" type="submit"><?php $this->e($lang->get('corbeille.supprimer')) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => [], 'ancre' => 'corbeille']) ?>
<?php else: ?>
    <p class="vide"><?php $this->e($lang->get('corbeille.vide')) ?></p>
<?php endif ?>