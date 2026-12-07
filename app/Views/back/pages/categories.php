<?php
$stats=$data['category_stats']; $filter=$data['category_filter'];
$money=static fn(float $v):string=>number_format($v,2,',',' ') . ' DT';
$query=static fn(array $params):string=>e(route('admin-categories') . '&' . http_build_query($params,'','&'));
$detail=$data['category_detail']??null;
$statusLabels=['frequent'=>'Fréquente','rare'=>'Peu utilisée','unused'=>'Inutilisée'];
?>
<div class="cat-page">
<section class="hero" data-hero="depenses"><div class="eyebrow">Administration › Dépenses</div><h1>Gestion intelligente des catégories</h1><p>Suivez l’utilisation des catégories et leurs dépenses à partir des données enregistrées.</p></section>
<?php if($context['error']): ?><section class="cat-alert" role="alert"><?=e($context['error'])?></section><?php endif; ?>
<?php if($context['notice']): ?><section class="cat-alert cat-alert--ok" role="status"><?=e($context['notice'])?></section><?php endif; ?>

<section aria-label="Statistiques des catégories"><div class="cat-kpis">
  <article><span>Catégories</span><strong><?=$stats['total_categories']?></strong></article>
  <article><span>Utilisées</span><strong><?=$stats['used_categories']?></strong></article>
  <article><span>Inutilisées</span><strong><?=$stats['unused_categories']?></strong></article>
  <article><span>Dépenses catégorisées</span><strong><?=$stats['expense_count']?></strong></article>
  <article><span>Catégorie la plus utilisée</span><strong><?=e($stats['most_used']['nom']??'—')?></strong><small><?=isset($stats['most_used'])?(int)$stats['most_used']['expense_count'].' dépenses':'Aucune dépense'?></small></article>
  <article><span>Montant le plus élevé</span><strong><?=e($stats['highest_total']['nom']??'—')?></strong><small><?=isset($stats['highest_total'])?e($money($stats['highest_total']['total_amount'])):'Aucune dépense'?></small></article>
</div></section>

<?php if($detail): ?>
<section class="sheet cat-detail" aria-labelledby="cat-detail-title">
  <div class="cat-section-head"><div><div class="eyebrow">Détails de la catégorie</div><h2 class="section-title" id="cat-detail-title"><?=e($detail['nom'])?></h2><p><?=e($detail['description']?:'Aucune description.')?></p></div><a class="outline-btn" href="<?=e(route('admin-categories'))?>">Retour aux catégories</a></div>
  <div class="cat-detail-kpis"><div><span>Dépenses</span><strong><?=$detail['expense_count']?></strong></div><div><span>Total</span><strong><?=e($money($detail['total_amount']))?></strong></div><div><span>Moyenne</span><strong><?=e($money($detail['average_amount']))?></strong></div></div>
  <h3 class="cat-chart-title">Utilisation mensuelle — 12 derniers mois</h3><div class="cat-chart" id="category-detail-evolution" role="img" aria-label="Évolution mensuelle de cette catégorie"><p class="bd-loading">Chargement…</p></div>
  <h3 class="cat-chart-title">Dépenses récentes</h3>
  <?php if(!$detail['recent_expenses']): ?><p class="cat-empty">Aucune dépense liée à cette catégorie.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date</th><th>Description</th><th>Montant</th></tr></thead><tbody><?php foreach($detail['recent_expenses'] as $expense): ?><tr><td><?=e($expense['date_depense'])?></td><td><?=e($expense['description'])?></td><td><?=e($money((float)$expense['montant']))?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php endif; ?>

<div class="cat-charts">
  <section class="sheet"><h2 class="section-title">Répartition des montants</h2><p class="cat-note">Part de chaque catégorie dans le total associé.</p><div class="cat-chart" id="category-distribution" role="img" aria-label="Diagramme de répartition des dépenses par catégorie"><p class="bd-loading">Chargement…</p></div></section>
  <section class="sheet"><h2 class="section-title">Montant dépensé par catégorie</h2><div class="cat-chart" id="category-amounts" role="img" aria-label="Montant total par catégorie"><p class="bd-loading">Chargement…</p></div></section>
  <section class="sheet"><h2 class="section-title">Classement par fréquence</h2><div class="cat-chart" id="category-ranking" role="img" aria-label="Catégories classées par nombre de dépenses"><p class="bd-loading">Chargement…</p></div></section>
  <section class="sheet"><h2 class="section-title">Catégories utilisées / inutilisées</h2><div class="cat-chart" id="category-usage" role="img" aria-label="Comparaison catégories utilisées et inutilisées"><p class="bd-loading">Chargement…</p></div></section>
