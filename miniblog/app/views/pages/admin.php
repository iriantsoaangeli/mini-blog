<?php
use app\utils\Format;
use app\utils\Periode;

/**
 * @var array  $kpi
 * @var bool   $alerte
 * @var Periode $periode
 * @var array  $cartes
 * @var array  $calendrier
 * @var array  $heures
 * @var array  $users
 * @var array  $publications
 * @var string $filtre
 * @var string $tri
 * @var array  $pagination
 * @var array  $paginationPublication
 * @var array  $parametresUsers
 * @var array  $parametresPublications
 * @var array  $parametresPeriode
*/

$donneesGraphiques = json_encode([
    'aujourdhui' => $periode->maintenant->format('Y-m-d'),
    'debut' => $periode->debut->format('Y-m-d H:i:s'),
    'fin' => $periode->finReelle->format('Y-m-d H:i:s'),
    'courbes' => array_column($cartes, 'serie'),
    'calendrier' => ['fin' => $calendrier['fin'], 'semaines' => $calendrier['semaines'], 'jours' => (object) $calendrier['jours']],
    'heures' => $heures,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<h1 class="page__titre">Tableau de bord</h1>

<?php if ($alerte): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">⚠</span>
        <p class="message__texte">Tous les utilisateurs sont suspendus.</p>
    </div>
<?php endif ?>

<nav class="periode" aria-label="Période affichée">
    <div class="periode__groupes">
        <div class="periode__groupe" role="group" aria-label="Durée">
            <?php foreach (Periode::DUREES as $duree => $libelle): ?>
                <a class="pilule__texte" href="<?php $this->e($periode->url(['periode' => $duree, 'decalage' => 0], $parametresPeriode)) ?>"
                    <?= $periode->duree === $duree ? 'aria-current="true"' : '' ?>><?php $this->e($libelle) ?></a>
            <?php endforeach ?>
        </div>
        <div class="periode__groupe" role="group" aria-label="Point de départ">
            <?php foreach ($periode->libellesModes() as $mode => $libelle): ?>
                <a class="pilule__texte" href="<?php $this->e($periode->url(['mode' => $mode, 'decalage' => 0], $parametresPeriode)) ?>"
                    <?= $periode->mode === $mode ? 'aria-current="true"' : '' ?>><?php $this->e($libelle) ?></a>
            <?php endforeach ?>
        </div>
    </div>
    <div class="periode__nav">
        <a class="periode__fleche" href="<?php $this->e($periode->url(['decalage' => $periode->decalage - 1], $parametresPeriode)) ?>" aria-label="Période précédente"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></a>
        <p class="periode__libelle" aria-live="polite"><?php $this->e($periode->libelle()) ?></p>
        <?php if ($periode->decalage < 0): ?>
            <a class="periode__fleche" href="<?php $this->e($periode->url(['decalage' => $periode->decalage + 1], $parametresPeriode)) ?>" aria-label="Période suivante"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>
            <a class="periode__maintenant" href="<?php $this->e($periode->url(['decalage' => 0], $parametresPeriode)) ?>">Revenir à maintenant</a>
        <?php else: ?>
            <span class="periode__fleche" aria-disabled="true" title="Pas de données dans le futur"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>
        <?php endif ?>
    </div>
</nav>

<ul class="kpi kpi--4">
    <?php foreach ($cartes as $i => $carte): ?>
        <li class="kpi__carte">
            <span class="capitales"><?php $this->e($carte['libelle']) ?></span>
            <div class="kpi__ligne">
                <span class="kpi__valeur"><?= (int) $carte['valeur'] ?></span>
                <svg class="kpi__courbe" viewBox="0 0 96 32" aria-hidden="true" data-courbe="<?= $i ?>"></svg>
            </div>
            <p class="kpi__variation">
                <?php if ($carte['variation'] !== ''): ?>
                    <b class="est-<?php $this->e($carte['tendance']) ?>"><?php $this->e($carte['variation']) ?></b>
                <?php endif ?>
                <?php $this->e($carte['note']) ?>
            </p>
        </li>
    <?php endforeach ?>
</ul>
<p class="kpi__source capitales">Calculé le <?= $kpi['calcule_le'] ?> · base miniblog</p>

<section class="admin__section" aria-labelledby="titre-calendrier">
    <div class="graphique__entete">
        <div>
            <h2 class="section__titre" id="titre-calendrier">Calendrier des publications</h2>
            <p class="graphique__sous-titre"><?= (int) $calendrier['semaines'] ?> semaines · les cases pâles sont hors de la période</p>
        </div>
        <div class="legende" aria-hidden="true">
            <span>Moins</span>
            <?php for ($niveau = 0; $niveau <= 4; $niveau++): ?>
                <i style="background: var(--niveau-<?= $niveau ?>)"></i>
            <?php endfor ?>
            <span>Plus</span>
        </div>
    </div>
    <div class="calendrier__defilement">
        <div class="calendrier" data-calendrier></div>
    </div>
    <p class="graphique__legende" data-calendrier-legende aria-live="polite"></p>
</section>

<section class="admin__section" aria-labelledby="titre-heures">
    <div class="graphique__entete">
        <div>
            <h2 class="section__titre" id="titre-heures">À quelle heure écrit-on ?</h2>
            <p class="graphique__sous-titre">Publications par heure · <?php $this->e($periode->libelleCourt()) ?></p>
        </div>
    </div>
    <svg class="heures" viewBox="0 0 640 200" role="img" aria-label="Publications par heure" data-heures></svg>
    <p class="graphique__legende" data-heures-legende aria-live="polite"></p>
</section>

<script type="application/json" id="donnees-tableau-de-bord"><?= $donneesGraphiques ?></script>

<section class="admin__section" aria-labelledby="titre-users">
    <h2 class="section__titre" id="titre-users">Utilisateurs</h2>
    <div class="tableau-cadre">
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
    </div>
    <?php $this->render('partials/pagination', ['pagination' => $pagination, 'parametres' => $parametresUsers, 'ancre' => 'titre-users']) ?>
</section>

<section class="admin__section" aria-labelledby="titre-publications">
    <h2 class="section__titre" id="titre-publications">Publications</h2>
    <?php $this->render('partials/filtre-pilules', [
        'filtre' => $filtre,
        'tri' => $tri,
        'parametres' => $parametresPublications,
        'pageVariable' => 'pagePublication',
        'ancre' => 'titre-publications',
        'total' => $paginationPublication['total'],
    ]) ?>
    <?php if ($publications): ?>
        <div class="tableau-cadre">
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
        </div>
    <?php else: ?>
        <p class="vide">Aucune publication sur cette période</p>
    <?php endif ?>
    <?php $this->render('partials/pagination', ['pagination' => $paginationPublication, 'parametres' => $parametresPublications, 'pageVariable' => 'pagePublication', 'parPageVariable' => 'parPagePublication', 'ancre' => 'titre-publications']) ?>
</section>

<p class="raccourcis">
    <a class="bouton bouton--contour" href="/admin/corbeille">Ouvrir la corbeille</a>
</p>
