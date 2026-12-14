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
 * @var \app\utils\LangDispenser $lang
*/

$donneesGraphiques = json_encode([
    'aujourdhui' => $periode->maintenant->format('Y-m-d'),
    'debut' => $periode->debut->format('Y-m-d H:i:s'),
    'fin' => $periode->finReelle->format('Y-m-d H:i:s'),
    'courbes' => array_column($cartes, 'serie'),
    'calendrier' => ['fin' => $calendrier['fin'], 'semaines' => $calendrier['semaines'], 'jours' => (object) $calendrier['jours']],
    'heures' => $heures,
    'textes' => $lang->groupe('graphique.') + [
        'un' => $lang->get('publication.un'),
        'plusieurs' => $lang->get('publication.plusieurs'),
        'mois' => $lang->liste('date.mois'),
        'moisCourts' => $lang->liste('date.mois_courts'),
        'jours' => $lang->liste('date.jours'),
        'joursCourts' => $lang->liste('date.jours_courts'),
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<h1 class="page__titre"><?php $this->e($lang->get('admin.titre')) ?></h1>

<?php if ($alerte): ?>
    <div class="message message--erreur" role="alert">
        <span aria-hidden="true">⚠</span>
        <p class="message__texte"><?php $this->e($lang->get('admin.tous_suspendus')) ?></p>
    </div>
<?php endif ?>

<nav class="periode" aria-label="<?php $this->e($lang->get('periode.titre')) ?>">
    <div class="periode__groupes">
        <div class="periode__groupe" role="group" aria-label="<?php $this->e($lang->get('periode.duree')) ?>">
            <?php foreach (Periode::DUREES as $duree): ?>
                <a class="pilule__texte" href="<?php $this->e($periode->url(['periode' => $duree, 'decalage' => 0], $parametresPeriode)) ?>"
                    <?= $periode->duree === $duree ? 'aria-current="true"' : '' ?>><?php $this->e($lang->get('periode.' . $duree)) ?></a>
            <?php endforeach ?>
        </div>
        <div class="periode__groupe" role="group" aria-label="<?php $this->e($lang->get('periode.depart')) ?>">
            <?php foreach ($periode->libellesModes($lang) as $mode => $libelle): ?>
                <a class="pilule__texte" href="<?php $this->e($periode->url(['mode' => $mode, 'decalage' => 0], $parametresPeriode)) ?>"
                    <?= $periode->mode === $mode ? 'aria-current="true"' : '' ?>><?php $this->e($libelle) ?></a>
            <?php endforeach ?>
        </div>
    </div>
    <div class="periode__nav">
        <a class="periode__fleche" href="<?php $this->e($periode->url(['decalage' => $periode->decalage - 1], $parametresPeriode)) ?>" aria-label="<?php $this->e($lang->get('periode.precedente')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg></a>
        <p class="periode__libelle" aria-live="polite"><?php $this->e($periode->libelle($lang)) ?></p>
        <?php if ($periode->decalage < 0): ?>
            <a class="periode__fleche" href="<?php $this->e($periode->url(['decalage' => $periode->decalage + 1], $parametresPeriode)) ?>" aria-label="<?php $this->e($lang->get('periode.suivante')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>
            <a class="periode__maintenant" href="<?php $this->e($periode->url(['decalage' => 0], $parametresPeriode)) ?>"><?php $this->e($lang->get('periode.maintenant')) ?></a>
        <?php else: ?>
            <span class="periode__fleche" aria-disabled="true" title="<?php $this->e($lang->get('periode.futur')) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></span>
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
<p class="kpi__source capitales"><?php $this->e($lang->get('admin.calcule', $kpi['calcule_le'])) ?></p>

<section class="admin__section" aria-labelledby="titre-calendrier">
    <div class="graphique__entete">
        <div>
            <h2 class="section__titre" id="titre-calendrier"><?php $this->e($lang->get('admin.calendrier')) ?></h2>
            <p class="graphique__sous-titre"><?php $this->e($lang->get('admin.calendrier_aide', (int) $calendrier['semaines'])) ?></p>
        </div>
        <div class="legende" aria-hidden="true">
            <span><?php $this->e($lang->get('admin.moins')) ?></span>
            <?php for ($niveau = 0; $niveau <= 4; $niveau++): ?>
                <i style="background: var(--niveau-<?= $niveau ?>)"></i>
            <?php endfor ?>
            <span><?php $this->e($lang->get('admin.plus')) ?></span>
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
            <h2 class="section__titre" id="titre-heures"><?php $this->e($lang->get('admin.heures')) ?></h2>
            <p class="graphique__sous-titre"><?php $this->e($lang->get('admin.par_heure')) ?> · <?php $this->e($periode->libelleCourt($lang)) ?></p>
        </div>
    </div>
    <svg class="heures" viewBox="0 0 640 200" role="img" aria-label="<?php $this->e($lang->get('admin.par_heure')) ?>" data-heures></svg>
    <p class="graphique__legende" data-heures-legende aria-live="polite"></p>
</section>

<script type="application/json" id="donnees-tableau-de-bord"><?= $donneesGraphiques ?></script>

<section class="admin__section" aria-labelledby="titre-users">
    <h2 class="section__titre" id="titre-users"><?php $this->e($lang->get('admin.utilisateurs')) ?></h2>
    <div class="tableau-cadre">
        <table class="tableau">
            <thead><tr><th><?php $this->e($lang->get('profil.username')) ?></th><th><?php $this->e($lang->get('commun.email')) ?></th><th><?php $this->e($lang->get('admin.inscrit_le')) ?></th><th><?php $this->e($lang->get('commun.statut')) ?></th><th><?php $this->e($lang->get('admin.publications')) ?></th><th></th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $suspendu = (int) $u['activite_id'] === 2 ?>
                    <tr>
                        <td><a href="/user/<?= (int) $u['id'] ?>"><?php $this->e($u['username']) ?></a></td>
                        <td><?php $this->e($u['email']) ?></td>
                        <td><?php $this->e(Format::date($u['date_creation'], $lang)) ?></td>
                        <td><span class="etat<?= $suspendu ? ' etat--danger' : '' ?>"><?php $this->e($lang->get('statut.' . $u['activite'])) ?></span></td>
                        <td><?= (int) $u['nb_publications'] ?></td>
                        <td>
                            <form method="post" action="/user/<?= (int) $u['id'] ?>/<?= $suspendu ? 'reactiver' : 'suspendre' ?>"
                                <?php if (!$suspendu): ?>data-confirm="<?php $this->e($lang->get('admin.confirmer_suspension')) ?>"<?php endif ?>>
                                <?php $this->render('partials/csrf') ?>
                                <button class="lien-discret" type="submit"><?php $this->e($lang->get($suspendu ? 'commun.reactiver' : 'commun.suspendre')) ?></button>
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
    <h2 class="section__titre" id="titre-publications"><?php $this->e($lang->get('admin.publications')) ?></h2>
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
                <thead><tr><th><?php $this->e($lang->get('commun.auteur')) ?></th><th><?php $this->e($lang->get('commun.extrait')) ?></th><th><?php $this->e($lang->get('commun.date')) ?></th><th><?php $this->e($lang->get('commun.statut')) ?></th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($publications as $p): ?>
                        <tr>
                            <td><?php $this->e($p['username']) ?></td>
                            <td><a href="/publication/<?= (int) $p['id'] ?>"><?php $this->e(mb_strimwidth($p['texte'], 0, 60, '…')) ?></a></td>
                            <td><?php $this->e(Format::date($p['date_publication'], $lang)) ?></td>
                            <td><span class="etat<?= (int) $p['status_id'] === 2 ? ' etat--danger' : '' ?>"><?php $this->e($lang->get('statut.' . $p['statut'])) ?></span></td>
                            <td>
                                <?php if ((int) $p['status_id'] === 1): ?>
                                    <form method="post" action="/publication/<?= (int) $p['id'] ?>/supprimer" data-confirm="<?php $this->e($lang->get('commun.confirmer_suppression')) ?>">
                                        <?php $this->render('partials/csrf') ?>
                                        <button class="lien-supprimer" type="submit"><?php $this->e($lang->get('commun.supprimer')) ?></button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="vide"><?php $this->e($lang->get('admin.periode_vide')) ?></p>
    <?php endif ?>
    <?php $this->render('partials/pagination', ['pagination' => $paginationPublication, 'parametres' => $parametresPublications, 'pageVariable' => 'pagePublication', 'parPageVariable' => 'parPagePublication', 'ancre' => 'titre-publications']) ?>
</section>

<p class="raccourcis">
    <a class="bouton bouton--contour" href="/admin/corbeille"><?php $this->e($lang->get('admin.ouvrir_corbeille')) ?></a>
</p>
