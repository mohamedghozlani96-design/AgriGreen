<section class="hero" data-hero="parcelles"><div class="eyebrow">Accueil › Parcelles et cultures</div><h1>Parcelles et cultures</h1><p>Enregistrez, organisez et suivez vos parcelles et leurs cultures avec précision.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong>3</strong><span>Parcelles</span></div></div>
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong>5</strong><span>Cultures actives</span></div></div>
  <div class="kpi"><div class="kpi-icon">◫</div><div><strong>8,50 ha</strong><span>Superficie totale</span></div></div>
  <div class="kpi"><div class="kpi-icon">↗</div><div><strong>2</strong><span>Parcelles en production</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Mes parcelles</h2>
      <p class="subtitle">Gérez vos parcelles enregistrées et leurs caractéristiques agronomiques.</p>
    </div>
    <div class="action-bar">
      <input class="field-search" type="search" data-target="#table-parcelles" placeholder="Rechercher une parcelle…" aria-label="Rechercher une parcelle">
      <select class="filter" data-target="#table-parcelles">
        <option value="">Tous les statuts</option>
        <option>En production</option>
        <option>En préparation</option>
        <option>En jachère</option>
      </select>
      <a class="primary-btn" href="<?=route('ajouter-parcelle')?>">＋ Ajouter une parcelle</a>
    </div>
  </div>

  <div class="table-scroll">
    <table class="data-table" id="table-parcelles">
      <thead>
        <tr>
          <th>Aperçu</th>
          <th>Parcelle</th>
          <th>Localisation</th>
          <th>Surface</th>
          <th>Cultures</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $parcelImages = [
          'P001' => '04_olivier.png',
          'P002' => '06_champs_agricoles.png',
          'P003' => '05_paysage_montagnes.png'
        ];
        foreach($data['parcelles'] as $p):
          $thumb = $parcelImages[$p['code']] ?? '02_parcelles.png';
        ?>
        <tr data-status="<?=e($p['statut'])?>">
          <td style="width:70px">
            <img src="public/img/<?=$thumb?>" alt="<?=e($p['nom'])?>" style="width:52px;height:42px;object-fit:cover;border-radius:8px;box-shadow:0 2px 6px rgba(0,0,0,.08)">
          </td>
          <td>
            <strong><?=e($p['nom'])?></strong>
            <div class="fine"><?=e($p['code'])?> · Enregistrée le <?=e($p['date'] ?? '12/03/2024')?></div>
          </td>
          <td>📍 <?=e($p['lieu'])?></td>
          <td><strong><?=e($p['surface'])?></strong></td>
          <td><?=e($p['cultures'])?></td>
          <td><span class="status <?=($p['statut']==='En production'?'':'warning')?>"><?=e($p['statut'])?></span></td>
          <td>
            <div class="actions">
              <button class="outline-btn" data-demo>Détails</button>
              <button type="button" class="ghost-btn" data-demo>Modifier</button>
              <button class="danger-btn" data-demo>Archiver</button>
              <button class="danger-btn" data-delete="<?=e($p['nom'])?>">Supprimer</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
