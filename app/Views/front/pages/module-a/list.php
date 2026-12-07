<?php
$rows = $isCrop ? $crops : $parcels;
$searchLabel = $isCrop ? 'Rechercher une culture' : 'Rechercher une parcelle';
$addRoute = $urls($isCrop ? 'ajouter-culture' : 'ajouter-parcelle');
$addLabel = $isCrop ? 'Ajouter une culture' : 'Ajouter une parcelle';
$metrics = $isCrop
    ? [['potted_plant', count($crops), 'Cultures au total'], ['grid_view', count($cropsByParcel), 'Parcelles cultivées'],
        ['eco', count(array_filter($crops, static fn(array $row) => ($row['statut'] ?? 'production') === 'production')), 'En production'],
        ['square_foot', $area(array_sum(array_column($crops, 'superficie'))) . ' ha', 'Surface cultivée']]
    : [['grid_view', count($parcels), 'Parcelles actives'], ['potted_plant', count($crops), 'Cultures actives'],
        ['eco', count(array_filter($parcels, static fn(array $row) => ($row['statut'] ?? 'production') === 'production')), 'En production'],
        ['square_foot', $area(array_sum(array_column($parcels, 'superficie'))) . ' ha', 'Surface totale']];
$filters = static function () use ($icon, $searchLabel, $table): void {
    ?>
    <label class="ma-search"><?= $icon('search') ?><input type="search" placeholder="<?= e($searchLabel) ?>…" aria-label="<?= e($searchLabel) ?>" data-card-search></label>
    <label class="ma-filter"><?= $icon('filter_list') ?>
        <select aria-label="Filtrer par statut" data-card-filter>
            <option value="">Tous les statuts</option>
            <?php foreach (ParcellePresentation::STATUTS[$table] as $value => $label): ?>
                <option value="<?= e($value) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php
};
?>
<div class="ma-list-page" <?= $rows ? 'data-collection' : '' ?>>
<header class="ma-heading <?= $isCrop ? 'ma-heading--crops' : '' ?>">
    <div>
        <?php if (!$isCrop): ?><p class="ma-kicker">Mon exploitation</p><?php endif; ?>
        <h1><?= $icon($isCrop ? 'potted_plant' : 'grid_view') ?><?= e($title) ?></h1>
        <p><?= $isCrop ? 'Suivez les plantations, les récoltes et les photos de vos cultures.' : 'Retrouvez les surfaces, les cartes et les cultures de vos parcelles.' ?></p>
    </div>
    <div class="ma-heading-actions">
        <?php if ($isCrop && $rows) { $filters(); } ?>
        <a class="ma-btn ma-btn--primary" href="<?= e($addRoute) ?>"><?= $icon('add') ?><?= e($addLabel) ?></a>
    </div>
</header>

<div class="ma-metrics">
    <?php foreach ($metrics as [$glyph, $value, $label]): ?>
        <div class="ma-metric"><?= $icon($glyph) ?><div><strong><?= e((string) $value) ?></strong><span><?= e($label) ?></span></div></div>
    <?php endforeach; ?>
</div>

<input type="hidden" name="csrf" value="<?= e($token) ?>">
<?php if (!$rows): ?>
    <section class="ma-empty">
        <span class="ma-empty-icon"><?= $icon($isCrop ? 'potted_plant' : 'grid_view') ?></span>
        <h2><?= $isCrop ? 'Aucune culture enregistrée' : 'Aucune parcelle enregistrée' ?></h2>
        <p><?= $isCrop && !$parcels ? 'Ajoutez d’abord une parcelle active pour y rattacher vos cultures.' : 'Ajoutez votre premier enregistrement pour commencer le suivi.' ?></p>
        <a href="<?= e($isCrop && !$parcels ? $urls('ajouter-parcelle', ['retour' => 'culture']) : $addRoute) ?>" class="ma-btn ma-btn--primary"><?= $icon('add') ?><?= e($isCrop && !$parcels ? 'Ajouter une parcelle' : $addLabel) ?></a>
    </section>
<?php else: ?>
    <section class="ma-collection" aria-label="<?= e($title) ?>">
        <div class="<?= $isCrop ? 'ma-sr' : 'ma-tools' ?>">
            <?php if (!$isCrop) { $filters(); } ?>
            <p data-card-count aria-live="polite"><?= count($rows) ?> résultat<?= count($rows) === 1 ? '' : 's' ?></p>
        </div>
        <div class="ma-cards <?= $isCrop ? 'ma-cards--crops' : '' ?>">
            <?php foreach ($rows as $position => $row):
                $rowId = (int) $row['id'];
                $details = $urls($listPage, ['id' => $rowId]);
                $location = $isCrop ? $row['parcelle'] : $row['localisation'];
                $searchable = $row['nom'] . ' ' . $location . ' ' . ($row['variete'] ?? '') . ' ' . ($row['sol'] ?? '');
                ?>
                <article class="ma-card" data-card data-status="<?= e($row['statut'] ?? 'production') ?>" data-search="<?= e($searchable) ?>">
                    <a class="ma-card-image" href="<?= e($details) ?>" aria-label="<?= e('Voir ' . $row['nom']) ?>">
                        <img src="<?= e($image($row, $isCrop ? 'culture' : 'photo')) ?>" alt="" loading="<?= $isCrop && $position < 5 ? 'eager' : 'lazy' ?>" width="480" height="260">
                        <?= $status($row['statut'] ?? null, $table) ?>
                    </a>
                    <div class="ma-card-body">
                        <h2><a href="<?= e($details) ?>"><?= e($row['nom']) ?></a></h2>
                        <dl class="ma-card-facts">
                            <div><?= $icon($isCrop ? 'grid_view' : 'location_on') ?><dt><?= $isCrop ? 'Parcelle' : 'Localisation' ?></dt><dd><?php if ($isCrop && isset($parcelsById[$row['parcelle_id']])): ?><a href="<?= e($urls('parcelles', ['id' => $row['parcelle_id']])) ?>"><?= e($location) ?></a><?php else: ?><?= e($location) ?><?php endif; ?></dd></div>
                            <div><?= $icon('square_foot') ?><dt>Surface</dt><dd><?= $area($row['superficie']) ?> ha</dd></div>
                            <?php if ($isCrop): ?>
                                <div><?= $icon('calendar_today') ?><dt>Plantation</dt><dd><?= $date($row['plantation']) ?></dd></div>
                                <div><?= $icon('event_available') ?><dt>Récolte prévue</dt><dd><?= $date($row['recolte'] ?? null) ?></dd></div>
                            <?php else: ?>
                                <div><?= $icon('potted_plant') ?><dt>Cultures actives</dt><dd><?= count($cropsByParcel[$rowId] ?? []) ?></dd></div>
                                <div><?= $icon('map') ?><dt>Carte</dt><dd><?= !empty($row['carte']) ? 'Disponible' : 'À ajouter' ?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <div class="ma-card-actions">
                            <a class="ma-btn ma-btn--light" href="<?= e($details) ?>"><?= $icon('visibility') ?> Détails</a>
                            <a class="ma-btn ma-btn--outline" href="<?= e($urls($listPage, ['modifier' => $rowId])) ?>"><?= $icon('edit') ?> Modifier</a>
                            <?php $recordActions($row, $table); ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="ma-empty ma-empty--compact" data-no-results hidden>Aucun résultat pour cette recherche.</p>
    </section>
<?php endif; ?>
</div>
