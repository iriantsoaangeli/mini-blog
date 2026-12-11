<?php
/**
 * Vue du tableau de bord « Original ».
 *
 * Attend une variable $dashboard (tableau) au format renvoyé par
 * DashboardRepository::fetch() :
 *   [
 *     'today'       => '2026-12-11',
 *     'generatedAt' => '11/12/2026 09:15',
 *     'titleAlign'  => 'left' | 'center',      // optionnel, 'left' par défaut
 *     'weeks'       => 26,                     // optionnel
 *     'period'      => DashboardPeriod,           // période filtrée (voir src/DashboardPeriod.php)
 *     'range'       => ['start' => 'Y-m-d H:i:s', 'end' => 'Y-m-d H:i:s'],
 *     'kpis'        => [ ['label'=>..., 'value'=>..., 'delta'=>..., 'note'=>..., 'trend'=>'up|down|flat', 'series'=>[...]], ... ],
 *     'calendar'    => ['end' => '2026-12-11', 'days' => ['2026-12-08' => 13, ...]],
 *     'hours'       => [24 entiers],
 *   ]
 *
 * $assetBase : URL du dossier qui contient dashboard.css et dashboard.js (ex. '/dashboard').
 */

$assetBase = $assetBase ?? '/dashboard';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$align = ($dashboard['titleAlign'] ?? 'left') === 'center' ? 'center' : 'left';
/** @var DashboardPeriod $period */
$period = $dashboard['period'];
$modeLabels = $period->modeLabels();

// Données passées au TypeScript (échappées pour être sûres dans une balise <script>)
$json = json_encode(
    [
        'today'    => $dashboard['today'],
        'weeks'    => $dashboard['weeks'] ?? 26,
        'kpis'     => array_values($dashboard['kpis']),
        'range'    => $dashboard['range'],
        'calendar' => ['end' => $dashboard['calendar']['end'], 'days' => (object) $dashboard['calendar']['days']],
        'hours'    => array_values($dashboard['hours']),
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Inter:wght@400;500;600&display=swap">
<link rel="stylesheet" href="<?= $e($assetBase) ?>/dashboard.css">

<main class="db" data-dashboard data-title-align="<?= $align ?>">
  <div class="db__wrap">

    <header class="db-head">
      <div class="db-head__titles">
        <p class="db-head__kicker">Administration · Miniblog</p>
        <h1 class="db-head__title">Tableau de bord</h1>
        <div class="db-head__rule"></div>
        <p class="db-head__meta">Calculé le <?= $e($dashboard['generatedAt'] ?? '') ?> · base miniblog</p>
      </div>

      <nav class="db-filter" aria-label="Période affichée">
        <div class="db-filter__row">
          <div class="db-seg" role="group" aria-label="Durée">
            <?php foreach (DashboardPeriod::PERIODS as $key => $label): ?>
              <a class="db-seg__item" href="<?= $e($period->url(['periode' => $key, 'decalage' => 0])) ?>"<?= $period->period === $key ? ' aria-current="true"' : '' ?>><?= $e($label) ?></a>
            <?php endforeach; ?>
          </div>
          <div class="db-seg" role="group" aria-label="Point de départ">
            <?php foreach ($modeLabels as $key => $label): ?>
              <a class="db-seg__item" href="<?= $e($period->url(['mode' => $key, 'decalage' => 0])) ?>"<?= $period->mode === $key ? ' aria-current="true"' : '' ?>><?= $e($label) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="db-filter__nav">
          <a class="db-arrow" href="<?= $e($period->url(['decalage' => $period->offset - 1])) ?>" aria-label="Période précédente">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
          </a>
          <p class="db-filter__label" aria-live="polite"><?= $e($period->label()) ?></p>
          <?php if ($period->offset < 0): ?>
            <a class="db-arrow" href="<?= $e($period->url(['decalage' => $period->offset + 1])) ?>" aria-label="Période suivante">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
            <a class="db-filter__now" href="<?= $e($period->url(['decalage' => 0])) ?>">Revenir à maintenant</a>
          <?php else: ?>
            <span class="db-arrow is-disabled" aria-disabled="true" title="Pas de données dans le futur">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </span>
          <?php endif; ?>
        </div>
      </nav>
    </header>

    <section class="db-kpis" aria-label="Chiffres clés">
      <?php foreach (array_values($dashboard['kpis']) as $i => $k): ?>
        <article class="db-card">
          <p class="db-card__label"><?= $e($k['label']) ?></p>
          <div class="db-card__row">
            <span class="db-card__value"><?= $e($k['value']) ?></span>
            <svg class="db-card__spark" viewBox="0 0 96 32" aria-hidden="true" data-spark="<?= $i ?>"></svg>
          </div>
          <?php $hasDelta = isset($k['delta']) && $k['delta'] !== ''; ?>
          <?php if ($hasDelta || !empty($k['note'])): ?>
            <p class="db-card__delta">
              <?php if ($hasDelta): ?>
                <b class="is-<?= $e($k['trend'] ?? 'flat') ?>"><?= $e($k['delta']) ?></b>
              <?php endif; ?>
              <?= $e($k['note'] ?? '') ?>
            </p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>

    <section class="db-panel" aria-labelledby="db-cal-title">
      <div class="db-panel__head">
        <div>
          <h2 class="db-panel__title" id="db-cal-title">Calendrier des publications</h2>
          <p class="db-panel__sub"><?= (int) ($dashboard['weeks'] ?? 26) ?> semaines · les cases pâles sont hors de la période choisie · <span data-calendar-total></span> sur la période</p>
        </div>
        <div class="db-legend" aria-hidden="true">
          <span>Moins</span>
          <i style="background: var(--db-l0)"></i><i style="background: var(--db-l1)"></i><i style="background: var(--db-l2)"></i><i style="background: var(--db-l3)"></i><i style="background: var(--db-l4)"></i>
          <span>Plus</span>
        </div>
      </div>
      <div class="db-cal__scroll">
        <div class="db-cal" data-calendar></div>
      </div>
      <p class="db-panel__caption" data-calendar-caption aria-live="polite"></p>
    </section>

    <section class="db-panel" aria-labelledby="db-hours-title">
      <div class="db-panel__head" style="margin-bottom: 0">
        <h2 class="db-panel__title" id="db-hours-title">À quelle heure écrit-on ?</h2>
        <p class="db-panel__sub" style="margin: 0">Publications par heure · <?= $e($period->short()) ?></p>
      </div>
      <p class="db-panel__caption" data-hours-caption aria-live="polite" style="margin: 6px 0 20px"></p>
      <svg class="db-hours" data-hours role="img" viewBox="0 0 1000 220"></svg>
    </section>

  </div>
  <script type="application/json" id="db-data"><?= $json ?></script>
</main>

<script type="module" src="<?= $e($assetBase) ?>/dashboard.js"></script>
