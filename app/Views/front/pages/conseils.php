<section class="hero"><div class="eyebrow">AgriGreen › Conseils</div><h1>Conseils écologiques</h1><p>Articles publiés par les administrateurs.</p></section>
<section class="sheet"><h2 class="section-title">Articles publiés</h2>
<?php if(!$data['articles']): ?><p>Aucun article publié pour le moment.</p><?php endif; ?>
<div class="three-grid"><?php foreach($data['articles'] as $a): ?>
<article class="mini-item card-article"><span class="tag"><?=e($a['categorie'])?></span><h3><?=e($a['titre'])?></h3><p style="white-space:pre-wrap"><?=e($a['contenu'])?></p><small>Par <?=e($a['auteur'])?></small></article>
<?php endforeach; ?></div></section>