</div>

<div class="cat-management-grid">
  <section class="sheet"><h2 class="section-title">Ajouter une catégorie</h2>
    <form method="post" action="<?=e(route('admin-categories'))?>" data-validation-kind="category">
      <input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="create">
      <div class="form-grid"><label class="form-control"><span>Nom</span><input name="nom" maxlength="80" required></label><label class="form-control"><span>Description</span><input name="description" maxlength="250"></label></div>
      <div class="form-foot"><button class="primary-btn" type="submit">Ajouter la catégorie</button></div>
    </form>
  </section>
  <section class="sheet"><h2 class="section-title">Rechercher et filtrer</h2>
    <form class="cat-filter" method="get" action="index.php"><input type="hidden" name="page" value="admin-categories">
      <label class="form-control"><span>Nom de catégorie</span><input name="q" value="<?=e($filter['q'])?>" maxlength="80" placeholder="Rechercher…"></label>
      <label class="form-control"><span>Usage</span><select name="usage"><option value="all" <?=$filter['usage']==='all'?'selected':''?>>Toutes</option><option value="used" <?=$filter['usage']==='used'?'selected':''?>>Utilisées</option><option value="rare" <?=$filter['usage']==='rare'?'selected':''?>>Peu utilisées</option><option value="unused" <?=$filter['usage']==='unused'?'selected':''?>>Inutilisées</option></select></label>
      <button class="primary-btn" type="submit">Appliquer</button><a class="outline-btn" href="<?=e(route('admin-categories'))?>">Effacer</a>
    </form>
  </section>
</div>

<section class="sheet"><div class="cat-section-head"><div><h2 class="section-title">Catégories et utilisation</h2><p class="cat-note">« Fréquente » correspond à 10 dépenses ou plus ; « peu utilisée » à 1–9 dépenses.</p></div><span class="cat-result-count"><?=count($data['category_records'])?> résultat(s)</span></div>
<?php if(!$data['category_records']): ?><p class="cat-empty">Aucune catégorie ne correspond à ces critères.</p><?php else: ?>
<div class="table-wrap"><table class="cat-table"><thead><tr><th>Catégorie</th><th>État</th><th>Nb. dépenses</th><th>Total</th><th>Moyenne</th><th>Part</th><th>Dernière utilisation</th><th>Actions</th></tr></thead><tbody>
<?php foreach($data['category_records'] as $r): ?>
<tr><td><strong><?=e($r['nom'])?></strong><small class="cat-description"><?=e($r['description'])?></small></td>
<td><span class="cat-badge cat-badge--<?=e($r['usage_status'])?>"><?=e($statusLabels[$r['usage_status']])?></span></td>
<td><?=$r['expense_count']?></td><td><?=e($money($r['total_amount']))?></td><td><?=e($money($r['average_amount']))?></td><td><?=e(number_format($r['share_percent'],1,',',' '))?> %</td><td><?=e($r['last_used']?:'Jamais')?></td>
<td><div class="cat-actions"><a class="outline-btn" href="<?=$query(['category_id'=>$r['id'],'q'=>$filter['q'],'usage'=>$filter['usage']])?>">Détails</a>
<details class="cat-edit"><summary class="outline-btn">Modifier</summary><form method="post" action="<?=e(route('admin-categories'))?>" data-validation-kind="category"><input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="update"><label class="form-control"><span>Nom</span><input name="nom" maxlength="80" value="<?=e($r['nom'])?>" required></label><label class="form-control"><span>Description</span><input name="description" maxlength="250" value="<?=e($r['description'])?>"></label><button class="primary-btn" type="submit">Enregistrer</button></form></details>
<?php if($r['expense_count']>0): ?><span class="cat-delete-blocked" title="Cette catégorie est encore utilisée">Suppression bloquée : <?=$r['expense_count']?> dépense(s)</span><?php else: ?><form method="post" action="<?=e(route('admin-categories'))?>" data-confirm-delete><input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="delete"><button class="danger-btn" type="submit">Supprimer</button></form><?php endif; ?>
</div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></section>

<script type="application/json" id="category-analytics-data"><?=json_encode(['categories'=>$data['category_chart'],'usage'=>$data['usage_chart'],'detail'=>$detail['evolution']??[]],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR)?></script>
</div>
