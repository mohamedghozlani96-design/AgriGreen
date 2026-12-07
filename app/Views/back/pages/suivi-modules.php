<?php
$labels=['depenses'=>'Dépenses / catégories','irrigation'=>'Irrigation / arrosages',
'equipements'=>'Équipements / maintenances','residus'=>'Résidus / demandes'];
?>
<section class="hero"><div class="eyebrow">Administration › Suivi des modules</div><h1>Suivi de l'exploitation</h1>
<p>Vue Back Office sur les enregistrements créés en Front Office. Les relations sont établies par les jointures PDO, sans données de démonstration.</p></section>
<?php foreach ($context['data']['modules'] as $module=>$rows): ?>
<section class="sheet"><h2 class="section-title"><?=e($labels[$module]??$module)?> (<?=count($rows)?> affichés)</h2>
<?php if ($module === 'irrigation' && isset($context['data']['irrigation_kpis'])):
  $ik = $context['data']['irrigation_kpis'];
  $topParcel = $ik['top_parcel'] ?? null;
?>
<div class="kpi-grid" style="margin:12px 0 16px">
  <div class="kpi"><div><strong><?= number_format((float)$ik['total_water'], 2, ',', ' ') ?> m³</strong><span>Volume total d'eau utilisé</span></div></div>
  <div class="kpi"><div><strong><?= (int)$ik['total_arrosages'] ?></strong><span>Total d'arrosages effectués</span></div></div>
  <div class="kpi"><div><strong><?= $topParcel ? e((string)$topParcel['nom']) : 'Aucune' ?></strong><span>Parcelle la plus irriguée<?= $topParcel ? ' (' . number_format((float)$topParcel['total_eau'], 2, ',', ' ') . ' m³)' : '' ?></span></div></div>
</div>
<div class="form-foot" style="margin-bottom:14px">
  <a class="primary-btn" href="<?= e(route('admin-irrigation')) ?>">Gérer l'irrigation &amp; statistiques</a>
  <a class="outline-btn" href="index.php?page=admin-suivi-modules&amp;export=irrigation-xlsx">Exporter en Excel (.xlsx)</a>
  <a class="ghost-btn" href="index.php?page=admin-suivi-modules&amp;export=irrigation-csv">Exporter en CSV</a>
</div>
<?php endif; ?>
<?php if (!$rows): ?><p>Aucun enregistrement.</p><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Agriculteur</th><th>Information</th><th>Statut / valeur</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td>#<?=(int)$row['id']?></td><td><?=e($row['proprietaire'])?></td>
<td><?=e((string)($row['libelle']??''))?><?=isset($row['parcelle'])?' — '.e($row['parcelle']):''?></td>
<td><?=e((string)($row['montant']??$row['statut']??$row['etat']??''))?><?=isset($row['enfants'])?' · '.(int)$row['enfants'].' élément(s) liés':''?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<?php endforeach; ?>
