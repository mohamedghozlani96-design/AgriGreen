<?php
$id = (int) $record['id'];
$editUrl = $urls($listPage, ['modifier' => $id]);
$linked = $isCrop ? [] : ($cropsByParcel[$id] ?? []);
$rows = $isCrop
    ? [['grid_view', 'Parcelle', $record['parcelle']], ['square_foot', 'Surface cultivée', $area($record['superficie']) . ' ha'],
        ['calendar_today', 'Date de plantation', $date($record['plantation'])], ['event_available', 'Récolte prévue', $date($record['recolte'] ?? null)],
        ['spa', 'Variété', $record['variete'] ?? '—']]
    : [['tag', 'Code', 'P' . str_pad((string) $id, 3, '0', STR_PAD_LEFT)], ['location_on', 'Localisation', $record['localisation']],
        ['square_foot', 'Superficie', $area($record['superficie']) . ' ha'], ['layers', 'Type de sol', $record['sol'] ?? '—']];
$description = $isCrop ? ($record['notes'] ?? '') : ($record['description'] ?? '');
?>
<a class="ma-back" href="<?= $urls($listPage) ?>"><?= $icon('arrow_back') ?><?= $isCrop ? 'Retour aux cultures' : 'Retour aux parcelles' ?></a>
<header class="ma-heading ma-heading--inside">
    <div>
        <p class="ma-kicker"><?= $isCrop ? 'Fiche culture' : 'Fiche parcelle' ?></p>
        <div class="ma-title-line"><h1><?= $icon($isCrop ? 'potted_plant' : 'eco') ?><?= e($title) ?></h1><?= $status($record['statut'] ?? null, $table) ?></div>
    </div>
    <div class="ma-actions">
        <a class="ma-btn ma-btn--outline" href="<?= e($editUrl) ?>"><?= $icon('edit') ?><?= $isCrop ? 'Modifier la culture' : 'Modifier la parcelle' ?></a>
        <?php $recordActions($record, $table); ?>
    </div>
</header>
<div class="ma-detail-top">
    <div class="ma-detail-photo"><img src="<?= e($image($record, $isCrop ? 'culture' : 'photo')) ?>"
        alt="<?= empty($record['photo']) ? '' : e('Photo de ' . $record['nom']) ?>" width="640" height="320"></div>
    <section class="ma-panel ma-detail-info">
        <h2><?= $icon('info') ?><?= $isCrop ? 'Informations de la culture' : 'Informations de la parcelle' ?></h2>
        <dl class="ma-detail-facts">
            <?php foreach ($rows as [$glyph, $label, $value]): ?>
                <div><?= $icon($glyph) ?><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php if ($description): ?><div class="ma-description"><h3><?= $isCrop ? 'Notes' : 'Description' ?></h3><p><?= e($description) ?></p></div><?php endif; ?>
        <?php if ($isCrop && isset($parcelsById[$record['parcelle_id']])): ?>
            <a class="ma-text-link" href="<?= e($urls('parcelles', ['id' => $record['parcelle_id']])) ?>"><?= $icon('map') ?> Voir la parcelle</a>
        <?php endif; ?>
    </section>
</div>

<?php if (!$isCrop): ?>
    <div class="ma-detail-bottom">
        <section class="ma-panel ma-map-panel">
            <h2><?= $icon('map') ?> Carte de la parcelle</h2>
            <?php if (!empty($record['carte'])): ?>
                <div class="ma-map" data-map>
                    <div class="ma-map-scroll"><img src="<?= e($image($record, 'carte')) ?>" alt="<?= e('Carte de ' . $record['nom']) ?>" width="640" height="420"></div>
                    <div class="ma-map-controls">
                        <button type="button" data-map-zoom="in" aria-label="Agrandir la carte"><?= $icon('add') ?></button>
                        <button type="button" data-map-zoom="out" aria-label="Réduire la carte"><?= $icon('remove') ?></button>
                        <a href="<?= e($image($record, 'carte')) ?>" target="_blank" rel="noopener" aria-label="Ouvrir la carte en grand"><?= $icon('open_in_full') ?></a>
                    </div>
                </div>
            <?php else: ?>
                <div class="ma-map-empty"><?= $icon('map') ?><p>Aucune carte ajoutée</p>
                    <a class="ma-btn ma-btn--light" href="<?= e($editUrl) ?>#media-carte"><?= $icon('upload') ?> Ajouter une carte</a>
                </div>
            <?php endif; ?>
        </section>
        <section class="ma-panel ma-associated">
            <header><h2><?= $icon('potted_plant') ?> Cultures associées <span>(<?= count($linked) ?>)</span></h2>
                <a class="ma-btn ma-btn--primary" href="<?= e($urls('ajouter-culture', ['parcelle_id' => $id])) ?>"><?= $icon('add') ?> Ajouter une culture</a></header>
            <?php if ($linked): ?>
                <div class="ma-table-wrap"><table>
                    <thead><tr><th>Culture</th><th>Surface</th><th>Plantation</th><th>Récolte prévue</th><th>Statut</th></tr></thead>
                    <tbody><?php foreach ($linked as $crop): ?>
                        <tr><th scope="row"><a href="<?= e($urls('cultures', ['id' => $crop['id']])) ?>"><img src="<?= e($image($crop, 'culture')) ?>" alt="" width="36" height="36" loading="lazy"><?= e($crop['nom']) ?></a></th>
                            <td><?= $area($crop['superficie']) ?> ha</td><td><?= $date($crop['plantation']) ?></td><td><?= $date($crop['recolte'] ?? null) ?></td>
                            <td><?= $status($crop['statut'] ?? null, 'cultures') ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php else: ?><p class="ma-muted">Les cultures de cette parcelle apparaîtront ici.</p><?php endif; ?>
        </section>
    </div>
    <?php $used = $occupied[$id] ?? 0; $ratio = (float) $record['superficie'] > 0 ? (int) round($used / (float) $record['superficie'] * 100) : 0; ?>
    <div class="ma-metrics ma-metrics--detail">
        <div class="ma-metric"><?= $icon('potted_plant') ?><div><strong><?= count($linked) ?></strong><span>Cultures actives</span></div></div>
        <div class="ma-metric"><?= $icon('square_foot') ?><div><strong><?= $area($record['superficie']) ?> ha</strong><span>Surface totale</span></div></div>
        <div class="ma-metric"><?= $icon('bar_chart') ?><div><strong><?= $ratio ?> %</strong><span>Surface cultivée</span></div></div>
    </div>
<?php endif; ?>
