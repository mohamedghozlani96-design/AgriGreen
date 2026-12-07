<?php
/**
 * Bloc Statistiques & KPI Irrigation (partagé Front Office & Back Office).
 * Utilise exclusivement la palette et les composants du thème AgriGreen (espace-stitch.css + irrigation.css).
 */
$topParcel = $kpis['top_parcel'] ?? null;
$byParcel = $kpis['by_parcel'] ?? [];
$byMethod = $kpis['by_method'] ?? [];
$monthly = $kpis['monthly'] ?? [];

$totalWater = (float)($kpis['total_water'] ?? 0);
$totalArrosages = (int)($kpis['total_arrosages'] ?? 0);
$totalDuration = (int)($kpis['total_duration'] ?? 0);
$avgDuration = (float)($kpis['avg_duration'] ?? 0);
$avgWater = (float)($kpis['avg_water_per_arrosage'] ?? 0);
$avgFlow = (float)($kpis['avg_flow'] ?? 0);
$activePlans = (int)($kpis['active_plans'] ?? 0);
$totalPlans = (int)($kpis['total_plans'] ?? 0);
$overduePlans = (int)($kpis['overdue_plans'] ?? 0);

$hours = intdiv($totalDuration, 60);
$mins = $totalDuration % 60;
$durationFormatted = $hours > 0 ? ($hours . ' h ' . str_pad((string)$mins, 2, '0', STR_PAD_LEFT) . ' min') : ($mins . ' min');
$onTrackPct = $activePlans > 0 ? (int)round((($activePlans - $overduePlans) / $activePlans) * 100) : 100;

$maxParcelWater = 0.0;
foreach ($byParcel as $item) {
    $maxParcelWater = max($maxParcelWater, (float)$item['total_eau']);
}

$maxMonthWater = 0.0;
foreach ($monthly as $m) {
    $maxMonthWater = max($maxMonthWater, (float)$m['total_eau']);
}

$methodColors = [
    'Goutte-à-goutte' => '#006c49',
    'Aspersion' => '#133320',
    'Surface' => '#735c00',
    'Autre' => '#6b8a7a',
];
?>
<!-- Cartes KPI principales -->
<section class="irr-kpi-grid" aria-label="Indicateurs clés d'irrigation">
  <article class="irr-kpi">
    <div class="irr-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M12 2.7C12 2.7 6 9.5 6 14a6 6 0 1 0 12 0c0-4.5-6-11.3-6-11.3Z"/></svg>
    </div>
    <div class="irr-kpi-body">
      <span class="irr-kpi-label">Volume total d'eau</span>
      <strong class="irr-kpi-value"><?= number_format($totalWater, 2, ',', ' ') ?> m³</strong>
      <span class="irr-kpi-sub">Consommation cumulée</span>
    </div>
  </article>

  <article class="irr-kpi">
    <div class="irr-kpi-icon irr-kpi-icon--forest" aria-hidden="true">
      <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="3"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
    </div>
    <div class="irr-kpi-body">
      <span class="irr-kpi-label">Arrosages effectués</span>
      <strong class="irr-kpi-value"><?= $totalArrosages ?></strong>
      <span class="irr-kpi-sub">Durée moy. <?= number_format($avgDuration, 0, ',', ' ') ?> min</span>
    </div>
  </article>

  <article class="irr-kpi">
    <div class="irr-kpi-icon irr-kpi-icon--gold" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M12 22V10"/><path d="M12 10C12 5.5 8.5 3 4 3c0 4.5 2.5 7 8 7Z"/><path d="M12 13c0-4.5 3.5-7 8-7 0 4.5-2.5 7-8 7Z"/></svg>
    </div>
    <div class="irr-kpi-body">
      <span class="irr-kpi-label">Parcelle la plus irriguée</span>
      <strong class="irr-kpi-value"><?= $topParcel ? e((string)$topParcel['nom']) : 'Aucune' ?></strong>
      <span class="irr-kpi-sub"><?= $topParcel ? number_format((float)$topParcel['total_eau'], 2, ',', ' ') . ' m³ consommés' : 'En attente d’arrosages' ?></span>
    </div>
  </article>

  <article class="irr-kpi">
    <div class="irr-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
    </div>
    <div class="irr-kpi-body">
      <span class="irr-kpi-label">Plans d'irrigation actifs</span>
      <strong class="irr-kpi-value"><?= $activePlans ?> / <?= $totalPlans ?></strong>
      <span class="irr-kpi-sub"><?= $overduePlans > 0 ? $overduePlans . ' plan(s) en retard' : 'Calendrier à jour' ?></span>
    </div>
  </article>
</section>

