<?php
use app\utils\Format;

/**
 * @var array  $kpi
 * @var bool   $alerte
 * @var array  $parJour
 * @var array  $users
 * @var array  $publications
 * @var array  $options
 * @var string $filtre
 * @var string $tri
 * @var array  $pagination
 * @var array  $paginationPublication
 * @var array  $parametresUsers
 * @var array  $parametresPublications
*/

$max = max(1, ...array_values($parJour));
?>
<h1 class="page__titre">Tableau de bord</h1>

<?php if ($alerte): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">⚠</span>
        <p class="message__texte">Tous les utilisateurs sont suspendus.</p>
    </div>
<?php endif ?>

<ul class="kpi">
    <li class="kpi__carte"><span class="kpi__valeur"><?= $kpi['users'] ?></span><span class="capitales">utilisateurs</span></li>
    <li class="kpi__carte"><span class="kpi__valeur"><?= $kpi['connectes'] ?></span><span class="capitales">connectés (24 h)</span></li>
    <li class="kpi__carte"><span class="kpi__valeur"><?= $kpi['suspendus'] ?></span><span class="capitales">suspendus</span></li>
</ul>
<p class="kpi__source capitales">Calculé le <?= $kpi['calcule_le'] ?> · base miniblog</p>

<section class="admin__section" aria-labelledby="titre-graphique">
    <h2 class="section__titre" id="titre-graphique">Publications des 7 derniers jours</h2>
    <ol class="barres">
        <?php foreach ($parJour as $jour => $nb): ?>
            <li class="barres__jour">
                <span class="barres__nb"><?= $nb ?></span>
                <span class="barres__zone">
                    <span class="barres__barre" style="height: <?= round($nb / $max * 100) ?>%"></span>
                </span>
                <span class="barres__date capitales"><?= date('d/m', strtotime($jour)) ?></span>
            </li>
        <?php endforeach ?>
    </ol>
</section>

<section class="admin__section" aria-labelledby="titre-users">
    <h2 class="section__titre" id="titre-users">Utilisateurs</h2>
    <table class="tableau">
        <thead><tr><th>Username</th><th>Email</th><th>Inscrit le</th><th>Statut</th><th>Publications</th><th></th></tr></thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <?php $suspendu = (int) $u['activite_id'] === 2 ?>
                <tr>
                    <td><a href="/user/<?= (int) $u['id'] ?>"><?php $this->e($u['username']) ?></a></td>
                    <td><?php $this->e($u['email']) ?></td>
                    <td><?= Format::date($u['date_creation']) ?></td>
                    <td><span class="etat<?= $suspendu ? ' etat--danger' : '' ?>"><?php $this->e($u['activite']) ?></span></td>
                    <td><?= (int) $u['nb_publications'] ?></td>
                    <td>
                        <form method="post" action="/user/<?= (int) $u['id'] ?>/<?= $suspendu ? 'reactiver' : 'suspendre' ?>"
                            <?= $suspendu ? '' : 'data-confirm="Suspendre ce compte ?"' ?>>
                            <?php $this->render('partials/csrf') ?>
                            <button class="lien-discret" type="submit"><?= $suspendu ? 'Réactiver' : 'Suspendre' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametresUsers]) ?>
</section>

<section class="admin__section" aria-labelledby="titre-publications">
    <h2 class="section__titre" id="titre-publications">Publications</h2>
    <?php $this->render('partials/filtres', ['options' => $options, 'filtre' => $filtre, 'tri' => $tri, 'ordreTri' => []]) ?>
    <?php if ($publications): ?>
        <table class="tableau">
            <thead><tr><th>Auteur</th><th>Extrait</th><th>Date</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($publications as $p): ?>
                    <tr>
                        <td><?php $this->e($p['username']) ?></td>
                        <td><a href="/publication/<?= (int) $p['id'] ?>"><?php $this->e(mb_strimwidth($p['texte'], 0, 60, '…')) ?></a></td>
                        <td><?= Format::date($p['date_publication']) ?></td>
                        <td><span class="etat<?= (int) $p['status_id'] === 2 ? ' etat--danger' : '' ?>"><?php $this->e($p['statut']) ?></span></td>
                        <td>
                            <?php if ((int) $p['status_id'] === 1): ?>
                                <form method="post" action="/publication/<?= (int) $p['id'] ?>/supprimer" data-confirm="Supprimer cette publication ?">
                                    <?php $this->render('partials/csrf') ?>
                                    <button class="lien-supprimer" type="submit">delete?</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="vide">Aucune publication sur cette période</p>
    <?php endif ?>
    <?php $this->render('partials/pagination', ['pagination' => $paginationPublication, 'parametres' => $parametresPublications, 'pageVariable' => 'pagePublication']) ?>
</section>

<p class="raccourcis">
    <a class="bouton bouton--contour" href="/admin/corbeille">Ouvrir la corbeille</a>
</p>
