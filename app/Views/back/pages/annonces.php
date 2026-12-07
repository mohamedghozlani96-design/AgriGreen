<section class="hero" data-hero="residus"><div class="eyebrow">Administration › Résidus</div><h1>Modération des annonces</h1><p>Masquez ou rétablissez les annonces publiées par les agriculteurs.</p></section>
<?php if($context['error']): ?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif; ?>
<?php if($context['notice']): ?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif; ?>
<section class="sheet"><h2 class="section-title">Toutes les annonces (<?=count($data['annonce_records'])?>)</h2>
<div class="table-scroll"><table class="data-table"><thead><tr><th>Annonce</th><th>Agriculteur</th><th>Quantité</th><th>État</th><th>Modération</th></tr></thead><tbody>
<?php foreach($data['annonce_records'] as $r): ?><tr>
<td><strong><?=e($r['titre'])?></strong><div class="fine"><?=e($r['type'])?> · <?=e($r['localisation'])?></div></td>
<td><?=e($r['auteur'])?></td><td><?=e($r['quantite'])?> kg</td><td><?=e($r['statut'])?></td>
<td><form method="post" action="<?=e(route('admin-annonces'))?>"><input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>">
<?php if($r['statut']==='Publiée'): ?><input type="hidden" name="action" value="hide"><button class="danger-btn">Masquer</button>
<?php else: ?><input type="hidden" name="action" value="show"><button class="outline-btn">Rétablir</button><?php endif; ?>
</form></td></tr><?php endforeach; ?>
</tbody></table></div><?php if(!$data['annonce_records']):?><p>Aucune annonce.</p><?php endif;?></section>