<!-- Panneau Statistiques détaillées -->
<section class="sheet irr-sheet" id="statistiques-irrigation">
  <div class="irr-section-head">
    <div>
      <h2><?= e($statsHeading ?? 'Statistiques d\'irrigation') ?></h2>
      <p>Suivi détaillé de la consommation d'eau, de l'évolution mensuelle et de la répartition par méthode et parcelle.</p>
    </div>
    <span class="irr-count-pill"><?= $totalArrosages ?> arrosage<?= $totalArrosages > 1 ? 's' : '' ?> analysé<?= $totalArrosages > 1 ? 's' : '' ?></span>
  </div>

  <!-- Indicateurs complémentaires -->
  <div class="irr-perf-strip">
    <div class="irr-perf-tile">
      <span>Volume moyen / arrosage</span>
      <strong><?= number_format($avgWater, 2, ',', ' ') ?> m³</strong>
    </div>
    <div class="irr-perf-tile">
      <span>Débit moyen global</span>
      <strong><?= number_format($avgFlow, 2, ',', ' ') ?> m³/min</strong>
    </div>
    <div class="irr-perf-tile">
      <span>Temps d'arrosage cumulé</span>
      <strong><?= e($durationFormatted) ?></strong>
    </div>
    <div class="irr-perf-tile">
      <span>Respect du calendrier</span>
      <strong class="<?= $overduePlans > 0 ? 'is-warn' : 'is-good' ?>"><?= $onTrackPct ?> %</strong>
    </div>
  </div>

  <!-- Graphiques côte à côte -->
  <div class="irr-charts-grid">
    <div class="irr-chart-card">
      <h3>Évolution mensuelle</h3>
      <p class="irr-chart-sub">Volume d'eau consommé sur les 6 derniers mois (en m³)</p>
      <div class="irr-bars-monthly">
        <?php foreach ($monthly as $m):
          $vol = (float)$m['total_eau'];
          $barPct = $maxMonthWater > 0 ? max($vol > 0 ? 10 : 4, (int)round(($vol / $maxMonthWater) * 100)) : 4;
        ?>
        <div class="irr-bar-col" title="<?= e((string)$m['label']) ?> : <?= number_format($vol, 2, ',', ' ') ?> m³ (<?= (int)$m['nb_arrosages'] ?> arrosage(s))">
          <span class="irr-bar-val"><?= $vol > 0 ? number_format($vol, 1, ',', ' ') : '0' ?></span>
          <div class="irr-bar-fill <?= $vol <= 0 ? 'irr-bar-fill--empty' : '' ?>" style="height:<?= $barPct ?>%"></div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="irr-bars-labels">
        <?php foreach ($monthly as $m): ?>
          <span><?= e((string)$m['label']) ?></span>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="irr-chart-card">
      <h3>Répartition par méthode</h3>
      <p class="irr-chart-sub">Part du volume d'eau selon la technique d'irrigation</p>
      <?php if (!$byMethod || $totalWater <= 0): ?>
        <div class="irr-empty">Enregistrez des arrosages pour afficher la répartition par méthode.</div>
      <?php else:
        $radius = 52;
        $circumference = 2 * M_PI * $radius;
        $offset = 0.0;
      ?>
      <div class="irr-donut-wrap">
        <svg width="144" height="144" viewBox="0 0 144 144" role="img" aria-label="Répartition par méthode d'irrigation">
          <circle cx="72" cy="72" r="<?= $radius ?>" fill="none" stroke="#efeeea" stroke-width="18"></circle>
          <?php foreach ($byMethod as $method):
            $vol = (float)$method['total_eau'];
            $frac = $totalWater > 0 ? ($vol / $totalWater) : 0.0;
            $segLen = $frac * $circumference;
            $color = $methodColors[(string)$method['methode']] ?? '#006c49';
          ?>
          <circle cx="72" cy="72" r="<?= $radius ?>" fill="none"
                  stroke="<?= e($color) ?>" stroke-width="18"
                  stroke-dasharray="<?= number_format($segLen, 2, '.', '') ?> <?= number_format($circumference, 2, '.', '') ?>"
                  stroke-dashoffset="<?= number_format(-$offset, 2, '.', '') ?>"
                  transform="rotate(-90 72 72)"></circle>
          <?php $offset += $segLen; endforeach; ?>
          <text x="72" y="69" text-anchor="middle" font-size="15" font-weight="700" fill="#133320"><?= number_format($totalWater, 1, ',', ' ') ?></text>
          <text x="72" y="85" text-anchor="middle" font-size="11" fill="#424843">m³ total</text>
        </svg>
        <div class="irr-donut-legend">
          <?php foreach ($byMethod as $method):
            $name = (string)$method['methode'];
            $color = $methodColors[$name] ?? '#006c49';
          ?>
          <div class="irr-legend-row">
            <span class="irr-legend-name">
              <span class="irr-legend-dot" style="background:<?= e($color) ?>"></span>
              <?= e($name) ?>
            </span>
            <span class="irr-legend-val"><?= number_format((float)$method['total_eau'], 2, ',', ' ') ?> m³ · <?= number_format((float)$method['share_pct'], 1, ',', ' ') ?> %</span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Consommation par parcelle -->
  <div class="irr-chart-card">
    <h3>Consommation d'eau par parcelle</h3>
    <p class="irr-chart-sub">Classement des parcelles selon le volume d'eau utilisé</p>
    <?php if (!$byParcel): ?>
      <div class="irr-empty">Aucune consommation d'eau enregistrée pour le moment.</div>
    <?php else: ?>
      <div class="irr-parcel-bars">
        <?php foreach ($byParcel as $item):
          $vol = (float)$item['total_eau'];
          $pctBar = $maxParcelWater > 0 ? max(4, (int)round(($vol / $maxParcelWater) * 100)) : 0;
          $share = (float)($item['share_pct'] ?? 0);
        ?>
        <div>
          <div class="irr-parcel-row-head">
            <strong><?= e((string)$item['nom']) ?></strong>
            <span><?= number_format($vol, 2, ',', ' ') ?> m³ (<?= number_format($share, 1, ',', ' ') ?> %) · <?= (int)$item['nb_arrosages'] ?> arrosage<?= (int)$item['nb_arrosages'] > 1 ? 's' : '' ?></span>
          </div>
          <div class="irr-progress-track">
            <div class="irr-progress-fill" style="width:<?= $pctBar ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
