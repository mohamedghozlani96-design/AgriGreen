<header class="ma-heading">
    <div><p class="ma-kicker">Mon exploitation</p><h1><?= $icon($page === 'statistiques' ? 'bar_chart' : 'inventory_2') ?><?= e($title) ?></h1>
        <p><?= $page === 'statistiques' ? 'Consultez les superficies actives de votre exploitation.' : 'Retrouvez les parcelles et cultures que vous avez archivées.' ?></p></div>
</header>
<input type="hidden" name="csrf" value="<?= e($token) ?>">
<?php if ($page === 'statistiques'): ?>
    <div class="ma-metrics">
        <div class="ma-metric"><?= $icon('grid_view') ?><div><strong><?= count($parcels) ?></strong><span>Parcelles actives</span></div></div>
        <div class="ma-metric"><?= $icon('potted_plant') ?><div><strong><?= count($crops) ?></strong><span>Cultures actives</span></div></div>
        <div class="ma-metric"><?= $icon('square_foot') ?><div><strong><?= $area(array_sum(array_column($parcels, 'superficie'))) ?> ha</strong><span>Surface totale</span></div></div>
        <div class="ma-metric"><?= $icon('eco') ?><div><strong><?= $area(array_sum(array_column($crops, 'superficie'))) ?> ha</strong><span>Surface cultivée</span></div></div>
    </div>
    <section class="ma-panel"><h2><?= $icon('bar_chart') ?> Occupation des parcelles</h2>
        <?php if (!$parcels): ?><p class="ma-muted">Aucune parcelle à mesurer.</p><?php endif; ?>
        <div class="ma-bars">
            <?php foreach ($parcels as $row):
                $used = $occupied[$row['id']] ?? 0;
                $percent = min(100, (int) round($used / (float) $row['superficie'] * 100)); ?>
                <div><a href="<?= e($urls('parcelles', ['id' => $row['id']])) ?>"><?= e($row['nom']) ?></a>
                    <progress max="100" value="<?= $percent ?>" aria-label="<?= e('Surface cultivée de ' . $row['nom']) ?>"></progress>
                    <strong><?= $percent ?> %</strong></div>
            <?php endforeach; ?>
        </div>
    </section>
<?php else: ?>
    <?php foreach (['parcelles' => $parcels, 'cultures' => $crops] as $entity => $rows): ?>
        <section class="ma-panel ma-archive-section">
            <h2><?= $icon($entity === 'parcelles' ? 'grid_view' : 'potted_plant') ?><?= $entity === 'parcelles' ? 'Parcelles archivées' : 'Cultures archivées' ?></h2>
            <?php if (!$rows): ?><p class="ma-muted">Aucun élément archivé.</p><?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <div class="ma-archive-row"><div><strong><?= e($row['nom']) ?></strong>
                    <small><?= e($row['localisation'] ?? $row['parcelle']) ?> · <?= $area($row['superficie']) ?> ha</small></div>
                    <?php $recordActions($row, $entity, true); ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
