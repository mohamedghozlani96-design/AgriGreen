<section class="hero"><div class="eyebrow">Administration › Articles</div><h1>Conseils écologiques</h1><p>Rédigez et publiez vos conseils.</p></section>
<?php if($context['error']): ?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif; ?>
<?php if($context['notice']): ?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif; ?>
<section class="sheet"><h2 class="section-title">Créer un article</h2>
<form method="post" action="<?=e(route('admin-articles'))?>" data-validation-kind="article">
<input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="create">
<div class="form-grid"><label class="form-control">Titre<input required maxlength="150" name="titre"></label>
<label class="form-control">Catégorie<input required maxlength="80" name="categorie"></label>
<label class="form-control">Statut<select name="statut"><option>Brouillon</option><option>Publié</option></select></label></div>
<label class="form-control">Contenu<textarea required maxlength="10000" name="contenu" rows="5"></textarea></label>
<div class="form-foot"><button class="primary-btn">Créer</button></div></form></section>
<section class="sheet"><h2 class="section-title">Tous les articles</h2>
<?php foreach($context['data']['article_records'] as $article): ?>
<details class="mini-item" style="margin:12px 0"><summary><?=e($article['titre'])?> · <?=e($article['statut'])?> · modifier/supprimer</summary>
<form method="post" action="<?=e(route('admin-articles'))?>" data-validation-kind="article">
<input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$article['id']?>">
<div class="form-grid"><label class="form-control">Titre<input required maxlength="150" name="titre" value="<?=e($article['titre'])?>"></label>
<label class="form-control">Catégorie<input required maxlength="80" name="categorie" value="<?=e($article['categorie'])?>"></label>
<label class="form-control">Statut<select name="statut"><option <?=$article['statut']==='Brouillon'?'selected':''?>>Brouillon</option><option <?=$article['statut']==='Publié'?'selected':''?>>Publié</option></select></label></div>
<label class="form-control">Contenu<textarea required maxlength="10000" rows="5" name="contenu"><?=e($article['contenu'])?></textarea></label>
<button class="primary-btn">Enregistrer</button></form>
<form method="post" action="<?=e(route('admin-articles'))?>"><input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$article['id']?>"><button class="danger-btn">Supprimer</button></form></details>
<?php endforeach; ?></section>

