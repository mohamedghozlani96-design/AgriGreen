<?php
$module=$context['module'];$cfg=TeamModuleView::config($module);$records=$context['data']['records'];$csrf=$context['csrf'];
$parcels=$context['data']['parcels'];
$categories=$context['data']['categories'];
$renderField=function(string $name,array $def,$value='') use($parcels,$categories) {
  [$label,$type,$max]=$def;
  echo '<label class="form-control"><span>'.e($label).'</span>';
  if($name==='categorie') {
    echo '<select name="categorie" required><option value="">Choisir une catégorie</option>';
    foreach($categories as $c)echo '<option value="'.e($c['nom']).'" '.($value===$c['nom']?'selected':'').'>'.e($c['nom']).'</option>';
    echo '</select>';
  }elseif($type==='parcel') {
    echo '<select name="'.e($name).'" required><option value="">Choisir une parcelle</option>';
    foreach($parcels as $p)echo '<option value="'.(int)$p['id'].'" '.((string)$value===(string)$p['id']?'selected':'').'>'.e($p['nom']).'</option>';
    echo '</select>';
  }elseif(str_starts_with($type,'select:')){
    echo '<select name="'.e($name).'" required>';foreach(explode('|',substr($type,7)) as $option)echo '<option '.($value===$option?'selected':'').'>'.e($option).'</option>';echo '</select>';
  }else{
    $htmlType=match($type){'number','integer'=>'number','date'=>'date',default=>'text'};
    $step=$type==='number'?'0.01':($type==='integer'?'1':'');
    $min=$type==='number'?($name==='montant'?'0':'0.01'):($type==='integer'?'1':'');
    echo '<input required type="'.$htmlType.'" name="'.e($name).'" value="'.e((string)$value).'"';
    if($step!=='')echo ' step="'.$step.'" min="'.$min.'"';
    if($type==='number')echo ' max="'.(float)$max.'"';
    if($type==='integer')echo ' max="'.(int)$max.'"';
    if($type==='text')echo ' maxlength="'.(int)$max.'"';
    if($name==='categorie')echo ' list="expense-category-options"';
    echo '>';
  }
  echo '</label>';
};
?>
<section class="hero" data-hero="<?=e($module)?>"><div class="eyebrow">AgriGreen › <?=e($cfg['title'])?></div><h1><?=e($cfg['title'])?></h1><p>Données enregistrées dans MySQL, propres à votre compte.</p></section>
<?php if($context['error']): ?><section class="sheet" role="alert" style="color:#a91b1b"><?=e($context['error'])?></section><?php endif; ?>
<?php if($context['notice']): ?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif; ?>
<?php if($module==='depenses'): ?>
<?php $sum=array_sum(array_map(static fn($row)=>(float)$row['montant'],$records));
$monthly=array_sum(array_map(static fn($row)=>substr($row['date_depense'],0,7)===date('Y-m')?(float)$row['montant']:0.0,$records)); ?>
<div class="kpi-grid"><div class="kpi"><div><strong><?=number_format($sum,2,',',' ')?> DT</strong><span>Total des dépenses</span></div></div><div class="kpi"><div><strong><?=number_format($monthly,2,',',' ')?> DT</strong><span>Dépenses de ce mois</span></div></div><div class="kpi"><div><strong><?=count($records)?></strong><span>Enregistrements</span></div></div></div>
<section class="sheet"><h2 class="section-title">Analyse intelligente de mes dépenses</h2><p>Consultez vos statistiques personnelles, comparez vos mois et définissez un budget mensuel avec alertes automatiques.</p><a class="primary-btn" href="<?=e(route('budget-depenses'))?>">Ouvrir mon tableau de bord dépenses</a></section>
<datalist id="expense-category-options"><?php foreach($context['data']['categories'] as $category): ?><option value="<?=e($category['nom'])?>"></option><?php endforeach; ?></datalist>
<?php elseif($module==='irrigation'): ?>
<div class="kpi-grid"><div class="kpi"><div><strong><?=count($records)?></strong><span>Plans</span></div></div><div class="kpi"><div><strong><?=count(array_filter($records,static fn($r)=>$r['statut']==='Actif'))?></strong><span>Plans actifs</span></div></div></div>
<?php elseif($module==='equipements'): ?>
<div class="kpi-grid"><div class="kpi"><div><strong><?=count($records)?></strong><span>Équipements</span></div></div><div class="kpi"><div><strong><?=count(array_filter($records,static fn($r)=>$r['etat']==='Opérationnel'))?></strong><span>Opérationnels</span></div></div></div>
<?php endif; ?>
<section class="sheet"><h2 class="section-title">Ajouter</h2>
<form method="post" action="<?=e(route($context['page']))?>" data-team-form>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="create">
<div class="form-grid"><?php foreach($cfg['fields'] as $field=>$def)$renderField($field,$def);?></div>
<div class="form-foot"><button class="primary-btn" type="submit">Enregistrer</button></div>
</form></section>
<section class="sheet"><h2 class="section-title">Mes enregistrements (<?=count($records)?>)</h2>
<?php if(!$records): ?><p>Aucun enregistrement pour le moment.</p><?php endif; ?>
<?php foreach($records as $record): ?>
<details class="mini-item" style="margin-top:12px"><summary><strong>#<?=(int)$record['id']?> — <?=e((string)($record['nom']??$record['titre']??$record['description']??'Enregistrement'))?></strong> · Modifier / Supprimer</summary>
<form method="post" action="<?=e(route($context['page']))?>" data-team-form style="margin-top:14px">
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$record['id']?>">
<div class="form-grid"><?php foreach($cfg['fields'] as $field=>$def)$renderField($field,$def,$record[$field]??'');?></div>
<div class="form-foot"><button class="primary-btn" type="submit">Modifier</button></div>
</form>
<form method="post" action="<?=e(route($context['page']))?>" data-confirm-delete>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$record['id']?>"><button class="danger-btn" type="submit">Supprimer</button></form>
</details>
<?php endforeach; ?></section>
<?php if(in_array($module,['irrigation','equipements'],true)):
$irr=$module==='irrigation';$child=$context['data']['children']; ?>
<section class="sheet"><h2 class="section-title"><?=$irr?'Enregistrer un arrosage':'Enregistrer une maintenance'?></h2>
<?php if(!$records): ?><p>Créez d'abord <?=$irr?'un plan':'un équipement'?>.</p><?php else: ?>
<form method="post" action="<?=e(route($context['page']))?>" data-team-form>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="child_create">
<div class="form-grid">
<label class="form-control"><?=$irr?'Plan':'Équipement'?><select name="<?=$irr?'plan_id':'equipement_id'?>" required><?php foreach($records as $r): ?><option value="<?=(int)$r['id']?>"><?=e($r['nom'])?></option><?php endforeach; ?></select></label>
<label class="form-control">Date<input required type="date" name="<?=$irr?'date_arrosage':'date_maintenance'?>"></label>
<?php if($irr): ?>
<label class="form-control">Eau (m³)<input required type="number" min="0.01" step="0.01" name="quantite_eau" max="999999999.99"></label>
<label class="form-control">Durée (minutes)<input required type="number" min="1" step="1" name="duree_minutes" max="100000"></label>
<?php else: ?>
<label class="form-control">Description<input required maxlength="250" name="description"></label>
<label class="form-control">Coût (DT)<input required type="number" min="0" step="0.01" name="cout" max="999999999.99"></label>
<?php endif; ?>
</div><div class="form-foot"><button class="primary-btn">Enregistrer</button></div></form>
<?php endif; ?>
<h2 class="section-title" style="margin-top:26px">Historique</h2>
<?php if(!$child):?><p>Pas encore d'historique.</p><?php endif; ?>
<?php foreach($child as $row): ?>
<details class="mini-item" style="margin:12px 0"><summary><strong><?=e($row['parent_name'])?></strong> · <?=e($row[$irr?'date_arrosage':'date_maintenance'])?> · <?= $irr ? e($row['quantite_eau']).' m³' : e($row['description']).' · '.e($row['cout']).' DT'?> — Modifier / Supprimer</summary>
<form method="post" action="<?=e(route($context['page']))?>" data-team-form>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="child_update"><input type="hidden" name="id" value="<?=(int)$row['id']?>">
<div class="form-grid"><label class="form-control"><?=$irr?'Plan':'Équipement'?>
<select name="<?=$irr?'plan_id':'equipement_id'?>" required><?php foreach($records as $r): ?><option value="<?=(int)$r['id']?>" <?=(int)$row[$irr?'plan_id':'equipement_id']===(int)$r['id']?'selected':''?>><?=e($r['nom'])?></option><?php endforeach; ?></select></label>
<label class="form-control">Date<input type="date" name="<?=$irr?'date_arrosage':'date_maintenance'?>" value="<?=e($row[$irr?'date_arrosage':'date_maintenance'])?>" required></label>
<?php if($irr): ?>
<label class="form-control">Eau (m³)<input type="number" name="quantite_eau" value="<?=e($row['quantite_eau'])?>" step="0.01" min="0.01" max="999999999.99" required></label>
<label class="form-control">Durée (minutes)<input type="number" name="duree_minutes" value="<?=(int)$row['duree_minutes']?>" min="1" max="100000" step="1" required></label>
<?php else: ?>
<label class="form-control">Description<input name="description" maxlength="250" value="<?=e($row['description'])?>" required></label>
<label class="form-control">Coût (DT)<input type="number" name="cout" value="<?=e($row['cout'])?>" min="0" max="999999999.99" step="0.01" required></label>
<?php endif; ?></div><div class="form-foot"><button class="primary-btn">Enregistrer les modifications</button></div></form>
<form method="post" action="<?=e(route($context['page']))?>" data-confirm-delete><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="child_delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="danger-btn">Supprimer</button></form>
</details>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if($module==='residus'): ?>
<section class="sheet"><h2 class="section-title">Annonces publiques des autres agriculteurs</h2>
<?php foreach($context['data']['public'] as $r): ?>
<div class="mini-item"><strong><?=e($r['titre'])?></strong> · <?=e($r['type'])?> · <?=e($r['quantite'])?> kg · <?=e($r['localisation'])?> · <?=e($r['auteur'])?>
<?php if((int)$r['user_id']!==(int)$_SESSION['user_id']): ?>
<form method="post" action="<?=e(route($context['page']))?>" data-team-form>
<input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="request"><input type="hidden" name="annonce_id" value="<?=(int)$r['id']?>">
<label>Quantité souhaitée (kg)<input required type="number" name="quantite" min="0.01" max="<?=e($r['quantite'])?>" step="0.01"></label><button class="primary-btn">Envoyer une demande</button>
</form><?php endif; ?></div>
<?php endforeach; ?>
<h2 class="section-title" style="margin-top:20px">Mes demandes et demandes reçues</h2>
<?php foreach($context['data']['requests'] as $r): ?>
<div class="mini-item"><strong><?=e($r['titre'])?></strong> · <?=e($r['quantite'])?> kg · <?=e($r['statut'])?>
<?php if($r['statut']==='En attente'):?>
<?php foreach(((int)$r['demandeur_id']===(int)$_SESSION['user_id']?['cancel'=>'Annuler']:['accept'=>'Accepter','reject'=>'Refuser']) as $a=>$label): ?>
<form method="post" action="<?=e(route($context['page']))?>" style="display:inline-block"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="<?=e($a)?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="outline-btn"><?=e($label)?></button></form>
<?php endforeach; ?><?php endif; ?></div>
<?php endforeach; ?></section>
<?php endif; ?>

