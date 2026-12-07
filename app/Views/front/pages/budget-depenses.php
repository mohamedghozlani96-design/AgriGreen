<?php
$d=$context['data']; $k=$d['kpis']; $status=$d['status']; $budget=$d['budget']; $cmp=$d['comparison'];
$money=static fn(float $v):string=>number_format($v,2,',',' ') . ' DT';
$link=static fn(array $period):string=>e(route('budget-depenses') . '&' . http_build_query($period,'','&'));
$width=$status['budget'] ? min(100,max(0,$status['percent'])) : 0;
$icons=['none'=>'ℹ️','normal'=>'✅','warning'=>'⚠️','critical'=>'🚨','exceeded'=>'⛔'];
$trend=match($cmp['trend']){'up'=>'▲ En hausse','down'=>'▼ En baisse',default=>'● Stable'};
?>
<div class="bd-page">
  <section class="hero"><div class="eyebrow">Mon espace › Dépenses</div><h1>Mon budget &amp; mes dépenses</h1>
    <p>Un suivi privé de vos dépenses, de votre budget mensuel et de leur évolution.</p></section>
  <?php if($context['error']): ?><section class="bd-alert bd-alert--error" role="alert"><?=e($context['error'])?></section><?php endif; ?>
  <?php if($context['notice']): ?><section class="bd-alert bd-alert--ok" role="status"><?=e($context['notice'])?></section><?php endif; ?>
  <section class="sheet bd-period" aria-label="Choix du mois">
    <a class="outline-btn" href="<?=$link($d['prev'])?>">‹ Précédent</a>
    <form class="bd-period-form" method="get" action="index.php"><input type="hidden" name="page" value="budget-depenses">
      <label><span class="bd-sr">Mois</span><select name="mois" aria-label="Mois"><?php foreach(BudgetRules::MONTHS as $n=>$name): ?><option value="<?=$n?>" <?=$n===$d['month']?'selected':''?>><?=e($name)?></option><?php endforeach; ?></select></label>
      <label><span class="bd-sr">Année</span><input type="number" name="annee" min="<?=$d['minYear']?>" max="<?=$d['maxYear']?>" value="<?=$d['year']?>" aria-label="Année"></label>
      <button class="primary-btn" type="submit">Afficher</button>
    </form><a class="outline-btn" href="<?=$link($d['next'])?>">Suivant ›</a>
  </section>

  <section aria-label="Mes indicateurs"><div class="bd-kpis">
    <article class="bd-kpi"><span class="bd-kpi-label">Toutes mes dépenses</span><strong><?=e($money($k['total']))?></strong><small><?=$k['count']?> dépense(s) enregistrée(s)</small></article>
    <article class="bd-kpi"><span class="bd-kpi-label">Dépenses — <?=e($d['monthLabel'])?></span><strong><?=e($money($k['month_total']))?></strong><small><?=$k['month_count']?> dépense(s) ce mois</small></article>
    <article class="bd-kpi"><span class="bd-kpi-label">Moyenne mensuelle</span><strong><?=e($money($k['average']))?></strong><small>Sur <?=$k['active_months']?> mois avec dépenses</small></article>
    <article class="bd-kpi bd-kpi--wide"><span class="bd-kpi-label">Catégorie la plus coûteuse</span><strong><?=e($k['top_category']['label']??'—')?></strong><small><?=$k['top_category']?e($money((float)$k['top_category']['total'])):'Aucune dépense enregistrée'?></small></article>
    <article class="bd-kpi bd-kpi--wide bd-kpi--<?=e($cmp['trend'])?>"><span class="bd-kpi-label">Comparaison avec <?=e($d['previousLabel'])?></span>
      <strong><?=e($trend)?><?=$cmp['percent']!==null?' · '.e(number_format(abs($cmp['percent']),1,',',' ')).' %':''?></strong>
      <small><?=e($money($cmp['current']))?> contre <?=e($money($cmp['previous']))?></small></article>
  </div></section>

  <div class="bd-budget-grid">
    <section class="sheet bd-status bd-status--<?=e($status['level'])?>" aria-live="polite">
      <div class="bd-status-head"><span class="bd-status-icon" aria-hidden="true"><?=$icons[$status['level']]?></span><div>
        <h2 class="section-title">Mon budget — <?=e($d['monthLabel'])?></h2><p class="bd-status-label"><strong><?=e($status['label'])?></strong> — <?=e($status['message'])?></p>
      </div></div>
      <?php if($budget): ?>
        <div class="bd-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?=e((string)min(100,$status['percent']))?>" aria-label="Budget consommé"><div class="bd-progress-fill" style="width:<?=e(number_format($width,1,'.',''))?>%"></div><span class="bd-mark" style="left:70%"></span><span class="bd-mark bd-mark--critical" style="left:90%"></span></div>
        <div class="bd-stats"><div><span>Budget</span><strong><?=e($money($status['budget']))?></strong></div><div><span>Dépensé</span><strong><?=e($money($status['spent']))?></strong></div><div><span><?=$status['level']==='exceeded'?'Dépassement':'Restant'?></span><strong><?=e($money($status['level']==='exceeded'?$status['over']:$status['remaining']))?></strong></div><div><span>Consommé</span><strong><?=e(number_format($status['percent'],1,',',' '))?> %</strong></div></div>
      <?php else: ?><p class="bd-empty">Aucun budget défini pour ce mois. Vos dépenses actuelles : <strong><?=e($money($status['spent']))?></strong>.</p><?php endif; ?>
      <p class="bd-note">Alerte à 70 %, critique à 90 %, dépassement au-dessus de 100 %.</p>
    </section>
    <section class="sheet bd-form-card"><h2 class="section-title"><?=$budget?'Modifier mon budget':'Définir mon budget'?></h2>
      <form method="post" action="<?=e(route('budget-depenses'))?>" data-budget-form novalidate>
        <input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="save_budget"><input type="hidden" name="seuil_alerte" value="70"><input type="hidden" name="seuil_critique" value="90">
        <div class="form-grid"><label class="form-control"><span>Mois</span><select name="mois" required><?php foreach(BudgetRules::MONTHS as $n=>$name): ?><option value="<?=$n?>" <?=$n===$d['month']?'selected':''?>><?=e($name)?></option><?php endforeach; ?></select></label>
          <label class="form-control"><span>Année</span><input type="number" name="annee" min="<?=$d['minYear']?>" max="<?=$d['maxYear']?>" value="<?=$d['year']?>" required></label>
          <label class="form-control"><span>Mon budget mensuel (DT)</span><input name="montant" inputmode="decimal" maxlength="13" placeholder="ex. 1500" value="<?=$budget?e(number_format((float)$budget['montant'],2,'.','')):''?>" required></label></div>
        <p class="bd-note">Les dépenses de votre compte uniquement sont utilisées dans ce tableau.</p><div class="form-foot"><button class="primary-btn" type="submit"><?=$budget?'Enregistrer les modifications':'Créer mon budget'?></button></div>
      </form>
    </section>
  </div>
  <div class="bd-charts">
    <section class="sheet"><h2 class="section-title">Évolution mensuelle</h2><p class="bd-note">12 derniers mois jusqu’à <?=e($d['monthLabel'])?>.</p><div class="bd-chart" id="chart-evolution" role="img" aria-label="Évolution de mes dépenses par mois"><p class="bd-loading">Chargement du graphique…</p></div></section>
    <section class="sheet"><h2 class="section-title">Répartition par catégorie</h2><div class="bd-chart" id="chart-categories" role="img" aria-label="Répartition de mes dépenses par catégorie"><p class="bd-loading">Chargement du graphique…</p></div></section>
  </div>
  <section class="sheet"><h2 class="section-title">Détail par catégorie — <?=e($d['monthLabel'])?></h2>
    <?php if(!$d['categories']): ?><p class="bd-empty">Aucune dépense sur cette période.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Catégorie</th><th>Montant</th><th>Part</th></tr></thead><tbody><?php foreach($d['categories'] as $row): ?><tr><td><?=e($row['label'])?></td><td><?=e($money($row['total']))?></td><td><?=e(number_format($row['percent'],1,',',' '))?> %</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  </section>
  <script type="application/json" id="budget-data"><?=json_encode($d['chart'],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR)?></script>
</div>
