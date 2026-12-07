<?php
/** Administration Irrigation — design harmonisé avec l'espace AgriGreen. */
$parcels = $context['data']['parcels'];
$plans = $context['data']['plans'];
$arrosages = $context['data']['arrosages'];
$kpis = $context['data']['kpis'];
$filters = $context['data']['filters'];
$csrf = $context['csrf'];
$today = date('Y-m-d');

$baseExportParams = ['page' => 'admin-irrigation'];
foreach (['parcelle_id', 'plan_id', 'date_debut', 'date_fin'] as $key) {
    if (!empty($filters[$key])) {
        $baseExportParams[$key] = (string)$filters[$key];
    }
}
$xlsxUrl = 'index.php?' . http_build_query(array_merge($baseExportParams, ['export' => 'xlsx']));
$csvUrl = 'index.php?' . http_build_query(array_merge($baseExportParams, ['export' => 'csv']));
$hasFilters = !empty($filters['parcelle_id']) || !empty($filters['plan_id']) || !empty($filters['date_debut']) || !empty($filters['date_fin']);

$parcelOptions = static function (int $selected = 0, ?int $ownerId = null) use ($parcels): void {
    foreach ($parcels as $p) {
        if ($ownerId !== null && (int)$p['proprietaire_id'] !== $ownerId) {
            continue;
        }
        echo '<option value="' . (int)$p['id'] . '" ' . ((int)$p['id'] === $selected ? 'selected' : '') . '>';
        echo '#' . (int)$p['id'] . ' — ' . e((string)$p['nom']) . ' (' . e((string)$p['proprietaire']) . ')</option>';
    }
};
?>
<div class="irr-page">
  <section class="hero irr-hero">
    <p class="space-kicker"><span aria-hidden="true"></span> Administration › Irrigation</p>
    <h1>Gestion des plans d'irrigation et arrosages</h1>
    <p>Supervisez les programmes d'irrigation de l'ensemble des agriculteurs, suivez les statistiques de consommation d'eau et exportez vos rapports Excel.</p>
    <div class="irr-hero-actions">
      <a class="primary-btn" href="#bo-ajouter-arrosage">Enregistrer un arrosage</a>
      <a class="outline-btn" href="#statistiques-irrigation">Statistiques globales</a>
      <a class="outline-btn" href="<?= e($xlsxUrl) ?>">Exporter en Excel (.xlsx)</a>
    </div>
  </section>

  <?php if ($context['error']): ?>
    <section class="irr-alert irr-alert--error" role="alert"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if ($context['notice']): ?>
    <section class="irr-alert irr-alert--notice" role="status"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <?php
  $statsHeading = 'Statistiques globales d\'irrigation';
  require __DIR__ . '/../../partials/irrigation-stats.php';
  ?>

  <!-- Formulaires de création côte à côte (BO) -->
  <div class="irr-forms-grid">
    <section class="sheet irr-sheet" id="bo-ajouter-plan">
      <div class="irr-section-head">
        <div>
          <h2>Créer un plan d'irrigation</h2>
          <p>Rattachez un plan d'irrigation à une parcelle active d'un agriculteur.</p>
        </div>
      </div>
      <?php if (!$parcels): ?>
        <div class="irr-empty">Aucune parcelle active disponible. Créez d'abord une parcelle dans <a href="<?= e(route('admin-exploitations')) ?>">Parcelles &amp; Cultures</a>.</div>
      <?php else: ?>
      <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-validation-kind="irrigation-plan">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="create">
        <div class="irr-form-grid">
          <label class="form-control irr-span-2">
            <span>Parcelle (et agriculteur)</span>
            <select name="parcelle_id" required>
              <option value="">Choisir une parcelle active</option>
              <?php $parcelOptions(); ?>
            </select>
          </label>
          <label class="form-control irr-span-2">
            <span>Nom du plan</span>
            <input name="nom" maxlength="100" required placeholder="Ex. Aspersion Verger Nord">
          </label>
          <label class="form-control">
            <span>Méthode</span>
            <select name="methode" required>
              <?php foreach (IrrigationRules::METHODES as $methode): ?>
                <option value="<?= e($methode) ?>"><?= e($methode) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control">
            <span>Fréquence (jours)</span>
            <input type="number" name="frequence" min="1" max="365" step="1" value="3" required>
          </label>
          <label class="form-control irr-span-2">
            <span>Statut</span>
            <select name="statut" required>
              <?php foreach (IrrigationRules::STATUTS as $statut): ?>
                <option value="<?= e($statut) ?>"><?= e($statut) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <div class="irr-form-actions">
          <button type="submit" class="primary-btn">Créer le plan</button>
        </div>
      </form>
      <?php endif; ?>
    </section>

    <section class="sheet irr-sheet" id="bo-ajouter-arrosage">
      <div class="irr-section-head">
        <div>
          <h2>Enregistrer un arrosage</h2>
          <p>Ajoutez une séance d'arrosage sur un plan actif.</p>
        </div>
      </div>
      <?php if (!$plans): ?>
        <div class="irr-empty">Créez d'abord un plan d'irrigation actif.</div>
      <?php else: ?>
      <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-validation-kind="arrosage" data-today="<?= e($today) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="child_create">
        <div class="irr-form-grid">
          <label class="form-control irr-span-2">
            <span>Plan d'irrigation</span>
            <select name="plan_id" required>
              <option value="">Choisir un plan actif</option>
              <?php foreach ($plans as $plan): ?>
                <option value="<?= (int)$plan['id'] ?>" data-statut="<?= e((string)$plan['statut']) ?>">
                  #<?= (int)$plan['id'] ?> — <?= e((string)$plan['nom']) ?> · <?= e((string)$plan['parcelle_nom']) ?> (<?= e((string)$plan['proprietaire']) ?>, <?= e((string)$plan['statut']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control irr-span-2">
            <span>Date d'arrosage</span>
            <input type="date" name="date_arrosage" max="<?= e($today) ?>" value="<?= e($today) ?>" required>
          </label>
          <label class="form-control">
            <span>Quantité d'eau (m³)</span>
            <input type="number" name="quantite_eau" min="0.01" max="999999999.99" step="0.01" required placeholder="Ex. 15.00">
          </label>
          <label class="form-control">
            <span>Durée (minutes)</span>
            <input type="number" name="duree_minutes" min="1" max="100000" step="1" required placeholder="Ex. 40">
          </label>
        </div>
        <div class="irr-form-actions">
          <button class="primary-btn" type="submit">Enregistrer l'arrosage</button>
        </div>
      </form>
      <?php endif; ?>
    </section>
  </div>

  <!-- Cartes Plans d'irrigation (BO) -->
  <section class="sheet irr-sheet">
    <div class="irr-section-head">
      <div>
        <h2>Plans d'irrigation</h2>
        <p>Ensemble des plans enregistrés sur la plateforme avec leur suivi d'arrosage.</p>
      </div>
      <span class="irr-count-pill"><?= count($plans) ?> plan<?= count($plans) > 1 ? 's' : '' ?></span>
    </div>

    <?php if (!$plans): ?>
      <div class="irr-empty">Aucun plan d'irrigation enregistré.</div>
    <?php else: ?>
    <div class="irr-plans-grid">
      <?php foreach ($plans as $plan):
        $suivi = $plan['suivi'];
        $statusClass = $plan['statut'] === 'Actif' ? 'irr-badge--active' : 'irr-badge--inactive';
        $suiviClass = 'irr-badge--' . (string)$suivi['code'];
      ?>
      <article class="irr-plan-card">
        <div class="irr-plan-top">
          <h3 class="irr-plan-title">
            <span class="irr-plan-id">#<?= (int)$plan['id'] ?></span>
            <?= e((string)$plan['nom']) ?>
          </h3>
          <div class="irr-plan-badges">
            <span class="irr-badge <?= $statusClass ?>"><?= e((string)$plan['statut']) ?></span>
          </div>
        </div>

        <div class="irr-plan-badges">
          <span class="irr-badge <?= e($suiviClass) ?>"><?= e((string)$suivi['label']) ?></span>
        </div>

        <dl class="irr-plan-facts">
          <div>
            <dt>Agriculteur</dt>
            <dd><?= e((string)$plan['proprietaire']) ?></dd>
          </div>
          <div>
            <dt>Parcelle</dt>
            <dd><?= e((string)$plan['parcelle_nom']) ?></dd>
          </div>
          <div>
            <dt>Méthode &amp; fréquence</dt>
            <dd><?= e((string)$plan['methode']) ?> · <?= (int)$plan['frequence'] ?> j</dd>
          </div>
          <div>
            <dt>Volume cumulé</dt>
            <dd><?= number_format((float)$plan['total_eau'], 2, ',', ' ') ?> m³ · <?= (int)$plan['nb_arrosages'] ?> arrosage<?= (int)$plan['nb_arrosages'] > 1 ? 's' : '' ?></dd>
          </div>
        </dl>

        <details>
          <summary class="irr-edit-toggle">Modifier ou supprimer ce plan ⌄</summary>
          <div class="irr-drawer-body">
            <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-validation-kind="irrigation-plan">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
              <div class="irr-form-grid">
                <label class="form-control irr-span-2">
                  <span>Parcelle active du même propriétaire</span>
                  <select name="parcelle_id" required><?php $parcelOptions((int)$plan['parcelle_id'], (int)$plan['user_id']); ?></select>
                </label>
                <label class="form-control irr-span-2">
                  <span>Nom du plan</span>
                  <input name="nom" maxlength="100" value="<?= e((string)$plan['nom']) ?>" required>
                </label>
                <label class="form-control">
                  <span>Méthode</span>
                  <select name="methode" required>
                    <?php foreach (IrrigationRules::METHODES as $methode): ?>
                      <option value="<?= e($methode) ?>" <?= $plan['methode'] === $methode ? 'selected' : '' ?>><?= e($methode) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="form-control">
                  <span>Fréquence (jours)</span>
                  <input type="number" name="frequence" min="1" max="365" step="1" value="<?= (int)$plan['frequence'] ?>" required>
                </label>
                <label class="form-control irr-span-2">
                  <span>Statut</span>
                  <select name="statut" required>
                    <?php foreach (IrrigationRules::STATUTS as $statut): ?>
                      <option value="<?= e($statut) ?>" <?= $plan['statut'] === $statut ? 'selected' : '' ?>><?= e($statut) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              </div>
              <div class="irr-drawer-footer">
                <button class="primary-btn" type="submit">Modifier le plan</button>
              </div>
            </form>
            <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-confirm-delete style="margin-top:10px">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$plan['id'] ?>">
              <button class="danger-btn" type="submit">Supprimer le plan</button>
            </form>
          </div>
        </details>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>

  <!-- Historique global des arrosages (BO) -->
  <section class="sheet irr-sheet" id="bo-historique-arrosages">
    <div class="irr-section-head">
      <div>
        <h2>Historique global des arrosages</h2>
        <p>Filtrez les séances par parcelle, plan ou période et exportez le rapport global en Excel.</p>
      </div>
      <span class="irr-count-pill"><?= count($arrosages) ?> enregistrement<?= count($arrosages) > 1 ? 's' : '' ?></span>
    </div>

    <form method="get" action="index.php" class="irr-filter-bar">
      <input type="hidden" name="page" value="admin-irrigation">
      <div class="irr-filter-grid">
        <label class="form-control">
          <span>Parcelle</span>
          <select name="parcelle_id">
            <option value="">Toutes les parcelles</option>
            <?php foreach ($parcels as $p): ?>
              <option value="<?= (int)$p['id'] ?>" <?= (int)($filters['parcelle_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                <?= e((string)$p['nom']) ?> (<?= e((string)$p['proprietaire']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Plan d'irrigation</span>
          <select name="plan_id">
            <option value="">Tous les plans</option>
            <?php foreach ($plans as $plan): ?>
              <option value="<?= (int)$plan['id'] ?>" <?= (int)($filters['plan_id'] ?? 0) === (int)$plan['id'] ? 'selected' : '' ?>>
                <?= e((string)$plan['nom']) ?> (<?= e((string)$plan['proprietaire']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Date début</span>
          <input type="date" name="date_debut" value="<?= e((string)($filters['date_debut'] ?? '')) ?>">
        </label>
        <label class="form-control">
          <span>Date fin</span>
          <input type="date" name="date_fin" value="<?= e((string)($filters['date_fin'] ?? '')) ?>">
        </label>
      </div>
      <div class="irr-filter-actions">
        <div class="irr-btn-group">
          <button class="primary-btn" type="submit">Filtrer</button>
          <?php if ($hasFilters): ?>
            <a class="outline-btn" href="<?= e(route('admin-irrigation')) ?>">Réinitialiser</a>
          <?php endif; ?>
        </div>
        <div class="irr-btn-group">
          <a class="outline-btn" href="<?= e($xlsxUrl) ?>">Exporter en Excel (.xlsx)</a>
          <a class="ghost-btn" href="<?= e($csvUrl) ?>">Exporter en CSV</a>
        </div>
      </div>
    </form>

    <?php if (!$arrosages): ?>
      <div class="irr-empty">Aucun arrosage enregistré.</div>
    <?php else: ?>
    <div class="irr-history-list">
      <?php foreach ($arrosages as $row):
        $flow = ((float)$row['quantite_eau']) / max(1, (int)$row['duree_minutes']);
      ?>
      <details class="irr-history-item">
        <summary class="irr-history-summary">
          <div class="irr-history-main">
            <span class="irr-date-chip"><?= e((string)$row['date_arrosage']) ?></span>
            <div>
              <span class="irr-history-title">#<?= (int)$row['id'] ?> — <?= e((string)$row['plan_nom']) ?></span>
              <div class="irr-history-meta"><?= e((string)$row['parcelle_nom']) ?> · <?= e((string)$row['proprietaire']) ?> · <?= e((string)$row['methode']) ?></div>
            </div>
          </div>
          <div class="irr-history-metrics">
            <span class="irr-water-pill"><?= number_format((float)$row['quantite_eau'], 2, ',', ' ') ?> m³</span>
            <span class="irr-history-meta"><?= (int)$row['duree_minutes'] ?> min · <?= number_format($flow, 2, ',', ' ') ?> m³/min</span>
            <span class="irr-edit-toggle">Modifier ⌄</span>
          </div>
        </summary>
        <div class="irr-drawer-body">
          <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-validation-kind="arrosage" data-today="<?= e($today) ?>" data-original-plan-id="<?= (int)$row['plan_id'] ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="child_update">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <div class="irr-form-grid">
              <label class="form-control">
                <span>Plan du même propriétaire</span>
                <select name="plan_id" required>
                  <?php foreach ($plans as $plan):
                    if ((int)$plan['user_id'] !== (int)$row['user_id']) continue;
                  ?>
                    <option value="<?= (int)$plan['id'] ?>" data-statut="<?= e((string)$plan['statut']) ?>" <?= (int)$row['plan_id'] === (int)$plan['id'] ? 'selected' : '' ?>>
                      <?= e((string)$plan['nom']) ?> — <?= e((string)$plan['parcelle_nom']) ?> (<?= e((string)$plan['statut']) ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="form-control">
                <span>Date d'arrosage</span>
                <input type="date" name="date_arrosage" max="<?= e($today) ?>" value="<?= e((string)$row['date_arrosage']) ?>" required>
              </label>
              <label class="form-control">
                <span>Quantité d'eau (m³)</span>
                <input type="number" name="quantite_eau" value="<?= e((string)$row['quantite_eau']) ?>" step="0.01" min="0.01" max="999999999.99" required>
              </label>
              <label class="form-control">
                <span>Durée (minutes)</span>
                <input type="number" name="duree_minutes" value="<?= (int)$row['duree_minutes'] ?>" min="1" max="100000" step="1" required>
              </label>
            </div>
            <div class="irr-drawer-footer">
              <button class="primary-btn" type="submit">Modifier l'arrosage</button>
            </div>
          </form>
          <form method="post" action="<?= e(route('admin-irrigation')) ?>" data-confirm-delete style="margin-top:10px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="child_delete">
            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
            <button class="danger-btn" type="submit">Supprimer l'arrosage</button>
          </form>
        </div>
      </details>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
</div>
