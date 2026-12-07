<section class="hero" data-hero="cultures"><div class="eyebrow">Accueil › Parcelles et cultures › Mes cultures</div><h1>Mes cultures</h1><p>Consultez et gérez les cultures associées à vos parcelles agricoles.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong>5</strong><span>Cultures au total</span></div></div>
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong>3</strong><span>Parcelles concernées</span></div></div>
  <div class="kpi"><div class="kpi-icon">☘</div><div><strong>4</strong><span>Cultures en production</span></div></div>
  <div class="kpi"><div class="kpi-icon">◫</div><div><strong>8,30 ha</strong><span>Surface cultivée</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Catalogue des cultures</h2>
      <p class="subtitle">Suivi du calendrier de plantation et des rendements attendus</p>
    </div>
    <div class="action-bar">
      <input class="field-search" placeholder="Rechercher une culture..." data-target="#table-cultures">
      <a class="primary-btn" href="<?= e(route('ajouter-culture')) ?>">＋ Ajouter une culture</a>
    </div>
  </div>

  <div class="table-scroll">
    <table class="data-table" id="table-cultures">
      <thead>
        <tr>
          <th>Culture</th>
          <th>Parcelle</th>
          <th>Surface</th>
          <th>Plantation</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($data['cultures'] as $c): ?>
        <tr>
          <td><span style="font-size:20px;margin-right:8px"><?=$c['icone']?></span> <strong><?=e($c['nom'])?></strong></td>
          <td><span class="muted-pill"><?=e($c['parcelle'])?></span></td>
          <td><strong><?=e($c['surface'])?></strong></td>
          <td><?=e($c['plantation'])?></td>
          <td><span class="status <?=($c['statut']==='En production'?'':'warning')?>"><?=e($c['statut'])?></span></td>
          <td>
            <div class="actions">
              <button class="outline-btn" data-demo>Modifier</button>
              <button class="danger-btn" data-delete="<?=e($c['nom'])?>">Supprimer</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
