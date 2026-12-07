<?php
/** Back Office — Tableau de bord statistique des dépenses + budget mensuel intelligent. */
$d = $context['data'];
$k = $d['kpis'];
$status = $d['status'];
$budget = $d['budget'];
$cmp = $d['comparison'];
$csrf = $context['csrf'];
$money = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';
$link = static fn(array $params): string => e(route('admin-budget') . '&' . http_build_query($params, '', '&'));
$input = $d['form_input'] ?? [
    'montant' => $budget ? number_format((float)$budget['montant'], 2, '.', '') : '',
    'seuil_alerte' => $budget ? number_format((float)$budget['seuil_alerte'], 2, '.', '') : BudgetRules::DEFAULT_ALERT,
    'seuil_critique' => $budget ? number_format((float)$budget['seuil_critique'], 2, '.', '') : BudgetRules::DEFAULT_CRITICAL,
];
$alertPct = (float)($budget['seuil_alerte'] ?? BudgetRules::DEFAULT_ALERT);
$criticalPct = (float)($budget['seuil_critique'] ?? BudgetRules::DEFAULT_CRITICAL);
$icons = ['none' => 'ℹ️', 'normal' => '✅', 'warning' => '⚠️', 'critical' => '🚨', 'exceeded' => '⛔'];
$barWidth = $status['budget'] ? min(100, max(0, $status['percent'])) : 0;
$trendText = match ($cmp['trend']) { 'up' => '▲ En hausse', 'down' => '▼ En baisse', default => '● Stable' };
?>
<div class="bd-page">
  <section class="hero">
    <div class="eyebrow">Administration › Dépenses</div>
    <h1>Budget &amp; statistiques des dépenses</h1>
    <p>Suivez en temps réel les dépenses de l'ensemble des agriculteurs, définissez le budget mensuel et soyez alerté avant de le dépasser.</p>
  </section>

  <?php if ($context['error']): ?><section class="bd-alert bd-alert--error" role="alert"><?= e($context['error']) ?></section><?php endif; ?>
  <?php if ($context['notice']): ?><section class="bd-alert bd-alert--ok" role="status"><?= e($context['notice']) ?></section><?php endif; ?>

  <!-- Sélecteur de période -->
  <section class="sheet bd-period" aria-label="Choix du mois">
    <a class="outline-btn" href="<?= $link($d['prev']) ?>" aria-label="Mois précédent">‹ Précédent</a>
    <form class="bd-period-form" method="get" action="index.php">
      <input type="hidden" name="page" value="admin-budget">
      <?php if ($d['scope'] === 'total'): ?><input type="hidden" name="portee" value="total"><?php endif; ?>
      <label><span class="bd-sr">Mois</span>
        <select name="mois" aria-label="Mois">
          <?php foreach (BudgetRules::MONTHS as $num => $name): ?>
            <option value="<?= $num ?>" <?= $num === $d['month'] ? 'selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select></label>
      <label><span class="bd-sr">Année</span>
        <input type="number" name="annee" min="<?= (int)$d['minYear'] ?>" max="<?= (int)$d['maxYear'] ?>" value="<?= (int)$d['year'] ?>" aria-label="Année"></label>
      <button class="primary-btn" type="submit">Afficher</button>
    </form>
    <a class="outline-btn" href="<?= $link($d['next']) ?>" aria-label="Mois suivant">Suivant ›</a>
  </section>

  <!-- Indicateurs statistiques -->
  <section aria-label="Indicateurs">
    <div class="bd-kpis">
      <article class="bd-kpi"><span class="bd-kpi-label">Total des dépenses</span><strong><?= e($money($k['total'])) ?></strong><small>Toutes périodes confondues</small></article>
      <article class="bd-kpi"><span class="bd-kpi-label">Dépenses — <?= e($d['monthLabel']) ?></span><strong><?= e($money($k['month_total'])) ?></strong><small><?= (int)$k['month_count'] ?> dépense(s) ce mois</small></article>
      <article class="bd-kpi"><span class="bd-kpi-label">Moyenne mensuelle</span><strong><?= e($money($k['average'])) ?></strong><small>Sur <?= (int)$k['active_months'] ?> mois avec dépenses</small></article>
      <article class="bd-kpi"><span class="bd-kpi-label">Dépenses enregistrées</span><strong><?= (int)$k['count'] ?></strong><small>Nombre total</small></article>
      <article class="bd-kpi bd-kpi--wide">
        <span class="bd-kpi-label">Catégorie la plus coûteuse</span>
        <?php if ($k['top_category']): ?>
          <strong><?= e($k['top_category']['label']) ?></strong><small><?= e($money((float)$k['top_category']['total'])) ?> au total</small>
        <?php else: ?><strong>—</strong><small>Aucune dépense enregistrée</small><?php endif; ?>
      </article>
      <article class="bd-kpi bd-kpi--wide bd-kpi--<?= e($cmp['trend']) ?>">
        <span class="bd-kpi-label">Comparaison avec <?= e($d['previousLabel']) ?></span>
        <strong><?= e($trendText) ?><?= $cmp['percent'] !== null ? ' · ' . e(number_format(abs($cmp['percent']), 1, ',', ' ')) . ' %' : '' ?></strong>
        <small><?= e($money($cmp['current'])) ?> contre <?= e($money($cmp['previous'])) ?>
          (<?= $cmp['delta'] > 0 ? '+' : '' ?><?= e($money($cmp['delta'])) ?>)<?= $cmp['percent'] === null && $cmp['current'] > 0 ? ' · mois précédent sans dépense' : '' ?></small>
      </article>
    </div>
  </section>

  <!-- Budget du mois : statut + formulaire -->
  <div class="bd-budget-grid">
    <section class="sheet bd-status bd-status--<?= e($status['level']) ?>" aria-live="polite" id="budget-statut">
      <div class="bd-status-head">
        <span class="bd-status-icon" aria-hidden="true"><?= $icons[$status['level']] ?></span>
        <div>
          <h2 class="section-title">Budget de <?= e($d['monthLabel']) ?></h2>
          <p class="bd-status-label"><strong><?= e($status['label']) ?></strong> — <?= e($status['message']) ?></p>
        </div>
      </div>
      <?php if ($status['budget'] !== null): ?>
        <div class="bd-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
             aria-valuenow="<?= e((string)min(100, $status['percent'])) ?>" aria-label="Budget consommé">
          <div class="bd-progress-fill" style="width: <?= e(number_format($barWidth, 1, '.', '')) ?>%"></div>
          <span class="bd-mark" style="left: <?= e(number_format($alertPct, 2, '.', '')) ?>%" title="Seuil d'alerte"></span>
          <span class="bd-mark bd-mark--critical" style="left: <?= e(number_format($criticalPct, 2, '.', '')) ?>%" title="Seuil critique"></span>
        </div>
        <div class="bd-stats">
          <div><span>Budget</span><strong><?= e($money($status['budget'])) ?></strong></div>
          <div><span>Dépensé</span><strong><?= e($money($status['spent'])) ?></strong></div>
          <div><span><?= $status['level'] === 'exceeded' ? 'Dépassement' : 'Restant' ?></span>
            <strong><?= e($money($status['level'] === 'exceeded' ? $status['over'] : $status['remaining'])) ?></strong></div>
          <div><span>Consommé</span><strong><?= e(number_format($status['percent'], 1, ',', ' ')) ?> %</strong></div>
        </div>
        <p class="bd-note">Seuils : alerte à <?= e(rtrim(rtrim(number_format($alertPct, 2, ',', ''), '0'), ',')) ?> %, critique à <?= e(rtrim(rtrim(number_format($criticalPct, 2, ',', ''), '0'), ',')) ?> %. Le calcul est refait à chaque affichage à partir des dépenses enregistrées.</p>
      <?php else: ?>
        <p class="bd-empty">Aucun budget défini pour ce mois. Dépenses actuelles : <strong><?= e($money($status['spent'])) ?></strong>. Utilisez le formulaire pour fixer un budget.</p>
      <?php endif; ?>
    </section>

    <section class="sheet bd-form-card" id="budget-formulaire">
      <h2 class="section-title"><?= $budget ? 'Modifier le budget' : 'Définir le budget' ?></h2>
      <form method="post" action="<?= e(route('admin-budget')) ?>" data-budget-form data-validation-kind="budget" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_budget">
        <div class="form-grid">
          <label class="form-control"><span>Mois</span>
            <select name="mois" required>
              <?php foreach (BudgetRules::MONTHS as $num => $name): ?>
                <option value="<?= $num ?>" <?= $num === $d['month'] ? 'selected' : '' ?>><?= e($name) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control"><span>Année</span>
            <input type="number" name="annee" min="<?= (int)$d['minYear'] ?>" max="<?= (int)$d['maxYear'] ?>" value="<?= (int)$d['year'] ?>" required>
          </label>
          <label class="form-control"><span>Budget mensuel (DT)</span>
            <input name="montant" inputmode="decimal" maxlength="13" placeholder="ex. 5000" value="<?= e($input['montant']) ?>" required>
          </label>
          <label class="form-control"><span>Seuil d'alerte (%)</span>
            <input name="seuil_alerte" inputmode="decimal" maxlength="6" value="<?= e($input['seuil_alerte']) ?>" required>
          </label>
          <label class="form-control"><span>Seuil critique (%)</span>
            <input name="seuil_critique" inputmode="decimal" maxlength="6" value="<?= e($input['seuil_critique']) ?>" required>
          </label>
        </div>
        <p class="bd-note">Le budget doit être strictement positif. 0 &lt; alerte &lt; critique ≤ 100. Si un budget existe déjà pour le mois choisi, il est modifié.</p>
        <div class="form-foot"><button class="primary-btn" type="submit"><?= $budget ? 'Enregistrer les modifications' : 'Créer le budget' ?></button></div>
      </form>
    </section>
  </div>

  <!-- Graphiques -->
  <div class="bd-charts">
    <section class="sheet">
      <h2 class="section-title">Évolution mensuelle des dépenses</h2>
      <p class="bd-note">12 derniers mois jusqu'à <?= e($d['monthLabel']) ?>. Le trait pointillé indique le budget du mois, quand il existe.</p>
      <div class="bd-chart" id="chart-evolution" role="img" aria-label="Histogramme des dépenses mensuelles">
        <p class="bd-loading">Chargement du graphique…</p>
      </div>
    </section>
    <section class="sheet">
      <div class="bd-chart-head">
        <h2 class="section-title">Répartition par catégorie</h2>
        <div class="bd-toggle" role="group" aria-label="Période de la répartition">
          <a class="<?= $d['scope'] === 'mois' ? 'is-active' : '' ?>" href="<?= $link(['annee' => $d['year'], 'mois' => $d['month']]) ?>">Mois</a>
          <a class="<?= $d['scope'] === 'total' ? 'is-active' : '' ?>" href="<?= $link(['annee' => $d['year'], 'mois' => $d['month'], 'portee' => 'total']) ?>">Total</a>
        </div>
      </div>
      <div class="bd-chart" id="chart-categories" role="img" aria-label="Diagramme en anneau de la répartition par catégorie">
        <p class="bd-loading">Chargement du graphique…</p>
      </div>
    </section>
  </div>

  <!-- Version tableau (accessibilité / sans JavaScript) -->
  <section class="sheet">
    <h2 class="section-title">Détail par catégorie (<?= $d['scope'] === 'total' ? 'toutes périodes' : e($d['monthLabel']) ?>)</h2>
    <?php if (!$d['categories']): ?>
      <p class="bd-empty">Aucune dépense enregistrée sur cette période.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Catégorie</th><th>Montant</th><th>Part</th></tr></thead>
        <tbody>
        <?php foreach ($d['categories'] as $row): ?>
          <tr><td><?= e($row['label']) ?></td><td><?= e($money($row['total'])) ?></td><td><?= e(number_format($row['percent'], 1, ',', ' ')) ?> %</td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </section>

  <script type="application/json" id="budget-data"><?= json_encode($d['chart'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) ?></script>
</div>
