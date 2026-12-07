<?php
$values = $record ?? [];
$parcelChoice = filter_input(INPUT_GET, 'parcelle_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($isCrop && !$record && $parcelChoice && isset($parcelsById[$parcelChoice])) {
    $values['parcelle_id'] = $parcelChoice;
}
if ($context['error']) {
    $values = array_replace($values, $context['form']);
}
$value = static fn(string $key): string => e((string) ($values[$key] ?? ''));
$selectedStatus = ($values['statut'] ?? '') ?: 'production';
$selectedCrop = $values['culture_choix'] ?? ($record ? (ParcellePresentation::cropKey($record['nom'], true) ?? 'autre') : '');
$returnToCrop = !$isCrop && !$record && ($_GET['retour'] ?? '') === 'culture';
$back = $record ? $urls($listPage, ['id' => $record['id']]) : $urls($listPage);
if ($isCrop && !$record && $parcelChoice && isset($parcelsById[$parcelChoice])) {
    $back = $urls('parcelles', ['id' => $parcelChoice]);
}
if ($returnToCrop) {
    $back = $urls('ajouter-culture');
}
$action = $record ? $urls($listPage, ['modifier' => $record['id']])
    : ($isCrop ? $urls('ajouter-culture', $parcelChoice ? ['parcelle_id' => $parcelChoice] : [])
        : $urls('ajouter-parcelle', $returnToCrop ? ['retour' => 'culture'] : []));
$backLabel = $record ? 'Retour à la fiche'
    : ($isCrop ? ($parcelChoice && isset($parcelsById[$parcelChoice]) ? 'Retour à la parcelle' : 'Retour aux cultures')
        : ($returnToCrop ? 'Retour à l’ajout de culture' : 'Retour aux parcelles'));
$bytes = ParcelleImage::uploadLimit();
$limit = $bytes >= 1024 ** 2 ? floor($bytes / 1024 ** 2) . ' Mo' : max(1, floor($bytes / 1024)) . ' Ko';
$upload = static function (string $slot, string $label, string $glyph, ?string $current) use ($icon, $limit, $isCrop): void {
    ?>
    <div class="ma-upload-group" id="media-<?= e($slot) ?>">
        <h2><?= $icon($glyph) ?> <?= e($label) ?></h2>
        <label class="ma-upload" data-upload>
            <input type="file" id="ma-input-<?= e($slot) ?>" name="<?= e($slot) ?>" accept="image/jpeg,image/png,image/webp" data-image-input="<?= e($slot) ?>">
            <span class="ma-upload-symbol"><?= $icon('cloud_upload') ?></span>
            <span class="ma-upload-title">Téléverser une image</span>
            <span class="ma-muted">Déposez un fichier ou cliquez pour le choisir.</span>
            <span class="ma-upload-formats">JPG, PNG, WEBP · <?= e($limit) ?> max.</span>
            <span class="ma-file-name" data-file-name aria-live="polite"></span>
        </label>
        <?php if ($current || $slot === 'carte' || $isCrop): ?>
            <img class="ma-upload-thumb" data-image-preview="<?= e($slot) ?>" <?= $current ? 'src="' . e($current) . '"' : 'hidden' ?> alt="<?= e('Aperçu · ' . $label) ?>" width="360" height="150">
        <?php endif; ?>
        <?php if ($current): ?>
            <label class="ma-remove"><input type="checkbox" name="retirer_<?= e($slot) ?>" value="1"> Retirer cette image</label>
        <?php endif; ?>
    </div>
    <?php
};
?>
<a class="ma-back" href="<?= e($back) ?>"><?= $icon('arrow_back') ?><?= e($backLabel) ?></a>
<header class="ma-heading ma-heading--inside">
    <div><p class="ma-kicker">Mes <?= $isCrop ? 'cultures' : 'parcelles' ?></p>
        <h1><?= $icon($isCrop ? 'potted_plant' : 'add_location_alt') ?><?= e($title) ?></h1>
        <p><?= $isCrop ? 'Rattachez une culture à une parcelle et renseignez sa plantation et sa récolte.' : 'Renseignez les caractéristiques et ajoutez les images de votre parcelle.' ?></p></div>
</header>

<?php if ($isCrop && !$parcels): ?>
    <section class="ma-empty"><h2>Une parcelle active est nécessaire</h2>
        <p>Créez d’abord votre parcelle. Le formulaire de culture s’ouvrira ensuite avec cette parcelle sélectionnée.</p>
        <a class="ma-btn ma-btn--primary" href="<?= e($urls('ajouter-parcelle', ['retour' => 'culture'])) ?>"><?= $icon('add') ?> Ajouter une parcelle</a>
    </section>
