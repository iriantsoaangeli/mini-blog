<?php
use app\utils\Format;

/** @var array $publications*/
?>
<h1 class="page__titre">Corbeille</h1>

<?php if ($publications): ?>
    <div class="tableau-cadre">
        <table class="tableau" id="corbeille">
            <thead>
                <tr>
                    <th>Auteur</th>
                    <th>Extrait</th>
                    <th>Supprimée le</th>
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
                        <td><?= Format::date($p['supprimee_le']) ?></td>
                        <td>
                            <div class="corbeille__actions">
                                <form method="post" action="/admin/corbeille/<?= (int) $p['id'] ?>/restaurer">
                                    <?php $this->render('partials/csrf') ?>
                                    <button class="lien-discret" type="submit">Restaurer</button>
                                </form>
                                <form method="post" action="/admin/corbeille/<?= (int) $p['id'] ?>/supprimer"
                                    data-confirm="Supprimer définitivement ? Cette action est irréversible.">
                                    <?php $this->render('partials/csrf') ?>
                                    <button class="lien-supprimer" type="submit">Supprimer définitivement</button>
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
    <p class="vide">La corbeille est vide</p>
<?php endif ?>