<?php else: ?>
    <form method="post" enctype="multipart/form-data" action="<?= e($action) ?>" data-fiche-form>
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="action" value="<?= $record ? 'update' : 'create' ?>">
        <input type="hidden" name="presentation" value="1">
        <?php if ($record): ?><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><?php endif; ?>
        <div class="ma-form-layout">
            <section class="ma-panel ma-field-panel">
                <h2><?= $icon($isCrop ? 'potted_plant' : 'edit_note') ?><?= $isCrop ? 'Informations de la culture' : 'Informations de la parcelle' ?></h2>
                <div class="ma-fields">
                    <?php if ($isCrop): ?>
                        <label><?= $icon('location_on') ?> Parcelle <span class="ma-required" aria-hidden="true">*</span>
                            <select name="parcelle_id" required data-crop-parcel>
                                <option value="">Choisir une parcelle</option>
                                <?php foreach ($parcels as $parcel):
                                    $used = $occupied[$parcel['id']] ?? 0;
                                    $ownArea = $record && (int) $record['parcelle_id'] === (int) $parcel['id'] ? (float) $record['superficie'] : 0;
                                    $remaining = max(0, (float) $parcel['superficie'] - $used + $ownArea);
                                    $code = 'P' . str_pad((string) $parcel['id'], 3, '0', STR_PAD_LEFT);
                                    ?>
                                    <option value="<?= (int) $parcel['id'] ?>" data-available="<?= $area($remaining) ?>" <?= (string) $parcel['id'] === (string) ($values['parcelle_id'] ?? '') ? 'selected' : '' ?>><?= e($parcel['nom'] . ' (' . $code . ')') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label><?= $icon('potted_plant') ?> Culture <span class="ma-required" aria-hidden="true">*</span>
                            <select name="culture_choix" required data-crop-choice>
                                <option value="">Sélectionner une culture</option>
                                <?php foreach (ParcellePresentation::ILLUSTRATIONS as $key => [$label]): ?>
                                    <option value="<?= e($key) ?>" <?= $selectedCrop === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                                <option value="autre" <?= $selectedCrop === 'autre' ? 'selected' : '' ?>>Autre culture</option>
                            </select>
                        </label>
                        <label class="ma-wide" data-crop-custom>
                            <?= $icon('edit') ?> Nom de la culture <small>pour « Autre culture »</small>
                            <input name="nom" placeholder="Ex. Fraise" value="<?= $value('nom') ?>" maxlength="100">
                        </label>
                        <label><?= $icon('calendar_today') ?> Date de plantation <span class="ma-required" aria-hidden="true">*</span>
                            <input type="date" name="plantation" value="<?= $value('plantation') ?>" required data-crop-start>
                        </label>
                        <label><?= $icon('event_available') ?> Date prévue de récolte <?php if (!$record): ?><span class="ma-required" aria-hidden="true">*</span><?php endif; ?>
                            <input type="date" name="recolte" value="<?= $value('recolte') ?>" <?= $record ? '' : 'required' ?> data-crop-harvest>
                        </label>
                    <?php else: ?>
                        <label>Nom de la parcelle <span class="ma-required" aria-hidden="true">*</span>
                            <input name="nom" placeholder="Ex. Les Oliviers" value="<?= $value('nom') ?>" maxlength="100" required>
                        </label>
                    <?php endif; ?>
                    <label><?= $isCrop ? $icon('square_foot') . ' Surface cultivée' : 'Superficie' ?> <span class="ma-required" aria-hidden="true">*</span>
                        <span class="ma-field-unit"><input name="superficie" inputmode="decimal" placeholder="Ex. 3,50" value="<?= $value('superficie') ?>" required><span>ha</span></span>
                        <?php if ($isCrop): ?><small data-crop-available aria-live="polite"></small><?php endif; ?>
                    </label>
                    <?php if ($isCrop): ?>
                        <label><?= $icon('spa') ?> Variété <small>facultatif</small><input name="variete" placeholder="Ex. Tomate ronde" value="<?= $value('variete') ?>" maxlength="100"></label>
                    <?php else: ?>
                        <label>Localisation <span class="ma-required" aria-hidden="true">*</span><input name="localisation" placeholder="Ex. Ariana, Bizerte…" value="<?= $value('localisation') ?>" maxlength="150" required></label>
                        <label>Type de sol <small>facultatif</small><input name="sol" list="ma-soils" placeholder="Choisir ou saisir" value="<?= $value('sol') ?>" maxlength="80"></label>
                        <datalist id="ma-soils"><option>Argileux</option><option>Limoneux</option><option>Sableux</option><option>Sablo-limoneux</option><option>Argilo-calcaire</option></datalist>
                    <?php endif; ?>
                    <fieldset class="ma-wide ma-options">
                        <legend>Statut</legend>
                        <?php foreach (ParcellePresentation::STATUTS[$table] as $code => $label): ?>
                            <label class="ma-option"><input type="radio" name="statut" value="<?= e($code) ?>" <?= $selectedStatus === $code ? 'checked' : '' ?>>
                                <?= $icon($code === 'production' ? 'eco' : ($code === 'preparation' ? 'schedule' : 'inventory_2')) ?><?= e($label) ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <?php $textField = $isCrop ? 'notes' : 'description'; ?>
                    <label class="ma-wide"><?= $isCrop ? $icon('description') . ' Notes' : 'Description' ?> <small>facultatif</small>
                        <textarea name="<?= $textField ?>" maxlength="500" rows="4" placeholder="<?= $isCrop ? 'Ex. Culture sous serre, irrigation goutte à goutte…' : 'Ex. Âge des arbres, système d’irrigation, remarques…' ?>"><?= $value($textField) ?></textarea>
                    </label>
                </div>
            </section>
            <section class="ma-panel ma-uploads">
                <?php $upload('photo', $isCrop ? 'Image de la culture' : 'Image de la parcelle', 'image',
                    $record && !empty($record['photo']) ? $image($record, $isCrop ? 'culture' : 'photo') : null); ?>
                <?php if ($isCrop): ?>
                    <h2><?= $icon('collections') ?> Images de cultures</h2>
                    <fieldset class="ma-presets">
                        <legend class="ma-sr">Choisir une illustration</legend>
                        <?php foreach (ParcellePresentation::ILLUSTRATIONS as $code => [$label, $src]): ?>
                            <label><input type="radio" name="illustration" value="<?= e($code) ?>" <?= ($values['illustration'] ?? '') === $code ? 'checked' : '' ?>>
                                <span><img src="<?= e($src) ?>" alt="" width="110" height="76"><?= e($label) ?></span></label>
                        <?php endforeach; ?>
                        <button type="button" class="ma-pick-photo" data-pick-photo><?= $icon('add_photo_alternate') ?> Ajouter une image</button>
                    </fieldset>
                    <label class="ma-auto-photo"><input type="radio" name="illustration" value="" <?= empty($values['illustration']) ? 'checked' : '' ?>> Image automatique selon la culture</label>
                <?php else: ?>
                    <?php $upload('carte', 'Carte de la parcelle', 'map', $record && !empty($record['carte']) ? $image($record, 'carte') : null); ?>
                <?php endif; ?>
            </section>
            <?php if (!$isCrop): ?>
                <aside class="ma-panel ma-preview">
                    <h2><?= $icon('visibility') ?> Aperçu de la parcelle</h2>
                    <img data-image-preview="photo" src="<?= e($image($record ?? [], 'photo')) ?>" alt="Aperçu de la parcelle" width="350" height="180">
                    <dl>
                        <?php foreach ([['badge','nom','Nom'], ['square_foot','superficie','Superficie'], ['location_on','localisation','Localisation'], ['layers','sol','Type de sol'], ['eco','statut','Statut']] as [$glyph, $key, $label]): ?>
                            <div><?= $icon($glyph) ?><dt><?= e($label) ?></dt><dd data-preview-field="<?= e($key) ?>"><?= $key === 'statut' ? e(ParcellePresentation::STATUTS[$table][$selectedStatus] ?? 'En production') : ($value($key) ?: '—') ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                </aside>
            <?php endif; ?>
        </div>
        <footer class="ma-form-actions">
            <a class="ma-btn ma-btn--outline" href="<?= e($back) ?>"><?= $icon('close') ?> Annuler</a>
            <button class="ma-btn ma-btn--primary"><?= $icon($record ? 'save' : 'add') ?><?= $record ? 'Enregistrer' : ($isCrop ? 'Ajouter la culture' : e($title)) ?></button>
        </footer>
    </form>
<?php endif; ?>
